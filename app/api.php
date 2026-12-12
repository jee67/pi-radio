<?php
declare(strict_types=1);
require __DIR__ . '/mpd.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$dbPath = getenv('DB_PATH') ?: __DIR__ . '/data/radio.sqlite';
$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE IF NOT EXISTS stations (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, url TEXT NOT NULL, favorite INTEGER NOT NULL DEFAULT 0, position INTEGER NOT NULL DEFAULT 0)');
$db->exec('CREATE TABLE IF NOT EXISTS app_state (key TEXT PRIMARY KEY, value TEXT NOT NULL)');
$columns = $db->query('PRAGMA table_info(stations)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('icon_url', $columns, true)) $db->exec('ALTER TABLE stations ADD COLUMN icon_url TEXT');
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'status';

function out(array $data, int $code = 200): never {
    http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit;
}

function knownStationIcon(string $name): string {
    $normalized = strtolower(trim(preg_replace('/\\s+/', ' ', $name) ?? $name));
    $known = [
        'npo radio 4' => 'https://www.nporadio4.nl/svg/npo-klassiek-logo.svg',
    ];
    return $known[$normalized] ?? '';
}
try {
    if ($action === 'directory-search' && $method === 'GET') {
        $params = [];
        foreach (['name', 'country', 'tag', 'codec'] as $field) {
            $value = trim((string)($_GET[$field] ?? ''));
            if ($value !== '') $params[$field] = $value;
        }
        if (!$params) out(['error' => 'Vul minimaal een zoekveld in'], 422);
        $params['hidebroken'] = 'true';
        $params['order'] = 'votes';
        $params['reverse'] = 'true';
        $params['limit'] = '40';
        $url = 'https://de1.api.radio-browser.info/json/stations/search?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $context = stream_context_create(['http' => [
            'method' => 'GET',
            'timeout' => 12,
            'header' => "User-Agent: JEE-Pi-Radio/0.1.0\r\nAccept: application/json\r\n"
        ], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $response = @file_get_contents($url, false, $context);
        if ($response === false) out(['error' => 'Radio Browser is momenteel niet bereikbaar'], 502);
        $stations = json_decode($response, true);
        if (!is_array($stations)) out(['error' => 'Ongeldig antwoord van Radio Browser'], 502);
        $stations = array_values(array_filter($stations, static function ($station) {
            $streamUrl = $station['url_resolved'] ?? $station['url'] ?? '';
            return is_array($station) && !empty($station['name']) && !empty($streamUrl) && (int)($station['lastcheckok'] ?? 0) === 1;
        }));
        // First reuse a logo from another result with the exact same station name.
        $logosByName = [];
        foreach ($stations as $station) {
            $nameKey = strtolower(trim((string)$station['name']));
            $favicon = trim((string)($station['favicon'] ?? ''));
            if ($favicon !== '' && filter_var($favicon, FILTER_VALIDATE_URL)
                && in_array(strtolower((string)parse_url($favicon, PHP_URL_SCHEME)), ['http', 'https'], true)) {
                $logosByName[$nameKey] ??= $favicon;
            }
        }

        // If a name still has no logo, ask Radio Browser for exact-name alternatives.
        // Limit extra lookups to 12 distinct names to keep search responsive.
        $lookupCache = [];
        $lookupCount = 0;
        foreach ($stations as &$station) {
            $favicon = trim((string)($station['favicon'] ?? ''));
            if ($favicon !== '' && filter_var($favicon, FILTER_VALIDATE_URL)
                && in_array(strtolower((string)parse_url($favicon, PHP_URL_SCHEME)), ['http', 'https'], true)) continue;
            $name = trim((string)$station['name']);
            $nameKey = strtolower($name);
            if (isset($logosByName[$nameKey])) {
                $station['favicon'] = $logosByName[$nameKey];
                continue;
            }
            if (!array_key_exists($nameKey, $lookupCache)) {
                $lookupCount++;
                $lookupContext = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 2, 'header' => "User-Agent: JEE-Pi-Radio/0.1.0\r\nAccept: application/json\r\n"], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
                $lookupParams = ['name' => $name, 'nameExact' => 'true', 'hidebroken' => 'false', 'order' => 'votes', 'reverse' => 'true', 'limit' => '30'];
                $lookupUrl = 'https://de1.api.radio-browser.info/json/stations/search?' . http_build_query($lookupParams, '', '&', PHP_QUERY_RFC3986);
                $lookupResponse = @file_get_contents($lookupUrl, false, $lookupContext);
                $lookupMatches = $lookupResponse !== false ? json_decode($lookupResponse, true) : [];
                $chosenIcon = '';
                if (is_array($lookupMatches)) {
                    $targetUrl = rtrim(strtolower(trim((string)($station['url_resolved'] ?? $station['url'] ?? ''))), '/');
                    // Prefer an exact stream URL, then an exact station-name match.
                    foreach ($lookupMatches as $match) {
                        $candidateName = strtolower(trim((string)($match['name'] ?? '')));
                        $candidateIcon = trim((string)($match['favicon'] ?? ''));
                        if ($candidateName !== $nameKey || $candidateIcon === ''
                            || !filter_var($candidateIcon, FILTER_VALIDATE_URL)
                            || !in_array(strtolower((string)parse_url($candidateIcon, PHP_URL_SCHEME)), ['http', 'https'], true)) continue;
                        $matchUrl = rtrim(strtolower(trim((string)($match['url_resolved'] ?? $match['url'] ?? ''))), '/');
                        if ($matchUrl === $targetUrl) { $chosenIcon = $candidateIcon; break; }
                        if ($chosenIcon === '') $chosenIcon = $candidateIcon;
                    }
                }
                $lookupCache[$nameKey] = $chosenIcon;
                if ($chosenIcon !== '') $logosByName[$nameKey] = $chosenIcon;
            }
            if (!empty($lookupCache[$nameKey])) $station['favicon'] = $lookupCache[$nameKey];
        }
        unset($station);

        $stations = array_map(static function ($station) {
            return [
                'name' => (string)$station['name'],
                'url' => (string)($station['url_resolved'] ?? $station['url'] ?? ''),
                'country' => (string)($station['country'] ?? ''),
                'language' => (string)($station['language'] ?? ''),
                'codec' => (string)($station['codec'] ?? ''),
                'bitrate' => (int)($station['bitrate'] ?? 0),
                'icon_url' => knownStationIcon((string)$station['name']) ?: (string)($station['favicon'] ?? '')
            ];
        }, $stations);
        out(['stations' => $stations]);
    }
    if ($action === 'resolve-icon' && $method === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $id = (int)($in['id'] ?? 0);
        $q = $db->prepare('SELECT id,name,url,icon_url FROM stations WHERE id=?');
        $q->execute([$id]);
        $station = $q->fetch(PDO::FETCH_ASSOC);
        if (!$station) out(['error' => 'Zender niet gevonden'], 404);
        $knownIcon = knownStationIcon((string)$station['name']);
        if ($knownIcon !== '') {
            $q = $db->prepare('UPDATE stations SET icon_url=? WHERE id=?');
            $q->execute([$knownIcon, $id]);
            out(['ok' => true, 'icon_url' => $knownIcon, 'found' => true]);
        }
        if (!empty($station['icon_url'])) out(['ok' => true, 'icon_url' => $station['icon_url'], 'found' => true]);
        $params = ['name' => $station['name'], 'hidebroken' => 'false', 'limit' => '30'];
        $url = 'https://de1.api.radio-browser.info/json/stations/search?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $context = stream_context_create(['http' => [
            'method' => 'GET', 'timeout' => 10,
            'header' => "User-Agent: JEE-Pi-Radio/0.1.0\r\nAccept: application/json\r\n"
        ], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $response = @file_get_contents($url, false, $context);
        if ($response === false) out(['ok' => true, 'icon_url' => '', 'found' => false]);
        $matches = json_decode($response, true);
        if (!is_array($matches)) out(['ok' => true, 'icon_url' => '', 'found' => false]);
        $target = rtrim(strtolower(trim($station['url'])), '/');
        usort($matches, static function ($a, $b) use ($target) {
            $aUrl = rtrim(strtolower(trim((string)($a['url_resolved'] ?? $a['url'] ?? ''))), '/');
            $bUrl = rtrim(strtolower(trim((string)($b['url_resolved'] ?? $b['url'] ?? ''))), '/');
            return (int)($bUrl === $target) <=> (int)($aUrl === $target);
        });
        $icon = '';
        foreach ($matches as $match) {
            $candidate = trim((string)($match['favicon'] ?? ''));
            if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_URL)
                && in_array(strtolower((string)parse_url($candidate, PHP_URL_SCHEME)), ['http', 'https'], true)) {
                $icon = $candidate;
                break;
            }
        }
        if ($icon !== '') {
            $q = $db->prepare('UPDATE stations SET icon_url=? WHERE id=? AND (icon_url IS NULL OR length(icon_url)=0)');
            $q->execute([$icon, $id]);
        }
        out(['ok' => true, 'icon_url' => $icon, 'found' => $icon !== '']);
    }
    if ($action === 'stations' && $method === 'GET') {
        $rows = $GLOBALS['db']->query('SELECT * FROM stations ORDER BY position, name')->fetchAll(PDO::FETCH_ASSOC);
        out(['stations' => $rows]);
    }
    if ($action === 'station' && $method === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $name = trim((string)($in['name'] ?? '')); $url = trim((string)($in['url'] ?? '')); $icon = trim((string)($in['icon_url'] ?? ''));
        if ($icon !== '' && (!filter_var($icon, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($icon, PHP_URL_SCHEME)), ['http', 'https'], true))) $icon = '';
        if ($name === '' || !filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) out(['error'=>'Naam en geldige HTTP(S)-stream-URL zijn verplicht'], 422);
        $q = $db->prepare('INSERT INTO stations(name,url,favorite,position,icon_url) VALUES(?,?,?,COALESCE((SELECT MAX(position)+1 FROM stations),0),?)');
        $q->execute([$name,$url,!empty($in['favorite']) ? 1 : 0,$icon]);
        out(['ok'=>true,'id'=>(int)$db->lastInsertId()]);
    }
    if ($action === 'station' && $method === 'DELETE') {
        $q=$db->prepare('DELETE FROM stations WHERE id=?'); $q->execute([(int)($_GET['id']??0)]); out(['ok'=>true]);
    }
    $mpd = new MpdClient();
    if ($action === 'status') {
        $s=$mpd->command('status'); $c=$mpd->command('currentsong');
        $state=$db->query("SELECT value FROM app_state WHERE key='current_station_id'")->fetchColumn();
        $station=null;
        if ($state !== false) { $q=$db->prepare('SELECT id,name,favorite,icon_url FROM stations WHERE id=?'); $q->execute([(int)$state]); $station=$q->fetch(PDO::FETCH_ASSOC) ?: null; if($station) {$station['id']=(int)$station['id'];$station['favorite']=(bool)$station['favorite'];} }
        out(['state'=>$s['state']??'stop','volume'=>(int)($s['volume']??0),'song'=>$c,'station'=>$station,'error'=>null]);
    }
    if ($action === 'play') {
        $id=(int)($_POST['id']??0);
        $q=$db->prepare('SELECT * FROM stations WHERE id=?'); $q->execute([$id]); $station=$q->fetch(PDO::FETCH_ASSOC);
        if (!$station) out(['error'=>'Zender niet gevonden'],404);
        $mpd->command('clear');
        $mpd->command('add "' . addcslashes($station['url'], "\\\"") . '"');
        $mpd->command('play');
        $q=$db->prepare("INSERT INTO app_state(key,value) VALUES('current_station_id',?) ON CONFLICT(key) DO UPDATE SET value=excluded.value"); $q->execute([(string)$id]);
        out(['ok'=>true]);
    }
    if ($action === 'pause') { $mpd->command('pause 1'); out(['ok'=>true]); }
    if ($action === 'resume') { $mpd->command('play'); out(['ok'=>true]); }
    if ($action === 'favorite' && $method === 'POST') { $in=json_decode(file_get_contents('php://input'),true) ?: []; $q=$db->prepare('UPDATE stations SET favorite=? WHERE id=?'); $q->execute([!empty($in['favorite'])?1:0,(int)($in['id']??0)]); out(['ok'=>true]); }
    if ($action === 'tune' && $method === 'POST') { $direction=$_POST['direction']??''; if(!in_array($direction,['next','previous'],true)) out(['error'=>'Ongeldige zenderkeuze'],422); $rows=$db->query('SELECT id FROM stations ORDER BY position,name,id')->fetchAll(PDO::FETCH_COLUMN); if(!$rows) out(['error'=>'Er zijn geen zenders vastgelegd'],404); $current=(int)$db->query("SELECT value FROM app_state WHERE key='current_station_id'")->fetchColumn(); $index=array_search($current,array_map('intval',$rows),true); if($index===false) $index=0; else $index=($index+($direction==='next'?1:-1)+count($rows))%count($rows); $id=(int)$rows[$index]; $q=$db->prepare('SELECT * FROM stations WHERE id=?'); $q->execute([$id]); $station=$q->fetch(PDO::FETCH_ASSOC); $mpd->command('clear'); $mpd->command('add "' . addcslashes($station['url'], "\\\\\\\"") . '"'); $mpd->command('play'); $q=$db->prepare("INSERT INTO app_state(key,value) VALUES('current_station_id',?) ON CONFLICT(key) DO UPDATE SET value=excluded.value"); $q->execute([(string)$id]); out(['ok'=>true,'id'=>$id]); }
    if ($action === 'stop') { $mpd->command('stop'); out(['ok'=>true]); }
    if ($action === 'volume') {
        $v=max(0,min(100,(int)($_POST['value']??0))); $mpd->command("setvol $v"); out(['ok'=>true,'volume'=>$v]);
    }
    if ($action === 'mute') { $mpd->command('setvol 0'); out(['ok'=>true]); }
    out(['error'=>'Onbekende actie'],404);
} catch (Throwable $e) { out(['error'=>$e->getMessage()],503); }
