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
            self.assertGreater(main.embedding_status()["count"], 0)
            self.assertEqual(main.recommend(main.Cart(codes=["22910"]))["codes"][:3],
                             ["22086", "22952", "22909"])
            ex_rec = main.recommend(main.Cart(codes=["EX1205"]))
            self.assertTrue(ex_rec["codes"])
            self.assertEqual(ex_rec["basis"], {})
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

    def test_embeddings_train_similar_and_recommend_fallback(self):
        import numpy as np

        vectors = {
            "Chuột không dây": np.array([1.0, 0.0, 0.0], dtype=np.float32),
            "Lót chuột": np.array([0.9, 0.4359, 0.0], dtype=np.float32),
            "Bàn phím cơ": np.array([0.8, 0.6, 0.0], dtype=np.float32),
            "Ấm trà sứ": np.array([0.0, 0.0, 1.0], dtype=np.float32),
            "Đèn bàn": np.array([0.0, 1.0, 0.0], dtype=np.float32),
        }

        def fake_encode(texts):
            return np.stack([vectors[t] for t in texts])

        with tempfile.TemporaryDirectory() as temp, patch.object(
            main, "database", Path(temp) / "rules.sqlite"
        ), patch.dict(os.environ, RECOMMENDER_TOKEN="test"), patch.object(
            main, "encode_texts", side_effect=fake_encode
        ):
            token = "Bearer test"
            catalog = main.EmbeddingCatalog(items=[
                main.EmbeddingItem(code="MOUSE", text="Chuột không dây"),
                main.EmbeddingItem(code="PAD", text="Lót chuột"),
                main.EmbeddingItem(code="KB", text="Bàn phím cơ"),
                main.EmbeddingItem(code="TEA", text="Ấm trà sứ"),
                main.EmbeddingItem(code="LAMP", text="Đèn bàn"),
            ])

            self.assertEqual(main.embedding_status(), {})
            with self.assertRaises(main.HTTPException):
                main.train_embeddings(catalog, "Bearer invalid")
            with self.assertRaises(main.HTTPException):
                main.embedding_similar("MOUSE", "Bearer invalid")

            stats = main.train_embeddings(catalog, token)
            self.assertEqual(stats["model"], main.EMBEDDING_MODEL)
            self.assertEqual(stats["count"], 5)
            self.assertEqual(main.embedding_status(), stats)

            similar = main.embedding_similar("MOUSE", token)["items"]
            self.assertEqual([item["code"] for item in similar], ["PAD", "KB"])
            self.assertGreater(similar[0]["score"], similar[1]["score"])

            # Fallback sang embedding nhưng không gán basis (tránh link hóa đơn giả).
            rec = main.recommend(main.Cart(codes=["MOUSE"]))
            self.assertEqual(rec["codes"], ["PAD", "KB"])
            self.assertEqual(rec["basis"], {})

            # Luật hóa đơn vẫn đứng trước embedding và evaluate() không dùng embedding.
            history = main.History(
                run_id=uuid4(),
                source="all",
                until="2026-01-01",
                invoices={"1": ["MOUSE", "TEA"], "2": ["MOUSE", "TEA"]},
                sold={"MOUSE": 2, "TEA": 2},
            )
            main.train(history, token)
            main.publish(history.run_id, token)

            rec_mixed = main.recommend(main.Cart(codes=["MOUSE"]))
            self.assertEqual(rec_mixed["codes"], ["TEA", "PAD", "KB"])
            self.assertEqual(rec_mixed["basis"], {"TEA": "MOUSE"})

            eval_res = main.evaluate(
                main.Baskets(run_id=history.run_id, invoices={"3": ["MOUSE", "PAD"]}),
                token,
            )
            self.assertEqual(eval_res, dict(tested=1, hits=0, baseline=0, skipped=0))

            # Ngưỡng mặc định 0.55 và đổi ngưỡng áp dụng ngay không cần train lại.
            self.assertEqual(stats["min_score"], main.DEFAULT_EMBEDDING_MIN_SCORE)
            with self.assertRaises(main.HTTPException):
                main.update_embedding_threshold(main.EmbeddingThreshold(min_score=0.85), "Bearer invalid")
            updated = main.update_embedding_threshold(main.EmbeddingThreshold(min_score=0.85), token)
            self.assertEqual(updated["min_score"], 0.85)
            self.assertEqual([item["code"] for item in main.embedding_similar("MOUSE", token)["items"]], ["PAD"])
            self.assertEqual(main.recommend(main.Cart(codes=["MOUSE"]))["codes"], ["TEA", "PAD"])
            # Train lại vẫn giữ nguyên ngưỡng đã đặt.
            retrained = main.train_embeddings(catalog, token)
            self.assertEqual(retrained["min_score"], 0.85)

    def test_tier2_bridge_respects_threshold(self):
        import numpy as np

        vectors = {
            "NEW": np.array([1.0, 0.0], dtype=np.float32),
            "SIM_HIGH": np.array([0.8, 0.6], dtype=np.float32),   # cos = 0.80 (>= 0.75)
            "SIM_LOW": np.array([0.72, 0.694], dtype=np.float32), # cos ~ 0.72 (< 0.75, >= 0.70)
            "BUY_WITH_HIGH": np.array([0.0, 1.0], dtype=np.float32),
            "BUY_WITH_LOW": np.array([0.0, 1.0], dtype=np.float32),
        }

        with tempfile.TemporaryDirectory() as temp, patch.object(
            main, "database", Path(temp) / "rules.sqlite"
        ), patch.dict(os.environ, RECOMMENDER_TOKEN="test"), patch.object(
            main, "encode_texts", side_effect=lambda ts: np.stack([vectors[t] for t in ts])
        ):
            token = "Bearer test"
            catalog = main.EmbeddingCatalog(items=[
                main.EmbeddingItem(code=k, text=k) for k in vectors
            ])
            main.train_embeddings(catalog, token)
            history = main.History(
                run_id=uuid4(),
                source="all",
                invoices={
                    "1": ["SIM_HIGH", "BUY_WITH_HIGH"],
                    "2": ["SIM_LOW", "BUY_WITH_LOW"],
                },
                sold={"SIM_HIGH": 1, "BUY_WITH_HIGH": 1, "SIM_LOW": 1, "BUY_WITH_LOW": 1},
            )
            main.train(history, token)
            main.publish(history.run_id, token)

            rec = main.recommend(main.Cart(codes=["NEW"]))
            self.assertEqual(rec["basis"], {})
            # Tầng 2: SIM_HIGH (0.80) bắc cầu sang BUY_WITH_HIGH đứng trước tầng 3.
            # SIM_LOW (0.72) không kích hoạt tầng 2 nên không kéo BUY_WITH_LOW lên.
            self.assertEqual(rec["codes"][0], "BUY_WITH_HIGH")
            self.assertNotIn("BUY_WITH_LOW", rec["codes"])
            self.assertEqual(set(rec["codes"][1:]), {"SIM_HIGH", "SIM_LOW"})

    def test_per_item_ordering_and_remaining_accuracy(self):
        with tempfile.TemporaryDirectory() as temp, patch.object(
            main, "database", Path(temp) / "rules.sqlite"
        ), patch.dict(os.environ, RECOMMENDER_TOKEN="test"):
            token = "Bearer test"
            # A: C (4/5 = 0.8), D (3/5 = 0.6)
            # B: C (5/5 = 1.0), E (2/5 = 0.4), F (1/5 = 0.2)
            invoices = {
                "1": ["A", "C", "D"],
                "2": ["A", "C", "D"],
                "3": ["A", "C", "D"],
                "4": ["A", "C"],
                "5": ["A"],
                "6": ["B", "C", "E", "F"],
                "7": ["B", "C", "E"],
                "8": ["B", "C"],
                "9": ["B", "C"],
                "10": ["B", "C"],
            }
            history = main.History(
                run_id=uuid4(),
                source="all",
                invoices=invoices,
                sold=dict(A=5, B=5, C=9, D=3, E=2, F=1),
            )
            main.train(history, token)
            main.publish(history.run_id, token)

            ab = main.recommend(main.Cart(codes=["A", "B"], per_item=True))
            self.assertEqual(ab["codes"], ["C", "E", "D", "F"])
            self.assertEqual(ab["basis"], {"C": "A", "E": "B", "D": "A", "F": "B"})

            from pydantic import ValidationError

            with self.assertRaises(ValidationError):
                main.Cart(codes=[f"P{i}" for i in range(101)])

            ba = main.recommend(main.Cart(codes=["B", "A"], per_item=True))
            self.assertEqual(ba["codes"], ["C", "D", "E", "F"])
            self.assertEqual(ba["basis"], {"C": "B", "D": "A", "E": "B", "F": "B"})
