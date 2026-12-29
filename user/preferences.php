<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_login();
$error = '';
$areas = $pdo->query("SELECT * FROM areas ORDER BY name")->fetchAll();
$validAreaIds = array_map('intval', array_column($areas, 'id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = t('invalid_request');
    } else {
        $lang = normalize_language($_POST['language'] ?? 'en');
        $pdo->prepare("UPDATE users SET language=? WHERE id=?")->execute([$lang, $_SESSION['user_id']]);
        $_SESSION['language'] = $lang;
        $pdo->prepare("DELETE FROM user_area_subscriptions WHERE user_id=?")->execute([$_SESSION['user_id']]);
        $ins = $pdo->prepare("INSERT IGNORE INTO user_area_subscriptions(user_id,area_id) VALUES(?,?)");
        $selected = is_array($_POST['areas'] ?? null) ? $_POST['areas'] : [];
        foreach ($selected as $a) {
            $areaId = (int)$a;
            if (in_array($areaId, $validAreaIds, true)) {
                $ins->execute([$_SESSION['user_id'], $areaId]);
            }
        }
        header('Location: dashboard.php');
        exit;
    }
}

$uStmt = $pdo->prepare("SELECT language FROM users WHERE id=?");
$uStmt->execute([$_SESSION['user_id']]);
$savedLang = normalize_language($uStmt->fetchColumn() ?: current_language());

$subStmt = $pdo->prepare("SELECT area_id FROM user_area_subscriptions WHERE user_id=?");
$subStmt->execute([$_SESSION['user_id']]);
$subscribedIds = array_map('intval', array_column($subStmt->fetchAll(), 'area_id'));

$pageTitle = t('edit_preferences');
include '../includes/header.php';
?>
<div class="form-card"><h1><?= e(t('my_preferences')) ?></h1><?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?><form method="post"><?= csrf_field() ?><label><?= e(t('language')) ?></label><select name="language"><option value="ta" <?= $savedLang === 'ta' ? 'selected' : '' ?>>தமிழ்</option><option value="en" <?= $savedLang === 'en' ? 'selected' : '' ?>>English</option><option value="si" <?= $savedLang === 'si' ? 'selected' : '' ?>>සිංහල</option></select><label><?= e(t('follow_your_areas')) ?></label><?php foreach ($areas as $a): ?><label class="check"><input type="checkbox" name="areas[]" value="<?= (int)$a['id'] ?>" <?= in_array((int)$a['id'], $subscribedIds, true) ? 'checked' : '' ?>> <?= e(t_area($a['name'])) ?></label><?php endforeach; ?><button class="btn"><?= e(t('save_preferences')) ?></button></form><p class="muted"><a href="change_password.php"><?= e(t('change_password')) ?></a></p></div><?php include '../includes/footer.php'; ?>