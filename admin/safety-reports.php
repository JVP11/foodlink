<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Safety reports' . ' — FoodLink Admin';

$navItems = admin_nav_items();

$activeNav = 'safety';
$dashTitle = 'Safety reports';
$dashSubtitle = 'Review and resolve incidents';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>

<?php
$rows = db()->query('SELECT sr.*, u.full_name FROM safety_reports sr JOIN users u ON u.id = sr.reported_by ORDER BY sr.created_at DESC')->fetchAll();
?>
<div class="dash-card"><?php if (!$rows): ?><div class="empty-state"><h3>No safety reports</h3></div><?php else: ?>
<?php foreach ($rows as $r): ?>
<div class="panel" style="margin-bottom:1rem;">
  <h3>#<?= (int)$r['id'] ?> · <?= e($r['report_type']) ?> · <span class="status-pill <?= e(status_class($r['status'])) ?>"><?= e(status_label($r['status'])) ?></span></h3>
  <p>Reported by <?= e($r['full_name']) ?> on <?= e(format_datetime($r['created_at'])) ?></p>
  <p><?= nl2br(e($r['description'])) ?></p>
  <form method="post" action="<?= e(url('actions/admin-resolve-safety.php')) ?>">
    <?= csrf_field() ?><input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
    <div class="form-row form-row-2">
      <div class="form-group"><label class="form-label">Status</label><select class="form-select" name="status"><option value="under_review">Under review</option><option value="resolved">Resolved</option><option value="dismissed">Dismissed</option></select></div>
      <div class="form-group"><label class="form-label">Resolution notes</label><input class="form-control" name="resolution_notes" value="<?= e((string)$r['resolution_notes']) ?>"></div>
    </div>
    <button class="btn btn-sm btn-primary" type="submit">Approve / Resolve</button>
  </form>
</div>
<?php endforeach; ?><?php endif; ?></div>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
