<?php

// ---- VALIDASI PARAMETER GET FILTER TANGGAL ----
// default start = 1 bulan ini, end = hari ini. Format tanggal YYYY-MM-DD dari input type=date.
$tgl_start = isset($_GET['tgl_start']) ? $_GET['tgl_start'] : date('Y-m-01');
$tgl_end = isset($_GET['tgl_end']) ? $_GET['tgl_end'] : date('Y-m-d');

// ---- BUILD WHERE QUERY FILTER TANGGAL ----
// kalo salah satu tanggal keisi, masukin ke where clause tk.tanggal_keluar >= atau <=
$where = [];
if ($tgl_start) $where[] = "tk.tanggal_keluar >= '{$tgl_start}'";
if ($tgl_end) $where[] = "tk.tanggal_keluar <= '{$tgl_end}'";
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ---- DATA PRINT (SEMUA DATA TANPA LIMIT) ----
// query join transaksi keluar sama buat ambil kode, nama barang.
// laporan ga dipaginate, jadi result ini dipake buat screen view sama print sekaligus.
$sql = "SELECT tk.*, b.kode_barang, b.nama_barang, b.foto_barang
        FROM transaksi_keluar tk
        LEFT JOIN barang b ON b.id = tk.id_barang
        {$where_sql}
        ORDER BY tk.tanggal_keluar DESC, tk.id DESC";
$result = mysqli_query($conn, $sql);

// Closure format tanggal Indonesia singkat (contoh: 15 Agu 2024)
$fmt = function($t) {
    if (!$t) return '-';
    $x = explode('-', $t);
    $b = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return $x[2].' '.$b[(int)$x[1]].' '.$x[0];
};

$periodeLap = $fmt($tgl_start) . ' s/d ' . $fmt($tgl_end);

// ---- HITUNG AGGREGATE TOTAL JUMLAH SEBELUM LOOP TABEL ----
// buat ditampilin di print header (judul laporan atas) + di row total bawah table.
// pointer result di-reset ke 0 biar loop table kebaca semuanya.
$total_jumlah = 0;
mysqli_data_seek($result, 0);
while ($row = mysqli_fetch_assoc($result)) $total_jumlah += (int)$row['jumlah_keluar'];
mysqli_data_seek($result, 0);
?>

