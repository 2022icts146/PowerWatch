<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$sql = "SELECT
            areas.name,
            COUNT(incidents.id) AS total,
            SUM(CASE WHEN incidents.id IS NOT NULL AND incidents.status NOT IN ('community_restored', 'resolved') THEN 1 ELSE 0 END) AS active_count,
            SUM(CASE WHEN incidents.status IN ('community_restored', 'resolved') THEN 1 ELSE 0 END) AS restored_count
        FROM areas
        LEFT JOIN incidents ON incidents.area_id = areas.id
        GROUP BY areas.id, areas.name
        ORDER BY total DESC, areas.name ASC";

$rows = $pdo->query($sql)->fetchAll();

$totalReports = 0;
$totalActive = 0;
$totalRestored = 0;
$mostAffected = t('analytics_none');
foreach ($rows as $row) {
    $totalReports += (int)$row['total'];
    $totalActive += (int)$row['active_count'];
    $totalRestored += (int)$row['restored_count'];
}
if (!empty($rows) && (int)$rows[0]['total'] > 0) {
    $mostAffected = t_area($rows[0]['name']) . ' (' . (int)$rows[0]['total'] . ')';
}

$chartLabels = array_map('t_area', array_column($rows, 'name'));
$chartActive = array_map('intval', array_column($rows, 'active_count'));
$chartRestored = array_map('intval', array_column($rows, 'restored_count'));

$pageTitle = t('analytics');
include 'includes/header.php';
?>

<h1><?= e(t('community_report_analytics')) ?></h1>
<p class="muted"><?= e(t('analytics_subtitle')) ?></p>

<section class="stats-section analytics-stats">
    <div class="stat-card">
        <span class="stat-icon">📊</span>
        <div>
            <h2><?= number_format($totalReports) ?></h2>
            <p><?= e(t('total_reports')) ?></p>
        </div>
    </div>
    <div class="stat-card">
        <span class="stat-icon">⚡</span>
        <div>
            <h2><?= number_format($totalActive) ?></h2>
            <p><?= e(t('analytics_active_now')) ?></p>
        </div>
    </div>
    <div class="stat-card">
        <span class="stat-icon">✅</span>
        <div>
            <h2><?= number_format($totalRestored) ?></h2>
            <p><?= e(t('analytics_restored_resolved')) ?></p>
        </div>
    </div>
    <div class="stat-card">
        <span class="stat-icon">📍</span>
        <div>
            <h2 class="stat-area-text"><?= e($mostAffected) ?></h2>
            <p><?= e(t('analytics_most_affected')) ?></p>
        </div>
    </div>
</section>

<div class="card chart-card">
    <h2><?= e(t('analytics_chart_title')) ?></h2>
    <div class="chart-wrap">
        <canvas id="analyticsChart"></canvas>
    </div>
</div>

<div class="card">
    <table>
        <tr>
            <th><?= e(t('area')) ?></th>
            <th><?= e(t('active_col')) ?></th>
            <th><?= e(t('resolved_col')) ?></th>
            <th><?= e(t('total_reports')) ?></th>
        </tr>
        <?php foreach ($rows as $row): ?>
        <tr>
            <td><?= e(t_area($row['name'])) ?></td>
            <td><?= (int)$row['active_count'] ?></td>
            <td><?= (int)$row['restored_count'] ?></td>
            <td><strong><?= (int)$row['total'] ?></strong></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
window.analyticsChartData = {
    labels: <?= json_encode($chartLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>,
    active: <?= json_encode($chartActive) ?>,
    restored: <?= json_encode($chartRestored) ?>,
    activeLabel: <?= json_encode(t('active_col'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>,
    restoredLabel: <?= json_encode(t('resolved_col'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>
};
</script>
<?php include 'includes/footer.php'; ?>
