<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('admin');
$pageTitle = 'Subscription plans' . ' — FoodLink Admin';

$navItems = admin_nav_items();

$activeNav = 'subscriptions';
$dashTitle = 'Subscription plans';
$dashSubtitle = 'Approve subscription enquiries and view plans';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>

<?php
$plans = db()->query('SELECT * FROM subscription_plans ORDER BY price_monthly')->fetchAll();
$subs = db()->query('SELECT bs.*, o.name AS org_name, sp.name AS plan_name FROM business_subscriptions bs JOIN organizations o ON o.id=bs.organization_id JOIN subscription_plans sp ON sp.id=bs.plan_id ORDER BY FIELD(bs.status,"enquiry","active","cancelled","expired"), bs.created_at DESC')->fetchAll();
?>
<div class="dash-card"><h2>Plans</h2><div class="table-wrap"><table class="data-table"><thead><tr><th>Code</th><th>Name</th><th>Monthly</th><th>Active</th></tr></thead><tbody>
<?php foreach ($plans as $p): ?><tr><td><?= e($p['code']) ?></td><td><?= e($p['name']) ?></td><td><?= e(format_money($p['price_monthly'])) ?></td><td><?= $p['is_active']?'Yes':'No' ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<div class="dash-card"><h2>Subscription requests / records</h2>
<?php if (!$subs): ?><div class="empty-state"><h3>No subscription records yet</h3><p>When a business requests a plan, Approve it here.</p></div>
<?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Organization</th><th>Plan</th><th>Status</th><th>Approve / actions</th></tr></thead><tbody>
<?php foreach ($subs as $s): ?><tr>
  <td><?= e($s['org_name']) ?></td>
  <td><?= e($s['plan_name']) ?></td>
  <td><span class="status-pill <?= e(status_class($s['status'])) ?>"><?= e(status_label($s['status'])) ?></span></td>
  <td>
    <form method="post" action="<?= e(url('actions/admin-subscription.php')) ?>" style="display:flex;gap:.35rem;flex-wrap:wrap;">
      <?= csrf_field() ?>
      <input type="hidden" name="subscription_id" value="<?= (int)$s['id'] ?>">
      <?php if ($s['status'] !== 'active'): ?>
        <button class="btn btn-sm btn-primary" type="submit" name="decision" value="approve">Approve</button>
      <?php endif; ?>
      <?php if ($s['status'] !== 'cancelled'): ?>
        <button class="btn btn-sm" type="submit" name="decision" value="cancel">Cancel</button>
      <?php endif; ?>
      <?php if ($s['status'] === 'cancelled' || $s['status'] === 'expired'): ?>
        <button class="btn btn-sm" type="submit" name="decision" value="enquiry">Back to enquiry</button>
      <?php endif; ?>
    </form>
  </td>
</tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>

</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
