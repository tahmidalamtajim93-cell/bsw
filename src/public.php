<?php
declare(strict_types=1);

/** Decorative night-match scene: moon, stars, floodlights and a pitch. Pure SVG + CSS, no data. */
function night_scene(bool $ball = true): string
{
    $stars = '';
    foreach ([[6,12],[14,30],[23,8],[31,22],[40,6],[52,15],[61,5],[69,24],[77,10],[86,32],[93,16],[11,48],[89,52],[46,30],[58,36]] as $i => [$x, $y]) $stars .= '<i style="left:' . $x . '%;top:' . $y . '%;animation-delay:-' . ($i * 0.7) . 's"></i>';
    $tower = fn(string $side) => '<div class="tower ' . $side . '"><span class="beam"></span><span class="lamps">' . str_repeat('<b></b>', 6) . '</span><span class="pole"></span></div>';
    return '<div class="scene" aria-hidden="true"><div class="stars">' . $stars . '</div>
    <svg class="moon" viewBox="0 0 100 100"><path d="M62 8a44 44 0 1 0 30 62A36 36 0 0 1 62 8z" fill="#F4C95D"/></svg>'
    . $tower('left') . $tower('right') .
    '<svg class="pitch" viewBox="0 0 1200 220" preserveAspectRatio="xMidYMax slice">
      <path d="M0 70Q600 20 1200 70V220H0Z" fill="#0B7A4B"/>
      <g fill="#0d8a55"><path d="M250 52 130 220H290L360 45Z"/><path d="M490 45 450 220H600L600 45Z"/><path d="M710 45 750 220H910L840 45Z"/><path d="M950 52 1070 220H1200L1200 90 1060 62Z"/></g>
      <g fill="none" stroke="#fff" stroke-opacity=".55" stroke-width="3"><path d="M0 70Q600 20 1200 70"/><path d="M600 46V220"/><ellipse cx="600" cy="126" rx="150" ry="48"/></g>
    </svg>'
    . ($ball ? '<div class="ball-run"><div class="ball-hop"><svg class="ball" viewBox="0 0 100 100"><circle cx="50" cy="50" r="47" fill="#fff" stroke="#10243A" stroke-width="4"/><g fill="#10243A"><path d="M50 32 67 45 60 65H40L33 45Z"/><path d="M50 4 60 12 50 20 40 12ZM94 38 92 52 80 46 82 33ZM78 88 66 94 64 81 75 76ZM22 88 25 76 36 81 34 94ZM6 38 18 33 20 46 8 52Z"/></g></svg></div></div>' : '') . '</div>';
}

function coming_soon(): void
{
    $date = setting('launch_date');
    $ann = setting(LANG === 'bn' ? 'announcement_bn' : 'announcement_en');
    $h = '<main class="soon">' . night_scene() . '<div class="soon-lang"><a href="?lang=en">English</a> · <a href="?lang=bn">বাংলা</a></div><div class="soon-inner">
    <span class="crest"><img src="/assets/images/logo.png" height="150" alt="BSW logo"></span>
    <h1>BARAKAH SPORTS &amp; WELFARE</h1>
    <h2>' . e(t('Something meaningful is coming!', 'অর্থবহ কিছু আসছে!')) . '</h2>
    <p>' . e(t('We are preparing our official digital platform.', 'আমরা আমাদের অফিসিয়াল ডিজিটাল প্ল্যাটফর্ম প্রস্তুত করছি।')) . '</p>
    <p class="launch-badge">' . e(t('Official Launch: Eid-ul-Fitr', 'আনুষ্ঠানিক উদ্বোধন: ঈদুল ফিতর')) . '</p>
    <div class="countdown" data-target="' . e($date) . ':00+06:00" aria-live="off">
      <div><b data-u="d">–</b><span>' . e(t('Days', 'দিন')) . '</span></div><div><b data-u="h">–</b><span>' . e(t('Hours', 'ঘণ্টা')) . '</span></div><div><b data-u="m">–</b><span>' . e(t('Minutes', 'মিনিট')) . '</span></div><div><b data-u="s">–</b><span>' . e(t('Seconds', 'সেকেন্ড')) . '</span></div>
    </div>' . ($ann !== '' ? '<p class="announce">' . e($ann) . '</p>' : '') . '
    <p class="tagline">' . e(t('Stay Connected. Stay Inspired. Stay Together.', 'যুক্ত থাকুন। অনুপ্রাণিত থাকুন। একসাথে থাকুন।')) . '</p>
    </div></main>';
    page('Coming Soon', $h, 'bare');
}

