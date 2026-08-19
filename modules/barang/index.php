<?php
// ---- VALIDASI PARAMETER GET FILTER / PENCARIAN / PAGINATION ----
// search = input text cari multi kolom, filter_tipe = dropdown, page = nomor halaman.
// page pake max(1, ...) biar minimal 1, ga bisa minus atau nol.
// perPage default 10 baris per halaman, offset dihitung dari (page-1)*perPage.
$search = $_GET['search'] ?? '';
$filter_tipe = $_GET['filter_tipe'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Query tipe_barang buat dropdown select filter, disimpan ke array
// biar bisa dipake ulang nanti waktu nyari nama tipe berdasarkan id di filter info.
$tipeList = [];
$resKat = mysqli_query($conn, "SELECT id, kode_tipe, nama_tipe FROM tipe_barang ORDER BY nama_tipe");
while ($k = mysqli_fetch_assoc($resKat)) $tipeList[] = $k;

// ---- BUILD WHERE CLAUSE + JOIN TABLE ----
// Join tipe_barang biar bisa filter sekaligus tampilin nama_tipe.
// Pake mysqli_real_escape_string biar search input aman dari SQL injection.
$whereClauses = [];
$join = "LEFT JOIN tipe_barang k ON k.id = b.id_tipe";
if ($search !== '') {
    $like = '%' . mysqli_real_escape_string($conn, $search) . '%';
    $whereClauses[] = "(b.kode_barang LIKE '$like' OR b.nama_barang LIKE '$like' OR k.nama_tipe LIKE '$like')";
}
if ($filter_tipe !== '') {
    $fk = (int)$filter_tipe;
    $whereClauses[] = "b.id_tipe = $fk";
}
$where = '';
if (!empty($whereClauses)) {
    $where = 'WHERE ' . implode(' AND ', $whereClauses);
}

// ---- HITUNG TOTAL ROW BUAT PAGINATION ----
// Query COUNT(*) dulu sama filter + join biar tau total data berapa,
// terus dihitung totalPages = ceil(total/perPage) buat bikin nomor halaman pagination.
$total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang b $join $where"))['total'];
$totalPages = max(1, (int)ceil($total / $perPage));

// ---- DATA SCREEN VIEW (DENGAN LIMIT PAGINATION) ----
// Query buat tampilan layar, ada LIMIT $perPage OFFSET $offset biar
// tiap halaman cuma nampilin 10 data, ga lemot kalo datanya ribuan.
$data = [];
$res = mysqli_query($conn, "SELECT b.*, k.nama_tipe FROM barang b $join $where ORDER BY b.id DESC LIMIT $perPage OFFSET $offset");
while ($row = mysqli_fetch_assoc($res)) $data[] = $row;

// ---- DATA PRINT (SEMUA DATA TANPA PAGINATION) ----
// ini query SAMA filter nya tapi tanpa LIMIT biar kalo cetak PDF lengkap semuanya,
// cuma buat mode PRINT doang, screen view tetap LIMIT 10 per halaman ga diganggu.
$printData = [];
$sql_print = "SELECT b.*, k.nama_tipe FROM barang b $join $where ORDER BY b.id DESC";
$resPrint = mysqli_query($conn, $sql_print);
while ($rowPrint = mysqli_fetch_assoc($resPrint)) $printData[] = $rowPrint;

// ---- HITUNG PRINT TOTALS (TOTAL STOK SELURUH BARANG) ----
// Hitung total stok dari semua data print (bukan cuma halaman aktif),
// buat ditampilin di print-header sama row total tabel print.
$totalStok = 0;
foreach ($printData as $pd) {
    $totalStok += (int)$pd['stok'];
}

// Nomor urut tabel screen = mulai dari offset + 1 (halaman 2 mulai dari no 11 dst)
// Nomor urut tabel print = selalu mulai dari 1.
$no = $offset + 1;
$printNo = 1;

// ---- BANGUN URL PAGINATION ----
// Ambil semua param GET kecuali 'page', terus di http_build_query biar
// pas pindah halaman filter / search nya tetep ke bawa, ga ilang.
$queryParams = $_GET;
unset($queryParams['page']);
$queryStr = http_build_query($queryParams);
$pageUrl = function ($p) use ($queryStr) {
    $q = $queryStr ? '?' . $queryStr . '&page=' . $p : '?page=' . $p;
    return BASE_URL . '/modules/barang/index' . $q;
};

// ---- BANGUN KETERANGAN FILTER DI PRINT HEADER ----
// Tanggal cetak + text keterangan apa aja filter yang aktif
// (pencarian / tipe), buat ditampilin di print-header laporan.
$tanggalCetak = date('d-m-Y H:i:s');
$filterInfo = [];
if ($search !== '') $filterInfo[] = 'Pencarian: ' . htmlspecialchars($search);
if ($filter_tipe !== '') {
    $namaKatFilter = '-';
    foreach ($tipeList as $kk) {
        if ($kk['id'] == $filter_tipe) {
            $namaKatFilter = htmlspecialchars($kk['nama_tipe']);
            break;
        }
    }
    $filterInfo[] = 'Tipe: ' . $namaKatFilter;
}
$filterText = implode(' | ', $filterInfo);
?>

<div class="d-print-none">
<?php show_flash(); ?>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-sm-flex align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-cubes mr-2"></i>Data Barang</h6>
        <div>
            <a href="<?= BASE_URL ?>/modules/barang/tambah" class="btn btn-primary btn-sm no-print d-print-none">
                <i class="fas fa-plus mr-1"></i>Tambah
            </a>
        </div>
    </div>
    <div class="print-header d-none d-print-block mb-3 pb-2 border-bottom">
        <h3 class="font-weight-bold text-uppercase mb-1">DAFTAR BARANG</h3>
        <small class="text-muted">
            Dicetak tanggal: <?= $tanggalCetak ?>
            <?php if ($filterText !== ''): ?>
                &nbsp;|&nbsp;<?= $filterText ?>
            <?php endif; ?>
            &nbsp;|&nbsp;Total Data: <?= $total ?>
            &nbsp;|&nbsp;Total Stok: <?= $totalStok ?>
        </small>
    </div>
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/modules/barang/index" class="mb-3 d-print-none">
            <div class="form-row">
                <div class="form-group col-md-3 mb-0">
                    <select name="filter_tipe" class="form-control select2">
                        <option value="">Semua Tipe</option>
                        <?php foreach ($tipeList as $k): ?>
                            <option value="<?= $k['id'] ?>" <?= $filter_tipe == $k['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($k['nama_tipe']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group col-md mb-0">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="Cari kode, nama, tipe..." value="<?= htmlspecialchars($search) ?>">
                        <div class="input-group-append">
                            <?php if ($search !== '' || $filter_tipe !== ''): ?>
                                <a href="<?= BASE_URL ?>/modules/barang/index" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-times"></i>
                                </a>
                            <?php endif; ?>
                            <button class="btn btn-primary btn-sm" type="submit">
                                <i class="fas fa-search mr-1"></i>Cari
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <div class="table-responsive d-print-none">
            <table class="table table-bordered table-sm table-hover" width="100%" cellspacing="0">
                <thead class="bg-light">
                    <tr>
                        <th width="40">#</th>
                        <th>Kode</th>
                        <th class="text-center">Foto Barang</th>
                        <th>Nama Barang</th>
                        <th>Tipe</th>
                        <th class="text-center">Stok</th>
                        <th class="text-center">Stok Min</th>
                        <th class="text-center">Stok Max</th>
                        <th width="130">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-gray-500 py-4">Tidak ada data.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data as $b): ?>
                            <?php
                            $stokBadge = 'success';
                            if ($b['stok'] == 0) $stokBadge = 'danger';
                            elseif ($b['stok'] <= $b['stok_minimum']) $stokBadge = 'warning';
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="font-weight-bold"><?= htmlspecialchars($b['kode_barang']) ?></td>
                                <td class="text-center">
                                    <?php if ($b['foto_barang'] !== null): ?>
                                        <img src="<?= BASE_URL ?>/uploads/barang/<?= $b['foto_barang'] ?>" alt="Foto Barang" class="img-fluid rounded" style="max-width: 30px;">
                                    <?php else : ?>
                                        <span class="badge bg-danger text-white text-uppercase fw-bold">
                                            Belum Ada Foto
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($b['nama_barang']) ?></td>
                                <td class="small"><?= htmlspecialchars($b['nama_tipe'] ?? '-') ?></td>
                                <td class="text-center">
                                    <span class="badge badge-<?= $stokBadge ?> badge-pill"><?= $b['stok'] ?></span>
                                </td>
                                <td class="text-center small"><?= $b['stok_minimum'] ?></td>
                                <td class="text-center small"><?= $b['stok_maksimum'] ?? '0' ?></td>
                                <td class="aksi">
                                    <a href="<?= BASE_URL ?>/modules/barang/edit?id=<?= $b['id'] ?>" class="btn btn-outline-warning btn-sm">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="#" class="btn btn-outline-danger btn-sm ml-1" data-delete="<?= BASE_URL ?>/process/barang/hapus?id=<?= $b['id'] ?>">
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
                        <th width="40">#</th>
                        <th>Kode</th>
                        <th class="text-center">Foto Barang</th>
                        <th>Nama Barang</th>
                        <th>Tipe</th>
                        <th class="text-center">Stok</th>
                        <th class="text-center">Stok Min</th>
                        <th class="text-center">Stok Max</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($printData)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-gray-500 py-4">Tidak ada data.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($printData as $b): ?>
                            <tr>
                                <td><?= $printNo++ ?></td>
                                <td class="font-weight-bold"><?= htmlspecialchars($b['kode_barang']) ?></td>
                                <td class="text-center">
                                    <?php if ($b['foto_barang'] !== null): ?>
                                        <img src="<?= BASE_URL ?>/uploads/barang/<?= $b['foto_barang'] ?>" alt="Foto Barang" class="img-fluid rounded" style="max-width: 50px;">
                                    <?php else : ?>
                                        <span class="badge bg-danger text-white text-uppercase fw-bold">
                                            Belum Ada Foto
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($b['nama_barang']) ?></td>
                                <td class="small"><?= htmlspecialchars($b['nama_tipe'] ?? '-') ?></td>
                                <td class="text-center"><?= $b['stok'] ?></td>
                                <td class="text-center small"><?= $b['stok_minimum'] ?></td>
                                <td class="text-center small"><?= $b['stok_maksimum'] ?? '0' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="bg-light font-weight-bold">
                            <td colspan="5" class="text-right">Total</td>
                            <td class="text-center"><?= $totalStok ?></td>
                            <td colspan="2"></td>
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
