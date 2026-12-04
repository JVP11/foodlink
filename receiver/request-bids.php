<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('receiver');
$id = (int) ($_GET['id'] ?? 0);

$st = db()->prepare(
    'SELECT fr.*, fl.title, fl.collection_deadline, fl.town
     FROM food_requests fr
     JOIN food_listings fl ON fl.id = fr.listing_id
     WHERE fr.id = ? AND fr.receiver_user_id = ?
     LIMIT 1'
);
$st->execute([$id, (int) $user['id']]);
$req = $st->fetch();
if (!$req) {
    flash('error', 'Request not found.');
    redirect('receiver/my-requests.php');
}

$bids = bids_for_request($id);
$lowest = lowest_active_bid($id);
$open = bidding_still_open($req);
$bill = !empty($req['bill_id']) ? bill_by_id((int) $req['bill_id']) : null;

$pageTitle = 'Bids — FoodLink';
$navItems = [
    'dashboard' => ['receiver/dashboard.php', 'Overview'],
    'browse' => ['receiver/browse-food.php', 'Browse meals'],
    'requests' => ['receiver/my-requests.php', 'My requests'],
    'collections' => ['receiver/collections.php', 'Collections'],
    'profile' => ['receiver/profile.php', 'Organization profile'],
];
$activeNav = 'requests';
$dashTitle = 'Bidding for #' . $id;
$dashSubtitle = e($req['title']) . ' · lowest bid wins · bill generated on award';
$dashActions = '<a class="btn btn-sm" href="' . e(url('receiver/my-requests.php')) . '">Back</a>';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>
<div class="dash-card" style="margin-bottom:1rem;">
  <p><strong>Mode:</strong> <?= e(status_label($req['fulfillment_mode'] ?? 'direct')) ?>
    · <strong>Status:</strong> <span class="status-pill <?= e(status_class($req['status'])) ?>"><?= e(status_label($req['status'])) ?></span>
    · <strong>Portions:</strong> <?= (int) $req['portions_requested'] ?>
  </p>
  <p><strong>Bidding ends:</strong> <?= e(format_datetime($req['bidding_ends_at'] ?? null)) ?></p>
  <?php if ($lowest): ?>
    <p><strong>Current lowest:</strong> <?= e(format_money($lowest['bid_amount'])) ?> by <?= e($lowest['bidder_name']) ?></p>
  <?php endif; ?>

  <?php if (($req['fulfillment_mode'] ?? '') === 'bidding' && $open && $lowest): ?>
    <form method="post" action="<?= e(url('actions/award-bid.php')) ?>" style="margin-top:1rem;"
          onsubmit="return confirm('Award the lowest bid and generate the bill?');">
      <?= csrf_field() ?>
      <input type="hidden" name="request_id" value="<?= (int) $id ?>">
      <button class="btn btn-primary" type="submit">Award lowest bid &amp; generate bill</button>
    </form>
  <?php elseif (!empty($req['winning_bid_id'])): ?>
    <p class="form-hint">Bidding closed. Winning bid locked in.</p>
    <?php if ($bill): ?>
      <a class="btn btn-dark" href="<?= e(url('bill.php?id=' . (int) $bill['id'])) ?>">View bill <?= e($bill['bill_number']) ?></a>
    <?php endif; ?>
  <?php elseif (($req['fulfillment_mode'] ?? '') !== 'bidding'): ?>
    <p class="form-hint">This request used direct reservation (no bidding).</p>
  <?php else: ?>
    <p class="form-hint">Waiting for providers to place bids…</p>
  <?php endif; ?>
</div>

<div class="dash-card">
  <h2 style="margin-top:0;">All bids (lowest first)</h2>
  <?php if (!$bids): ?>
    <div class="empty-state"><h3>No bids yet</h3><p>Providers will appear here when they bid.</p></div>
  <?php else: ?>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>#</th><th>Provider</th><th>Amount</th><th>Message</th><th>Status</th><th>Time</th></tr></thead>
      <tbody>
      <?php foreach ($bids as $i => $b): ?>
        <tr<?= ($lowest && (int)$b['id'] === (int)$lowest['id'] && $b['status']==='active') ? ' style="outline:2px solid var(--color-lime, #8bc34a);"' : '' ?>>
          <td><?= $i + 1 ?></td>
          <td><?= e($b['bidder_name']) ?></td>
          <td><strong><?= e(format_money($b['bid_amount'])) ?></strong></td>
          <td><?= e($b['message'] ?: '—') ?></td>
          <td><span class="status-pill <?= e(status_class($b['status'])) ?>"><?= e(status_label($b['status'])) ?></span></td>
          <td><?= e(format_datetime($b['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
