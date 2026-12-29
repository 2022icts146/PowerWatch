<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_login();

$msg = '';
$error = '';
$updatedIncidentId = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vote_incident_id'])) {
    if (!verify_csrf()) {
        $error = t('invalid_request');
    } else {
        $incidentId = (int)($_POST['vote_incident_id'] ?? 0);
        $vote = $_POST['vote'] ?? '';
        if ($incidentId <= 0 || !in_array($vote, ['outage', 'restored'], true)) {
            $error = t('vote_invalid');
        } else {
            $chk = $pdo->prepare("SELECT id, status FROM incidents WHERE id = ?");
            $chk->execute([$incidentId]);
            $incRow = $chk->fetch();
            if (!$incRow) {
                $error = t('vote_invalid');
            } elseif ($incRow['status'] === 'resolved') {
                $error = t('vote_closed');
            } else {
                $pdo->prepare(
                    "INSERT INTO incident_votes(incident_id, user_id, vote) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE vote = VALUES(vote), updated_at = NOW()"
                )->execute([$incidentId, $_SESSION['user_id'], $vote]);
                recalculate_incident_status_from_votes($pdo, $incidentId);
                $updatedIncidentId = $incidentId;
                $msg = $vote === 'restored' ? t('vote_saved_restored') : t('vote_saved_outage');
            }
        }
    }
}

$q = $pdo->prepare("SELECT a.name FROM user_area_subscriptions s JOIN areas a ON a.id=s.area_id WHERE s.user_id=?");
$q->execute([$_SESSION['user_id']]);
$areas = $q->fetchAll();

$inc = $pdo->prepare(
    "SELECT i.*, a.name area_name,
        GREATEST((SELECT COUNT(*) FROM reports r WHERE r.incident_id = i.id), 1) AS report_count,
        (SELECT COUNT(*) FROM incident_votes v WHERE v.incident_id = i.id AND v.vote = 'outage') AS outage_votes,
        (SELECT COUNT(*) FROM incident_votes v WHERE v.incident_id = i.id AND v.vote = 'restored') AS restored_votes,
        (SELECT v2.vote FROM incident_votes v2 WHERE v2.incident_id = i.id AND v2.user_id = ?) AS user_vote
     FROM incidents i
     JOIN areas a ON a.id = i.area_id
     WHERE i.area_id IN (SELECT area_id FROM user_area_subscriptions WHERE user_id = ?)
     ORDER BY i.updated_at DESC
     LIMIT 15"
);
$inc->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$items = $inc->fetchAll();

$pageTitle = t('dashboard');
include '../includes/header.php';
?>
<h1><?= e(t('hello_user')) ?>, <?= e($_SESSION['user_name']) ?></h1>
<p><?= e(t('followed_areas')) ?>: <?= e(implode(', ', array_map('t_area', array_column($areas, 'name'))) ?: t('no_areas_selected')) ?></p>
<div class="actions">
    <a class="btn" href="report.php"><?= e(t('report_interruption')) ?></a>
    <a class="btn btn-outline" href="preferences.php"><?= e(t('edit_preferences')) ?></a>
    <a class="btn btn-outline" href="change_password.php"><?= e(t('change_password')) ?></a>
</div>
<?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
<?php if ($msg): ?><p class="success"><?= e($msg) ?></p><?php endif; ?>

<?php if (!$areas): ?>
    <div class="card empty-state">
        <p><?= e(t('empty_areas_hint')) ?></p>
        <a class="btn" href="preferences.php"><?= e(t('manage_areas_btn')) ?></a>
    </div>
