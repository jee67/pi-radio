<?php
declare(strict_types=1);

// Same-origin relay for public radio streams. Redirects are handled manually so
// every destination is revalidated and DNS is pinned to a verified public IPv4.
function publicStreamTarget(string $url): ?array {
    $parts = parse_url($url);
    if (!is_array($parts) || !in_array(strtolower((string)($parts['scheme'] ?? '')), ['http', 'https'], true)
        || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        return null;
    }
    $host = strtolower((string)$parts['host']);
    if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $ip = $host;
    } elseif (filter_var($host, FILTER_VALIDATE_IP)) {
        // IPv6 literals are intentionally not proxied; Radio Browser streams
        // normally provide IPv4-capable endpoints and this avoids unpinned DNS.
        return null;
    } else {
        $addresses = @gethostbynamel($host);
        if (!$addresses) return null;
        $ip = '';
        foreach (array_unique($addresses) as $address) {
            if (!filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
                || !filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return null;
            }
            if ($ip === '') $ip = $address;
        }
        if ($ip === '') return null;
    }
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return null;
    }
    $port = (int)($parts['port'] ?? (strtolower((string)$parts['scheme']) === 'https' ? 443 : 80));
    if ($port < 1 || $port > 65535) return null;
    return [$parts, $host, $ip, $port];
}

function resolveStreamRedirect(string $base, string $location): ?string {
    $location = trim($location);
    if ($location === '') return null;
    if (preg_match('#^https?://#i', $location)) return $location;
    $baseParts = parse_url($base);
    if (!is_array($baseParts) || empty($baseParts['scheme']) || empty($baseParts['host'])) return null;
    $scheme = strtolower((string)$baseParts['scheme']);
    if (str_starts_with($location, '//')) return $scheme . ':' . $location;
    $authority = $baseParts['host'];
    if (isset($baseParts['port'])) $authority .= ':' . $baseParts['port'];
    if (str_starts_with($location, '/')) return $scheme . '://' . $authority . $location;
    $path = (string)($baseParts['path'] ?? '/');
    $directory = substr($path, 0, (int)strrpos($path, '/') + 1);
    return $scheme . '://' . $authority . $directory . $location;
}

if (!function_exists('curl_init')) {
    http_response_code(503); exit('Previewcomponent niet beschikbaar');
}
$url = trim((string)($_GET['url'] ?? ''));
if (($_GET['diagnose'] ?? '') === '1') {
    $target = publicStreamTarget($url);
    if ($target === null) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(403);
        echo json_encode(['category' => 'invalid_target', 'message' => 'Deze stream gebruikt een ongeldig of niet-toegestaan serveradres.']);
        exit;
    }
    [$parts, $host, $ip, $port] = $target;
    $scheme = strtolower((string)$parts['scheme']);
    $resolve = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? [] : [$host . ':' . $port . ':' . $ip];
    $probe = curl_init($url);
    curl_setopt_array($probe, [
        CURLOPT_CONNECT_ONLY => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_NOSIGNAL => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_RESOLVE => $resolve,
        CURLOPT_FRESH_CONNECT => true,
        CURLOPT_FORBID_REUSE => true,
        CURLOPT_USERAGENT => 'JEE-Pi-Radio/1.5.0'
    ]);
    $connected = curl_exec($probe);
    $errno = curl_errno($probe);
    $detail = curl_error($probe);
    curl_close($probe);
    $category = 'unclassified';
    $message = 'De verbinding met deze radiozender kon niet worden gecontroleerd.';
    if ($connected !== false) {
        $category = 'connection_ok';
        $message = 'De serververbinding en beveiligingscontrole zijn in orde. De browser kan de ontvangen audio mogelijk niet verwerken.';
    } elseif (in_array($errno, [51, 60, 77], true)) {
        $category = 'tls_certificate';
        if (preg_match('/(does not match|no alternative certificate subject name|subject name.*match|hostname.*match)/i', $detail)) {
            $category = 'tls_hostname_mismatch';
            $message = 'Het beveiligingscertificaat hoort niet bij het gebruikte serveradres. Controleer de stream-URL.';
        } else {
            $message = 'Het beveiligingscertificaat van deze radiozender kan niet worden gecontroleerd.';
        }
    } elseif ($errno === 6) {
        $category = 'dns';
        $message = 'De servernaam van deze radiozender kan niet worden gevonden.';
    } elseif ($errno === 7) {
        $category = 'connection';
        $message = 'Er kan geen verbinding met deze radiozender worden gemaakt.';
    } elseif ($errno === 28) {
        $category = 'timeout';
        $message = 'De radiozender reageert niet binnen de verwachte tijd.';
    } elseif (in_array($errno, [35, 91], true)) {
        $category = 'tls';
        $message = 'De beveiligde verbinding met deze radiozender kan niet tot stand worden gebracht.';
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    http_response_code($connected !== false ? 200 : 502);
    echo json_encode(['category' => $category, 'message' => $message]);
    exit;
}
if ($url === '' || strlen($url) > 2048) {
    http_response_code(400); exit('Ongeldige stream-URL');
}
set_time_limit(0);
ignore_user_abort(false);
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
// Disable NGINX proxy buffering: a live audio response must be streamed immediately.
header('X-Accel-Buffering: no');

