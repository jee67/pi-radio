"""Cross-process, atomic updater state storage."""
import fcntl
import json
import os
import uuid
from pathlib import Path

STATE = Path("/state/update.json")
LOCK = Path("/state/update.lock")


def _read_unlocked():
    try:
        value = json.loads(STATE.read_text(encoding="utf-8"))
        return value if isinstance(value, dict) else {}
    except (OSError, json.JSONDecodeError):
        return {}


def read():
    STATE.parent.mkdir(parents=True, exist_ok=True)
    with LOCK.open("a+") as lock:
        fcntl.flock(lock.fileno(), fcntl.LOCK_SH)
        try:
            return _read_unlocked()
        finally:
            fcntl.flock(lock.fileno(), fcntl.LOCK_UN)


def replace(value):
    STATE.parent.mkdir(parents=True, exist_ok=True)
    with LOCK.open("a+") as lock:
        fcntl.flock(lock.fileno(), fcntl.LOCK_EX)
        try:
            temporary = STATE.with_name(STATE.name + "." + str(os.getpid()) + "." + uuid.uuid4().hex + ".tmp")
            try:
                temporary.write_text(json.dumps(value, ensure_ascii=False), encoding="utf-8")
                os.replace(temporary, STATE)
            finally:
                temporary.unlink(missing_ok=True)
        finally:
            fcntl.flock(lock.fileno(), fcntl.LOCK_UN)


def update(changes=None, *, remove=()):
    """Atomically merge fields into the latest state, or remove selected keys."""
    STATE.parent.mkdir(parents=True, exist_ok=True)
    with LOCK.open("a+") as lock:
        fcntl.flock(lock.fileno(), fcntl.LOCK_EX)
        try:
            value = _read_unlocked()
            if callable(changes):
                value = changes(value) or value
            else:
                value.update(changes or {})
            for key in remove:
                value.pop(key, None)
            temporary = STATE.with_name(STATE.name + "." + str(os.getpid()) + "." + uuid.uuid4().hex + ".tmp")
            try:
                temporary.write_text(json.dumps(value, ensure_ascii=False), encoding="utf-8")
                os.replace(temporary, STATE)
            finally:
                temporary.unlink(missing_ok=True)
            return value
        finally:
            fcntl.flock(lock.fileno(), fcntl.LOCK_UN)
