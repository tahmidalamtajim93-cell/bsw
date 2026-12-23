<?php
declare(strict_types=1);

// Built-in dev server only: let it serve real asset files.
if (PHP_SAPI === 'cli-server' && str_starts_with((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/assets/') && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) return false;

$path = trim((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
if ($path === 'healthz') { header('Content-Type: text/plain'); echo 'ok'; return; }

require __DIR__ . '/../src/bootstrap.php';

$seg = $path === '' ? [] : explode('/', $path);
$first = $seg[0] ?? '';
$num = fn(int $i) => isset($seg[$i]) && ctype_digit($seg[$i]) ? (int)$seg[$i] : abort(404);
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($first === 'file') serve_file($num(1));

if ($first === 'logout') {
    if (!$isPost) redirect('/');
    csrf_check();
    if (current_admin()) log_activity('logout');
    logout();
}

if ($first === 'admin') {
    header('Cache-Control: no-store');
    switch ($seg[1] ?? '') {
        case '': require_admin(); admin_dashboard(); break;
        case 'login': admin_login(); break;
        case 'setup': admin_setup(); break;
        case 'm': require_admin(); handle_module($seg[2] ?? '', $seg[3] ?? null, $seg[4] ?? null); break;
        case 'member-status': if (!$isPost) abort(405); admin_member_status($num(2)); break;
        case 'idcard': require_admin(['editor']); pdf_id_card(row('SELECT * FROM members WHERE id=?', [$num(2)]) ?? abort(404));
        case 'receipt': pdf_receipt($num(2));
        case 'member-login': admin_member_login($num(2)); break;
        case 'attendance': admin_attendance(); break;
        case 'attendance-mark': if (!$isPost) abort(405); admin_attendance_mark(); break;
        case 'reports': admin_reports(); break;
        case 'settings': admin_settings(); break;
        case 'users': admin_users(); break;
        case 'password': admin_password(); break;
        case 'backup': admin_backup(); break;
        default: require_admin(); abort(404);
    }
    return;
}

if ($first === 'verify') { verify_member($seg[1] ?? ''); return; }

// Admin preview of the public site before launch.
if ($first === 'preview') { require_admin(); $_SESSION['preview'] = true; redirect('/'); }

$preview = !empty($_SESSION['preview']) && current_admin();
if (!site_launched() && !$preview) {
    // Nothing but the Coming Soon page: no registration, no member login, no content.
    if ($path !== '' || $isPost) { if ($isPost) abort(403, 'The website has not launched yet.'); redirect('/'); }
    coming_soon();
    return;
}
// Preview is read-only for public forms.
if (!site_launched() && $isPost) { flash('Preview mode: public forms are disabled until launch.', 'warning'); redirect('/' . implode('/', array_map('rawurlencode', $seg))); }
public_route($seg);
