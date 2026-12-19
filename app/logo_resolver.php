<?php
declare(strict_types=1);

/**
 * Resolve station logos conservatively and cache validated raster images locally.
 * No fuzzy cross-station logo assignment is permitted.
 */
function logoPublicHttpTarget(string $url): ?array {
    if (strlen($url) > 2048 || filter_var($url, FILTER_VALIDATE_URL) === false) return null;
    $parts = parse_url($url);
    if (!is_array($parts) || !in_array(strtolower((string)($parts['scheme'] ?? '')), ['http', 'https'], true)
        || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) return null;
    $host = strtolower(trim((string)$parts['host'], '[]'));
    if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local')) return null;
    if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $ip = $host;
    } elseif (filter_var($host, FILTER_VALIDATE_IP)) {
        // Match preview.php: reject IPv6 literals until they can be safely pinned.
        return null;
    } else {
        $addresses = @gethostbynamel($host);
        if (!$addresses) return null;
        $ip = '';
        foreach (array_unique($addresses) as $address) {
            if (!filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
                || !filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return null;
            if ($ip === '') $ip = $address;
        }
        if ($ip === '') return null;
    }
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return null;
    $port = (int)($parts['port'] ?? (strtolower((string)$parts['scheme']) === 'https' ? 443 : 80));
    if ($port < 1 || $port > 65535) return null;
    return [$parts, $host, $ip, $port];
}

function logoPublicHttpUrl(string $url): bool {
    return logoPublicHttpTarget($url) !== null;
}

function logoResolveRedirect(string $base, string $location): ?string {
    $location = trim($location);
    if ($location === '') return null;
    if (preg_match('#^https?://#i', $location)) return $location;
    $parts = parse_url($base);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) return null;
    $scheme = strtolower((string)$parts['scheme']);
    $authority = $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    if (str_starts_with($location, '//')) return $scheme . ':' . $location;
    if (str_starts_with($location, '/')) return $scheme . '://' . $authority . $location;
    $path = (string)($parts['path'] ?? '/');
    $directory = substr($path, 0, (int)strrpos($path, '/') + 1);
    return $scheme . '://' . $authority . $directory . $location;
}

