<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? 'status';
$socket = getenv('PULSE_SERVER') ?: 'unix:/run/pipewire/pulse/native';
const ROUTE_ID_FILE = '/run/pipewire/route-module-id';
const SOURCE_FILE = '/run/pipewire/active-source';
const PHYSICAL_SINK_FILE = '/run/pipewire/physical-sink';

function audioOut(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function pactl(array $args): string {
    global $socket;
    $command = 'env PULSE_SERVER=' . escapeshellarg($socket) . ' XDG_RUNTIME_DIR=/run/pipewire /usr/bin/pactl '
        . implode(' ', array_map('escapeshellarg', $args)) . ' 2>&1';
    $lines = [];
    $code = 0;
    exec($command, $lines, $code);
    if ($code !== 0) throw new RuntimeException('PipeWire-audiomatrix niet beschikbaar: ' . implode(' ', $lines));
    return trim(implode("\n", $lines));
}
function physicalSink(): string {
    $sink = trim((string)@file_get_contents(PHYSICAL_SINK_FILE));
    if ($sink === '') throw new RuntimeException('De HiFiBerry-uitgang is niet vastgelegd.');
    $available = pactl(['list', 'short', 'sinks']);
    foreach (preg_split('/\r?\n/', $available) as $line) {
        $parts = preg_split('/\s+/', trim($line));
        if (($parts[1] ?? '') === $sink) return $sink;
    }
    throw new RuntimeException('De vastgelegde HiFiBerry-uitgang is niet meer beschikbaar.');
}
function sourceStatus(): array {
    $sinks = pactl(['list', 'short', 'sinks']);
    $hasRadio = false;
    $hasAirplay = false;
    foreach (preg_split('/\r?\n/', $sinks) as $line) {
        $parts = preg_split('/\s+/', trim($line));
        $hasRadio = $hasRadio || (($parts[1] ?? '') === 'radio_sink');
        $hasAirplay = $hasAirplay || (($parts[1] ?? '') === 'airplay_sink');
    }
    $routeId = trim((string)@file_get_contents(ROUTE_ID_FILE));
    $active = trim((string)@file_get_contents(SOURCE_FILE));
    if (!$hasRadio || !$hasAirplay || !ctype_digit($routeId)
        || !in_array($active, ['radio', 'airplay'], true)) {
        throw new RuntimeException('De PipeWire-audioroute is niet volledig beschikbaar.');
    }
    physicalSink();
    $modules = preg_split('/\r?\n/', pactl(['list', 'short', 'modules']));
    $routeExists = false;
    foreach ($modules as $module) {
        $parts = preg_split('/\s+/', trim($module));
        if (($parts[0] ?? '') === $routeId && ($parts[1] ?? '') === 'module-loopback') {
            $routeExists = true;
            break;
        }
    }
    if (!$routeExists) throw new RuntimeException('De actieve audioverbinding naar de DAC ontbreekt.');
    return ['source' => $active, 'available' => true];
}
try {
    if ($action === 'status' && $method === 'GET') audioOut(sourceStatus());
    if ($action !== 'select' || $method !== 'POST') audioOut(['error' => 'Niet toegestane actie of HTTP-methode'], 405);
    $input = json_decode(file_get_contents('php://input') ?: '', true);
    $source = is_array($input) ? ($input['source'] ?? '') : '';
    if (!in_array($source, ['radio', 'airplay'], true)) audioOut(['error' => 'Ongeldige audiobron'], 422);

    $lock = fopen('/run/pipewire/source-switch.lock', 'c');
    if ($lock === false || !flock($lock, LOCK_EX)) throw new RuntimeException('Audiobron kan niet veilig worden vergrendeld.');
    try {
        $current = sourceStatus();
        if ($current['source'] === $source) {
            flock($lock, LOCK_UN);
            fclose($lock);
            audioOut(['ok' => true, 'source' => $source]);
        }
        $oldId = trim((string)file_get_contents(ROUTE_ID_FILE));
        $oldSource = $current['source'];
        $sink = physicalSink();
        pactl(['unload-module', $oldId]);
        $newId = null;
        try {
            $newId = pactl(['load-module', 'module-loopback', 'source=' . $source . '_sink.monitor',
                'sink=' . $sink, 'latency_msec=40']);
            if (!ctype_digit($newId)) throw new RuntimeException('PipeWire gaf geen geldig module-ID terug.');
            if (file_put_contents(ROUTE_ID_FILE, $newId . "\n", LOCK_EX) === false
                || file_put_contents(SOURCE_FILE, $source . "\n", LOCK_EX) === false) {
                throw new RuntimeException('Nieuwe audiobron kon niet worden vastgelegd.');
            }
        } catch (Throwable $switchError) {
            if (is_string($newId) && ctype_digit($newId)) {
                try { pactl(['unload-module', $newId]); } catch (Throwable $ignored) {}
            }
            $restoreId = pactl(['load-module', 'module-loopback', 'source=' . $oldSource . '_sink.monitor',
                'sink=' . $sink, 'latency_msec=40']);
            file_put_contents(ROUTE_ID_FILE, $restoreId . "\n", LOCK_EX);
            file_put_contents(SOURCE_FILE, $oldSource . "\n", LOCK_EX);
            throw $switchError;
        }
    } finally {
        if (is_resource($lock)) {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
    audioOut(['ok' => true, 'source' => $source]);
} catch (Throwable $e) {
    error_log('Audio source error: ' . $e->getMessage());
    audioOut(['error' => $e->getMessage()], 503);
}
