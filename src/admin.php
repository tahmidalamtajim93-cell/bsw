<?php
declare(strict_types=1);

function auth_card(string $title, string $inner): string
{
    return '<div class="auth-wrap"><div class="card auth-card"><div class="card-body p-4"><img src="/assets/images/logo.png" height="80" alt="BSW logo" class="d-block mx-auto mb-3"><h1 class="h4 text-center mb-4">' . e($title) . '</h1>' . $inner . '</div></div></div>';
}
function input(string $name, string $label, string $type = 'text', string $value = '', string $extra = 'required'): string
{
    return '<div class="mb-3"><label class="form-label" for="i_' . $name . '">' . e($label) . '</label><input class="form-control" id="i_' . $name . '" name="' . $name . '" type="' . $type . '" value="' . e($value) . '" ' . $extra . '></div>';
}

/** First-run only: creates the first superadmin. Needs the SETUP_KEY env var; disabled forever once an admin exists. */
function admin_setup(): void
{
    $key = (string)getenv('SETUP_KEY');
    if ((int)val('SELECT count(*) FROM administrators') > 0 || strlen($key) < 16) abort(404);
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $email = strtolower(post('email'));
        $pw = (string)($_POST['password'] ?? '');
        if (rate_limited('setup')) $err = 'Too many attempts. Wait 15 minutes.';
        elseif (!hash_equals($key, post('setup_key'))) { record_attempt('setup'); $err = 'Setup key is wrong.'; }
        elseif (post('name') === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Enter your name and a valid email.';
        elseif ($p = password_problem($pw)) $err = $p;
        else {
            // The WHERE clause prevents two simultaneous setups.
            run("INSERT INTO administrators(name,email,password_hash,role) SELECT ?,?,?,'superadmin' WHERE NOT EXISTS (SELECT 1 FROM administrators)", [mb_substr(post('name'), 0, 120), $email, password_hash($pw, PASSWORD_DEFAULT)]);
            flash('Administrator created. Please log in.');
            redirect('/admin/login');
        }
    }
    page('Setup', auth_card('Create first administrator', ($err ? '<div class="alert alert-danger">' . e($err) . '</div>' : '') . '<form method="post">' . csrf_field() . input('setup_key', 'Setup key (from your hosting dashboard)', 'password') . input('name', 'Your name', 'text', post('name')) . input('email', 'Email', 'email', post('email')) . input('password', 'New password (10+ characters)', 'password', '', 'required minlength="10" autocomplete="new-password"') . '<button class="btn btn-primary w-100">Create administrator</button></form>'), 'bare');
}

function admin_login(): void
{
    if (current_admin()) redirect('/admin');
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $email = strtolower(post('email'));
        if (rate_limited("admin:$email")) { http_response_code(429); $err = 'Too many failed attempts. Try again in 15 minutes.'; }
        else {
            $user = check_login("admin:$email", row('SELECT * FROM administrators WHERE email=? AND is_active', [$email]), (string)($_POST['password'] ?? ''));
            if ($user) { start_admin_session($user); log_activity('login'); if ($user['role'] === 'superadmin') auto_backup_if_due(); redirect('/admin'); }
            $err = 'Email or password is incorrect.';
        }
    }
    page('Admin login', auth_card('Administrator login', ($err ? '<div class="alert alert-danger">' . e($err) . '</div>' : '') . '<form method="post">' . csrf_field() . input('email', 'Email', 'email', post('email'), 'required autocomplete="username"') . input('password', 'Password', 'password', '', 'required autocomplete="current-password"') . '<button class="btn btn-primary w-100">Log in</button></form>'), 'bare');
}

function totals(?string $from = null, ?string $to = null): array
{
    $from ??= '1900-01-01';
    $to ??= '2999-12-31';
    $d = (float)val("SELECT COALESCE(sum(amount),0) FROM donations WHERE status='verified' AND donated_on BETWEEN ? AND ?", [$from, $to]);
    $i = (float)val('SELECT COALESCE(sum(amount),0) FROM income WHERE txn_date BETWEEN ? AND ?', [$from, $to]);
    $x = (float)val('SELECT COALESCE(sum(amount),0) FROM expenses WHERE txn_date BETWEEN ? AND ?', [$from, $to]);
    return ['donations' => $d, 'other' => $i, 'income' => $d + $i, 'expenses' => $x, 'balance' => $d + $i - $x];
}

