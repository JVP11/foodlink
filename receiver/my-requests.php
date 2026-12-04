<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('receiver');
$stmt = db()->prepare('SELECT fr.*, fl.title, fl.collection_deadline FROM food_requests fr JOIN food_listings fl ON fl.id = fr.listing_id WHERE fr.receiver_user_id = ? ORDER BY fr.created_at DESC');
$stmt->execute([(int)$user['id']]);
$items = $stmt->fetchAll();
$pageTitle = 'My Requests — FoodLink';

$navItems = [
    'dashboard' => ['receiver/dashboard.php', 'Overview'],
    'browse' => ['receiver/browse-food.php', 'Browse meals'],
    'requests' => ['receiver/my-requests.php', 'My requests'],
    'collections' => ['receiver/collections.php', 'Collections'],
    'profile' => ['receiver/profile.php', 'Organization profile'],
];

$activeNav = 'requests';
$dashTitle = 'My requests';
$dashSubtitle = 'Track reservation, bidding, payment, bills, and pickup QR.';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>
<div class="dash-card" style="margin-bottom:1rem;">
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;align-items:center;">
    <div style="text-align:center;">
      <h3 style="margin-top:0;">Dummy UPI QR</h3>
      <img src="<?= e(asset('images/qr/upi-dummy.png')) ?>" alt="UPI QR" width="180" height="180" style="background:#fff;padding:8px;border-radius:8px;border:1px solid var(--border-subtle);">
      <p class="form-hint">foodlink@okaxis · demo payment</p>
    </div>
    <div style="text-align:center;">
      <h3 style="margin-top:0;">Verification QR</h3>
      <img src="<?= e(asset('images/qr/verify-dummy.png')) ?>" alt="Verification QR" width="180" height="180" style="background:#fff;padding:8px;border-radius:8px;border:1px solid var(--border-subtle);">
      <p class="form-hint">Show at pickup for verification</p>
    </div>
  </div>
  <form method="post" action="<?= e(url('actions/confirm-payment-ok.php')) ?>" style="margin-top:1rem;text-align:center;">
    <?= csrf_field() ?>
    <p class="form-hint">After scanning UPI / showing verification QR, press OK to mark payment done for pending requests.</p>
    <button class="btn btn-primary" type="submit">OK — Payment &amp; verification done</button>
  </form>
</div>
<div class="dash-card"><?php if (!$items): ?><div class="empty-state"><h3>No requests yet</h3></div><?php else: ?>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Listing</th><th>Mode</th><th>Portions</th><th>Payment / bill</th><th>Deadline</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($items as $row): ?><tr>
  <td><?= e($row['title']) ?></td>
  <td><?= e(status_label($row['fulfillment_mode'] ?? 'direct')) ?></td>
  <td><?= (int)$row['portions_requested'] ?></td>
  <td>
    <?php if (!empty($row['payment_method'])): ?>
      <?= e(status_label($row['payment_method'])) ?><br>
      <small><?= e(format_money($row['payment_amount'] ?? 0)) ?> · <?= e(status_label($row['payment_status'] ?? 'pending')) ?></small>
    <?php else: ?>—<?php endif; ?>
    <?php if (!empty($row['bill_id'])): ?><br>
      <a href="<?= e(url('bill.php?id=' . (int)$row['bill_id'])) ?>">View bill</a>
    <?php endif; ?>
  </td>
  <td><?= e(format_datetime($row['collection_deadline'])) ?></td>
  <td><span class="status-pill <?= e(status_class($row['status'])) ?>"><?= e(status_label($row['status'])) ?></span></td>
  <td style="min-width:160px;">
  <?php if (($row['fulfillment_mode'] ?? '') === 'bidding'): ?>
    <a class="btn btn-sm btn-primary" href="<?= e(url('receiver/request-bids.php?id=' . (int)$row['id'])) ?>">View bids</a>
  <?php endif; ?>
  <?php if (in_array($row['status'], ['requested','accepted'], true)): ?>
    <form style="display:inline" method="post" action="<?= e(url('actions/update-request.php')) ?>" data-confirm="Cancel this request?">
      <?= csrf_field() ?><input type="hidden" name="request_id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="status" value="cancelled"><input type="hidden" name="redirect" value="receiver/my-requests.php">
      <button class="btn btn-sm btn-danger" type="submit">Cancel</button>
    </form>
  <?php endif; ?>
  <?php if ($row['status']==='accepted'): ?>
    <form style="display:inline" method="post" action="<?= e(url('actions/confirm-collection.php')) ?>">
      <?= csrf_field() ?><input type="hidden" name="request_id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="method" value="receiver_pickup"><input type="hidden" name="redirect" value="receiver/my-requests.php">
      <button class="btn btn-sm btn-dark" type="submit">Confirm collected</button>
    </form>
  <?php endif; ?>
  </td>
</tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
