<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path) && $path !== '/index.php') {
    return false;
}

$root = dirname(__DIR__);
$method = $_SERVER['REQUEST_METHOD'];
const MAX_FILE = 10 * 1024 * 1024;

function json(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function db(string $root): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    @mkdir($root . '/storage/uploads', 0777, true);
    $pdo = new PDO('sqlite:' . $root . '/storage/chat.sqlite', options: [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('CREATE TABLE IF NOT EXISTS rooms (
        id TEXT PRIMARY KEY,
        name TEXT NOT NULL,
        iv TEXT NOT NULL,
        data TEXT NOT NULL,
        created_at INTEGER NOT NULL
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        room TEXT NOT NULL,
        kind TEXT NOT NULL,
        iv TEXT NOT NULL,
        data TEXT NOT NULL,
        file_id TEXT,
        created_at INTEGER NOT NULL
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_room_id ON messages(room, id)');
    return $pdo;
}

function validRoom(mixed $r): bool { return is_string($r) && preg_match('/^[a-f0-9]{64}$/', $r) === 1; }
function validB64(mixed $s, int $max): bool { return is_string($s) && $s !== '' && strlen($s) <= $max && preg_match('#^[A-Za-z0-9+/=]+$#', $s) === 1; }
function roomExists(string $root, string $id): bool
{
    $s = db($root)->prepare('SELECT 1 FROM rooms WHERE id = :i');
    $s->execute(['i' => $id]);
    return (bool)$s->fetchColumn();
}

try {
    if ($method === 'GET' && $path === '/') {
        header('Content-Type: text/html; charset=UTF-8');
        readfile(__DIR__ . '/chat.html');
        exit;
    }

    // GET /api/rooms — список комнат
    if ($method === 'GET' && $path === '/api/rooms') {
        json(db($root)->query('SELECT id, name, iv, data, created_at FROM rooms ORDER BY created_at DESC LIMIT 100')->fetchAll());
    }

    // POST /api/rooms {id, name, iv, data}
    if ($method === 'POST' && $path === '/api/rooms') {
        $in = json_decode((string)file_get_contents('php://input'), true);
        $name = is_array($in) && is_string($in['name'] ?? null) ? trim($in['name']) : '';
        if (!is_array($in) || !validRoom($in['id'] ?? null) || preg_match('/^.{1,60}$/us', $name) !== 1
            || !validB64($in['iv'] ?? null, 32) || !validB64($in['data'] ?? null, 200)) {
            json(['error' => 'invalid room'], 422);
        }
        if (roomExists($root, $in['id'])) json(['error' => 'exists'], 409);
        $stmt = db($root)->prepare('INSERT INTO rooms (id, name, iv, data, created_at) VALUES (:i, :n, :iv, :d, :t)');
        $stmt->execute(['i' => $in['id'], 'n' => $name, 'iv' => $in['iv'], 'd' => $in['data'], 't' => time()]);
        json(['ok' => true], 201);
    }

    // GET /api/messages?room=...&after=ID
    if ($method === 'GET' && $path === '/api/messages') {
        $room = $_GET['room'] ?? '';
        if (!validRoom($room)) json(['error' => 'bad room'], 422);
        $stmt = db($root)->prepare('SELECT id, kind, iv, data, file_id, created_at FROM messages
            WHERE room = :r AND id > :a ORDER BY id LIMIT 200');
        $stmt->execute(['r' => $room, 'a' => (int)($_GET['after'] ?? 0)]);
        json($stmt->fetchAll());
    }

    // POST /api/messages {room, iv, data}
    if ($method === 'POST' && $path === '/api/messages') {
        $in = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($in) || !validRoom($in['room'] ?? null)
            || !validB64($in['iv'] ?? null, 32) || !validB64($in['data'] ?? null, 30000)) {
            json(['error' => 'invalid payload'], 422);
        }
        if (!roomExists($root, $in['room'])) json(['error' => 'no such room'], 404);
        $stmt = db($root)->prepare('INSERT INTO messages (room, kind, iv, data, created_at)
            VALUES (:r, "text", :iv, :d, :t)');
        $stmt->execute(['r' => $in['room'], 'iv' => $in['iv'], 'd' => $in['data'], 't' => time()]);
        json(['ok' => true], 201);
    }

    // POST /api/files
    if ($method === 'POST' && $path === '/api/files') {
        $f = $_FILES['file'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > MAX_FILE
            || !validRoom($_POST['room'] ?? null)
            || !validB64($_POST['iv'] ?? null, 32) || !validB64($_POST['data'] ?? null, 30000)) {
            json(['error' => 'invalid upload (max 10 MB)'], 422);
        }
        if (!roomExists($root, $_POST['room'])) json(['error' => 'no such room'], 404);
        $id = bin2hex(random_bytes(16));
        if (!move_uploaded_file($f['tmp_name'], $root . '/storage/uploads/' . $id . '.bin')) {
            json(['error' => 'cannot save'], 500);
        }
        $stmt = db($root)->prepare('INSERT INTO messages (room, kind, iv, data, file_id, created_at)
            VALUES (:r, "file", :iv, :d, :f, :t)');
        $stmt->execute(['r' => $_POST['room'], 'iv' => $_POST['iv'], 'd' => $_POST['data'], 'f' => $id, 't' => time()]);
        json(['ok' => true], 201);
    }

    // GET /api/files/{id}
    if ($method === 'GET' && preg_match('#^/api/files/([a-f0-9]{32})$#', $path, $m)) {
        $file = $root . '/storage/uploads/' . $m[1] . '.bin';
        if (!is_file($file)) json(['error' => 'not found'], 404);
        header('Content-Type: application/octet-stream');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }

    json(['error' => 'not found'], 404);
} catch (Throwable $e) {
    error_log((string)$e);
    json(['error' => 'server error'], 500);
}
