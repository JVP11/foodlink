<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('provider');
$stmt = db()->prepare(
    'SELECT fr.*, fl.title, o.name AS receiver_name
     FROM food_requests fr
     JOIN food_listings fl ON fl.id = fr.listing_id
     JOIN organizations o ON o.id = fr.receiver_org_id
     WHERE fl.provider_user_id = ?
     ORDER BY fr.created_at DESC'
);
$stmt->execute([(int) $user['id']]);
$items = $stmt->fetchAll();

$pageTitle = 'Requests — FoodLink';
$navItems = [
    'dashboard' => ['provider/dashboard.php', 'Overview'],
    'create' => ['provider/create-listing.php', 'Create listing'],
    'listings' => ['provider/listings.php', 'Manage listings'],
    'requests' => ['provider/requests.php', 'Requests'],
    'bidding' => ['provider/bidding.php', 'Bidding'],
    'reports' => ['provider/reports.php', 'Reports'],
    'profile' => ['provider/profile.php', 'Business profile'],
];
$activeNav = 'requests';
$dashTitle = 'Reservation requests';
$dashSubtitle = 'Accept direct reservations, or use Bidding for lowest-bid orders.';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>
<div class="dash-card">
  <?php if (!$items): ?>
    <div class="empty-state"><h3>No requests</h3><p>Incoming reservation requests will show here.</p></div>
  <?php else: ?>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Listing</th><th>Receiver</th><th>Mode</th><th>Portions</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($items as $row): ?>
        <tr>
          <td><?= e($row['title']) ?></td>
          <td><?= e($row['receiver_name']) ?></td>
          <td><?= e(status_label($row['fulfillment_mode'] ?? 'direct')) ?></td>
          <td><?= (int) $row['portions_requested'] ?></td>
          <td><span class="status-pill <?= e(status_class($row['status'])) ?>"><?= e(status_label($row['status'])) ?></span></td>
          <td>
            <?php if (($row['fulfillment_mode'] ?? 'direct') === 'bidding' && $row['status'] === 'requested'): ?>
              <span class="form-hint">Bidding open — see <a href="<?= e(url('provider/bidding.php')) ?>">Bidding</a></span>
            <?php elseif ($row['status'] === 'requested'): ?>
              <form style="display:inline" method="post" action="<?= e(url('actions/update-request.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="request_id" value="<?= (int) $row['id'] ?>">
                <input type="hidden" name="status" value="accepted">
                <input type="hidden" name="redirect" value="provider/requests.php">
                <button class="btn btn-sm btn-primary" type="submit">Accept</button>
              </form>
              <form style="display:inline" method="post" action="<?= e(url('actions/update-request.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="request_id" value="<?= (int) $row['id'] ?>">
                <input type="hidden" name="status" value="rejected">
                <input type="hidden" name="redirect" value="provider/requests.php">
                <button class="btn btn-sm btn-danger" type="submit">Reject</button>
              </form>
            <?php elseif ($row['status'] === 'accepted'): ?>
              <?php if (!empty($row['bill_id'])): ?>
                <a class="btn btn-sm" href="<?= e(url('bill.php?id=' . (int)$row['bill_id'])) ?>">Bill</a>
              <?php endif; ?>
              <form style="display:inline" method="post" action="<?= e(url('actions/confirm-collection.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="request_id" value="<?= (int) $row['id'] ?>">
                <input type="hidden" name="method" value="receiver_pickup">
                <input type="hidden" name="redirect" value="provider/requests.php">
                <button class="btn btn-sm btn-dark" type="submit">Confirm collected</button>
              </form>
            <?php else: ?>
              —
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