function admin_dashboard(): void
{
    $a = require_admin();
    $money = in_array($a['role'], ['superadmin', 'finance'], true);
    $stats = [
        ['Total members', (int)val('SELECT count(*) FROM members'), 'people-fill'],
        ['Active members', (int)val("SELECT count(*) FROM members WHERE status='active'"), 'person-check-fill'],
        ['Upcoming events', (int)val("SELECT count(*) FROM events WHERE status='upcoming'"), 'calendar-event'],
        ['Completed events', (int)val("SELECT count(*) FROM events WHERE status='completed'"), 'calendar-check'],
    ];
    if ($money) {
        $t = totals();
        array_push($stats, ['Total donations', money($t['donations']), 'heart-fill'], ['Total income (incl. donations)', money($t['income']), 'arrow-down-circle'], ['Total expenses', money($t['expenses']), 'arrow-up-circle'], ['Current balance', money($t['balance']), 'wallet2']);
    }
    $launched = site_launched();
    $h = '<div class="d-flex justify-content-between"><h1 class="h3">Welcome, ' . e($a['name']) . '</h1><button type="button" class="btn btn-outline-secondary btn-sm align-self-start no-print" data-print><i class="bi bi-printer"></i> Print</button></div><p class="text-secondary">' . date('l, d F Y · g:i A') . ' (Asia/Dhaka)</p>';
    $h .= '<div class="alert alert-' . ($launched ? 'success' : 'info') . '">' . ($launched ? 'The public website is <strong>LIVE</strong>.' : 'Pre-launch mode: visitors see the Coming Soon page. <a href="/preview">Preview the public website</a>.') . '</div>';
    $h .= '<div class="row g-3 mb-4">';
    $tones = ['green', 'blue', 'amber', 'teal', 'rose', 'green', 'blue', 'navy'];
    foreach ($stats as $i => [$label, $value, $icon]) $h .= '<div class="col-6 col-lg-3"><div class="card stat tone-' . $tones[$i] . ' h-100"><div class="card-body"><i class="bi bi-' . $icon . '"></i><div class="stat-value">' . e($value) . '</div><div class="stat-label">' . e($label) . '</div></div></div></div>';
    $h .= '</div>';
    $quick = $a['role'] === 'finance' ? [['donations', 'Record donation'], ['income', 'Add income'], ['expenses', 'Add expense']] : [['members', 'Add member'], ['events', 'Create event'], ['notices', 'Publish notice'], ['tournaments', 'New tournament']];
    if ($a['role'] === 'superadmin') $quick[] = ['donations', 'Record donation'];
    $h .= '<div class="card mb-3"><div class="card-body"><h2 class="h5">Quick actions</h2>';
    foreach ($quick as [$m, $l]) $h .= '<a class="btn btn-outline-primary me-2 mb-2" href="/admin/m/' . $m . '/new">' . $l . '</a>';
    $h .= '</div></div>';

    // ---- charts (pure CSS, no libraries) ----
    $h .= '<div class="row g-3 mb-3">';
    $ms = ['active' => '#0B7A4B', 'pending' => '#F4C95D', 'inactive' => '#8aa0b5', 'rejected' => '#d9534f'];
    $counts = array_column(rows('SELECT status, count(*) AS n FROM members GROUP BY status'), 'n', 'status');
    $tot = array_sum($counts);
    $acc = 0; $stops = [];
    foreach ($ms as $k => $col) { $n = (int)($counts[$k] ?? 0); if (!$n) continue; $a = $acc / $tot * 100; $acc += $n; $stops[] = "$col {$a}% " . ($acc / $tot * 100) . '%'; }
    $ring = $tot ? 'conic-gradient(' . implode(',', $stops) . ')' : 'conic-gradient(#dfe7ee 0 100%)';
    $h .= '<div class="col-lg-4"><div class="card h-100"><div class="card-body"><h2 class="h5">Members by status</h2><div class="donut" style="background:' . $ring . '"><span>' . $tot . '<small>members</small></span></div><ul class="legend">';
    foreach ($ms as $k => $col) $h .= '<li><i style="background:' . $col . '"></i>' . ucfirst($k) . ' <b>' . (int)($counts[$k] ?? 0) . '</b></li>';
    $h .= '</ul></div></div></div>';
    if ($money) {
        $mon = rows("SELECT to_char(m,'Mon') AS lbl, to_char(m,'YYYY-MM') AS ym FROM generate_series(date_trunc('month',CURRENT_DATE)-interval '5 months', date_trunc('month',CURRENT_DATE), interval '1 month') m ORDER BY m");
        $in = array_column(rows("SELECT ym, sum(a) AS v FROM (SELECT to_char(donated_on,'YYYY-MM') ym, amount a FROM donations WHERE status='verified' UNION ALL SELECT to_char(txn_date,'YYYY-MM'), amount FROM income) x GROUP BY ym"), 'v', 'ym');
        $out = array_column(rows("SELECT to_char(txn_date,'YYYY-MM') ym, sum(amount) v FROM expenses GROUP BY 1"), 'v', 'ym');
        $max = max(1, ...array_map(fn($m) => max((float)($in[$m['ym']] ?? 0), (float)($out[$m['ym']] ?? 0)), $mon));
        $h .= '<div class="col-lg-8"><div class="card h-100"><div class="card-body"><h2 class="h5">Income and expenses, last 6 months</h2><div class="bars">';
        foreach ($mon as $m) {
            $i = (float)($in[$m['ym']] ?? 0); $o = (float)($out[$m['ym']] ?? 0);
            $h .= '<div class="bar-col"><div class="bar-pair"><span class="bar in" style="height:' . round($i / $max * 100) . '%" title="Income ' . e(money($i)) . '"></span><span class="bar out" style="height:' . round($o / $max * 100) . '%" title="Expenses ' . e(money($o)) . '"></span></div><small>' . e($m['lbl']) . '</small></div>';
        }
        $h .= '</div><ul class="legend"><li><i style="background:#0B7A4B"></i>Income (incl. verified donations)</li><li><i style="background:#1769AA"></i>Expenses</li></ul>' . (array_sum($in) + array_sum($out) ? '' : '<p class="text-secondary small mb-0">No transactions yet. Bars appear as you record them.</p>') . '</div></div></div>';
    }
    $h .= '</div>';

    $notes = [];
    if ($n = (int)val("SELECT count(*) FROM members WHERE status='pending'")) $notes[] = [$n . ' member application(s) awaiting approval', '/admin/m/members?status=pending'];
    if ($n = (int)val("SELECT count(*) FROM event_registrations WHERE status='pending'")) $notes[] = [$n . ' event registration(s) pending', '/admin/m/event_registrations?status=pending'];
    if ($money && ($n = (int)val("SELECT count(*) FROM donations WHERE status='pending'"))) $notes[] = [$n . ' donation(s) awaiting verification', '/admin/m/donations?status=pending'];
    $h .= '<div class="row g-3"><div class="col-lg-5"><div class="card h-100"><div class="card-body"><h2 class="h5">Notifications</h2>';
    foreach ($notes as [$l, $u]) $h .= '<a class="d-block mb-2" href="' . e($u) . '">• ' . e($l) . '</a>';
    if (!$notes) $h .= '<p class="text-secondary mb-0">Nothing needs attention.</p>';
    $h .= '</div></div></div><div class="col-lg-7"><div class="card h-100"><div class="card-body"><h2 class="h5">Recent activities</h2><ul class="list-group list-group-flush">';
    foreach (rows('SELECT l.*, a.name FROM activity_logs l LEFT JOIN administrators a ON a.id=l.admin_id ORDER BY l.id DESC LIMIT 10') as $l) $h .= '<li class="list-group-item px-0 small"><strong>' . e($l['name'] ?? '—') . '</strong> ' . e($l['action'] . ' ' . $l['details']) . '<span class="text-secondary float-end">' . e(date('d M, g:i A', strtotime($l['created_at']))) . '</span></li>';
    $h .= '</ul></div></div></div></div>';
    page('Dashboard', $h, 'admin');
}

