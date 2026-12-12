import json
import os
import re
import subprocess
import threading
import time
from datetime import datetime, timezone
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path

PROJECT = Path(os.environ.get("PROJECT_DIR", "/opt/jee-pi-radio"))
STATE = Path("/state/update.json")
LOG = Path("/state/update.log")
LOCK = threading.Lock()
VERSION_RE = re.compile(r"APP_VERSION',\s*'([^']+)'")

def now():
    return datetime.now(timezone.utc).isoformat()

def write_state(data):
    STATE.parent.mkdir(parents=True, exist_ok=True)
    data.setdefault("updated_at", now())
    tmp = STATE.with_suffix(".tmp")
    tmp.write_text(json.dumps(data, ensure_ascii=False), encoding="utf-8")
    tmp.replace(STATE)

def read_state():
    try:
        return json.loads(STATE.read_text(encoding="utf-8"))
    except Exception:
        return {"status": "idle", "progress": 0}

def git(*args, timeout=30):
    return subprocess.run(["git", "-C", str(PROJECT), *args], text=True,
                          capture_output=True, timeout=timeout, check=True)

def version_from_file(path):
    match = VERSION_RE.search(Path(path).read_text(encoding="utf-8"))
    if not match:
        raise RuntimeError("Versienummer niet gevonden in app/version.php")
    return match.group(1)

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

def check_update():
    branch = git("branch", "--show-current").stdout.strip()
    if branch != "main":
        raise RuntimeError(f"Lokale checkout staat op branch '{branch}', niet op main. Automatische update geblokkeerd.")
    git("fetch", "--quiet", "origin", "main", timeout=90)
    current = version_from_file(PROJECT / "app/version.php")
    remote_text = subprocess.run(
        ["git", "-C", str(PROJECT), "show", "origin/main:app/version.php"],
        text=True, capture_output=True, timeout=15, check=True).stdout
    latest_match = VERSION_RE.search(remote_text)
    if not latest_match:
        raise RuntimeError("Versienummer ontbreekt in origin/main:app/version.php")
    latest = latest_match.group(1)
    local_sha = git("rev-parse", "HEAD").stdout.strip()
    remote_sha = git("rev-parse", "origin/main").stdout.strip()
    return {"current_version": current, "latest_version": latest,
            "update_available": local_sha != remote_sha,
            "current_commit": local_sha[:7], "latest_commit": remote_sha[:7]}

def watch_worker(proc):
    exit_code = proc.wait()
    time.sleep(2)
    current = read_state()
    if current.get("status") == "running" and int(current.get("worker_pid", 0) or 0) == proc.pid:
        try:
            tail = LOG.read_text(encoding="utf-8", errors="replace")[-3000:].strip()
        except OSError:
            tail = ""
        detail = "Update-worker beëindigd met exitcode " + str(exit_code) + " zonder eindstatus."
        if tail:
            detail += "\n\nLaatste workeruitvoer:\n" + tail
        write_state({"status":"error", "stage":"error", "stage_label":"Update afgebroken",
                     "progress":0, "message":"Updateworker onverwacht beëindigd",
                     "error_detail":detail, "completed_at":now(), "worker_exit_code":exit_code})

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
        if self.path == "/check":
            with LOCK:
                state = read_state()
                if state.get("status") == "running" and worker_alive(state):
                    return self.send_json(409, {"error": "Er loopt al een update"})
                try:
                    result = check_update()
                    # Een geslaagde controle maakt een oude foutstatus achterhaald.
                    write_state({"status": "idle", "progress": 0,
                                 "message": "Updatecontrole voltooid",
                                 "current_version": result["current_version"],
                                 "latest_version": result["latest_version"],
                                 "update_available": result["update_available"]})
                    self.send_json(200, result)
                except Exception as exc:
                    self.send_json(502, {"error": "Controleren mislukt: " + str(exc)})
            return
        if self.path == "/update":
            with LOCK:
                state = read_state()
                if state.get("status") == "running" and worker_alive(state):
                    return self.send_json(409, {"error": "Er loopt al een update"})
                try:
                    result = check_update()
                    if not result["update_available"]:
                        return self.send_json(200, {**result, "started": False})
                    LOG.parent.mkdir(parents=True, exist_ok=True)
                    with LOG.open("a", encoding="utf-8") as log_handle:
                        log_handle.write("\n[" + now() + "] Update-worker gestart\n")
                        log_handle.flush()
                        proc = subprocess.Popen(
                            ["python", "/opt/updater/update_worker.py"],
                            start_new_session=True, stdout=log_handle, stderr=subprocess.STDOUT,
                            close_fds=True)
                    token = proc_start_token(proc.pid)
                    threading.Thread(target=watch_worker, args=(proc,), daemon=True).start()
                    write_state({"status": "running", "stage": "starting",
                                 "stage_label": "Updateproces starten", "progress": 2,
                                 "message": "Update wordt voorbereid",
                                 "current_version": result["current_version"],
                                 "latest_version": result["latest_version"],
                                 "started_at": now(), "worker_pid": proc.pid,
                                 "worker_start_token": token})
                    return self.send_json(202, {"started": True, **result})
                except Exception as exc:
                    self.send_json(502, {"error": "Update kon niet worden gestart: " + str(exc)})
            return
        self.send_json(404, {"error": "Niet gevonden"})

    def log_message(self, fmt, *args):
        print(fmt % args, flush=True)

initial_state = read_state()
if initial_state.get("status") == "running" and not worker_alive(initial_state):
    write_state({"status": "error", "stage": "interrupted", "progress": 0,
                 "message": "Updateproces is onverwacht gestopt. Controleer de log en probeer opnieuw.",
                 "error_detail": "Updater herstart terwijl een update liep; er is geen actief workerproces gevonden."})
elif not STATE.exists():
    write_state({"status": "idle", "progress": 0})
ThreadingHTTPServer(("0.0.0.0", 8090), Handler).serve_forever()
