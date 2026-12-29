<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = t('invalid_request');
    } else {
        $s = $pdo->prepare("SELECT * FROM users WHERE email=?");
        $s->execute([trim($_POST['email'] ?? '')]);
        $u = $s->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $u['id'];
            $_SESSION['user_name'] = $u['name'];
            $_SESSION['role'] = $u['role'];
            $_SESSION['language'] = normalize_language($u['language'] ?? 'en');
            header('Location: ' . ($u['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
            exit;
        } else {
            $error = t('invalid_credentials');
        }
    }
}
$pageTitle = t('login');
include 'includes/header.php';
?><div class="form-card"><h1><?= e(t('welcome_back')) ?></h1><?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?><form method="post"><?= csrf_field() ?><label><?= e(t('email')) ?></label><input type="email" name="email" required><label><?= e(t('password')) ?></label><input type="password" name="password" required><button class="btn"><?= e(t('login')) ?></button></form></div><?php include 'includes/footer.php'; ?>