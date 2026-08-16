<?php
// ---- VALIDASI PARAMETER GET FILTER / PENCARIAN / PAGINATION ----
// search = input text cari multi kolom, filter_kategori = dropdown, page = nomor halaman.
// page pake max(1, ...) biar minimal 1, ga bisa minus atau nol.
// perPage default 10 baris per halaman, offset dihitung dari (page-1)*perPage.
$search = $_GET['search'] ?? '';
$filter_kategori = $_GET['filter_kategori'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Query kategori_barang buat dropdown select filter, disimpan ke array
// biar bisa dipake ulang nanti waktu nyari nama kategori berdasarkan id di filter info.
$kategoriList = [];
$resKat = mysqli_query($conn, "SELECT id, kode_kategori, nama_kategori FROM kategori_barang ORDER BY nama_kategori");
while ($k = mysqli_fetch_assoc($resKat)) $kategoriList[] = $k;

// ---- BUILD WHERE CLAUSE + JOIN TABLE ----
// Join kategori_barang biar bisa filter sekaligus tampilin nama_kategori.
// Pake mysqli_real_escape_string biar search input aman dari SQL injection.
$whereClauses = [];
$join = "LEFT JOIN kategori_barang k ON k.id = b.id_kategori";
if ($search !== '') {
    $like = '%' . mysqli_real_escape_string($conn, $search) . '%';
    $whereClauses[] = "(b.kode_barang LIKE '$like' OR b.nama_barang LIKE '$like' OR k.nama_kategori LIKE '$like' OR b.satuan LIKE '$like' OR b.lokasi_rak LIKE '$like')";
}
if ($filter_kategori !== '') {
    $fk = (int)$filter_kategori;
    $whereClauses[] = "b.id_kategori = $fk";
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
$res = mysqli_query($conn, "SELECT b.*, k.nama_kategori FROM barang b $join $where ORDER BY b.id DESC LIMIT $perPage OFFSET $offset");
while ($row = mysqli_fetch_assoc($res)) $data[] = $row;

// ---- DATA PRINT (SEMUA DATA TANPA PAGINATION) ----
// ini query SAMA filter nya tapi tanpa LIMIT biar kalo cetak PDF lengkap semuanya,
// cuma buat mode PRINT doang, screen view tetap LIMIT 10 per halaman ga diganggu.
$printData = [];
$sql_print = "SELECT b.*, k.nama_kategori FROM barang b $join $where ORDER BY b.id DESC";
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
// (pencarian / kategori), buat ditampilin di print-header laporan.
$tanggalCetak = date('d-m-Y H:i:s');
$filterInfo = [];
if ($search !== '') $filterInfo[] = 'Pencarian: ' . htmlspecialchars($search);
if ($filter_kategori !== '') {
    $namaKatFilter = '-';
    foreach ($kategoriList as $kk) {
        if ($kk['id'] == $filter_kategori) {
            $namaKatFilter = htmlspecialchars($kk['nama_kategori']);
            break;
        }
    }
    $filterInfo[] = 'Kategori: ' . $namaKatFilter;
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
                    <select name="filter_kategori" class="form-control form-control-sm select2">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($kategoriList as $k): ?>
                            <option value="<?= $k['id'] ?>" <?= $filter_kategori == $k['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($k['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group col-md mb-0">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari kode, nama, satuan, lokasi..." value="<?= htmlspecialchars($search) ?>">
                        <div class="input-group-append">
                            <?php if ($search !== '' || $filter_kategori !== ''): ?>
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
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Satuan</th>
                        <th class="text-center">Stok</th>
                        <th class="text-center">Stok Min</th>
                        <th class="text-right">Harga Beli</th>
                        <th>Lokasi</th>
                        <th width="130">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data)): ?>
                        <tr>
                            <td colspan="10" class="text-center text-gray-500 py-4">Tidak ada data.</td>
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
                                <td><?= htmlspecialchars($b['nama_barang']) ?></td>
                                <td class="small"><?= htmlspecialchars($b['nama_kategori'] ?? '-') ?></td>
                                <td class="small"><?= htmlspecialchars($b['satuan']) ?></td>
                                <td class="text-center">
                                    <span class="badge badge-<?= $stokBadge ?> badge-pill"><?= $b['stok'] ?></span>
                                </td>
                                <td class="text-center small"><?= $b['stok_minimum'] ?></td>
                                <td class="text-right small">Rp<?= number_format($b['harga_beli'], 0, ',', '.') ?></td>
                                <td class="small"><?= htmlspecialchars($b['lokasi_rak'] ?? '-') ?></td>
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
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Satuan</th>
                        <th class="text-center">Stok</th>
                        <th class="text-center">Stok Min</th>
                        <th class="text-right">Harga Beli</th>
                        <th>Lokasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($printData)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-gray-500 py-4">Tidak ada data.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($printData as $b): ?>
                            <tr>
                                <td><?= $printNo++ ?></td>
                                <td class="font-weight-bold"><?= htmlspecialchars($b['kode_barang']) ?></td>
                                <td><?= htmlspecialchars($b['nama_barang']) ?></td>
                                <td class="small"><?= htmlspecialchars($b['nama_kategori'] ?? '-') ?></td>
                                <td class="small"><?= htmlspecialchars($b['satuan']) ?></td>
                                <td class="text-center"><?= $b['stok'] ?></td>
                                <td class="text-center small"><?= $b['stok_minimum'] ?></td>
                                <td class="text-right small">Rp<?= number_format($b['harga_beli'], 0, ',', '.') ?></td>
                                <td class="small"><?= htmlspecialchars($b['lokasi_rak'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="bg-light font-weight-bold">
                            <td colspan="5" class="text-right">Total</td>
                            <td class="text-center"><?= $totalStok ?></td>
                            <td colspan="3"></td>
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
