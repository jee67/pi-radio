<?php
declare(strict_types=1);

/**
 * Resolve station logos conservatively and cache validated raster images locally.
 * No fuzzy cross-station logo assignment is permitted.
 */
function logoHttpGet(string $url, int $timeout = 4, int $maxBytes = 1800000): string|false {
    if (!logoPublicHttpUrl($url)) return false;
    $context = stream_context_create([
        'http' => ['timeout' => $timeout, 'follow_location' => 1, 'max_redirects' => 3,
            'ignore_errors' => true, 'header' => "User-Agent: JEE-Pi-Radio/0.4.9\r\nAccept: */*\r\n"],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]
    ]);
    $stream = @fopen($url, 'rb', false, $context);
    if (!$stream) return false;
    $data = '';
    while (!feof($stream) && strlen($data) <= $maxBytes) {
        $chunk = fread($stream, min(65536, $maxBytes + 1 - strlen($data)));
        if ($chunk === false || $chunk === '') break;
        $data .= $chunk;
    }
    fclose($stream);
    return strlen($data) > 0 && strlen($data) <= $maxBytes ? $data : false;
}

function logoPublicHttpUrl(string $url): bool {
    if (filter_var($url, FILTER_VALIDATE_URL) === false) return false;
    $parts = parse_url($url);
    if (!$parts || !in_array(strtolower((string)($parts['scheme'] ?? '')), ['http', 'https'], true)) return false;
    $host = strtolower(trim((string)($parts['host'] ?? ''), '[]'));
    if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local')) return false;
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }
    $ip = gethostbyname($host);
    if ($ip === $host) return false;
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

