<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Change requests — FoodLink Admin';
$navItems = admin_nav_items();
$activeNav = 'change_requests';
$dashTitle = 'Change requests';
$dashSubtitle = 'Approve or reject user data submissions and change requests';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';

$filter = str_clean($_GET['status'] ?? 'pending', 20);
if (!in_array($filter, ['pending', 'approved', 'rejected', 'cancelled', 'all'], true)) {
    $filter = 'pending';
}

$sql = 'SELECT dcr.*, u.full_name AS submitter_name, u.email AS submitter_email, u.role AS submitter_role,
               o.name AS organization_name
        FROM data_change_requests dcr
        JOIN users u ON u.id = dcr.submitted_by
        LEFT JOIN organizations o ON o.id = dcr.organization_id';
$params = [];
if ($filter !== 'all') {
    $sql .= ' WHERE dcr.status = ?';
    $params[] = $filter;
}
$sql .= ' ORDER BY FIELD(dcr.status, \'pending\', \'approved\', \'rejected\', \'cancelled\'), dcr.created_at DESC LIMIT 200';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$pendingCount = (int) db()->query("SELECT COUNT(*) FROM data_change_requests WHERE status='pending'")->fetchColumn();
?>

<div class="alert alert-info" style="margin-bottom:1rem;">
  Users can submit data and request changes. Only admins can approve, edit, or delete live records.
  <strong><?= $pendingCount ?></strong> pending right now.
</div>

<div class="dash-card" style="margin-bottom:1rem;">
  <form method="get" class="form-row" style="align-items:end;gap:1rem;">
    <div class="form-group" style="margin:0;">
      <label class="form-label" for="status">Filter</label>
      <select class="form-select" id="status" name="status">
        <?php foreach (['pending','approved','rejected','cancelled','all'] as $opt): ?>
          <option value="<?= e($opt) ?>" <?= $filter === $opt ? 'selected' : '' ?>><?= e(status_label($opt)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn-dark btn-sm" type="submit">Apply</button>
  </form>
</div>

<?php if (!$rows): ?>
  <div class="dash-card"><p>No <?= e($filter === 'all' ? '' : $filter . ' ') ?>change requests found.</p></div>
<?php endif; ?>

<?php foreach ($rows as $r):
  $payload = json_decode((string) $r['payload_json'], true) ?: [];
  $previous = json_decode((string) ($r['previous_json'] ?? ''), true) ?: [];
?>
<div class="dash-card" style="margin-bottom:1rem;">
  <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:.75rem;">
    <div>
      <h2 style="margin:0 0 .35rem;"><?= e(status_label($r['request_type'])) ?></h2>
      <p style="margin:0;color:var(--muted,#666);">
        #<?= (int)$r['id'] ?> · <?= e($r['submitter_name']) ?> (<?= e($r['submitter_email']) ?>) ·
        <?= e($r['organization_name'] ?? 'No org') ?> ·
        <?= e(format_datetime($r['created_at'])) ?>
      </p>
    </div>
    <span class="status-pill <?= e(status_class($r['status'])) ?>"><?= e(status_label($r['status'])) ?></span>
  </div>

  <?php if (!empty($r['user_message'])): ?>
    <p><strong>User message:</strong> <?= e($r['user_message']) ?></p>
  <?php endif; ?>

  <div class="table-wrap" style="margin:.75rem 0;">
    <table class="data-table">
      <thead><tr><th>Field</th><th>Current / previous</th><th>Requested</th></tr></thead>
      <tbody>
      <?php
      $keys = array_unique(array_merge(array_keys($previous), array_keys($payload)));
      foreach ($keys as $key):
        if (in_array($key, ['publish'], true)) continue;
        $old = $previous[$key] ?? '—';
        $new = $payload[$key] ?? '—';
        if (is_array($old)) $old = json_encode($old);
        if (is_array($new)) $new = json_encode($new);
      ?>
        <tr>
          <td><?= e(status_label((string)$key)) ?></td>
          <td><?= e((string)$old) ?></td>
          <td><?= e((string)$new) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($r['status'] === 'pending'): ?>
  <form method="post" action="<?= e(url('actions/admin-change-request.php')) ?>" style="display:grid;gap:.75rem;">
    <?= csrf_field() ?>
    <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
    <div class="form-group" style="margin:0;">
      <label class="form-label" for="admin_notes_<?= (int)$r['id'] ?>">Admin note (sent to user on reject/approve)</label>
      <textarea class="form-textarea" id="admin_notes_<?= (int)$r['id'] ?>" name="admin_notes" rows="2" placeholder="Optional message for the user"></textarea>
    </div>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
      <button class="btn btn-primary" type="submit" name="decision" value="approve">Approve &amp; apply</button>
      <button class="btn btn-dark" type="submit" name="decision" value="reject">Reject</button>
      <?php if ($r['entity_type'] === 'food_listing' && $r['entity_id']): ?>
        <a class="btn btn-sm" href="<?= e(url('admin/edit-listing.php?id=' . (int)$r['entity_id'])) ?>">Edit listing directly</a>
      <?php endif; ?>
    </div>
  </form>
  <?php elseif (!empty($r['admin_notes'])): ?>
    <p><strong>Admin notes:</strong> <?= e($r['admin_notes']) ?></p>
  <?php endif; ?>
</div>
<?php endforeach; ?>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
