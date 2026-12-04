<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Impact reports' . ' — FoodLink Admin';

$navItems = admin_nav_items();

$activeNav = 'impact';
$dashTitle = 'Impact reports';
$dashSubtitle = 'Measured redistribution outcomes';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>

<?php
$from = str_clean($_GET['from'] ?? date('Y-m-01'), 20);
$to = str_clean($_GET['to'] ?? date('Y-m-d'), 20);
$stats = impact_stats($from, $to);
?>
<form class="filters" method="get"><div class="form-group" style="margin:0;"><label class="form-label">From</label><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div><div class="form-group" style="margin:0;"><label class="form-label">To</label><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div><button class="btn btn-dark" type="submit">Apply</button></form>
<p>Date range: <?= e($from) ?> to <?= e($to) ?>. Values are from completed database records only.</p>
<div class="metric-grid">
<?php foreach ([
  'listings'=>'Listings','portions_offered'=>'Portions offered','portions_requested'=>'Portions requested','portions_collected'=>'Portions collected','completed_collections'=>'Completed collections','providers'=>'Active providers','verified_receivers'=>'Verified receivers','cancellation_rate'=>'Cancellation rate %','success_rate'=>'Successful collection rate %'
] as $k=>$label): ?>
  <div class="metric"><div class="metric-value"><?= e((string)$stats[$k]) ?></div><div class="metric-label"><?= e($label) ?></div></div>
<?php endforeach; ?>
</div>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
