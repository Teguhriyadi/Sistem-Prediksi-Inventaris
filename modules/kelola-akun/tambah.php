<?php
if (($_SESSION['user']['role'] ?? '') !== 'SPL') {
    header('Location: ' . BASE_URL . '/modules/dashboard');
    exit;
}
?>

<?php show_flash(); ?>

<div class="row justify-content-center form-card-wrap">
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-plus-circle mr-2"></i>Tambah Kategori Barang</h6>
                <a href="<?= BASE_URL ?>/modules/kategori-barang/index" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i>Kembali
                </a>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/process/kelola-akun/tambah">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="text-sm font-weight-bold">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="nama_lengkap" class="form-control form-control-sm" required placeholder="Nama lengkap pengguna">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="text-sm font-weight-bold">Username <span class="text-danger">*</span></label>
                                <input type="text" name="username" class="form-control form-control-sm" required placeholder="Username untuk login">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="text-sm font-weight-bold">Email</label>
                                <input type="email" name="email" class="form-control form-control-sm" placeholder="email@contoh.com">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="text-sm font-weight-bold">No. Telepon</label>
                                <input type="text" name="no_telepon" class="form-control form-control-sm" placeholder="08xx-xxxx-xxxx">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="text-sm font-weight-bold">Role <span class="text-danger">*</span></label>
                                <select name="role" class="form-control form-control-sm select2" required>
                                    <option value="">-- Pilih Role --</option>
                                    <option value="SPL">SPL (Supervisor / Admin)</option>
                                    <option value="Teknisi">Teknisi</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="text-sm font-weight-bold">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-control form-control-sm select2" required>
                                    <option value="Aktif">Aktif</option>
                                    <option value="Nonaktif">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="text-sm font-weight-bold">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control form-control-sm" required placeholder="Minimal 6 karakter">
                                <small class="text-muted">Default: password</small>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3">
                    <div class="form-group">
                        <a href="<?= BASE_URL ?>/modules/kelola-akun/index" class="btn btn-secondary btn-sm">
                            <i class="fas fa-times mr-1"></i>Batal
                        </a>
                        <button type="submit" name="simpan" class="btn btn-primary btn-sm">
                            <i class="fas fa-save mr-1"></i>Simpan Akun
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>