<div class="d-print-none">
    <?php show_flash(); ?>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-dolly mr-2"></i>Laporan Barang Keluar</h6>
    </div>

    <div class="print-header d-none d-print-block mb-3 pb-2 border-bottom">
        <h3 class="font-weight-bold mb-1 text-dark">LAPORAN BARANG KELUAR</h3>
        <div class="small text-muted">
            Periode: <strong><?= htmlspecialchars($periodeLap) ?></strong>
            · Dicetak: <?= date('d-m-Y H:i:s') ?>
        </div>
        <div class="small text-muted mt-1">
            Total Data: <strong><?= mysqli_num_rows($result) ?> transaksi</strong> ·
            Total Jumlah Barang Keluar: <strong><?= number_format($total_jumlah, 0, ',', '.') ?></strong>
        </div>
    </div>

    <div class="card-body">
        <form method="GET" class="filter-form auto-submit mb-3 no-print d-print-none">
            <div class="row">
                <div class="col-md-3 mb-2">
                    <label class="text-sm font-weight-bold">Tanggal Start</label>
                    <input type="date" name="tgl_start" class="form-control" value="<?= htmlspecialchars($tgl_start) ?>">
                </div>
                <div class="col-md-3 mb-2">
                    <label class="text-sm font-weight-bold">Tanggal End</label>
                    <input type="date" name="tgl_end" class="form-control" value="<?= htmlspecialchars($tgl_end) ?>">
                </div>
                <div class="col-md-6 mb-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search mr-1"></i>Tampilkan</button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-sm table-hover text-sm" width="100%">
                <thead class="bg-light">
                    <tr>
                        <th>No</th>
                        <th>Kode Transaksi</th>
                        <th>Tanggal</th>
                        <th class="text-center">Foto Barang</th>
                        <th>Nama Barang</th>
                        <th class="text-right">Jumlah</th>
                        <th>Tujuan</th>
                        <th>Penerima</th>
                        <th>No Permintaan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; $t_jumlah = 0; ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <?php $t_jumlah += (int)$row['jumlah_keluar']; ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td class="font-weight-bold"><?= htmlspecialchars($row['kode_transaksi']) ?></td>
                            <td><?= $fmt($row['tanggal_keluar']) ?></td>
                            <td class="text-center">
                                <?php if ($row['foto_barang'] !== null): ?>
                                    <img src="<?= BASE_URL ?>/uploads/barang/<?= $row['foto_barang'] ?>" alt="Foto Barang" class="img-fluid rounded" style="max-width: 30px;">
                                <?php else : ?>
                                    <span class="badge bg-danger text-white text-uppercase fw-bold">
                                        Belum Ada Foto
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="font-weight-bold"><?= htmlspecialchars($row['nama_barang']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($row['kode_barang']) ?></small>
                            </td>
                            <td class="text-right font-weight-bold text-danger"><?= number_format($row['jumlah_keluar'], 0, ',', '.') ?></td>
                            <td><?= htmlspecialchars($row['tujuan'] ?: '-') ?></td>
                            <td><?= htmlspecialchars($row['penerima'] ?: '-') ?></td>
                            <td><?= htmlspecialchars($row['no_permintaan'] ?: '-') ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if ($no === 1): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data transaksi keluar di periode ini.</td></tr>
                    <?php else: ?>
                        <tr class="bg-light font-weight-bold">
                            <td colspan="5" class="text-right">TOTAL BARANG KELUAR</td>
                            <td class="text-right text-danger"><?= number_format($t_jumlah, 0, ',', '.') ?></td>
                            <td colspan="4"></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow mb-4 no-print d-print-none">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-bar mr-2"></i>Barang Keluar per Bulan (6 Bulan Terakhir)</h6>
    </div>
    <div class="card-body">
        <?php
        // --- GRAFIK BARANG KELUAR 6 BULAN TERAKHIR ---
        // loop mundur 6 bulan, ambil label M Y, query sum jumlah_keluar per bulan
        // dimensi SVG 800x260, padding lapang, xlabel dirotate -18deg
        // warna merah #e74a3b, area gradient opacity 0.25
        $barData = [];
        $totalKeluarLap = 0;
        for ($i = 5; $i >= 0; $i--) {
            $periode = date('Y-m', strtotime("-$i month"));
            $label = date('M Y', strtotime("-$i month"));
            $q = mysqli_query($conn, "SELECT COALESCE(SUM(jumlah_keluar),0) AS jml FROM transaksi_keluar WHERE DATE_FORMAT(tanggal_keluar, '%Y-%m') = '{$periode}'");
            $r = mysqli_fetch_assoc($q);
            $barData[] = ['label' => $label, 'jml' => (int)$r['jml']];
            $totalKeluarLap += (int)$r['jml'];
        }
        // batas atas Y yang bagus di mata
        $niceMax = svg_nice_max(max(1, ...array_column($barData, 'jml')));
        $steps = 5;

        // dimensi + padding baru, udah lapang nih
        $W = 800;
        $H = 260;
        $padL = 70;
        $padR = 30;
        $padT = 30;
        $padB = 55;
        $n = count($barData);

        // mapping data ke koordinat SVG
        $pts = [];
        $xLabels = [];
        foreach ($barData as $i => $d) {
            $x = $padL + (($W - $padL - $padR) * ($i / max(1, $n - 1)));
            $y = $padT + (($H - $padT - $padB) * (1 - ((int)$d['jml'] / $niceMax)));
            $pts[] = [$x, $y, (int)$d['jml']];
            $xLabels[] = ['x' => $x, 'label' => $d['label']];
        }

        // bikin smooth path + area fill
        $bottomY = $H - $padB;
        $areaPath = svg_smooth_area_path($pts, $bottomY);
        $linePath = svg_smooth_path($pts);

        // garis grid + label angka Y 5 step
        $yLines = [];
        for ($s = 0; $s <= $steps; $s++) {
            $val = (int)round(($s / $steps) * $niceMax);
            $y = $padT + (($H - $padT - $padB) * (1 - ($s / $steps)));
            $yLines[] = ['y' => $y, 'val' => $val];
        }
        ?>
        <div class="gb-legend mb-3">
            <div><span class="sw keluar" style="background:#e74a3b;"></span>Jumlah Barang Keluar</div>
        </div>
        <div class="line-chart-wrap">
            <svg class="line-chart-svg" viewBox="0 0 <?= $W ?> <?= $H ?>" preserveAspectRatio="none">
                <defs>
                    <linearGradient id="areaGradKeluarLap" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#e74a3b" stop-opacity="0.25"/>
                        <stop offset="100%" stop-color="#e74a3b" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <?php foreach ($yLines as $yl): ?>
                    <line class="line-grid" x1="<?= $padL ?>" y1="<?= $yl['y'] ?>" x2="<?= $W - $padR ?>" y2="<?= $yl['y'] ?>" />
                    <text x="<?= $padL - 8 ?>" y="<?= $yl['y'] + 4 ?>" text-anchor="end" font-size="11" font-family="Arial, sans-serif" fill="#6e707e"><?= number_format($yl['val'], 0, ',', '.') ?></text>
                <?php endforeach; ?>
                <path d="<?= $areaPath ?>" fill="url(#areaGradKeluarLap)" />
                <path d="<?= $linePath ?>" fill="none" stroke="#e74a3b" stroke-width="2.5px" stroke-linejoin="round" stroke-linecap="round"/>
                <?php foreach ($pts as $p): ?>
                    <circle cx="<?= $p[0] ?>" cy="<?= $p[1] ?>" r="3.2" fill="#fff" stroke="#e74a3b" stroke-width="1.8"/>
                    <text x="<?= $p[0] ?>" y="<?= $p[1] - 10 ?>" text-anchor="middle" font-size="11" font-family="Arial, sans-serif" fill="#e74a3b"><?= number_format($p[2], 0, ',', '.') ?></text>
                <?php endforeach; ?>
                <?php foreach ($xLabels as $xl): ?>
                    <text x="<?= $xl['x'] ?>" y="<?= $H - $padB + 18 ?>" text-anchor="end" transform="rotate(-18 <?= $xl['x'] ?> <?= $H - $padB + 18 ?>)" font-size="11" font-family="Arial, sans-serif" fill="#6e707e"><?= htmlspecialchars($xl['label']) ?></text>
                <?php endforeach; ?>
            </svg>
        </div>
        <div class="gb-summary-row mt-2 border-top pt-2 justify-content-center">
            <span>Total Keluar 6 Bulan: <strong class="dot-keluar" style="color:#e74a3b;"><?= number_format($totalKeluarLap, 0, ',', '.') ?></strong></span>
        </div>
    </div>
</div>
