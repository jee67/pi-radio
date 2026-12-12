<?php
declare(strict_types=1);

final class MpdClient {
    private $socket;
    public function __construct() {
        $host = getenv('MPD_HOST') ?: 'mpd';
        $port = (int)(getenv('MPD_PORT') ?: 6600);
        $this->socket = @fsockopen($host, $port, $errno, $errstr, 2);
        if (!$this->socket) throw new RuntimeException("MPD niet bereikbaar: $errstr");
        stream_set_timeout($this->socket, 2);
        fgets($this->socket); // greeting
    }
    public function command(string $command): array {
        fwrite($this->socket, $command . "\n");
        $lines = [];
        while (($line = fgets($this->socket)) !== false) {
            $line = trim($line);
            if ($line === 'OK') return $lines;
            if (str_starts_with($line, 'ACK')) throw new RuntimeException($line);
            if (str_contains($line, ': ')) {
                [$key, $value] = explode(': ', $line, 2);
                $lines[$key] = $value;
            }
        }
        throw new RuntimeException('Onvolledig antwoord van MPD');
    }
    public function close(): void { if ($this->socket) fclose($this->socket); }
    public function __destruct() { $this->close(); }
}
