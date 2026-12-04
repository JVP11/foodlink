<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$area = app_config()['service_area'];
$providers = db()->query(
    "SELECT o.id, o.name, u.id AS user_id, u.email, o.verification_status
     FROM organizations o
     JOIN users u ON u.id = o.user_id
     WHERE u.role = 'provider' AND u.status = 'active'
     ORDER BY o.name ASC"
)->fetchAll();

$stockPhotos = [];
$foodDir = __DIR__ . '/../assets/images/food';
if (is_dir($foodDir)) {
    foreach (scandir($foodDir) ?: [] as $f) {
        if (preg_match('/\.(jpe?g|png|webp)$/i', $f) && $f !== 'placeholder.svg') {
            $stockPhotos[] = $f;
        }
    }
    sort($stockPhotos);
}

$pageTitle = 'Add listing — FoodLink Admin';
$navItems = admin_nav_items();
$activeNav = 'listings';
$dashTitle = 'Add food listing';
$dashSubtitle = 'Admin can add meals directly — goes live immediately (not only providers).';
$dashActions = '<a class="btn btn-sm" href="' . e(url('admin/listings.php')) . '">Back to listings</a>';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>
<div class="alert alert-info" style="margin-bottom:1rem;">
  Choose a provider organization, fill meal details, and publish. Listing is saved as <strong>Available</strong> right away.
</div>
<?php if (!$providers): ?>
  <div class="dash-card"><div class="empty-state"><h3>No provider organizations</h3><p>Register a provider first, then add listings here.</p></div></div>
<?php else: ?>
<form class="dash-card" method="post" action="<?= e(url('actions/admin-create-listing.php')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="form-group">
    <label class="form-label" for="provider_org_id">Provider (restaurant / kitchen)</label>
    <select class="form-select" id="provider_org_id" name="provider_org_id" required>
      <option value="">Select provider…</option>
      <?php foreach ($providers as $p): ?>
        <option value="<?= (int) $p['id'] ?>">
          <?= e($p['name']) ?> — <?= e($p['email']) ?> (<?= e(status_label($p['verification_status'])) ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group">
    <label class="form-label" for="title">Title</label>
    <input class="form-control" id="title" name="title" value="<?= old('title') ?>" required>
  </div>
  <div class="form-group">
    <label class="form-label" for="description">Description</label>
    <textarea class="form-textarea" id="description" name="description" required><?= old('description') ?></textarea>
  </div>
  <div class="form-row form-row-3">
    <div class="form-group">
      <label class="form-label" for="meal_category">Meal category</label>
      <select class="form-select" id="meal_category" name="meal_category" required>
        <option value="lunch">Lunch</option>
        <option value="dinner">Dinner</option>
      </select>
    </div>
    <div class="form-group">
      <label class="form-label" for="food_type">Food type</label>
      <input class="form-control" id="food_type" name="food_type" value="<?= old('food_type', 'veg') ?>" required>
    </div>
    <div class="form-group">
      <label class="form-label" for="available_portions">Available portions</label>
      <input class="form-control" type="number" min="1" id="available_portions" name="available_portions" value="<?= old('available_portions', '20') ?>" required>
    </div>
  </div>
  <div class="form-row form-row-3">
    <div class="form-group">
      <label class="form-label" for="preparation_at">Preparation date/time</label>
      <input class="form-control" type="datetime-local" id="preparation_at" name="preparation_at" required>
    </div>
    <div class="form-group">
      <label class="form-label" for="pickup_start_at">Pickup start</label>
      <input class="form-control" type="datetime-local" id="pickup_start_at" name="pickup_start_at" required>
    </div>
    <div class="form-group">
      <label class="form-label" for="collection_deadline">Collection deadline</label>
      <input class="form-control" type="datetime-local" id="collection_deadline" name="collection_deadline" required>
    </div>
  </div>
  <div class="form-group">
    <label class="form-label" for="pickup_location">Pickup location</label>
    <input class="form-control" id="pickup_location" name="pickup_location" value="<?= old('pickup_location') ?>" required>
  </div>
  <div class="form-row form-row-3">
    <div class="form-group"><label class="form-label" for="town">Town</label><input class="form-control" id="town" name="town" value="<?= old('town', $area['default_town']) ?>" required></div>
    <div class="form-group"><label class="form-label" for="district">District</label><input class="form-control" id="district" name="district" value="<?= old('district', $area['default_district']) ?>" required></div>
    <div class="form-group"><label class="form-label" for="state">State</label><input class="form-control" id="state" name="state" value="<?= old('state', $area['default_state']) ?>" required></div>
  </div>
  <div class="form-group">
    <label class="form-label" for="storage_details">Storage and handling details</label>
    <textarea class="form-textarea" id="storage_details" name="storage_details" required><?= old('storage_details', 'Kept warm / chilled as appropriate until pickup.') ?></textarea>
  </div>
  <div class="form-group">
    <label class="form-label" for="allergens">Allergens</label>
    <input class="form-control" id="allergens" name="allergens" value="<?= old('allergens') ?>" placeholder="e.g. dairy, nuts">
  </div>
  <?php if ($stockPhotos): ?>
  <div class="form-group">
    <label class="form-label" for="stock_photo">Stock photo (optional)</label>
    <select class="form-select" id="stock_photo" name="stock_photo">
      <option value="">— none / upload below —</option>
      <?php foreach ($stockPhotos as $sp): ?>
        <option value="<?= e($sp) ?>"><?= e($sp) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php endif; ?>
  <div class="form-group">
    <label class="form-label" for="photo">Or upload photo (JPEG/PNG/WebP)</label>
    <input class="form-control" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
  </div>
  <label style="display:flex;gap:.5rem;align-items:center;margin-bottom:1rem;">
    <input type="checkbox" name="publish" value="1" checked> Publish as Available now
  </label>
  <button class="btn btn-primary" type="submit">Add listing</button>
</form>
<?php endif; ?>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
