<?php
declare(strict_types=1);
require __DIR__ . '/mpd.php';
require __DIR__ . '/version.php';
require __DIR__ . '/logo_resolver.php';
function classifyMpdStreamError(string $message): string {
    if (preg_match('/(certificate|certificat|SSL peer|TLS handshake|certificate verify|subject name|hostname mismatch)/i', $message)) {
        if (preg_match('/(does not match|subject name|hostname mismatch)/i', $message)) return 'Het beveiligingscertificaat hoort niet bij het gebruikte serveradres. Controleer de stream-URL.';
        return 'De beveiligde verbinding met deze radiozender kan niet worden gecontroleerd.';
    }
    if (preg_match('/(resolve|name or service not known|no such host|unknown host|getaddrinfo)/i', $message)) return 'De servernaam van deze radiozender kan niet worden gevonden.';
    if (preg_match('/(timed out|timeout)/i', $message)) return 'De radiozender reageert niet binnen de verwachte tijd.';
    if (preg_match('/(connection refused|failed to connect|network is unreachable|connection reset)/i', $message)) return 'Er kan geen verbinding met deze radiozender worden gemaakt.';
    if (preg_match('/(unsupported format|decoder|codec|input format)/i', $message)) return 'De ontvangen stream gebruikt een audioformaat dat de afspeelmodule niet kan verwerken.';
    return 'De radioafspeelmodule kon de stream niet openen. Controleer de stream-URL of probeer het later opnieuw.';
}

function out(array $data, int $code = 200): never {
    http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'status';

function ensureRadioAudioSource(): void {
    $base = rtrim(getenv('APPLE_TV_URL') ?: 'http://host.docker.internal:8090', '/');
    // Apple TV is optional: when its Compose profile is disabled, leave the
    // existing MPD-only radio path untouched.
    $health = curl_init($base . '/health');
    curl_setopt_array($health, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 1, CURLOPT_TIMEOUT => 2]);
    $healthBody = curl_exec($health); $healthStatus = (int)curl_getinfo($health, CURLINFO_RESPONSE_CODE); curl_close($health);
    if ($healthBody === false || $healthStatus >= 500) return;
    $ch = curl_init($base . '/source');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 8,
        CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['source' => 'radio'])
    ]);
    $body = curl_exec($ch); $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
    if ($body === false || $status >= 400) out(['error' => 'Audiobron kan niet veilig naar Radio worden omgeschakeld.'], 503);
}

function knownStationIcon(string $name): string {
    $normalized = strtolower(trim(preg_replace('/\\s+/', ' ', $name) ?? $name));
    $known = [
        'npo radio 4' => 'https://www.nporadio4.nl/svg/npo-klassiek-logo.svg',
        'npo sterren nl' => 'https://commons.wikimedia.org/wiki/Special:FilePath/NPO_Sterren_NL_Logo_2014.svg',
        'piratenpower' => 'https://piratenpower.nl/favicon.ico',
    ];
    return $known[$normalized] ?? '';
}

function normalizedStationName(string $name): string {
    return preg_replace('/[^a-z0-9]+/i', '', strtolower(trim($name))) ?? '';
}