function admin_member_status(int $id): void
{
    require_admin(['editor']);
    csrf_check();
    $s = post('status');
    if (!in_array($s, ['active', 'rejected'], true)) abort(422);
    run('UPDATE members SET status=? WHERE id=?', [$s, $id]);
    assign_membership_no($id);
    log_activity('member ' . ($s === 'active' ? 'approved' : 'rejected'), "#$id");
    flash('Member updated.');
    redirect('/admin/m/members');
}

function admin_settings(): void
{
    require_admin(['superadmin']);
    $text = ['announcement_en' => 'Launch announcement (English)', 'announcement_bn' => 'Launch announcement (Bangla)', 'about_en' => 'About (English)', 'about_bn' => 'About (Bangla)', 'contact_phone' => 'Public contact phone', 'contact_email' => 'Public contact email'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        if (post('action') === 'launch' || post('action') === 'unlaunch') {
            $me = current_admin();
            if (!password_verify((string)($_POST['password'] ?? ''), $me['password_hash'])) flash('Password is incorrect. Launch switch not changed.', 'danger');
            else {
                $on = post('action') === 'launch';
                save_setting('public_launched', $on ? '1' : '0');
                log_activity($on ? 'LAUNCHED public site' : 'locked public site');
                flash($on ? 'The public website is now LIVE. Eid Mubarak!' : 'Public website locked again.');
            }
        } else {
            $d = DateTime::createFromFormat('!Y-m-d\TH:i', post('launch_date'));
            if ($d) save_setting('launch_date', post('launch_date'));
            foreach ($text as $k => $_) save_setting($k, mb_substr(post($k), 0, 3000));
            log_activity('settings updated');
            flash('Settings saved.');
        }
        redirect('/admin/settings');
    }
    $on = site_launched();
    $h = '<h1 class="h3 mb-3">Launch & settings</h1><div class="card card-body mb-4 border-' . ($on ? 'success' : 'warning') . '"><h2 class="h5">Public launch switch</h2><p>Status: <strong>' . ($on ? 'LIVE — public features are open' : 'LOCKED — visitors see Coming Soon') . '</strong></p><form method="post" data-confirm="' . ($on ? 'Lock the public website?' : 'Open the website to everyone now?') . '" class="row g-2">' . csrf_field() . '<input type="hidden" name="action" value="' . ($on ? 'unlaunch' : 'launch') . '"><div class="col-sm-6"><input class="form-control" type="password" name="password" placeholder="Your password to confirm" aria-label="Your password" required></div><div class="col-auto"><button class="btn btn-' . ($on ? 'outline-danger' : 'success') . '">' . ($on ? 'Lock public site' : 'Launch public website') . '</button></div></form></div>';
    $h .= '<form method="post" class="card card-body">' . csrf_field() . input('launch_date', 'Launch date & time (Asia/Dhaka) — countdown only; adjust after the moon sighting', 'datetime-local', setting('launch_date'));
    foreach ($text as $k => $l) {
        if (str_starts_with($k, 'contact')) $h .= input($k, $l, 'text', setting($k), '');
        else $h .= '<div class="mb-3"><label class="form-label" for="s_' . $k . '">' . e($l) . '</label><textarea class="form-control" id="s_' . $k . '" name="' . $k . '" rows="3">' . e(setting($k)) . '</textarea></div>';
    }
    $h .= '<button class="btn btn-primary align-self-start">Save settings</button></form>';
    page('Settings', $h, 'admin');
}

