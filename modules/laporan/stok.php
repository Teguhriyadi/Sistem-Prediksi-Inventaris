<?php

// ---- VALIDASI PARAMETER GET BULAN LAPORAN ----
// pake input type=month format YYYY-MM, defaultnya bulan ini. Dipake buat filter riwayat_stok per periode.
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');
$periode = $bulan . '-01';

// ---- BUILD WHERE + DATA PRINT SEMUA RIWAYAT STOK ----
// where clause pake DATE_FORMAT(r.periode, '%Y-%m') biar cocok dengan format bulan dari input.
// Join barang + tipe buat ambil nama barang, tipe.
// Tanpa LIMIT soalnya laporan rekap stok harus lengkap waktu dicetak PDF.
$sql = "SELECT r.*, b.kode_barang, b.nama_barang, b.foto_barang, k.nama_tipe
        FROM riwayat_stok r
        LEFT JOIN barang b ON b.id = r.id_barang
        LEFT JOIN tipe_barang k ON k.id = b.id_tipe
        WHERE DATE_FORMAT(r.periode, '%Y-%m') = '{$bulan}'
        ORDER BY b.nama_barang";
$result = mysqli_query($conn, $sql);

// Closure format bulan jadi "Januari 2024" buat header laporan.
$tgl_indo = function($b) {
    $t = explode('-', $b);
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $bulan[(int)$t[1]] . ' ' . $t[0];
};

// ---- HITUNG TOTAL AGGREGATE PRE-LOOP (STOK AWAL, MASUK, KELUAR, AKHIR) ----
// Nilai ini dipake di print-header buat ringkasan total rekap di atas judul,
// sekaligus dicocokkin dengan row total di bawah table biar angkanya sinkron.
$t_awal = 0; $t_masuk = 0; $t_keluar = 0; $t_akhir = 0;
mysqli_data_seek($result, 0);
while ($row = mysqli_fetch_assoc($result)) {
    $t_awal += (int)$row['stok_awal'];
    $t_masuk += (int)$row['jumlah_masuk'];
    $t_keluar += (int)$row['jumlah_keluar'];
    $t_akhir += (int)$row['stok_akhir'];
}
mysqli_data_seek($result, 0);
$periodeBulan = $tgl_indo($bulan);
?>

