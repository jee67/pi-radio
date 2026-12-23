<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? 'status';
$socket = getenv('PULSE_SERVER') ?: 'unix:/run/pipewire/pulse/native';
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
    return implode("\n", $lines);
}
function sourceStatus(): array {
    $sinks = pactl(['list', 'short', 'sinks']);
    $hasRadio = false;
    $hasAirplay = false;
    foreach (preg_split('/\r?\n/', trim($sinks)) as $line) {
        $parts = preg_split('/\s+/', trim($line));
        $hasRadio = $hasRadio || (($parts[1] ?? '') === 'radio_sink');
        $hasAirplay = $hasAirplay || (($parts[1] ?? '') === 'airplay_sink');
    }
    if (!$hasRadio || !$hasAirplay) throw new RuntimeException('Een of meer virtuele audiobronnen ontbreken.');
    $stored = @file_get_contents(__DIR__ . '/data/audio-source');
    $source = trim($stored ?: 'radio');
    if (!in_array($source, ['radio', 'airplay'], true)) $source = 'radio';
    return ['source' => $source, 'available' => true];
}
try {
    if ($action === 'status' && $method === 'GET') audioOut(sourceStatus());
    if ($action !== 'select' || $method !== 'POST') audioOut(['error' => 'Niet toegestane actie of HTTP-methode'], 405);
    $input = json_decode(file_get_contents('php://input') ?: '', true);
    $source = is_array($input) ? ($input['source'] ?? '') : '';
    if (!in_array($source, ['radio', 'airplay'], true)) audioOut(['error' => 'Ongeldige audiobron'], 422);
    $lock = fopen(__DIR__ . '/data/audio-source.lock', 'c');
    if ($lock === false || !flock($lock, LOCK_EX)) throw new RuntimeException('Audiobron kan niet veilig worden vergrendeld.');
    try {
        sourceStatus();
        $inactive = $source === 'radio' ? 'airplay_sink' : 'radio_sink';
        $active = $source . '_sink';
        pactl(['set-sink-mute', $inactive, '1']);
        pactl(['set-sink-mute', $active, '0']);
        $path = __DIR__ . '/data/audio-source';
        $temporary = $path . '.tmp';
        if (file_put_contents($temporary, $source, LOCK_EX) === false || !rename($temporary, $path)) {
            throw new RuntimeException('Bronstatus kon niet worden opgeslagen.');
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
    audioOut(['ok' => true, 'source' => $source]);
} catch (Throwable $e) {
    error_log('Audio source error: ' . $e->getMessage());
    audioOut(['error' => $e->getMessage()], 503);
}