function logoHttpGet(string $url, int $timeout = 4, int $maxBytes = 1800000): string|false {
    if (!function_exists('curl_init')) return false;
    for ($redirects = 0; $redirects <= 5; $redirects++) {
        $target = logoPublicHttpTarget($url);
        if ($target === null) return false;
        [$parts, $host, $ip, $port] = $target;
        $resolve = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? [] : [$host . ':' . $port . ':' . $ip];
        $status = 0;
        $location = '';
        $body = '';
        $tooLarge = false;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_CONNECTTIMEOUT => min($timeout, 5),
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_FRESH_CONNECT => true,
            CURLOPT_FORBID_REUSE => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_RESOLVE => $resolve,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'JEE-Pi-Radio/1.2.1',
            CURLOPT_HTTPHEADER => ['Accept: */*', 'Connection: close'],
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$status, &$location): int {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $line, $match)) {
                    $status = (int)$match[1];
                    $location = '';
                } elseif (stripos($line, 'Location:') === 0) {
                    $location = trim(substr($line, 9));
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body, &$tooLarge, $maxBytes): int {
                if (strlen($body) + strlen($chunk) > $maxBytes) {
                    $tooLarge = true;
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        $ok = curl_exec($ch);
        curl_close($ch);
        if (in_array($status, [301, 302, 303, 307, 308], true) && $location !== '') {
            $next = logoResolveRedirect($url, $location);
            if ($next === null) return false;
            $url = $next;
            continue;
        }
        if ($ok === false || $tooLarge || $status < 200 || $status >= 300) return false;
        return $body !== '' ? $body : false;
    }
    return false;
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
    $html = logoHttpGet($homepage, 5, 800000);
    if ($html === false) return [];
    $found = [];
    // Explicit icon declarations (including multi-token rel attributes).
    if (preg_match_all('~<link\\b[^>]*>~i', $html, $tags)) {
        foreach ($tags[0] as $tag) {
            if (!preg_match("~\\bhref\\s*=\\s*[\"']([^\"']+)[\"']~i", $tag, $href)) continue;
            $rel = '';
            if (preg_match("~\\brel\\s*=\\s*[\"']([^\"']+)[\"']~i", $tag, $r)) $rel = strtolower($r[1]);
            if (preg_match('~(?:^|\\s)(?:icon|apple-touch-icon)(?:\\s|$)~i', $rel)) {
                $candidate = logoResolveUrl($homepage, $href[1]);
                if ($candidate !== '') $found[] = $candidate;
            }
        }
    }
    // A station's actual brand mark is often an image in the site header,
    // not a favicon. Inspect header images and images explicitly labelled logo.
    $sections = [];
    if (preg_match_all('~<header\\b[^>]*>(.*?)</header>~is', $html, $headers)) {
        $sections = $headers[1];
    }
    $sections[] = $html;
    foreach ($sections as $sectionIndex => $section) {
        if (!preg_match_all('~<img\\b[^>]*>~i', $section, $images)) continue;
        foreach ($images[0] as $tag) {
            $attrs = [];
            if (preg_match_all("~([a-zA-Z_:][-a-zA-Z0-9_:]*)\\\\s*=\\\\s*([\"'])(.*?)\\\\2~s", $tag, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) $attrs[strtolower($match[1])] = html_entity_decode($match[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            $src = trim((string)($attrs['src'] ?? ''));
            if ($src === '' && !empty($attrs['data-src'])) $src = trim($attrs['data-src']);
            $identity = strtolower(implode(' ', [$attrs['alt'] ?? '', $attrs['title'] ?? '', $attrs['class'] ?? '', $attrs['id'] ?? '', $src]));
            $isHeaderImage = $sectionIndex < count($sections) - 1;
            if (!$isHeaderImage && !preg_match('~logo|brand|station.?mark|wordmark~i', $identity)) continue;
            if ($src !== '') $found[] = logoResolveUrl($homepage, $src);
            if (!empty($attrs['srcset'])) {
                $variants = explode(',', $attrs['srcset']);
                foreach ($variants as $variant) {
                    $parts = preg_split('/\\s+/', trim($variant));
                    if (!empty($parts[0])) $found[] = logoResolveUrl($homepage, $parts[0]);
                }
            }
        }
    }
    // Structured logo metadata is more specific than generic social preview images.
    if (preg_match_all('~<meta\\b[^>]*>~i', $html, $metas)) {
        foreach ($metas[0] as $tag) {
            if (!preg_match("~\\bcontent\\s*=\\s*[\"']([^\"']+)[\"']~i", $tag, $content)) continue;
            if (preg_match("~(?:property|name)\\s*=\\s*[\"'](?:og:logo|twitter:logo)[\"']~i", $tag)) {
                $found[] = logoResolveUrl($homepage, $content[1]);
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
    // Always verify the Radio Browser identity; stored metadata may be incomplete
    // or may point to a generic favicon rather than the station's brand mark.
    $directory = logoFindRadioBrowserStation($station);
    $homepage = trim((string)($station['homepage'] ?? ''));
    if ($homepage === '' && $directory) $homepage = trim((string)($directory['homepage'] ?? ''));
    // Prefer a logo explicitly found on the official homepage over a tiny favicon.
    if ($homepage !== '' && logoPublicHttpUrl($homepage)) {
        foreach (logoHomepageCandidates($homepage) as $candidate) {
            $local = logoCacheImage($candidate, $key);
            if ($local !== '') return $local;
        }
    }
    $favicon = trim((string)($station['favicon'] ?? ''));
    if ($favicon === '' && $directory) $favicon = trim((string)($directory['favicon'] ?? ''));
    if ($favicon !== '' && logoPublicHttpUrl($favicon)) {
        $local = logoCacheImage($favicon, $key);
        if ($local !== '') return $local;
    }
    return '';
}
