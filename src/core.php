<?php
declare(strict_types=1);

/* ---------- database ---------- */
function db(): PDO
{
    static $pdo;
    if ($pdo) return $pdo;
    $url = getenv('DATABASE_URL');
    if (!$url) throw new RuntimeException('DATABASE_URL is not set');
    $p = parse_url($url);
    parse_str($p['query'] ?? '', $q);
    $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=%s', $p['host'], $p['port'] ?? 5432, ltrim($p['path'], '/'), $q['sslmode'] ?? 'require');
    $pdo = new PDO($dsn, rawurldecode($p['user']), rawurldecode($p['pass'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET search_path TO bsw, public");
    $pdo->exec("SET timezone TO 'Asia/Dhaka'");
    return $pdo;
}
function run(string $sql, array $args = []): PDOStatement
{
    $st = db()->prepare($sql);
    foreach (array_values($args) as $i => $v) {
        $st->bindValue($i + 1, $v, match (true) { is_bool($v) => PDO::PARAM_BOOL, is_int($v) => PDO::PARAM_INT, $v === null => PDO::PARAM_NULL, default => PDO::PARAM_STR });
    }
    $st->execute();
    return $st;
}
function rows(string $sql, array $a = []): array { return run($sql, $a)->fetchAll(); }
function row(string $sql, array $a = []): ?array { return run($sql, $a)->fetch() ?: null; }
function val(string $sql, array $a = []): mixed { return run($sql, $a)->fetchColumn(); }

/* ---------- settings ---------- */
function setting(string $key, string $default = ''): string
{
    static $all;
    if ($all === null) $all = array_column(rows('SELECT key, value FROM website_settings'), 'value', 'key');
    return $all[$key] ?? $default;
}
function save_setting(string $key, string $value): void
{
    run('INSERT INTO website_settings(key,value) VALUES(?,?) ON CONFLICT (key) DO UPDATE SET value = excluded.value', [$key, $value]);
}

/* ---------- output helpers ---------- */
function e(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function t(string $en, string $bn): string { return LANG === 'bn' ? $bn : $en; }
function money(mixed $n): string { return '৳' . number_format((float)$n, 2); }
function redirect(string $to): never { header('Location: ' . $to, true, 303); exit; }
function flash(string $msg, string $type = 'success'): void { $_SESSION['flash'][] = [$type, $msg]; }
function abort(int $code, string $msg = ''): never
{
    http_response_code($code);
    page($code . '', '<div class="container py-5 text-center"><h1 class="display-4">' . $code . '</h1><p>' . e($msg ?: 'Page not available.') . '</p><a class="btn btn-primary" href="/">' . e(t('Back to home', 'হোমে ফিরুন')) . '</a></div>', 'bare');
    exit;
}

/* ---------- CSRF ---------- */
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void
{
    $given = $_POST['_csrf'] ?? '';
    if (!is_string($given) || !hash_equals(csrf_token(), $given)) abort(419, 'Your form expired. Go back, reload the page and try again.');
}
function post(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function query(string $k): string { $v = $_GET[$k] ?? ''; return is_string($v) ? trim($v) : ''; }

function client_ip(): string
{
    return substr((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 60);
}
function base_url(): string
{
    $env = getenv('APP_URL') ?: getenv('RENDER_EXTERNAL_URL');
    if ($env) return rtrim($env, '/');
    $host = preg_replace('/[^a-z0-9.\-:\[\]]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return (IS_HTTPS ? 'https://' : 'http://') . $host;
}

/* ---------- uploads ---------- */
const MAX_UPLOAD = 2 * 1024 * 1024;

/** Validates and stores an upload. Returns file id, null if nothing was chosen. */
function store_upload(string $field, bool $imageOnly, bool $public): ?int
{
    $f = $_FILES[$field] ?? null;
    if (!$f || !is_int($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > MAX_UPLOAD) throw new InvalidArgumentException('Upload failed. Files must be 2 MB or smaller.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$imageOnly) $allowed += ['application/pdf' => 'pdf'];
    if (!isset($allowed[$mime])) throw new InvalidArgumentException($imageOnly ? 'Only JPG, PNG or WEBP images are allowed.' : 'Only JPG, PNG, WEBP or PDF files are allowed.');
    if (str_starts_with($mime, 'image/')) {
        $info = getimagesize($f['tmp_name']);
        if (!$info || $info[0] * $info[1] > 16_000_000) throw new InvalidArgumentException('Image is invalid or too large (max 16 megapixels).');
    }
    $name = preg_replace('/[^\p{L}\p{N} ._-]/u', '', pathinfo((string)$f['name'], PATHINFO_FILENAME)) ?: 'file';
    $st = db()->prepare('INSERT INTO files(name,mime,size,is_public,data) VALUES(?,?,?,?,?) RETURNING id');
    $st->bindValue(1, mb_substr($name, 0, 150) . '.' . $allowed[$mime]);
    $st->bindValue(2, $mime);
    $st->bindValue(3, (int)$f['size'], PDO::PARAM_INT);
    $st->bindValue(4, $public, PDO::PARAM_BOOL);
    $st->bindValue(5, file_get_contents($f['tmp_name']), PDO::PARAM_LOB);
    $st->execute();
    return (int)$st->fetchColumn();
}
function file_bytes(mixed $data): string { return is_resource($data) ? stream_get_contents($data) : (string)$data; }

function serve_file(int $id): never
{
    $f = row('SELECT * FROM files WHERE id=?', [$id]);
    if (!$f) abort(404);
    $admin = current_admin();
    $ownPhoto = !empty($_SESSION['member_id']) && val('SELECT 1 FROM members WHERE id=? AND photo_id=?', [(int)$_SESSION['member_id'], $id]);
    $isPublic = $f['is_public'] && (site_launched() || $admin);
    if (!$admin && !$isPublic && !$ownPhoto) abort(404);
    header('Content-Type: ' . $f['mime']);
    header('Content-Disposition: inline; filename="' . rawurlencode($f['name']) . '"');
    header('Cache-Control: private, max-age=600');
    echo file_bytes($f['data']);
    exit;
}

/* ---------- launch gate ---------- */
function site_launched(): bool { return setting('public_launched') === '1'; }

/* ---------- layout ---------- */
function page(string $title, string $body, string $layout = 'public'): void { require __DIR__ . '/views/layout.php'; }
