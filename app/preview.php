<?php
declare(strict_types=1);

// Relay a public HTTP(S) radio stream so HTTPS-hosted pages can preview HTTP streams
// without triggering the browser's mixed-content protection.
$url = trim((string)($_GET['url'] ?? ''));
$parts = parse_url($url);
if (!is_array($parts) || !in_array(strtolower((string)($parts['scheme'] ?? '')), ['http', 'https'], true)
    || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
    http_response_code(400); exit('Ongeldige stream-URL');
}
$host = (string)$parts['host'];
$ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
    http_response_code(403); exit('Alleen publieke radiostreams zijn toegestaan');
}
set_time_limit(0);
ignore_user_abort(false);
$context = stream_context_create(['http' => [
    'method' => 'GET',
    'timeout' => 15,
    'follow_location' => 1,
    'max_redirects' => 5,
    'header' => "User-Agent: JEE-Pi-Radio/0.5.4\r\nIcy-MetaData: 0\r\n"
], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
$stream = @fopen($url, 'rb', false, $context);
if ($stream === false) { http_response_code(502); exit('Radiostream niet bereikbaar'); }
$headers = $http_response_header ?? [];
$contentType = 'audio/mpeg';
foreach ($headers as $header) {
    if (preg_match('/^Content-Type:\s*([^;]+)/i', $header, $match)) {
        $contentType = trim($match[1]); break;
    }
}
header('Content-Type: ' . $contentType);
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
while (!feof($stream) && !connection_aborted()) {
    $chunk = fread($stream, 16384);
    if ($chunk === false || $chunk === '') break;
    echo $chunk;
    flush();
}
fclose($stream);
