import gzip
import json
import os
import secrets
import shutil
import sqlite3
from collections import Counter, defaultdict
from contextlib import asynccontextmanager, closing
from datetime import date, datetime, timezone
from random import Random
from itertools import islice
from pathlib import Path
from threading import Lock
from tempfile import TemporaryDirectory
from typing import Annotated, Literal
from uuid import UUID

from fastapi import FastAPI, Header, HTTPException
from pydantic import BaseModel, Field, StringConstraints

def install_pretrained():
    if "MODEL_DB" in os.environ or database.exists():
        return
    archive = Path(__file__).with_name("pretrained") / "online-retail-demo.gz"
    with TemporaryDirectory(dir=database.parent) as folder:
        staged = Path(folder) / "model.sqlite"
        with gzip.open(archive, "rb") as source, staged.open("wb") as output:
            shutil.copyfileobj(source, output)
        # Publish only a complete file, without replacing a concurrent install.
        try:
            os.link(staged, database)
        except FileExistsError:
            pass


@asynccontextmanager
async def lifespan(app):
    install_pretrained()
    yield


app = FastAPI(lifespan=lifespan)
database = Path(os.getenv("MODEL_DB", Path(__file__).with_name("model.sqlite")))
training = Lock()
progress = {}
Code = Annotated[str, StringConstraints(strip_whitespace=True, min_length=1, max_length=32)]


class Baskets(BaseModel):
    run_id: UUID
    invoices: dict[Code, Annotated[set[Code], Field(min_length=1)]] = Field(min_length=1)


class History(Baskets):
    source: Literal["all", "imported", "demo"]
    until: date | None = None
    sold: dict[Code, Annotated[int, Field(gt=0)]]


class Cart(BaseModel):
    codes: set[Code]


def connect():
    db = sqlite3.connect(database)
    db.execute("CREATE TABLE IF NOT EXISTS rules (code TEXT PRIMARY KEY, data TEXT)")
    return db


def authorize(authorization):
    token = os.getenv("RECOMMENDER_TOKEN")
    if not token or not secrets.compare_digest(authorization.encode(), f"Bearer {token}".encode()):
        raise HTTPException(403)


@app.post("/train")
def train(history: History, authorization: str = Header(default="")):
    authorize(authorization)
    if not training.acquire(blocking=False):
        raise HTTPException(409)
    try:
        evidence = defaultdict(list)
        for index, (number, basket) in enumerate(history.invoices.items(), 1):
            for code in basket:
                evidence[code].append(number)
            progress.update(stage="counting", done=index, total=len(history.invoices))

        stats = dict(run_id=str(history.run_id), source=history.source, invoices=len(history.invoices), evidence=True,
                     until=history.until.isoformat() if history.until else None,
                     pairs=0,
                     updated_at=datetime.now(timezone.utc).isoformat())
        with closing(connect()) as db, db:
            db.execute("PRAGMA journal_mode=WAL")
            db.execute("BEGIN IMMEDIATE")
            db.execute("DROP TABLE IF EXISTS draft_rules")
            db.execute("DROP TABLE IF EXISTS draft_evidence")
            db.execute("CREATE TABLE draft_rules (code TEXT PRIMARY KEY, data TEXT)")
            db.execute("CREATE TABLE draft_evidence (code TEXT PRIMARY KEY, numbers TEXT, pair_count INTEGER, sold INTEGER)")
            # Count one product at a time instead of keeping every pair in RAM.
            for index, (code, numbers) in enumerate(evidence.items(), 1):
                related = Counter()
                for number in numbers:
                    related.update(history.invoices[number])
                del related[code]
                size = sum(other > code for other in related)
                stats["pairs"] += size
                if code not in history.sold:
                    raise HTTPException(422)
                db.execute("INSERT INTO draft_evidence VALUES (?, ?, ?, ?)", (code, json.dumps(numbers), size, history.sold[code]))
                db.execute("INSERT INTO draft_rules VALUES (?, ?)", (code, json.dumps([len(numbers), related])))
                progress.update(stage="saving", done=index, total=len(evidence))
            db.execute("INSERT INTO draft_rules VALUES ('', ?)", (json.dumps(stats),))
        return stats
    finally:
        progress.clear()
        training.release()


@app.post("/publish/{run_id}")
def publish(run_id: UUID, authorization: str = Header(default="")):
    authorize(authorization)
    with closing(connect()) as db, db:
        db.execute("BEGIN IMMEDIATE")
        row = db.execute("SELECT data FROM rules WHERE code=''").fetchone()
        if row and json.loads(row[0]).get("run_id") == str(run_id):
            return json.loads(row[0])
        if not db.execute("SELECT 1 FROM sqlite_master WHERE name='draft_rules'").fetchone():
            raise HTTPException(409)
        stats = json.loads(db.execute("SELECT data FROM draft_rules WHERE code=''").fetchone()[0])
        if stats["run_id"] != str(run_id):
            raise HTTPException(409)
        db.execute("DROP TABLE rules")
        db.execute("DROP TABLE IF EXISTS evidence")
        db.execute("ALTER TABLE draft_rules RENAME TO rules")
        db.execute("ALTER TABLE draft_evidence RENAME TO evidence")
        return stats


