<?php
/** @var array $user */
/** @var string $dashTitle */
/** @var string $dashSubtitle */
/** @var array $navItems */
/** @var string $activeNav */

function dash_nav_link(string $href, string $label, string $activeNav, string $key): string
{
    $cls = $activeNav === $key ? ' is-active' : '';
    return '<li><a class="' . trim($cls) . '" href="' . e(url($href)) . '">' . e($label) . '</a></li>';
}
?>
<div class="dash-shell">
  <aside class="dash-sidebar">
    <h2><?= e(ucfirst($user['role'])) ?> panel</h2>
    <ul class="dash-nav">
      <?php foreach ($navItems as $key => $item): ?>
        <?= dash_nav_link($item[0], $item[1], $activeNav, $key) ?>
      <?php endforeach; ?>
    </ul>
  </aside>
  <div class="dash-main">
    <div class="dash-header">
      <div>
        <h1><?= e($dashTitle) ?></h1>
        <p><?= e($dashSubtitle ?? '') ?></p>
      </div>
      <?php if (!empty($dashActions)): ?>
        <div class="cta-row"><?= $dashActions ?></div>
      <?php endif; ?>
    </div>
