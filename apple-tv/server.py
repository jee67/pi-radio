"""Optional Apple TV control and AirPlay receiver for Pi Radio."""
import asyncio, os, shutil, signal, subprocess, time, secrets
from pathlib import Path
from typing import Optional
import pyatv
from pyatv import const
from pyatv.storage.file_storage import FileStorage
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel

app=FastAPI(title="Pi Radio Apple TV")
MPD_HOST=os.getenv("MPD_HOST","127.0.0.1"); MPD_PORT=int(os.getenv("MPD_PORT","6600"))
AIRPLAY_NAME=os.getenv("AIRPLAY_NAME","Pi Radio AirPlay")
ALSA_DEVICE=os.getenv("AIRPLAY_ALSA_DEVICE","hw:CARD=sndrpihifiberry,DEV=0")
DATA=Path(os.getenv("APPLE_TV_STATE_DIR","/data")); STORAGE_FILE=DATA/"pyatv.json"
storage=FileStorage(str(STORAGE_FILE)); atv=None; pairings={}; shairport:Optional[subprocess.Popen]=None; nqptp_process:Optional[subprocess.Popen]=None
lock=asyncio.Lock()
class PairStart(BaseModel):
 identifier:str
 protocol:str="mrp"
class PairFinish(BaseModel):
 identifier:str
 pin:Optional[int]=None
 protocol:str="mrp"
class RemoteCommand(BaseModel):
 command:str
class Source(BaseModel):
 source:str

def mpd(command):
 import socket
 with socket.create_connection((MPD_HOST,MPD_PORT),timeout=4) as sock:
  f=sock.makefile("rwb",buffering=0)
  if not f.readline().startswith(b"OK MPD"): raise RuntimeError("Invalid MPD greeting")
  f.write((command+"\n").encode())
  while True:
   line=f.readline()
   if not line or line in (b"OK\n",b"ACK\n"): break
   if line.startswith(b"ACK"): raise RuntimeError(line.decode())

def protocol_from_name(name):
 mapping={"mrp":const.Protocol.MRP,"airplay":const.Protocol.AirPlay,"companion":const.Protocol.Companion,"dmap":const.Protocol.DMAP}
 if name not in mapping: raise HTTPException(422,"Unsupported pairing protocol")
 return mapping[name]

@app.get("/health")
async def health():
 return {"ok":True,"paired":STORAGE_FILE.exists(),"airplay_running":bool(shairport and shairport.poll() is None)}

@app.get("/devices")
async def devices():
 try:
  found=await pyatv.scan(asyncio.get_running_loop(),timeout=6)
  return {"devices":[{"name":d.name,"address":str(d.address),"identifier":d.identifier,"model":str(d.device_info.model),"services":[{"protocol":s.protocol.name,"pairing":s.pairing.name} for s in d.services]} for d in found]}
 except Exception as e: raise HTTPException(503,f"Discovery failed: {e}")

@app.post("/pair/start")
async def pair_start(req:PairStart):
 proto=protocol_from_name(req.protocol)
 found=await pyatv.scan(asyncio.get_running_loop(),timeout=6,identifier=req.identifier)
 if not found: raise HTTPException(404,"Apple TV not found")
 conf=found[0]; service=conf.get_service(proto)
 if service is None: raise HTTPException(400,"Selected protocol is not advertised")
 if service.pairing not in (const.PairingRequirement.Optional,const.PairingRequirement.Mandatory): raise HTTPException(400,"Pairing is not supported or required")
 try:
  handler=await pyatv.pair(conf,proto,asyncio.get_running_loop(),storage=storage)
  await handler.begin()
  generated_pin=None
  if not handler.device_provides_pin:
   generated_pin=secrets.randbelow(9000)+1000
   handler.pin(generated_pin)
  pairings[(req.identifier,req.protocol)]=(handler,conf,handler.device_provides_pin)
  return {"started":True,"device_provides_pin":handler.device_provides_pin,"pin_to_enter_on_device":generated_pin,"protocol":req.protocol}
 except Exception as e: raise HTTPException(503,f"Could not start pairing: {e}")

