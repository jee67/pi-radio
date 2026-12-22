"""Optional Apple TV control and AirPlay receiver for Pi Radio."""
import asyncio, os, shutil, signal, subprocess, time, secrets, logging
from pathlib import Path
from typing import Optional
import pyatv
from pyatv import const
from pyatv.storage.file_storage import FileStorage
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel

app=FastAPI(title="Pi Radio Apple TV")
logger=logging.getLogger("apple_tv")
MPD_HOST=os.getenv("MPD_HOST","127.0.0.1"); MPD_PORT=int(os.getenv("MPD_PORT","6600"))
AIRPLAY_NAME=os.getenv("AIRPLAY_NAME","Pi Radio AirPlay")
ALSA_DEVICE=os.getenv("AIRPLAY_ALSA_DEVICE","hw:CARD=sndrpihifiberry,DEV=0")
DATA=Path(os.getenv("APPLE_TV_STATE_DIR","/data")); STORAGE_FILE=DATA/"pyatv.json"
storage: Optional[FileStorage] = None
atv=None; pairings={}; shairport:Optional[subprocess.Popen]=None
# Runtime override: pyatv feature flags can overstate Companion app-list support.
# Once the actual request fails, keep the list capability disabled for this process.
app_list_runtime_supported: Optional[bool]=None
lock=asyncio.Lock()

@app.on_event("startup")
async def startup():
 global storage
 DATA.mkdir(parents=True, exist_ok=True)
 storage=FileStorage(str(STORAGE_FILE), asyncio.get_running_loop())
 await storage.load()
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
  return {"devices":[{"name":d.name,"address":str(d.address),"identifier":d.identifier,"model":str(d.device_info.model),"services":[{"protocol":s.protocol.name,"pairing":s.pairing.name,"pairable":s.pairing in (const.PairingRequirement.Optional,const.PairingRequirement.Mandatory)} for s in d.services]} for d in found]}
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
 if storage is None:
  raise HTTPException(503,"Apple TV storage is not initialized")

 # This controller is intended to operate the Companion-paired Apple TV.
 # Scanning every protocol lets pyatv build a multi-protocol facade and may
 # select another saved service/device than the one the user paired here.
 found=await pyatv.scan(
  asyncio.get_running_loop(),
  timeout=6,
  protocol=const.Protocol.Companion,
  storage=storage
 )
 paired=[]
 for conf in found:
  service=conf.get_service(const.Protocol.Companion)
  if service is not None and service.credentials:
   paired.append(conf)

 if not paired:
  raise HTTPException(
   409,
   "No Apple TV with saved Companion credentials found. Pair the Companion protocol first."
  )
 if len(paired)>1:
  names=", ".join(f"{conf.name} ({conf.identifier})" for conf in paired)
  raise HTTPException(
   409,
   f"Multiple Companion-paired Apple TVs found; refusing an ambiguous connection: {names}"
  )

 try:
  atv=await pyatv.connect(
   paired[0],
   asyncio.get_running_loop(),
   protocol=const.Protocol.Companion,
   storage=storage
  )
  return atv
 except Exception as e:
  atv=None
  raise HTTPException(503,f"Could not connect to the Companion-paired Apple TV: {e}")

def feature_supported(device, feature_name):
 """Return True only when pyatv explicitly reports a feature as available.

 Unknown and temporarily unavailable features must not be presented as
 usable controls. This check is intentionally fail-closed and does not
 establish or modify the underlying Apple TV connection.
 """
 try:
  feature=device.features.get_feature(feature_name)
  return feature.state == const.FeatureState.Available
 except Exception:
  return False

@app.get("/capabilities")
async def capabilities():
 device=await connected()
 remote_features={
  "home":const.FeatureName.Home,"menu":const.FeatureName.Menu,
  "up":const.FeatureName.Up,"down":const.FeatureName.Down,
  "left":const.FeatureName.Left,"right":const.FeatureName.Right,
  "select":const.FeatureName.Select,"play":const.FeatureName.Play
 }
 list_supported=feature_supported(device,const.FeatureName.AppList) and app_list_runtime_supported is not False
 return {
  "apps":{
   "list":list_supported,
   "launch":feature_supported(device,const.FeatureName.LaunchApp)
  },
  "remote":{name:feature_supported(device,feature) for name,feature in remote_features.items()}
 }

@app.get("/status")
async def status():
 try:
  device=await connected()
  # Companion can provide remote control without supporting playback metadata.
  # A metadata limitation must not be reported as a lost Apple TV connection.
  playing=None
  try:
   playing=await device.metadata.playing()
  except Exception:
   pass
  try:
   app_info=await device.metadata.app
  except Exception:
   app_info=None
  return {
   "connected":True,
   "state":playing.device_state.name if playing and playing.device_state else "Idle",
   "title":playing.title if playing else None,
   "artist":playing.artist if playing else None,
   "album":playing.album if playing else None,
   "genre":playing.genre if playing else None,
   "position":playing.position if playing else None,
   "total_time":playing.total_time if playing else None,
   "app":app_info.name if app_info else None,
   "app_identifier":app_info.identifier if app_info else None
  }
 except HTTPException: raise
 except Exception as e:
  atv=None
  raise HTTPException(503,f"Apple TV connection unavailable: {e}")

