import json
import os
import re
import subprocess
import threading
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path

PROJECT = Path(os.environ.get("PROJECT_DIR", "/opt/jee-pi-radio"))
STATE = Path("/state/update.json")
LOCK = threading.Lock()
VERSION_RE = re.compile(r"APP_VERSION',\s*'([^']+)'")

def write_state(data):
    STATE.parent.mkdir(parents=True, exist_ok=True)
    tmp = STATE.with_suffix(".tmp")
    tmp.write_text(json.dumps(data), encoding="utf-8")
    tmp.replace(STATE)

def read_state():
    try:
        return json.loads(STATE.read_text(encoding="utf-8"))
    except Exception:
        return {"status": "idle"}

def git(*args, timeout=30):
    return subprocess.run(["git", "-C", str(PROJECT), *args], text=True,
                          capture_output=True, timeout=timeout, check=True)

def version_from(text):
    match = VERSION_RE.search(text)
    if not match:
        raise RuntimeError("Versienummer niet gevonden in app/index.php")
    return match.group(1)

def worker_alive(state):
    try:
        pid = int(state.get("worker_pid", 0))
        if pid <= 1:
            return False
        os.kill(pid, 0)
        return True
    except (ValueError, TypeError, ProcessLookupError, PermissionError):
        return False

def check_update():
    git("fetch", "--quiet", "origin", "main", timeout=60)
    current_text = (PROJECT / "app/index.php").read_text(encoding="utf-8")
    remote_text = subprocess.run(
        ["git", "-C", str(PROJECT), "show", "origin/main:app/index.php"],
        text=True, capture_output=True, timeout=15, check=True).stdout
    current = version_from(current_text)
    latest = version_from(remote_text)
    local_sha = git("rev-parse", "HEAD").stdout.strip()
    remote_sha = git("rev-parse", "origin/main").stdout.strip()
    return {"current_version": current, "latest_version": latest,
            "update_available": local_sha != remote_sha,
            "current_commit": local_sha[:7], "latest_commit": remote_sha[:7]}

class Handler(BaseHTTPRequestHandler):
    def send_json(self, status, data):
        body = json.dumps(data).encode()
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def do_GET(self):
        if self.path != "/status":
            return self.send_json(404, {"error": "Niet gevonden"})
        self.send_json(200, read_state())

    def do_POST(self):
        if self.path == "/check":
            try:
                self.send_json(200, check_update())
            except Exception as exc:
                self.send_json(502, {"error": "Controleren mislukt: " + str(exc)})
            return
        if self.path == "/update":
            with LOCK:
                state = read_state()
                if state.get("status") == "running":
                    if worker_alive(state):
                        return self.send_json(409, {"error": "Er loopt al een update"})
                    write_state({"status": "error",
                                 "message": "Een eerdere update is voortijdig gestopt. Je kunt opnieuw proberen."})
                try:
                    result = check_update()
                    if not result["update_available"]:
                        return self.send_json(200, {**result, "started": False})
                    write_state({"status": "running", "message": "Update wordt voorbereid",
                                 "current_version": result["current_version"],
                                 "latest_version": result["latest_version"]})
                    subprocess.Popen(["python", "/opt/updater/update_worker.py"],
                                     start_new_session=True,
                                     stdout=subprocess.DEVNULL,
                                     stderr=subprocess.DEVNULL)
                    return self.send_json(202, {"started": True, **result})
                except Exception as exc:
                    self.send_json(502, {"error": "Update kon niet worden gestart: " + str(exc)})
            return
        self.send_json(404, {"error": "Niet gevonden"})

    def log_message(self, fmt, *args):
        print(fmt % args, flush=True)

initial_state = read_state()
if initial_state.get("status") == "running" and not worker_alive(initial_state):
    write_state({"status": "error",
                 "message": "Updater herstart terwijl een update liep. Controleer de versie en probeer opnieuw."})
elif not STATE.exists():
    write_state({"status": "idle"})
ThreadingHTTPServer(("0.0.0.0", 8090), Handler).serve_forever()
