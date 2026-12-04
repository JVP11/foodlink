</main>
  <footer class="site-footer">
    <div class="container footer-grid">
      <div>
        <div class="footer-brand">Food<span>Link</span></div>
        <p>Good food should find its way. A surplus lunch and dinner redistribution platform starting in Kothamangalam, Kerala.</p>
      </div>
      <div>
        <h3>Explore</h3>
        <ul>
          <li><a href="<?= e(url('available-food.php')) ?>">Available food</a></li>
          <li><a href="<?= e(url('directory.php')) ?>">Local directory &amp; map</a></li>
          <li><a href="<?= e(url('how-it-works.php')) ?>">How it works</a></li>
          <li><a href="<?= e(url('faq.php')) ?>">FAQ</a></li>
          <li><a href="<?= e(url('partners.php')) ?>">Partners</a></li>
        </ul>
      </div>
      <div>
        <h3>Participate</h3>
        <ul>
          <li><a href="<?= e(url('for-providers.php')) ?>">For providers</a></li>
          <li><a href="<?= e(url('for-receivers.php')) ?>">For receivers</a></li>
          <li><a href="<?= e(url('pricing.php')) ?>">Pricing</a></li>
          <li><a href="<?= e(url('contact.php')) ?>">Contact</a></li>
        </ul>
      </div>
      <div>
        <h3>Trust</h3>
        <ul>
          <li><a href="<?= e(url('food-safety.php')) ?>">Food safety</a></li>
          <li><a href="<?= e(url('privacy.php')) ?>">Privacy</a></li>
          <li><a href="<?= e(url('terms.php')) ?>">Terms</a></li>
          <li><a href="<?= e(url('about.php')) ?>">About</a></li>
        </ul>
      </div>
    </div>
    <div class="container footer-bottom">
      <span>&copy; <?= date('Y') ?> FoodLink. Built for responsible food redistribution.</span>
      <span>Starting in Kothamangalam, Ernakulam, Kerala</span>
    </div>
  </footer>
  <div class="toast-stack" data-toast-stack aria-live="polite"></div>
  <script src="<?= e(asset('js/main.js')) ?>?v=hotel1" defer></script>
  <script src="<?= e(asset('js/listings.js')) ?>?v=hotel1" defer></script>
  <script src="<?= e(asset('js/dashboard.js')) ?>?v=hotel1" defer></script>
</body>
</html>
