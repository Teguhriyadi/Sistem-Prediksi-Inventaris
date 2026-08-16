<?php

// ---- VALIDASI PARAMETER GET FILTER / PENCARIAN ----
// id_kategori dari dropdown select, search dari input text cari kode/nama barang.
// Search di-trim biar spasi doang ga dianggap ada isinya.
$id_kategori = isset($_GET['id_kategori']) ? $_GET['id_kategori'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// ---- BUILD WHERE QUERY PAKAI PREPARED STATEMENT ----
// pake mysqli_prepare + bind_param biar aman dari SQL injection,
// ketik user nginput apapun di form gabisa inject query aneh.
// Types: i = integer (id_kategori), s = string (like search).
$where = [];
$params = [];
$types = '';

if ($id_kategori !== '') {
    $where[] = "b.id_kategori = ?";
    $params[] = $id_kategori;
    $types .= 'i';
}
if ($search) {
    $where[] = "(b.kode_barang LIKE ? OR b.nama_barang LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ---- DATA PRINT (SEMUA DATA BARANG TANPA PAGINATION) ----
// Querynya sama filter tapi ga dikasih LIMIT, biar waktu cetak PDF
// semua barang muncul lengkap, bukan cuma halaman pertama.
// Prepared statement sama dipake biar querynya konsisten dan aman.
$sql = "SELECT b.*, k.nama_kategori
        FROM barang b
        LEFT JOIN kategori_barang k ON k.id = b.id_kategori
        {$where_sql}
        ORDER BY b.nama_barang";
$stmt = mysqli_prepare($conn, $sql);
if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Query kategori_barang buat dropdown select filter,
// hasilnya disimpan ke array $res_kat_print biar bisa dipake ulang di loop cari nama kategori filter.
$sql_kat = "SELECT id, nama_kategori FROM kategori_barang ORDER BY nama_kategori";
$res_kat = mysqli_query($conn, $sql_kat);
$res_kat_print = [];
while ($k = mysqli_fetch_assoc($res_kat)) $res_kat_print[] = $k;

// Helper status stok: return array [label_text, css_class_badge]
// buat badge warna hijau aman, kuning tipis, merah habis.
function status_stok($stok, $stok_min) {
    if ($stok == 0) return ['Stok Habis', 'badge-stok-habis'];
    if ($stok <= $stok_min) return ['Stok Tipis', 'badge-stok-tipis'];
    return ['Aman', 'badge-stok-aman'];
}

// ---- AMBIL NAMA KATEGORI BUAT KETERANGAN DI PRINT HEADER ----
// kalo id_kategori keisi, cari namanya dari array list kategori,
// buat ditampilin di print header laporan.
$nama_kategori_filter = '';
if ($id_kategori !== '') {
    foreach ($res_kat_print as $k) {
        if ((string)$k['id'] === (string)$id_kategori) { $nama_kategori_filter = $k['nama_kategori']; break; }
    }
}

// ---- HITUNG TOTAL NILAI STOK (PRE-LOOP AGGREGATE + STORE DATA PRINT) ----
// Hitung total stok unit, total nilai beli (stok * harga_beli), total nilai jual (stok * harga_jual).
// Semua row juga disimpen ke array $barangDataPrint biar nanti pas render
// tabel print ga perlu query ulang lagi. Ini dipake untuk perhitungan di print-header juga.
$total_stok = 0;
$total_nilai_beli = 0;
$total_nilai_jual = 0;
$barangDataPrint = [];
mysqli_data_seek($result, 0);
while ($row = mysqli_fetch_assoc($result)) {
    $total_stok += (int)$row['stok'];
    $total_nilai_beli += (int)$row['stok'] * (int)$row['harga_beli'];
    $total_nilai_jual += (int)$row['stok'] * (int)$row['harga_jual'];
    $barangDataPrint[] = $row;
}
mysqli_data_seek($result, 0);
?>

<div class="d-print-none">
    <?php show_flash(); ?>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-file-alt mr-2"></i>Laporan Data Barang
        </h6>
    </div>

    <div class="print-header d-none d-print-block mb-3 pb-2 border-bottom">
        <h3 class="font-weight-bold mb-1 text-dark">LAPORAN DATA BARANG</h3>
        <div class="small text-muted">
            Dicetak: <?= date('d-m-Y H:i:s') ?>
            <?php if ($nama_kategori_filter): ?>· Kategori: <strong><?= htmlspecialchars($nama_kategori_filter) ?></strong><?php endif; ?>
            <?php if ($search): ?>· Pencarian: <strong><?= htmlspecialchars($search) ?></strong><?php endif; ?>
        </div>
        <div class="small text-muted mt-1">
            Total Jenis Barang: <strong><?= count($barangDataPrint) ?></strong> ·
            Total Stok: <strong><?= number_format($total_stok, 0, ',', '.') ?></strong> ·
            Total Nilai Beli: <strong>Rp<?= number_format($total_nilai_beli, 0, ',', '.') ?></strong> ·
            Total Nilai Jual: <strong>Rp<?= number_format($total_nilai_jual, 0, ',', '.') ?></strong>
        </div>
    </div>

    <div class="card-body">
        <form method="GET" class="filter-form auto-submit mb-3 no-print d-print-none">
            <div class="row">
                <div class="col-md-4 mb-2">
                    <select name="id_kategori" class="form-control form-control-sm select2">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($res_kat_print as $k): ?>
                            <option value="<?= $k['id'] ?>" <?= (string)$id_kategori === (string)$k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5 mb-2">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari kode / nama barang..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-3 mb-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search mr-1"></i>Filter</button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-sm table-hover text-sm" width="100%">
                <thead class="bg-light">
                    <tr>
                        <th>No</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Satuan</th>
                        <th class="text-right">Stok</th>
                        <th class="text-right">Min Stok</th>
                        <th>Status</th>
                        <th class="text-right">Harga Beli</th>
                        <th class="text-right">Harga Jual</th>
                        <th>Lokasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; $tstok = 0; $tnilaibeli = 0; $tnilaijual = 0; ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <?php
                        [$label, $cls] = status_stok($row['stok'], $row['stok_minimum']);
                        $tstok += (int)$row['stok'];
                        $tnilaibeli += (int)$row['stok'] * (int)$row['harga_beli'];
                        $tnilaijual += (int)$row['stok'] * (int)$row['harga_jual'];
                        ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row['kode_barang']) ?></td>
                            <td class="font-weight-bold"><?= htmlspecialchars($row['nama_barang']) ?></td>
                            <td><?= htmlspecialchars($row['nama_kategori'] ?: '-') ?></td>
                            <td><?= htmlspecialchars($row['satuan']) ?></td>
                            <td class="text-right font-weight-bold"><?= number_format($row['stok'], 0, ',', '.') ?></td>
                            <td class="text-right"><?= number_format($row['stok_minimum'], 0, ',', '.') ?></td>
                            <td class="text-center"><span class="badge <?= $cls ?>"><?= $label ?></span></td>
                            <td class="text-right">Rp <?= number_format($row['harga_beli'], 0, ',', '.') ?></td>
                            <td class="text-right">Rp <?= number_format($row['harga_jual'], 0, ',', '.') ?></td>
                            <td><?= htmlspecialchars($row['lokasi_rak'] ?: '-') ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if ($no === 1): ?>
                        <tr><td colspan="11" class="text-center text-muted py-4">Tidak ada data barang.</td></tr>
                    <?php else: ?>
                        <tr class="bg-light font-weight-bold">
                            <td colspan="5" class="text-right">TOTAL</td>
                            <td class="text-right text-primary"><?= number_format($tstok, 0, ',', '.') ?></td>
                            <td colspan="2"></td>
                            <td class="text-right">Rp<?= number_format($tnilaibeli, 0, ',', '.') ?></td>
                            <td class="text-right">Rp<?= number_format($tnilaijual, 0, ',', '.') ?></td>
                            <td></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow mb-4 no-print d-print-none">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-pie mr-2"></i>Distribusi Stok per Kategori</h6>
    </div>
    <div class="card-body">
        <?php
        // --- GRAFIK DISTRIBUSI STOK PER KATEGORI BARANG ---
        // join kategori_barang left join barang, group by kategori, sum stok
        // urut by total stok desc, kalo sama urut nama kategori asc
        // label kategori panjang-panjang, jadi X-label dirotate -18deg + padB besar
        // warna biru #4e73df
        $sql_line = "SELECT k.id, k.nama_kategori, COALESCE(SUM(b.stok), 0) AS total_stok
                    FROM kategori_barang k LEFT JOIN barang b ON b.id_kategori = k.id
                    GROUP BY k.id, k.nama_kategori ORDER BY total_stok DESC, k.nama_kategori ASC";
        $res_line = mysqli_query($conn, $sql_line);
        $lineData = [];
        $pieTotal = 0;
        while ($r = mysqli_fetch_assoc($res_line)) {
            $lineData[] = $r;
            $pieTotal += (int)$r['total_stok'];
        }

        if (empty($lineData) || $pieTotal == 0):
        ?>
            <div class="text-center text-muted py-4 small">Belum ada data stok kategori.</div>
        <?php else:
            // batas atas Y yang enak dilihat
            $niceMax = svg_nice_max(max(1, ...array_column($lineData, 'total_stok')));
            $steps = 5;

            // dimensi + padding baru, padB 55 karena nama kategori panjang
            $W = 800;
            $H = 260;
            $padL = 70;
            $padR = 30;
            $padT = 30;
            $padB = 55;
            $n = count($lineData);

            // mapping data ke koordinat SVG
            $pts = [];
            $xLabels = [];
            foreach ($lineData as $i => $d) {
                $x = $padL + (($W - $padL - $padR) * ($i / max(1, $n - 1)));
                $y = $padT + (($H - $padT - $padB) * (1 - ((int)$d['total_stok'] / $niceMax)));
                $pts[] = [$x, $y, (int)$d['total_stok']];
                $xLabels[] = ['x' => $x, 'label' => $d['nama_kategori']];
            }

            // bikin smooth line + area gradient
            $bottomY = $H - $padB;
            $areaPath = svg_smooth_area_path($pts, $bottomY);
            $linePath = svg_smooth_path($pts);

            // garis grid + label angka Y (5 step, pasti angka unik ga dobel)
            $yLines = [];
            for ($s = 0; $s <= $steps; $s++) {
                $val = (int)round(($s / $steps) * $niceMax);
                $y = $padT + (($H - $padT - $padB) * (1 - ($s / $steps)));
                $yLines[] = ['y' => $y, 'val' => $val];
            }
        ?>
            <div class="line-chart-wrap">
                <svg class="line-chart-svg" viewBox="0 0 <?= $W ?> <?= $H ?>" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="areaGradBarang" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#4e73df" stop-opacity="0.25"/>
                            <stop offset="100%" stop-color="#4e73df" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <?php foreach ($yLines as $yl): ?>
                        <line class="line-grid" x1="<?= $padL ?>" y1="<?= $yl['y'] ?>" x2="<?= $W - $padR ?>" y2="<?= $yl['y'] ?>" />
                        <text x="<?= $padL - 8 ?>" y="<?= $yl['y'] + 4 ?>" text-anchor="end" font-size="11" font-family="Arial, sans-serif" fill="#6e707e"><?= number_format($yl['val'], 0, ',', '.') ?></text>
                    <?php endforeach; ?>
                    <path d="<?= $areaPath ?>" fill="url(#areaGradBarang)" />
                    <path d="<?= $linePath ?>" fill="none" stroke="#4e73df" stroke-width="2.5px" stroke-linejoin="round" stroke-linecap="round"/>
                    <?php foreach ($pts as $p): ?>
                        <circle cx="<?= $p[0] ?>" cy="<?= $p[1] ?>" r="3.2" fill="#fff" stroke="#4e73df" stroke-width="1.8"/>
                        <text x="<?= $p[0] ?>" y="<?= $p[1] - 10 ?>" text-anchor="middle" font-size="11" font-family="Arial, sans-serif" fill="#4e73df"><?= number_format($p[2], 0, ',', '.') ?></text>
                    <?php endforeach; ?>
                    <?php foreach ($xLabels as $xl): ?>
                        <text x="<?= $xl['x'] ?>" y="<?= $H - $padB + 18 ?>" text-anchor="end" transform="rotate(-18 <?= $xl['x'] ?> <?= $H - $padB + 18 ?>)" font-size="11" font-family="Arial, sans-serif" fill="#6e707e"><?= htmlspecialchars($xl['label']) ?></text>
                    <?php endforeach; ?>
                </svg>
            </div>
            <div class="gb-summary-row mt-2 border-top pt-2 justify-content-center">
                <span>Total Stok Semua Kategori: <strong class="text-primary"><?= number_format($pieTotal, 0, ',', '.') ?> unit</strong></span>
            </div>
        <?php endif; ?>
    </div>
</div>
