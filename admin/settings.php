<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Site settings' . ' — FoodLink Admin';

$navItems = admin_nav_items();

$activeNav = 'settings';
$dashTitle = 'Site settings';
$dashSubtitle = 'Configurable service area and limits';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>

<form class="dash-card" method="post" action="<?= e(url('actions/admin-settings.php')) ?>">
  <?= csrf_field() ?>
  <div class="form-row form-row-3">
    <div class="form-group"><label class="form-label">Service town</label><input class="form-control" name="service_town" value="<?= e(setting('service_town','Kothamangalam')) ?>"></div>
    <div class="form-group"><label class="form-label">District</label><input class="form-control" name="service_district" value="<?= e(setting('service_district','Ernakulam')) ?>"></div>
    <div class="form-group"><label class="form-label">State</label><input class="form-control" name="service_state" value="<?= e(setting('service_state','Kerala')) ?>"></div>
  </div>
  <div class="form-row form-row-2">
    <div class="form-group"><label class="form-label">Moderation enabled (0/1)</label><input class="form-control" name="moderation_enabled" value="<?= e(setting('moderation_enabled','0')) ?>"></div>
    <div class="form-group"><label class="form-label">Max portions per request</label><input class="form-control" name="max_portions_per_request" value="<?= e(setting('max_portions_per_request','100')) ?>"></div>
  </div>
  <button class="btn btn-primary" type="submit">Save settings</button>
</form>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
