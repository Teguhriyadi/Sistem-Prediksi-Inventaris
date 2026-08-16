<?php
if (($_SESSION['user']['role'] ?? '') !== 'SPL') {
    header('Location: ' . BASE_URL . '/modules/dashboard');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$sql = "SELECT * FROM users WHERE id = {$id}";
$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);

if (!$row) {
    echo '<div class="alert alert-danger">Data pengguna tidak ditemukan.</div>';
    echo '<a href="' . BASE_URL . '/modules/kelola-akun/index" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>';
    return;
}
?>

<?php show_flash(); ?>

<div class="row justify-content-center form-card-wrap">
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-user-edit mr-2"></i> Edit Akun Pengguna
                </h6>
                <a href="<?= BASE_URL ?>/modules/kelola-akun/index" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i>Kembali
                </a>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/process/kelola-akun/edit">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="text-sm font-weight-bold">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="nama_lengkap" class="form-control form-control-sm" required value="<?= htmlspecialchars($row['nama_lengkap']) ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="text-sm font-weight-bold">Username <span class="text-danger">*</span></label>
                                <input type="text" name="username" class="form-control form-control-sm" required value="<?= htmlspecialchars($row['username']) ?>">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="text-sm font-weight-bold">Email</label>
                                <input type="email" name="email" class="form-control form-control-sm" value="<?= htmlspecialchars($row['email']) ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="text-sm font-weight-bold">No. Telepon</label>
                                <input type="text" name="no_telepon" class="form-control form-control-sm" value="<?= htmlspecialchars($row['no_telepon']) ?>">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="text-sm font-weight-bold">Role <span class="text-danger">*</span></label>
                                <select name="role" class="form-control form-control-sm select2" required>
                                    <option value="SPL" <?= $row['role'] === 'SPL' ? 'selected' : '' ?>>SPL (Supervisor / Admin)</option>
                                    <option value="Teknisi" <?= $row['role'] === 'Teknisi' ? 'selected' : '' ?>>Teknisi</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="text-sm font-weight-bold">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-control form-control-sm select2" required>
                                    <option value="Aktif" <?= $row['status'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                                    <option value="Nonaktif" <?= $row['status'] === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="text-sm font-weight-bold">Password Baru</label>
                                <input type="password" name="password" class="form-control form-control-sm" placeholder="Isi jika ingin mengubah">
                                <small class="text-muted">Isi jika ingin mengubah password. Kosongkan jika tidak.</small>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info alert-sm py-2 px-3 mb-3">
                        <small><i class="fas fa-info-circle mr-1"></i>Password tidak diubah jika kolom di atas dibiarkan kosong. Password default adalah <code>password</code>.</small>
                    </div>

                    <hr class="my-3">
                    <div class="form-group">
                        <a href="<?= BASE_URL ?>/modules/kelola-akun/index" class="btn btn-secondary btn-sm">
                            <i class="fas fa-times mr-1"></i>Batal
                        </a>
                        <button type="submit" name="update" class="btn btn-primary btn-sm">
                            <i class="fas fa-save mr-1"></i>Perbarui Akun
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>