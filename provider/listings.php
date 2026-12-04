<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('provider');
$page = max(1, (int) ($_GET['page'] ?? 1));
$stmtc = db()->prepare('SELECT COUNT(*) FROM food_listings WHERE provider_user_id = ?');
$stmtc->execute([(int) $user['id']]);
$total = (int) $stmtc->fetchColumn();
$p = paginate($total, $page, 10);
$stmt = db()->prepare('SELECT * FROM food_listings WHERE provider_user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?');
$stmt->bindValue(1, (int) $user['id'], PDO::PARAM_INT);
$stmt->bindValue(2, $p['per_page'], PDO::PARAM_INT);
$stmt->bindValue(3, $p['offset'], PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

$pageTitle = 'My Listings — FoodLink';
$navItems = [
    'dashboard' => ['provider/dashboard.php', 'Overview'],
    'create' => ['provider/create-listing.php', 'Create listing'],
    'listings' => ['provider/listings.php', 'Manage listings'],
    'requests' => ['provider/requests.php', 'Requests'],
    'reports' => ['provider/reports.php', 'Reports'],
    'profile' => ['provider/profile.php', 'Business profile'],
];
$activeNav = 'listings';
$dashTitle = 'Manage listings';
$dashSubtitle = 'Submit data and request changes. Admin must approve live updates or withdrawals.';
$dashActions = '<a class="btn btn-primary" href="' . e(url('provider/create-listing.php')) . '">Create listing</a>';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>
<div class="dash-card">
  <?php if (!$items): ?>
    <div class="empty-state"><h3>No listings yet</h3><p>Create your first surplus lunch or dinner listing.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Title</th><th>Meal</th><th>Available</th><th>Deadline</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><?= e($item['title']) ?></td>
            <td><?= e(ucfirst($item['meal_category'])) ?></td>
            <td><?= (int) $item['available_portions'] ?></td>
            <td><?= e(format_datetime($item['collection_deadline'])) ?></td>
            <td><span class="status-pill <?= e(status_class($item['status'])) ?>"><?= e(status_label($item['status'])) ?></span></td>
            <td>
              <a class="btn btn-sm btn-outline" href="<?= e(url('provider/edit-listing.php?id=' . (int) $item['id'])) ?>">Edit</a>
              <?php if (in_array($item['status'], ['draft','available','fully_reserved','pending_review'], true)): ?>
              <form style="display:inline" method="post" action="<?= e(url('actions/withdraw-listing.php')) ?>" data-confirm="Withdraw this listing?">
                <?= csrf_field() ?>
                <input type="hidden" name="listing_id" value="<?= (int) $item['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">Withdraw</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= render_pagination($p, url('provider/listings.php')) ?>
  <?php endif; ?>
</div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
