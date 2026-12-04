<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Business enquiries' . ' — FoodLink Admin';

$navItems = admin_nav_items();

$activeNav = 'business';
$dashTitle = 'Business enquiries';
$dashSubtitle = 'Approve / close contact and pricing interest';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>

<?php
$rows = db()->query('SELECT * FROM business_enquiries ORDER BY FIELD(status,"new","in_progress","closed"), created_at DESC LIMIT 300')->fetchAll();
?>
<div class="alert alert-info" style="margin-bottom:1rem;">
  New enquiries start as <strong>New</strong>. Use Approve to mark in progress, or Close when done.
</div>
<div class="dash-card"><div class="table-wrap"><table class="data-table"><thead><tr><th>Type</th><th>Contact</th><th>Email</th><th>Message</th><th>Status</th><th>Date</th><th>Approve / actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><?= e($r['enquiry_type']) ?></td><td><?= e($r['contact_person']) ?><br><small><?= e($r['organization_name'] ?? '') ?></small></td>
  <td><?= e($r['email']) ?></td><td><?= e(mb_strimwidth($r['message'],0,120,'…')) ?></td>
  <td><span class="status-pill <?= e(status_class($r['status'])) ?>"><?= e(status_label($r['status'])) ?></span></td>
  <td><?= e(format_datetime($r['created_at'])) ?></td>
  <td>
    <form method="post" action="<?= e(url('actions/admin-business-enquiry.php')) ?>" style="display:grid;gap:.35rem;">
      <?= csrf_field() ?>
      <input type="hidden" name="enquiry_id" value="<?= (int)$r['id'] ?>">
      <?php if ($r['status'] !== 'closed'): ?>
        <button class="btn btn-sm btn-primary" type="submit" name="status" value="in_progress">Approve (in progress)</button>
        <button class="btn btn-sm btn-dark" type="submit" name="status" value="closed">Close</button>
      <?php else: ?>
        <button class="btn btn-sm" type="submit" name="status" value="new">Reopen</button>
      <?php endif; ?>
    </form>
  </td>
</tr><?php endforeach; ?></tbody></table></div></div>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
