<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

const PIPEWIRE_RUNTIME = '/run/pipewire';
const ROUTE_ID_FILE = PIPEWIRE_RUNTIME . '/route-module-id';
const SOURCE_FILE = PIPEWIRE_RUNTIME . '/active-source';
const PHYSICAL_SINK_FILE = PIPEWIRE_RUNTIME . '/physical-sink';

function respond(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function pactl(array $args): string {
    $socket = getenv('PULSE_SERVER') ?: 'unix:/run/pipewire/pulse/native';
    $command = array_merge(
        ['/usr/bin/env', 'PULSE_SERVER=' . $socket, '/usr/bin/pactl'],
        $args
    );
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $process = proc_open($command, $descriptors, $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('PipeWire-opdracht kon niet worden gestart.');
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);

    if ($code !== 0) {
        $details = trim((string) $stderr);
        if ($details === '') {
            $details = trim((string) $stdout);
        }
        throw new RuntimeException('PipeWire-opdracht mislukt (exit ' . $code . '): ' . $details);
    }

    // pactl may emit a harmless cookie warning on stderr while successfully
    // returning a numeric module ID on stdout. Never mix the two streams:
    // callers such as load-module validate stdout with ctype_digit().
    if (trim((string) $stderr) !== '') {
        error_log('Pi Radio pactl warning: ' . trim((string) $stderr));
    }
    return trim((string) $stdout);
}

function readState(string $path): string {
    if (!is_file($path)) {
        throw new RuntimeException('Audiostatusbestand ontbreekt: ' . basename($path));
    }
    if (!is_readable($path)) {
        throw new RuntimeException('Geen leesrechten voor audiostatusbestand: ' . basename($path));
    }
    $value = file_get_contents($path);
    if ($value === false) {
        throw new RuntimeException('Audiostatusbestand kan niet worden gelezen: ' . basename($path));
    }
    return trim($value);
}

/** Return every loopback module connected to the physical DAC, including stale duplicates. */
function physicalLoopbacks(string $physicalSink): array {
    $modules = pactl(['list', 'short', 'modules']);
    $routes = [];
    foreach (preg_split('/\r?\n/', $modules) as $line) {
        $parts = preg_split('/\s+/', trim($line), 3);
        if (($parts[1] ?? '') !== 'module-loopback' || !isset($parts[2])) {
            continue;
        }
        if (preg_match('/(?:^|\s)sink=([^\s]+)/', $parts[2], $sinkMatch) !== 1
            || $sinkMatch[1] !== $physicalSink) {
            continue;
        }
        preg_match('/(?:^|\s)source=([^\s]+)/', $parts[2], $sourceMatch);
        $routes[] = [
            'id' => $parts[0],
            'source' => $sourceMatch[1] ?? '',
        ];
    }
    return $routes;
}

function sourceStatus(): array {
    $sinks = pactl(['list', 'short', 'sinks']);
    $found = ['radio_sink' => false, 'airplay_sink' => false];
    foreach (preg_split('/\r?\n/', $sinks) as $line) {
        $parts = preg_split('/\s+/', trim($line));
        if (isset($found[$parts[1] ?? ''])) {
            $found[$parts[1]] = true;
        }
    }
    if (!$found['radio_sink'] || !$found['airplay_sink']) {
        throw new RuntimeException('De virtuele radio- of AirPlay-sink ontbreekt.');
    }

    $source = readState(SOURCE_FILE);
    $routeId = readState(ROUTE_ID_FILE);
    $physicalSink = readState(PHYSICAL_SINK_FILE);
    if (!in_array($source, ['radio', 'airplay'], true) || !ctype_digit($routeId) || $physicalSink === '') {
        throw new RuntimeException('De vastgelegde audiobron of DAC-route is ongeldig.');
    }

    $sinkExists = false;
    foreach (preg_split('/\r?\n/', $sinks) as $line) {
        $parts = preg_split('/\s+/', trim($line));
        if (($parts[1] ?? '') === $physicalSink) {
            $sinkExists = true;
            break;
        }
    }
    if (!$sinkExists) {
        throw new RuntimeException('De vastgelegde fysieke DAC-uitgang is niet beschikbaar.');
    }

    $routes = physicalLoopbacks($physicalSink);
    if (count($routes) !== 1) {
        throw new RuntimeException('Onjuiste DAC-routering: verwacht exact één actieve loopback, gevonden: ' . count($routes) . '.');
    }
    $expectedSource = $source . '_sink.monitor';
    if ($routes[0]['source'] !== $expectedSource) {
        throw new RuntimeException(
            'De actieve DAC-loopback gebruikt ' . ($routes[0]['source'] ?: 'een onbekende bron')
            . ', terwijl ' . $expectedSource . ' is geselecteerd.'
        );
    }
    // PipeWire assigns module IDs at runtime. Reconcile stale persisted metadata
    // when the sole DAC route is otherwise verified instead of blocking the UI.
    if ($routes[0]['id'] !== $routeId
        && file_put_contents(ROUTE_ID_FILE, $routes[0]['id'] . "\n", LOCK_EX) === false) {
        throw new RuntimeException('Het actuele DAC-route-ID kan niet worden opgeslagen.');
    }
    return ['available' => true, 'source' => $source];
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? 'status';

try {
    if ($action === 'status' && $method === 'GET') {
        respond(sourceStatus());
    }
    if ($action !== 'select' || $method !== 'POST') {
        header('Allow: GET, POST');
        respond(['error' => 'Niet toegestane actie of HTTP-methode.'], 405);
    }

    $input = json_decode(file_get_contents('php://input') ?: '', true);
    $source = is_array($input) ? ($input['source'] ?? '') : '';
    if (!in_array($source, ['radio', 'airplay'], true)) {
        respond(['error' => 'Ongeldige audiobron.'], 422);
    }

    $lock = fopen(PIPEWIRE_RUNTIME . '/source-switch.lock', 'c');
    if ($lock === false || !flock($lock, LOCK_EX)) {
        throw new RuntimeException('De audiobron kan niet veilig worden vergrendeld.');
    }

    try {
        $oldSource = readState(SOURCE_FILE);
        $physicalSink = readState(PHYSICAL_SINK_FILE);
        if (!in_array($oldSource, ['radio', 'airplay'], true) || $physicalSink === '') {
            throw new RuntimeException('De huidige audiobron of fysieke DAC-route is ongeldig.');
        }

        $routes = physicalLoopbacks($physicalSink);
        $newId = '';
        try {
            // Remove every loopback to this DAC, not just the last recorded module ID.
            // This also repairs duplicate routes left by earlier failed or partial switches.
            foreach ($routes as $route) {
                pactl(['unload-module', $route['id']]);
            }

            $newId = pactl([
                'load-module', 'module-loopback',
                'source=' . $source . '_sink.monitor',
                'sink=' . $physicalSink,
                'latency_msec=40'
            ]);
            if (!ctype_digit($newId)) {
                throw new RuntimeException('PipeWire gaf geen geldig route-ID terug.');
            }
            if (file_put_contents(ROUTE_ID_FILE, $newId . "\n", LOCK_EX) === false
                || file_put_contents(SOURCE_FILE, $source . "\n", LOCK_EX) === false) {
                throw new RuntimeException('De nieuwe audiobron kon niet worden vastgelegd.');
            }
            $verified = physicalLoopbacks($physicalSink);
            if (count($verified) !== 1 || $verified[0]['id'] !== $newId
                || $verified[0]['source'] !== $source . '_sink.monitor') {
                throw new RuntimeException('De nieuwe DAC-routering kon niet exclusief worden bevestigd.');
            }
        } catch (Throwable $switchError) {
            $cleanupErrors = [];
            if (ctype_digit($newId)) {
                try {
                    pactl(['unload-module', $newId]);
                } catch (Throwable $cleanupError) {
                    $cleanupErrors[] = 'verwijderen nieuwe route: ' . $cleanupError->getMessage();
                }
            }

            // Remove all remaining routes to this DAC before restoring the previous source.
            try {
                foreach (physicalLoopbacks($physicalSink) as $route) {
                    pactl(['unload-module', $route['id']]);
                }
            } catch (Throwable $cleanupError) {
                $cleanupErrors[] = 'opruimen DAC-routes: ' . $cleanupError->getMessage();
            }

            try {
                $restoreId = pactl([
                    'load-module', 'module-loopback',
                    'source=' . $oldSource . '_sink.monitor',
                    'sink=' . $physicalSink,
                    'latency_msec=40'
                ]);
                if (!ctype_digit($restoreId)) {
                    throw new RuntimeException('PipeWire gaf geen geldig module-ID terug: ' . $restoreId);
                }
                if (file_put_contents(ROUTE_ID_FILE, $restoreId . "\n", LOCK_EX) === false
                    || file_put_contents(SOURCE_FILE, $oldSource . "\n", LOCK_EX) === false) {
                    throw new RuntimeException('Statusbestanden konden niet worden bijgewerkt.');
                }
                $restored = physicalLoopbacks($physicalSink);
                if (count($restored) !== 1 || $restored[0]['id'] !== $restoreId
                    || $restored[0]['source'] !== $oldSource . '_sink.monitor') {
                    throw new RuntimeException('De herstelde DAC-route kon niet worden geverifieerd.');
                }
            } catch (Throwable $restoreError) {
                $details = 'Omschakelen mislukt: ' . $switchError->getMessage()
                    . '; herstel mislukt: ' . $restoreError->getMessage();
                if ($cleanupErrors !== []) {
                    $details .= '; opruimen: ' . implode('; ', $cleanupErrors);
                }
                error_log('Pi Radio audio-source rollback failure: ' . $details);
                throw new RuntimeException($details, 0, $switchError);
            }

            // Rollback succeeded; report the original switch failure without hiding it.
            throw $switchError;
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }

    respond(['ok' => true, 'source' => $source]);
} catch (Throwable $error) {
    error_log('Pi Radio audio-source error: ' . $error->getMessage());
    respond(['available' => false, 'error' => $error->getMessage()], 503);
}