function standings(array $tr): array
{
    $tb = [];
    foreach (rows('SELECT m.*, h.name AS home, a.name AS away FROM matches m JOIN teams h ON h.id=m.home_team_id JOIN teams a ON a.id=m.away_team_id WHERE m.tournament_id=?', [(int)$tr['id']]) as $m) {
        if ($m['status'] === 'cancelled') continue;
        foreach ([[$m['home_team_id'], $m['home'], $m['home_score'], $m['away_score']], [$m['away_team_id'], $m['away'], $m['away_score'], $m['home_score']]] as [$id, $name, $for, $against]) {
            $tb[$id] ??= ['team' => $name, 'p' => 0, 'w' => 0, 'd' => 0, 'l' => 0, 'f' => 0, 'a' => 0, 'pts' => 0];
            if ($m['status'] !== 'completed') continue;
            $r = &$tb[$id];
            $r['p']++; $r['f'] += $for; $r['a'] += $against;
            if ($for > $against) { $r['w']++; $r['pts'] += $tr['win_points']; }
            elseif ($for == $against) { $r['d']++; $r['pts'] += $tr['draw_points']; }
            else $r['l']++;
            unset($r);
        }
    }
    usort($tb, fn($x, $y) => [$y['pts'], $y['f'] - $y['a'], $y['f'], $x['team']] <=> [$x['pts'], $x['f'] - $x['a'], $x['f'], $y['team']]);
    return $tb;
}

function section(string $title, string $inner): string { return '<div class="container py-4"><h1 class="h3 section-title">' . e($title) . '</h1>' . $inner . '</div>'; }
function empty_note(): string { return '<p class="text-secondary">' . e(t('Nothing to show yet.', 'এখনো কিছু নেই।')) . '</p>'; }
function img_tag(mixed $id, string $alt, string $class = 'card-img-top cover'): string { return $id ? '<img loading="lazy" class="' . $class . '" src="/file/' . (int)$id . '" alt="' . e($alt) . '">' : ''; }
function nice_date(?string $d, bool $time = false): string { return $d ? date($time ? 'd M Y, g:i A' : 'd M Y', strtotime($d)) : ''; }

function notice_cards(array $list): string
{
    if (!$list) return empty_note();
    $h = '<div class="row g-3">';
    foreach ($list as $n) $h .= '<div class="col-md-6 col-lg-4"><article class="card h-100 lift">' . img_tag($n['image_id'], $n['title']) . '<div class="card-body"><small class="text-secondary">' . nice_date($n['published_on']) . '</small><h3 class="h5"><a class="stretched-link" href="/notices/' . (int)$n['id'] . '">' . e($n['title']) . '</a></h3><p class="mb-0">' . e(mb_strimwidth($n['body'], 0, 130, '…')) . '</p></div></article></div>';
    return $h . '</div>';
}
function event_cards(array $list): string
{
    if (!$list) return empty_note();
    $h = '<div class="row g-3">';
    foreach ($list as $v) $h .= '<div class="col-md-6 col-lg-4"><article class="card h-100 lift">' . img_tag($v['cover_id'], $v['title']) . '<div class="card-body"><span class="badge text-bg-success">' . e($v['status']) . '</span><h3 class="h5 mt-2"><a class="stretched-link" href="/events/' . (int)$v['id'] . '">' . e($v['title']) . '</a></h3><p class="small mb-0"><i class="bi bi-calendar-event"></i> ' . nice_date($v['event_date'], true) . '<br><i class="bi bi-geo-alt"></i> ' . e($v['location']) . '</p></div></article></div>';
    return $h . '</div>';
}
const PUBLISHED_NOTICES = 'SELECT * FROM notices WHERE is_published AND published_on <= CURRENT_DATE';

