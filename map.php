<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$areas = $pdo->query("SELECT id, name, latitude, longitude FROM areas ORDER BY name")->fetchAll();
$rows = $pdo->query(
    "SELECT i.id, i.description, i.issue_tag, i.status, i.created_at, i.updated_at, a.name area_name, a.latitude, a.longitude,
        GREATEST((SELECT COUNT(*) FROM reports r WHERE r.incident_id = i.id), 1) AS report_count,
        (SELECT COUNT(*) FROM incident_votes v WHERE v.incident_id = i.id AND v.vote = 'outage') AS outage_votes,
        (SELECT COUNT(*) FROM incident_votes v WHERE v.incident_id = i.id AND v.vote = 'restored') AS restored_votes
     FROM incidents i
     JOIN areas a ON a.id = i.area_id
     WHERE i.status NOT IN ('resolved')
     ORDER BY i.updated_at DESC"
)->fetchAll();

foreach ($rows as &$r) {
    $r['area_display'] = t_area($r['area_name']);
    $r['time_label'] = incident_time_label($r);
    $r['last_updated_label'] = last_updated_label($r['updated_at']);
    $r['is_stale'] = is_stale_incident($r);
    $r['filter_group'] = filter_group_for_status($r['status']);
}
unset($r);

$pageTitle = t('interruption_map');
include 'includes/header.php';
?>
<h1><?= e(t('community_interruption_map')) ?></h1>
<p class="muted"><?= e(t('map_disclaimer')) ?></p>

<div class="map-controls">
    <div class="filter-bar" data-filter-scope="map">
        <button type="button" class="filter-btn active" data-filter="all"><?= e(t('filter_all')) ?></button>
        <button type="button" class="filter-btn" data-filter="active"><?= e(t('filter_active')) ?></button>
        <button type="button" class="filter-btn" data-filter="possible"><?= e(t('filter_possible')) ?></button>
        <button type="button" class="filter-btn" data-filter="restored"><?= e(t('filter_restored')) ?></button>
    </div>
    <select id="map-area-zoom" class="map-area-select" aria-label="<?= e(t('zoom_to_area')) ?>">
        <option value=""><?= e(t('zoom_to_area')) ?></option>
        <?php foreach ($areas as $a): ?>
            <option value="<?= e($a['latitude']) ?>,<?= e($a['longitude']) ?>"><?= e(t_area($a['name'])) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<div id="map" class="map"></div>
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
<script>window.mapIncidents=<?= json_encode($rows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;window.mapStatusLabels=<?= json_encode(status_labels(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;window.mapPopupLabels=<?= json_encode(map_popup_labels(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;</script>
<?php include 'includes/footer.php'; ?>