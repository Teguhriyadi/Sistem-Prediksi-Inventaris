<?php
$tipeList = [];
$resKat = mysqli_query($conn, "SELECT id, kode_tipe, nama_tipe FROM tipe_barang ORDER BY nama_tipe");
while ($k = mysqli_fetch_assoc($resKat)) $tipeList[] = $k;

$kode_barang = '';
$nama_barang = '';
$id_tipe = '';
$stok = '0';
$stok_minimum = '0';
$stok_maksimum = '0';
$deskripsi = '';
?>

<?php show_flash(); ?>

<div class="row justify-content-center form-card-wrap">
    <div class="col-lg-10">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-plus-circle mr-2"></i>Tambah Data Barang</h6>
                <a href="<?= BASE_URL ?>/modules/barang/index" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i>Kembali
                </a>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/process/barang/tambah" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label class="small font-weight-bold">Kode Barang <span class="text-danger">*</span></label>
                            <input type="text" name="kode_barang" class="form-control" value="<?= htmlspecialchars($kode_barang) ?>" placeholder="BRG-001" required>
                        </div>
                        <div class="form-group col-md-9">
                            <label class="small font-weight-bold">Nama Barang <span class="text-danger">*</span></label>
                            <input type="text" name="nama_barang" class="form-control" value="<?= htmlspecialchars($nama_barang) ?>" placeholder="Masukkan Nama Barang" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="small font-weight-bold">Tipe Barang <span class="text-danger">*</span></label>
                            <select name="id_tipe" class="form-control select2" required>
                                <option value="">-- Pilih Tipe Barang --</option>
                                <?php foreach ($tipeList as $k): ?>
                                    <option value="<?= $k['id'] ?>" <?= $id_tipe == $k['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k['kode_tipe']) ?> - <?= htmlspecialchars($k['nama_tipe']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Stok Awal</label>
                            <input type="number" name="stok" min="0" class="form-control" value="<?= htmlspecialchars($stok) ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Stok Minimum</label>
                            <input type="number" name="stok_minimum" min="0" class="form-control" value="<?= htmlspecialchars($stok_minimum) ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Stok Maksimum</label>
                            <input type="number" name="stok_maksimum" min="0" class="form-control" value="<?= htmlspecialchars($stok_maksimum) ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="small font-weight-bold">Deskripsi</label>
                        <textarea name="deskripsi" rows="3" class="form-control" placeholder="Masukkan Deskripsi"><?= htmlspecialchars($deskripsi) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label class="small font-weight-bold">
                            Foto Barang <span class="text-danger">*</span>
                        </label>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <!-- Kotak Container Preview -->
                                <div class="border rounded p-2 bg-light text-center">
                                    <img id="preview-foto" src="#" alt="Preview Foto" class="img-fluid rounded d-none" style="max-height: 220px; width: 100%; object-fit: contain;">
                                    <div id="placeholder-foto" class="text-muted py-5">
                                        <i class="fas fa-image fa-3x mb-2"></i>
                                        <p class="small mb-0">Belum ada foto dipilih</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-8 d-flex flex-column justify-content-center">
                                <input type="file" class="form-control" name="foto" id="foto" accept="image/*">
                                <small class="form-text text-muted mt-2">
                                    Format yang didukung: JPG, JPEG, PNG. Pastikan ukuran file tidak terlalu besar agar proses upload lebih cepat.
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="form-group text-right mb-0">
                        <a href="<?= BASE_URL ?>/modules/barang/index" class="btn btn-secondary btn-sm">
                            <i class="fas fa-times mr-1"></i>Batal
                        </a>
                        <button type="submit" name="simpan" class="btn btn-primary btn-sm ml-1">
                            <i class="fas fa-save mr-1"></i>Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('foto').addEventListener('change', function(event) {
        const file = event.target.files[0];
        const preview = document.getElementById('preview-foto');
        const placeholder = document.getElementById('placeholder-foto');

        if (file) {
            const reader = new FileReader();

            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('d-none'); // Munculkan gambar preview
                placeholder.classList.add('d-none'); // Sembunyikan placeholder ikon
            }

            reader.readAsDataURL(file);
        } else {
            preview.src = '#';
            preview.classList.add('d-none'); // Sembunyikan gambar
            placeholder.classList.remove('d-none'); // Munculkan kembali placeholder
        }
    });
</script>