<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'User management — FoodLink Admin';
$navItems = admin_nav_items();
$activeNav = 'users';
$dashTitle = 'User management';
$dashSubtitle = 'Admin can activate, suspend, or delete accounts';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';

$rows = db()->query('SELECT u.*, o.name AS org_name, o.verification_status FROM users u LEFT JOIN organizations o ON o.user_id = u.id ORDER BY u.created_at DESC LIMIT 200')->fetchAll();
?>
<div class="dash-card"><div class="table-wrap"><table class="data-table">
<thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Org</th><th>Status</th><th>Verification</th><th>Admin actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><?= e($r['full_name']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['role']) ?></td>
  <td><?= e($r['org_name'] ?? '—') ?></td>
  <td><span class="status-pill <?= e(status_class($r['status'])) ?>"><?= e(status_label($r['status'])) ?></span></td>
  <td><?= e(status_label($r['verification_status'] ?? 'n/a')) ?></td>
  <td>
    <?php if ((int)$r['id'] !== (int)$user['id']): ?>
    <form method="post" action="<?= e(url('actions/admin-user-status.php')) ?>" style="display:inline-flex;gap:.35rem;flex-wrap:wrap;">
      <?= csrf_field() ?>
      <input type="hidden" name="user_id" value="<?= (int)$r['id'] ?>">
      <select class="form-select" name="status" style="width:auto;">
        <option value="active" <?= $r['status']==='active'?'selected':'' ?>>Active</option>
        <option value="suspended" <?= $r['status']==='suspended'?'selected':'' ?>>Suspended</option>
        <option value="deleted" <?= $r['status']==='deleted'?'selected':'' ?>>Deleted</option>
      </select>
      <button class="btn btn-sm btn-dark" type="submit">Update</button>
    </form>
    <?php else: ?>
      <em>You</em>
    <?php endif; ?>
  </td>
</tr><?php endforeach; ?>
</tbody></table></div></div>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
