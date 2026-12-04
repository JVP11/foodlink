<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('provider');
$uid = (int) $user['id'];
$from = str_clean($_GET['from'] ?? date('Y-m-01'), 20);
$to = str_clean($_GET['to'] ?? date('Y-m-d'), 20);

$stmt = db()->prepare(
    "SELECT COUNT(*) AS listings,
            COALESCE(SUM(available_portions + reserved_portions),0) AS offered
     FROM food_listings WHERE provider_user_id = ? AND created_at BETWEEN ? AND ?"
);
$stmt->execute([$uid, $from, $to . ' 23:59:59']);
$listingStats = $stmt->fetch() ?: ['listings' => 0, 'offered' => 0];

$stmt = db()->prepare(
    "SELECT COUNT(*) AS collections, COALESCE(SUM(portions),0) AS portions
     FROM collection_records WHERE provider_user_id = ? AND status = 'confirmed' AND confirmed_at BETWEEN ? AND ?"
);
$stmt->execute([$uid, $from, $to . ' 23:59:59']);
$colStats = $stmt->fetch() ?: ['collections' => 0, 'portions' => 0];

$history = db()->prepare(
    "SELECT cr.*, fl.title FROM collection_records cr
     JOIN food_listings fl ON fl.id = cr.listing_id
     WHERE cr.provider_user_id = ? ORDER BY cr.confirmed_at DESC LIMIT 50"
);
$history->execute([$uid]);
$rows = $history->fetchAll();

$org = user_organization($uid);
$plan = db()->query("SELECT * FROM subscription_plans WHERE code = 'starter' LIMIT 1")->fetch();

$pageTitle = 'Provider Reports — FoodLink';
$navItems = [
    'dashboard' => ['provider/dashboard.php', 'Overview'],
    'create' => ['provider/create-listing.php', 'Create listing'],
    'listings' => ['provider/listings.php', 'Manage listings'],
    'requests' => ['provider/requests.php', 'Requests'],
    'reports' => ['provider/reports.php', 'Reports'],
    'profile' => ['provider/profile.php', 'Business profile'],
];
$activeNav = 'reports';
$dashTitle = 'Donation history & reports';
$dashSubtitle = 'Date range: ' . $from . ' to ' . $to;
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>
<form class="filters" method="get">
  <div class="form-group" style="margin:0;"><label class="form-label" for="from">From</label><input class="form-control" type="date" id="from" name="from" value="<?= e($from) ?>"></div>
  <div class="form-group" style="margin:0;"><label class="form-label" for="to">To</label><input class="form-control" type="date" id="to" name="to" value="<?= e($to) ?>"></div>
  <button class="btn btn-dark" type="submit">Apply</button>
</form>
<div class="metric-grid">
  <div class="metric"><div class="metric-value"><?= (int) $listingStats['listings'] ?></div><div class="metric-label">Listings in range</div></div>
  <div class="metric"><div class="metric-value"><?= (int) $listingStats['offered'] ?></div><div class="metric-label">Portions offered</div></div>
  <div class="metric"><div class="metric-value"><?= (int) $colStats['portions'] ?></div><div class="metric-label">Portions collected</div></div>
  <div class="metric"><div class="metric-value"><?= (int) $colStats['collections'] ?></div><div class="metric-label">Completed collections</div></div>
</div>
<div class="dash-card" style="margin-top:1.25rem;">
  <h2>Plan</h2>
  <p>Current plan information: <strong><?= e($plan['name'] ?? 'Starter') ?></strong> (<?= format_money($plan['price_monthly'] ?? 0) ?> / month). Paid upgrades are request-based until a payment gateway is configured.</p>
</div>
<div class="dash-card">
  <h2>Collection history</h2>
  <?php if (!$rows): ?>
    <div class="empty-state"><h3>No completed collections</h3><p>Confirmed collections will appear in this history.</p></div>
  <?php else: ?>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Listing</th><th>Portions</th><th>Method</th><th>Confirmed</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= e($row['title']) ?></td>
          <td><?= (int) $row['portions'] ?></td>
          <td><?= e(status_label($row['method'])) ?></td>
          <td><?= e(format_datetime($row['confirmed_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
