<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

require_login();

$user_id = $_SESSION['user_id'];

$sql = "SELECT * FROM notifications
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 50";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);

$notifications = $stmt->fetchAll();

if (!empty($notifications)) {
    $ids = array_column($notifications, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $update = $pdo->prepare(
        "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND id IN ($placeholders)"
    );
    $update->execute(array_merge([$user_id], $ids));
}

$pageTitle = t('notifications');

include '../includes/header.php';
?>

<h1><?= e(t('my_notifications')) ?></h1>

<?php if (count($notifications) > 0): ?>

    <?php foreach ($notifications as $notification): ?>

        <div class="card">

            <p>
                <?= e(translate_notification_message($notification['message'])) ?>
            </p>

            <small class="live-ago" data-updated-ts="<?= (int)(strtotime((string)$notification['created_at']) ?: time()) ?>" title="<?= e($notification['created_at']) ?>">
                <?= e(time_ago($notification['created_at'])) ?>
            </small>

        </div>

    <?php endforeach; ?>

<?php else: ?>

    <div class="card empty-state">
        <p><?= e(t('no_notifications')) ?></p>
        <div class="actions">
            <a class="btn" href="preferences.php"><?= e(t('manage_areas_btn')) ?></a>
            <a class="btn btn-outline" href="dashboard.php"><?= e(t('dashboard')) ?></a>
        </div>
    </div>

<?php endif; ?>

<?php include '../includes/footer.php'; ?>