for ($redirects = 0; $redirects <= 5; $redirects++) {
    $target = publicStreamTarget($url);
    if ($target === null) {
        http_response_code(403); exit('Alleen publieke IPv4-radiostreams zijn toegestaan');
    }
    [$parts, $host, $ip, $port] = $target;
    $scheme = strtolower((string)$parts['scheme']);
    $resolve = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
        ? [] : [$host . ':' . $port . ':' . $ip];
    $responseCode = 0;
    $location = '';
    $contentType = 'audio/mpeg';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        // Shoutcast/Icecast legacy servers use the non-standard "ICY 200 OK"
        // status line. libcurl rejects it unless it is explicitly registered
        // as an HTTP 200 alias; without this, no audio reaches the write callback.
        CURLOPT_HTTP200ALIASES => ['ICY 200 OK'],
        // Radio servers are commonly implemented for HTTP/1.0 or HTTP/1.1;
        // avoid HTTP/2 negotiation and keep the request compatible with ICY.
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_NOSIGNAL => true,
        CURLOPT_FRESH_CONNECT => true,
        CURLOPT_FORBID_REUSE => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_RESOLVE => $resolve,
        CURLOPT_USERAGENT => 'JEE-Pi-Radio/1.4.0',
        CURLOPT_HTTPHEADER => ['Icy-MetaData: 0', 'Accept: */*', 'Connection: close'],
        CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$responseCode, &$location, &$contentType): int {
            if (preg_match('#^(?:HTTP/\S+|ICY)\s+(\d{3})#i', $line, $match)) {
                $responseCode = (int)$match[1];
                $location = '';
                $contentType = 'audio/mpeg';
            } elseif (stripos($line, 'Location:') === 0) {
                $location = trim(substr($line, 9));
            } elseif (stripos($line, 'Content-Type:') === 0) {
                $candidate = trim(explode(';', substr($line, 13), 2)[0]);
                if (preg_match('~^[a-z0-9!#$&^_.+-]+/[a-z0-9!#$&^_.+-]+$~i', $candidate)) {
                    $contentType = $candidate;
                }
            }
            return strlen($line);
        },
        CURLOPT_WRITEFUNCTION => static function ($handle, string $data) use (&$responseCode, &$contentType): int {
            if ($responseCode >= 200 && $responseCode < 300) {
                if (!headers_sent()) header('Content-Type: ' . $contentType);
                echo $data;
                flush();
            }
            return strlen($data);
        },
    ]);
    $ok = curl_exec($ch);
    $error = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $curlErrno = curl_errno($ch);
    curl_close($ch);

    if (in_array($code, [301, 302, 303, 307, 308], true) && $location !== '') {
        $next = resolveStreamRedirect($url, $location);
        if ($next === null) { http_response_code(502); exit('Ongeldige streamredirect'); }
        $url = $next;
        continue;
    }
    if ($code < 200 || $code >= 300 || $ok === false) {
        if (!connection_aborted()) {
            http_response_code(502);
            if (!headers_sent()) {
                header('Content-Type: text/plain; charset=utf-8');
                exit('Previewrelay-fout: HTTP ' . $code . '; cURL ' . $curlErrno . '; ' . ($error !== '' ? $error : 'geen audiogegevens ontvangen'));
            }
        }
    }
    exit;
}
http_response_code(502);
exit('Te veel streamredirects');