function public_home(): void
{
    $about = setting(LANG === 'bn' ? 'about_bn' : 'about_en');
    $h = '<header class="hero">' . night_scene() . '<div class="container"><h1>Barakah Sports &amp; Welfare</h1><p>' . e($about) . '</p><a class="btn btn-light btn-lg me-2" href="/join">' . e(t('Become a member', 'সদস্য হোন')) . '</a><a class="btn btn-outline-light btn-lg" href="/events">' . e(t('See events', 'ইভেন্ট দেখুন')) . '</a></div></header>';
    $h .= section(t('Latest news', 'সর্বশেষ খবর'), notice_cards(rows(PUBLISHED_NOTICES . ' ORDER BY is_featured DESC, published_on DESC LIMIT 3')));
    $h .= section(t('Upcoming events', 'আসন্ন ইভেন্ট'), event_cards(rows("SELECT * FROM events WHERE status IN ('upcoming','ongoing') ORDER BY event_date LIMIT 3")));
    $people = [[t('Project Owner & Director', 'প্রকল্প স্বত্বাধিকারী ও পরিচালক'), 'Tahmid Alam Tajim'], [t('President', 'সভাপতি'), 'Limon Sadeq'], [t('Committee Member', 'কমিটি সদস্য'), 'Siam'], [t('Committee Member', 'কমিটি সদস্য'), 'Rakib'], [t('Committee Member', 'কমিটি সদস্য'), 'Hasan']];
    $c = '<div class="row g-3">';
    foreach ($people as [$role, $name]) $c .= '<div class="col-6 col-md"><div class="card card-body text-center h-100"><i class="bi bi-person-circle fs-1 text-primary"></i><strong>' . e($name) . '</strong><small class="text-secondary">' . e($role) . '</small></div></div>';
    $h .= section(t('Our committee', 'আমাদের কমিটি'), $c . '</div>');
    page(t('Home', 'হোম'), $h);
}

