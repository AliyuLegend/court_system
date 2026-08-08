<?php if (is_logged_in()): ?>
</div><!-- end page-wrapper -->
<?php endif; ?>

<footer class="main-footer mt-auto">
  <div class="container-fluid px-4">
    <div class="row align-items-center">
      <div class="col-md-6">
        <span class="footer-brand"><i class="fas fa-balance-scale me-2"></i><?= COURT_NAME ?></span>
        <span class="footer-text ms-3">Online Court Proceeding Filing System</span>
      </div>
      <div class="col-md-6 text-md-end">
        <span class="footer-text">&copy; <?= date('Y') ?> Magistrate Court Lafia, Nasarawa State, Nigeria</span>
      </div>
    </div>
  </div>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
