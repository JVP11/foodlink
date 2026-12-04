<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('provider');
$org = user_organization((int) $user['id']);
$area = app_config()['service_area'];
$pageTitle = 'Create Listing — FoodLink';
$navItems = [
    'dashboard' => ['provider/dashboard.php', 'Overview'],
    'create' => ['provider/create-listing.php', 'Create listing'],
    'listings' => ['provider/listings.php', 'Manage listings'],
    'requests' => ['provider/requests.php', 'Requests'],
    'reports' => ['provider/reports.php', 'Reports'],
    'profile' => ['provider/profile.php', 'Business profile'],
];
$activeNav = 'create';
$dashTitle = 'Create surplus listing';
$dashSubtitle = 'Submit surplus meal data for admin approval before it goes live.';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>
<div class="alert alert-info">You can submit listing data. Publishing sends a request to admin — the listing goes live only after approval. Changes to live listings also need admin approval.</div>
<?php if (($org['verification_status'] ?? '') !== 'verified'): ?>
  <div class="alert alert-info">Your organization is <?= e(status_label($org['verification_status'] ?? 'pending')) ?>. You can submit listings, but receivers can only reserve after verification.</div>
<?php endif; ?>
<form class="dash-card" method="post" action="<?= e(url('actions/create-listing.php')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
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
      <input class="form-control" id="food_type" name="food_type" value="<?= old('food_type') ?>" required>
    </div>
    <div class="form-group">
      <label class="form-label" for="available_portions">Available portions</label>
      <input class="form-control" type="number" min="1" id="available_portions" name="available_portions" value="<?= old('available_portions', '10') ?>" required>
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
    <textarea class="form-textarea" id="storage_details" name="storage_details" required><?= old('storage_details') ?></textarea>
  </div>
  <div class="form-group">
    <label class="form-label" for="allergens">Known allergens</label>
    <input class="form-control" id="allergens" name="allergens" value="<?= old('allergens') ?>" placeholder="e.g. dairy, nuts">
  </div>
  <div class="form-group">
    <label class="form-label" for="photo">Photograph (JPEG/PNG/WebP, max 2MB)</label>
    <input class="form-control" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
  </div>
  <div class="form-group">
    <label class="form-label" for="request_message">Message to admin (optional)</label>
    <textarea class="form-textarea" id="request_message" name="request_message" rows="2" placeholder="Any note for the reviewing admin"><?= old('request_message') ?></textarea>
  </div>
  <label style="display:flex;gap:.5rem;align-items:center;margin-bottom:1rem;">
    <input type="checkbox" name="publish" value="1" checked> Submit for admin approval (uncheck to save as draft only)
  </label>
  <button class="btn btn-primary" type="submit">Submit listing</button>
</form>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