function public_route(array $seg): void
{
    $first = $seg[0] ?? '';
    $id = isset($seg[1]) && ctype_digit($seg[1]) ? (int)$seg[1] : null;
    if ($first === '') { public_home(); return; }
    if (count($seg) > 2) abort(404);
    switch ($first) {
        case 'notices':
            if ($id) {
                $n = row(PUBLISHED_NOTICES . ' AND id=?', [$id]) ?? abort(404);
                page($n['title'], '<article class="container py-4 narrow">' . img_tag($n['image_id'], $n['title'], 'img-fluid rounded mb-3') . '<small class="text-secondary">' . nice_date($n['published_on']) . '</small><h1 class="h2">' . e($n['title']) . '</h1><p>' . nl2br(e($n['body'])) . '</p></article>');
                return;
            }
            page(t('News', 'খবর'), section(t('News & notices', 'খবর ও নোটিশ'), notice_cards(rows(PUBLISHED_NOTICES . ' ORDER BY published_on DESC, id DESC LIMIT 60'))));
            return;
        case 'events':
            if ($id) { public_event($id); return; }
            page(t('Events', 'ইভেন্ট'), section(t('Events', 'ইভেন্ট'), event_cards(rows('SELECT * FROM events ORDER BY event_date DESC LIMIT 60'))));
            return;
        case 'sports':
            if ($id) { public_tournament($id); return; }
            $list = rows('SELECT t.*, c.name AS sport FROM tournaments t LEFT JOIN sports_categories c ON c.id=t.category_id ORDER BY t.start_date DESC NULLS LAST LIMIT 60');
            $h = $list ? '<div class="row g-3">' : empty_note();
            foreach ($list as $x) $h .= '<div class="col-md-6"><div class="card card-body h-100 lift"><span class="badge text-bg-primary align-self-start">' . e($x['sport'] ?? 'Sport') . '</span><h2 class="h5 mt-2"><a class="stretched-link" href="/sports/' . (int)$x['id'] . '">' . e($x['name']) . '</a></h2><span class="small text-secondary">' . e($x['status']) . ' · ' . nice_date($x['start_date']) . ' · ' . e($x['venue']) . '</span></div></div>';
            page(t('Sports', 'খেলাধুলা'), section(t('Tournaments', 'টুর্নামেন্ট'), $h . ($list ? '</div>' : '')));
            return;
        case 'welfare':
            $list = rows('SELECT * FROM welfare_projects WHERE is_published ORDER BY id DESC');
            $h = $list ? '<div class="row g-3">' : empty_note();
            foreach ($list as $w) $h .= '<div class="col-md-6"><div class="card card-body h-100"><h2 class="h5">' . e($w['title']) . '</h2><small class="text-secondary">' . e($w['kind'] . ' · ' . $w['status']) . '</small><p>' . nl2br(e($w['description'])) . '</p><div class="progress" role="progressbar" aria-label="Progress" aria-valuenow="' . (int)$w['progress'] . '" aria-valuemin="0" aria-valuemax="100"><progress value="' . (int)$w['progress'] . '" max="100"></progress></div><small>' . (int)$w['progress'] . '%</small></div></div>';
            page(t('Welfare', 'কল্যাণ'), section(t('Welfare activities', 'কল্যাণ কার্যক্রম'), $h . ($list ? '</div>' : '')));
            return;
        case 'gallery':
            $list = rows('SELECT g.*, v.title AS event FROM gallery g LEFT JOIN events v ON v.id=g.event_id WHERE g.is_published ORDER BY g.id DESC LIMIT 120');
            $albums = [];
            foreach ($list as $g) $albums[$g['event'] ?: ($g['album'] ?: t('General', 'সাধারণ'))][] = $g;
            $h = $list ? '' : empty_note();
            foreach ($albums as $name => $items) {
                $h .= '<h2 class="h5 mt-3">' . e($name) . '</h2><div class="row g-3">';
                foreach ($items as $g) $h .= '<div class="col-6 col-md-4 col-lg-3"><figure class="card h-100">' . img_tag($g['image_id'], $g['title']) . '<figcaption class="card-body p-2 small">' . e($g['title']) . ($g['video_url'] ? '<br><a href="' . e($g['video_url']) . '" target="_blank" rel="noopener noreferrer"><i class="bi bi-play-circle"></i> ' . e(t('Watch video', 'ভিডিও দেখুন')) . '</a>' : '') . '</figcaption></figure></div>';
                $h .= '</div>';
            }
            page(t('Gallery', 'গ্যালারি'), section(t('Gallery', 'গ্যালারি'), $h));
            return;
        case 'join': public_join(); return;
        case 'login': member_login(); return;
        case 'account': member_account(); return;
    }
    abort(404);
}