<div class="d-print-none">
    <?php show_flash(); ?>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-cubes mr-2"></i>Laporan Rekap Stok Bulanan - <?= htmlspecialchars($periodeBulan) ?></h6>
    </div>

    <div class="print-header d-none d-print-block mb-3 pb-2 border-bottom">
        <h3 class="font-weight-bold mb-1 text-dark">LAPORAN REKAP STOK BULANAN</h3>
        <div class="small text-muted">
            Periode: <strong><?= htmlspecialchars($periodeBulan) ?></strong>
            · Dicetak: <?= date('d-m-Y H:i:s') ?>
        </div>
        <div class="small text-muted mt-1">
            Total Jenis Barang: <strong><?= mysqli_num_rows($result) ?></strong> ·
            Stok Awal: <strong><?= number_format($t_awal, 0, ',', '.') ?></strong> ·
            Masuk: <strong class="text-success"><?= number_format($t_masuk, 0, ',', '.') ?></strong> ·
            Keluar: <strong class="text-danger"><?= number_format($t_keluar, 0, ',', '.') ?></strong> ·
            Stok Akhir: <strong class="text-primary"><?= number_format($t_akhir, 0, ',', '.') ?></strong>
        </div>
    </div>

    <div class="card-body">
        <form method="GET" class="filter-form auto-submit mb-3 no-print d-print-none">
            <div class="row">
                <div class="col-md-4 mb-2">
                    <label class="text-sm font-weight-bold">Pilih Bulan</label>
                    <input type="month" name="bulan" class="form-control" value="<?= htmlspecialchars($bulan) ?>">
                </div>
                <div class="col-md-4 mb-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-sync mr-1"></i>Tampilkan</button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-sm table-hover text-sm" width="100%">
                <thead class="bg-light">
                    <tr>
                        <th>No</th>
                        <th class="text-center">Foto Barang</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Tipe</th>
                        <th class="text-right">Stok Awal</th>
                        <th class="text-right">Masuk</th>
                        <th class="text-right">Keluar</th>
                        <th class="text-right">Stok Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; $tb_awal = 0; $tb_masuk = 0; $tb_keluar = 0; $tb_akhir = 0; ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <?php
                        $tb_awal += (int)$row['stok_awal'];
                        $tb_masuk += (int)$row['jumlah_masuk'];
                        $tb_keluar += (int)$row['jumlah_keluar'];
                        $tb_akhir += (int)$row['stok_akhir'];
                        ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td class="text-center">
                                <?php if ($row['foto_barang'] !== null): ?>
                                    <img src="<?= BASE_URL ?>/uploads/barang/<?= $row['foto_barang'] ?>" alt="Foto Barang" class="img-fluid rounded" style="max-width: 30px;">
                                <?php else : ?>
                                    <span class="badge bg-danger text-white text-uppercase fw-bold">
                                        Belum Ada Foto
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($row['kode_barang']) ?></td>
                            <td class="font-weight-bold"><?= htmlspecialchars($row['nama_barang']) ?></td>
                            <td><?= htmlspecialchars($row['nama_tipe'] ?: '-') ?></td>
                            <td class="text-right font-weight-bold"><?= number_format($row['stok_awal'], 0, ',', '.') ?></td>
                            <td class="text-right text-success font-weight-bold">+<?= number_format($row['jumlah_masuk'], 0, ',', '.') ?></td>
                            <td class="text-right text-danger font-weight-bold">-<?= number_format($row['jumlah_keluar'], 0, ',', '.') ?></td>
                            <td class="text-right font-weight-bold text-primary"><?= number_format($row['stok_akhir'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if ($no === 1): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">Belum ada riwayat stok pada periode ini. Lakukan transaksi masuk/keluar terlebih dahulu.</td></tr>
                    <?php else: ?>
                        <tr class="bg-light font-weight-bold">
                            <td colspan="5" class="text-right">TOTAL</td>
                            <td class="text-right"><?= number_format($tb_awal, 0, ',', '.') ?></td>
                            <td class="text-right text-success">+<?= number_format($tb_masuk, 0, ',', '.') ?></td>
                            <td class="text-right text-danger">-<?= number_format($tb_keluar, 0, ',', '.') ?></td>
                            <td class="text-right text-primary"><?= number_format($tb_akhir, 0, ',', '.') ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow mb-4 no-print d-print-none">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-line mr-2"></i>Tren Stok Akhir 6 Bulan Terakhir</h6>
    </div>
    <div class="card-body">
        <?php
        // --- GRAFIK TREN STOK AKHIR 6 BULAN TERAKHIR ---
        // loop mundur 6 bulan, ambil sum stok_akhir dari riwayat_stok per periode
        // kalo riwayat kosong tapi ada stok di tabel barang, pake fallback itu
        // warna biru #4e73df, padding cukup buat stok, xlabel dirotate biar ga numpuk
        $lineData = [];
        $lineLabels = [];
        for ($i = 5; $i >= 0; $i--) {
            $period = date('Y-m', strtotime("-$i month"));
            $label = date('M Y', strtotime("-$i month"));
            $lineLabels[] = $label;
            $q = mysqli_query($conn, "SELECT COALESCE(SUM(stok_akhir), 0) AS s FROM riwayat_stok WHERE DATE_FORMAT(periode, '%Y-%m') = '{$period}'");
            $row = mysqli_fetch_assoc($q);
            $lineData[] = (int)$row['s'];
        }
        // fallback kalo riwayat_stok belum keisi tapi barang udah ada stok (data lama)
        $fallbackTotal = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(stok), 0) AS s FROM barang"))['s'];
        if (array_sum($lineData) == 0 && $fallbackTotal > 0) {
            for ($i = 0; $i < count($lineData); $i++) {
                $lineData[$i] = (int)$fallbackTotal;
            }
        }
        $maxL = max(1, ...$lineData);
        $niceL = svg_nice_max($maxL);
        $steps = 5;

        // dimensi SVG baru + padding lapang
        $W = 800;
        $H = 260;
        $padL = 70;
        $padR = 30;
        $padT = 30;
        $padB = 55;
        $n = count($lineData);
        // mapping koordinat point + label X
        $pts = [];
        $xLabels = [];
        foreach ($lineData as $i => $v) {
            $x = $padL + (($W - $padL - $padR) * ($i / max(1, $n - 1)));
            $y = $padT + (($H - $padT - $padB) * (1 - ($v / $niceL)));
            $pts[] = [$x, $y, $v];
            $xLabels[] = ['x' => $x, 'label' => $lineLabels[$i]];
        }
        // bikin path smooth + area fill gradient
        $bottomY = $H - $padB;
        $areaPath = svg_smooth_area_path($pts, $bottomY);
        $linePathSVG = svg_smooth_path($pts);

        // y-ticks 5 step, angka Y pasti ga dobel deh
        $yLines = [];
        for ($s = 0; $s <= $steps; $s++) {
            $val = (int)round(($s / $steps) * $niceL);
            $y = $padT + (($H - $padT - $padB) * (1 - ($s / $steps)));
            $yLines[] = ['y' => $y, 'val' => $val];
        }
        ?>
        <div class="line-chart-wrap">
            <svg class="line-chart-svg" viewBox="0 0 <?= $W ?> <?= $H ?>" preserveAspectRatio="none">
                <defs>
                    <linearGradient id="areaGradStok" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#4e73df" stop-opacity="0.25"/>
                        <stop offset="100%" stop-color="#4e73df" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <?php foreach ($yLines as $yl): ?>
                    <line class="line-grid" x1="<?= $padL ?>" y1="<?= $yl['y'] ?>" x2="<?= $W - $padR ?>" y2="<?= $yl['y'] ?>" />
                    <text x="<?= $padL - 8 ?>" y="<?= $yl['y'] + 4 ?>" text-anchor="end" font-size="11" font-family="Arial, sans-serif" fill="#6e707e"><?= number_format($yl['val'], 0, ',', '.') ?></text>
                <?php endforeach; ?>
                <path d="<?= $areaPath ?>" fill="url(#areaGradStok)" />
                <path d="<?= $linePathSVG ?>" fill="none" stroke="#4e73df" stroke-width="2.5px" stroke-linejoin="round" stroke-linecap="round"/>
                <?php foreach ($pts as $p): ?>
                    <circle cx="<?= $p[0] ?>" cy="<?= $p[1] ?>" r="3.2" fill="#fff" stroke="#4e73df" stroke-width="1.8"/>
                    <text x="<?= $p[0] ?>" y="<?= $p[1] - 10 ?>" text-anchor="middle" font-size="11" font-family="Arial, sans-serif" fill="#4e73df"><?= number_format($p[2], 0, ',', '.') ?></text>
                <?php endforeach; ?>
                <?php foreach ($xLabels as $xl): ?>
                    <text x="<?= $xl['x'] ?>" y="<?= $H - $padB + 18 ?>" text-anchor="end" transform="rotate(-18 <?= $xl['x'] ?> <?= $H - $padB + 18 ?>)" font-size="11" font-family="Arial, sans-serif" fill="#6e707e"><?= htmlspecialchars($xl['label']) ?></text>
                <?php endforeach; ?>
            </svg>
        </div>
        <div class="gb-summary-row text-center justify-content-center mt-1">
            <span>Rata-rata 6 bulan: <strong class="text-primary"><?= number_format((int)(array_sum($lineData) / max(1, $n)), 0, ',', '.') ?></strong></span>
        </div>
    </div>
</div>
