<?php
if (($_SESSION['user']['role'] ?? '') !== 'SPL') {
    header('Location: ' . BASE_URL . '/modules/dashboard');
    exit;
}

// Khusus module ini cuma boleh diakses Role SPL (Supervisor), SPV gabisa buka.
// Cek session user->role, kalo bukan SPL langsung redirect ke dashboard, exit biar kode dibawah ga jalan.
if (($_SESSION['user']['role'] ?? '') !== 'SPL') {
    header('Location: ' . BASE_URL . '/modules/dashboard');
    exit;
}

// ---- VALIDASI PARAMETER GET ----
// search untuk nama_lengkap / username / email / no_telepon.
// page default 1, per_page 10 data per halaman.
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;

// ---- HITUNG TOTAL USER PER ROLE (SEMUA DATA) ----
// Query GROUP BY role buat tau jumlah SPL + SPV + total semua akun,
// ditampilin di print-header ringkasan walau ada filter search aktif.
$sql_all_count = "SELECT role, COUNT(*) AS total FROM users GROUP BY role";
$res_all_count = mysqli_query($conn, $sql_all_count);
$total_spl = 0;
$total_spv = 0;
$total_data_all = 0;
while ($rc = mysqli_fetch_assoc($res_all_count)) {
    $total_data_all += $rc['total'];
    if ($rc['role'] === 'SPL') $total_spl = $rc['total'];
    if ($rc['role'] === 'SPV') $total_spv = $rc['total'];
}

// ---- BUILD WHERE QUERY PAKAI PREPARED STATEMENT ----
// search nyentuh 4 kolom, jadi 4x bind param ssss. Aman dari SQL injection.
$where = [];
$params = [];
$types = '';

if ($search) {
    $where[] = "(nama_lengkap LIKE ? OR username LIKE ? OR email LIKE ? OR no_telepon LIKE ?)";
    $like = "%{$search}%";
    for ($i = 0; $i < 4; $i++) $params[] = $like;
    $types .= 'ssss';
}
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ---- HITUNG TOTAL ROW BUAT PAGINATION ----
// COUNT(*) dari data yang sesuai filter, buat hitung berapa halaman.
$sql_count = "SELECT COUNT(*) AS total FROM users {$where_sql}";
$stmt_count = mysqli_prepare($conn, $sql_count);
if ($params) mysqli_stmt_bind_param($stmt_count, $types, ...$params);
mysqli_stmt_execute($stmt_count);
$res_count = mysqli_stmt_get_result($stmt_count);
$total_data = mysqli_fetch_assoc($res_count)['total'];

// ---- PAGINATION HITUNG OFFSET ----
// total_pages = ceil, offset = (page-1)*per_page.
$total_pages = ceil($total_data / $per_page);
$offset = ($page - 1) * $per_page;

// ---- DATA SCREEN VIEW ----
// Query halaman aktif, LIMIT pagination, diurutkan berdasarkan nama_lengkap ASC.
$sql = "SELECT * FROM users {$where_sql} ORDER BY nama_lengkap ASC LIMIT {$offset}, {$per_page}";
$stmt = mysqli_prepare($conn, $sql);
if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// ---- BUILD URL PAGINATION ----
// Semua param GET dibawa, page diganti sesuai nomor halaman tujuan.
function build_query($page_num) {
    $get = $_GET;
    $get['page'] = $page_num;
    return BASE_URL . '/modules/kelola-akun/index?' . http_build_query($get);
}

?>
<div class="d-print-none">
<?php show_flash(); ?>
</div>

<div class="print-header d-none d-print-block" style="text-align:center; margin-bottom:1cm;">
    <h3>DAFTAR PENGGUNA SISTEM</h3>
    <div style="font-size:10pt; margin-bottom:0.2cm;">
        Dicetak pada: <?= date('d-m-Y H:i:s') ?>
    </div>
    <?php if ($search): ?>
    <div style="font-size:10pt; margin-bottom:0.2cm;">
        Pencarian aktif: <strong><?= htmlspecialchars($search) ?></strong>
    </div>
    <?php endif; ?>
    <div style="font-size:10pt;">
        Total Data: <strong><?= $total_data_all ?></strong> |
        Role SPL: <strong><?= $total_spl ?></strong> |
        Role SPV: <strong><?= $total_spv ?></strong>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-users-cog mr-2"></i>Daftar Pengguna Sistem</h6>
        <div>
            <a href="<?= BASE_URL ?>/modules/kelola-akun/tambah" class="btn btn-primary btn-sm no-print d-print-none">
                <i class="fas fa-plus mr-1"></i>Tambah Akun
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" class="filter-form auto-submit mb-3 no-print d-print-none">
            <div class="row">
                <div class="col-md-8 mb-2">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari nama / username / email / telepon..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-4 mb-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search mr-1"></i>Cari</button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-sm table-hover text-sm" width="100%">
                <thead class="bg-light">
                    <tr>
                        <th class="text-center">No</th>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>No Telepon</th>
                        <th class="text-center">Role</th>
                        <th class="text-center">Status</th>
                        <th class="text-center no-print d-print-none">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_data === 0): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data pengguna.</td></tr>
                    <?php else: ?>
                        <?php $no = $offset + 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="text-center"><?= $no ?></td>
                                <td class="font-weight-bold"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                <td><?= htmlspecialchars($row['username']) ?></td>
                                <td><?= htmlspecialchars($row['email'] ?: '-') ?></td>
                                <td><?= htmlspecialchars($row['no_telepon'] ?: '-') ?></td>
                                <td class="text-center">
                                    <span class="badge badge-<?= $row['role'] === 'SPL' ? 'primary' : 'info' ?>"><?= $row['role'] ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-<?= $row['status'] === 'Aktif' ? 'success' : 'secondary' ?>">
                                        <i class="fas fa-<?= $row['status'] === 'Aktif' ? 'check-circle' : 'times-circle' ?> mr-1"></i><?= $row['status'] ?>
                                    </span>
                                </td>
                                <td class="text-center no-print d-print-none">
                                    <a href="<?= BASE_URL ?>/modules/kelola-akun/edit?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm btn-tabel" title="Edit"><i class="fas fa-edit"></i></a>
                                    <a href="#" data-delete="<?= BASE_URL ?>/process/kelola-akun/hapus?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm btn-tabel" title="Hapus"><i class="fas fa-trash"></i></a>
                                    <form method="POST" action="<?= BASE_URL ?>/process/kelola-akun/reset-password" class="d-inline" onsubmit="return confirm('Reset password ke default \"password\"?');">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <button type="submit" name="reset" class="btn btn-info btn-sm btn-tabel" title="Reset Password"><i class="fas fa-key"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php $no++; endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="no-print d-print-none">
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Page navigation">
            <ul class="pagination pagination-sm justify-content-end mb-0 mt-3">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= build_query(1) ?>">Awal</a>
                </li>
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= build_query(max(1, $page-1)) ?>">Sebelum</a>
                </li>
                <?php
                $start_p = max(1, $page - 2);
                $end_p = min($total_pages, $page + 2);
                for ($p = $start_p; $p <= $end_p; $p++):
                ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= build_query($p) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= build_query(min($total_pages, $page+1)) ?>">Berikut</a>
                </li>
                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= build_query($total_pages) ?>">Akhir</a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
        <div class="text-sm text-muted mt-2">Total data: <?= $total_data ?> | Halaman <?= $page ?> dari <?= $total_pages ?></div>
        </div>
    </div>
</div>
