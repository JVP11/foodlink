<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Bidding — FoodLink Admin';
$navItems = admin_nav_items();
$activeNav = 'bids';
$dashTitle = 'Bidding & bills';
$dashSubtitle = 'Open auctions, award lowest bid, view generated bills';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';

$open = open_bidding_requests();
$bills = [];
if (bidding_tables_ready()) {
    $bills = db()->query(
        'SELECT b.*, fl.title
         FROM bills b
         JOIN food_requests fr ON fr.id = b.request_id
         JOIN food_listings fl ON fl.id = fr.listing_id
         ORDER BY b.created_at DESC LIMIT 50'
    )->fetchAll() ?: [];
}
?>
<div class="alert alert-info" style="margin-bottom:1rem;">
  Receivers can choose <strong>Bidding</strong> on a meal request. Providers bid; admin or receiver awards the <strong>lowest bid</strong>; a bill is stored in <code>bills</code>.
</div>

<div class="dash-card">
  <h2 style="margin-top:0;">Open bidding requests</h2>
  <?php if (!$open): ?>
    <div class="empty-state"><h3>None open</h3></div>
  <?php else: ?>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>ID</th><th>Listing</th><th>Receiver</th><th>Bids</th><th>Lowest</th><th>Ends</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach ($open as $row): ?>
        <tr>
          <td>#<?= (int) $row['id'] ?></td>
          <td><?= e($row['title']) ?></td>
          <td><?= e($row['receiver_name']) ?></td>
          <td><?= (int) ($row['bid_count'] ?? 0) ?></td>
          <td><?= $row['lowest_bid'] !== null ? e(format_money($row['lowest_bid'])) : '—' ?></td>
          <td><?= e(format_datetime($row['bidding_ends_at'] ?? null)) ?></td>
          <td>
            <?php if (!empty($row['lowest_bid'])): ?>
              <form method="post" action="<?= e(url('actions/award-bid.php')) ?>" style="display:inline;"
                    onsubmit="return confirm('Award lowest bid and generate bill?');">
                <?= csrf_field() ?>
                <input type="hidden" name="request_id" value="<?= (int) $row['id'] ?>">
                <button class="btn btn-sm btn-primary" type="submit">Award lowest</button>
              </form>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>

<div class="dash-card" style="margin-top:1rem;">
  <h2 style="margin-top:0;">Generated bills</h2>
  <?php if (!$bills): ?>
    <div class="empty-state"><h3>No bills yet</h3></div>
  <?php else: ?>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Bill no</th><th>Listing</th><th>Total</th><th>Status</th><th>Issued</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($bills as $b): ?>
        <tr>
          <td><?= e($b['bill_number']) ?></td>
          <td><?= e($b['title']) ?></td>
          <td><?= e(format_money($b['total_amount'])) ?></td>
          <td><span class="status-pill <?= e(status_class($b['status'])) ?>"><?= e(status_label($b['status'])) ?></span></td>
          <td><?= e(format_datetime($b['issued_at'])) ?></td>
          <td><a class="btn btn-sm" href="<?= e(url('bill.php?id=' . (int) $b['id'])) ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
