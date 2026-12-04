<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Listing moderation — FoodLink Admin';
$navItems = admin_nav_items();
$activeNav = 'listings';
$dashTitle = 'Listing moderation';
$dashSubtitle = 'Admin can add, edit, suspend, or delete any listing — not only providers';
$dashActions = '<a class="btn btn-primary" href="' . e(url('admin/create-listing.php')) . '">Add listing</a>';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';

$rows = db()->query('SELECT fl.*, o.name AS provider_name FROM food_listings fl JOIN organizations o ON o.id = fl.organization_id ORDER BY fl.created_at DESC LIMIT 200')->fetchAll();
?>
<div class="alert alert-info" style="margin-bottom:1rem;">
  <a href="<?= e(url('admin/create-listing.php')) ?>"><strong>Add listing</strong></a> as admin (goes live immediately).
  Provider submissions start as <strong>Pending review</strong> — approve from
  <a href="<?= e(url('admin/change-requests.php')) ?>">Change requests</a>, or edit here.
</div>
<div class="dash-card"><div class="table-wrap"><table class="data-table"><thead><tr><th>Title</th><th>Provider</th><th>Portions</th><th>Deadline</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><?= e($r['title']) ?></td><td><?= e($r['provider_name']) ?></td><td><?= (int)$r['available_portions'] ?>/<?= (int)$r['reserved_portions'] ?></td>
  <td><?= e(format_datetime($r['collection_deadline'])) ?></td>
  <td><span class="status-pill <?= e(status_class($r['status'])) ?>"><?= e(status_label($r['status'])) ?></span></td>
  <td style="min-width:220px;">
    <a class="btn btn-sm" href="<?= e(url('admin/edit-listing.php?id=' . (int)$r['id'])) ?>">Edit</a>
    <form method="post" action="<?= e(url('actions/admin-moderate-listing.php')) ?>" style="display:inline-flex;gap:.35rem;margin-top:.35rem;flex-wrap:wrap;">
      <?= csrf_field() ?>
      <input type="hidden" name="listing_id" value="<?= (int)$r['id'] ?>">
      <select class="form-select" name="status" style="width:auto;">
        <option value="available">Available (Approve)</option>
        <option value="suspended">Suspended</option>
        <option value="withdrawn">Withdrawn</option>
        <option value="pending_review">Pending review</option>
      </select>
      <button class="btn btn-sm <?= $r['status']==='pending_review'?'btn-primary':'btn-dark' ?>" type="submit"><?= $r['status']==='pending_review'?'Approve':'Status' ?></button>
    </form>
    <form method="post" action="<?= e(url('actions/admin-delete-listing.php')) ?>" style="display:inline;margin-top:.35rem;" onsubmit="return confirm('Withdraw this listing?');">
      <?= csrf_field() ?>
      <input type="hidden" name="listing_id" value="<?= (int)$r['id'] ?>">
      <button class="btn btn-sm" type="submit">Delete</button>
    </form>
  </td>
</tr><?php endforeach; ?></tbody></table></div></div>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
