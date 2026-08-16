<?php
$today = date('Y-m-d');
$kode_transaksi = function_exists('generate_kode') ? generate_kode('BM', 'transaksi_masuk', 'kode_transaksi') : 'BM-' . date('Ymd') . '-' . sprintf('%03d', mt_rand(1, 999));

$sql_supplier = "SELECT id, kode_supplier, nama_supplier FROM supplier ORDER BY nama_supplier";
$res_supplier = mysqli_query($conn, $sql_supplier);

$sql_barang = "SELECT id, kode_barang, nama_barang, satuan, stok FROM barang ORDER BY nama_barang";
$res_barang = mysqli_query($conn, $sql_barang);
?>

<?php show_flash(); ?>

<div class="row form-card-wrap"><div class="col-12 px-0"><div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-plus-circle mr-2"></i>Tambah Transaksi Barang Masuk</h6>
        <a href="<?= BASE_URL ?>/modules/transaksi-masuk/index" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i>Kembali
        </a>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/process/transaksi-masuk/tambah">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Kode Transaksi</label>
                        <input type="text" name="kode_transaksi" class="form-control form-control-sm" value="<?= htmlspecialchars($kode_transaksi) ?>" readonly>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Tanggal Masuk <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_masuk" class="form-control form-control-sm" value="<?= $today ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Supplier</label>
                        <select name="id_supplier" class="form-control form-control-sm select2">
                            <option value="">-- Pilih Supplier (Opsional) --</option>
                            <?php while ($sup = mysqli_fetch_assoc($res_supplier)): ?>
                                <option value="<?= $sup['id'] ?>">
                                    <?= htmlspecialchars($sup['kode_supplier']) ?> - <?= htmlspecialchars($sup['nama_supplier']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Barang <span class="text-danger">*</span></label>
                        <select name="id_barang" class="form-control form-control-sm select2" id="id_barang_masuk" required>
                            <option value="">-- Pilih Barang --</option>
                            <?php while ($brg = mysqli_fetch_assoc($res_barang)): ?>
                                <option value="<?= $brg['id'] ?>" data-stok="<?= $brg['stok'] ?>" data-satuan="<?= htmlspecialchars($brg['satuan']) ?>">
                                    <?= htmlspecialchars($brg['kode_barang']) ?> - <?= htmlspecialchars($brg['nama_barang']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small id="info_stok_masuk" class="text-muted d-block mt-1">Pilih barang untuk melihat stok saat ini.</small>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Jumlah Masuk <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah_masuk" class="form-control form-control-sm" min="1" value="1" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Satuan</label>
                        <input type="text" id="satuan_masuk" class="form-control form-control-sm" readonly>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Harga Satuan (Rp)</label>
                        <input type="number" name="harga_satuan" class="form-control form-control-sm" min="0" value="0">
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">No. Surat Jalan</label>
                        <input type="text" name="no_surat_jalan" class="form-control form-control-sm" placeholder="Nomor surat jalan (opsional)">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Catatan</label>
                        <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Catatan tambahan (opsional)">
                    </div>
                </div>
            </div>

            <div class="form-group mt-3">
                <a href="<?= BASE_URL ?>/modules/transaksi-masuk/index" class="btn btn-secondary btn-sm">
                    <i class="fas fa-times mr-1"></i>Batal
                </a>
                <button type="submit" name="simpan" class="btn btn-primary btn-sm">
                    <i class="fas fa-save mr-1"></i>Simpan Transaksi
                </button>
            </div>
        </form>
    </div>
</div></div>
</div>

<script>
(function(){
    var sel = document.getElementById('id_barang_masuk');
    var info = document.getElementById('info_stok_masuk');
    var sat = document.getElementById('satuan_masuk');
    if (!sel) return;
    sel.addEventListener('change', function(){
        var opt = sel.options[sel.selectedIndex];
        if (opt && opt.value) {
            var stok = opt.getAttribute('data-stok') || '0';
            var satuan = opt.getAttribute('data-satuan') || '';
            info.innerHTML = '<span class="text-success font-weight-bold">Stok saat ini: ' + Number(stok).toLocaleString('id-ID') + ' ' + satuan + '</span>';
            sat.value = satuan;
        } else {
            info.textContent = 'Pilih barang untuk melihat stok saat ini.';
            sat.value = '';
        }
    });
})();
</script>
