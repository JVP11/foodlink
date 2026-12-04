<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Financial reports' . ' — FoodLink Admin';

$navItems = admin_nav_items();

$activeNav = 'financial';
$dashTitle = 'Financial reports';
$dashSubtitle = 'Actual vs hypothetical amounts';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>

<?php
$from = str_clean($_GET['from'] ?? date('Y-m-01'), 20);
$to = str_clean($_GET['to'] ?? date('Y-m-d'), 20);
$toEnd = $to . ' 23:59:59';
$st = db()->prepare("SELECT COALESCE(SUM(amount),0) FROM payment_records WHERE status='paid' AND ((paid_at BETWEEN ? AND ?) OR (paid_at IS NULL AND created_at BETWEEN ? AND ?))");
$st->execute([$from, $toEnd, $from, $toEnd]);
$actual = (float) $st->fetchColumn();
$st = db()->prepare("SELECT COALESCE(SUM(amount),0) FROM payment_records WHERE status='pending'");
$st->execute();
$receivables = (float) $st->fetchColumn();
$st = db()->query("SELECT COALESCE(SUM(amount),0) FROM sponsorship_records WHERE status IN ('approved','contracted') AND payment_status != 'paid'");
$approvedUnpaid = (float)$st->fetchColumn();
$pendingEnq = (int)db()->query("SELECT COUNT(*) FROM business_enquiries WHERE status='new'")->fetchColumn() + (int)db()->query("SELECT COUNT(*) FROM sponsorship_enquiries WHERE status='enquiry'")->fetchColumn();
$estExp = (float)db()->query("SELECT COALESCE(SUM(amount),0) FROM expense_records WHERE is_estimated=1")->fetchColumn();
$actExp = (float)db()->query("SELECT COALESCE(SUM(amount),0) FROM expense_records WHERE is_estimated=0")->fetchColumn();
$hasExpense = $actExp > 0;
$estProfit = $actual - $estExp;
$actProfit = $hasExpense ? ($actual - $actExp) : null;
?>
<form class="filters" method="get"><div class="form-group" style="margin:0;"><label class="form-label">From</label><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div><div class="form-group" style="margin:0;"><label class="form-label">To</label><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div><button class="btn btn-dark" type="submit">Apply range</button></form>
<p>Report date range: <strong><?= e($from) ?></strong> to <strong><?= e($to) ?></strong></p>
<div class="metric-grid">
  <div class="metric"><div class="metric-value"><?= e(format_money($actual)) ?></div><div class="metric-label">1. Actual collected revenue</div></div>
  <div class="metric"><div class="metric-value"><?= e(format_money($receivables)) ?></div><div class="metric-label">2. Outstanding receivables</div></div>
  <div class="metric"><div class="metric-value"><?= e(format_money($approvedUnpaid)) ?></div><div class="metric-label">3. Approved but unpaid sponsorships</div></div>
  <div class="metric"><div class="metric-value"><?= (int)$pendingEnq ?></div><div class="metric-label">4. Pending business enquiries</div></div>
  <div class="metric"><div class="metric-value"><?= e(format_money($estExp)) ?></div><div class="metric-label">5. Estimated operating expenses</div></div>
  <div class="metric"><div class="metric-value"><?= e(format_money($actExp)) ?></div><div class="metric-label">6. Actual recorded expenses</div></div>
  <div class="metric"><div class="metric-value"><?= e(format_money($estProfit)) ?></div><div class="metric-label">7. Estimated operating profit</div></div>
  <div class="metric"><div class="metric-value"><?= $actProfit === null ? 'N/A' : e(format_money($actProfit)) ?></div><div class="metric-label">8. Actual operating profit</div></div>
</div>
<div class="dash-card" style="margin-top:1.25rem;">
  <h2>Illustrative scenario (hypothetical)</h2>
  <p>20 Professional × ₹999 = ₹19,980 · 5 Enterprise × ₹2,999 = ₹14,995 · one hypothetical sponsorship ₹25,000 · 100 coordination × ₹100 = ₹10,000 · illustrative gross ₹69,975.</p>
  <p><strong>This is not a forecast and not actual revenue.</strong> Actual profit is shown only when expense records exist.</p>
</div>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
