<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_login();
$areas = $pdo->query("SELECT * FROM areas ORDER BY name")->fetchAll();
$validAreaIds = array_map('intval', array_column($areas, 'id'));
$issueTags = issue_tags();
$validIssueTags = array_keys($issueTags);

$subStmt = $pdo->prepare("SELECT area_id FROM user_area_subscriptions WHERE user_id = ? LIMIT 1");
$subStmt->execute([$_SESSION['user_id']]);
$defaultAreaId = (int)($subStmt->fetchColumn() ?: 0);

$msg = '';
$error = '';
$showSafetyAlert = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = t('invalid_request');
    } else {
        $area = (int)($_POST['area_id'] ?? 0);
        $desc = trim($_POST['description'] ?? '');
        $issueTag = trim($_POST['issue_tag'] ?? '');
        if ($issueTag !== '' && !in_array($issueTag, $validIssueTags, true)) {
            $issueTag = '';
        }
        $issueTagDb = $issueTag !== '' ? $issueTag : null;
        if (in_array($issueTag, ['fallen_wire', 'transformer_issue'], true)) {
            $showSafetyAlert = true;
        }
        $defaultAreaId = $area;
        $descLen = function_exists('mb_strlen') ? mb_strlen($desc, 'UTF-8') : strlen($desc);
        if (!in_array($area, $validAreaIds, true)) {
            $error = t('invalid_area');
        } elseif ($desc === '') {
            $error = t('description_required');
        } elseif ($descLen > 1000) {
            $error = t('report_too_long');
        } else {
            $s = $pdo->prepare("SELECT id FROM incidents WHERE area_id=? AND status NOT IN ('community_restored','resolved') AND created_at>=NOW()-INTERVAL 24 HOUR ORDER BY id DESC LIMIT 1");
            $s->execute([$area]);
            $existing = $s->fetch();
            if ($existing) {
                $id = $existing['id'];
                $cool = $pdo->prepare("SELECT 1 FROM reports WHERE incident_id = ? AND user_id = ? AND created_at >= NOW() - INTERVAL 2 MINUTE LIMIT 1");
                $cool->execute([$id, $_SESSION['user_id']]);
                if ($cool->fetch()) {
                    $error = t('report_cooldown');
                } else {
                    $pdo->prepare("INSERT INTO reports(incident_id,user_id,details) VALUES(?,?,?)")->execute([$id, $_SESSION['user_id'], $desc]);
                    if ($issueTagDb !== null) {
                        $pdo->prepare("UPDATE incidents SET issue_tag = COALESCE(issue_tag, ?) WHERE id = ?")->execute([$issueTagDb, $id]);
                    }
                    $pdo->prepare("INSERT INTO incident_votes(incident_id,user_id,vote) VALUES(?,?,'outage') ON DUPLICATE KEY UPDATE vote='outage', updated_at=NOW()")->execute([$id, $_SESSION['user_id']]);
                    recalculate_incident_status_from_votes($pdo, $id);
                    $msg = t('confirmation_added');
                }
            } else {
                $pdo->prepare("INSERT INTO incidents(area_id,user_id,description,issue_tag,status) VALUES(?,?,?,?,'reported')")->execute([$area, $_SESSION['user_id'], $desc, $issueTagDb]);
                $id = $pdo->lastInsertId();
                $pdo->prepare("INSERT INTO reports(incident_id,user_id,details) VALUES(?,?,?)")->execute([$id, $_SESSION['user_id'], $desc]);
                $pdo->prepare("INSERT INTO incident_votes(incident_id,user_id,vote) VALUES(?,?,'outage') ON DUPLICATE KEY UPDATE vote='outage', updated_at=NOW()")->execute([$id, $_SESSION['user_id']]);
                notify_area_users($pdo, $area, 'A new interruption report was submitted for an area you follow.');
                $msg = t('report_submitted');
            }
        }
    }
}
$pageTitle = t('report_page_title');
include '../includes/header.php';
?>
<div class="form-card">
    <h1><?= e(t('report_heading')) ?></h1>
    <p class="muted"><?= e(t('report_privacy_note')) ?></p>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($msg): ?><p class="success"><?= e($msg) ?></p><?php endif; ?>
    <div id="safety-alert" class="safety-alert" <?= $showSafetyAlert ? '' : 'hidden' ?>>
        <strong>⚠️ <?= e(t('safety_warning_title')) ?></strong>
        <p><?= e(t('safety_warning_text')) ?></p>
    </div>
    <form method="post">
        <?= csrf_field() ?>
        <label><?= e(t('area')) ?></label>
        <select name="area_id" required>
            <?php foreach ($areas as $a): ?>
                <option value="<?= (int)$a['id'] ?>" <?= (int)$a['id'] === $defaultAreaId ? 'selected' : '' ?>><?= e(t_area($a['name'])) ?></option>
            <?php endforeach; ?>
        </select>
        <label><?= e(t('issue_type')) ?></label>
        <div class="tag-picker">
            <label class="tag-option">
                <input type="radio" name="issue_tag" value="" checked>
                <span><?= e(t('issue_none')) ?></span>
            </label>
            <?php foreach ($issueTags as $tagKey => $tagLabel): ?>
                <label class="tag-option <?= in_array($tagKey, ['fallen_wire', 'transformer_issue'], true) ? 'tag-danger' : '' ?>">
                    <input type="radio" name="issue_tag" value="<?= e($tagKey) ?>" data-danger="<?= in_array($tagKey, ['fallen_wire', 'transformer_issue'], true) ? '1' : '0' ?>">
                    <span><?= e($tagLabel) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <label><?= e(t('what_happened')) ?></label>
        <textarea name="description" rows="4" maxlength="1000" required placeholder="<?= e(t('report_placeholder')) ?>"></textarea>
        <button class="btn"><?= e(t('submit_report')) ?></button>
    </form>
</div>
<?php include '../includes/footer.php'; ?>