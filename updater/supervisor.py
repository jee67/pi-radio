import json
import os
import subprocess
import time
from datetime import datetime, timezone
from pathlib import Path

PROJECT = Path(os.environ.get("PROJECT_DIR", "/opt/jee-pi-radio"))
STATE = Path("/state/update.json")
POLL_SECONDS = max(1, int(os.environ.get("SUPERVISOR_POLL_SECONDS", "3")))
COMMAND_TIMEOUT = 900


def now():
    return datetime.now(timezone.utc).isoformat()


def read_state():
    try:
        value = json.loads(STATE.read_text(encoding="utf-8"))
        return value if isinstance(value, dict) else {}
    except (OSError, json.JSONDecodeError):
        return {}


def write_state(value):
    temporary = STATE.with_name(STATE.name + ".supervisor.tmp")
    temporary.write_text(json.dumps(value, ensure_ascii=False), encoding="utf-8")
    os.replace(temporary, STATE)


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
        latest = read_state()
        latest["updater_restart_pending"] = False
        latest["stage_timings"] = latest.get("stage_timings", {})
        latest["stage_timings"]["supervisor_restart"] = {
            "last_seconds": round(time.monotonic() - started, 2),
            "total_seconds": round(float(latest["stage_timings"].get("supervisor_restart", {}).get("total_seconds", 0)) + time.monotonic() - started, 2),
            "runs": int(latest["stage_timings"].get("supervisor_restart", {}).get("runs", 0)) + 1,
        }
        latest["updater_restarted_at"] = now()
        latest.pop("updater_restart_error", None)
        write_state(latest)
        if result.stdout:
            print(result.stdout[-4000:], flush=True)
        print("Updater-service succesvol vernieuwd.", flush=True)
        return True
    except Exception as exc:
        latest = read_state()
        latest["updater_restart_error"] = str(exc)[-3000:]
        latest["updater_restart_attempted_at"] = now()
        write_state(latest)
        print(f"Vernieuwen updater mislukt; nieuwe poging volgt: {exc}", flush=True)
        return False


def main():
    print(f"Updater-supervisor actief; controle-interval {POLL_SECONDS}s.", flush=True)
    while True:
        process_pending_restart()
        time.sleep(POLL_SECONDS)


if __name__ == "__main__":
    main()
