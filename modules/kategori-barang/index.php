<?php

// ---- VALIDASI PARAMETER GET ----
// search = input text cari di kolom kode/nama/deskripsi kategori.
// page di-minimal 1 biar ga bisa minus, perPage 10 per halaman.
$search = $_GET['search'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

// ---- BUILD WHERE QUERY PENCARIAN ----
// Escape string pake mysqli_real_escape_string, search nyentuh 3 kolom:
// kode_kategori, nama_kategori, deskripsi.
$where = '';
$params = [];
if ($search !== '') {
    $like = '%' . mysqli_real_escape_string($conn, $search) . '%';
    $where = "WHERE kode_kategori LIKE '$like' OR nama_kategori LIKE '$like' OR deskripsi LIKE '$like'";
}

// ---- HITUNG TOTAL ROW BUAT PAGINATION ----
// COUNT(*) dulu biar tau total berapa data, terus hitung totalPages = ceil(total/perPage).
$total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM kategori_barang $where"))['total'];
$totalPages = max(1, (int)ceil($total / $perPage));

// ---- DATA SCREEN (DENGAN LIMIT HALAMAN) ----
// Query screen view ada LIMIT + OFFSET, 10 data per halaman biar loading ringan.
$data = [];
$res = mysqli_query($conn, "SELECT * FROM kategori_barang $where ORDER BY id DESC LIMIT $perPage OFFSET $offset");
while ($row = mysqli_fetch_assoc($res)) $data[] = $row;

// ---- DATA PRINT (SEMUA DATA TANPA LIMIT) ----
// Sama query tapi tanpa LIMIT, kalo user cetak PDF semua kategori keluar lengkap.
$printData = [];
$sql_print = "SELECT * FROM kategori_barang $where ORDER BY id DESC";
$resPrint = mysqli_query($conn, $sql_print);
while ($rowPrint = mysqli_fetch_assoc($resPrint)) $printData[] = $rowPrint;

// Nomor urut screen mulai dari offset + 1, print selalu dari 1.
$no = $offset + 1;
$printNo = 1;

// ---- BANGUN URL PAGINATION ----
// Param GET selain page disimpan biar pas klik halaman 2/3 filter pencarian tetep ada.
$queryParams = $_GET;
unset($queryParams['page']);
$queryStr = http_build_query($queryParams);
$pageUrl = function ($p) use ($queryStr) {
    $q = $queryStr ? '?' . $queryStr . '&page=' . $p : '?page=' . $p;
    return BASE_URL . '/modules/kategori-barang/index' . $q;
};

// ---- KETERANGAN DI PRINT HEADER ----
// Tanggal cetak + text filter kalo ada aktif (cuma search doang di module ini).
$tanggalCetak = date('d-m-Y H:i:s');
$filterInfo = [];
if ($search !== '') $filterInfo[] = 'Pencarian: ' . htmlspecialchars($search);
$filterText = implode(' | ', $filterInfo);
?>

<div class="d-print-none">
<?php show_flash(); ?>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-sm-flex align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-tags mr-2"></i>Data Kategori Barang</h6>
        <div>
            <a href="<?= BASE_URL ?>/modules/kategori-barang/tambah" class="btn btn-primary btn-sm no-print d-print-none">
                <i class="fas fa-plus mr-1"></i>Tambah
            </a>
        </div>
    </div>
    <div class="print-header d-none d-print-block mb-3 pb-2 border-bottom">
        <h3 class="font-weight-bold text-uppercase mb-1">DAFTAR KATEGORI BARANG</h3>
        <small class="text-muted">
            Dicetak tanggal: <?= $tanggalCetak ?>
            <?php if ($filterText !== ''): ?>
                &nbsp;|&nbsp;<?= $filterText ?>
            <?php endif; ?>
            &nbsp;|&nbsp;Total Data: <?= $total ?>
        </small>
    </div>
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/modules/kategori-barang/index" class="mb-3 d-print-none">
            <div class="input-group">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari kode, nama, deskripsi..." value="<?= htmlspecialchars($search) ?>">
                <div class="input-group-append">
                    <?php if ($search !== ''): ?>
                        <a href="<?= BASE_URL ?>/modules/kategori-barang/index" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                    <button class="btn btn-primary btn-sm" type="submit">
                        <i class="fas fa-search mr-1"></i>Cari
                    </button>
                </div>
            </div>
        </form>

        <div class="table-responsive d-print-none">
            <table class="table table-bordered table-sm table-hover" width="100%" cellspacing="0">
                <thead class="bg-light">
                    <tr>
                        <th width="50">#</th>
                        <th>Kode</th>
                        <th>Nama Kategori</th>
                        <th>Deskripsi</th>
                        <th width="140">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-gray-500 py-4">Tidak ada data.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data as $kat): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="font-weight-bold"><?= htmlspecialchars($kat['kode_kategori']) ?></td>
                                <td><?= htmlspecialchars($kat['nama_kategori']) ?></td>
                                <td class="text-gray-600 small"><?= htmlspecialchars($kat['deskripsi'] ?? '-') ?></td>
                                <td class="aksi">
                                    <a href="<?= BASE_URL ?>/modules/kategori-barang/edit?id=<?= $kat['id'] ?>" class="btn btn-outline-warning btn-sm">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="#" class="btn btn-outline-danger btn-sm ml-1" data-delete="<?= BASE_URL ?>/process/kategori-barang/hapus?id=<?= $kat['id'] ?>">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="table-responsive d-none d-print-block">
            <table class="table table-bordered table-sm" width="100%" cellspacing="0">
                <thead class="bg-light">
                    <tr>
                        <th width="50">#</th>
                        <th>Kode</th>
                        <th>Nama Kategori</th>
                        <th>Deskripsi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($printData)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-gray-500 py-4">Tidak ada data.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($printData as $kat): ?>
                            <tr>
                                <td><?= $printNo++ ?></td>
                                <td class="font-weight-bold"><?= htmlspecialchars($kat['kode_kategori']) ?></td>
                                <td><?= htmlspecialchars($kat['nama_kategori']) ?></td>
                                <td class="text-gray-600 small"><?= htmlspecialchars($kat['deskripsi'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="bg-light font-weight-bold">
                            <td colspan="3" class="text-right">Total Data:</td>
                            <td><?= $total ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="d-print-none">
                <ul class="pagination pagination-sm justify-content-end mb-0">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $page > 1 ? $pageUrl($page - 1) : '#' ?>"><i class="fas fa-chevron-left fa-xs"></i></a>
                    </li>
                    <?php
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $start + 4);
                    $start = max(1, $end - 4);
                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= $pageUrl($i) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $page < $totalPages ? $pageUrl($page + 1) : '#' ?>"><i class="fas fa-chevron-right fa-xs"></i></a>
                    </li>
                </ul>
                <div class="text-right small text-gray-500 mt-2">Total: <?= $total ?> data</div>
            </nav>
        <?php endif; ?>
    </div>
</div>
