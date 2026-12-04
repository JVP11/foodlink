<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('provider');
$id = (int) ($_GET['id'] ?? 0);
$listing = listing_by_id($id);
if (!$listing || (int) $listing['provider_user_id'] !== (int) $user['id']) {
    flash('error', 'Listing not found.');
    redirect('provider/listings.php');
}
$pageTitle = 'Edit Listing — FoodLink';
$navItems = [
    'dashboard' => ['provider/dashboard.php', 'Overview'],
    'create' => ['provider/create-listing.php', 'Create listing'],
    'listings' => ['provider/listings.php', 'Manage listings'],
    'requests' => ['provider/requests.php', 'Requests'],
    'reports' => ['provider/reports.php', 'Reports'],
    'profile' => ['provider/profile.php', 'Business profile'],
];
$activeNav = 'listings';
$dashTitle = 'Edit listing';
$dashSubtitle = $listing['title'];
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';

function dt_local(?string $dt): string {
    return $dt ? date('Y-m-d\TH:i', strtotime($dt)) : '';
}
$pending = pending_change_request_for('listing_update', 'food_listing', (int)$listing['id'], (int)$user['id']);
$pendingCreate = pending_change_request_for('listing_create', 'food_listing', (int)$listing['id'], (int)$user['id']);
$pendingWithdraw = pending_change_request_for('listing_withdraw', 'food_listing', (int)$listing['id'], (int)$user['id']);
?>
<?php if ($listing['status'] === 'draft'): ?>
  <div class="alert alert-info">This is a draft. You can edit it freely. Submitting for approval sends it to admin.</div>
<?php else: ?>
  <div class="alert alert-info">This listing is live or under review. Saving will send a <strong>change request</strong> to admin. Your current public data stays the same until approved.</div>
<?php endif; ?>
<?php if ($pending || $pendingCreate || $pendingWithdraw): ?>
  <div class="alert alert-info">You already have a pending request on this listing. Submitting again replaces the previous pending request.</div>
<?php endif; ?>
<form class="dash-card" method="post" action="<?= e(url('actions/update-listing.php')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
  <div class="form-group"><label class="form-label" for="title">Title</label><input class="form-control" id="title" name="title" value="<?= e($listing['title']) ?>" required></div>
  <div class="form-group"><label class="form-label" for="description">Description</label><textarea class="form-textarea" id="description" name="description" required><?= e($listing['description']) ?></textarea></div>
  <div class="form-row form-row-3">
    <div class="form-group"><label class="form-label" for="meal_category">Meal</label>
      <select class="form-select" id="meal_category" name="meal_category">
        <option value="lunch" <?= $listing['meal_category']==='lunch'?'selected':'' ?>>Lunch</option>
        <option value="dinner" <?= $listing['meal_category']==='dinner'?'selected':'' ?>>Dinner</option>
      </select>
    </div>
    <div class="form-group"><label class="form-label" for="food_type">Food type</label><input class="form-control" id="food_type" name="food_type" value="<?= e($listing['food_type']) ?>" required></div>
    <div class="form-group"><label class="form-label" for="available_portions">Available portions</label><input class="form-control" type="number" min="0" id="available_portions" name="available_portions" value="<?= (int) $listing['available_portions'] ?>" required></div>
  </div>
  <div class="form-row form-row-3">
    <div class="form-group"><label class="form-label" for="preparation_at">Prepared</label><input class="form-control" type="datetime-local" id="preparation_at" name="preparation_at" value="<?= e(dt_local($listing['preparation_at'])) ?>" required></div>
    <div class="form-group"><label class="form-label" for="pickup_start_at">Pickup start</label><input class="form-control" type="datetime-local" id="pickup_start_at" name="pickup_start_at" value="<?= e(dt_local($listing['pickup_start_at'])) ?>" required></div>
    <div class="form-group"><label class="form-label" for="collection_deadline">Deadline</label><input class="form-control" type="datetime-local" id="collection_deadline" name="collection_deadline" value="<?= e(dt_local($listing['collection_deadline'])) ?>" required></div>
  </div>
  <div class="form-group"><label class="form-label" for="pickup_location">Pickup location</label><input class="form-control" id="pickup_location" name="pickup_location" value="<?= e($listing['pickup_location']) ?>" required></div>
  <div class="form-row form-row-3">
    <div class="form-group"><label class="form-label" for="town">Town</label><input class="form-control" id="town" name="town" value="<?= e($listing['town']) ?>" required></div>
    <div class="form-group"><label class="form-label" for="district">District</label><input class="form-control" id="district" name="district" value="<?= e($listing['district']) ?>" required></div>
    <div class="form-group"><label class="form-label" for="state">State</label><input class="form-control" id="state" name="state" value="<?= e($listing['state']) ?>" required></div>
  </div>
  <div class="form-group"><label class="form-label" for="storage_details">Storage details</label><textarea class="form-textarea" id="storage_details" name="storage_details" required><?= e($listing['storage_details']) ?></textarea></div>
  <div class="form-group"><label class="form-label" for="allergens">Allergens</label><input class="form-control" id="allergens" name="allergens" value="<?= e((string) $listing['allergens']) ?>"></div>
  <div class="form-group"><label class="form-label" for="photo">Replace photo</label><input class="form-control" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp"></div>
  <div class="form-group">
    <label class="form-label" for="request_message">Message to admin (optional)</label>
    <textarea class="form-textarea" id="request_message" name="request_message" rows="2" placeholder="Explain what you need changed"></textarea>
  </div>
  <?php if ($listing['status'] === 'draft'): ?>
    <label style="display:flex;gap:.5rem;margin-bottom:1rem;"><input type="checkbox" name="publish" value="1"> Submit for admin approval</label>
  <?php endif; ?>
  <button class="btn btn-primary" type="submit"><?= $listing['status'] === 'draft' ? 'Save draft / submit' : 'Request change from admin' ?></button>
</form>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
