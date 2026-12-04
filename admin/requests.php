<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Reservation monitoring' . ' — FoodLink Admin';

$navItems = admin_nav_items();

$activeNav = 'requests';
$dashTitle = 'Reservation monitoring';
$dashSubtitle = 'Monitor and approve food reservations';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>

<?php
$rows = db()->query('SELECT fr.*, fl.title FROM food_requests fr JOIN food_listings fl ON fl.id = fr.listing_id ORDER BY FIELD(fr.status,"requested","accepted","collected","rejected","cancelled","expired"), fr.created_at DESC LIMIT 300')->fetchAll();
?>
<div class="alert alert-info" style="margin-bottom:1rem;">
  New reservations start as <strong>Requested</strong>. Admin can Approve (accept), Reject, Cancel, or mark Collected.
</div>
<div class="dash-card"><div class="table-wrap"><table class="data-table"><thead><tr><th>ID</th><th>Listing</th><th>Portions</th><th>Status</th><th>Updated</th><th>Approve / actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td>#<?= (int)$r['id'] ?></td>
  <td><?= e($r['title']) ?></td>
  <td><?= (int)$r['portions_requested'] ?></td>
  <td><span class="status-pill <?= e(status_class($r['status'])) ?>"><?= e(status_label($r['status'])) ?></span></td>
  <td><?= e(format_datetime($r['updated_at'])) ?></td>
  <td>
    <form method="post" action="<?= e(url('actions/update-request.php')) ?>" style="display:flex;gap:.35rem;flex-wrap:wrap;align-items:center;">
      <?= csrf_field() ?>
      <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
      <input type="hidden" name="redirect" value="admin/requests.php">
      <?php if ($r['status'] === 'requested'): ?>
        <button class="btn btn-sm btn-primary" type="submit" name="status" value="accepted">Approve</button>
        <button class="btn btn-sm" type="submit" name="status" value="rejected">Reject</button>
      <?php elseif ($r['status'] === 'accepted'): ?>
        <button class="btn btn-sm btn-primary" type="submit" name="status" value="collected">Collected</button>
        <button class="btn btn-sm" type="submit" name="status" value="cancelled">Cancel</button>
      <?php else: ?>
        <span class="form-hint">No further action</span>
      <?php endif; ?>
    </form>
  </td>
</tr><?php endforeach; ?></tbody></table></div></div>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
