<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_admin($pdo);
$msg = '';
$error = '';
$updatedIncidentId = 0;
$allowed = ['reported', 'investigating', 'possible_restoration', 'community_restored', 'resolved'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = t('invalid_request');
    } else {
        $action = $_POST['action'] ?? 'update_status';

        if ($action === 'update_status') {
            $id = (int)($_POST['incident_id'] ?? 0);
            $status = $_POST['status'] ?? '';
            if ($id <= 0 || !in_array($status, $allowed, true)) {
                $error = t('invalid_incident_status');
            } else {
                $s = $pdo->prepare("SELECT area_id FROM incidents WHERE id=?");
                $s->execute([$id]);
                $a = $s->fetch();
                if (!$a) {
                    $error = t('incident_not_found');
                } else {
                    $pdo->prepare("UPDATE incidents SET status=?,updated_at=NOW() WHERE id=?")->execute([$status, $id]);
                    notify_area_users($pdo, $a['area_id'], 'An incident status was updated to: ' . str_replace('_', ' ', $status));
                    $updatedIncidentId = $id;
                    $msg = t('incident_status_updated');
                }
            }
        } elseif ($action === 'delete_incident') {
            $id = (int)($_POST['incident_id'] ?? 0);
            if ($id <= 0) {
                $error = t('invalid_incident_status');
            } else {
                $del = $pdo->prepare("DELETE FROM incidents WHERE id = ?");
                $del->execute([$id]);
                if ($del->rowCount() > 0) {
                    $msg = t('incident_deleted');
                } else {
                    $error = t('incident_not_found');
                }
            }
        } elseif ($action === 'add_area') {
            $name = trim($_POST['area_name'] ?? '');
            $latRaw = $_POST['latitude'] ?? '';
            $lngRaw = $_POST['longitude'] ?? '';
            $lat = is_numeric($latRaw) ? (float)$latRaw : null;
            $lng = is_numeric($lngRaw) ? (float)$lngRaw : null;
            if ($name === '' || $lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                $error = t('area_invalid');
            } else {
                $exists = $pdo->prepare("SELECT id FROM areas WHERE LOWER(name) = LOWER(?) LIMIT 1");
                $exists->execute([$name]);
                if ($exists->fetch()) {
                    $error = t('area_exists');
                } else {
                    $pdo->prepare("INSERT INTO areas(name, latitude, longitude) VALUES (?, ?, ?)")->execute([$name, $lat, $lng]);
                    $msg = t('area_added');
                }
            }
        } elseif ($action === 'delete_area') {
            $areaId = (int)($_POST['area_id'] ?? 0);
            $cnt = $pdo->prepare("SELECT COUNT(*) FROM incidents WHERE area_id = ?");
            $cnt->execute([$areaId]);
            if ((int)$cnt->fetchColumn() > 0) {
                $error = t('area_in_use');
            } else {
                $pdo->prepare("DELETE FROM areas WHERE id = ?")->execute([$areaId]);
                $msg = t('area_deleted');
            }
        }
    }
}

$areasList = $pdo->query(
    "SELECT a.*, (SELECT COUNT(*) FROM incidents i WHERE i.area_id = a.id) AS incident_count
     FROM areas a
     ORDER BY a.name"
)->fetchAll();

$items = $pdo->query(
    "SELECT i.*, a.name area_name,
        GREATEST((SELECT COUNT(*) FROM reports r WHERE r.incident_id = i.id), 1) AS report_count,
        (SELECT COUNT(*) FROM incident_votes v WHERE v.incident_id = i.id AND v.vote = 'outage') AS outage_votes,
        (SELECT COUNT(*) FROM incident_votes v WHERE v.incident_id = i.id AND v.vote = 'restored') AS restored_votes
     FROM incidents i
     JOIN areas a ON a.id = i.area_id
     ORDER BY i.updated_at DESC"
)->fetchAll();

$totalActive = 0;
foreach ($items as $it) {
    if (!in_array($it['status'], ['community_restored', 'resolved'], true)) {
        $totalActive++;
    }
}

$pageTitle = t('admin');
include '../includes/header.php';
?>
<h1><?= e(t('admin_dashboard')) ?></h1>
<p class="muted"><?= e(t('admin_disclaimer')) ?></p>
<div class="actions">
    <a class="btn btn-outline" href="../user/change_password.php"><?= e(t('change_password')) ?></a>
</div>

<section class="stats-section analytics-stats">
    <div class="stat-card">
        <span class="stat-icon">📍</span>
        <div>
            <h2><?= count($areasList) ?></h2>
            <p><?= e(t('admin_summary_areas')) ?></p>
        </div>
    </div>
    <div class="stat-card">
        <span class="stat-icon">📊</span>
        <div>
            <h2><?= count($items) ?></h2>
            <p><?= e(t('admin_summary_incidents')) ?></p>
        </div>
    </div>
    <div class="stat-card">
        <span class="stat-icon">⚡</span>
        <div>
            <h2><?= $totalActive ?></h2>
            <p><?= e(t('admin_summary_active')) ?></p>
        </div>
    </div>
