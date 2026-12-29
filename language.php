<?php

require_once 'config/database.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        http_response_code(403);
        die(e(t('invalid_request')));
    }

    $language = $_POST['language'] ?? 'en';

    if (in_array($language, allowed_languages(), true)) {
        $_SESSION['language'] = $language;

        if (logged_in()) {
            $stmt = $pdo->prepare("UPDATE users SET language = ? WHERE id = ?");
            $stmt->execute([$language, $_SESSION['user_id']]);
        }
    }

    $returnTo = $_POST['return_to'] ?? '';
    $basePrefix = base_url('');
    $parts = is_string($returnTo) ? parse_url($returnTo) : false;
    $hasNoOrigin = is_array($parts)
        && empty($parts['scheme'])
        && empty($parts['host'])
        && empty($parts['user'])
        && empty($parts['pass']);
    $path = $hasNoOrigin ? ($parts['path'] ?? '') : '';

    if (
        $path !== '' &&
        strpos($path, $basePrefix) === 0 &&
        strpos($path, '//') === false &&
        strpos($path, '\\') === false &&
        strpos($returnTo, "\r") === false &&
        strpos($returnTo, "\n") === false
    ) {
        $target = $path;
        if (!empty($parts['query'])) {
            $target .= '?' . $parts['query'];
        }
        header('Location: ' . $target);
    } else {
        header('Location: ' . base_url('index.php'));
    }

    exit;
}

$pageTitle = t('language_page_title');
$lang = current_language();
?>

<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>

<link rel="stylesheet"
href="<?= e(base_url('assets/css/style.css')) ?>">
</head>

<body class="language-page">

<div class="language-card">

    <div class="language-logo">⚡ PowerWatch</div>

    <h1><?= e(t('choose_language')) ?></h1>

    <p><?= e(t('language_description')) ?></p>

    <form method="POST" action="<?= e(base_url('language.php')) ?>">

        <?= csrf_field() ?>

        <input type="hidden" name="return_to"
        value="<?= e(base_url('index.php')) ?>">

        <button class="language-option" type="submit"
        name="language" value="ta">
            🇱🇰 தமிழ்
            <span>Tamil</span>
        </button>

        <button class="language-option" type="submit"
        name="language" value="en">
            🇱🇰 English
            <span>English</span>
        </button>

        <button class="language-option" type="submit"
        name="language" value="si">
            🇱🇰 සිංහල
            <span>Sinhala</span>
        </button>

    </form>

    <small><?= e(t('language_footer')) ?></small>

</div>

</body>
</html>