function public_event(int $id): void
{
    $v = row('SELECT * FROM events WHERE id=?', [$id]) ?? abort(404);
    $open = $v['registration_open'] && in_array($v['status'], ['upcoming', 'ongoing'], true);
    if ($open && $_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $name = post('name'); $phone = post('phone');
        if ($name === '' || mb_strlen($name) > 120 || !preg_match('/^[0-9+\- ]{6,20}$/', $phone)) flash(t('Enter a valid name and phone number.', 'সঠিক নাম ও ফোন নম্বর দিন।'), 'danger');
        elseif (rate_limited('form')) flash(t('Too many submissions. Try later.', 'অনেকবার চেষ্টা হয়েছে। পরে চেষ্টা করুন।'), 'danger');
        else {
            record_attempt('form');
            run('INSERT INTO event_registrations(event_id,name,phone,note) VALUES(?,?,?,?) ON CONFLICT (event_id,phone) DO NOTHING', [$id, $name, $phone, mb_substr(post('note'), 0, 500)]);
            flash(t('Registration received.', 'রেজিস্ট্রেশন পাওয়া গেছে।'));
        }
        redirect("/events/$id");
    }
    $h = '<div class="container py-4 narrow">' . img_tag($v['cover_id'], $v['title'], 'img-fluid rounded mb-3') . '<h1 class="h2">' . e($v['title']) . '</h1><p><i class="bi bi-calendar-event"></i> ' . nice_date($v['event_date'], true) . ' &nbsp; <i class="bi bi-geo-alt"></i> ' . e($v['location']) . '</p><p>' . nl2br(e($v['description'])) . '</p>';
    if ($open) $h .= '<form method="post" class="card card-body"><h2 class="h5">' . e(t('Register', 'রেজিস্ট্রেশন')) . '</h2>' . csrf_field() . input('name', t('Name', 'নাম')) . input('phone', t('Phone', 'ফোন'), 'tel') . input('note', t('Note (optional)', 'মন্তব্য (ঐচ্ছিক)'), 'text', '', '') . '<button class="btn btn-primary">' . e(t('Submit', 'জমা দিন')) . '</button></form>';
    $photos = rows('SELECT * FROM gallery WHERE event_id=? AND is_published AND image_id IS NOT NULL ORDER BY id DESC', [$id]);
    if ($photos) { $h .= '<h2 class="h5 mt-4">' . e(t('Photos', 'ছবি')) . '</h2><div class="row g-2">'; foreach ($photos as $p) $h .= '<div class="col-6 col-md-4">' . img_tag($p['image_id'], $p['title'], 'img-fluid rounded') . '</div>'; $h .= '</div>'; }
    page($v['title'], $h . '</div>');
}

function public_tournament(int $id): void
{
    $tr = row('SELECT * FROM tournaments WHERE id=?', [$id]) ?? abort(404);
    $h = '<p>' . e($tr['description']) . '</p><h2 class="h5">' . e(t('Points table', 'পয়েন্ট টেবিল')) . '</h2>';
    $s = standings($tr);
    if (!$s) $h .= empty_note();
    else {
        $h .= '<div class="table-responsive card"><table class="table mb-0"><tr><th>#</th><th>' . e(t('Team', 'দল')) . '</th><th>P</th><th>W</th><th>D</th><th>L</th><th>+/−</th><th>Pts</th></tr>';
        foreach ($s as $i => $r) $h .= '<tr><td>' . ($i + 1) . '</td><td>' . e($r['team']) . "</td><td>{$r['p']}</td><td>{$r['w']}</td><td>{$r['d']}</td><td>{$r['l']}</td><td>" . ($r['f'] - $r['a']) . "</td><td><strong>{$r['pts']}</strong></td></tr>";
        $h .= '</table></div>';
    }
    $h .= '<h2 class="h5 mt-4">' . e(t('Fixtures & results', 'সূচি ও ফলাফল')) . '</h2><ul class="list-group">';
    foreach (rows('SELECT m.*, h.name AS home, a.name AS away FROM matches m JOIN teams h ON h.id=m.home_team_id JOIN teams a ON a.id=m.away_team_id WHERE m.tournament_id=? ORDER BY m.match_at NULLS LAST, m.id', [$id]) as $m) {
        $score = $m['status'] === 'completed' ? (int)$m['home_score'] . ' – ' . (int)$m['away_score'] : ($m['status'] === 'cancelled' ? 'cancelled' : 'vs');
        $h .= '<li class="list-group-item d-flex justify-content-between flex-wrap"><span>' . e($m['home']) . ' <strong class="mx-2">' . $score . '</strong> ' . e($m['away']) . '</span><small class="text-secondary">' . nice_date($m['match_at'], true) . '</small></li>';
    }
    page($tr['name'], section($tr['name'], $h . '</ul>'));
}

