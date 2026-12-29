<?php

require_once 'config/database.php';
require_once 'includes/functions.php';

/* First visit: open language selection */
if (!isset($_SESSION['language'])) {
    header('Location: language.php');
    exit;
}

$pageTitle = t('site_title');

$totalReports = $pdo->query(
    "SELECT COUNT(*) FROM incidents"
)->fetchColumn();

$activeIncidents = $pdo->query(
    "SELECT COUNT(*) FROM incidents
     WHERE status NOT IN ('community_restored', 'resolved')"
)->fetchColumn();

$totalAreas = $pdo->query(
    "SELECT COUNT(*) FROM areas"
)->fetchColumn();

include 'includes/header.php';
?>

<section class="modern-hero">

<div class="hero-content">

<span class="hero-tag">⚡ <?= t('community') ?></span>

<h1>
<?= t('stay_informed') ?><br>
<?= t('stay_connected') ?>
</h1>

<p><?= t('hero_description') ?></p>

<div class="hero-buttons">

<a href="<?= logged_in() ? 'user/dashboard.php' : 'register.php' ?>" class="modern-btn">
<?= t('get_started') ?> →
</a>

<a href="map.php" class="outline-btn">
<?= t('explore_map') ?>
</a>

</div>

<div class="hero-note">
<span class="online-dot"></span>
<?= t('community_platform') ?>
</div>

</div>

<div class="hero-visual">

<div class="visual-card">

<div class="visual-top">
<span>⚡ PowerWatch</span>
<span class="live-label"><?= t('community_data') ?></span>
</div>

<div class="visual-icon">⚡</div>

<h2><?= t('electricity_updates') ?></h2>

<p><?= t('area_updates') ?></p>

<div class="visual-bottom">
<span><?= t('area_monitoring') ?></span>
<span>● <?= t('available') ?></span>
</div>

</div>

<div class="floating-card">
<span class="floating-icon">📍</span>
<div>
<strong><?= t('area_tracking') ?></strong>
<small><?= t('community_map') ?></small>
</div>
</div>

</div>

</section>


<section class="stats-section">

<div class="stat-card">
<span class="stat-icon">📊</span>
<div>
<h2><?= number_format((int)$totalReports) ?></h2>
<p><?= t('total_reports') ?></p>
</div>
</div>

<div class="stat-card">
<span class="stat-icon">⚡</span>
<div>
<h2><?= number_format((int)$activeIncidents) ?></h2>
<p><?= t('active_reports') ?></p>
</div>
</div>

<div class="stat-card">
<span class="stat-icon">📍</span>
<div>
<h2><?= number_format((int)$totalAreas) ?></h2>
<p><?= t('monitored_areas') ?></p>
</div>
</div>

</section>


<section class="features-section">

<div class="section-heading">

<span class="section-tag"><?= t('our_features') ?></span>

<h2>
<?= t('everything') ?><br>
<span><?= t('one_platform') ?></span>
</h2>

<p><?= t('feature_description') ?></p>

</div>

<div class="feature-grid">

<div class="feature-card">
<div class="feature-icon blue">📍</div>
<h3><?= t('area_monitoring_title') ?></h3>
<p><?= t('area_monitoring_desc') ?></p>
<a href="<?= logged_in() ? 'user/preferences.php' : 'register.php' ?>"><?= t('explore') ?> →</a>
</div>

<div class="feature-card">
<div class="feature-icon orange">📝</div>
<h3><?= t('report_title') ?></h3>
<p><?= t('report_desc') ?></p>
<a href="user/report.php"><?= t('report_now') ?> →</a>
</div>

<div class="feature-card">
<div class="feature-icon green">🗺️</div>
<h3><?= t('map_title') ?></h3>
<p><?= t('map_desc') ?></p>
<a href="map.php"><?= t('view_map') ?> →</a>
</div>

<div class="feature-card">
<div class="feature-icon purple">🔔</div>
<h3><?= t('notifications_title') ?></h3>
<p><?= t('notifications_desc') ?></p>
<a href="user/notifications.php"><?= t('view_updates') ?> →</a>
</div>

<div class="feature-card">
<div class="feature-icon yellow">📈</div>
<h3><?= t('analytics_title') ?></h3>
<p><?= t('analytics_desc') ?></p>
<a href="analytics.php"><?= t('view_analytics') ?> →</a>
</div>

<div class="feature-card">
<div class="feature-icon pink">👥</div>
<h3><?= t('community_updates') ?></h3>
<p><?= t('community_desc') ?></p>
<a href="map.php"><?= t('learn_more') ?> →</a>
</div>

</div>

</section>


<section class="how-section">

<div class="section-heading">
<span class="section-tag"><?= t('simple_process') ?></span>
<h2><?= t('how_it_works') ?></h2>
<p><?= t('three_steps') ?></p>
</div>

<div class="steps-grid">

<div class="step-card">
<span class="step-number">01</span>
<h3><?= t('create_account') ?></h3>
<p><?= t('create_desc') ?></p>
</div>

<div class="step-card">
<span class="step-number">02</span>
<h3><?= t('follow_updates') ?></h3>
<p><?= t('follow_desc') ?></p>
</div>

<div class="step-card">
<span class="step-number">03</span>
<h3><?= t('stay_updated') ?></h3>
<p><?= t('updated_desc') ?></p>
</div>

</div>

</section>


<section class="cta-section">

<div>
<span class="section-tag"><?= t('join_community') ?></span>

<h2>
<?= t('stay_informed') ?><br>
<?= t('your_area') ?>
</h2>

<p><?= t('join_desc') ?></p>
</div>

<a href="<?= logged_in() ? 'user/dashboard.php' : 'register.php' ?>" class="cta-btn">
<?= t('join_powerwatch') ?> →
</a>

</section>


<div class="disclaimer">

<strong><?= t('important') ?></strong>

<p><?= t('disclaimer') ?></p>

</div>
<?php include 'includes/footer.php'; ?>
