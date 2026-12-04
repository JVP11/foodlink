<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Database viewer — FoodLink Admin';
$navItems = admin_nav_items();
$activeNav = 'database';
$dashTitle = 'Local database viewer';
$dashSubtitle = 'Browse FoodLink tables in XAMPP without phpMyAdmin';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';

$allowed = [
    'directory_businesses' => 'Directory businesses',
    'directory_localities' => 'Directory localities',
    'users' => 'Users',
    'organizations' => 'Organizations',
    'food_listings' => 'Food listings',
    'food_requests' => 'Food requests',
    'data_change_requests' => 'Change requests',
    'data_entries' => 'Data entries',
    'sponsorship_enquiries' => 'Sponsorship enquiries',
    'sponsorship_records' => 'Sponsorship payment records',
    'business_enquiries' => 'Business enquiries',
    'audit_logs' => 'Audit logs',
];

$table = str_clean($_GET['table'] ?? 'directory_businesses', 60);
if (!isset($allowed[$table])) {
    $table = 'directory_businesses';
}

$tables = [];
try {
    foreach (db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM) as $row) {
        $tables[] = $row[0];
    }
} catch (Throwable $e) {
    $tables = [];
}

$rows = [];
$error = null;
try {
    $stmt = db()->query('SELECT * FROM `' . str_replace('`', '``', $table) . '` ORDER BY 1 DESC LIMIT 200');
    $rows = $stmt->fetchAll();
} catch (Throwable $e) {
    $error = $e->getMessage();
}
$count = 0;
try {
    $count = (int) db()->query('SELECT COUNT(*) FROM `' . str_replace('`', '``', $table) . '`')->fetchColumn();
} catch (Throwable $e) {
}
?>

<div class="alert alert-info" style="margin-bottom:1rem;">
  Connected to XAMPP MySQL database <strong>foodlink</strong>.
  Showing <strong><?= e($allowed[$table]) ?></strong> (<?= $count ?> rows).
  <?php if ($table === 'directory_businesses'): ?>
    This is the Kothamangalam directory data.
  <?php endif; ?>
</div>

<div class="dash-card" style="margin-bottom:1rem;">
  <form method="get" class="form-row" style="align-items:end;gap:1rem;">
    <div class="form-group" style="margin:0;min-width:240px;">
      <label class="form-label" for="table">Table</label>
      <select class="form-select" id="table" name="table">
        <?php foreach ($allowed as $key => $label): ?>
          <option value="<?= e($key) ?>" <?= $table === $key ? 'selected' : '' ?>><?= e($label) ?> (<?= e($key) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn-dark btn-sm" type="submit">View</button>
  </form>
  <p class="form-hint" style="margin-top:.75rem;">All tables in DB: <?= e(implode(', ', $tables)) ?></p>
</div>

<?php if ($error): ?>
  <div class="alert alert-error"><?= e($error) ?></div>
<?php elseif (!$rows): ?>
  <div class="dash-card"><p>No rows in this table yet.</p></div>
<?php else: ?>
  <div class="dash-card"><div class="table-wrap"><table class="data-table">
    <thead><tr>
      <?php foreach (array_keys($rows[0]) as $col): ?>
        <th><?= e((string) $col) ?></th>
      <?php endforeach; ?>
    </tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <?php foreach ($r as $val): ?>
            <td><?= e($val === null ? 'NULL' : (is_scalar($val) ? (string) $val : json_encode($val))) ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div></div>
<?php endif; ?>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
