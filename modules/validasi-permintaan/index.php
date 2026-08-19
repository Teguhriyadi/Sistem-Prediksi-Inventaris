<?php
if (!role('SPL')) {
    set_flash('error', 'Hanya SPL yang dapat mengakses halaman validasi permintaan.', 'danger');
    redirect('/modules/dashboard');
}

$tgl_start = isset($_GET['tgl_start']) ? $_GET['tgl_start'] : date('Y-m-01');
$tgl_end = isset($_GET['tgl_end']) ? $_GET['tgl_end'] : date('Y-m-t');
$status = isset($_GET['status']) ? $_GET['status'] : 'Pending';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;

$where = [];
$params = [];
$types = '';

if ($tgl_start) {
    $where[] = "pb.tanggal_permintaan >= ?";
    $params[] = $tgl_start;
    $types .= 's';
}
if ($tgl_end) {
    $where[] = "pb.tanggal_permintaan <= ?";
    $params[] = $tgl_end;
    $types .= 's';
}
if ($status && in_array($status, ['Pending','Disetujui','Ditolak'])) {
    $where[] = "pb.status = ?";
    $params[] = $status;
    $types .= 's';
}
if ($search) {
    $where[] = "(pb.kode_permintaan LIKE ? OR b.nama_barang LIKE ? OR pb.tujuan LIKE ? OR pb.keterangan LIKE ? OR u.nama_lengkap LIKE ?)";
    $like = "%{$search}%";
    for ($i = 0; $i < 5; $i++) $params[] = $like;
    $types .= 'sssss';
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql_count = "SELECT COUNT(*) AS total FROM permintaan_barang pb
              LEFT JOIN barang b ON b.id = pb.id_barang
              LEFT JOIN users u ON u.id = pb.id_user_pemohon
              {$where_sql}";
$stmt_count = mysqli_prepare($conn, $sql_count);
if ($params) {
    mysqli_stmt_bind_param($stmt_count, $types, ...$params);
}
mysqli_stmt_execute($stmt_count);
$res_count = mysqli_stmt_get_result($stmt_count);
$total_data = mysqli_fetch_assoc($res_count)['total'];

$sql_count_pending = "SELECT COUNT(*) AS jml FROM permintaan_barang WHERE status = 'Pending'";
$cres = fetch_one(query($sql_count_pending));
$jml_pending = (int)($cres['jml'] ?? 0);

$total_pages = ceil($total_data / $per_page);
$offset = ($page - 1) * $per_page;

$sql = "SELECT pb.*, b.nama_barang, b.stok, b.foto_barang,
               u.nama_lengkap AS nama_pemohon
        FROM permintaan_barang pb
        LEFT JOIN barang b ON b.id = pb.id_barang
        LEFT JOIN users u ON u.id = pb.id_user_pemohon
        {$where_sql}
        ORDER BY pb.status ASC, pb.tanggal_permintaan DESC, pb.id DESC
        LIMIT {$offset}, {$per_page}";
$stmt = mysqli_prepare($conn, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

function format_indo_vp($tanggal) {
    if (!$tanggal) return '-';
    $t = explode('-', $tanggal);
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $t[2] . ' ' . $bulan[(int)$t[1]] . ' ' . $t[0];
}

function build_query_vp($page_num) {
    $get = $_GET;
    $get['page'] = $page_num;
    return BASE_URL . '/modules/validasi-permintaan/index?' . http_build_query($get);
}

function status_badge_vp($s) {
    $map = ['Pending'=>'warning','Disetujui'=>'success','Ditolak'=>'danger'];
    $cls = $map[$s] ?? 'secondary';
    return '<span class="badge badge-'.$cls.' py-1 px-2">'.htmlspecialchars($s).'</span>';
}
?>
<div class="d-print-none">
<?php show_flash(); ?>
</div>

<div class="row mb-3 d-print-none no-print">
    <div class="col-md-3 mb-2">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Permintaan Pending</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $jml_pending ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-hourglass-half fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow mb-4 no-print d-print-none">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-filter mr-2"></i>Filter &amp; Pencarian</h6>
    </div>
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/modules/validasi-permintaan/index" class="filter-form auto-submit">
            <div class="row">
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold text-sm">Tanggal Awal</label>
                    <input type="date" name="tgl_start" class="form-control" value="<?= htmlspecialchars($tgl_start) ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold text-sm">Tanggal Akhir</label>
                    <input type="date" name="tgl_end" class="form-control" value="<?= htmlspecialchars($tgl_end) ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold text-sm">Status</label>
                    <select name="status" class="form-control">
                        <option value="Pending"  <?= $status === 'Pending'  ? 'selected' : '' ?>>Pending</option>
                        <option value="Disetujui"<?= $status === 'Disetujui'? 'selected' : '' ?>>Disetujui</option>
                        <option value="Ditolak"  <?= $status === 'Ditolak'  ? 'selected' : '' ?>>Ditolak</option>
                        <option value=""         <?= $status === ''         ? 'selected' : '' ?>>Semua</option>
                    </select>
                </div>
                <div class="col-md-4 mb-2">
                    <label class="small font-weight-bold text-sm">Cari</label>
                    <input type="text" name="search" class="form-control" placeholder="Kode / Barang / Tujuan / Pemohon" value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-2 mb-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search mr-1"></i>Cari</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">Validasi Permintaan Barang</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-sm table-hover text-sm" width="100%">
                <thead class="bg-light">
                    <tr>
                        <th class="text-center">No</th>
                        <th>Kode Permintaan</th>
                        <th>Tanggal</th>
                        <th>Pemohon</th>
                        <th class="text-center">Foto Barang</th>
                        <th>Nama Barang</th>
                        <th class="text-right">Jumlah</th>
                        <th class="text-right">Stok</th>
                        <th class="text-center">Status</th>
                        <th class="text-center no-print d-print-none">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_data === 0): ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">Tidak ada data permintaan untuk filter yang dipilih.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = $offset + 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($result)):
                            $stok = (int)$row['stok'];
                            $stok_cls = $stok <= 0 ? 'text-danger' : ($stok <= (int)$row['jumlah_permintaan'] ? 'text-warning' : 'text-success');
                        ?>
                            <tr>
                                <td class="text-center"><?= $no ?></td>
                                <td class="font-weight-bold"><?= htmlspecialchars($row['kode_permintaan']) ?></td>
                                <td><?= format_indo_vp($row['tanggal_permintaan']) ?></td>
                                <td><?= htmlspecialchars($row['nama_pemohon']) ?></td>
                                <td class="text-center">
                                    <?php if ($row['foto_barang'] !== null): ?>
                                        <img src="<?= BASE_URL ?>/uploads/barang/<?= $row['foto_barang'] ?>" alt="Foto Barang" class="img-fluid rounded" style="max-width: 30px;">
                                    <?php else : ?>
                                        <span class="badge bg-danger text-white text-uppercase fw-bold">
                                            Belum Ada Foto
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                <td class="text-right font-weight-bold"><?= number_format($row['jumlah_permintaan'], 0, ',', '.') ?></td>
                                <td class="text-right <?= $stok_cls ?> font-weight-bold"><?= number_format($stok, 0, ',', '.') ?></td>
                                <td class="text-center"><?= status_badge_vp($row['status']) ?></td>
                                <td class="text-center no-print d-print-none">
                                    <a href="<?= BASE_URL ?>/modules/validasi-permintaan/detail?id=<?= $row['id'] ?>" class="btn btn-<?= $row['status'] === 'Pending' ? 'primary' : 'info' ?> btn-sm btn-tabel">
                                        <i class="fas fa-<?= $row['status'] === 'Pending' ? 'clipboard-check' : 'eye' ?>"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php $no++; endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="d-print-none">
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Page navigation">
            <ul class="pagination pagination-sm justify-content-end mb-0 mt-3">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= build_query_vp(1) ?>">Awal</a>
                </li>
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= build_query_vp(max(1, $page-1)) ?>">Sebelum</a>
                </li>
                <?php
                $start_p = max(1, $page - 2);
                $end_p = min($total_pages, $page + 2);
                for ($p = $start_p; $p <= $end_p; $p++):
                ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= build_query_vp($p) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= build_query_vp(min($total_pages, $page+1)) ?>">Berikut</a>
                </li>
                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= build_query_vp($total_pages) ?>">Akhir</a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
        <div class="text-sm text-muted mt-2">Total data: <?= $total_data ?> | Halaman <?= $page ?> dari <?= $total_pages ?></div>
        </div>
    </div>
</div>
