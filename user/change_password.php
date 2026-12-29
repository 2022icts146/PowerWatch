<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_login();

$msg = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = t('invalid_request');
    } else {
        $current = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($current, $hash)) {
            $error = t('password_wrong');
        } elseif (strlen($newPass) < 8) {
            $error = t('password_short');
        } elseif ($newPass !== $confirm) {
            $error = t('password_mismatch');
        } else {
            $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
                ->execute([password_hash($newPass, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            session_regenerate_id(true);
            $msg = t('password_updated');
        }
    }
}

$pageTitle = t('change_password');
include '../includes/header.php';
?>
<div class="form-card">
    <h1><?= e(t('change_password')) ?></h1>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($msg): ?><p class="success"><?= e($msg) ?></p><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label><?= e(t('current_password')) ?></label>
        <input type="password" name="current_password" required>
        <label><?= e(t('new_password')) ?></label>
        <input type="password" name="new_password" minlength="8" required>
        <label><?= e(t('confirm_password')) ?></label>
        <input type="password" name="confirm_password" minlength="8" required>
        <button class="btn"><?= e(t('change_password')) ?></button>
    </form>
</div>
<?php include '../includes/footer.php'; ?>