function logoResolveUrl(string $base, string $relative): string {
    $relative = trim(html_entity_decode($relative, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($relative === '') return '';
    if (preg_match('~^https?://~i', $relative)) return $relative;
    $p = parse_url($base);
    if (!$p || empty($p['scheme']) || empty($p['host'])) return '';
    $origin = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    if (str_starts_with($relative, '//')) return $p['scheme'] . ':' . $relative;
    if (str_starts_with($relative, '/')) return $origin . $relative;
    $path = (string)($p['path'] ?? '/');
    return $origin . rtrim(substr($path, 0, (int)strrpos($path, '/') + 1), '/') . '/' . $relative;
}

function logoHomepageCandidates(string $homepage): array {
    $html = logoHttpGet($homepage, 4, 500000);
    if ($html === false) return [];
    $found = [];
    if (preg_match_all('~<link\\b[^>]*>~i', $html, $tags)) {
        foreach ($tags[0] as $tag) {
            if (!preg_match("~\\\\bhref\\\\s*=\\\\s*[\\\"']([^\\\"']+)[\\\"']~i", $tag, $href)) continue;
            $rel = '';
            if (preg_match("~\\\\brel\\\\s*=\\\\s*[\\\"']([^\\\"']+)[\\\"']~i", $tag, $r)) $rel = strtolower($r[1]);
            if (str_contains($rel, 'icon') || str_contains($rel, 'apple-touch-icon')) {
                $candidate = logoResolveUrl($homepage, $href[1]);
                if ($candidate !== '') $found[] = $candidate;
            }
        }
    }
    $found[] = logoResolveUrl($homepage, '/favicon.ico');
    return array_values(array_unique(array_filter($found)));
}

function logoCacheImage(string $sourceUrl, string $stationKey): string {
    $bytes = logoHttpGet($sourceUrl, 5, 1800000);
    if ($bytes === false) return '';
    $info = @getimagesizefromstring($bytes);
    if (!is_array($info) || empty($info['mime'])) return '';
    $extensions = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $ext = $extensions[strtolower((string)$info['mime'])] ?? '';
    if ($ext === '') return '';
    $dir = __DIR__ . '/data/station-logos';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) return '';
    $name = hash('sha256', $stationKey . '|' . $sourceUrl) . '.' . $ext;
    if (@file_put_contents($dir . '/' . $name, $bytes, LOCK_EX) === false) return '';
    return 'data/station-logos/' . $name;
}

function logoNormalizeStream(string $url): string {
    $url = trim($url);
    if ($url === '') return '';
    $p = parse_url($url);
    if (!$p || empty($p['host'])) return strtolower(rtrim($url, '/'));
    return strtolower((string)($p['scheme'] ?? '')) . '://' . strtolower((string)$p['host'])
        . (isset($p['port']) ? ':' . $p['port'] : '') . rtrim((string)($p['path'] ?? '/'), '/');
}

function logoFindRadioBrowserStation(array $station): array {
    $base = 'https://de1.api.radio-browser.info/json/stations';
    $candidates = [];
    $uuid = trim((string)($station['stationuuid'] ?? ''));
    if ($uuid !== '') {
        $raw = logoHttpGet($base . '/byuuid/' . rawurlencode($uuid), 3, 500000);
        $data = $raw !== false ? json_decode($raw, true) : null;
        if (is_array($data) && isset($data[0]) && is_array($data[0])) $candidates = $data;
    }
    if (!$candidates) {
        $stream = trim((string)($station['url'] ?? ''));
        if ($stream !== '') {
            $raw = logoHttpGet($base . '/byurl/' . rawurlencode($stream), 3, 500000);
            $data = $raw !== false ? json_decode($raw, true) : null;
            if (is_array($data)) $candidates = $data;
        }
    }
    if (!$candidates) {
        $name = trim((string)($station['name'] ?? ''));
        if ($name !== '') {
            $query = http_build_query(['name' => $name, 'limit' => 30, 'hidebroken' => 'false'], '', '&', PHP_QUERY_RFC3986);
            $raw = logoHttpGet($base . '/search?' . $query, 4, 900000);
            $data = $raw !== false ? json_decode($raw, true) : null;
            if (is_array($data)) $candidates = $data;
        }
    }
    $targetUrl = logoNormalizeStream((string)($station['url'] ?? ''));
    $targetName = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string)($station['name'] ?? '')) ?? '');
    $targetCountry = strtoupper((string)($station['countrycode'] ?? ''));
    $scored = [];
    foreach ($candidates as $candidate) {
        if (!is_array($candidate)) continue;
        $uuidMatch = $uuid !== '' && hash_equals($uuid, (string)($candidate['stationuuid'] ?? ''));
        $urlMatch = $targetUrl !== '' && ($targetUrl === logoNormalizeStream((string)($candidate['url_resolved'] ?? '')) || $targetUrl === logoNormalizeStream((string)($candidate['url'] ?? '')));
        $candidateName = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string)($candidate['name'] ?? '')) ?? '');
        $nameMatch = $targetName !== '' && $targetName === $candidateName;
        $countryMatch = $targetCountry !== '' && $targetCountry === strtoupper((string)($candidate['countrycode'] ?? ''));
        $score = $uuidMatch ? 100 : ($urlMatch ? 95 : (($nameMatch && $targetCountry !== '' && $countryMatch) ? 80 : 0));
        if ($score > 0) $scored[] = ['score' => $score, 'station' => $candidate];
    }
    usort($scored, static fn($a, $b) => $b['score'] <=> $a['score']);
    if (!$scored) return [];
    if (isset($scored[1]) && $scored[0]['score'] === $scored[1]['score']
        && ($scored[0]['station']['stationuuid'] ?? '') !== ($scored[1]['station']['stationuuid'] ?? '')) return [];
    return $scored[0]['station'];
}

function resolveAndCacheStationLogo(array $station): string {
    $key = (string)($station['stationuuid'] ?? '');
    if ($key === '') $key = logoNormalizeStream((string)($station['url'] ?? ''));
    if ($key === '') $key = strtolower((string)($station['name'] ?? ''));
    $directory = (!empty($station['favicon']) && !empty($station['homepage'])) ? [] : logoFindRadioBrowserStation($station);
    $favicon = trim((string)($station['favicon'] ?? ''));
    if ($favicon === '' && $directory) $favicon = trim((string)($directory['favicon'] ?? ''));
    if ($favicon !== '' && logoPublicHttpUrl($favicon)) {
        $local = logoCacheImage($favicon, $key);
        if ($local !== '') return $local;
    }
    $homepage = trim((string)($station['homepage'] ?? ''));
    if ($homepage === '' && $directory) $homepage = trim((string)($directory['homepage'] ?? ''));
    if ($homepage !== '' && logoPublicHttpUrl($homepage)) {
        foreach (logoHomepageCandidates($homepage) as $candidate) {
            $local = logoCacheImage($candidate, $key);
            if ($local !== '') return $local;
        }
    }
    return '';
}
