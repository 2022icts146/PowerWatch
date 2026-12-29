<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = t('invalid_request');
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? '';
        $lang = $_POST['language'] ?? 'en';
        if (!in_array($lang, allowed_languages(), true)) {
            $lang = 'en';
        }
        if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($pass) >= 8) {
            try {
                $s = $pdo->prepare("INSERT INTO users(name,email,password_hash,language) VALUES(?,?,?,?)");
                $s->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $lang]);
                session_regenerate_id(true);
                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['user_name'] = $name;
                $_SESSION['role'] = 'user';
                $_SESSION['language'] = $lang;
                header('Location: user/preferences.php');
                exit;
            } catch (PDOException $e) {
                $error = t('registration_failed');
            }
        } else {
            $error = t('invalid_registration');
        }
    }
}
$selectedLang = current_language();
$pageTitle = t('register');
include 'includes/header.php';
?>
<div class="form-card"><h1><?= e(t('create_your_account')) ?></h1><p><?= e(t('choose_language_first')) ?></p><?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
<form method="post"><?= csrf_field() ?><label><?= e(t('preferred_language')) ?></label><select name="language"><option value="ta" <?= $selectedLang === 'ta' ? 'selected' : '' ?>>தமிழ்</option><option value="en" <?= $selectedLang === 'en' ? 'selected' : '' ?>>English</option><option value="si" <?= $selectedLang === 'si' ? 'selected' : '' ?>>සිංහල</option></select>
<label><?= e(t('full_name')) ?></label><input name="name" required><label><?= e(t('email')) ?></label><input type="email" name="email" required><label><?= e(t('password_min_label')) ?></label><input type="password" name="password" minlength="8" required><button class="btn"><?= e(t('register')) ?></button></form></div>
<?php include 'includes/footer.php'; ?>