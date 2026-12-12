import json
import os
import subprocess
import time
from datetime import datetime, timezone
from pathlib import Path

try:
    from . import state_store
except ImportError:  # Running a script directly inside the updater container.
    import state_store

PROJECT = Path(os.environ.get("PROJECT_DIR", "/opt/jee-pi-radio"))
STATE = Path("/state/update.json")
POLL_SECONDS = max(1, int(os.environ.get("SUPERVISOR_POLL_SECONDS", "3")))
COMMAND_TIMEOUT = 900


def now():
    return datetime.now(timezone.utc).isoformat()


def read_state():
    return state_store.read()


def write_state(value):
    state_store.replace(value)


def process_pending_restart():
    current = read_state()
    if current.get("status") != "success" or not current.get("updater_restart_pending"):
        return False

    print("Update voltooid; updater-service wordt extern vernieuwd.", flush=True)
    started = time.monotonic()
    try:
        result = subprocess.run(
            ["docker", "compose", "up", "-d", "--no-build", "--force-recreate", "--no-deps", "updater"],
            cwd=PROJECT, text=True, capture_output=True,
            timeout=COMMAND_TIMEOUT, check=True,
        )
        elapsed = time.monotonic() - started
        def mark_restarted(latest):
            timings = latest.get("stage_timings")
            if not isinstance(timings, dict):
                timings = {}
            previous = timings.get("supervisor_restart", {})
            if not isinstance(previous, dict):
                previous = {}
            timings["supervisor_restart"] = {
                "last_seconds": round(elapsed, 2),
                "total_seconds": round(float(previous.get("total_seconds", 0)) + elapsed, 2),
                "runs": int(previous.get("runs", 0)) + 1,
            }
            latest["stage_timings"] = timings
            latest["updater_restart_pending"] = False
            latest["updater_restarted_at"] = now()
            latest.pop("updater_restart_error", None)
            return latest
        state_store.update(mark_restarted)
        if result.stdout:
            print(result.stdout[-4000:], flush=True)
        print("Updater-service succesvol vernieuwd.", flush=True)
        return True
    except Exception as exc:
        state_store.update({
            "updater_restart_error": str(exc)[-3000:],
            "updater_restart_attempted_at": now(),
        })
        print(f"Vernieuwen updater mislukt; nieuwe poging volgt: {exc}", flush=True)
        return False


def main():
    print(f"Updater-supervisor actief; controle-interval {POLL_SECONDS}s.", flush=True)
    while True:
        process_pending_restart()
        time.sleep(POLL_SECONDS)


if __name__ == "__main__":
    main()
