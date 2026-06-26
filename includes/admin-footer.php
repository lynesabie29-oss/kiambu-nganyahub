  </div><!-- end main content wrapper -->
</div><!-- end admin-layout -->

<div class="toast-container" id="toast-container"></div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<script>
// Show sidebar toggle on mobile
if (window.innerWidth <= 1024) {
  document.getElementById('sidebarToggle').style.display = 'block';
}
</script>
</body>
</html>