function admin_users(): void
{
    $me = require_admin(['superadmin']);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $action = post('action');
        $id = (int)post('id');
        try {
            if ($action === 'create') {
                $email = strtolower(post('email'));
                $pw = (string)($_POST['password'] ?? '');
                $role = post('role');
                if (post('name') === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['superadmin', 'editor', 'finance'], true)) throw new InvalidArgumentException('Fill in all fields correctly.');
                if ($p = password_problem($pw)) throw new InvalidArgumentException($p);
                run('INSERT INTO administrators(name,email,password_hash,role) VALUES(?,?,?,?)', [mb_substr(post('name'), 0, 120), $email, password_hash($pw, PASSWORD_DEFAULT), $role]);
                log_activity('admin created', $email);
                flash('Administrator added.');
            } elseif ($action === 'toggle' && $id !== (int)$me['id']) {
                run('UPDATE administrators SET is_active = NOT is_active WHERE id=?', [$id]);
                log_activity('admin toggled', "#$id");
                flash('Administrator updated.');
            }
        } catch (Throwable $ex) { flash(db_error_message($ex), 'danger'); }
        redirect('/admin/users');
    }
    $h = '<h1 class="h3 mb-3">Administrators</h1><div class="card mb-4"><div class="table-responsive"><table class="table mb-0 align-middle"><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr>';
    foreach (rows('SELECT * FROM administrators ORDER BY id') as $u) {
        $h .= '<tr><td>' . e($u['name']) . '</td><td>' . e($u['email']) . '</td><td>' . e($u['role']) . '</td><td>' . ($u['is_active'] ? 'Active' : 'Disabled') . '</td><td>' . ((int)$u['id'] !== (int)$me['id'] ? action_button('/admin/users', $u['is_active'] ? 'Disable' : 'Enable', 'secondary', ['action' => 'toggle', 'id' => $u['id']]) : '(you)') . '</td></tr>';
    }
    $h .= '</table></div></div><form method="post" class="card card-body">' . csrf_field() . '<input type="hidden" name="action" value="create"><h2 class="h5">Add administrator</h2>' . input('name', 'Name') . input('email', 'Email', 'email') . input('password', 'Temporary password (10+ characters)', 'password', '', 'required minlength="10" autocomplete="new-password"') . '<div class="mb-3"><label class="form-label" for="role">Role</label><select class="form-select" id="role" name="role"><option value="editor">Editor (members, sports, events, news, welfare)</option><option value="finance">Finance (donations, income, expenses, reports)</option><option value="superadmin">Super admin (everything)</option></select></div><button class="btn btn-primary align-self-start">Add</button></form>';
    page('Administrators', $h, 'admin');
}

