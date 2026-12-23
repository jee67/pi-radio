<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$method=$_SERVER['REQUEST_METHOD'] ?? 'GET';
$action=$_GET['action'] ?? 'status';
$socket=getenv('PULSE_SERVER') ?: 'unix:/run/pipewire/pulse/native';
$env=['PULSE_SERVER'=>$socket,'XDG_RUNTIME_DIR'=>'/run/pipewire'];
function audioOut(array $data,int $status=200): never { http_response_code($status); echo json_encode($data,JSON_UNESCAPED_UNICODE); exit; }
function pactl(array $args): string {
 global $env;
 $cmd=array_merge(['/usr/bin/pactl'], $args);
 $escaped=implode(' ',array_map('escapeshellarg',$cmd));
 $lines=[]; $code=0;
 exec('env PULSE_SERVER='.escapeshellarg($env['PULSE_SERVER']).' XDG_RUNTIME_DIR=/run/pipewire '.$escaped.' 2>&1',$lines,$code);
 if($code!==0) throw new RuntimeException('PipeWire-audiomatrix niet beschikbaar: '.implode(' ',$lines));
 return implode("\n",$lines);
}
try {
 if($action==='status' && $method==='GET') {
   $source=@file_get_contents(__DIR__.'/data/audio-source');
   audioOut(['source'=>trim($source ?: 'radio'),'available'=>true]);
 }
 if($action!=='select' || $method!=='POST') audioOut(['error'=>'Niet toegestane actie of HTTP-methode'],405);
 $input=json_decode(file_get_contents('php://input'),true) ?: [];
 $source=$input['source'] ?? '';
 if(!in_array($source,['radio','airplay'],true)) audioOut(['error'=>'Ongeldige audiobron'],422);
 // Mute the inactive virtual sink before unmuting the requested source.
 pactl(['set-sink-mute',$source==='radio'?'airplay_sink':'radio_sink','1']);
 pactl(['set-sink-mute',$source.'_sink','0']);
 $path=__DIR__.'/data/audio-source';
 $tmp=$path.'.tmp';
 if(file_put_contents($tmp,$source,LOCK_EX)===false || !rename($tmp,$path)) throw new RuntimeException('Bronstatus kon niet worden opgeslagen');
 audioOut(['ok'=>true,'source'=>$source]);
} catch(Throwable $e) { audioOut(['error'=>$e->getMessage()],503); }
