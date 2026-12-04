<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('provider');
$org = user_organization((int) $user['id']);

$stats = [
    'active' => 0, 'portions' => 0, 'pending' => 0, 'accepted' => 0, 'completed' => 0,
];
$activity = [];
if ($org) {
    $uid = (int) $user['id'];
    $stats['active'] = (int) db()->query("SELECT COUNT(*) FROM food_listings WHERE provider_user_id = $uid AND status IN ('available','fully_reserved')")->fetchColumn();
    $stats['portions'] = (int) db()->query("SELECT COALESCE(SUM(available_portions),0) FROM food_listings WHERE provider_user_id = $uid AND status = 'available'")->fetchColumn();
    $stats['pending'] = (int) db()->query("SELECT COUNT(*) FROM food_requests fr JOIN food_listings fl ON fl.id = fr.listing_id WHERE fl.provider_user_id = $uid AND fr.status = 'requested'")->fetchColumn();
    $stats['accepted'] = (int) db()->query("SELECT COUNT(*) FROM food_requests fr JOIN food_listings fl ON fl.id = fr.listing_id WHERE fl.provider_user_id = $uid AND fr.status = 'accepted'")->fetchColumn();
    $stats['completed'] = (int) db()->query("SELECT COUNT(*) FROM collection_records WHERE provider_user_id = $uid AND status = 'confirmed'")->fetchColumn();
    $activity = db()->query("SELECT fr.id, fr.status, fr.portions_requested, fr.updated_at, fl.title FROM food_requests fr JOIN food_listings fl ON fl.id = fr.listing_id WHERE fl.provider_user_id = $uid ORDER BY fr.updated_at DESC LIMIT 8")->fetchAll();
}

$pageTitle = 'Provider Dashboard — FoodLink';
$navItems = [
    'dashboard' => ['provider/dashboard.php', 'Overview'],
    'create' => ['provider/create-listing.php', 'Create listing'],
    'listings' => ['provider/listings.php', 'Manage listings'],
    'requests' => ['provider/requests.php', 'Requests'],
    'reports' => ['provider/reports.php', 'Reports'],
    'profile' => ['provider/profile.php', 'Business profile'],
];
$activeNav = 'dashboard';
$dashTitle = 'Provider overview';
$dashSubtitle = $org ? ($org['name'] . ' · Verification: ' . status_label($org['verification_status'])) : 'Complete your organization profile.';
$dashActions = '<a class="btn btn-primary" href="' . e(url('provider/create-listing.php')) . '">Create listing</a>';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>
<div class="metric-grid">
  <div class="metric"><div class="metric-value"><?= (int) $stats['active'] ?></div><div class="metric-label">Active listings</div></div>
  <div class="metric"><div class="metric-value"><?= (int) $stats['portions'] ?></div><div class="metric-label">Available portions</div></div>
  <div class="metric"><div class="metric-value"><?= (int) $stats['pending'] ?></div><div class="metric-label">Pending requests</div></div>
  <div class="metric"><div class="metric-value"><?= (int) $stats['accepted'] ?></div><div class="metric-label">Accepted requests</div></div>
  <div class="metric"><div class="metric-value"><?= (int) $stats['completed'] ?></div><div class="metric-label">Completed collections</div></div>
</div>

<div class="dash-card" style="margin-top:1.5rem;">
  <h2>Recent activity</h2>
  <?php if (!$activity): ?>
    <div class="empty-state"><h3>No requests yet</h3><p>When receivers request your meals, they will appear here.</p></div>
  <?php else: ?>
    <ul class="activity-list">
      <?php foreach ($activity as $row): ?>
        <li>
          <span><strong><?= e($row['title']) ?></strong> — <?= (int) $row['portions_requested'] ?> portions · <?= e(status_label($row['status'])) ?></span>
          <time><?= e(format_datetime($row['updated_at'])) ?></time>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