function admin_password(): void
{
    $me = require_admin();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $new = (string)($_POST['new'] ?? '');
        if (!password_verify((string)($_POST['current'] ?? ''), $me['password_hash'])) flash('Current password is wrong.', 'danger');
        elseif ($p = password_problem($new)) flash($p, 'danger');
        else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            run('UPDATE administrators SET password_hash=? WHERE id=?', [$hash, (int)$me['id']]);
            log_activity('password changed');
            start_admin_session(['id' => $me['id'], 'password_hash' => $hash]);
            flash('Password changed.');
        }
        redirect('/admin/password');
    }
    page('Change password', '<h1 class="h3 mb-3">Change password</h1><form method="post" class="card card-body">' . csrf_field() . input('current', 'Current password', 'password') . input('new', 'New password', 'password', '', 'required minlength="10" autocomplete="new-password"') . '<button class="btn btn-primary align-self-start">Change password</button></form>', 'admin');
}

const BACKUP_TABLES = ['administrators', 'files', 'members', 'member_documents', 'sports_categories', 'tournaments', 'teams', 'players', 'matches', 'events', 'attendance', 'event_registrations', 'notices', 'donations', 'income', 'expenses', 'welfare_projects', 'beneficiaries', 'gallery', 'documents', 'activity_logs', 'website_settings'];

