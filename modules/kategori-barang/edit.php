<?php
$id = (int)($_GET['id'] ?? 0);
$row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM kategori_barang WHERE id = $id"));

if (!$row) {
    header('Location: ' . BASE_URL . '/modules/kategori-barang/index');
    exit;
}

$kode_kategori = $row['kode_kategori'];
$nama_kategori = $row['nama_kategori'];
$deskripsi = $row['deskripsi'] ?? '';
?>

<?php show_flash(); ?>

<div class="row justify-content-center form-card-wrap">
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-edit mr-2"></i>Edit Kategori Barang</h6>
                <a href="<?= BASE_URL ?>/modules/kategori-barang/index" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i>Kembali
                </a>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/process/kategori-barang/edit">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Kode Kategori <span class="text-danger">*</span></label>
                            <input type="text" name="kode_kategori" class="form-control form-control-sm" value="<?= htmlspecialchars($kode_kategori) ?>" required>
                        </div>
                        <div class="form-group col-md-8">
                            <label class="small font-weight-bold">Nama Kategori <span class="text-danger">*</span></label>
                            <input type="text" name="nama_kategori" class="form-control form-control-sm" value="<?= htmlspecialchars($nama_kategori) ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="small font-weight-bold">Deskripsi</label>
                        <textarea name="deskripsi" rows="3" class="form-control form-control-sm"><?= htmlspecialchars($deskripsi) ?></textarea>
                    </div>
                    <div class="form-group text-right mb-0">
                        <a href="<?= BASE_URL ?>/modules/kategori-barang/index" class="btn btn-secondary btn-sm">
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
