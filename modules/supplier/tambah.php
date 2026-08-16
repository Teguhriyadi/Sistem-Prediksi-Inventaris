<?php
$kode_supplier = '';
$nama_supplier = '';
$alamat = '';
$no_telepon = '';
$email = '';
$nama_kontak = '';
?>

<?php show_flash(); ?>

<div class="row justify-content-center form-card-wrap">
    <div class="col-lg-10">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-plus-circle mr-2"></i>Tambah Supplier</h6>
                <a href="<?= BASE_URL ?>/modules/supplier/index" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i>Kembali
                </a>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/process/supplier/tambah">
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Kode Supplier <span class="text-danger">*</span></label>
                            <input type="text" name="kode_supplier" class="form-control form-control-sm" value="<?= htmlspecialchars($kode_supplier) ?>" placeholder="SUP-001" required>
                        </div>
                        <div class="form-group col-md-8">
                            <label class="small font-weight-bold">Nama Supplier <span class="text-danger">*</span></label>
                            <input type="text" name="nama_supplier" class="form-control form-control-sm" placeholder="Masukkan Nama Supplier" value="<?= htmlspecialchars($nama_supplier) ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="small font-weight-bold">Alamat</label>
                        <textarea name="alamat" rows="2" class="form-control form-control-sm" placeholder="Masukkan Alamat Supplier"><?= htmlspecialchars($alamat) ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">No Telepon</label>
                            <input type="text" name="no_telepon" class="form-control form-control-sm" placeholder="Masukkan No Telepon Supplier" value="<?= htmlspecialchars($no_telepon) ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Email</label>
                            <input type="email" name="email" class="form-control form-control-sm" placeholder="Masukkan Email Supplier" value="<?= htmlspecialchars($email) ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small font-weight-bold">Nama Kontak</label>
                            <input type="text" name="nama_kontak" class="form-control form-control-sm" placeholder="Masukkan Nama Kontak Supplier" value="<?= htmlspecialchars($nama_kontak) ?>">
                        </div>
                    </div>
                    <div class="form-group text-right mb-0">
                        <a href="<?= BASE_URL ?>/modules/supplier/index" class="btn btn-secondary btn-sm">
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
