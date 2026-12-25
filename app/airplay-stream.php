<?php
declare(strict_types=1);

// Streams a read-only copy of the active AirPlay virtual sink to the browser.
// This endpoint never changes PipeWire routing or controls the physical DAC.
const PIPEWIRE_RUNTIME = '/run/pipewire';
const ACTIVE_SOURCE_FILE = PIPEWIRE_RUNTIME . '/active-source';

header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Accel-Buffering: no');

$activeSource = @file_get_contents(ACTIVE_SOURCE_FILE);
if ($activeSource === false || trim($activeSource) !== 'airplay') {
    http_response_code(409);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'AirPlay 2 is not the selected audio source.';
    exit;
}

if (!function_exists('proc_open') || !is_executable('/usr/bin/ffmpeg') || !is_executable('/usr/bin/parec')) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'AirPlay browser streaming is unavailable.';
    exit;
}

set_time_limit(0);
ignore_user_abort(false);
header('Content-Type: audio/mpeg');
header('Connection: close');

// Read the existing AirPlay monitor and encode a browser-compatible MP3 stream.
// stderr is intentionally kept out of the media response; pactl/parec may emit
// a harmless missing-cookie warning in this shared, local PulseAudio socket setup.
$pipeline = '/usr/bin/parec --device=airplay_sink.monitor --format=s32le --rate=48000 --channels=2 --raw 2>/dev/null'
    . ' | /usr/bin/ffmpeg -hide_banner -loglevel error -f s32le -ar 48000 -ac 2 -i pipe:0'
    . ' -vn -codec:a libmp3lame -b:a 192k -flush_packets 1 -f mp3 pipe:1 2>/dev/null';

$process = proc_open(
    ['/bin/sh', '-c', $pipeline],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $pipes
);

if (!is_resource($process)) {
    http_response_code(503);
    exit;
}

fclose($pipes[0]);
fclose($pipes[2]);
stream_set_blocking($pipes[1], true);

try {
    while (!feof($pipes[1]) && !connection_aborted()) {
        $chunk = fread($pipes[1], 8192);
        if ($chunk === false || $chunk === '') {
            break;
        }
        echo $chunk;
        flush();
    }
} finally {
    fclose($pipes[1]);
    proc_terminate($process);
    proc_close($process);
}
