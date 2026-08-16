<?php

// --- CATETAN KHUSUS PREDIKSI ---
// kolom 'persentase_abs_error' ga ada di DB, jadi kita hitung inline manual abs_error/nilai_aktual*100% kalo nilai aktual ada, kalo nol tampilin strip aja.
// Module ini juga generate rekomendasi pengadaan otomatis: kalo nilai_prediksi > stok_sekarang -> barang ditandai "Butuh Pengadaan".

// ---- VALIDASI PARAMETER GET ----
// id_barang_filter = dropdown pilih barang spesifik, search = cari nama barang.
// page default 1, per_page 10.
$id_barang_filter = isset($_GET['id_barang']) ? $_GET['id_barang'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;

// Query barang buat dropdown select form hitung prediksi + form filter.
// Dijalanin 2x (2 result set) karena yg pertama dipakai loop di form,
// kedua disimpan ke array buat lookup nama barang di filter info.
$sql_barang = "SELECT id, kode_barang, nama_barang, stok, satuan, stok_minimum FROM barang ORDER BY nama_barang";
$res_barang = mysqli_query($conn, $sql_barang);
$res_barang2 = mysqli_query($conn, $sql_barang);

// Simpan list barang ke array biar bisa di-loop berkali-kali tanpa query ulang.
$barang_list = [];
while ($b = mysqli_fetch_assoc($res_barang2)) {
    $barang_list[] = $b;
}

// ---- HITUNG AGGREGATE ERROR RATE GLOBAL (SEMUA PREDIKSI) ----
// AVG persentase error dihitung di SQL pake CASE WHEN: cuma baris yang nilai_aktual > 0 yang diikutin,
// kalo nilai_aktual nol / NULL diskip biar ga Division by Zero. Hasilnya di-round 2 desimal buat print-header.
$sql_agg_error = "SELECT COUNT(*) AS total_all_prediksi, COALESCE(AVG(abs_error),0) AS avg_abs_error, COALESCE(SUM(CASE WHEN nilai_aktual IS NOT NULL AND nilai_aktual > 0 THEN abs_error / NULLIF(nilai_aktual,0) * 100 ELSE NULL END),0) AS avg_persentase_error_hitung FROM prediksi";
$res_agg_error = mysqli_query($conn, $sql_agg_error);
$agg = mysqli_fetch_assoc($res_agg_error);
$aggregate_error_rate = round((float)$agg['avg_persentase_error_hitung'], 2);
$total_all_prediksi = (int)$agg['total_all_prediksi'];

// ---- BANGUN REKOMENDASI PENGADAAN (UNIQUE PER BARANG PER PERIODE) ----
// Query semua prediksi + barang, lalu di-loop unik (id_barang + periode_prediksi jadi key).
// Kalo nilai_prediksi > stok sekarang, dimasukin ke $unique_rek buat ditampilin di card rekomendasi.
$sql_rek_all = "SELECT p.*, b.nama_barang, b.kode_barang, b.stok, b.satuan
            FROM prediksi p
            LEFT JOIN barang b ON b.id = p.id_barang
            ORDER BY p.periode_prediksi DESC, p.id DESC";
$res_rek_all = mysqli_query($conn, $sql_rek_all);
$unique_rek = [];
$seen_rek = [];
while ($r = mysqli_fetch_assoc($res_rek_all)) {
    $key = $r['id_barang'] . '_' . $r['periode_prediksi'];
    if (!in_array($key, $seen_rek)) {
        $seen_rek[] = $key;
        if ((float)$r['nilai_prediksi'] > (int)$r['stok']) {
            $unique_rek[] = $r;
        }
    }
}
$total_rekomendasi = count($unique_rek);

// ---- BUILD WHERE QUERY FILTER PREDIKSI ----
// Prepared statement: id_barang (integer), search nama_barang (string LIKE).
$where = [];
$params = [];
$types = '';

if ($id_barang_filter !== '') {
    $where[] = "p.id_barang = ?";
    $params[] = $id_barang_filter;
    $types .= 'i';
}
if ($search) {
    $where[] = "b.nama_barang LIKE ?";
    $like = "%{$search}%";
    $params[] = $like;
    $types .= 's';
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ---- HITUNG TOTAL ROW BUAT PAGINATION ----
// COUNT(*) data prediksi yang sesuai filter, totalnya buat hitung jumlah halaman.
$sql_count = "SELECT COUNT(*) AS total FROM prediksi p
              LEFT JOIN barang b ON b.id = p.id_barang
              {$where_sql}";
$stmt_count = mysqli_prepare($conn, $sql_count);
if ($params) {
    mysqli_stmt_bind_param($stmt_count, $types, ...$params);
}
mysqli_stmt_execute($stmt_count);
$res_count = mysqli_stmt_get_result($stmt_count);
$total_data = mysqli_fetch_assoc($res_count)['total'];

// ---- PAGINATION HITUNG OFFSET ----
// total_pages = ceil, offset = (page-1)*per_page.
$total_pages = ceil($total_data / $per_page);
$offset = ($page - 1) * $per_page;

// ---- DATA SCREEN (LIMIT 10 PER HALAMAN) ----
// Query buat tampilan user di browser, pake pagination LIMIT + OFFSET.
$sql = "SELECT p.*, b.nama_barang, b.kode_barang, b.stok, b.satuan
        FROM prediksi p
        LEFT JOIN barang b ON b.id = p.id_barang
        {$where_sql}
        ORDER BY p.periode_prediksi DESC, p.id DESC
        LIMIT {$offset}, {$per_page}";
$stmt = mysqli_prepare($conn, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// ---- DATA PRINT (SEMUA DATA TANPA LIMIT) ----
// Query SAMA filter tapi tanpa LIMIT, biar kalo cetak PDF semua riwayat prediksi keluar lengkap.
$sql_print = "SELECT p.*, b.nama_barang, b.kode_barang, b.stok, b.satuan
              FROM prediksi p
              LEFT JOIN barang b ON b.id = p.id_barang
              {$where_sql}
              ORDER BY p.periode_prediksi DESC, p.id DESC";
$stmt_print = mysqli_prepare($conn, $sql_print);
if ($params) {
    mysqli_stmt_bind_param($stmt_print, $types, ...$params);
}
mysqli_stmt_execute($stmt_print);
$printData = mysqli_stmt_get_result($stmt_print);

// Helper format periode YYYY-MM jadi "Januari 2024" buat header + kolom table.
function format_periode($p) {
    if (!$p) return '-';
    $t = explode('-', $p);
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $bulan[(int)$t[1]] . ' ' . $t[0];
}

// ---- URL PAGINATION ----
// Semua param GET dibawa, cuma page diganti nomor halaman baru.
function build_query($page_num) {
    $get = $_GET;
    $get['page'] = $page_num;
    return BASE_URL . '/modules/prediksi/index?' . http_build_query($get);
}

?>
<div class="d-print-none">
<?php show_flash(); ?>
</div>

<div class="row form-card-wrap"><div class="col-12 px-0"><div class="card shadow mb-4 no-print d-print-none">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-calculator mr-2"></i>Hitung Prediksi Stok (Simple Moving Average)</h6>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/process/prediksi/hitung">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="text-sm font-weight-bold">Pilih Barang</label>
                    <select name="id_barang" class="form-control form-control-sm select2" required>
                        <option value="">Semua Barang</option>
                        <?php foreach ($barang_list as $brg): ?>
                            <option value="<?= $brg['id'] ?>">
                                <?= htmlspecialchars($brg['kode_barang']) ?> - <?= htmlspecialchars($brg['nama_barang']) ?>
                                (Stok: <?= $brg['stok'] ?> <?= $brg['satuan'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="text-sm font-weight-bold">Window Size (Bulan)</label>
                    <div class="mt-1">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="window_size" id="ws3" value="3" checked>
                            <label class="form-check-label text-sm" for="ws3">3</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="window_size" id="ws4" value="4">
                            <label class="form-check-label text-sm" for="ws4">4</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="window_size" id="ws6" value="6">
                            <label class="form-check-label text-sm" for="ws6">6</label>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="text-sm font-weight-bold">Periode Target</label>
                    <input type="month" name="periode_target" class="form-control form-control-sm" value="<?= date('Y-m', strtotime('+1 month')) ?>" required>
                </div>
                <div class="col-md-2 mb-3 d-flex align-items-end">
                    <button type="submit" name="hitung" class="btn btn-primary btn-sm">
                        <i class="fas fa-chart-line mr-1"></i>Hitung Prediksi
                    </button>
                </div>
            </div>
            <div class="text-xs text-muted mt-1"><i class="fas fa-info-circle mr-1"></i>SMA menggunakan data riwayat stok keluar bulan sebelumnya. Semakin besar window, semakin stabil prediksi.</div>
        </form>
    </div>
</div>

<div class="print-header d-none d-print-block" style="text-align:center; margin-bottom:1cm;">
    <h3>REKOMENDASI PENGADAAN BARANG</h3>
    <div style="font-size:10pt; margin-bottom:0.2cm;">
        Dicetak pada: <?= date('d-m-Y H:i:s') ?>
    </div>
    <div style="font-size:10pt;">
        Total Rekomendasi Pengadaan: <strong><?= $total_rekomendasi ?></strong> barang |
        Aggregate Error Rate: <strong><?= number_format($aggregate_error_rate, 2, ',', '.') ?>%</strong>
    </div>
</div>

<div class="card shadow mb-4 border-left-danger">
    <div class="card-header py-3 no-print d-print-none">
        <h6 class="m-0 font-weight-bold text-danger"><i class="fas fa-exclamation-triangle mr-2"></i>Rekomendasi Pengadaan Barang</h6>
    </div>
    <div class="card-body">
        <?php if (empty($unique_rek)): ?>
            <div class="text-center text-muted py-3">
                <i class="fas fa-check-circle text-success fa-2x mb-2"></i>
                <div class="font-weight-bold text-success">Stok mencukupi untuk semua prediksi.</div>
                <div class="text-sm">Tidak ada barang yang memerlukan pengadaan saat ini.</div>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($unique_rek as $ur): ?>
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="card border-danger h-100">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <div class="text-sm font-weight-bold text-dark"><?= htmlspecialchars($ur['nama_barang']) ?></div>
                                        <div class="text-xs text-muted"><?= htmlspecialchars($ur['kode_barang']) ?></div>
                                    </div>
                                    <span class="badge badge-danger">Perlu Pengadaan</span>
                                </div>
                                <div class="row text-sm no-gutters">
                                    <div class="col-6">
                                        <div class="text-muted">Stok Sekarang</div>
                                        <div class="font-weight-bold"><?= number_format($ur['stok'], 0, ',', '.') ?> <?= htmlspecialchars($ur['satuan']) ?></div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-muted">Prediksi (<?= format_periode($ur['periode_prediksi']) ?>)</div>
                                        <div class="font-weight-bold text-primary"><?= number_format($ur['nilai_prediksi'], 0, ',', '.') ?> <?= htmlspecialchars($ur['satuan']) ?></div>
                                    </div>
                                </div>
                                <div class="mt-2 pt-2 border-top">
                                    <div class="text-xs font-weight-bold text-danger">
                                        <i class="fas fa-arrow-up mr-1"></i>
                                        Kekurangan: <?= number_format($ur['nilai_prediksi'] - $ur['stok'], 0, ',', '.') ?> <?= htmlspecialchars($ur['satuan']) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between no-print d-print-none">
        <h6 class="m-0 font-weight-bold text-primary">Riwayat Hasil Prediksi Tersimpan</h6>
    </div>
    <div class="print-header d-none d-print-block" style="text-align:center; margin-bottom:1cm; margin-top:1cm;">
        <h3>RIWAYAT PREDIKSI STOK & REKOMENDASI PENGADAAN</h3>
        <div style="font-size:10pt; margin-bottom:0.2cm;">
            Dicetak pada: <?= date('d-m-Y H:i:s') ?>
        </div>
        <?php if ($id_barang_filter !== ''): ?>
        <?php
            $nama_barang_filter = '-';
            foreach ($barang_list as $bf) {
                if ((string)$bf['id'] === (string)$id_barang_filter) {
                    $nama_barang_filter = $bf['nama_barang'];
                    break;
                }
            }
        ?>
        <div style="font-size:10pt; margin-bottom:0.2cm;">
            Filter Barang: <strong><?= htmlspecialchars($nama_barang_filter) ?></strong>
        </div>
        <?php endif; ?>
        <?php if ($search): ?>
        <div style="font-size:10pt; margin-bottom:0.2cm;">
            Pencarian aktif: <strong><?= htmlspecialchars($search) ?></strong>
        </div>
        <?php endif; ?>
        <div style="font-size:10pt;">
            Total Data: <strong><?= $total_data ?></strong> |
            Total Rekomendasi: <strong><?= $total_rekomendasi ?></strong> |
            Aggregate Error Rate: <strong><?= number_format($aggregate_error_rate, 2, ',', '.') ?>%</strong>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/modules/prediksi/index" class="filter-form auto-submit mb-3 no-print d-print-none">
            <div class="row">
                <div class="col-md-5 mb-2">
                    <select name="id_barang" class="form-control form-control-sm select2">
                        <option value="">Semua Barang</option>
                        <?php while ($brg = mysqli_fetch_assoc($res_barang)): ?>
                            <option value="<?= $brg['id'] ?>" <?= (string)$id_barang_filter === (string)$brg['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($brg['nama_barang']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-5 mb-2">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari nama barang..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-2 mb-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search mr-1"></i>Cari</button>
                </div>
            </div>
        </form>

        <div class="table-responsive no-print d-print-none">
            <table class="table table-bordered table-sm table-hover text-sm" width="100%">
                <thead class="bg-light">
                    <tr>
                        <th class="text-center">No</th>
                        <th>Nama Barang</th>
                        <th>Periode Prediksi</th>
                        <th class="text-center">Window</th>
                        <th class="text-right">Nilai Aktual</th>
                        <th class="text-right">Nilai Prediksi</th>
                        <th class="text-right">Error</th>
                        <th class="text-right">Abs Error</th>
                        <th class="text-right">Persentase Error</th>
                        <th class="text-center">Status</th>
                        <th class="text-center no-print d-print-none">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_data === 0): ?>
                        <tr>
                            <td colspan="11" class="text-center text-muted py-4">Belum ada hasil prediksi. Silakan hitung prediksi di atas.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = $offset + 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <?php $butuh = (float)$row['nilai_prediksi'] > (int)$row['stok']; ?>
                            <tr>
                                <td class="text-center"><?= $no ?></td>
                                <td>
                                    <div class="font-weight-bold"><?= htmlspecialchars($row['nama_barang']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($row['kode_barang']) ?> · Stok: <?= $row['stok'] ?> <?= $row['satuan'] ?></small>
                                </td>
                                <td><?= format_periode($row['periode_prediksi']) ?></td>
                                <td class="text-center"><?= $row['window_size'] ?> bulan</td>
                                <td class="text-right"><?= $row['nilai_aktual'] !== null ? number_format($row['nilai_aktual'], 0, ',', '.') : '<span class="text-muted">-</span>' ?></td>
                                <td class="text-right font-weight-bold text-primary"><?= number_format($row['nilai_prediksi'], 0, ',', '.') ?></td>
                                <td class="text-right"><?= $row['error'] !== null ? number_format($row['error'], 2, ',', '.') : '<span class="text-muted">-</span>' ?></td>
                                <td class="text-right"><?= $row['abs_error'] !== null ? number_format($row['abs_error'], 2, ',', '.') : '<span class="text-muted">-</span>' ?></td>
                                <td class="text-right">
                                    <?php if ($row['nilai_aktual'] > 0): ?>
                                        <?= round((((float)$row['abs_error'] ?? 0) / (int)$row['nilai_aktual']) * 100, 2) ?>%
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($butuh): ?>
                                        <span class="badge badge-danger"><i class="fas fa-exclamation mr-1"></i>Butuh Pengadaan</span>
                                    <?php else: ?>
                                        <span class="badge badge-success"><i class="fas fa-check mr-1"></i>Aman</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center no-print d-print-none">
                                    <a href="#" data-delete="<?= BASE_URL ?>/process/prediksi/hapus?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm btn-tabel"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                        <?php $no++; endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="table-responsive d-none d-print-block">
            <table class="table table-bordered table-sm text-sm" width="100%" style="font-size:9pt;">
                <thead class="bg-light">
                    <tr>
                        <th class="text-center">No</th>
                        <th>Nama Barang</th>
                        <th>Periode Prediksi</th>
                        <th class="text-center">Window</th>
                        <th class="text-right">Nilai Aktual</th>
                        <th class="text-right">Nilai Prediksi</th>
                        <th class="text-right">Error</th>
                        <th class="text-right">Abs Error</th>
                        <th class="text-right">Persentase Error</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($printData) === 0): ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">Belum ada hasil prediksi.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no_print = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($printData)): ?>
                            <?php $butuh = (float)$row['nilai_prediksi'] > (int)$row['stok']; ?>
                            <tr>
                                <td class="text-center"><?= $no_print ?></td>
                                <td>
                                    <div class="font-weight-bold"><?= htmlspecialchars($row['nama_barang']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($row['kode_barang']) ?> · Stok: <?= $row['stok'] ?> <?= $row['satuan'] ?></small>
                                </td>
                                <td><?= format_periode($row['periode_prediksi']) ?></td>
                                <td class="text-center"><?= $row['window_size'] ?> bulan</td>
                                <td class="text-right"><?= $row['nilai_aktual'] !== null ? number_format($row['nilai_aktual'], 0, ',', '.') : '<span class="text-muted">-</span>' ?></td>
                                <td class="text-right font-weight-bold text-primary"><?= number_format($row['nilai_prediksi'], 0, ',', '.') ?></td>
                                <td class="text-right"><?= $row['error'] !== null ? number_format($row['error'], 2, ',', '.') : '<span class="text-muted">-</span>' ?></td>
                                <td class="text-right"><?= $row['abs_error'] !== null ? number_format($row['abs_error'], 2, ',', '.') : '<span class="text-muted">-</span>' ?></td>
                                <td class="text-right">
                                    <?php if ($row['nilai_aktual'] > 0): ?>
                                        <?= round((((float)$row['abs_error'] ?? 0) / (int)$row['nilai_aktual']) * 100, 2) ?>%
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($butuh): ?>
                                        Butuh Pengadaan
                                    <?php else: ?>
                                        Aman
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php $no_print++; endwhile; ?>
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

</div></div>