function make_backup(): string
{
    $out = ['app' => 'bsw', 'version' => 1, 'created' => date('c'), 'tables' => []];
    db()->beginTransaction();
    db()->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    foreach (BACKUP_TABLES as $tb) {
        $data = rows("SELECT * FROM $tb");
        if ($tb === 'files') foreach ($data as &$r) $r['data'] = base64_encode(file_bytes($r['data']));
        unset($r);
        $out['tables'][$tb] = $data;
    }
    db()->commit();
    return gzencode(json_encode($out, JSON_UNESCAPED_UNICODE));
}
/** Stores a backup inside the database and keeps only the newest 5. */
function save_backup_online(string $kind): void
{
    $gz = make_backup();
    $st = db()->prepare('INSERT INTO backups(kind,size,data) VALUES(?,?,?)');
    $st->bindValue(1, $kind);
    $st->bindValue(2, strlen($gz), PDO::PARAM_INT);
    $st->bindValue(3, $gz, PDO::PARAM_LOB);
    $st->execute();
    run('DELETE FROM backups WHERE id NOT IN (SELECT id FROM backups ORDER BY id DESC LIMIT 5)');
}
/** Called after a super admin logs in: makes a weekly backup if none is newer than 7 days. */
function auto_backup_if_due(): void
{
    try {
        if (!val("SELECT 1 FROM backups WHERE created_at > now() - interval '7 days' LIMIT 1")) save_backup_online('auto');
    } catch (Throwable $e) { error_log('auto backup failed: ' . $e); }
}

function admin_backup(): void
{
    require_admin(['superadmin']);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        if (query('dl') !== '') {
            $b = row('SELECT * FROM backups WHERE id=?', [(int)query('dl')]) ?? abort(404);
            log_activity('backup downloaded', 'saved #' . $b['id']);
            header('Content-Type: application/gzip');
            header('Content-Disposition: attachment; filename="bsw-backup-' . date('Y-m-d-His', strtotime($b['created_at'])) . '.json.gz"');
            echo file_bytes($b['data']);
            return;
        }
        $h = '<div class="d-flex justify-content-between"><h1 class="h3 mb-3">Backup</h1></div><div class="card card-body mb-3"><h2 class="h5">Online backups</h2><p class="text-secondary">Saved inside your online database. Nothing is stored on your computer. A backup is made automatically about once a week when a super admin logs in, and the newest 5 are kept. They protect against mistakes and deleted records. They are in the same database, so download one now and then and keep it somewhere safe in case the whole database is lost.</p><form method="post" class="mb-3">' . csrf_field() . '<input type="hidden" name="action" value="save"><button class="btn btn-primary"><i class="bi bi-cloud-arrow-up"></i> Save backup online now</button></form><div class="table-responsive"><table class="table align-middle mb-0"><tr><th>Date</th><th>Type</th><th>Size</th><th></th></tr>';
        foreach (rows('SELECT id, kind, size, created_at FROM backups ORDER BY id DESC') as $b) $h .= '<tr><td>' . e(date('d M Y, g:i A', strtotime($b['created_at']))) . '</td><td>' . e($b['kind']) . '</td><td>' . e(round($b['size'] / 1048576, 2)) . ' MB</td><td class="text-end"><a class="btn btn-sm btn-outline-success me-1" href="/admin/backup?dl=' . (int)$b['id'] . '">Download</a>' . action_button('/admin/backup', 'Delete', 'danger', ['action' => 'delete', 'id' => $b['id']], 'Delete this backup?') . '</td></tr>';
        $h .= '</table></div><p class="small text-secondary mt-2 mb-0">To restore, follow BACKUP.md.</p></div><div class="card card-body"><h2 class="h5">Download a fresh copy</h2><form method="post">' . csrf_field() . '<input type="hidden" name="action" value="download"><button class="btn btn-outline-primary"><i class="bi bi-download"></i> Download backup now</button></form></div>';
        page('Backup', $h, 'admin');
        return;
    }
    csrf_check();
    $a = post('action');
    if ($a === 'save') { save_backup_online('manual'); log_activity('backup saved online'); flash('Backup saved online.'); redirect('/admin/backup'); }
    if ($a === 'delete') { run('DELETE FROM backups WHERE id=?', [(int)post('id')]); log_activity('backup deleted'); flash('Backup deleted.'); redirect('/admin/backup'); }
    log_activity('backup downloaded');
    header('Content-Type: application/gzip');
    header('Content-Disposition: attachment; filename="bsw-backup-' . date('Y-m-d-His') . '.json.gz"');
    echo make_backup();
}


