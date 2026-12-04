<?php
/** @var string $pageTitle */
/** @var string $pageDescription */
/** @var string $bodyClass */
$pageTitle = $pageTitle ?? (app_config()['app_name'] ?? 'FoodLink');
$pageDescription = $pageDescription ?? 'FoodLink connects surplus lunch and dinner with organizations and people who need meals.';
$bodyClass = $bodyClass ?? '';
$currentUser = current_user();
$currentPath = basename($_SERVER['PHP_SELF'] ?? '');
$unread = $currentUser ? unread_notification_count((int) $currentUser['id']) : 0;

function nav_current(string $file): string
{
    global $currentPath;
    return $currentPath === $file ? ' aria-current="page"' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($pageDescription) ?>">
  <meta name="theme-color" content="#0A2540">
  <meta name="application-name" content="FoodLink">
  <meta property="og:site_name" content="FoodLink">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($pageDescription) ?>">
  <meta property="og:type" content="website">
  <meta property="og:url" content="<?= e(url($currentPath ?: 'index.php')) ?>">
  <meta property="og:image" content="<?= e(asset('images/icons/logo-mark.svg')) ?>">
  <meta name="twitter:card" content="summary">
  <link rel="canonical" href="<?= e(url($currentPath ?: 'index.php')) ?>">
  <link rel="icon" href="<?= e(asset('images/icons/logo-mark.svg')) ?>" type="image/svg+xml">
  <link rel="apple-touch-icon" href="<?= e(asset('images/icons/logo-mark.svg')) ?>">
  <link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/variables.css')) ?>?v=hotel2">
  <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>?v=hotel2">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>?v=hotel2">
  <link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>?v=hotel2">
  <link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>?v=hotel2">
  <?= $extraHead ?? '' ?>
</head>
<body class="<?= e($bodyClass) ?>">
  <a class="sr-only" href="#main">Skip to content</a>
  <header class="site-header">
    <div class="container nav-inner">
      <a class="brand" href="<?= e(url('index.php')) ?>">
        <img class="brand-logo" src="<?= e(asset('images/icons/logo-mark.svg')) ?>" alt="" width="28" height="28">
        Food<span>Link</span>
      </a>
      <nav aria-label="Primary">
        <ul class="nav-links">
          <li><a href="<?= e(url('available-food.php')) ?>"<?= nav_current('available-food.php') ?>>Available Food</a></li>
          <li><a href="<?= e(url('directory.php')) ?>"<?= nav_current('directory.php') ?>>Directory</a></li>
          <li><a href="<?= e(url('how-it-works.php')) ?>"<?= nav_current('how-it-works.php') ?>>How It Works</a></li>
          <li><a href="<?= e(url('for-providers.php')) ?>"<?= nav_current('for-providers.php') ?>>Providers</a></li>
          <li><a href="<?= e(url('for-receivers.php')) ?>"<?= nav_current('for-receivers.php') ?>>Receivers</a></li>
          <li><a href="<?= e(url('pricing.php')) ?>"<?= nav_current('pricing.php') ?>>Pricing</a></li>
        </ul>
      </nav>
      <div class="nav-actions">
        <?php if ($currentUser): ?>
          <a class="btn btn-secondary" href="<?= e(url(dashboard_for_role($currentUser['role']))) ?>">
            Dashboard<?= $unread ? ' <span class="notif-dot">' . (int) $unread . '</span>' : '' ?>
          </a>
          <a class="btn btn-primary" href="<?= e(url('logout.php')) ?>">Log out</a>
        <?php else: ?>
          <a class="btn btn-secondary" href="<?= e(url('login.php')) ?>">Log in</a>
          <a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Get started</a>
        <?php endif; ?>
      </div>
      <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="mobile-nav" data-nav-toggle>
        <span aria-hidden="true"></span>
        <span class="sr-only">Menu</span>
      </button>
    </div>
    <div class="container mobile-nav" id="mobile-nav" data-mobile-nav>
      <a href="<?= e(url('available-food.php')) ?>">Available Food</a>
      <a href="<?= e(url('directory.php')) ?>">Directory &amp; Map</a>
      <a href="<?= e(url('how-it-works.php')) ?>">How It Works</a>
      <a href="<?= e(url('for-providers.php')) ?>">Providers</a>
      <a href="<?= e(url('for-receivers.php')) ?>">Receivers</a>
      <a href="<?= e(url('pricing.php')) ?>">Pricing</a>
      <a href="<?= e(url('about.php')) ?>">About</a>
      <a href="<?= e(url('contact.php')) ?>">Contact</a>
      <?php if ($currentUser): ?>
        <a class="btn btn-primary" href="<?= e(url(dashboard_for_role($currentUser['role']))) ?>">Dashboard</a>
        <a class="btn btn-secondary" href="<?= e(url('logout.php')) ?>">Log out</a>
      <?php else: ?>
        <a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Get started</a>
        <a class="btn btn-secondary" href="<?= e(url('login.php')) ?>">Log in</a>
      <?php endif; ?>
    </div>
  </header>
  <main id="main">
    <?php foreach (get_flashes() as $flash): ?>
      <div class="container" style="padding-top:1rem;">
        <div class="alert alert-<?= e($flash['type'] === 'error' ? 'error' : ($flash['type'] === 'success' ? 'success' : 'info')) ?>" role="status" data-auto-dismiss>
          <?= e($flash['message']) ?>
        </div>
      </div>
    <?php endforeach; ?>
