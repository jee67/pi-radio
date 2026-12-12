import json
import os
import re
import subprocess
import threading
import time
import uuid
import urllib.request
from datetime import datetime, timezone
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path

try:
    from . import state_store
except ImportError:  # Running a script directly inside the updater container.
    import state_store

PROJECT = Path(os.environ.get("PROJECT_DIR", "/opt/jee-pi-radio"))
STATE = Path("/state/update.json")
LOG = Path("/state/update.log")
LOCK = threading.Lock()
VERSION_RE = re.compile(r"APP_VERSION',\s*'([^']+)'")
MAX_LOG_BYTES = 2_000_000


def now():
    return datetime.now(timezone.utc).isoformat()


def write_state(data):
    payload = dict(data)
    payload["updated_at"] = now()
    state_store.replace(payload)


def read_state():
    value = state_store.read()
    return value if value else {"status": "idle", "progress": 0}


def git(*args, timeout=30):
    result = subprocess.run(
        ["git", "-C", str(PROJECT), *args], text=True,
        capture_output=True, timeout=timeout, check=False,
    )
    if result.returncode:
        detail = (result.stderr or result.stdout or "Geen nadere Git-foutmelding").strip()
        raise RuntimeError(f"Git-commando mislukt (exit {result.returncode}): {' '.join(args)}: {detail[-2500:]}")
    return result


def version_from_text(text):
    match = VERSION_RE.search(text)
    if not match:
        raise RuntimeError("Versienummer niet gevonden in app/version.php")
    return match.group(1)


def version_from_file(path):
    return version_from_text(Path(path).read_text(encoding="utf-8"))


def proc_start_token(pid):
    try:
        raw = Path(f"/proc/{pid}/stat").read_text()
        fields = raw[raw.rfind(")") + 2:].split()
        return fields[19]
    except (OSError, IndexError):
        return None


def worker_alive(state):
    try:
        pid = int(state.get("worker_pid", 0))
        token = state.get("worker_start_token")
        return pid > 1 and token is not None and proc_start_token(pid) == str(token)
    except (ValueError, TypeError):
        return False


def update_started_response(state):
    """Build the accepted response without relying on a check result in this request."""
    return {
        "started": True,
        "current_version": state.get("current_version"),
        "latest_version": state.get("latest_version"),
    }


def running_app_version():
    request = urllib.request.Request(
        "http://app/api.php?action=version",
        headers={"Cache-Control": "no-cache"},
    )
    with urllib.request.urlopen(request, timeout=5) as response:
        payload = json.loads(response.read().decode("utf-8"))
    version = payload.get("version")
    if not isinstance(version, str) or not version.strip():
        raise RuntimeError("De draaiende applicatie retourneert geen geldige versie.")
    return version


def check_update():
    branch = git("branch", "--show-current").stdout.strip()
    if branch != "main":
        raise RuntimeError(f"Lokale checkout staat op branch '{branch}', niet op main.")
    git("fetch", "--quiet", "origin", "main", timeout=120)
    current = running_app_version()
    remote_text = git("show", "origin/main:app/version.php").stdout
    latest = version_from_text(remote_text)
    counts = git("rev-list", "--left-right", "--count", "HEAD...origin/main").stdout.split()
    ahead, behind = (int(counts[0]), int(counts[1]))
    if ahead:
        raise RuntimeError(
            f"Lokale main loopt {ahead} commit(s) voor op origin/main. "
            "Automatische installatie is geblokkeerd om lokale commits niet te overschrijven."
        )
    return {
        "current_version": current,
        "latest_version": latest,
        "update_available": behind > 0,
        "current_commit": git("rev-parse", "--short", "HEAD").stdout.strip(),
        "latest_commit": git("rev-parse", "--short", "origin/main").stdout.strip(),
        "commits_behind": behind,
    }


def watch_worker(proc):
    exit_code = proc.wait()
    time.sleep(1)
    current = read_state()
    try:
        recorded_pid = int(current.get("worker_pid", 0) or 0)
    except (TypeError, ValueError):
        recorded_pid = 0
    if current.get("status") == "running" and recorded_pid in (0, proc.pid):
        try:
            tail = LOG.read_text(encoding="utf-8", errors="replace")[-5000:].strip()
        except OSError:
            tail = ""
        detail = f"Update-worker beëindigd met exitcode {exit_code} zonder eindstatus."
        if tail:
            detail += "\n\nLaatste workeruitvoer:\n" + tail
        write_state({
            "status": "error", "stage": "error", "stage_label": "Update afgebroken",
            "progress": 0, "message": "Updateworker onverwacht beëindigd",
            "error_detail": detail, "completed_at": now(), "worker_exit_code": exit_code,
        })


