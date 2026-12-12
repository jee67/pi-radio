import json
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

from updater import server, update_worker, supervisor, state_store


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
            with patch.object(state_store, "STATE", state_path), patch.object(
                state_store, "LOCK", state_path.with_name("update.lock")
            ), patch.object(update_worker, "proc_start_token", return_value="123"):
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


    def test_supervisor_recreates_updater_outside_updater_container(self):
        with tempfile.TemporaryDirectory() as directory:
            state_path = Path(directory) / "update.json"
            state_path.write_text(json.dumps({
                "status": "success",
                "updater_restart_pending": True,
                "installed_version": "0.4.0",
            }), encoding="utf-8")
            with patch.object(state_store, "STATE", state_path), patch.object(
                state_store, "LOCK", state_path.with_name("update.lock")
            ), patch.object(supervisor, "PROJECT", Path(directory)), patch.object(supervisor.subprocess, "run") as run:
                supervisor.process_pending_restart()
                run.assert_called_once_with(
                    ["docker", "compose", "up", "-d", "--no-build", "--force-recreate", "--no-deps", "updater"],
                    cwd=Path(directory), text=True, capture_output=True,
                    timeout=supervisor.COMMAND_TIMEOUT, check=True,
                )
            result = json.loads(state_path.read_text(encoding="utf-8"))
            self.assertFalse(result["updater_restart_pending"])
            self.assertIn("updater_restarted_at", result)

    def test_supervisor_does_nothing_without_pending_restart(self):
        with tempfile.TemporaryDirectory() as directory:
            state_path = Path(directory) / "update.json"
            state_path.write_text(json.dumps({"status": "success"}), encoding="utf-8")
            with patch.object(state_store, "STATE", state_path), patch.object(
                state_store, "LOCK", state_path.with_name("update.lock")
            ), patch.object(supervisor.subprocess, "run") as run:
                supervisor.process_pending_restart()
                run.assert_not_called()

    def test_worker_version_regex_matches_php_define(self):
        text = (update_worker.VERSION_RE.search(
            "<?php define('APP_VERSION', '0.3.8');"
        ))
        self.assertIsNotNone(text)
        self.assertEqual(text.group(1), "0.3.8")


    def test_worker_records_stage_timing_without_losing_state(self):
        with tempfile.TemporaryDirectory() as directory:
            state_path = Path(directory) / "update.json"
            state_path.write_text(json.dumps({"status": "running", "progress": 55}), encoding="utf-8")
            with patch.object(state_store, "STATE", state_path), patch.object(
                state_store, "LOCK", state_path.with_name("update.lock")
            ):
                update_worker.record_timing("build", 12.345)
                result = json.loads(state_path.read_text(encoding="utf-8"))
            self.assertEqual(result["status"], "running")
            self.assertEqual(result["progress"], 55)
            self.assertEqual(result["stage_timings"]["build"]["last_seconds"], 12.35)
            self.assertEqual(result["stage_timings"]["build"]["runs"], 1)


    def test_update_start_response_uses_cached_state(self):
        response = server.update_started_response({
            "current_version": "0.4.3",
            "latest_version": "0.4.4",
            "update_available": True,
        })
        self.assertEqual(response, {
            "started": True,
            "current_version": "0.4.3",
            "latest_version": "0.4.4",
        })


    def test_state_store_update_preserves_concurrent_fields(self):
        with tempfile.TemporaryDirectory() as directory:
            state_path = Path(directory) / "update.json"
            with patch.object(state_store, "STATE", state_path), patch.object(
                state_store, "LOCK", state_path.with_name("update.lock")
            ):
                state_store.replace({"status": "running", "progress": 55})
                state_store.update({"stage_timings": {"build": {"last_seconds": 9}}})
                state_store.update({"updater_restart_pending": True})
                result = state_store.read()
            self.assertEqual(result["status"], "running")
            self.assertEqual(result["progress"], 55)
            self.assertIn("build", result["stage_timings"])
            self.assertTrue(result["updater_restart_pending"])
            self.assertEqual(list(Path(directory).glob("*.tmp")), [])


if __name__ == "__main__":
    unittest.main()
