<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Admin overview — FoodLink Admin';
$navItems = admin_nav_items();
$activeNav = 'dashboard';
$dashTitle = 'Admin overview';
$dashSubtitle = 'System health and pending reviews';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';

$stats = impact_stats();
$users = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$pendingOrg = (int)db()->query("SELECT COUNT(*) FROM organizations WHERE verification_status='pending'")->fetchColumn();
$openSafety = (int)db()->query("SELECT COUNT(*) FROM safety_reports WHERE status IN ('open','under_review')")->fetchColumn();
$enquiries = (int)db()->query("SELECT COUNT(*) FROM business_enquiries WHERE status='new'")->fetchColumn();
$sponsors = (int)db()->query("SELECT COUNT(*) FROM sponsorship_enquiries WHERE status='enquiry'")->fetchColumn();
$pendingChanges = 0;
$pendingListings = 0;
try {
  $pendingChanges = (int)db()->query("SELECT COUNT(*) FROM data_change_requests WHERE status='pending'")->fetchColumn();
  $pendingListings = (int)db()->query("SELECT COUNT(*) FROM food_listings WHERE status='pending_review'")->fetchColumn();
} catch (Throwable $e) {}
?>
<div class="metric-grid">
  <div class="metric"><div class="metric-value"><?= $users ?></div><div class="metric-label">Users</div></div>
  <div class="metric"><div class="metric-value"><?= $pendingOrg ?></div><div class="metric-label">Pending verifications</div></div>
  <div class="metric"><div class="metric-value"><?= $pendingChanges ?></div><div class="metric-label">Change requests</div></div>
  <div class="metric"><div class="metric-value"><?= $pendingListings ?></div><div class="metric-label">Listings awaiting review</div></div>
  <div class="metric"><div class="metric-value"><?= (int)$stats['listings'] ?></div><div class="metric-label">Listings</div></div>
  <div class="metric"><div class="metric-value"><?= (int)$stats['portions_collected'] ?></div><div class="metric-label">Portions collected</div></div>
  <div class="metric"><div class="metric-value"><?= $openSafety ?></div><div class="metric-label">Open safety reports</div></div>
  <div class="metric"><div class="metric-value"><?= $enquiries + $sponsors ?></div><div class="metric-label">New enquiries</div></div>
</div>
<div class="dash-card" style="margin-top:1.25rem;">
  <h2>Admin control</h2>
  <p>Users can only submit data. Updates and deletes need your approval on
    <a href="<?= e(url('admin/change-requests.php')) ?>">Change requests</a>.
    All submissions appear in <a href="<?= e(url('admin/data-entries.php')) ?>">Data entries</a>.
  </p>
</div>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