@app.get("/progress")
def get_progress():
    return progress.copy()


@app.get("/status")
def status():
    with closing(connect()) as db:
        row = db.execute("SELECT data FROM rules WHERE code = ''").fetchone()
        return json.loads(row[0]) if row else {}


@app.post("/recommend")
def recommend(cart: Cart):
    with closing(connect()) as db:
        db.execute("BEGIN")
        return rank(db, cart.codes)


def rank(db, codes):
    scores = {}
    for code in codes:
        row = db.execute("SELECT data FROM rules WHERE code = ?", (code,)).fetchone()
        if row:
            total, related = json.loads(row[0])
            for other, count in related.items():
                if other not in codes:
                    scores[other] = max(scores.get(other, (0, 0, "")), (count / total, count, code))
    ranked = sorted(scores, key=lambda k: (-scores[k][0], -scores[k][1], k))
    return {"codes": ranked, "basis": {k: scores[k][2] for k in ranked}}


@app.post("/evaluate")
def evaluate(test: Baskets, authorization: str = Header(default="")):
    authorize(authorization)
    with closing(connect()) as db:
        db.execute("BEGIN")
        row = db.execute("SELECT data FROM rules WHERE code=''").fetchone()
        stats = json.loads(row[0]) if row else {}
        if stats.get("run_id") != str(test.run_id) or not stats.get("until"):
            raise HTTPException(409)
        popular = [r[0] for r in db.execute("SELECT code FROM evidence ORDER BY sold DESC, code")]
        hits = baseline = tested = 0
        for number, basket in test.invoices.items():
            if len(basket) < 2:
                continue
            hidden = Random(number).choice(sorted(basket))
            visible = basket - {hidden}
            hits += hidden in rank(db, visible)["codes"][:3]
            baseline += hidden in islice((k for k in popular if k not in visible), 3)
            tested += 1
        return dict(tested=tested, hits=hits, baseline=baseline, skipped=len(test.invoices) - tested)


@app.get("/pairs")
def list_pairs(page: int = 1, code: str = "", authorization: str = Header(default="")):
    authorize(authorization)
    with closing(connect()) as db:
        db.execute("BEGIN")
        row = db.execute("SELECT data FROM rules WHERE code=''").fetchone()
        stats = json.loads(row[0]) if row else {}
        if not stats.get("evidence"):
            return {"stats": stats, "items": [], "total": 0, "page": 1}
        if code:
            row = db.execute("SELECT data FROM rules WHERE code=?", (code,)).fetchone()
            total = len(json.loads(row[0])[1]) if row else 0
            groups = [(code, total)]
        else:
            total = stats["pairs"]
            groups = db.execute("SELECT code, pair_count FROM evidence WHERE pair_count>0 ORDER BY code")
        page = max(1, min(page, (total + 19) // 20))
        skip = (page - 1) * 20
        items = []
        # Skip entire groups without expanding millions of pairs.
        for first, size in groups:
            if skip >= size:
                skip -= size
                continue
            data = db.execute("SELECT data FROM rules WHERE code=?", (first,)).fetchone()[0]
            related = json.loads(data)[1]
            others = sorted((k for k in related if code or k > first), key=lambda k: (-related[k], k))
            for second in others[skip:skip + 20 - len(items)]:
                items.append(dict(first=first, second=second, count=related[second]))
            if len(items) == 20:
                break
            skip = 0
        return dict(stats=stats, items=items, total=total, page=page)


@app.get("/pairs/detail")
def pair_detail(first: Code, second: Code, authorization: str = Header(default="")):
    authorize(authorization)
    with closing(connect()) as db:
        db.execute("BEGIN")
        row = db.execute("SELECT data FROM rules WHERE code=''").fetchone()
        if not row or not json.loads(row[0]).get("evidence"):
            raise HTTPException(409)
        sets = {k: set(json.loads(v)) for k, v in db.execute(
            "SELECT code, numbers FROM evidence WHERE code IN (?, ?)", (first, second)
        )}
        common = sets.get(first, set()) & sets.get(second, set())
        if not common or first == second:
            raise HTTPException(404)
        return dict(invoices=sorted(common), first_total=len(sets[first]), second_total=len(sets[second]))


if __name__ == "__main__":
    import uvicorn
    from dotenv import dotenv_values

    env_file = Path(__file__).resolve().parents[1] / "app-php" / ".env"
    token = dotenv_values(env_file).get("RECOMMENDER_TOKEN") or os.getenv("RECOMMENDER_TOKEN")
    if not token:
        raise SystemExit("Hãy đặt RECOMMENDER_TOKEN trong app-php/.env rồi chạy lại.")
    os.environ["RECOMMENDER_TOKEN"] = token
    uvicorn.run(app, host="127.0.0.1", port=8001)