</section>

<?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
<?php if ($msg): ?><p class="success"><?= e($msg) ?></p><?php endif; ?>

<section class="card">
    <h2><?= e(t('manage_areas')) ?></h2>
    <form method="post" class="area-add-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_area">
        <input type="text" name="area_name" required placeholder="<?= e(t('area_name')) ?>">
        <input type="number" name="latitude" step="any" min="-90" max="90" required placeholder="<?= e(t('latitude')) ?>">
        <input type="number" name="longitude" step="any" min="-180" max="180" required placeholder="<?= e(t('longitude')) ?>">
        <button class="btn"><?= e(t('add_area')) ?></button>
    </form>
    <div class="area-chip-list">
        <?php foreach ($areasList as $ar): ?>
            <div class="area-chip">
                <span>
                    <strong><?= e(t_area($ar['name'])) ?></strong>
                    <small class="chip-coords"><?= e($ar['latitude']) ?>, <?= e($ar['longitude']) ?> (<?= (int)$ar['incident_count'] ?>)</small>
                </span>
                <form method="post" class="inline-form" data-confirm="<?= e(t('delete_area_confirm')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_area">
                    <input type="hidden" name="area_id" value="<?= (int)$ar['id'] ?>">
                    <button type="submit" class="btn-danger-sm"><?= e(t('delete_btn')) ?></button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<h2><?= e(t('admin_summary_incidents')) ?></h2>
<?php if (!$items): ?><p><?= e(t('no_incidents')) ?></p><?php endif; ?>
<?php foreach ($items as $i): ?>
    <?php
    $confLevel = confirmation_level($i['report_count']);
    $tagLabel = t_issue_tag($i['issue_tag'] ?? '');
    $isDangerTag = in_array($i['issue_tag'] ?? '', ['fallen_wire', 'transformer_issue'], true);
    $isStale = is_stale_incident($i);
    $smartHint = restoration_hint($i['status'], $i['outage_votes'], $i['restored_votes']);
    $createdTs = (int)(strtotime((string)$i['created_at']) ?: time());
    $updatedTs = (int)(strtotime((string)$i['updated_at']) ?: $createdTs);
    ?>
    <article class="card <?= (int)$i['id'] === $updatedIncidentId ? 'card-updated' : '' ?>">
        <b><?= e(t_area($i['area_name'])) ?></b>
        <span class="status status-<?= e($i['status']) ?>"><?= e(t_status($i['status'])) ?></span>
        <div class="confidence-row">
            <span class="confirm-pill"><?= e(confirmation_text($i['report_count'])) ?></span>
            <span class="confidence-badge confidence-<?= e($confLevel) ?>"><?= e(confidence_label($i['report_count'])) ?></span>
            <span class="confirm-pill">⚡ <?= (int)$i['outage_votes'] ?> · ✅ <?= (int)$i['restored_votes'] ?></span>
            <?php if ($tagLabel !== ''): ?>
                <span class="issue-pill <?= $isDangerTag ? 'issue-danger' : '' ?>"><?= e($tagLabel) ?></span>
            <?php endif; ?>
            <?php if ($isStale): ?>
                <span class="stale-pill">⚠️ <?= e(t('stale_update_note')) ?></span>
            <?php endif; ?>
        </div>
        <p><?= e($i['description']) ?></p>
        <?php if ($smartHint !== ''): ?>
            <p class="smart-hint">ℹ️ <?= e($smartHint) ?></p>
        <?php endif; ?>
        <div class="time-meta" title="<?= e($i['updated_at']) ?>">
            <span class="live-duration" data-created-ts="<?= $createdTs ?>" data-updated-ts="<?= $updatedTs ?>" data-status="<?= e($i['status']) ?>">🕒 <?= e(incident_time_label($i)) ?></span>
            <span class="time-sep">·</span>
            <span class="live-updated" data-updated-ts="<?= $updatedTs ?>"><?= e(last_updated_label($i['updated_at'])) ?></span>
        </div>
        <div class="admin-card-actions">
            <form method="post" class="admin-status-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="incident_id" value="<?= (int)$i['id'] ?>">
                <select name="status">
                    <?php foreach ($allowed as $st): ?>
                        <option value="<?= e($st) ?>" <?= $i['status'] === $st ? 'selected' : '' ?>><?= e(t_status($st)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn"><?= e(t('update_status')) ?></button>
            </form>
            <form method="post" class="inline-form" data-confirm="<?= e(t('delete_incident_confirm')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_incident">
                <input type="hidden" name="incident_id" value="<?= (int)$i['id'] ?>">
                <button type="submit" class="btn-danger"><?= e(t('delete_btn')) ?></button>
            </form>
        </div>
    </article>
<?php endforeach; ?>
<?php include '../includes/footer.php'; ?>