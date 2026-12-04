<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('provider');
$org = user_organization((int) $user['id']);
$pageTitle = 'Business Profile — FoodLink';
$navItems = [
    'dashboard' => ['provider/dashboard.php', 'Overview'],
    'create' => ['provider/create-listing.php', 'Create listing'],
    'listings' => ['provider/listings.php', 'Manage listings'],
    'requests' => ['provider/requests.php', 'Requests'],
    'reports' => ['provider/reports.php', 'Reports'],
    'profile' => ['provider/profile.php', 'Business profile'],
];
$activeNav = 'profile';
$dashTitle = 'Business profile';
$dashSubtitle = 'Verification status: ' . status_label($org['verification_status'] ?? 'pending');
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
$pendingProfile = pending_change_request_for('profile_update', 'organization', (int)($org['id'] ?? 0), (int)$user['id']);
$vStatus = $org['verification_status'] ?? 'pending';
?>
<div class="dash-card" style="margin-bottom:1rem;">
  <h2 style="margin-top:0;">Organization verification</h2>
  <p>Current status:
    <span class="status-pill <?= e(status_class($vStatus)) ?>"><?= e(status_label($vStatus)) ?></span>
  </p>
  <?php if ($vStatus === 'verified'): ?>
    <p class="form-hint">Your business is verified. Receivers can reserve your listings.</p>
  <?php else: ?>
    <p class="form-hint">Click Verify to send your organization to admin for review.</p>
    <form method="post" action="<?= e(url('actions/request-verification.php')) ?>" style="display:grid;gap:.75rem;max-width:420px;">
      <?= csrf_field() ?>
      <input class="form-control" name="verification_note" placeholder="Optional note to admin">
      <button class="btn btn-primary" type="submit">Verify — Request admin approval</button>
    </form>
  <?php endif; ?>
</div>
<div class="alert alert-info">Profile changes are sent to admin for approval. Your current details stay active until approved.</div>
<?php if ($pendingProfile): ?>
  <div class="alert alert-info">You have a pending profile change request (submitted <?= e(format_datetime($pendingProfile['created_at'])) ?>).</div>
<?php endif; ?>
<form class="dash-card" method="post" action="<?= e(url('actions/update-profile.php')) ?>">
  <?= csrf_field() ?>
  <div class="form-row form-row-2">
    <div class="form-group"><label class="form-label" for="full_name">Your name</label><input class="form-control" id="full_name" name="full_name" value="<?= e($user['full_name']) ?>" required></div>
    <div class="form-group"><label class="form-label" for="name">Business name</label><input class="form-control" id="name" name="name" value="<?= e($org['name'] ?? '') ?>" required></div>
  </div>
  <div class="form-row form-row-2">
    <div class="form-group"><label class="form-label" for="contact_person">Contact person</label><input class="form-control" id="contact_person" name="contact_person" value="<?= e($org['contact_person'] ?? '') ?>" required></div>
    <div class="form-group"><label class="form-label" for="contact_phone">Phone</label><input class="form-control" id="contact_phone" name="contact_phone" value="<?= e($org['contact_phone'] ?? '') ?>"></div>
  </div>
  <div class="form-group"><label class="form-label" for="address_line">Address</label><input class="form-control" id="address_line" name="address_line" value="<?= e($org['address_line'] ?? '') ?>"></div>
  <div class="form-row form-row-3">
    <div class="form-group"><label class="form-label" for="town">Town</label><input class="form-control" id="town" name="town" value="<?= e($org['town'] ?? '') ?>" required></div>
    <div class="form-group"><label class="form-label" for="district">District</label><input class="form-control" id="district" name="district" value="<?= e($org['district'] ?? '') ?>" required></div>
    <div class="form-group"><label class="form-label" for="state">State</label><input class="form-control" id="state" name="state" value="<?= e($org['state'] ?? '') ?>" required></div>
  </div>
  <div class="form-group"><label class="form-label" for="registration_details">Registration details</label><input class="form-control" id="registration_details" name="registration_details" value="<?= e($org['registration_details'] ?? '') ?>"></div>
  <div class="form-group"><label class="form-label" for="request_message">Message to admin (optional)</label><textarea class="form-textarea" id="request_message" name="request_message" rows="2" placeholder="Why do you need this change?"></textarea></div>
  <button class="btn btn-primary" type="submit">Request profile change</button>
</form>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
