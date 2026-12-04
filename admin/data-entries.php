<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Data entries — FoodLink Admin';
$navItems = admin_nav_items();
$activeNav = 'data_entries';
$dashTitle = 'Data entries';
$dashSubtitle = 'Full log of submissions, change requests, and admin actions';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';

$rows = db()->query(
    'SELECT de.*, u.full_name, u.email
     FROM data_entries de
     LEFT JOIN users u ON u.id = de.user_id
     ORDER BY de.created_at DESC, de.id DESC
     LIMIT 300'
)->fetchAll();
?>

<div class="alert alert-info" style="margin-bottom:1rem;">
  Every user submission and admin decision is recorded here so you can see who entered what and when.
</div>

<div class="dash-card"><div class="table-wrap"><table class="data-table">
<thead>
  <tr>
    <th>When</th>
    <th>Type</th>
    <th>Summary</th>
    <th>Who</th>
    <th>Entity</th>
    <th>Request</th>
  </tr>
</thead>
<tbody>
<?php if (!$rows): ?>
  <tr><td colspan="6">No data entries yet. New submissions will appear here automatically.</td></tr>
<?php endif; ?>
<?php foreach ($rows as $r): ?>
  <tr>
    <td><?= e(format_datetime($r['created_at'])) ?></td>
    <td><?= e(status_label($r['entry_type'])) ?></td>
    <td><?= e($r['summary']) ?></td>
    <td><?= e($r['full_name'] ?? 'System') ?><?php if (!empty($r['email'])): ?><br><small><?= e($r['email']) ?></small><?php endif; ?></td>
    <td><?= e(($r['entity_type'] ?? '—') . ($r['entity_id'] ? ' #' . $r['entity_id'] : '')) ?></td>
    <td>
      <?php if ($r['change_request_id']): ?>
        <a href="<?= e(url('admin/change-requests.php?status=all')) ?>">#<?= (int)$r['change_request_id'] ?></a>
      <?php else: ?>—<?php endif; ?>
    </td>
  </tr>
<?php endforeach; ?>
</tbody></table></div></div>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
