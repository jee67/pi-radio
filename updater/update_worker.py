import json
import os
import subprocess
import re
import time
import urllib.request
from pathlib import Path

PROJECT = Path(os.environ.get("PROJECT_DIR", "/opt/jee-pi-radio"))
STATE = Path("/state/update.json")

def state(status, message, **extra):
    STATE.parent.mkdir(parents=True, exist_ok=True)
    tmp = STATE.with_suffix(".tmp")
    payload = {"status": status, "message": message, **extra}
    if status == "running":
        payload["worker_pid"] = os.getpid()
    tmp.write_text(json.dumps(payload), encoding="utf-8")
    tmp.replace(STATE)

def run(args, timeout=900):
    return subprocess.run(args, cwd=PROJECT, text=True, capture_output=True,
                          timeout=timeout, check=True)

try:
    state("running", "Nieuwe code ophalen")
    run(["git", "fetch", "origin", "main"], 90)
    dirty = run(["git", "status", "--porcelain"], 30).stdout.strip()
    if dirty:
        raise RuntimeError("Lokale bestanden zijn gewijzigd. Automatische update afgebroken om wijzigingen te beschermen.")
    run(["git", "merge", "--ff-only", "origin/main"], 90)
    state("running", "Nieuwe versie bouwen en starten")
    result = run(["docker", "compose", "up", "-d", "--build", "app"], 900)
    version_match = re.search(r"APP_VERSION',\s*'([^']+)'", (PROJECT / "app/index.php").read_text(encoding="utf-8"))
    version = version_match.group(1) if version_match else "onbekend"
    # Do not report success until the newly started app container serves the expected version.
    expected = version or "onbekend"
    deadline = time.monotonic() + 120
    actual = None
    while time.monotonic() < deadline:
        try:
            with urllib.request.urlopen("http://app/api.php?action=version", timeout=5) as response:
                payload = json.loads(response.read().decode("utf-8"))
            actual = payload.get("version")
            if actual == expected:
                break
        except Exception:
            pass
        time.sleep(2)
    if actual != expected:
        raise RuntimeError(f"Nieuwe applicatieversie niet bevestigd: verwacht {expected}, ontvangen {actual or 'geen antwoord'}")
    state("success", "Update succesvol geïnstalleerd en gecontroleerd", installed_version=actual)
except Exception as exc:
    state("error", str(exc))