function public_join(): void
{
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $email = strtolower(post('email'));
        $pw = (string)($_POST['password'] ?? '');
        if (rate_limited('form')) $err = 'Too many submissions. Try later.';
        elseif (post('name') === '' || mb_strlen(post('name')) > 120 || !preg_match('/^[0-9+\- ]{6,20}$/', post('phone')) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = t('Enter a valid name, phone and email.', 'সঠিক নাম, ফোন ও ইমেইল দিন।');
        elseif ($p = password_problem($pw)) $err = $p;
        else {
            record_attempt('form');
            // Same message whether or not the email exists.
            run('INSERT INTO members(name,father_name,phone,email,password_hash,address,status) VALUES(?,?,?,?,?,?,\'pending\') ON CONFLICT (email) DO NOTHING', [post('name'), mb_substr(post('father_name'), 0, 120), post('phone'), $email, password_hash($pw, PASSWORD_DEFAULT), mb_substr(post('address'), 0, 500)]);
            flash(t('Application received. You can log in after approval.', 'আবেদন পাওয়া গেছে। অনুমোদনের পর লগইন করতে পারবেন।'));
            redirect('/join');
        }
    }
    page(t('Join', 'যোগ দিন'), '<div class="container py-4 narrow"><h1 class="h3">' . e(t('Membership application', 'সদস্যপদের আবেদন')) . '</h1>' . ($err ? '<div class="alert alert-danger">' . e($err) . '</div>' : '') . '<form method="post" class="card card-body">' . csrf_field() . input('name', t('Full name', 'পূর্ণ নাম'), 'text', post('name')) . input('father_name', t("Father's name", 'পিতার নাম'), 'text', post('father_name'), '') . input('phone', t('Phone', 'ফোন'), 'tel', post('phone')) . input('email', t('Email', 'ইমেইল'), 'email', post('email')) . input('address', t('Address', 'ঠিকানা'), 'text', post('address'), '') . input('password', t('Password (10+ characters, letters and numbers)', 'পাসওয়ার্ড (কমপক্ষে ১০ অক্ষর, অক্ষর ও সংখ্যা)'), 'password', '', 'required minlength="10" autocomplete="new-password"') . '<button class="btn btn-primary">' . e(t('Apply', 'আবেদন করুন')) . '</button></form></div>');
}

function member_login(): void
{
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $email = strtolower(post('email')); // username or email
        if (rate_limited("member:$email")) $err = 'Too many failed attempts. Try again in 15 minutes.';
        else {
            $u = check_login("member:$email", row("SELECT * FROM members WHERE (lower(username)=? OR email=?) AND status='active' AND password_hash IS NOT NULL", [$email, $email]), (string)($_POST['password'] ?? ''));
            if ($u) { session_regenerate_id(true); unset($_SESSION['admin_id'], $_SESSION['csrf']); $_SESSION['member_id'] = (int)$u['id']; redirect('/account'); }
            $err = t('Login failed. Check your details; new applications need approval first.', 'লগইন হয়নি। তথ্য যাচাই করুন; নতুন আবেদন আগে অনুমোদিত হতে হবে।');
        }
    }
    page(t('Member login', 'সদস্য লগইন'), '<div class="container py-4 narrow"><h1 class="h3">' . e(t('Member login', 'সদস্য লগইন')) . '</h1>' . ($err ? '<div class="alert alert-danger">' . e($err) . '</div>' : '') . '<form method="post" class="card card-body">' . csrf_field() . input('email', t('Username or email', 'ইউজারনেম বা ইমেইল'), 'text', post('email'), 'required autocapitalize="none" autocomplete="username"') . input('password', t('Password', 'পাসওয়ার্ড'), 'password') . '<button class="btn btn-primary">' . e(t('Log in', 'লগইন')) . '</button></form></div>');
}