function validLogoUrl(string $url): bool {
    return filter_var($url, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
}

function resolveRadioBrowserLogo(string $name, string $streamUrl, string $countryCode = ''): string {
    $known = knownStationIcon($name);
    if ($known !== '') return $known;
    $params = ['name' => $name, 'hidebroken' => 'false', 'order' => 'votes', 'reverse' => 'true', 'limit' => '50'];
    $url = 'https://de1.api.radio-browser.info/json/stations/search?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    $context = stream_context_create(['http' => [
        'method' => 'GET', 'timeout' => 0.8,
        'header' => "User-Agent: JEE-Pi-Radio/1.6.1\r\nAccept: application/json\r\n"
    ], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $response = @file_get_contents($url, false, $context);
    $matches = $response !== false ? json_decode($response, true) : [];
    if (!is_array($matches)) return '';
    $targetName = normalizedStationName($name);
    $targetUrl = rtrim(strtolower(trim($streamUrl)), '/');
    $countryCode = strtoupper(trim($countryCode));
    $exactUrl = [];
    $nameCandidates = [];
    foreach ($matches as $match) {
        if (!is_array($match)) continue;
        $icon = trim((string)($match['favicon'] ?? ''));
        if (!validLogoUrl($icon)) continue;
        $candidateName = normalizedStationName((string)($match['name'] ?? ''));
        if ($candidateName === '') continue;
        $candidateUrl = rtrim(strtolower(trim((string)($match['url_resolved'] ?? $match['url'] ?? ''))), '/');
        $sameUrl = $targetUrl !== '' && $candidateUrl !== '' && $candidateUrl === $targetUrl;
        $sameCountry = $countryCode !== '' && strtoupper((string)($match['countrycode'] ?? '')) === $countryCode;
        if ($sameUrl) $exactUrl[$icon] = ($exactUrl[$icon] ?? 0) + 1;
        $sameName = $candidateName === $targetName;
        similar_text($targetName, $candidateName, $similarity);
        if ($sameName || ($sameCountry && $similarity >= 92.0)) {
            if ($countryCode !== '' && !$sameCountry && !$sameUrl) continue;
            $nameCandidates[$icon] = ($nameCandidates[$icon] ?? 0) + 1;
        }
    }
    // Prefer the most frequently reported logo; reject ties rather than
    // assigning a potentially unrelated station image.
    foreach ([$exactUrl, $nameCandidates] as $candidates) {
        if (!$candidates) continue;
        arsort($candidates);
        $icons = array_keys($candidates);
        $topCount = reset($candidates);
        $secondCount = count($candidates) > 1 ? $candidates[$icons[1]] : 0;
        if ($topCount > $secondCount) return (string)$icons[0];
        if ($candidates === $exactUrl) return '';
    }
    return '';
}
try {
$dbPath = getenv('DB_PATH') ?: __DIR__ . '/data/radio.sqlite';
$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE IF NOT EXISTS stations (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, url TEXT NOT NULL, position INTEGER NOT NULL DEFAULT 0)');
$db->exec('CREATE TABLE IF NOT EXISTS app_state (key TEXT PRIMARY KEY, value TEXT NOT NULL)');
$columns = $db->query('PRAGMA table_info(stations)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('icon_url', $columns, true)) $db->exec('ALTER TABLE stations ADD COLUMN icon_url TEXT');
foreach (['stationuuid' => 'TEXT', 'homepage' => 'TEXT', 'countrycode' => 'TEXT', 'favicon' => 'TEXT', 'icon_checked_at' => 'TEXT'] as $column => $type) {
    if (!in_array($column, $columns, true)) $db->exec("ALTER TABLE stations ADD COLUMN $column $type");
}
$db->exec('CREATE TABLE IF NOT EXISTS categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL COLLATE NOCASE UNIQUE)');
if (!in_array('category_id', $columns, true)) $db->exec('ALTER TABLE stations ADD COLUMN category_id INTEGER NULL');

    $allowedMethods = [
        'version' => ['GET'], 'directory-search' => ['GET'], 'stations' => ['GET'], 'categories' => ['GET', 'POST', 'PUT', 'DELETE'], 'status' => ['GET'],
        'resolve-icon' => ['POST'], 'resolve-missing-icons' => ['POST'],
        'station' => ['POST', 'PUT', 'DELETE'], 'station-category' => ['POST'], 'station-order' => ['POST'],
        'play' => ['POST'], 'pause' => ['POST'], 'resume' => ['POST'], 'tune' => ['POST'],
        'stop' => ['POST'], 'volume' => ['POST'], 'mute' => ['POST'],
        'apple-tv-health' => ['GET'], 'apple-tv-devices' => ['GET'], 'apple-tv-status' => ['GET'], 'apple-tv-capabilities' => ['GET'], 'apple-tv-apps' => ['GET'],
        'apple-tv-pair-start' => ['POST'], 'apple-tv-pair-finish' => ['POST'], 'apple-tv-app-launch' => ['POST'],
        'apple-tv-remote' => ['POST'], 'audio-source' => ['POST'],
    ];
    if (!isset($allowedMethods[$action])) out(['error' => 'Onbekende actie'], 404);
    if (!in_array($method, $allowedMethods[$action], true)) {
        header('Allow: ' . implode(', ', $allowedMethods[$action]));
        out(['error' => 'HTTP-methode niet toegestaan voor deze actie'], 405);
    }

    if ($action === 'version' && $method === 'GET') out(['version' => APP_VERSION]);
    if ($action === 'directory-search' && $method === 'GET') {
        $params = [];
        foreach (['name', 'country', 'language', 'tag', 'codec'] as $field) {
            $value = trim((string)($_GET[$field] ?? ''));
            if ($value !== '') $params[$field] = $value;
        }
        if (!$params) out(['error' => 'Vul minimaal een zoekveld in'], 422);
        $params['hidebroken'] = 'true';
        $params['order'] = 'votes';
        $params['reverse'] = 'true';
        $params['limit'] = '100';
        $url = 'https://de1.api.radio-browser.info/json/stations/search?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $context = stream_context_create(['http' => [
            'method' => 'GET',
            'timeout' => 12,
            'header' => "User-Agent: JEE-Pi-Radio/1.6.1\r\nAccept: application/json\r\n"
        ], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $response = @file_get_contents($url, false, $context);
        if ($response === false) out(['error' => 'Radio Browser is momenteel niet bereikbaar'], 502);
        $stations = json_decode($response, true);
        if (!is_array($stations)) out(['error' => 'Ongeldig antwoord van Radio Browser'], 502);
        $stations = array_values(array_filter($stations, static function ($station) {
            $streamUrl = $station['url_resolved'] ?? $station['url'] ?? '';
            return is_array($station) && !empty($station['name']) && !empty($streamUrl) && (int)($station['lastcheckok'] ?? 0) === 1;
        }));
        // Preserve directory identity fields. Logo fetching is deferred until save/play
        // and bounded background backfill, avoiding dozens of serial API lookups.
        $stations = array_map(static function ($station) {
            $favicon = trim((string)($station['favicon'] ?? ''));
            return [
                'name' => (string)$station['name'],
                'url' => (string)($station['url_resolved'] ?? $station['url'] ?? ''),
                'country' => (string)($station['country'] ?? ''),
                'countrycode' => (string)($station['countrycode'] ?? ''),
                'language' => (string)($station['language'] ?? ''),
                'codec' => (string)($station['codec'] ?? ''),
                'bitrate' => (int)($station['bitrate'] ?? 0),
                'stationuuid' => (string)($station['stationuuid'] ?? ''),
                'homepage' => (string)($station['homepage'] ?? ''),
                'favicon' => validLogoUrl($favicon) ? $favicon : '',
                'icon_url' => validLogoUrl($favicon) ? $favicon : ''
            ];
        }, $stations);
        out(['stations' => $stations]);
    }
    if ($action === 'resolve-icon' && $method === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $id = (int)($in['id'] ?? 0);
        $q = $db->prepare('SELECT * FROM stations WHERE id=?');
        $q->execute([$id]);
        $station = $q->fetch(PDO::FETCH_ASSOC);
        if (!$station) out(['error' => 'Zender niet gevonden'], 404);
        $force = !empty($in['force']);
        if (!$force && !empty($station['icon_url']) && str_starts_with((string)$station['icon_url'], 'data/station-logos/')) {
            out(['ok' => true, 'icon_url' => $station['icon_url'], 'found' => true, 'cached' => true]);
        }
        $icon = resolveAndCacheStationLogo($station);
        $q = $db->prepare('UPDATE stations SET icon_url=?, icon_checked_at=? WHERE id=?');
        $q->execute([$icon !== '' ? $icon : null, gmdate('Y-m-d H:i:s'), $id]);
        out(['ok' => true, 'icon_url' => $icon, 'found' => $icon !== '']);
    }
    if ($action === 'resolve-missing-icons' && $method === 'POST') {
        $rows = $db->query("SELECT * FROM stations WHERE (icon_url IS NULL OR icon_url='' OR icon_url NOT LIKE 'data/station-logos/%') AND (icon_checked_at IS NULL OR icon_checked_at < datetime('now','-30 days')) ORDER BY position,id LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
        $resolved = 0;
        foreach ($rows as $row) {
            $icon = resolveAndCacheStationLogo($row);
            $q = $db->prepare('UPDATE stations SET icon_url=?, icon_checked_at=? WHERE id=?');
            $q->execute([$icon !== '' ? $icon : null, gmdate('Y-m-d H:i:s'), (int)$row['id']]);
            if ($icon !== '') $resolved++;
        }
        out(['ok' => true, 'checked' => count($rows), 'resolved' => $resolved]);
    }
    if ($action === 'categories' && $method === 'GET') {
        $rows = $db->query('SELECT id, name FROM categories ORDER BY name COLLATE NOCASE, id')->fetchAll(PDO::FETCH_ASSOC);
        out(['categories' => $rows]);
    }
    if ($action === 'categories' && $method === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $name = trim((string)($in['name'] ?? ''));
        if ($name === '' || strlen($name) > 160) out(['error' => 'Vul een categorienaam van maximaal 40 tekens in'], 422);
        try {
            $q = $db->prepare('INSERT INTO categories(name) VALUES(?)');
            $q->execute([$name]);
        } catch (PDOException $e) {
            if (str_contains(strtolower($e->getMessage()), 'unique')) out(['error' => 'Deze categorienaam bestaat al'], 409);
            throw $e;
        }
        out(['ok' => true, 'id' => (int)$db->lastInsertId()]);
    }
    if ($action === 'categories' && $method === 'PUT') {
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $id = (int)($in['id'] ?? 0);
        $name = trim((string)($in['name'] ?? ''));
        if ($id < 1 || $name === '' || strlen($name) > 160) out(['error' => 'Vul een categorienaam van maximaal 40 tekens in'], 422);
        try {
            $q = $db->prepare('UPDATE categories SET name=? WHERE id=?');
            $q->execute([$name, $id]);
        } catch (PDOException $e) {
            if (str_contains(strtolower($e->getMessage()), 'unique')) out(['error' => 'Deze categorienaam bestaat al'], 409);
            throw $e;
        }
        if ($q->rowCount() === 0 && !$db->query('SELECT 1 FROM categories WHERE id=' . $id)->fetchColumn()) out(['error' => 'Categorie niet gevonden'], 404);
        out(['ok' => true]);
    }
    if ($action === 'categories' && $method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id < 1) out(['error' => 'Ongeldige categorie'], 422);
        $db->beginTransaction();
        try {
            $q = $db->prepare('UPDATE stations SET category_id=NULL WHERE category_id=?');
            $q->execute([$id]);
            $q = $db->prepare('DELETE FROM categories WHERE id=?');
            $q->execute([$id]);
            if ($q->rowCount() === 0) { $db->rollBack(); out(['error' => 'Categorie niet gevonden'], 404); }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        out(['ok' => true]);
    }
    if ($action === 'station-category' && $method === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $stationId = (int)($in['station_id'] ?? 0);
        $categoryId = array_key_exists('category_id', $in) && $in['category_id'] !== null && $in['category_id'] !== '' ? (int)$in['category_id'] : null;
        if ($stationId < 1 || ($categoryId !== null && $categoryId < 1)) out(['error' => 'Ongeldige zender of categorie'], 422);
        $q = $db->prepare('SELECT id FROM stations WHERE id=?');
        $q->execute([$stationId]);
        if (!$q->fetchColumn()) out(['error' => 'Zender niet gevonden'], 404);
        if ($categoryId !== null) {
            $q = $db->prepare('SELECT id FROM categories WHERE id=?');
            $q->execute([$categoryId]);
            if (!$q->fetchColumn()) out(['error' => 'Categorie niet gevonden'], 404);
        }
        $q = $db->prepare('UPDATE stations SET category_id=? WHERE id=?');
        $q->execute([$categoryId, $stationId]);
        out(['ok' => true]);
    }
    if ($action === 'stations' && $method === 'GET') {
        $rows = $db->query('SELECT s.*, c.name AS category_name FROM stations s LEFT JOIN categories c ON c.id=s.category_id ORDER BY s.position, s.name')->fetchAll(PDO::FETCH_ASSOC);
        out(['stations' => $rows]);
    }
    if ($action === 'station' && $method === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $name = trim((string)($in['name'] ?? '')); $url = trim((string)($in['url'] ?? ''));
        if ($name === '' || !filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) out(['error'=>'Naam en geldige HTTP(S)-stream-URL zijn verplicht'], 422);
        $q = $db->prepare('INSERT INTO stations(name,url,position,icon_url,stationuuid,homepage,countrycode,favicon) VALUES(?,?,COALESCE((SELECT MAX(position)+1 FROM stations),0),NULL,?,?,?,?)');
        $q->execute([$name,$url,
            trim((string)($in['stationuuid'] ?? '')), trim((string)($in['homepage'] ?? '')),
            strtoupper(trim((string)($in['countrycode'] ?? ''))), trim((string)($in['favicon'] ?? ''))]);
        out(['ok'=>true,'id'=>(int)$db->lastInsertId()]);
    }
    if ($action === 'station' && $method === 'PUT') {
        $in = json_decode(file_get_contents('php://input'), true);
        if (!is_array($in)) out(['error' => 'Ongeldige invoer'], 400);
        $id = (int)($in['id'] ?? 0);
        $name = trim((string)($in['name'] ?? ''));
        $url = trim((string)($in['url'] ?? ''));
        if ($id < 1) out(['error' => 'Ongeldige zender'], 422);
        if ($name === '' || strlen($name) > 160 || strlen($url) > 2048
            || !filter_var($url, FILTER_VALIDATE_URL)
            || !in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)
            || !parse_url($url, PHP_URL_HOST)) {
            out(['error' => 'Vul een zendernaam en een geldige HTTP(S)-stream-URL in'], 422);
        }
        $check = $db->prepare('SELECT id FROM stations WHERE id=?');
        $check->execute([$id]);
        if (!$check->fetchColumn()) out(['error' => 'Zender niet gevonden'], 404);
        $update = $db->prepare('UPDATE stations SET name=?, url=? WHERE id=?');
        $update->execute([$name, $url, $id]);
        out(['ok' => true, 'id' => $id]);
    }
    if ($action === 'station' && $method === 'DELETE') {
        $q=$db->prepare('DELETE FROM stations WHERE id=?'); $q->execute([(int)($_GET['id']??0)]); out(['ok'=>true]);
    }
    if ($action === 'station-order' && $method === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $id = (int)($in['id'] ?? 0);
        $direction = (string)($in['direction'] ?? '');
        if ($id < 1 || !in_array($direction, ['up', 'down'], true)) out(['error' => 'Ongeldige zender of verplaatsrichting'], 422);
        $db->beginTransaction();
        try {
            $rows = $db->query('SELECT id FROM stations ORDER BY position, name, id')->fetchAll(PDO::FETCH_COLUMN);
            $ids = array_map('intval', $rows);
            $index = array_search($id, $ids, true);
            if ($index === false) { $db->rollBack(); out(['error' => 'Zender niet gevonden'], 404); }
            $otherIndex = $index + ($direction === 'up' ? -1 : 1);
            if (isset($ids[$otherIndex])) {
                [$ids[$index], $ids[$otherIndex]] = [$ids[$otherIndex], $ids[$index]];
                $update = $db->prepare('UPDATE stations SET position=? WHERE id=?');
                foreach ($ids as $position => $stationId) $update->execute([$position, $stationId]);
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        out(['ok' => true]);
    }
    if (str_starts_with($action, 'apple-tv-') || $action === 'audio-source') {
        $base = rtrim(getenv('APPLE_TV_URL') ?: 'http://host.docker.internal:8090', '/');
        $route = match ($action) {
            'apple-tv-health' => '/health',
            'apple-tv-devices' => '/devices',
            'apple-tv-pair-start' => '/pair/start',
            'apple-tv-pair-finish' => '/pair/finish',
            'apple-tv-status' => '/status',
            'apple-tv-capabilities' => '/capabilities',
            'apple-tv-apps' => '/apps',
            'apple-tv-app-launch' => '/apps/launch',
            'apple-tv-remote' => '/remote',
            'audio-source' => '/source',
            default => null
        };
        if ($route === null) out(['error' => 'Unknown Apple TV action'], 404);
        $payload = null;
        if (in_array($action, ['apple-tv-pair-start','apple-tv-pair-finish','apple-tv-remote','apple-tv-app-launch','audio-source'], true)) {
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) out(['error' => 'Invalid request'], 400);
        }
        $ch = curl_init($base . $route);
        $curlOptions = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 12
        ];
        if ($payload !== null) {
            $curlOptions[CURLOPT_HTTPHEADER] = ['Content-Type: application/json'];
            $curlOptions[CURLOPT_POST] = true;
            $curlOptions[CURLOPT_POSTFIELDS] = json_encode($payload);
        } else {
            // Do not set CURLOPT_POSTFIELDS to null for GET requests:
            // libcurl/PHP may still select POST and FastAPI responds with 405.
            $curlOptions[CURLOPT_HTTPGET] = true;
        }
        curl_setopt_array($ch, $curlOptions);
        $body = curl_exec($ch); $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch); curl_close($ch);
        if ($body === false) out(['error' => 'Apple TV-service niet bereikbaar: ' . $error], 503);
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) out(['error' => 'Ongeldig antwoord van Apple TV-service'], 502);
        out($decoded, $status ?: 502);
    }
    $mpd = new MpdClient();
    if ($action === 'status') {
        $s=$mpd->command('status'); $c=$mpd->command('currentsong');
        $mpdError = trim((string)($s['error'] ?? ''));
        $friendlyMpdError = $mpdError !== '' ? classifyMpdStreamError($mpdError) : null;
        $state=$db->query("SELECT value FROM app_state WHERE key='current_station_id'")->fetchColumn();
        $station=null;
        if ($state !== false) { $q=$db->prepare('SELECT id,name,icon_url,url FROM stations WHERE id=?'); $q->execute([(int)$state]); $station=$q->fetch(PDO::FETCH_ASSOC) ?: null; if($station) {$station['id']=(int)$station['id'];} }
        out(['state'=>$s['state']??'stop','volume'=>(int)($s['volume']??0),'song'=>$c,'station'=>$station,'error'=>$friendlyMpdError]);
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
    if ($action === 'resume') { ensureRadioAudioSource(); $mpd->command('play'); out(['ok'=>true]); }
    if ($action === 'tune' && $method === 'POST') { ensureRadioAudioSource(); $direction=$_POST['direction']??''; if(!in_array($direction,['next','previous'],true)) out(['error'=>'Ongeldige zenderkeuze'],422); $rows=$db->query('SELECT id FROM stations ORDER BY position,name,id')->fetchAll(PDO::FETCH_COLUMN); if(!$rows) out(['error'=>'Er zijn geen zenders vastgelegd'],404); $current=(int)$db->query("SELECT value FROM app_state WHERE key='current_station_id'")->fetchColumn(); $index=array_search($current,array_map('intval',$rows),true); if($index===false) $index=0; else $index=($index+($direction==='next'?1:-1)+count($rows))%count($rows); $id=(int)$rows[$index]; $q=$db->prepare('SELECT * FROM stations WHERE id=?'); $q->execute([$id]); $station=$q->fetch(PDO::FETCH_ASSOC); $mpd->command('clear'); $mpd->command('add "' . addcslashes($station['url'], "\\\\\\\"") . '"'); $mpd->command('play'); $q=$db->prepare("INSERT INTO app_state(key,value) VALUES('current_station_id',?) ON CONFLICT(key) DO UPDATE SET value=excluded.value"); $q->execute([(string)$id]); out(['ok'=>true,'id'=>$id]); }
    if ($action === 'stop') { $mpd->command('stop'); out(['ok'=>true]); }
    if ($action === 'volume') {
        $v=max(0,min(100,(int)($_POST['value']??0))); $mpd->command("setvol $v"); out(['ok'=>true,'volume'=>$v]);
    }
    if ($action === 'mute') { $mpd->command('setvol 0'); out(['ok'=>true]); }
    out(['error'=>'Onbekende actie'],404);
} catch (Throwable $e) {
    error_log('Pi Radio API error: ' . get_class($e) . ': ' . $e->getMessage());
    $message = $e->getMessage();
    if (str_contains($message, 'MPD niet bereikbaar')) out(['error' => 'De radioafspeelmodule is niet bereikbaar. Controleer of de MPD-service actief is.'], 503);
    if (str_starts_with($message, 'ACK')) out(['error' => classifyMpdStreamError($message)], 502);
    if (str_contains($message, 'Onvolledig antwoord van MPD')) out(['error' => 'De radioafspeelmodule reageert niet goed. Probeer het opnieuw.'], 502);
    out(['error' => 'Er is een onverwachte fout opgetreden bij het bedienen van de radio. Probeer het later opnieuw.'], 500);
}
