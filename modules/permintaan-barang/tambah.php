<?php
$today = date('Y-m-d');
$kode_permintaan = function_exists('generate_kode') ? generate_kode('PRF', 'permintaan_barang', 'kode_permintaan') : 'PRF-' . date('Ymd') . '-' . sprintf('%03d', mt_rand(1, 999));

$sql_barang = "SELECT id, kode_barang, nama_barang, stok FROM barang WHERE stok >= 0 ORDER BY nama_barang";
$res_barang = mysqli_query($conn, $sql_barang);
?>

<?php show_flash(); ?>

<div class="row form-card-wrap"><div class="col-12 px-0"><div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-hand-holding mr-2"></i>Buat Permintaan Barang</h6>
        <a href="<?= BASE_URL ?>/modules/permintaan-barang/index" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i>Kembali
        </a>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/process/permintaan-barang/tambah" novalidate>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Kode Permintaan</label>
                        <input type="text" name="kode_permintaan" class="form-control form-control-sm" value="<?= htmlspecialchars($kode_permintaan) ?>" readonly>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Tanggal Permintaan <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_permintaan" class="form-control form-control-sm" value="<?= $today ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Barang <span class="text-danger">*</span></label>
                        <select name="id_barang" class="form-control form-control-sm select2" id="id_barang_permintaan" required>
                            <option value="">-- Pilih Barang --</option>
                            <?php while ($brg = mysqli_fetch_assoc($res_barang)): ?>
                                <option value="<?= $brg['id'] ?>" data-stok="<?= $brg['stok'] ?>">
                                    <?= htmlspecialchars($brg['kode_barang']) ?> - <?= htmlspecialchars($brg['nama_barang']) ?>
                                    (Stok: <?= (int)$brg['stok'] ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small id="info_stok_permintaan" class="text-muted d-block mt-1">Pilih barang untuk melihat ketersediaan stok saat ini.</small>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Jumlah Permintaan <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah_permintaan" class="form-control form-control-sm" min="1" value="1" id="jumlah_permintaan_input" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Tujuan / Keperluan</label>
                        <input type="text" name="tujuan" class="form-control form-control-sm" placeholder="Lokasi / Area tujuan / Keperluan barang">
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Keterangan Tambahan</label>
                        <textarea name="keterangan" rows="3" class="form-control form-control-sm" placeholder="Keterangan lain yang perlu disampaikan (opsional)"></textarea>
                    </div>
                </div>
            </div>

            <div class="alert alert-info py-2 px-3 small">
                <i class="fas fa-info-circle mr-1"></i>
                Permintaan akan diajukan dengan status <b>Pending</b>. SPL akan melakukan validasi (Disetujui / Ditolak) sebelum stok keluar.
            </div>

            <div class="form-group mt-3">
                <a href="<?= BASE_URL ?>/modules/permintaan-barang/index" class="btn btn-secondary btn-sm">
                    <i class="fas fa-times mr-1"></i>Batal
                </a>
                <button type="submit" name="simpan" class="btn btn-primary btn-sm">
                    <i class="fas fa-paper-plane mr-1"></i>Ajukan Permintaan
                </button>
            </div>
        </form>
    </div>
</div></div>
</div>

<script>
(function(){
    var sel = document.getElementById('id_barang_permintaan');
    var info = document.getElementById('info_stok_permintaan');
    var jml = document.getElementById('jumlah_permintaan_input');
    if (!sel) return;
    sel.addEventListener('change', function(){
        var opt = sel.options[sel.selectedIndex];
        if (opt && opt.value) {
            var stok = parseInt(opt.getAttribute('data-stok') || '0');
            var cls = stok <= 0 ? 'danger' : (stok <= 5 ? 'warning' : 'success');
            info.innerHTML = '<span class="text-' + cls + ' font-weight-bold">Stok tersedia: ' + stok.toLocaleString('id-ID') + '</span>';
            if (jml) jml.max = Math.max(1, stok + 50);
        } else {
            info.textContent = 'Pilih barang untuk melihat ketersediaan stok saat ini.';
            if (jml) jml.removeAttribute('max');
        }
    });
})();
</script>
