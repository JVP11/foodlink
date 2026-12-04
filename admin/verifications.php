<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Organization verification' . ' — FoodLink Admin';

$navItems = admin_nav_items();

$activeNav = 'verifications';
$dashTitle = 'Organization verification';
$dashSubtitle = 'Administrator review required';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>

<?php
$rows = db()->query('SELECT o.*, u.email FROM organizations o JOIN users u ON u.id = o.user_id ORDER BY FIELD(o.verification_status,"pending","verified","rejected","suspended"), o.created_at DESC')->fetchAll();
?>
<div class="dash-card"><?php if (!$rows): ?><div class="empty-state"><h3>No organizations</h3></div><?php else: ?>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Organization</th><th>Type</th><th>Email</th><th>Town</th><th>Status</th><th>Review</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><?= e($r['name']) ?><br><small><?= e($r['contact_person']) ?></small></td>
  <td><?= e($r['org_type']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['town']) ?></td>
  <td><span class="status-pill <?= e(status_class($r['verification_status'])) ?>"><?= e(status_label($r['verification_status'])) ?></span></td>
  <td>
    <form method="post" action="<?= e(url('actions/admin-verify.php')) ?>">
      <?= csrf_field() ?><input type="hidden" name="organization_id" value="<?= (int)$r['id'] ?>">
      <select class="form-select" name="status" style="margin-bottom:.4rem;">
        <option value="verified" <?= $r['verification_status']==='verified'?'selected':'' ?>>Verified (Approve)</option>
        <option value="rejected" <?= $r['verification_status']==='rejected'?'selected':'' ?>>Rejected</option>
        <option value="suspended" <?= $r['verification_status']==='suspended'?'selected':'' ?>>Suspended</option>
        <option value="pending" <?= $r['verification_status']==='pending'?'selected':'' ?>>Pending</option>
      </select>
      <input class="form-control" name="admin_notes" placeholder="Notes" style="margin-bottom:.4rem;" value="<?= e((string)$r['admin_notes']) ?>">
      <?php if ($r['verification_status'] === 'pending'): ?>
        <button class="btn btn-sm btn-primary" type="submit">Approve / Update</button>
      <?php else: ?>
        <button class="btn btn-sm btn-dark" type="submit">Update</button>
      <?php endif; ?>
    </form>
  </td>
</tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