<?php else: ?>
    <h2><?= e(t('latest_updates')) ?></h2>
    <?php if ($items): ?>
        <div class="filter-bar" data-filter-scope="dashboard">
            <button type="button" class="filter-btn active" data-filter="all"><?= e(t('filter_all')) ?></button>
            <button type="button" class="filter-btn" data-filter="active"><?= e(t('filter_active')) ?></button>
            <button type="button" class="filter-btn" data-filter="possible"><?= e(t('filter_possible')) ?></button>
            <button type="button" class="filter-btn" data-filter="restored"><?= e(t('filter_restored')) ?></button>
        </div>
    <?php endif; ?>
    <div id="dashboard-incidents">
        <?php foreach ($items as $i): ?>
            <?php
            $confLevel = confirmation_level($i['report_count']);
            $outageVotes = (int)$i['outage_votes'];
            $restoredVotes = (int)$i['restored_votes'];
            $userVote = $i['user_vote'] ?? '';
            $filterGroup = filter_group_for_status($i['status']);
            $tagLabel = t_issue_tag($i['issue_tag'] ?? '');
            $isDangerTag = in_array($i['issue_tag'] ?? '', ['fallen_wire', 'transformer_issue'], true);
            $isStale = is_stale_incident($i);
            $smartHint = restoration_hint($i['status'], $outageVotes, $restoredVotes);
            $createdTs = (int)(strtotime((string)$i['created_at']) ?: time());
            $updatedTs = (int)(strtotime((string)$i['updated_at']) ?: $createdTs);
            $shareText = build_share_text($i);
            $waUrl = 'https://wa.me/?text=' . rawurlencode($shareText);
            ?>
            <article class="card incident-card <?= (int)$i['id'] === $updatedIncidentId ? 'card-updated' : '' ?>" data-group="<?= e($filterGroup) ?>">
                <b><?= e(t_area($i['area_name'])) ?></b>
                <span class="status status-<?= e($i['status']) ?>"><?= e(t_status($i['status'])) ?></span>
                <div class="confidence-row">
                    <span class="confirm-pill"><?= e(confirmation_text($i['report_count'])) ?></span>
                    <span class="confidence-badge confidence-<?= e($confLevel) ?>"><?= e(confidence_label($i['report_count'])) ?></span>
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
                <?php if ($i['status'] !== 'resolved'): ?>
                    <form method="post" class="vote-row">
                        <?= csrf_field() ?>
                        <input type="hidden" name="vote_incident_id" value="<?= (int)$i['id'] ?>">
                        <button type="submit" name="vote" value="outage" class="vote-btn vote-btn-outage <?= $userVote === 'outage' ? 'active' : '' ?>">
                            ⚡ <?= e(t('still_no_power')) ?> (<?= $outageVotes ?>)
                        </button>
                        <button type="submit" name="vote" value="restored" class="vote-btn vote-btn-restored <?= $userVote === 'restored' ? 'active' : '' ?>">
                            ✅ <?= e(t('power_is_back')) ?> (<?= $restoredVotes ?>)
                        </button>
                        <?php if ($userVote === 'outage' || $userVote === 'restored'): ?>
                            <span class="vote-current">
                                <?= e(t('your_vote')) ?>:
                                <?= e($userVote === 'restored' ? t('vote_restored_label') : t('vote_outage_label')) ?>
                            </span>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
                <div class="share-row">
                    <button type="button" class="share-btn copy-share-btn" data-share="<?= e($shareText) ?>" data-copied-label="<?= e(t('share_copied')) ?>">
                        📋 <?= e(t('share_copy')) ?>
                    </button>
                    <a class="share-btn share-wa" href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer">
                        💬 <?= e(t('share_whatsapp')) ?>
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <p id="dashboard-filter-empty" class="muted" hidden><?= e(t('no_matching_items')) ?></p>
    <?php if (!$items): ?><p><?= e(t('no_area_reports')) ?></p><?php endif; ?>
<?php endif; ?>

<div class="card color-legend">
    <strong><?= e(t('legend_title')) ?></strong>
    <div class="legend-grid">
        <span class="legend-item"><span class="legend-dot dot-red"></span><?= e(t('legend_map_red')) ?></span>
        <span class="legend-item"><span class="legend-dot dot-orange"></span><?= e(t('legend_map_orange')) ?></span>
        <span class="legend-item"><span class="legend-dot dot-green"></span><?= e(t('legend_map_green')) ?></span>
        <span class="legend-item"><span class="legend-dot dot-gray"></span><?= e(t('legend_conf_low')) ?></span>
        <span class="legend-item"><span class="legend-dot dot-orange-soft"></span><?= e(t('legend_conf_medium')) ?></span>
        <span class="legend-item"><span class="legend-dot dot-red-soft"></span><?= e(t('legend_conf_high')) ?></span>
    </div>
</div>
<?php include '../includes/footer.php'; ?>