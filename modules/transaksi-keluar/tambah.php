<?php
$today = date('Y-m-d');
$kode_transaksi = function_exists('generate_kode') ? generate_kode('BK', 'transaksi_keluar', 'kode_transaksi') : 'BK-' . date('Ymd') . '-' . sprintf('%03d', mt_rand(1, 999));

$sql_barang = "SELECT id, kode_barang, nama_barang, satuan, stok FROM barang ORDER BY nama_barang";
$res_barang = mysqli_query($conn, $sql_barang);
?>

<?php show_flash(); ?>

<div class="row form-card-wrap"><div class="col-12 px-0"><div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-minus-circle mr-2"></i>Tambah Transaksi Barang Keluar</h6>
        <a href="<?= BASE_URL ?>/modules/transaksi-keluar/index" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i>Kembali
        </a>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/process/transaksi-keluar/tambah">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Kode Transaksi</label>
                        <input type="text" name="kode_transaksi" class="form-control form-control-sm" value="<?= htmlspecialchars($kode_transaksi) ?>" readonly>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Tanggal Keluar <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_keluar" class="form-control form-control-sm" value="<?= $today ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Barang <span class="text-danger">*</span></label>
                        <select name="id_barang" class="form-control form-control-sm select2" id="id_barang_keluar" required>
                            <option value="">-- Pilih Barang --</option>
                            <?php while ($brg = mysqli_fetch_assoc($res_barang)): ?>
                                <option value="<?= $brg['id'] ?>" data-stok="<?= $brg['stok'] ?>" data-satuan="<?= htmlspecialchars($brg['satuan']) ?>">
                                    <?= htmlspecialchars($brg['kode_barang']) ?> - <?= htmlspecialchars($brg['nama_barang']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small id="info_stok_keluar" class="text-muted d-block mt-1">Pilih barang untuk melihat stok tersedia.</small>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Jumlah Keluar <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah_keluar" class="form-control form-control-sm" min="1" value="1" id="jumlah_keluar_input" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Satuan</label>
                        <input type="text" id="satuan_keluar" class="form-control form-control-sm" readonly>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Tujuan</label>
                        <input type="text" name="tujuan" class="form-control form-control-sm" placeholder="Lokasi / Area tujuan barang">
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Penerima</label>
                        <input type="text" name="penerima" class="form-control form-control-sm" placeholder="Nama penerima barang">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">No. Permintaan</label>
                        <input type="text" name="no_permintaan" class="form-control form-control-sm" placeholder="Nomor surat permintaan">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="text-sm font-weight-bold">Catatan</label>
                        <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Catatan tambahan">
                    </div>
                </div>
            </div>

            <div class="form-group mt-3">
                <a href="<?= BASE_URL ?>/modules/transaksi-keluar/index" class="btn btn-secondary btn-sm">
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
    var sel = document.getElementById('id_barang_keluar');
    var info = document.getElementById('info_stok_keluar');
    var sat = document.getElementById('satuan_keluar');
    var jml = document.getElementById('jumlah_keluar_input');
    if (!sel) return;
    sel.addEventListener('change', function(){
        var opt = sel.options[sel.selectedIndex];
        if (opt && opt.value) {
            var stok = parseInt(opt.getAttribute('data-stok') || '0');
            var satuan = opt.getAttribute('data-satuan') || '';
            info.innerHTML = '<span class="text-' + (stok <= 0 ? 'danger' : (stok <= 5 ? 'warning' : 'success')) + ' font-weight-bold">Stok tersedia: ' + stok.toLocaleString('id-ID') + ' ' + satuan + '</span>';
            sat.value = satuan;
            if (jml) jml.max = Math.max(1, stok);
        } else {
            info.textContent = 'Pilih barang untuk melihat stok tersedia.';
            sat.value = '';
            if (jml) jml.removeAttribute('max');
        }
    });
})();
</script>
