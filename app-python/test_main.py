import json
import os
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch
from uuid import uuid4

import main


class RecommendationTest(unittest.TestCase):
    def test_pretrained_model(self):
        with tempfile.TemporaryDirectory() as temp, patch.dict(os.environ), patch.object(
            main, "database", Path(temp) / "model.sqlite"
        ):
            os.environ["MODEL_DB"] = str(main.database)
            main.install_pretrained()
            self.assertFalse(main.database.exists())
            del os.environ["MODEL_DB"]
            main.install_pretrained()
            self.assertEqual(main.status()["invoices"], 19699)
            self.assertEqual(main.recommend(main.Cart(codes=["22910"]))["codes"][:3],
                             ["22086", "22952", "22909"])
            os.environ["RECOMMENDER_TOKEN"] = "test"
            pair = main.pair_detail("DEMO-BC", "DEMO-KDR", "Bearer test")
            self.assertEqual((len(pair["invoices"]), pair["first_total"]), (6, 8))
            main.database.write_bytes(b"local model")
            main.install_pretrained()
            self.assertEqual(main.database.read_bytes(), b"local model")

    def test_demo_and_atomic_replacement(self):
        with tempfile.TemporaryDirectory() as temp, patch.object(
            main, "database", Path(temp) / "rules.sqlite"
        ), patch.dict(os.environ, RECOMMENDER_TOKEN="test"):
            history = main.History(run_id=uuid4(), source="demo", sold={"brush": 10, "paste": 8}, invoices={str(i): row for i, row in enumerate([
                *([["brush", "brush", "paste"]] * 6),
                ["brush"], ["brush"], ["paste"], ["paste"],
            ])})
            token = "Bearer test"
            with self.assertRaises(main.HTTPException):
                main.train(history, "Bearer invalid")
            self.assertEqual(main.status(), {})
            stats = main.train(history, token)
            self.assertEqual(main.status(), {})
            main.publish(history.run_id, token)
            self.assertEqual((stats["invoices"], stats["pairs"]), (10, 1))
            with main.closing(main.connect()) as db:
                row = db.execute("SELECT data FROM rules WHERE code='brush'").fetchone()
                self.assertEqual(json.loads(row[0]), [8, {"paste": 6}])
            self.assertEqual(main.recommend(main.Cart(codes=["brush"]))["codes"], ["paste"])
            self.assertEqual(main.recommend(main.Cart(codes=["brush"]))["basis"], {"paste": "brush"})
            self.assertEqual(main.list_pairs(authorization=token)["items"],
                             [{"first": "brush", "second": "paste", "count": 6}])
            self.assertEqual(main.pair_detail("brush", "paste", token)["invoices"], list("012345"))
            with self.assertRaises(main.HTTPException):
                main.pair_detail("brush", "paste", "Bearer invalid")
            for codes in ([], ["new"], ["brush", "paste"]):
                self.assertEqual(main.recommend(main.Cart(codes=codes))["codes"], [])
            with patch.object(main.json, "dumps", side_effect=ValueError), self.assertRaises(ValueError):
                main.train(history, token)
            self.assertEqual(main.status(), stats)
            self.assertEqual(main.pair_detail("paste", "brush", token)["invoices"], list("012345"))
            new = main.History(run_id=uuid4(), source="all", sold=dict.fromkeys("abcdefgh", 1), invoices={"12": list("abcdefgh")})
            main.train(new, token)
            with self.assertRaises(main.HTTPException):
                main.publish(uuid4(), token)
            self.assertEqual(main.status(), stats)
            main.publish(new.run_id, token)
            main.publish(new.run_id, token)
            items = [pair for page in [1, 2] for pair in main.list_pairs(page, "", token)["items"]]
            self.assertEqual(len({(p["first"], p["second"]) for p in items}), 28)
            self.assertEqual(main.list_pairs(1, "h", token)["total"], 7)
            self.assertEqual(main.recommend(main.Cart(codes=["brush"]))["codes"], [])

    def test_ranking_and_evaluation(self):
        with tempfile.TemporaryDirectory() as temp, patch.object(
            main, "database", Path(temp) / "rules.sqlite"
        ), patch.dict(os.environ, RECOMMENDER_TOKEN="test"):
            history = main.History(run_id=uuid4(), source="all", until="2010-01-10",
                invoices={"1": list("ACD"), "2": list("ACD"), "3": ["A"], "4": ["A"],
                          "5": list("BCE"), "6": list("BC"), "7": list("XYZ")},
                sold=dict(A=4, B=2, C=4, D=2, E=1, X=99, Y=88, Z=77))
            token = "Bearer test"
            main.train(history, token)
            main.publish(history.run_id, token)
            self.assertEqual(main.recommend(main.Cart(codes=["A", "B"])),
                             {"codes": ["C", "D", "E"], "basis": {"C": "B", "D": "A", "E": "B"}})
            test = main.Baskets(run_id=history.run_id, invoices={"8": ["A", "D"], "9": ["A"]})
            self.assertEqual(main.evaluate(test, token), dict(tested=1, hits=1, baseline=0, skipped=1))
            self.assertEqual(main.status()["invoices"], 7)
