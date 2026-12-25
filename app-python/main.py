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
    if "MODEL_DB" in os.environ:
        return
    if not database.exists():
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
    embeddings_archive = Path(__file__).with_name("pretrained") / "embeddings-default.json.gz"
    if not embeddings_archive.exists():
        return
    try:
        with closing(connect()) as db, db:
            db.execute("BEGIN IMMEDIATE")
            if db.execute("SELECT 1 FROM embedding_neighbors WHERE code = ''").fetchone():
                return
            with gzip.open(embeddings_archive, "rt", encoding="utf-8") as source:
                rows = json.load(source)
            db.executemany("INSERT OR IGNORE INTO embedding_neighbors VALUES (?, ?)", rows)
    except sqlite3.DatabaseError:
        return


@asynccontextmanager
async def lifespan(app):
    install_pretrained()
    yield


app = FastAPI(lifespan=lifespan)
database = Path(os.getenv("MODEL_DB", Path(__file__).with_name("model.sqlite")))
EMBEDDING_MODEL = "sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2"
DEFAULT_EMBEDDING_MIN_SCORE = 0.70
BRIDGE_MIN_SCORE = 0.75
training = Lock()
embedding_training = Lock()
_embedder = None
progress = {}
Code = Annotated[str, StringConstraints(strip_whitespace=True, min_length=1, max_length=32)]


def get_embedder():
    global _embedder
    if _embedder is None:
        from fastembed import TextEmbedding

        _embedder = TextEmbedding(EMBEDDING_MODEL)
    return _embedder


def encode_texts(texts: list[str]):
    import numpy as np

    vecs = np.asarray(
        list(get_embedder().embed(texts)),
        dtype=np.float32,
    )
    norms = np.linalg.norm(vecs, axis=1, keepdims=True)
    norms[norms == 0] = 1.0
    return vecs / norms


class Baskets(BaseModel):
    run_id: UUID
    invoices: dict[Code, Annotated[set[Code], Field(min_length=1)]] = Field(min_length=1)


class History(Baskets):
    source: Literal["all", "imported", "demo"]
    until: date | None = None
    sold: dict[Code, Annotated[int, Field(gt=0)]]


class Cart(BaseModel):
    codes: Annotated[list[Code], Field(max_length=100)]
    per_item: bool = False


class EmbeddingItem(BaseModel):
    code: Code
    text: Annotated[str, StringConstraints(strip_whitespace=True, min_length=1, max_length=500)]


class EmbeddingCatalog(BaseModel):
    items: Annotated[list[EmbeddingItem], Field(min_length=1)]


class EmbeddingThreshold(BaseModel):
    min_score: Annotated[float, Field(ge=0.0, le=1.0)]


def get_embedding_min_score(db) -> float:
    row = db.execute("SELECT data FROM embedding_neighbors WHERE code = ''").fetchone()
    if not row:
        return DEFAULT_EMBEDDING_MIN_SCORE
    return float(json.loads(row[0]).get("min_score", DEFAULT_EMBEDDING_MIN_SCORE))


def connect():
    db = sqlite3.connect(database)
    try:
        db.execute("CREATE TABLE IF NOT EXISTS rules (code TEXT PRIMARY KEY, data TEXT)")
        db.execute("CREATE TABLE IF NOT EXISTS embedding_neighbors (code TEXT PRIMARY KEY, data TEXT)")
        return db
    except Exception:
        db.close()
        raise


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
    ordered = list(dict.fromkeys(cart.codes))
    with closing(connect()) as db:
        db.execute("BEGIN")
        if cart.per_item and len(ordered) > 1:
            return rank_per_item(db, ordered)
        return rank(db, set(ordered))


def rank_per_item(db, ordered_codes):
    cart_set = set(ordered_codes)
    picked = []
    seen = set()
    basis = {}

    # Lượt 1: mỗi sản phẩm trong giỏ đóng góp 1 gợi ý chính xác nhất theo đúng thứ tự giỏ.
    for code in ordered_codes:
        single = rank(db, {code}, use_embeddings=True)
        for cand in single["codes"]:
            if cand not in cart_set and cand not in seen:
                picked.append(cand)
                seen.add(cand)
                if cand in single["basis"]:
                    basis[cand] = single["basis"][cand]
                break

    # Lượt 2: toàn bộ gợi ý còn lại xếp từ cao xuống thấp.
    combined = rank(db, cart_set, use_embeddings=True, min_candidates=30)
    for cand in combined["codes"]:
        if cand not in cart_set and cand not in seen:
            picked.append(cand)
            seen.add(cand)
            if cand in combined["basis"]:
                basis[cand] = combined["basis"][cand]
        if len(picked) >= 50:
            break

    return {"codes": picked[:50], "basis": {k: basis[k] for k in picked[:50] if k in basis}}


