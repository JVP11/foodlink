<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('provider');
$org = user_organization((int) $user['id']);

$open = open_bidding_requests();
$myBids = [];
if (bidding_tables_ready()) {
    $st = db()->prepare(
        'SELECT b.*, fr.portions_requested, fr.status AS request_status, fl.title, fr.bidding_ends_at
         FROM request_bids b
         JOIN food_requests fr ON fr.id = b.request_id
         JOIN food_listings fl ON fl.id = fr.listing_id
         WHERE b.bidder_user_id = ?
         ORDER BY b.created_at DESC
         LIMIT 50'
    );
    $st->execute([(int) $user['id']]);
    $myBids = $st->fetchAll() ?: [];
}

$pageTitle = 'Bidding — FoodLink';
$navItems = [
    'dashboard' => ['provider/dashboard.php', 'Overview'],
    'create' => ['provider/create-listing.php', 'Create listing'],
    'listings' => ['provider/listings.php', 'Manage listings'],
    'requests' => ['provider/requests.php', 'Requests'],
    'bidding' => ['provider/bidding.php', 'Bidding'],
    'reports' => ['provider/reports.php', 'Reports'],
    'profile' => ['provider/profile.php', 'Business profile'],
];
$activeNav = 'bidding';
$dashTitle = 'Open bidding';
$dashSubtitle = 'Place bids on open requests. Lowest bid wins the order and a bill is generated.';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>
<div class="alert alert-info" style="margin-bottom:1rem;">
  When a receiver chooses <strong>Bidding</strong>, all verified providers can bid.
  The <strong>lowest bid</strong> is awarded the order and FoodLink issues a bill.
</div>

<div class="dash-card">
  <h2 style="margin-top:0;">Open for bids</h2>
  <?php if (($org['verification_status'] ?? '') !== 'verified'): ?>
    <div class="alert alert-info">Your organization must be verified before placing bids.</div>
  <?php elseif (!$open): ?>
    <div class="empty-state"><h3>No open bidding requests</h3><p>When a receiver opens bidding, it appears here.</p></div>
  <?php else: ?>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Listing</th><th>Receiver</th><th>Portions</th><th>Ends</th><th>Bids / lowest</th><th>Your bid</th></tr></thead>
      <tbody>
      <?php foreach ($open as $row): ?>
        <tr>
          <td><?= e($row['title']) ?><br><small><?= e($row['town']) ?></small></td>
          <td><?= e($row['receiver_name']) ?></td>
          <td><?= (int) $row['portions_requested'] ?></td>
          <td><?= e(format_datetime($row['bidding_ends_at'] ?? null)) ?></td>
          <td>
            <?= (int) ($row['bid_count'] ?? 0) ?> bid(s)
            <?php if ($row['lowest_bid'] !== null): ?>
              <br><small>Lowest: <?= e(format_money($row['lowest_bid'])) ?></small>
            <?php endif; ?>
          </td>
          <td style="min-width:220px;">
            <form method="post" action="<?= e(url('actions/place-bid.php')) ?>" style="display:grid;gap:.35rem;">
              <?= csrf_field() ?>
              <input type="hidden" name="request_id" value="<?= (int) $row['id'] ?>">
              <input class="form-control" type="number" name="bid_amount" min="1" step="0.01" placeholder="₹ amount" required>
              <input class="form-control" name="message" placeholder="Optional note" maxlength="500">
              <button class="btn btn-sm btn-primary" type="submit">Place / update bid</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>

<div class="dash-card" style="margin-top:1rem;">
  <h2 style="margin-top:0;">My bids</h2>
  <?php if (!$myBids): ?>
    <div class="empty-state"><h3>No bids yet</h3></div>
  <?php else: ?>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Listing</th><th>Your amount</th><th>Bid status</th><th>Request</th><th>Bill</th></tr></thead>
      <tbody>
      <?php foreach ($myBids as $b): ?>
        <tr>
          <td><?= e($b['title']) ?></td>
          <td><?= e(format_money($b['bid_amount'])) ?></td>
          <td><span class="status-pill <?= e(status_class($b['status'])) ?>"><?= e(status_label($b['status'])) ?></span></td>
          <td><span class="status-pill <?= e(status_class($b['request_status'])) ?>"><?= e(status_label($b['request_status'])) ?></span></td>
          <td>
            <?php
            $billSt = db()->prepare('SELECT id FROM bills WHERE bid_id = ? LIMIT 1');
            $billSt->execute([(int) $b['id']]);
            $billId = (int) ($billSt->fetchColumn() ?: 0);
            ?>
            <?php if ($billId): ?>
              <a class="btn btn-sm" href="<?= e(url('bill.php?id=' . $billId)) ?>">View bill</a>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
