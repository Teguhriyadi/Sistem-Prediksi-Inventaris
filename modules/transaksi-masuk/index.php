<?php
// ---- VALIDASI PARAMETER GET FILTER / PENCARIAN / PAGINATION ----
// cek param tanggal start sama end, pake format input date YYYY-MM-DD.
// id_supplier dari dropdown, search untuk kode transaksi / nama barang / nama supplier.
// page default 1, per_page 10 baris per halaman.
$tgl_start = isset($_GET['tgl_start']) ? $_GET['tgl_start'] : '';
$tgl_end = isset($_GET['tgl_end']) ? $_GET['tgl_end'] : '';
$id_supplier = isset($_GET['id_supplier']) ? $_GET['id_supplier'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;

// ---- BUILD WHERE QUERY PAKAI PREPARED STATEMENT ----
// Semua where clause + param disimpan terpisah, lalu di-bind pake mysqli_stmt_bind_param.
// Types string: s = string (tanggal, search), i = integer (id_supplier).
// Ini aman dari SQL injection, apapun input user di GET.
$where = [];
$params = [];
$types = '';

if ($tgl_start) {
    $where[] = "tm.tanggal_masuk >= ?";
    $params[] = $tgl_start;
    $types .= 's';
}
if ($tgl_end) {
    $where[] = "tm.tanggal_masuk <= ?";
    $params[] = $tgl_end;
    $types .= 's';
}
if ($id_supplier !== '') {
    $where[] = "tm.id_supplier = ?";
    $params[] = $id_supplier;
    $types .= 'i';
}
if ($search) {
    $where[] = "(tm.kode_transaksi LIKE ? OR b.nama_barang LIKE ? OR s.nama_supplier LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ---- HITUNG TOTAL ROW BUAT PAGINATION ----
// Prepared statement sama where clause, hitung COUNT(*) dari semua transaksi yang match.
$sql_count = "SELECT COUNT(*) AS total FROM transaksi_masuk tm
              LEFT JOIN supplier s ON s.id = tm.id_supplier
              LEFT JOIN barang b ON b.id = tm.id_barang
              {$where_sql}";
$stmt_count = mysqli_prepare($conn, $sql_count);
if ($params) {
    mysqli_stmt_bind_param($stmt_count, $types, ...$params);
}
mysqli_stmt_execute($stmt_count);
$res_count = mysqli_stmt_get_result($stmt_count);
$total_data = mysqli_fetch_assoc($res_count)['total'];

// ---- HITUNG AGGREGATE TOTAL NILAI SEBELUM LOOP ----
// Hitung SUM jumlah_masuk + SUM total_harga SEMUA data (bukan cuma halaman aktif).
// Ini butuh buat ditampilin di print-header judul laporan + row total bawah table.
// Prepared statement pake param & types SAMA biar hasilnya konsisten dengan filter aktif.
$sql_agg = "SELECT SUM(tm.jumlah_masuk) AS total_jumlah, SUM(tm.total_harga) AS total_nilai
            FROM transaksi_masuk tm
            LEFT JOIN supplier s ON s.id = tm.id_supplier
            LEFT JOIN barang b ON b.id = tm.id_barang
            {$where_sql}";
$stmt_agg = mysqli_prepare($conn, $sql_agg);
if ($params) {
    mysqli_stmt_bind_param($stmt_agg, $types, ...$params);
}
mysqli_stmt_execute($stmt_agg);
$res_agg = mysqli_stmt_get_result($stmt_agg);
$agg = mysqli_fetch_assoc($res_agg);
$print_total_jumlah = (int)($agg['total_jumlah'] ?? 0);
$print_total_nilai = (int)($agg['total_nilai'] ?? 0);

// ---- PAGINATION HITUNG OFFSET ----
// total_pages = ceil bagi, offset = (page-1)*per_page buat LIMIT SQL.
$total_pages = ceil($total_data / $per_page);
$offset = ($page - 1) * $per_page;

// ---- DATA SCREEN (LIMIT 10 PER HALAMAN) ----
// Query buat tampilan user di browser, ada LIMIT + OFFSET pagination.
$sql = "SELECT tm.*, s.nama_supplier, b.nama_barang, b.satuan
        FROM transaksi_masuk tm
        LEFT JOIN supplier s ON s.id = tm.id_supplier
        LEFT JOIN barang b ON b.id = tm.id_barang
        {$where_sql}
        ORDER BY tm.tanggal_masuk DESC, tm.id DESC
        LIMIT {$offset}, {$per_page}";
$stmt = mysqli_prepare($conn, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Query supplier buat dropdown filter di form.
$sql_supplier = "SELECT id, nama_supplier FROM supplier ORDER BY nama_supplier";
$res_supplier = mysqli_query($conn, $sql_supplier);

// Helper format tanggal Indonesia (15 Agustus 2024), shared sama table + print header.
function format_indo($tanggal) {
    if (!$tanggal) return '-';
    $t = explode('-', $tanggal);
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $t[2] . ' ' . $bulan[(int)$t[1]] . ' ' . $t[0];
}

// ---- PAGINATION BUILD QUERY URL ----
// Ambil semua $_GET, replace page ke nomor halaman tujuan, terus http_build_query.
// Semua filter/tanggal/search tetep kebawa pas pindah halaman.
function build_query($page_num) {
    $get = $_GET;
    $get['page'] = $page_num;
    return BASE_URL . '/modules/transaksi-masuk/index?' . http_build_query($get);
}

// ---- AMBIL NAMA SUPPLIER BUAT PRINT HEADER ----
// Kalo id_supplier keisi, prepared statement cari nama_supplier buat keterangan filter.
$nama_supplier_filter = '';
if ($id_supplier !== '') {
    $stmt_sup = mysqli_prepare($conn, "SELECT nama_supplier FROM supplier WHERE id = ?");
    mysqli_stmt_bind_param($stmt_sup, 'i', $id_supplier);
    mysqli_stmt_execute($stmt_sup);
    $res_sup = mysqli_stmt_get_result($stmt_sup);
    $sup_row = mysqli_fetch_assoc($res_sup);
    $nama_supplier_filter = $sup_row['nama_supplier'] ?? '';
}

// ---- BUILD TEXT PERIODE + SEARCH UNTUK PRINT HEADER ----
// 4 kemungkinan: start+end lengkap, cuma start, cuma end, atau ga ada (semua periode).
// Search di-quote biar jelas batasnya di print-header.
$periode_text = '';
if ($tgl_start && $tgl_end) {
    $periode_text = format_indo($tgl_start) . ' s/d ' . format_indo($tgl_end);
} elseif ($tgl_start) {
    $periode_text = 'Mulai ' . format_indo($tgl_start);
} elseif ($tgl_end) {
    $periode_text = 'Sampai ' . format_indo($tgl_end);
} else {
    $periode_text = 'Semua periode';
}

$dicetak_tanggal = format_indo(date('Y-m-d')) . ' ' . date('H:i:s');
$search_text = $search ? 'Pencarian: "' . htmlspecialchars($search) . '"' : '';

?>
<div class="d-print-none">
<?php show_flash(); ?>
</div>

<div class="card shadow mb-4 no-print d-print-none">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-filter mr-2"></i>Filter &amp; Pencarian</h6>
    </div>
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/modules/transaksi-masuk/index" class="filter-form auto-submit">
            <div class="row">
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold text-sm">Tanggal Start</label>
                    <input type="date" name="tgl_start" class="form-control form-control-sm" value="<?= htmlspecialchars($tgl_start) ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="small font-weight-bold text-sm">Tanggal End</label>
                    <input type="date" name="tgl_end" class="form-control form-control-sm" value="<?= htmlspecialchars($tgl_end) ?>">
                </div>
                <div class="col-md-3 mb-2">
                    <label class="small font-weight-bold text-sm">Supplier</label>
                    <select name="id_supplier" class="form-control form-control-sm select2">
                        <option value="">Semua</option>
                        <?php while ($sup = mysqli_fetch_assoc($res_supplier)): ?>
                            <option value="<?= $sup['id'] ?>" <?= (string)$id_supplier === (string)$sup['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($sup['nama_supplier']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <label class="small font-weight-bold text-sm">Cari</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Kode / Barang / Supplier" value="<?= htmlspecialchars($search) ?>">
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
        <h6 class="m-0 font-weight-bold text-primary">Daftar Transaksi Barang Masuk</h6>
        <div>
            <a href="<?= BASE_URL ?>/modules/transaksi-masuk/tambah" class="btn btn-primary btn-sm no-print d-print-none">
                <i class="fas fa-plus mr-1"></i>Tambah Transaksi
            </a>
        </div>
    </div>
    <div class="print-header d-none d-print-block mb-3 pb-2 border-bottom">
        <h3 class="mb-1">DAFTAR TRANSAKSI BARANG MASUK</h3>
        <small class="text-muted">
            Dicetak tanggal: <?= $dicetak_tanggal ?> |
            Periode: <?= $periode_text ?>
            <?php if ($nama_supplier_filter): ?> | Supplier: <?= htmlspecialchars($nama_supplier_filter) ?><?php endif; ?>
            <?php if ($search_text): ?> | <?= $search_text ?><?php endif; ?>
            <br>
            Total data: <?= $total_data ?> transaksi | Total unit barang: <?= number_format($print_total_jumlah, 0, ',', '.') ?> | Total nilai: Rp <?= number_format($print_total_nilai, 0, ',', '.') ?>
        </small>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-sm table-hover text-sm" width="100%">
                <thead class="bg-light">
                    <tr>
                        <th class="text-center">No</th>
                        <th>Kode Transaksi</th>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th>Nama Barang</th>
                        <th class="text-right">Jumlah</th>
                        <th>Satuan</th>
                        <th class="text-right">Harga Satuan</th>
                        <th class="text-right">Total</th>
                        <th class="text-center no-print d-print-none">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_data === 0): ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">Tidak ada data transaksi masuk.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = $offset + 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="text-center"><?= $no ?></td>
                                <td class="font-weight-bold"><?= htmlspecialchars($row['kode_transaksi']) ?></td>
                                <td><?= format_indo($row['tanggal_masuk']) ?></td>
                                <td><?= htmlspecialchars($row['nama_supplier'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                <td class="text-right"><?= number_format($row['jumlah_masuk'], 0, ',', '.') ?></td>
                                <td><?= htmlspecialchars($row['satuan']) ?></td>
                                <td class="text-right">Rp <?= number_format($row['harga_satuan'], 0, ',', '.') ?></td>
                                <td class="text-right font-weight-bold">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                                <td class="text-center no-print d-print-none">
                                    <a href="<?= BASE_URL ?>/modules/transaksi-masuk/detail?id=<?= $row['id'] ?>" class="btn btn-info btn-sm btn-tabel"><i class="fas fa-eye"></i></a>
                                    <a href="#" data-delete="<?= BASE_URL ?>/process/transaksi-masuk/hapus?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm btn-tabel"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                        <?php $no++; endwhile; ?>
                        <tr class="bg-light font-weight-bold">
                            <td colspan="5" class="text-right">TOTAL</td>
                            <td class="text-right"><?= number_format($print_total_jumlah, 0, ',', '.') ?></td>
                            <td></td>
                            <td></td>
                            <td class="text-right">Rp <?= number_format($print_total_nilai, 0, ',', '.') ?></td>
                            <td class="no-print d-print-none"></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="d-print-none">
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