@app.post("/embeddings/train")
def train_embeddings(catalog: EmbeddingCatalog, authorization: str = Header(default="")):
    authorize(authorization)
    if not embedding_training.acquire(blocking=False):
        raise HTTPException(409)
    try:
        import numpy as np

        dedup = {item.code: item.text for item in catalog.items}
        codes = list(dedup.keys())
        texts = list(dedup.values())
        count = len(codes)
        top_k = min(20, max(0, count - 1))
        rows = []
        if top_k > 0:
            vecs = encode_texts(texts)
            for start in range(0, count, 256):
                end = min(start + 256, count)
                sims = vecs[start:end] @ vecs.T
                for offset in range(end - start):
                    row_idx = start + offset
                    scores = sims[offset]
                    scores[row_idx] = -1.0
                    k = min(top_k, count - 1)
                    top_idx = np.argpartition(scores, -k)[-k:]
                    top_idx = top_idx[np.argsort(-scores[top_idx])]
                    neighbors = [
                        [codes[j], round(float(scores[j]), 4)]
                        for j in top_idx
                        if float(scores[j]) > 0
                    ]
                    rows.append((codes[row_idx], json.dumps(neighbors)))
        elif count == 1:
            rows.append((codes[0], "[]"))

        with closing(connect()) as db, db:
            db.execute("PRAGMA journal_mode=WAL")
            db.execute("BEGIN IMMEDIATE")
            min_score = round(get_embedding_min_score(db), 4)
            stats = dict(
                model=EMBEDDING_MODEL,
                count=count,
                top_k=top_k,
                min_score=min_score,
                updated_at=datetime.now(timezone.utc).isoformat(),
            )
            db.execute("DROP TABLE IF EXISTS draft_embedding_neighbors")
            db.execute("CREATE TABLE draft_embedding_neighbors (code TEXT PRIMARY KEY, data TEXT)")
            db.executemany("INSERT INTO draft_embedding_neighbors VALUES (?, ?)", rows)
            db.execute("INSERT INTO draft_embedding_neighbors VALUES ('', ?)", (json.dumps(stats),))
            db.execute("DROP TABLE IF EXISTS embedding_neighbors")
            db.execute("ALTER TABLE draft_embedding_neighbors RENAME TO embedding_neighbors")
        return stats
    finally:
        embedding_training.release()


@app.get("/embeddings/status")
def embedding_status():
    with closing(connect()) as db:
        row = db.execute("SELECT data FROM embedding_neighbors WHERE code = ''").fetchone()
        return json.loads(row[0]) if row else {}


@app.post("/embeddings/threshold")
def update_embedding_threshold(body: EmbeddingThreshold, authorization: str = Header(default="")):
    authorize(authorization)
    with closing(connect()) as db, db:
        db.execute("BEGIN IMMEDIATE")
        row = db.execute("SELECT data FROM embedding_neighbors WHERE code = ''").fetchone()
        if not row:
            raise HTTPException(409)
        stats = json.loads(row[0])
        stats["min_score"] = round(float(body.min_score), 4)
        db.execute("UPDATE embedding_neighbors SET data = ? WHERE code = ''", (json.dumps(stats),))
        return stats


@app.get("/embeddings/similar")
def embedding_similar(code: Code, authorization: str = Header(default="")):
    authorize(authorization)
    with closing(connect()) as db:
        min_score = get_embedding_min_score(db)
        row = db.execute("SELECT data FROM embedding_neighbors WHERE code = ?", (code,)).fetchone()
        items = [
            {"code": other, "score": score}
            for other, score in json.loads(row[0])
            if score >= min_score
        ] if row else []
        return {"code": code, "items": items}


def rank(db, codes, use_embeddings: bool = True, min_candidates: int = 10):
    scores = {}
    for code in codes:
        row = db.execute("SELECT data FROM rules WHERE code = ?", (code,)).fetchone()
        if row:
            total, related = json.loads(row[0])
            for other, count in related.items():
                if other not in codes:
                    scores[other] = max(scores.get(other, (0, 0, "")), (count / total, count, code))
    ranked = sorted(scores, key=lambda k: (-scores[k][0], -scores[k][1], k))
    basis = {k: scores[k][2] for k in ranked}

    if use_embeddings and codes and len(ranked) < min_candidates:
        min_score = get_embedding_min_score(db)
        bridge_min = max(BRIDGE_MIN_SCORE, min_score)
        neighbors = []
        for code in codes:
            row = db.execute("SELECT data FROM embedding_neighbors WHERE code = ?", (code,)).fetchone()
            if row:
                neighbors.extend(json.loads(row[0]))

        # Tầng 2: bắc cầu từ sản phẩm tương đồng (>= 75%) sang luật hóa đơn của sản phẩm đó.
        bridge = {}
        for similar_code, sim in neighbors:
            if sim < bridge_min or similar_code in codes:
                continue
            rule_row = db.execute("SELECT data FROM rules WHERE code = ?", (similar_code,)).fetchone()
            if not rule_row:
                continue
            total, related = json.loads(rule_row[0])
            for other, count in related.items():
                if other not in codes and other not in scores:
                    score = sim * (count / total)
                    if score > bridge.get(other, 0):
                        bridge[other] = score
        ranked.extend(sorted(bridge, key=lambda k: (-bridge[k], k)))

        # Tầng 3: bù trực tiếp bằng sản phẩm tương đồng nếu vẫn thiếu.
        if len(ranked) < min_candidates:
            seen = set(ranked)
            fallback = {}
            for other, sim in neighbors:
                if sim >= min_score and other not in codes and other not in seen:
                    if sim > fallback.get(other, 0):
                        fallback[other] = sim
            ranked.extend(sorted(fallback, key=lambda k: (-fallback[k], k)))

    return {"codes": ranked, "basis": basis}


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
            hits += hidden in rank(db, visible, use_embeddings=False)["codes"][:3]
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
