<?php
$id = (int)($_GET['id'] ?? 0);
$row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM barang WHERE id = $id"));

if (!$row) {
    header('Location: ' . BASE_URL . '/modules/barang/index');
    exit;
}

$kategoriList = [];
$resKat = mysqli_query($conn, "SELECT id, kode_kategori, nama_kategori FROM kategori_barang ORDER BY nama_kategori");
while ($k = mysqli_fetch_assoc($resKat)) $kategoriList[] = $k;

$satuanOptions = ['Unit', 'Pcs', 'Box', 'Pack', 'Buah', 'Meter', 'Rol', 'Set', 'Lusin', 'Kg'];

$kode_barang = $row['kode_barang'];
$nama_barang = $row['nama_barang'];
$id_kategori = $row['id_kategori'];
$satuan = $row['satuan'];
$harga_beli = $row['harga_beli'];
$harga_jual = $row['harga_jual'];
$stok = $row['stok'];
$stok_minimum = $row['stok_minimum'];
$stok_maksimum = $row['stok_maksimum'];
$lokasi_rak = $row['lokasi_rak'] ?? '';
$deskripsi = $row['deskripsi'] ?? '';
?>

<?php show_flash(); ?>

<div class="row justify-content-center form-card-wrap">
    <div class="col-lg-10">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-edit mr-2"></i>Edit Data Barang</h6>
                <a href="<?= BASE_URL ?>/modules/barang/index" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i>Kembali
                </a>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/process/barang/edit">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold">Kode Barang <span class="text-danger">*</span></label>
                            <input type="text" name="kode_barang" class="form-control form-control-sm" placeholder="Masukkan Kode Barang" value="<?= htmlspecialchars($kode_barang) ?>" required>
                        </div>
                        <div class="form-group col-md-9">
                            <label class="small font-weight-bold">Nama Barang <span class="text-danger">*</span></label>
                            <input type="text" name="nama_barang" class="form-control form-control-sm" placeholder="Masukkan Nama Barang" value="<?= htmlspecialchars($nama_barang) ?>" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold">Kategori <span class="text-danger">*</span></label>
                            <select name="id_kategori" class="form-control form-control-sm select2" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($kategoriList as $k): ?>
                                    <option value="<?= $k['id'] ?>" <?= $id_kategori == $k['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k['kode_kategori']) ?> - <?= htmlspecialchars($k['nama_kategori']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold">Satuan <span class="text-danger">*</span></label>
                            <select name="satuan" class="form-control form-control-sm select2" required>
                                <?php foreach ($satuanOptions as $s): ?>
                                    <option value="<?= $s ?>" <?= $satuan == $s ? 'selected' : '' ?>><?= $s ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Harga Beli (Rp)</label>
                            <input type="number" name="harga_beli" min="0" step="1" class="form-control form-control-sm" placeholder="Masukkan Harga Beli" value="<?= htmlspecialchars($harga_beli) ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Harga Jual (Rp)</label>
                            <input type="number" name="harga_jual" min="0" step="1" class="form-control form-control-sm" placeholder="Masukkan Harga Jual" value="<?= htmlspecialchars($harga_jual) ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Lokasi Rak</label>
                            <input type="text" name="lokasi_rak" class="form-control form-control-sm" placeholder="Masukkan Lokasi Rak" value="<?= htmlspecialchars($lokasi_rak) ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Stok</label>
                            <input type="number" name="stok" min="0" class="form-control form-control-sm" placeholder="Masukkan Stok" value="<?= htmlspecialchars($stok) ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Stok Minimum</label>
                            <input type="number" name="stok_minimum" min="0" class="form-control form-control-sm" placeholder="Masukkan Stok Minimum" value="<?= htmlspecialchars($stok_minimum) ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Stok Maksimum</label>
                            <input type="number" name="stok_maksimum" min="0" class="form-control form-control-sm" placeholder="Masukkan Stok Maksimum" value="<?= htmlspecialchars($stok_maksimum) ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="small font-weight-bold">Deskripsi</label>
                        <textarea name="deskripsi" rows="3" class="form-control form-control-sm" placeholder="Masukkan Deskripsi"><?= htmlspecialchars($deskripsi) ?></textarea>
                    </div>
                    <div class="form-group text-right mb-0">
                        <a href="<?= BASE_URL ?>/modules/barang/index" class="btn btn-secondary btn-sm">
                            <i class="fas fa-times mr-1"></i>Batal
                        </a>
                        <button type="submit" name="update" class="btn btn-primary btn-sm ml-1">
                            <i class="fas fa-save mr-1"></i>Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
