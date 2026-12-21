<?php
declare(strict_types=1);

function current_admin(): ?array
{
    static $cache = false;
    if ($cache !== false) return $cache;
    if (empty($_SESSION['admin_id'])) return $cache = null;
    // Re-read every request so deactivation and role changes apply immediately.
    $a = row('SELECT * FROM administrators WHERE id=? AND is_active', [(int)$_SESSION['admin_id']]);
    if (!$a || !hash_equals((string)($_SESSION['pw_mark'] ?? ''), substr(hash('sha256', $a['password_hash']), 0, 16))) return $cache = null;
    return $cache = $a;
}
function require_admin(array $roles = []): array
{
    $a = current_admin();
    if (!$a) redirect('/admin/login');
    if ($roles && $a['role'] !== 'superadmin' && !in_array($a['role'], $roles, true)) abort(403, 'Your role does not have access to this section.');
    return $a;
}
function log_activity(string $action, string $details = ''): void
{
    run('INSERT INTO activity_logs(admin_id,action,details,ip) VALUES(?,?,?,?)', [$_SESSION['admin_id'] ?? null, $action, mb_substr($details, 0, 300), client_ip()]);
}

/* ---------- rate limiting: per account+IP 5, per account 20, per IP 30 in 15 minutes ---------- */
function rate_limited(string $id): bool
{
    run("DELETE FROM login_attempts WHERE created_at < now() - interval '1 day'");
    $since = "created_at > now() - interval '15 minutes'";
    return (int)val("SELECT count(*) FROM login_attempts WHERE identifier=? AND ip=? AND $since", [$id, client_ip()]) >= 5
        || (int)val("SELECT count(*) FROM login_attempts WHERE identifier=? AND $since", [$id]) >= 20
        || (int)val("SELECT count(*) FROM login_attempts WHERE ip=? AND $since", [client_ip()]) >= 30;
}
function record_attempt(string $id): void { run('INSERT INTO login_attempts(identifier,ip) VALUES(?,?)', [$id, client_ip()]); }

/** Returns the matching row or null. Always spends one bcrypt check to hide which emails exist. */
function check_login(string $id, ?array $user, string $password): ?array
{
    $dummy = '$2y$10$abcdefghijklmnopqrstuuM0vJ1sN0nVbq1m8t7o3xq0pQ0w3m2a';
    $ok = password_verify($password, $user['password_hash'] ?? $dummy);
    if ($ok && $user) { run('DELETE FROM login_attempts WHERE identifier=? AND ip=?', [$id, client_ip()]); return $user; }
    record_attempt($id);
    return null;
}

function password_problem(string $p): ?string
{
    if (strlen($p) < 10) return 'Password must be at least 10 characters.';
    if (strlen($p) > 72) return 'Password must be at most 72 characters.';
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) return 'Password needs letters and numbers.';
    return null;
}

function start_admin_session(array $a): void
{
    session_regenerate_id(true);
    unset($_SESSION['member_id'], $_SESSION['csrf']);
    $_SESSION['admin_id'] = (int)$a['id'];
    $_SESSION['pw_mark'] = substr(hash('sha256', $a['password_hash']), 0, 16);
}
function logout(): never
{
    $_SESSION = [];
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'secure' => IS_HTTPS, 'samesite' => 'Lax']);
    session_destroy();
    redirect('/');
}
