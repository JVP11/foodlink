<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Audit logs' . ' — FoodLink Admin';

$navItems = admin_nav_items();

$activeNav = 'audit';
$dashTitle = 'Audit logs';
$dashSubtitle = 'Sensitive action history';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>

<?php
$rows = db()->query('SELECT a.*, u.email FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.created_at DESC LIMIT 300')->fetchAll();
?>
<div class="dash-card"><div class="table-wrap"><table class="data-table"><thead><tr><th>When</th><th>User</th><th>Action</th><th>Entity</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><?= e(format_datetime($r['created_at'])) ?></td><td><?= e($r['email'] ?? 'system') ?></td><td><?= e($r['action']) ?></td>
  <td><?= e(($r['entity_type'] ?? '') . ' #' . ($r['entity_id'] ?? '')) ?></td><td><?= e($r['ip_address'] ?? '') ?></td>
</tr><?php endforeach; ?></tbody></table></div></div>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
