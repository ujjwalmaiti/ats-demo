<?php
/**
 * Footer Layout
 */
?>
</div><!-- .page-content -->
</div><!-- .main-content -->
</div><!-- .app-wrapper -->

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<!-- Main JS -->
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<?php if (isset($GLOBALS['extra_js'])): ?>
    <script><?= $GLOBALS['extra_js'] ?></script>
<?php endif; ?>
</body>

</html>