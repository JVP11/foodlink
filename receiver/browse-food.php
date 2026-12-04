<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role('receiver');
$result = search_listings([
  'q' => str_clean($_GET['q'] ?? '', 100),
  'meal_category' => str_clean($_GET['meal_category'] ?? '', 20),
  'town' => str_clean($_GET['town'] ?? '', 100),
], max(1,(int)($_GET['page'] ?? 1)), 9);
$pageTitle = 'Browse Meals — FoodLink';

$navItems = [
    'dashboard' => ['receiver/dashboard.php', 'Overview'],
    'browse' => ['receiver/browse-food.php', 'Browse meals'],
    'requests' => ['receiver/my-requests.php', 'My requests'],
    'collections' => ['receiver/collections.php', 'Collections'],
    'profile' => ['receiver/profile.php', 'Organization profile'],
];

$activeNav = 'browse';
$dashTitle = 'Browse available meals';
$dashSubtitle = 'Only verified, open listings are shown.';
$dashActions = '';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dashboard-layout.php';
?>
<form class="filters" method="get">
  <div class="form-group" style="margin:0;"><label class="form-label" for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e($_GET['q'] ?? '') ?>"></div>
  <div class="form-group" style="margin:0;"><label class="form-label" for="meal_category">Meal</label>
    <select class="form-select" id="meal_category" name="meal_category"><option value="">All</option><option value="lunch">Lunch</option><option value="dinner">Dinner</option></select>
  </div>
  <div class="form-group" style="margin:0;"><label class="form-label" for="town">Town</label><input class="form-control" id="town" name="town" value="<?= e($_GET['town'] ?? '') ?>"></div>
  <button class="btn btn-dark" type="submit">Filter</button>
</form>
<?php if (!$result['items']): ?><div class="empty-state"><h3>No meals available</h3></div>
<?php else: ?><div class="food-list"><?php foreach ($result['items'] as $item): ?>
  <a class="food-item" href="<?= e(url('food-details.php?id='.(int)$item['id'])) ?>">
    <div class="food-media"><?php if ($item['photo_path']): ?><img src="<?= e(upload_url($item['photo_path'])) ?>" alt="" loading="lazy"><?php endif; ?></div>
    <div class="food-body"><h3><?= e($item['title']) ?></h3><p><?= (int)$item['available_portions'] ?> portions · <?= e($item['town']) ?></p>
      <div class="food-meta"><span class="badge badge-lime"><?= e(ucfirst($item['meal_category'])) ?></span><span>Until <?= e(format_datetime($item['collection_deadline'])) ?></span></div>
    </div>
  </a>
<?php endforeach; ?></div><?= render_pagination($result['pagination'], url('receiver/browse-food.php')) ?><?php endif; ?>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