/* ---------- attendance by QR scan ---------- */
function admin_attendance(): void
{
    $a = require_admin(['editor']);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $act = post('action');
        if ($act === 'start' && ($ev = row('SELECT id, title FROM events WHERE id=?', [(int)post('event_id')]))) {
            $_SESSION['att_event'] = (int)$ev['id'];
            log_activity('attendance started', $ev['title']);
            flash('Attendance is on. Scan member ID cards with your phone camera.');
        } elseif ($act === 'stop') {
            unset($_SESSION['att_event']);
            flash('Attendance stopped.');
        } elseif ($act === 'remove') {
            run('DELETE FROM attendance WHERE id=?', [(int)post('id')]);
            log_activity('attendance removed', '#' . (int)post('id'));
            flash('Removed.');
        }
        redirect('/admin/attendance');
    }
    $cur = !empty($_SESSION['att_event']) ? row('SELECT * FROM events WHERE id=?', [(int)$_SESSION['att_event']]) : null;
    $h = '<div class="d-flex flex-wrap gap-2 justify-content-between mb-3"><h1 class="h3 mb-0">Attendance</h1>' . ($cur ? '<button type="button" class="btn btn-outline-secondary no-print" data-print><i class="bi bi-printer"></i> Print</button>' : '') . '</div>';
    if (!$cur) {
        $h .= '<div class="card card-body"><p>Choose the event, then scan each member\'s ID card QR code with your phone camera. You must stay logged in on that phone.</p><form method="post" class="row g-2">' . csrf_field() . '<input type="hidden" name="action" value="start"><div class="col-sm-8"><select class="form-select" name="event_id" required aria-label="Event"><option value="">Choose event…</option>';
        foreach (rows("SELECT id, title, event_date FROM events WHERE status <> 'cancelled' ORDER BY event_date DESC LIMIT 100") as $e) $h .= '<option value="' . (int)$e['id'] . '">' . e($e['title'] . ' (' . date('d M Y', strtotime($e['event_date'])) . ')') . '</option>';
        $h .= '</select></div><div class="col-auto"><button class="btn btn-primary"><i class="bi bi-qr-code-scan"></i> Start attendance</button></div></form></div>';
        page('Attendance', $h, 'admin');
        return;
    }
    $list = rows('SELECT t.id, t.marked_at, m.name, m.membership_no, m.position FROM attendance t JOIN members m ON m.id=t.member_id WHERE t.event_id=? ORDER BY t.marked_at', [(int)$cur['id']]);
    $h .= '<div class="alert alert-success no-print"><strong>Taking attendance:</strong> ' . e($cur['title']) . '. Scan an ID card QR with your phone camera, open the link, and tap <em>Mark present</em>. ' . action_button('/admin/attendance', 'Stop', 'dark', ['action' => 'stop']) . '</div>';
    $h .= '<h2 class="h5">' . e($cur['title']) . ' · ' . e(date('d M Y', strtotime($cur['event_date']))) . ' · Present: <span class="badge text-bg-success">' . count($list) . '</span></h2><div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><tr><th>#</th><th>Name</th><th>Member ID</th><th>Position</th><th>Time</th><th class="no-print"></th></tr>';
    foreach ($list as $i => $r) $h .= '<tr><td>' . ($i + 1) . '</td><td>' . e($r['name']) . '</td><td>' . e($r['membership_no']) . '</td><td>' . e($r['position']) . '</td><td>' . e(date('g:i A', strtotime($r['marked_at']))) . '</td><td class="no-print">' . action_button('/admin/attendance', 'Remove', 'danger', ['action' => 'remove', 'id' => $r['id']], 'Remove this attendance?') . '</td></tr>';
    if (!$list) $h .= '<tr><td colspan="6" class="text-center text-secondary py-4">Nobody marked present yet.</td></tr>';
    page('Attendance', $h . '</table></div></div>', 'admin');
}

