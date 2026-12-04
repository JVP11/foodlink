<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Sponsorships — FoodLink Admin';
$navItems = admin_nav_items();
$activeNav = 'sponsorships';
$dashTitle = 'Sponsorships';
$dashSubtitle = 'Approve or reject partner sponsorship enquiries';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';

$enquiries = db()->query('SELECT * FROM sponsorship_enquiries ORDER BY created_at DESC')->fetchAll();
$records = db()->query('SELECT * FROM sponsorship_records ORDER BY created_at DESC')->fetchAll();
?>
<div class="alert alert-info" style="margin-bottom:1rem;">
  Approve sponsorships here. Enquiries are in <code>sponsorship_enquiries</code>.
  After Approve, a row is also created in <code>sponsorship_records</code> for payment tracking.
</div>

<div class="dash-card"><h2>Sponsorship enquiries (<?= count($enquiries) ?>)</h2>
<?php if (!$enquiries): ?>
  <div class="empty-state"><h3>No sponsorship enquiries yet</h3>
    <p>Submit one at <a href="<?= e(url('partners.php')) ?>">Partners page</a>.</p></div>
<?php else: ?>
<div class="table-wrap"><table class="data-table">
<thead><tr>
  <th>ID</th><th>Organization</th><th>Contact</th><th>Range</th><th>Message</th><th>Status</th><th>Approve / actions</th>
</tr></thead>
<tbody>
<?php foreach ($enquiries as $r): ?>
<tr>
  <td><?= (int)$r['id'] ?></td>
  <td><?= e($r['organization_name']) ?></td>
  <td><?= e($r['contact_person']) ?><br><small><?= e($r['business_email']) ?></small></td>
  <td><?= e($r['proposed_amount_range'] ?? '—') ?></td>
  <td><?= e(mb_strimwidth((string)$r['message'], 0, 70, '…')) ?></td>
  <td><span class="status-pill <?= e(status_class($r['status'])) ?>"><?= e(status_label($r['status'])) ?></span></td>
  <td style="min-width:260px;">
    <form method="post" action="<?= e(url('actions/admin-sponsorship.php')) ?>" style="display:grid;gap:.4rem;">
      <?= csrf_field() ?>
      <input type="hidden" name="enquiry_id" value="<?= (int)$r['id'] ?>">
      <input class="form-control" type="number" step="0.01" min="0" name="amount" placeholder="Amount ₹ (optional)">
      <input class="form-control" type="text" name="notes" placeholder="Admin note (optional)">
      <div style="display:flex;flex-wrap:wrap;gap:.35rem;">
        <button class="btn btn-sm btn-dark" type="submit" name="decision" value="under_review">Review</button>
        <button class="btn btn-sm btn-primary" type="submit" name="decision" value="approve">Approve</button>
        <button class="btn btn-sm" type="submit" name="decision" value="contract">Contract</button>
        <button class="btn btn-sm" type="submit" name="decision" value="reject">Reject</button>
      </div>
    </form>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</div>

<div class="dash-card" style="margin-top:1rem;"><h2>Sponsorship payment records (<?= count($records) ?>)</h2>
<?php if (!$records): ?>
  <div class="empty-state"><h3>No payment records yet</h3><p>Click <strong>Approve</strong> on an enquiry above to create one.</p></div>
<?php else: ?>
<div class="table-wrap"><table class="data-table">
<thead><tr><th>ID</th><th>Organization</th><th>Amount</th><th>Payment</th><th>Status</th><th>Notes</th></tr></thead>
<tbody>
<?php foreach ($records as $r): ?>
<tr>
  <td><?= (int)$r['id'] ?></td>
  <td><?= e($r['organization_name']) ?></td>
  <td><?= e(format_money($r['amount'])) ?></td>
  <td><?= e(status_label($r['payment_status'])) ?> (<?= e(format_money($r['paid_amount'])) ?>)</td>
  <td><span class="status-pill <?= e(status_class($r['status'])) ?>"><?= e(status_label($r['status'])) ?></span></td>
  <td><?= e(mb_strimwidth((string)($r['notes'] ?? ''), 0, 60, '…')) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</div>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