function member_account(): void
{
    $m = empty($_SESSION['member_id']) ? null : row("SELECT * FROM members WHERE id=? AND status='active'", [(int)$_SESSION['member_id']]);
    if (!$m) redirect('/login');
    if (query('card') === '1') pdf_id_card($m);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $new = (string)($_POST['new'] ?? '');
        if (!password_verify((string)($_POST['current'] ?? ''), (string)$m['password_hash'])) flash(t('Current password is wrong.', 'বর্তমান পাসওয়ার্ড ভুল।'), 'danger');
        elseif ($p = password_problem($new)) flash($p, 'danger');
        else { run('UPDATE members SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), (int)$m['id']]); session_regenerate_id(true); flash(t('Password changed.', 'পাসওয়ার্ড বদলানো হয়েছে।')); }
        redirect('/account');
    }
    page(t('My account', 'আমার অ্যাকাউন্ট'), '<div class="container py-4 narrow"><h1 class="h3">' . e($m['name']) . '</h1><div class="card card-body">' . img_tag($m['photo_id'], $m['name'], 'avatar mb-3') . '<dl class="row mb-0"><dt class="col-5">' . e(t('Member ID', 'সদস্য নম্বর')) . '</dt><dd class="col-7">' . e($m['membership_no']) . '</dd><dt class="col-5">' . e(t('Phone', 'ফোন')) . '</dt><dd class="col-7">' . e($m['phone']) . '</dd><dt class="col-5">' . e(t('Address', 'ঠিকানা')) . '</dt><dd class="col-7">' . e($m['address']) . '</dd></dl></div><a class="btn btn-success mt-3" href="/account?card=1">' . e(t('Download ID card (PDF)', 'আইডি কার্ড ডাউনলোড')) . '</a><form method="post" class="card card-body mt-3">' . csrf_field() . '<h2 class="h5">' . e(t('Change password', 'পাসওয়ার্ড বদলান')) . '</h2>' . input('current', t('Current password', 'বর্তমান পাসওয়ার্ড'), 'password') . input('new', t('New password (10+ characters)', 'নতুন পাসওয়ার্ড (১০+ অক্ষর)'), 'password', '', 'required minlength="10" autocomplete="new-password"') . '<button class="btn btn-primary align-self-start">' . e(t('Change password', 'পাসওয়ার্ড বদলান')) . '</button></form><form method="post" action="/logout" class="mt-3">' . csrf_field() . '<button class="btn btn-outline-secondary">' . e(t('Log out', 'লগআউট')) . '</button></form></div>');
}

/** QR target. Shows only what is needed to confirm membership. */
function verify_member(string $token): void
{
    $m = preg_match('/^[a-f0-9]{32}$/', $token) ? row('SELECT id, name, membership_no, status FROM members WHERE verify_token=?', [$token]) : null;
    if (!$m || !$m['membership_no']) abort(404, 'No membership record matches this code.');
    $ok = $m['status'] === 'active';
    page('Verify membership', auth_card('Membership verification', '<div class="alert alert-' . ($ok ? 'success' : 'danger') . ' text-center">' . ($ok ? 'Valid active member' : 'Membership is not active') . '</div><p class="text-center mb-0"><strong>' . e($m['name']) . '</strong><br>' . e($m['membership_no']) . '</p>' . attendance_box($m, $token)), 'bare');
}

/** Only a logged-in admin with attendance switched on sees this. */
function attendance_box(array $m, string $token): string
{
    $adm = current_admin();
    if (!$adm || !in_array($adm['role'], ['superadmin', 'editor'], true) || empty($_SESSION['att_event'])) return '';
    $ev = row('SELECT id, title FROM events WHERE id=?', [(int)$_SESSION['att_event']]);
    if (!$ev) return '';
    $in = row('SELECT marked_at FROM attendance WHERE event_id=? AND member_id=?', [(int)$ev['id'], (int)$m['id']]);
    $h = '<hr><p class="small text-center mb-2">Attendance: <strong>' . e($ev['title']) . '</strong></p>';
    if ($in) return $h . '<div class="alert alert-success text-center fs-5 mb-2">Present since ' . e(date('g:i A', strtotime($in['marked_at']))) . '</div><a class="btn btn-outline-secondary w-100" href="/admin/attendance">Attendance list</a>';
    if ($m['status'] !== 'active') return $h . '<p class="text-danger text-center">Not an active member. Cannot mark present.</p>';
    return $h . '<form method="post" action="/admin/attendance-mark">' . csrf_field() . '<input type="hidden" name="token" value="' . e($token) . '"><button class="btn btn-success btn-lg w-100"><i class="bi bi-check2-circle"></i> Mark present</button></form><a class="d-block text-center mt-2" href="/admin/attendance">Attendance list</a>';
}
