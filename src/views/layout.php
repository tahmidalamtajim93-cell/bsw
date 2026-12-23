<?php /** @var string $title, $body, $layout */
$flashes = $_SESSION['flash'] ?? []; unset($_SESSION['flash']);
$admin = $layout === 'admin' ? current_admin() : null;
?><!doctype html>
<html lang="<?= LANG ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · Barakah Sports &amp; Welfare</title>
<?php if ($layout !== 'public' || !site_launched()): ?><meta name="robots" content="noindex"><?php endif ?>
<link rel="icon" href="/assets/images/logo.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/vendor/bootstrap.min.css">
<link rel="stylesheet" href="/assets/vendor/bi/bootstrap-icons.min.css">
<link rel="stylesheet" href="/assets/vendor/fonts.css?v=2">
<link rel="stylesheet" href="/assets/css/app.css?v=3">
<script src="/assets/js/theme.js"></script>
</head>
<body>
<?php
$alerts = '';
foreach ($flashes as [$type, $msg]) $alerts .= '<div class="alert alert-' . e($type) . '" role="alert">' . e($msg) . '</div>';
if ($layout === 'admin' && $admin):
    $groups = [];
    foreach (modules() as $key => $m) if ($admin['role'] === 'superadmin' || in_array($admin['role'], $m[2], true)) $groups[$m[4]][$key] = $m[0];
?>
<nav class="navbar navbar-dark brandbar sticky-top no-print"><div class="container-fluid">
  <button class="navbar-toggler d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#side" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
  <a class="navbar-brand me-auto ms-2" href="/admin"><img src="/assets/images/logo.svg" width="32" height="32" alt=""> BSW Admin</a>
  <button class="btn btn-sm btn-outline-light me-2" data-theme-toggle aria-label="Toggle dark mode"><i class="bi bi-moon-stars"></i></button>
  <form method="post" action="/logout"><?= csrf_field() ?><button class="btn btn-sm btn-light">Log out</button></form>
</div></nav>
<div class="admin-shell">
  <aside class="offcanvas-lg offcanvas-start sidebar no-print" tabindex="-1" id="side"><div class="offcanvas-body d-block p-3">
    <a href="/admin"><i class="bi bi-speedometer2"></i> Dashboard</a>
    <?php foreach ($groups as $g => $items): ?><h6><?= e($g) ?></h6><?php foreach ($items as $k => $label): ?><a href="/admin/m/<?= $k ?>"><?= e($label) ?></a><?php endforeach; endforeach ?>
    <h6>System</h6>
    <?php if ($admin['role'] !== 'editor'): ?><a href="/admin/reports">Financial reports</a><?php endif ?>
    <?php if ($admin['role'] === 'superadmin'): ?><a href="/admin/settings">Launch &amp; settings</a><a href="/admin/users">Administrators</a><a href="/admin/backup">Backup</a><?php endif ?>
    <a href="/admin/password">Change password</a>
    <a href="/preview">Preview public site</a>
  </div></aside>
  <main class="admin-main"><?= $alerts ?><?= $body ?></main>
</div>
<?php elseif ($layout === 'public'): $loggedMember = !empty($_SESSION['member_id']); ?>
<?php if (!site_launched()): ?><div class="preview-bar">Admin preview — visitors still see the Coming Soon page. <a href="/admin">Back to admin</a></div><?php endif ?>
<nav class="navbar navbar-expand-lg navbar-dark brandbar"><div class="container">
  <a class="navbar-brand" href="/"><img src="/assets/images/logo.svg" width="36" height="36" alt=""> BSW</a>
  <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="nav"><ul class="navbar-nav ms-auto align-items-lg-center">
    <?php foreach (['notices' => t('News', 'খবর'), 'events' => t('Events', 'ইভেন্ট'), 'sports' => t('Sports', 'খেলাধুলা'), 'welfare' => t('Welfare', 'কল্যাণ'), 'gallery' => t('Gallery', 'গ্যালারি'), 'join' => t('Join', 'যোগ দিন'), ($loggedMember ? 'account' : 'login') => $loggedMember ? t('My account', 'আমার অ্যাকাউন্ট') : t('Member login', 'সদস্য লগইন')] as $u => $l): ?><li class="nav-item"><a class="nav-link" href="/<?= $u ?>"><?= e($l) ?></a></li><?php endforeach ?>
    <li class="nav-item"><a class="nav-link" href="?lang=<?= LANG === 'bn' ? 'en' : 'bn' ?>"><?= LANG === 'bn' ? 'English' : 'বাংলা' ?></a></li>
    <li class="nav-item"><button class="btn btn-sm btn-outline-light" data-theme-toggle aria-label="Toggle dark mode"><i class="bi bi-moon-stars"></i></button></li>
  </ul></div>
</div></nav>
<main><?php if ($alerts): ?><div class="container pt-3"><?= $alerts ?></div><?php endif ?><?= $body ?></main>
<footer class="site-footer"><div class="container"><strong>Barakah Sports &amp; Welfare</strong><br><?= e(t('Bir Ujjali, Kapasia, Gazipur, Bangladesh', 'বীর উজলী, কাপাসিয়া, গাজীপুর, বাংলাদেশ')) ?><?php foreach (['contact_phone', 'contact_email'] as $c) if (setting($c)) echo '<br>' . e(setting($c)) ?></div></footer>
<?php else: ?>
<?php if ($alerts): ?><div class="container pt-3"><?= $alerts ?></div><?php endif ?><?= $body ?>
<?php endif ?>
<script src="/assets/vendor/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js?v=2"></script>
</body></html>
