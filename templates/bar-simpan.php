<?php
/**
 * Tombol Batal dan Simpan pada mode edit (Kriteria, Karyawan, Penilaian).
 * Hanya tampil setelah tombol Edit diklik. Butuh: $teksSimpan.
 */
?>
<div class="bar-simpan no-cetak" data-saat="edit">
    <span class="info-ubah" aria-live="polite">Belum ada perubahan</span>
    <div class="tombol">
        <button type="button" class="btn btn-light border" data-batal-edit><i class="bi bi-x-lg me-1"></i>Batal</button>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i><?= $teksSimpan ?></button>
    </div>
</div>