# Curated, user-facing shortcuts for devices where tvOS refuses the Companion
# FetchLaunchableApplicationsEvent. Identifiers remain an implementation detail.
# Apple-published tvOS identifiers plus third-party identifiers documented by pyatv.
APP_CATALOG = [
 {"name":"Netflix","identifier":"com.netflix.Netflix","category":"Streaming"},
 {"name":"YouTube","identifier":"com.google.ios.youtube","category":"Streaming"},
 {"name":"Plex","identifier":"com.plexapp.plex","category":"Streaming"},
 {"name":"Apple TV","identifier":"com.apple.TVWatchList","category":"Apple"},
 {"name":"App Store","identifier":"com.apple.TVAppStore","category":"Apple"},
 {"name":"Films","identifier":"com.apple.TVMovies","category":"Apple"},
 {"name":"Muziek","identifier":"com.apple.TVMusic","category":"Apple"},
 {"name":"Podcasts","identifier":"com.apple.podcasts","category":"Apple"},
 {"name":"Foto's","identifier":"com.apple.TVPhotos","category":"Apple"},
 {"name":"Instellingen","identifier":"com.apple.TVSettings","category":"Apple"},
 {"name":"Zoek","identifier":"com.apple.TVSearch","category":"Apple"},
 {"name":"Apple Arcade","identifier":"com.apple.Arcade","category":"Apple"},
]

@app.get("/apps")
async def apps():
 global app_list_runtime_supported
 try:
  device=await connected()
  launch_supported=feature_supported(device,const.FeatureName.LaunchApp)
  if not launch_supported:
   return {
    "supported":False,"launch_supported":False,"source":"none","apps":[],
    "message":"App-starten wordt niet door de gekoppelde Apple TV-verbinding ondersteund."
   }
  if not feature_supported(device,const.FeatureName.AppList) or app_list_runtime_supported is False:
   return {
    "supported":False,"launch_supported":True,"source":"catalog",
    "apps":APP_CATALOG,
    "message":"De Apple TV geeft zijn geïnstalleerde apps niet vrij. Kies een app uit de ingebouwde appbibliotheek. Alleen apps die op de Apple TV zijn geïnstalleerd kunnen starten."
   }
  try:
   result=await device.apps.app_list()
  except Exception as e:
   app_list_runtime_supported=False
   logger.warning("Companion app-list request failed; using curated app catalog: %s",e,exc_info=True)
   return {
    "supported":False,"launch_supported":True,"source":"catalog",
    "apps":APP_CATALOG,
    "message":"De Apple TV weigert de geïnstalleerde applijst. Kies een app uit de ingebouwde appbibliotheek. Alleen geïnstalleerde apps kunnen starten."
   }
  app_list_runtime_supported=True
  return {
   "supported":True,"launch_supported":True,"source":"device",
   "apps":[{"name":item.name,"identifier":item.identifier,"category":"Geïnstalleerd"} for item in result]
  }
 except HTTPException: raise
 except Exception as e:
  logger.exception("Could not list Apple TV apps")
  raise HTTPException(503,f"Could not list Apple TV apps: {e}")

class LaunchApp(BaseModel):
 identifier:str

@app.post("/apps/launch")
async def launch_app(req:LaunchApp):
 try:
  device=await connected()
  if not feature_supported(device,const.FeatureName.LaunchApp):
   raise HTTPException(409,"Apps starten wordt niet ondersteund door het gekoppelde protocol.")
  identifier=req.identifier.strip()
  if not identifier:
   raise HTTPException(422,"App bundle-ID mag niet leeg zijn.")
  await device.apps.launch_app(identifier)
  return {"ok":True,"identifier":identifier}
 except HTTPException: raise
 except Exception as e:
  logger.exception("Could not launch Apple TV app %r",req.identifier)
  raise HTTPException(503,f"Could not launch Apple TV app '{req.identifier}': {e}")

@app.post("/remote")
async def remote(req:RemoteCommand):
 feature_map={
  "play":const.FeatureName.Play,"up":const.FeatureName.Up,"down":const.FeatureName.Down,
  "left":const.FeatureName.Left,"right":const.FeatureName.Right,"select":const.FeatureName.Select,
  "menu":const.FeatureName.Menu,"home":const.FeatureName.Home
 }
 if req.command not in feature_map: raise HTTPException(422,"Unsupported command")
 try:
  device=await connected()
  if not feature_supported(device,feature_map[req.command]):
   raise HTTPException(409,f"De opdracht '{req.command}' wordt niet ondersteund door het gekoppelde protocol.")
  await getattr(device.remote_control,req.command)(); return {"ok":True}
 except HTTPException: raise
 except Exception as e: raise HTTPException(503,f"Remote command failed: {e}")

def start_airplay():
 global shairport
 if shairport and shairport.poll() is None: return
 mpd("stop")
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
   try: mpd("play")
   except Exception: pass  # Empty MPD queue is valid when returning from AirPlay.
   return {"source":"radio","ok":True}
  raise HTTPException(422,"Source must be radio or airplay")

@app.on_event("shutdown")
async def shutdown():
 stop_airplay()
 if atv: atv.close()
