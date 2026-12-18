<?php
/**
 * Footer Bersama — Portal PPDB Online
 * SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

$basePath = isset($basePath) && is_string($basePath) ? $basePath : '';
?>
    </div>
  </main>

  <footer class="footer-cendekia mt-auto py-4">
    <div class="container">
      <div class="row align-items-center gy-2">
        <div class="col-md-7">
          <div class="fw-semibold text-white">SMK Cendekia Teknologi Surabaya</div>
          <small class="footer-muted">
            Portal Penerimaan Peserta Didik Baru (PPDB) Online &middot; Sistem Multi-User &amp; RBAC (RPL, TKJ, DKV, SIJA)
          </small>
        </div>
        <div class="col-md-5 text-md-end">
          <small class="footer-muted">
            Dikembangkan oleh <span class="text-white fw-medium">Radhit Akriandra</span>
            (<span class="font-mono-code">5025251084</span>)
          </small>
        </div>
      </div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  <script>
    // Aktivasi validasi Bootstrap 5 di sisi klien untuk seluruh form dengan kelas .needs-validation
    (() => {
      'use strict';
      const forms = document.querySelectorAll('.needs-validation');
      Array.from(forms).forEach((form) => {
        form.addEventListener('submit', (event) => {
          if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
          }
          form.classList.add('was-validated');
        }, false);
      });
    })();
  </script>
  <?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
    <?php foreach ($extraScripts as $scriptSrc): ?>
      <script src="<?= e($basePath . (string) $scriptSrc) ?>"></script>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>
