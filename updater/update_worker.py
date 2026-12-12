import json
import os
import re
import signal
import subprocess
import time
import uuid
import urllib.request
from datetime import datetime, timezone
from pathlib import Path

PROJECT = Path(os.environ.get("PROJECT_DIR", "/opt/jee-pi-radio"))
STATE = Path("/state/update.json")
LOG = Path("/state/update.log")
VERSION_RE = re.compile(r"APP_VERSION',\s*'([^']+)'")
COMMAND_TIMEOUT = 900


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
    try:
        previous = json.loads(STATE.read_text(encoding="utf-8"))
        if not isinstance(previous, dict):
            previous = {}
    except (OSError, json.JSONDecodeError):
        previous = {}
    payload = {**previous, "status": status, "message": message, "updated_at": now(), **extra}
    if status == "running":
        payload["worker_pid"] = os.getpid()
        payload["worker_start_token"] = proc_start_token(os.getpid())
    tmp = STATE.with_name(STATE.name + "." + str(os.getpid()) + "." + uuid.uuid4().hex + ".tmp")
    try:
        tmp.write_text(json.dumps(payload, ensure_ascii=False), encoding="utf-8")
        os.replace(tmp, STATE)
    finally:
        tmp.unlink(missing_ok=True)


def record_timing(stage, elapsed_seconds):
    """Persist cumulative per-stage timings without changing update status."""
    try:
        payload = json.loads(STATE.read_text(encoding="utf-8"))
        if not isinstance(payload, dict):
            payload = {}
    except (OSError, json.JSONDecodeError):
        payload = {}
    timings = payload.get("stage_timings")
    if not isinstance(timings, dict):
        timings = {}
    previous = timings.get(stage, {})
    if not isinstance(previous, dict):
        previous = {}
    timings[stage] = {
        "last_seconds": round(elapsed_seconds, 2),
        "total_seconds": round(float(previous.get("total_seconds", 0)) + elapsed_seconds, 2),
        "runs": int(previous.get("runs", 0)) + 1,
    }
    payload["stage_timings"] = timings
    payload["updated_at"] = now()
    temporary = STATE.with_name(STATE.name + "." + str(os.getpid()) + ".timing.tmp")
    try:
        temporary.write_text(json.dumps(payload, ensure_ascii=False), encoding="utf-8")
        os.replace(temporary, STATE)
    finally:
        temporary.unlink(missing_ok=True)


def log_tail(limit=5000):
    try:
        return LOG.read_text(encoding="utf-8", errors="replace")[-limit:].strip()
    except OSError:
        return ""


def run(args, timeout=COMMAND_TIMEOUT, stage=None, label=None, progress=None):
    if stage:
        state("running", label or stage, stage=stage, stage_label=label or stage,
              progress=progress if progress is not None else 0)
    LOG.parent.mkdir(parents=True, exist_ok=True)
    started = time.monotonic()
    with LOG.open("a", encoding="utf-8", buffering=1) as log:
        log.write(f"\n[{now()}] START: {' '.join(args)}\n")
        proc = subprocess.Popen(
            args, cwd=PROJECT, text=True, stdout=log, stderr=subprocess.STDOUT,
            start_new_session=True,
            env={**os.environ, "BUILDKIT_PROGRESS": "plain", "COMPOSE_PROGRESS": "plain"},
        )
        while proc.poll() is None:
            elapsed = int(time.monotonic() - started)
            if stage:
                latest_lines = log_tail(800).splitlines()
                latest = latest_lines[-1].strip() if latest_lines else label or stage
                state("running", f"{label or stage} ({elapsed}s): {latest[-180:]}",
                      stage=stage, stage_label=label or stage,
                      progress=progress if progress is not None else 0,
                      build_elapsed_seconds=elapsed, log_tail=log_tail(1200))
            if elapsed >= timeout:
                try:
                    os.killpg(proc.pid, signal.SIGTERM)
                except ProcessLookupError:
                    pass
                try:
                    proc.wait(timeout=10)
                except subprocess.TimeoutExpired:
                    try:
                        os.killpg(proc.pid, signal.SIGKILL)
                    except ProcessLookupError:
                        pass
                    proc.wait()
                record_timing(stage or "command", time.monotonic() - started)
                raise RuntimeError(f"Time-out na {timeout} seconden: {' '.join(args)}")
            time.sleep(2)
        elapsed = time.monotonic() - started
        record_timing(stage or "command", elapsed)
        log.write(f"\n[{now()}] EXITCODE {proc.returncode} (duur {elapsed:.2f}s)\n")
        if proc.returncode:
            raise RuntimeError(
                f"Commando mislukt (exit {proc.returncode}): {' '.join(args)}\n{log_tail()[-3500:]}"
            )
    return proc.returncode


