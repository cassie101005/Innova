</div><!-- /.app-wrapper -->

<!-- Toast Container -->
<div class="toast-container" id="toast-container" aria-live="polite"></div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<!-- App Scripts -->
<script src="<?= APP_URL ?>/assets/js/app.js"></script>

<?php if ($page === 'dashboard'): ?>
    <script src="<?= APP_URL ?>/assets/js/dashboard.js"></script>
<?php elseif ($page === 'ventas'): ?>
    <script src="<?= APP_URL ?>/assets/js/pos.js"></script>
<?php elseif ($page === 'ia'): ?>
    <script src="<?= APP_URL ?>/assets/js/ia-chat.js"></script>
<?php endif; ?>
</body>

</html>