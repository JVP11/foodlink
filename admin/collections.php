<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Collection monitoring' . ' — FoodLink Admin';

$navItems = admin_nav_items();

$activeNav = 'collections';
$dashTitle = 'Collection monitoring';
$dashSubtitle = 'Confirmed and disputed collections';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>

<?php
$rows = db()->query('SELECT cr.*, fl.title FROM collection_records cr JOIN food_listings fl ON fl.id = cr.listing_id ORDER BY cr.created_at DESC LIMIT 300')->fetchAll();
?>
<div class="dash-card"><?php if (!$rows): ?><div class="empty-state"><h3>No collections recorded</h3></div><?php else: ?>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Listing</th><th>Portions</th><th>Method</th><th>Status</th><th>Confirmed</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= (int)$r['portions'] ?></td><td><?= e(status_label($r['method'])) ?></td><td><?= e(status_label($r['status'])) ?></td><td><?= e(format_datetime($r['confirmed_at'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
