<?php
if (!isset($pageTitle)) {
    $pageTitle = 'PowerWatch';
}

$lang = current_language();
$unreadCount = 0;
if (logged_in() && isset($pdo) && $pdo instanceof PDO) {
    $unreadCount = unread_notifications_count($pdo, $_SESSION['user_id']);
}

$activeNav = '';
$appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
$scriptFile = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
$relScript = '';
if ($appRoot && $scriptFile && stripos($scriptFile, $appRoot) === 0) {
    $relScript = ltrim(strtolower(substr($scriptFile, strlen($appRoot))), '/');
} else {
    $relScript = strtolower(basename($_SERVER['SCRIPT_NAME'] ?? ''));
}
$navMap = [
    'index.php' => 'home',
    'map.php' => 'map',
    'analytics.php' => 'analytics',
    'user/dashboard.php' => 'dashboard',
    'user/report.php' => 'dashboard',
    'user/preferences.php' => 'dashboard',
    'user/change_password.php' => 'dashboard',
    'admin/dashboard.php' => 'admin',
    'user/notifications.php' => 'notifications',
    'login.php' => 'login',
    'register.php' => 'register'
];
$activeNav = $navMap[$relScript] ?? '';
?>

<!doctype html>
<html lang="<?= e($lang) ?>">

<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#10172b">

<title><?= e($pageTitle) ?></title>

<link rel="manifest" href="<?= e(base_url('manifest.json')) ?>">
<link rel="icon" type="image/svg+xml" href="<?= e(base_url('assets/img/icon.svg')) ?>">
<link rel="apple-touch-icon" href="<?= e(base_url('assets/img/icon.svg')) ?>">

<link rel="stylesheet"
href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<link rel="stylesheet"
href="<?= e(base_url('assets/css/style.css')) ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: '2' ?>">

</head>

<body>

<header class="topbar">

<a class="brand" href="<?= e(base_url('')) ?>">
⚡ PowerWatch
</a>

<nav>

<a href="<?= e(base_url('')) ?>"<?= $activeNav === 'home' ? ' class="active" aria-current="page"' : '' ?>>
<?= t('home') ?>
</a>

<a href="<?= e(base_url('map.php')) ?>"<?= $activeNav === 'map' ? ' class="active" aria-current="page"' : '' ?>>
<?= t('map') ?>
</a>

<a href="<?= e(base_url('analytics.php')) ?>"<?= $activeNav === 'analytics' ? ' class="active" aria-current="page"' : '' ?>>
<?= t('analytics') ?>
</a>

<?php if (logged_in()): ?>

<a href="<?= e(base_url('user/dashboard.php')) ?>"<?= $activeNav === 'dashboard' ? ' class="active" aria-current="page"' : '' ?>>
<?= t('dashboard') ?>
</a>

<?php if (is_admin()): ?>

<a href="<?= e(base_url('admin/dashboard.php')) ?>"<?= $activeNav === 'admin' ? ' class="active" aria-current="page"' : '' ?>>
<?= t('admin') ?>
</a>

<?php endif; ?>

<a href="<?= e(base_url('user/notifications.php')) ?>" class="nav-notif<?= $activeNav === 'notifications' ? ' active' : '' ?>"<?= $activeNav === 'notifications' ? ' aria-current="page"' : '' ?>>
<?= t('notifications') ?><?php if ($unreadCount > 0): ?><span class="nav-badge" aria-label="<?= e(t('unread_notifications')) ?>"><?= $unreadCount ?></span><?php endif; ?>
</a>

<a href="<?= e(base_url('logout.php')) ?>">
<?= t('logout') ?>
</a>

<?php else: ?>

<a href="<?= e(base_url('login.php')) ?>"<?= $activeNav === 'login' ? ' class="active" aria-current="page"' : '' ?>>
<?= t('login') ?>
</a>

<a href="<?= e(base_url('register.php')) ?>"<?= $activeNav === 'register' ? ' class="active" aria-current="page"' : '' ?>>
<?= t('register') ?>
</a>

<?php endif; ?>

<form class="nav-language"
method="POST"
action="<?= e(base_url('language.php')) ?>">

<?= csrf_field() ?>

<input type="hidden" name="return_to"
value="<?= e($_SERVER['REQUEST_URI'] ?? base_url('')) ?>">

<select name="language"
onchange="this.form.submit()"
aria-label="<?= e(t('select_language')) ?>">

<option value="en" <?= $lang === 'en' ? 'selected' : '' ?>>
English
</option>

<option value="ta" <?= $lang === 'ta' ? 'selected' : '' ?>>
தமிழ்
</option>

<option value="si" <?= $lang === 'si' ? 'selected' : '' ?>>
සිංහල
</option>

</select>

</form>

</nav>

</header>

<main class="container">