function admin_attendance_mark(): void
{
    require_admin(['editor']);
    csrf_check();
    $tok = post('token');
    $m = preg_match('/^[a-f0-9]{32}$/', $tok) ? row("SELECT id, name FROM members WHERE verify_token=? AND status='active'", [$tok]) : null;
    $ev = !empty($_SESSION['att_event']) ? row('SELECT id, title FROM events WHERE id=?', [(int)$_SESSION['att_event']]) : null;
    if (!$m || !$ev) { flash('Could not mark attendance. Start attendance for an event first.', 'danger'); redirect('/admin/attendance'); }
    $new = run('INSERT INTO attendance(event_id,member_id,marked_by) VALUES(?,?,?) ON CONFLICT (event_id,member_id) DO NOTHING', [(int)$ev['id'], (int)$m['id'], (int)$_SESSION['admin_id']])->rowCount();
    if ($new) log_activity('attendance', $m['name'] . ' @ ' . $ev['title']);
    flash($new ? $m['name'] . ' marked present.' : $m['name'] . ' was already marked present.', $new ? 'success' : 'warning');
    redirect('/verify/' . $tok);
}


/* ---------- admin gives a member a username and password ---------- */
function admin_member_login(int $id): void
{
    require_admin(['editor']);
    $m = row('SELECT id, name, username, status, (password_hash IS NOT NULL) AS has_login FROM members WHERE id=?', [$id]) ?? abort(404);
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        if (post('action') === 'remove') {
            run('UPDATE members SET username=NULL, password_hash=NULL WHERE id=?', [$id]);
            log_activity('member login removed', "#$id");
            flash('Login removed. The member can no longer log in.');
            redirect('/admin/m/members');
        }
        $u = strtolower(post('username'));
        $pw = (string)($_POST['password'] ?? '');
        if (!preg_match('/^[a-z0-9._-]{4,30}$/', $u)) $err = 'Username: 4 to 30 characters, lowercase letters, numbers, dot, dash or underscore.';
        elseif ($p = password_problem($pw)) $err = $p;
        else {
            try {
                run('UPDATE members SET username=?, password_hash=? WHERE id=?', [$u, password_hash($pw, PASSWORD_DEFAULT), $id]);
                log_activity('member login set', "#$id $u");
                flash('Login saved. Username: ' . $u . '. Give the member this username and the password you typed. Only active members can log in, after the website launches.');
                redirect('/admin/m/members');
            } catch (PDOException $ex) { $err = $ex->getCode() === '23505' ? 'This username is already taken.' : 'Could not save.'; }
        }
    }
    $suggest = $m['username'] ?? strtolower(preg_replace('/[^a-z0-9]/i', '', explode(' ', $m['name'])[0])) . random_int(100, 999);
    $pw = substr(str_shuffle('abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 10) . random_int(10, 99);
    $h = '<a href="/admin/m/members">&larr; Members</a><h1 class="h3 my-3">Member login: ' . e($m['name']) . '</h1>' . ($m['status'] !== 'active' ? '<div class="alert alert-warning">This member is <strong>' . e($m['status']) . '</strong>. The login works only after the member is <em>active</em>.</div>' : '') . ($err ? '<div class="alert alert-danger">' . e($err) . '</div>' : '')
        . '<form method="post" class="card card-body" autocomplete="off">' . csrf_field() . input('username', 'Username', 'text', post('username') ?: $suggest, 'required pattern="[a-z0-9._-]{4,30}" autocapitalize="none"') . input('password', 'Password (shown so you can pass it on; the member can change it later)', 'text', $pw, 'required minlength="10" autocomplete="off"') . '<div><button class="btn btn-primary">Save login</button></div></form>';
    if ($m['has_login']) $h .= '<form method="post" class="mt-3" data-confirm="Remove this member\'s login?">' . csrf_field() . '<input type="hidden" name="action" value="remove"><button class="btn btn-outline-danger">Remove login</button></form>';
    page('Member login', $h, 'admin');
}