class Handler(BaseHTTPRequestHandler):
    def send_json(self, status, data):
        body = json.dumps(data, ensure_ascii=False).encode()
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Cache-Control", "no-store")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def do_GET(self):
        if self.path != "/status":
            return self.send_json(404, {"error": "Niet gevonden"})
        self.send_json(200, read_state())

    def do_POST(self):
        if self.path not in ("/check", "/update"):
            return self.send_json(404, {"error": "Niet gevonden"})
        with LOCK:
            state = read_state()
            if state.get("status") == "running" and worker_alive(state):
                return self.send_json(409, {"error": "Er loopt al een update"})
            try:
                if self.path == "/check":
                    result = check_update()
                    write_state({
                        "status": "idle", "progress": 0, "message": "Updatecontrole voltooid",
                        "current_version": result["current_version"],
                        "latest_version": result["latest_version"],
                        "update_available": result["update_available"],
                        "current_commit": result["current_commit"],
                        "latest_commit": result["latest_commit"],
                        "commits_behind": result["commits_behind"],
                    })
                    return self.send_json(200, result)

                # The frontend's latest check gates the action. The worker still
                # performs the authoritative fetch/fast-forward check before changing files.
                if not state.get("update_available"):
                    return self.send_json(200, {
                        "started": False,
                        "current_version": state.get("current_version"),
                        "latest_version": state.get("latest_version"),
                    })

                # Avoid a second network check here; only validate local safety.
                branch = git("branch", "--show-current").stdout.strip()
                if branch != "main":
                    raise RuntimeError(f"Lokale checkout staat op branch '{branch}', niet op main.")
                dirty = git("status", "--porcelain").stdout.strip()
                if dirty:
                    raise RuntimeError(
                        "Lokale bestanden zijn gewijzigd. Commit of herstel deze wijzigingen "
                        "voordat je de automatische update uitvoert."
                    )

                LOG.parent.mkdir(parents=True, exist_ok=True)
                with LOG.open("w", encoding="utf-8") as log:
                    log.write(f"[{now()}] Update gestart\n")
                write_state({
                    "status": "running", "stage": "starting",
                    "stage_label": "Updateproces starten", "progress": 1,
                    "message": "Update wordt voorbereid",
                    "current_version": state.get("current_version"),
                    "latest_version": state.get("latest_version"),
                    "started_at": now(),
                })
                proc = subprocess.Popen(
                    ["python", "/opt/updater/update_worker.py"],
                    cwd=str(PROJECT), start_new_session=True,
                    stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
                    close_fds=True,
                )
                threading.Thread(target=watch_worker, args=(proc,), daemon=True).start()
                return self.send_json(202, update_started_response(state))
            except Exception as exc:
                if self.path == "/check":
                    return self.send_json(502, {"error": "Controleren mislukt: " + str(exc)})
                failed = read_state()
                if failed.get("status") == "running" and not worker_alive(failed):
                    write_state({
                        **failed, "status": "error", "stage": "start_failed",
                        "stage_label": "Update kon niet starten", "progress": 0,
                        "message": "Update kon niet worden gestart: " + str(exc),
                        "error_detail": str(exc), "completed_at": now(),
                    })
                return self.send_json(502, {"error": "Update kon niet worden gestart: " + str(exc)})

    def log_message(self, fmt, *args):
        print(fmt % args, flush=True)


def recover_state():
    state = read_state()
    if state.get("status") == "running" and not worker_alive(state):
        write_state({
            "status": "error", "stage": "interrupted", "progress": 0,
            "message": "Updateproces is onverwacht gestopt.",
            "error_detail": "Updater gestart zonder actief workerproces. Controleer de update-log.",
            "completed_at": now(),
        })
    elif not STATE.exists():
        write_state({"status": "idle", "progress": 0})


if __name__ == "__main__":
    recover_state()
    ThreadingHTTPServer(("0.0.0.0", 8090), Handler).serve_forever()
