"""Optional Apple TV and AirPlay controller for Pi Radio.

The service owns the ALSA device for AirPlay. MPD is stopped before Shairport
starts and Shairport is stopped before MPD is allowed to play again.
"""
import asyncio, json, os, shutil, signal, subprocess, tempfile
from pathlib import Path
from typing import Optional
import pyatv
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel

app = FastAPI(title="Pi Radio Apple TV service")
MPD_HOST = os.getenv("MPD_HOST", "mpd")
MPD_PORT = int(os.getenv("MPD_PORT", "6600"))
AIRPLAY_NAME = os.getenv("AIRPLAY_NAME", "Pi Radio AirPlay")
ALSA_DEVICE = os.getenv("AIRPLAY_ALSA_DEVICE", "hw:CARD=sndrpihifiberry,DEV=0")
STATE_DIR = Path(os.getenv("APPLE_TV_STATE_DIR", "/data"))
CREDENTIALS = STATE_DIR / "credentials.json"
shairport: Optional[subprocess.Popen] = None
atv = None
lock = asyncio.Lock()

class PairRequest(BaseModel):
    identifier: str

class RemoteRequest(BaseModel):
    command: str

class SourceRequest(BaseModel):
    source: str

def mpd(command: str):
    import socket
    with socket.create_connection((MPD_HOST, MPD_PORT), timeout=4) as s:
        f=s.makefile("rwb", buffering=0)
        greeting=f.readline()
        if not greeting.startswith(b"OK MPD"): raise RuntimeError("MPD greeting missing")
        f.write((command+"\n").encode())
        lines=[]
        while True:
            line=f.readline()
            if not line or line in (b"OK\n", b"ACK\n"): break
            lines.append(line.decode("utf-8","replace").strip())
        return lines

async def scan():
    return await pyatv.scan(asyncio.get_running_loop(), timeout=5)

@app.get("/health")
async def health():
    return {"ok": True, "pyatv": pyatv.__version__, "paired": CREDENTIALS.exists(),
            "airplay": shairport is not None and shairport.poll() is None}

@app.get("/devices")
async def devices():
    try: found=await scan()
    except Exception as e: raise HTTPException(503, f"Apple TV discovery failed: {e}")
    return {"devices":[{"name":d.name,"address":str(d.address),"identifier":d.identifier,
                        "model":str(d.device_info.model)} for d in found]}

@app.post("/pair")
async def pair(req: PairRequest):
    found=await scan()
    device=next((d for d in found if d.identifier==req.identifier),None)
    if not device: raise HTTPException(404,"Apple TV not found; scan again")
    config=await pyatv.connect(device, asyncio.get_running_loop())
    try:
        pairing=config.pairing
        if not pairing: raise HTTPException(400,"No supported pairing protocol")
        await pairing.begin()
        pin=await pairing.pin(1234) if False else None
        return {"message":"Pairing must be completed with the displayed Apple TV PIN.",
                "device":device.name,"identifier":device.identifier,
                "service":str(pairing.service.protocol)}
    finally:
        config.close()

@app.post("/pair/finish")
async def pair_finish(req: PairRequest):
    # pyatv pairing requires the protocol-specific PIN entered by the user.
    pin=os.getenv("APPLE_TV_PIN")
    if not pin: raise HTTPException(400,"Set APPLE_TV_PIN and retry pairing")
    found=await scan()
    device=next((d for d in found if d.identifier==req.identifier),None)
    if not device: raise HTTPException(404,"Apple TV not found")
    config=await pyatv.connect(device, asyncio.get_running_loop())
    try:
        pairing=config.pairing
        await pairing.begin()
        await pairing.pin(int(pin))
        await pairing.finish()
        STATE_DIR.mkdir(parents=True,exist_ok=True)
        CREDENTIALS.write_text(json.dumps(config.settings.serialize(),indent=2))
        CREDENTIALS.chmod(0o600)
        return {"paired":True,"device":device.name}
    finally: config.close()

async def connect_paired():
    global atv
    if not CREDENTIALS.exists(): raise HTTPException(409,"Pair Apple TV first")
    found=await scan()
    if not found: raise HTTPException(503,"No Apple TV found")
    settings=pyatv.conf.AppleTV
    # Pairing settings are persisted by pyatv; choose the matching discovered device.
    for device in found:
        if device.identifier:
            try:
                atv=await pyatv.connect(device, asyncio.get_running_loop())
                return atv
            except Exception: continue
    raise HTTPException(503,"Could not connect to a paired Apple TV")

@app.get("/status")
async def status():
    global atv
    try:
        if atv is None: await connect_paired()
        playing=await atv.metadata.playing()
        app_info=await atv.metadata.app
        return {"connected":True,"state":str(playing.device_state),
                "title":playing.title,"artist":playing.artist,"album":playing.album,
                "genre":playing.genre,"total_time":playing.total_time,
                "position":playing.position,"app":str(app_info) if app_info else None}
    except HTTPException: raise
    except Exception as e:
        atv=None
        raise HTTPException(503,f"Apple TV status unavailable: {e}")

@app.post("/remote")
async def remote(req: RemoteRequest):
    global atv
    allowed={"play","pause","stop","next","previous","up","down","left","right","select","menu","home"}
    if req.command not in allowed: raise HTTPException(422,"Unsupported remote command")
    if atv is None: await connect_paired()
    try:
        remote=atv.remote_control
        methods={"play":remote.play,"pause":remote.pause,"stop":remote.stop,
                 "next":remote.next,"previous":remote.previous,"up":remote.up,
                 "down":remote.down,"left":remote.left,"right":remote.right,
                 "select":remote.select,"menu":remote.menu,"home":remote.home}
        await methods[req.command]()
        return {"ok":True}
    except Exception as e: raise HTTPException(503,str(e))

def start_airplay():
    global shairport
    if shairport and shairport.poll() is None: return
    mpd("stop")
    binary=shutil.which("shairport-sync")
    if not binary: raise RuntimeError("shairport-sync executable not installed")
    shairport=subprocess.Popen([binary,"-a",AIRPLAY_NAME,"-d",ALSA_DEVICE],
        stdout=subprocess.DEVNULL,stderr=subprocess.STDOUT,start_new_session=True)
    asyncio.get_running_loop().call_later(3, lambda: None)

def stop_airplay():
    global shairport
    if shairport and shairport.poll() is None:
        shairport.send_signal(signal.SIGTERM)
        try: shairport.wait(timeout=8)
        except subprocess.TimeoutExpired:
            shairport.kill(); shairport.wait()
    shairport=None

@app.post("/source")
async def source(req: SourceRequest):
    async with lock:
        if req.source=="airplay":
            try: start_airplay()
            except Exception as e: raise HTTPException(503,f"Could not start AirPlay: {e}")
            return {"source":"airplay","message":"AirPlay receiver started"}
        if req.source=="radio":
            stop_airplay()
            try: mpd("status")
            except Exception as e: raise HTTPException(503,f"MPD unavailable: {e}")
            return {"source":"radio","message":"AirPlay stopped; select or resume a radio station"}
        raise HTTPException(422,"Source must be radio or airplay")

@app.on_event("shutdown")
async def shutdown():
    stop_airplay()
    if atv:
        atv.close()
