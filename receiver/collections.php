<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('receiver');
$stmt = db()->prepare('SELECT cr.*, fl.title FROM collection_records cr JOIN food_listings fl ON fl.id = cr.listing_id WHERE cr.receiver_user_id = ? ORDER BY cr.confirmed_at DESC');
$stmt->execute([(int)$user['id']]);
$items = $stmt->fetchAll();
$pageTitle = 'Collections — FoodLink';

$navItems = [
    'dashboard' => ['receiver/dashboard.php', 'Overview'],
    'browse' => ['receiver/browse-food.php', 'Browse meals'],
    'requests' => ['receiver/my-requests.php', 'My requests'],
    'collections' => ['receiver/collections.php', 'Collections'],
    'profile' => ['receiver/profile.php', 'Organization profile'],
];

$activeNav = 'collections';
$dashTitle = 'Collection history';
$dashSubtitle = 'Confirmed collections only.';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>
<div class="dash-card"><?php if (!$items): ?><div class="empty-state"><h3>No collections yet</h3></div><?php else: ?>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Listing</th><th>Portions</th><th>Method</th><th>Confirmed</th></tr></thead><tbody>
<?php foreach ($items as $row): ?><tr><td><?= e($row['title']) ?></td><td><?= (int)$row['portions'] ?></td><td><?= e(status_label($row['method'])) ?></td><td><?= e(format_datetime($row['confirmed_at'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>
<div class="dash-card"><h2>Report a safety concern</h2>
<form method="post" action="<?= e(url('actions/safety-report.php')) ?>">
  <?= csrf_field() ?><input type="hidden" name="redirect" value="receiver/collections.php">
  <div class="form-group"><label class="form-label" for="listing_id">Listing ID (optional)</label><input class="form-control" id="listing_id" name="listing_id"></div>
  <div class="form-group"><label class="form-label" for="report_type">Type</label><input class="form-control" id="report_type" name="report_type" value="handling_concern"></div>
  <div class="form-group"><label class="form-label" for="description">Description</label><textarea class="form-textarea" id="description" name="description" required></textarea></div>
  <button class="btn btn-danger" type="submit">Submit report</button>
</form></div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