@app.post("/pair/finish")
async def pair_finish(req:PairFinish):
 key=(req.identifier,req.protocol); entry=pairings.get(key)
 if not entry: raise HTTPException(409,"Start pairing first")
 handler,conf,device_provides_pin=entry
 try:
  if device_provides_pin:
   if req.pin is None: raise HTTPException(422,"Enter the PIN shown on Apple TV")
   handler.pin(req.pin)
  await handler.finish()
  if not handler.has_paired: raise RuntimeError("Pairing was not accepted")
  await storage.save()
  return {"paired":True,"protocol":req.protocol}
 except Exception as e: raise HTTPException(400,f"Pairing failed: {e}")
 finally:
  await handler.close(); pairings.pop(key,None)

async def connected():
 global atv
 if atv: return atv
 await storage.load()
 found=await pyatv.scan(asyncio.get_running_loop(),timeout=6,storage=storage)
 for conf in found:
  try:
   atv=await pyatv.connect(conf,asyncio.get_running_loop(),storage=storage); return atv
  except Exception: continue
 raise HTTPException(409,"No paired Apple TV found. Discover and pair it first.")

@app.get("/status")
async def status():
 global atv
 try:
  device=await connected(); playing=await device.metadata.playing(); app_info=await device.metadata.app
  return {"connected":True,"state":playing.device_state.name,"title":playing.title,"artist":playing.artist,"album":playing.album,"genre":playing.genre,"position":playing.position,"total_time":playing.total_time,"app":app_info.name if app_info else None,"app_identifier":app_info.identifier if app_info else None}
 except HTTPException: raise
 except Exception as e:
  atv=None; raise HTTPException(503,f"Apple TV status unavailable: {e}")


@app.get("/apps")
async def apps():
 try:
  device=await connected()
  result=await device.apps.app_list()
  return {"apps":[{"name":item.name,"identifier":item.identifier} for item in result]}
 except HTTPException: raise
 except Exception as e: raise HTTPException(503,f"Could not list Apple TV apps: {e}")

class LaunchApp(BaseModel):
 identifier:str

@app.post("/apps/launch")
async def launch_app(req:LaunchApp):
 try:
  device=await connected()
  await device.apps.launch_app(req.identifier)
  return {"ok":True}
 except HTTPException: raise
 except Exception as e: raise HTTPException(503,f"Could not launch Apple TV app: {e}")
\n@app.post("/remote")
async def remote(req:RemoteCommand):
 allowed={"play","pause","stop","next","previous","up","down","left","right","select","menu","home"}
 if req.command not in allowed: raise HTTPException(422,"Unsupported command")
 try:
  device=await connected(); await getattr(device.remote_control,req.command)(); return {"ok":True}
 except HTTPException: raise
 except Exception as e: raise HTTPException(503,f"Remote command failed: {e}")

def start_airplay():
 global shairport, nqptp_process
 if shairport and shairport.poll() is None: return
 mpd("stop")
 nqptp_binary=shutil.which("nqptp")
 if not nqptp_binary: raise RuntimeError("NQPTP is not installed; AirPlay 2 requires it")
 if nqptp_process is None or nqptp_process.poll() is not None:
  nqptp_process=subprocess.Popen([nqptp_binary,"-v"],stdout=subprocess.DEVNULL,stderr=subprocess.STDOUT,start_new_session=True)
 time.sleep(1)
 binary=shutil.which("shairport-sync")
 if not binary: raise RuntimeError("Shairport Sync is not installed")
 shairport=subprocess.Popen([binary,"-a",AIRPLAY_NAME,"-o","alsa","--", "-d",ALSA_DEVICE],stdout=subprocess.DEVNULL,stderr=subprocess.STDOUT,start_new_session=True)
 time.sleep(1)
 if shairport.poll() is not None: raise RuntimeError("Shairport Sync exited during startup")

def stop_airplay():
 global shairport
 if shairport and shairport.poll() is None:
  shairport.send_signal(signal.SIGTERM)
  try: shairport.wait(timeout=8)
  except subprocess.TimeoutExpired: shairport.kill(); shairport.wait()
 shairport=None

@app.post("/source")
async def set_source(req:Source):
 async with lock:
  if req.source=="airplay":
   try: start_airplay()
   except Exception as e: raise HTTPException(503,f"AirPlay start failed: {e}")
   return {"source":"airplay","ok":True}
  if req.source=="radio":
   stop_airplay()
   try: mpd("status")
   except Exception as e: raise HTTPException(503,f"MPD unavailable: {e}")
   return {"source":"radio","ok":True}
  raise HTTPException(422,"Source must be radio or airplay")

@app.on_event("shutdown")
async def shutdown():
 stop_airplay()
 if atv: atv.close()
