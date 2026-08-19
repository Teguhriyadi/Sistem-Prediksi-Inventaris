<?php

$tgl_start = isset($_GET['tgl_start']) ? $_GET['tgl_start'] : date('Y-m-01');
$tgl_end = isset($_GET['tgl_end']) ? $_GET['tgl_end'] : date('Y-m-d');

$where = [];
if ($tgl_start) $where[] = "tm.tanggal_masuk >= '{$tgl_start}'";
if ($tgl_end) $where[] = "tm.tanggal_masuk <= '{$tgl_end}'";
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT tm.*, b.kode_barang, b.nama_barang, b.foto_barang
        FROM transaksi_masuk tm
        LEFT JOIN barang b ON b.id = tm.id_barang
        {$where_sql}
        ORDER BY tm.tanggal_masuk DESC, tm.id DESC";
$result = mysqli_query($conn, $sql);

$fmt = function($t) {
    if (!$t) return '-';
    $x = explode('-', $t);
    $b = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return $x[2].' '.$b[(int)$x[1]].' '.$x[0];
};

$periodeLap = $fmt($tgl_start) . ' s/d ' . $fmt($tgl_end);

$total_jumlah = 0;
$total_nilai = 0;
mysqli_data_seek($result, 0);
while ($row = mysqli_fetch_assoc($result)) {
    $total_jumlah += (int)$row['jumlah_masuk'];
    $total_nilai += (float)$row['total_harga'];
}
mysqli_data_seek($result, 0);
?>

<div class="d-print-none">
    <?php show_flash(); ?>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-box-open mr-2"></i>Laporan Barang Masuk</h6>
    </div>

    <div class="print-header d-none d-print-block mb-3 pb-2 border-bottom">
        <h3 class="font-weight-bold mb-1 text-dark">LAPORAN BARANG MASUK</h3>
        <div class="small text-muted">
            Periode: <strong><?= htmlspecialchars($periodeLap) ?></strong>
            · Dicetak: <?= date('d-m-Y H:i:s') ?>
        </div>
        <div class="small text-muted mt-1">
            Total Data: <strong><?= mysqli_num_rows($result) ?> transaksi</strong> ·
            Total Jumlah Barang: <strong><?= number_format($total_jumlah, 0, ',', '.') ?></strong> ·
            Total Nilai: <strong>Rp <?= number_format($total_nilai, 0, ',', '.') ?></strong>
        </div>
    </div>

    <div class="card-body">
        <form method="GET" class="filter-form auto-submit mb-3 no-print d-print-none">
            <div class="row">
                <div class="col-md-3 mb-2">
                    <label class="text-sm font-weight-bold">Tgl Start</label>
                    <input type="date" name="tgl_start" class="form-control" value="<?= htmlspecialchars($tgl_start) ?>">
                </div>
                <div class="col-md-3 mb-2">
                    <label class="text-sm font-weight-bold">Tgl End</label>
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
                        <th class="text-right">Harga Satuan</th>
                        <th class="text-right">Total Harga</th>
                        <th>No Surat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; $t_jumlah = 0; $t_total = 0; ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <?php
                        $t_jumlah += (int)$row['jumlah_masuk'];
                        $t_total += (float)$row['total_harga'];
                        ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td class="font-weight-bold"><?= htmlspecialchars($row['kode_transaksi']) ?></td>
                            <td><?= $fmt($row['tanggal_masuk']) ?></td>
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
                            <td class="text-right font-weight-bold"><?= number_format($row['jumlah_masuk'], 0, ',', '.') ?></td>
                            <td class="text-right">Rp <?= number_format($row['harga_satuan'], 0, ',', '.') ?></td>
                            <td class="text-right font-weight-bold">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                            <td><?= htmlspecialchars($row['no_surat_jalan'] ?: '-') ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if ($no === 1): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data barang masuk pada periode ini.</td></tr>
                    <?php else: ?>
                        <tr class="bg-light font-weight-bold">
                            <td colspan="5" class="text-right">TOTAL</td>
                            <td class="text-right"><?= number_format($t_jumlah, 0, ',', '.') ?></td>
                            <td colspan="2" class="text-right">Total Nilai</td>
                            <td class="text-right">Rp <?= number_format($t_total, 0, ',', '.') ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$bln_a = [];
