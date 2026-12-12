</main>

<footer class="kaki">
    <?= APP_NAMA ?> &mdash; <?= APP_METODE ?><br>
    Program Studi Teknik Informatika, Sekolah Tinggi Teknologi Wastukancana Purwakarta
</footer>
</div>

<script src="../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="../assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<?php if (!empty($pakaiGrafik)): ?>
<script src="../assets/vendor/chartjs/chart.umd.min.js"></script>
<?php endif; ?>
<script src="../assets/app.js?v=<?= filemtime(__DIR__ . '/../assets/app.js') ?>"></script>
</body>
</html>