def version_from_file():
    text = (PROJECT / "app/version.php").read_text(encoding="utf-8")
    match = VERSION_RE.search(text)
    if not match:
        raise RuntimeError("APP_VERSION ontbreekt in app/version.php.")
    return match.group(1)


def verify_app(expected):
    deadline = time.monotonic() + 180
    last_error = "Geen API-antwoord"
    while time.monotonic() < deadline:
        try:
            request = urllib.request.Request(
                "http://app/api.php?action=version",
                headers={"Cache-Control": "no-cache"},
            )
            with urllib.request.urlopen(request, timeout=5) as response:
                payload = json.loads(response.read().decode("utf-8"))
            actual = payload.get("version")
            if actual == expected:
                return actual
            last_error = f"API meldt {actual or 'geen versie'}, verwacht {expected}"
        except Exception as exc:
            last_error = str(exc)
        time.sleep(2)
    raise RuntimeError(f"Nieuwe applicatieversie niet bevestigd: {last_error}")


def main():
    state("running", "Repository controleren", stage="validate",
          stage_label="Repository controleren", progress=5)
    branch = subprocess.run(
        ["git", "-C", str(PROJECT), "branch", "--show-current"],
        text=True, capture_output=True, check=True, timeout=20,
    ).stdout.strip()
    if branch != "main":
        raise RuntimeError(f"Veiligheidsstop: lokale branch is '{branch}', niet 'main'.")
    dirty = subprocess.run(
        ["git", "-C", str(PROJECT), "status", "--porcelain"],
        text=True, capture_output=True, check=True, timeout=30,
    ).stdout.strip()
    if dirty:
        raise RuntimeError("Lokale bestanden zijn gewijzigd; automatische update afgebroken.")
    run(["git", "fetch", "origin", "main"], 120, "fetch",
        "Nieuwe code ophalen van GitHub", 15)
    ahead_behind = subprocess.run(
        ["git", "-C", str(PROJECT), "rev-list", "--left-right", "--count", "HEAD...origin/main"],
        text=True, capture_output=True, check=True, timeout=20,
    ).stdout.split()
    ahead, behind = int(ahead_behind[0]), int(ahead_behind[1])
    if ahead:
        raise RuntimeError(f"Lokale main loopt {ahead} commit(s) voor op origin/main; update geblokkeerd.")
    if not behind:
        raise RuntimeError("Er staat geen nieuwere versie op origin/main.")
    run(["git", "merge", "--ff-only", "origin/main"], 120, "fast-forward",
        "Lokale main-branch veilig bijwerken", 30)

    expected = version_from_file()
    run(["docker", "compose", "up", "-d", "--build", "--no-deps", "app"],
        900, "build", "Applicatie bouwen en starten", 55)
    state("running", "Nieuwe applicatieversie controleren", stage="verify",
          stage_label="Applicatieversie verifiëren", progress=82)
    verify_started = time.monotonic()
    actual = verify_app(expected)
    record_timing("verify", time.monotonic() - verify_started)

    # The worker must never replace its own container. A separate supervisor
    # container observes this durable flag and recreates the updater service.
    state("success", "Applicatie bijgewerkt; updater wordt vernieuwd",
          stage="complete", stage_label="Gereed", progress=100,
          installed_version=actual, completed_at=now(),
          updater_restart_pending=True)


if __name__ == "__main__":
    try:
        main()
    except Exception as exc:
        detail = str(exc)
        tail = log_tail()
        if tail:
            detail += "\n\nLaatste uitvoer:\n" + tail
        state("error", detail[-6000:], stage="error",
              stage_label="Update afgebroken", progress=0,
              error_detail=detail[-6000:], completed_at=now())
