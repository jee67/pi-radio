import json
import os
import subprocess
import re
from pathlib import Path

PROJECT = Path(os.environ.get("PROJECT_DIR", "/opt/jee-pi-radio"))
STATE = Path("/state/update.json")

def state(status, message, **extra):
    STATE.parent.mkdir(parents=True, exist_ok=True)
    tmp = STATE.with_suffix(".tmp")
    tmp.write_text(json.dumps({"status": status, "message": message, **extra}), encoding="utf-8")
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
    state("success", "Update succesvol geïnstalleerd", installed_version=version or "onbekend")
except Exception as exc:
    state("error", str(exc))
