import json
import os
import re
import subprocess
import time
import urllib.request
from datetime import datetime, timezone
from pathlib import Path

PROJECT = Path(os.environ.get("PROJECT_DIR", "/opt/jee-pi-radio"))
STATE = Path("/state/update.json")
LOG = Path("/state/update.log")
VERSION_RE = re.compile(r"APP_VERSION',\s*'([^']+)'")

def now():
    return datetime.now(timezone.utc).isoformat()

def proc_start_token(pid):
    try:
        raw = Path(f"/proc/{pid}/stat").read_text()
        fields = raw[raw.rfind(")") + 2:].split()
        return fields[19]
    except (OSError, IndexError):
        return None

def state(status, message, **extra):
    STATE.parent.mkdir(parents=True, exist_ok=True)
    payload = {"status": status, "message": message, "updated_at": now(), **extra}
    if status == "running":
        payload["worker_pid"] = os.getpid()
        payload["worker_start_token"] = proc_start_token(os.getpid())
    tmp = STATE.with_suffix(".tmp")
    tmp.write_text(json.dumps(payload, ensure_ascii=False), encoding="utf-8")
    tmp.replace(STATE)

def log_tail(limit=1800):
    try:
        return LOG.read_text(encoding="utf-8", errors="replace")[-limit:].strip()
    except OSError:
        return ""

def run(args, timeout=900, stage=None, label=None, progress=None):
    if stage:
        state("running", label or stage, stage=stage, stage_label=label or stage,
              progress=progress if progress is not None else 0)
    LOG.parent.mkdir(parents=True, exist_ok=True)
    started = time.monotonic()
    with LOG.open("a", encoding="utf-8", buffering=1) as log:
        log.write("\n[" + now() + "] START: " + " ".join(args) + "\n")
        if stage == "build":
            proc = subprocess.Popen(args, cwd=PROJECT, text=True, stdout=log,
                                    stderr=subprocess.STDOUT,
                                    env={**os.environ, "BUILDKIT_PROGRESS": "plain"})
            while proc.poll() is None:
                elapsed = int(time.monotonic() - started)
                lines = log_tail(500).splitlines()
                latest = lines[-1].strip() if lines else "Docker bouwt de applicatie"
                state("running", "Bouwen (" + str(elapsed) + "s): " + latest[-160:],
                      stage="build", stage_label="Applicatie bouwen",
                      progress=55, build_elapsed_seconds=elapsed)
                if elapsed >= timeout:
                    proc.terminate()
                    try:
                        proc.wait(timeout=10)
                    except subprocess.TimeoutExpired:
                        proc.kill()
                        proc.wait()
                    raise RuntimeError("Time-out na " + str(timeout) + " seconden: " + " ".join(args))
                time.sleep(3)
            result = subprocess.CompletedProcess(args, proc.returncode, stdout="", stderr="")
        else:
            result = subprocess.run(args, cwd=PROJECT, text=True, capture_output=True,
                                    timeout=timeout, check=False)
            if result.stdout:
                log.write(result.stdout)
            if result.stderr:
                log.write(result.stderr)
        log.write("\n[" + now() + "] EXITCODE " + str(result.returncode) + "\n")
        if result.returncode:
            detail = (result.stderr or result.stdout or log_tail()).strip()
            raise RuntimeError("Commando mislukt (exit " + str(result.returncode) + "): " + " ".join(args) + ". " + detail[-1800:])
    return result

try:
    state("running", "Repository controleren", stage="validate", stage_label="Repository controleren", progress=5)
    branch = run(["git", "branch", "--show-current"], 20).stdout.strip()
    if branch != "main":
        raise RuntimeError(f"Veiligheidsstop: lokale branch is '{branch}', niet 'main'.")
    dirty = run(["git", "status", "--porcelain"], 30).stdout.strip()
    if dirty:
        raise RuntimeError("Lokale bestanden zijn gewijzigd. Automatische update afgebroken om wijzigingen te beschermen.")
    run(["git", "fetch", "origin", "main"], 90, "fetch", "Nieuwe code ophalen van GitHub", 20)
    run(["git", "merge", "--ff-only", "origin/main"], 90, "fast-forward", "Lokale main-branch veilig bijwerken", 38)
    state("running", "Nieuwe applicatie bouwen", stage="build", stage_label="Nieuwe applicatie bouwen en starten", progress=55)
    run(["docker", "compose", "up", "-d", "--build", "app"], 900, "build", "Applicatie bouwen", 55)
    version_text = (PROJECT / "app/version.php").read_text(encoding="utf-8")
    match = VERSION_RE.search(version_text)
    if not match:
        raise RuntimeError("APP_VERSION ontbreekt in app/version.php na de update.")
    expected = match.group(1)
    state("running", "Controleren of de nieuwe versie actief is", stage="verify", stage_label="Nieuwe applicatieversie verifiëren", progress=82)
    deadline = time.monotonic() + 150
    actual = None
    last_error = None
    while time.monotonic() < deadline:
        try:
            request = urllib.request.Request("http://app/api.php?action=version",
                                             headers={"Cache-Control": "no-cache"})
            with urllib.request.urlopen(request, timeout=5) as response:
                payload = json.loads(response.read().decode("utf-8"))
            actual = payload.get("version")
            if actual == expected:
                break
            last_error = f"API meldt {actual or 'geen versie'}, verwacht {expected}"
        except Exception as exc:
            last_error = str(exc)
        time.sleep(2)
    if actual != expected:
        raise RuntimeError(f"Nieuwe applicatieversie niet bevestigd: verwacht {expected}; {last_error or 'geen antwoord'}")
    state("success", "Update succesvol geïnstalleerd en gecontroleerd",
          stage="complete", stage_label="Gereed", progress=100,
          installed_version=actual, completed_at=now())
except Exception as exc:
    detail = str(exc)
    tail = log_tail()
    if tail:
        detail += "\n\nLaatste uitvoer:\n" + tail
    state("error", detail[-4000:], stage="error", stage_label="Update afgebroken",
          progress=0, error_detail=detail[-4000:], completed_at=now())
