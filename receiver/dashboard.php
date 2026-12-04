<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('receiver');
$org = user_organization((int)$user['id']);
$uid = (int)$user['id'];
$available = 0;
try { $available = (int)db()->query("SELECT COUNT(*) FROM food_listings fl JOIN organizations o ON o.id = fl.organization_id WHERE fl.status='available' AND fl.collection_deadline > NOW() AND o.verification_status='verified'")->fetchColumn(); } catch (Throwable $e) {}
$mine = [
  'requests' => (int)db()->query("SELECT COUNT(*) FROM food_requests WHERE receiver_user_id=$uid")->fetchColumn(),
  'accepted' => (int)db()->query("SELECT COUNT(*) FROM food_requests WHERE receiver_user_id=$uid AND status='accepted'")->fetchColumn(),
  'collected' => (int)db()->query("SELECT COUNT(*) FROM collection_records WHERE receiver_user_id=$uid AND status='confirmed'")->fetchColumn(),
];
$notifs = user_notifications($uid, 8);
$pageTitle = 'Receiver Dashboard — FoodLink';

$navItems = [
    'dashboard' => ['receiver/dashboard.php', 'Overview'],
    'browse' => ['receiver/browse-food.php', 'Browse meals'],
    'requests' => ['receiver/my-requests.php', 'My requests'],
    'collections' => ['receiver/collections.php', 'Collections'],
    'profile' => ['receiver/profile.php', 'Organization profile'],
];

$activeNav = 'dashboard';
$dashTitle = 'Receiver overview';
$dashSubtitle = ($org['name'] ?? 'Organization') . ' · ' . status_label($org['verification_status'] ?? 'pending');
$dashActions = '<a class="btn btn-primary" href="' . e(url('receiver/browse-food.php')) . '">Browse meals</a>';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>
<div class="metric-grid">
  <div class="metric"><div class="metric-value"><?= (int)$available ?></div><div class="metric-label">Available meals</div></div>
  <div class="metric"><div class="metric-value"><?= (int)$mine['requests'] ?></div><div class="metric-label">My requests</div></div>
  <div class="metric"><div class="metric-value"><?= (int)$mine['accepted'] ?></div><div class="metric-label">Accepted</div></div>
  <div class="metric"><div class="metric-value"><?= (int)$mine['collected'] ?></div><div class="metric-label">Completed collections</div></div>
</div>
<div class="dash-card" style="margin-top:1.25rem;">
  <h2>Notifications</h2>
  <?php if (!$notifs): ?><div class="empty-state"><h3>No notifications</h3></div>
  <?php else: ?><ul class="activity-list"><?php foreach ($notifs as $n): ?>
    <li><span><?= e($n['title']) ?><?= $n['is_read'] ? '' : ' · unread' ?></span><time><?= e(format_datetime($n['created_at'])) ?></time></li>
  <?php endforeach; ?></ul>
  <form method="post" action="<?= e(url('actions/mark-notifications.php')) ?>"><?= csrf_field() ?><input type="hidden" name="all" value="1"><input type="hidden" name="redirect" value="receiver/dashboard.php"><button class="btn btn-sm btn-outline" type="submit">Mark all read</button></form>
  <?php endif; ?>
</div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
