import json
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

from updater import server, update_worker


class UpdaterTests(unittest.TestCase):
    def test_server_reads_php_version(self):
        self.assertEqual(
            server.version_from_text("<?php define('APP_VERSION', '0.3.8');"),
            "0.3.8",
        )

    def test_server_rejects_missing_version(self):
        with self.assertRaises(RuntimeError):
            server.version_from_text("<?php // no version")

    def test_worker_state_write_is_atomic_and_preserves_metadata(self):
        with tempfile.TemporaryDirectory() as directory:
            state_path = Path(directory) / "update.json"
            with patch.object(update_worker, "STATE", state_path), patch.object(
                update_worker, "proc_start_token", return_value="123"
            ):
                state_path.write_text(json.dumps({
                    "started_at": "2026-12-12T10:00:00+00:00",
                    "latest_version": "0.3.8",
                }), encoding="utf-8")
                update_worker.state("running", "Bouwen", stage="build", progress=55)
                result = json.loads(state_path.read_text(encoding="utf-8"))
                self.assertEqual(result["started_at"], "2026-12-12T10:00:00+00:00")
                self.assertEqual(result["latest_version"], "0.3.8")
                self.assertEqual(result["worker_start_token"], "123")
                self.assertEqual(result["stage"], "build")
                self.assertEqual(list(Path(directory).glob("*.tmp")), [])

    def test_worker_version_regex_matches_php_define(self):
        text = (update_worker.VERSION_RE.search(
            "<?php define('APP_VERSION', '0.3.8');"
        ))
        self.assertIsNotNone(text)
        self.assertEqual(text.group(1), "0.3.8")


if __name__ == "__main__":
    unittest.main()