$masuk_data = [];
$masuk_labels = [];
$totalMasukLap = 0;
$totalNilaiLap = 0;
for ($i = 5; $i >= 0; $i--) {
    $bln = date('Y-m', strtotime("-{$i} month"));
    $bln_a[] = $bln;
    $labelT = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][(int)substr($bln,5,2)] . ' ' . substr($bln,0,4);
    $masuk_labels[] = $labelT;
    $sql_grafik = "SELECT COALESCE(SUM(jumlah_masuk),0) AS jml, COALESCE(SUM(total_harga),0) AS ttl
                   FROM transaksi_masuk
                   WHERE DATE_FORMAT(tanggal_masuk, '%Y-%m') = '{$bln}'";
    $rg = fetch_one(query($sql_grafik));
    $masuk_data[] = (int)$rg['jml'];
    $totalMasukLap += (int)$rg['jml'];
    $totalNilaiLap += (float)$rg['ttl'];
}

$niceMax = svg_nice_max(max(1, ...$masuk_data));
$steps = 5;
$W = 800;
$H = 260;
$padL = 70;
$padR = 30;
$padT = 30;
$padB = 55;
$n = count($masuk_data);

$pts = [];
$xLabels = [];
foreach ($masuk_data as $i => $v) {
    $x = $padL + (($W - $padL - $padR) * ($i / max(1, $n - 1)));
    $y = $padT + (($H - $padT - $padB) * (1 - ($v / $niceMax)));
    $pts[] = [$x, $y, $v];
    $xLabels[] = ['x' => $x, 'label' => $masuk_labels[$i]];
}

$bottomY = $H - $padB;
$areaPath = svg_smooth_area_path($pts, $bottomY);
$linePath = svg_smooth_path($pts);

$yLines = [];
for ($s = 0; $s <= $steps; $s++) {
    $val = (int)round(($s / $steps) * $niceMax);
    $y = $padT + (($H - $padT - $padB) * (1 - ($s / $steps)));
    $yLines[] = ['y' => $y, 'val' => $val];
}
?>

<div class="card shadow mb-4 no-print d-print-none">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-line mr-2"></i>Grafik Barang Masuk 6 Bulan Terakhir</h6>
    </div>
    <div class="card-body">
        <div class="line-chart-wrap">
            <svg class="line-chart-svg" viewBox="0 0 <?= $W ?> <?= $H ?>" preserveAspectRatio="none">
                <defs>
                    <linearGradient id="areaGradMasukLap" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#1cc88a" stop-opacity="0.25"/>
                        <stop offset="100%" stop-color="#1cc88a" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <?php foreach ($yLines as $yl): ?>
                    <line class="line-grid" x1="<?= $padL ?>" y1="<?= $yl['y'] ?>" x2="<?= $W - $padR ?>" y2="<?= $yl['y'] ?>" />
                    <text x="<?= $padL - 8 ?>" y="<?= $yl['y'] + 4 ?>" text-anchor="end" font-size="11" font-family="Arial, sans-serif" fill="#6e707e"><?= number_format($yl['val'], 0, ',', '.') ?></text>
                <?php endforeach; ?>
                <path d="<?= $areaPath ?>" fill="url(#areaGradMasukLap)" />
                <path d="<?= $linePath ?>" fill="none" stroke="#1cc88a" stroke-width="2.5px" stroke-linejoin="round" stroke-linecap="round"/>
                <?php foreach ($pts as $p): ?>
                    <circle cx="<?= $p[0] ?>" cy="<?= $p[1] ?>" r="3.2" fill="#fff" stroke="#1cc88a" stroke-width="1.8"/>
                    <text x="<?= $p[0] ?>" y="<?= $p[1] - 10 ?>" text-anchor="middle" font-size="11" font-family="Arial, sans-serif" fill="#1cc88a"><?= number_format($p[2], 0, ',', '.') ?></text>
                <?php endforeach; ?>
                <?php foreach ($xLabels as $xl): ?>
                    <text x="<?= $xl['x'] ?>" y="<?= $H - $padB + 18 ?>" text-anchor="end" transform="rotate(-18 <?= $xl['x'] ?> <?= $H - $padB + 18 ?>)" font-size="11" font-family="Arial, sans-serif" fill="#6e707e"><?= htmlspecialchars($xl['label']) ?></text>
                <?php endforeach; ?>
            </svg>
        </div>
        <div class="gb-legend small mt-2">
            <span class="mr-4"><i class="gb-dot gb-dot-masuk" style="background:#1cc88a;"></i> Barang Masuk (Unit)</span>
            <span>Total Masuk 6 Bln: <strong class="dot-masuk" style="color:#1cc88a;"><?= number_format($totalMasukLap, 0, ',', '.') ?></strong></span>
            <span class="ml-4">Total Nilai: <strong>Rp <?= number_format($totalNilaiLap, 0, ',', '.') ?></strong></span>
        </div>
    </div>
</div>
