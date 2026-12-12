<?php
declare(strict_types=1);
require __DIR__ . '/mpd.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$dbPath = getenv('DB_PATH') ?: __DIR__ . '/data/radio.sqlite';
$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE IF NOT EXISTS stations (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, url TEXT NOT NULL, favorite INTEGER NOT NULL DEFAULT 0, position INTEGER NOT NULL DEFAULT 0)');
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'status';

function out(array $data, int $code = 200): never {
    http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit;
}
try {
    if ($action === 'stations' && $method === 'GET') {
        $rows = $GLOBALS['db']->query('SELECT * FROM stations ORDER BY position, name')->fetchAll(PDO::FETCH_ASSOC);
        out(['stations' => $rows]);
    }
    if ($action === 'station' && $method === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $name = trim((string)($in['name'] ?? '')); $url = trim((string)($in['url'] ?? ''));
        if ($name === '' || !filter_var($url, FILTER_VALIDATE_URL)) out(['error'=>'Naam en geldige stream-URL zijn verplicht'], 422);
        $q = $db->prepare('INSERT INTO stations(name,url,favorite,position) VALUES(?,?,?,COALESCE((SELECT MAX(position)+1 FROM stations),0))');
        $q->execute([$name,$url,!empty($in['favorite']) ? 1 : 0]);
        out(['ok'=>true,'id'=>(int)$db->lastInsertId()]);
    }
    if ($action === 'station' && $method === 'DELETE') {
        $q=$db->prepare('DELETE FROM stations WHERE id=?'); $q->execute([(int)($_GET['id']??0)]); out(['ok'=>true]);
    }
    $mpd = new MpdClient();
    if ($action === 'status') {
        $s=$mpd->command('status'); $c=$mpd->command('currentsong');
        out(['state'=>$s['state']??'stop','volume'=>(int)($s['volume']??0),'song'=>$c,'error'=>null]);
    }
    if ($action === 'play') {
        $id=(int)($_POST['id']??0);
        $q=$db->prepare('SELECT * FROM stations WHERE id=?'); $q->execute([$id]); $station=$q->fetch(PDO::FETCH_ASSOC);
        if (!$station) out(['error'=>'Zender niet gevonden'],404);
        $mpd->command('clear');
        $mpd->command('add "' . addcslashes($station['url'], "\\\"") . '"');
        $mpd->command('play');
        out(['ok'=>true]);
    }
    if ($action === 'pause') { $mpd->command('pause 1'); out(['ok'=>true]); }
    if ($action === 'stop') { $mpd->command('stop'); out(['ok'=>true]); }
    if ($action === 'volume') {
        $v=max(0,min(100,(int)($_POST['value']??0))); $mpd->command("setvol $v"); out(['ok'=>true,'volume'=>$v]);
    }
    if ($action === 'mute') { $mpd->command('setvol 0'); out(['ok'=>true]); }
    out(['error'=>'Onbekende actie'],404);
} catch (Throwable $e) { out(['error'=>$e->getMessage()],503); }
