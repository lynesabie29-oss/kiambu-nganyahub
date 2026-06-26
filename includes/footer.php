<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-brand neon-text">NganyaHub Kiambu</div>
        <p class="footer-desc">The ultimate fan platform for Kiambu Nganyas. Track, follow, and connect with your favourite matatus.</p>
      </div>
      <div>
        <div class="footer-heading">Nganyas</div>
        <div class="footer-links">
          <a href="<?= BASE_URL ?>/pages/nganya.php?slug=b613">B613</a>
          <a href="<?= BASE_URL ?>/pages/nganya.php?slug=delirium">Delirium</a>
          <a href="<?= BASE_URL ?>/pages/nganya.php?slug=dethrone">Dethrone</a>
        </div>
      </div>
      <div>
        <div class="footer-heading">Platform</div>
        <div class="footer-links">
          <a href="<?= BASE_URL ?>/pages/feed.php">Community Feed</a>
          <a href="<?= BASE_URL ?>/pages/events.php">Events</a>
          <a href="<?= BASE_URL ?>/pages/news.php">News</a>
          <a href="<?= BASE_URL ?>/pages/tracking.php">Live Tracking</a>
          <a href="<?= BASE_URL ?>/pages/leaderboard.php">Leaderboard</a>
        </div>
      </div>
      <div>
        <div class="footer-heading">Account</div>
        <div class="footer-links">
          <a href="<?= BASE_URL ?>/auth/register.php">Register</a>
          <a href="<?= BASE_URL ?>/auth/login.php">Login</a>
          <a href="<?= BASE_URL ?>/pages/profile.php">My Profile</a>
        </div>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= date('Y') ?> NganyaHub Kenya. All rights reserved.</span>
      <span>Built with ❤️ for Kiambu Nganya fans</span>
    </div>
  </div>
</footer>

<div class="toast-container" id="toast-container"></div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
