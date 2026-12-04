<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$id = (int) ($_GET['id'] ?? 0);
$listing = listing_by_id($id);
if (!$listing) {
    flash('error', 'Listing not found.');
    redirect('admin/listings.php');
}
$pageTitle = 'Edit listing — FoodLink Admin';
$navItems = admin_nav_items();
$activeNav = 'listings';
$dashTitle = 'Edit listing (admin)';
$dashSubtitle = 'Direct update — no approval needed';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';

function dt_local(?string $dt): string {
    return $dt ? date('Y-m-d\TH:i', strtotime($dt)) : '';
}
?>
<div class="alert alert-info">Admin can update or withdraw any listing immediately. User changes still require your approval on the Change requests page.</div>
<form class="dash-card" method="post" action="<?= e(url('actions/admin-update-listing.php')) ?>" enctype="multipart/form-data">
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
  <label style="display:flex;gap:.5rem;margin-bottom:1rem;"><input type="checkbox" name="publish" value="1" <?= $listing['status'] !== 'available' ? '' : 'checked' ?>> Set available / keep published</label>
  <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
    <button class="btn btn-primary" type="submit">Save listing</button>
    <a class="btn btn-dark" href="<?= e(url('admin/listings.php')) ?>">Back</a>
  </div>
</form>
<form class="dash-card" method="post" action="<?= e(url('actions/admin-delete-listing.php')) ?>" onsubmit="return confirm('Withdraw/delete this listing?');" style="margin-top:1rem;">
  <?= csrf_field() ?>
  <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
  <button class="btn btn-dark" type="submit">Delete / withdraw listing</button>
</form>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
