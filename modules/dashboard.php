<?php
$totalBarang = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang"))['total'];
$totalNilaiStok = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(stok * harga_beli) AS total FROM barang"))['total'];
$totalNilaiStok = $totalNilaiStok ?? 0;
$stokMenipis = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang WHERE stok <= stok_minimum"))['total'];

$bulanIni = date('Y-m');
$transaksiMasuk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi_masuk WHERE DATE_FORMAT(tanggal_masuk, '%Y-%m') = '$bulanIni'"))['total'];
$transaksiKeluar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi_keluar WHERE DATE_FORMAT(tanggal_keluar, '%Y-%m') = '$bulanIni'"))['total'];
$transaksiBulanIni = $transaksiMasuk + $transaksiKeluar;

$barangMenipis = [];
$res = mysqli_query($conn, "SELECT b.*, k.nama_kategori FROM barang b LEFT JOIN kategori_barang k ON k.id = b.id_kategori WHERE b.stok <= b.stok_minimum ORDER BY b.stok ASC LIMIT 5");
while ($row = mysqli_fetch_assoc($res)) $barangMenipis[] = $row;

$grafikData = [];
for ($i = 5; $i >= 0; $i--) {
    $periode = date('Y-m', strtotime("-$i month"));
    $label = date('M Y', strtotime("-$i month"));
    $m = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(jumlah_masuk), 0) AS jml FROM transaksi_masuk WHERE DATE_FORMAT(tanggal_masuk, '%Y-%m') = '$periode'"))['jml'];
    $k = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(jumlah_keluar), 0) AS jml FROM transaksi_keluar WHERE DATE_FORMAT(tanggal_keluar, '%Y-%m') = '$periode'"))['jml'];
    $grafikData[] = ['label' => $label, 'masuk' => $m, 'keluar' => $k];
}
$maxGrafik = 1;
foreach ($grafikData as $d) {
    $maxGrafik = max($maxGrafik, $d['masuk'], $d['keluar']);
}

$userAktif = $currentUser['nama_lengkap'] ?? '-';
$roleAktif = $currentUser['role'] ?? '-';
?>

<?php show_flash(); ?>

<div class="row">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Data Barang</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($totalBarang, 0, ',', '.') ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-cubes fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Nilai Stok</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">Rp<?= number_format($totalNilaiStok, 0, ',', '.') ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Stok Menipis</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($stokMenipis, 0, ',', '.') ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Transaksi Bulan Ini</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($transaksiBulanIni, 0, ',', '.') ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-exchange-alt fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-exclamation-circle mr-2"></i>5 Barang Stok Menipis</h6>
            </div>
            <div class="card-body">
                <?php if (empty($barangMenipis)): ?>
                    <div class="text-center text-gray-500 py-4 small">Tidak ada stok menipis.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-borderless mb-0">
                            <tbody>
                                <?php foreach ($barangMenipis as $idx => $b): ?>
                                    <tr>
                                        <td class="align-middle" width="40">
                                            <span class="text-gray-500 small"><?= $idx + 1 ?>.</span>
                                        </td>
                                        <td class="align-middle">
                                            <div class="font-weight-bold text-gray-800 small"><?= htmlspecialchars($b['nama_barang']) ?></div>
                                            <div class="text-xs text-gray-500"><?= htmlspecialchars($b['kode_barang']) ?> · <?= htmlspecialchars($b['nama_kategori'] ?? '-') ?></div>
                                        </td>
                                        <td class="align-middle text-right">
                                            <?php
                                            $badgeClass = 'warning';
                                            if ($b['stok'] == 0) $badgeClass = 'danger';
                                            ?>
                                            <span class="badge badge-<?= $badgeClass ?> badge-pill">
                                                Stok: <?= $b['stok'] ?> / <?= $b['stok_minimum'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (isset($isSPL) && $isSPL): ?>
        <div class="card shadow">
            <div class="card-header py-3 d-flex align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-user-circle mr-2"></i>Info Pengguna Aktif</h6>
                <a href="<?= BASE_URL ?>/process/maintenance/rebuild-stok?back=<?= urlencode('/modules/dashboard') ?>"
                   onclick="return confirm('Rekalkulasi stok & riwayat semua barang dari data transaksi? Lanjutkan jika stok lama belum terhitung otomatis.');"
                   class="btn btn-outline-secondary btn-xs px-2 py-1 text-xs"
                   title="Rekalkulasi semua stok barang dari riwayat transaksi jika data lama tidak sinkron.">
                    <i class="fas fa-sync-alt mr-1"></i>Sinkron Stok/Riwayat
                </a>
            </div>
            <div class="card-body py-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center text-white font-weight-bold" style="width:2.5rem;height:2.5rem;">
                        <?= strtoupper(substr($userAktif, 0, 1)) ?>
                    </div>
                    <div class="ml-3">
                        <div class="font-weight-bold text-gray-800 small"><?= htmlspecialchars($userAktif) ?></div>
                        <div class="text-xs text-gray-500"><?= htmlspecialchars($roleAktif) ?></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-6 mb-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-bar mr-2"></i>Masuk vs Keluar (6 Bulan)</h6>
            </div>
            <div class="card-body">

                <div class="gb-legend">
                    <div><span class="sw masuk" style="background:#1cc88a;"></span>Barang Masuk</div>
                    <div><span class="sw keluar" style="background:#e74a3b;"></span>Barang Keluar</div>
                </div>

                <?php
                // --- GRAFIK MULTI-LINE MASUK VS KELUAR 6 BULAN (DASHBOARD) ---
                // 2 series data: barang MASUK (hijau #1cc88a) + barang KELUAR (merah #e74a3b)
                // niceMax dari max kedua series biar skala Y sama untuk keduanya
                // 2 defs linearGradient TERSEPISAH (id unik), 2 set path area + 2 set path line
                // 2 set circle point (warna sesuai series), 2 set text value (posisi offset beda biar ga overlap)
                // xlabel dirotate -18deg, font inline tanpa class rem
                $maxGB = 1;
                $totalMasukAll = 0;
                $totalKeluarAll = 0;
                foreach ($grafikData as $d) {
                    $maxGB = max($maxGB, (int)$d['masuk'], (int)$d['keluar']);
                    $totalMasukAll += (int)$d['masuk'];
                    $totalKeluarAll += (int)$d['keluar'];
                }
                // batas atas Y yang bagus (dibulatkan ke angka cantik)
                $niceMaxGB = svg_nice_max($maxGB);
                $steps = 5;

                // dimensi SVG 800x260 + padding lapang!
                $W = 800;
                $H = 260;
                $padL = 70;
                $padR = 30;
                $padT = 30;
                $padB = 55;
                $n = count($grafikData);

                // mapping 2 series ke koordinat, 1 set posisi X shared
                $ptsMasuk = [];
                $ptsKeluar = [];
                $xLabels = [];
                foreach ($grafikData as $i => $d) {
                    $x = $padL + (($W - $padL - $padR) * ($i / max(1, $n - 1)));
                    $yMasuk = $padT + (($H - $padT - $padB) * (1 - ((int)$d['masuk'] / $niceMaxGB)));
                    $yKeluar = $padT + (($H - $padT - $padB) * (1 - ((int)$d['keluar'] / $niceMaxGB)));
                    $ptsMasuk[] = [$x, $yMasuk, (int)$d['masuk']];
                    $ptsKeluar[] = [$x, $yKeluar, (int)$d['keluar']];
                    $xLabels[] = ['x' => $x, 'label' => $d['label']];
                }

                // bikin smooth path + area untuk masing-masing series
                $bottomY = $H - $padB;
                $areaPathMasuk = svg_smooth_area_path($ptsMasuk, $bottomY);
                $linePathMasuk = svg_smooth_path($ptsMasuk);
                $areaPathKeluar = svg_smooth_area_path($ptsKeluar, $bottomY);
                $linePathKeluar = svg_smooth_path($ptsKeluar);

                // garis grid horizontal + label angka Y (5 step, pasti unik ga dobel)
                $yLines = [];
                for ($s = 0; $s <= $steps; $s++) {
                    $val = (int)round(($s / $steps) * $niceMaxGB);
                    $y = $padT + (($H - $padT - $padB) * (1 - ($s / $steps)));
                    $yLines[] = ['y' => $y, 'val' => $val];
                }
                ?>

                <div class="line-chart-wrap">
                    <svg class="line-chart-svg" viewBox="0 0 <?= $W ?> <?= $H ?>" preserveAspectRatio="none">
                        <defs>
                            <!-- gradient area MASUK (hijau) - id unik -->
                            <linearGradient id="areaGradMasukDash" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#1cc88a" stop-opacity="0.25"/>
                                <stop offset="100%" stop-color="#1cc88a" stop-opacity="0"/>
                            </linearGradient>
                            <!-- gradient area KELUAR (merah) - id unik -->
                            <linearGradient id="areaGradKeluarDash" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#e74a3b" stop-opacity="0.25"/>
                                <stop offset="100%" stop-color="#e74a3b" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <!-- grid + label Y -->
                        <?php foreach ($yLines as $yl): ?>
                            <line class="line-grid" x1="<?= $padL ?>" y1="<?= $yl['y'] ?>" x2="<?= $W - $padR ?>" y2="<?= $yl['y'] ?>" />
                            <text x="<?= $padL - 8 ?>" y="<?= $yl['y'] + 4 ?>" text-anchor="end" font-size="11" font-family="Arial, sans-serif" fill="#6e707e"><?= number_format($yl['val'], 0, ',', '.') ?></text>
                        <?php endforeach; ?>
                        <!-- area fill gradient 2 series -->
                        <path d="<?= $areaPathMasuk ?>" fill="url(#areaGradMasukDash)" />
                        <path d="<?= $areaPathKeluar ?>" fill="url(#areaGradKeluarDash)" />
                        <!-- garis line: stroke-width 2.5px, urutkan: keluar dulu biar masuk (warna kontras) diatas -->
                        <path d="<?= $linePathKeluar ?>" fill="none" stroke="#e74a3b" stroke-width="2.5px" stroke-linejoin="round" stroke-linecap="round"/>
                        <path d="<?= $linePathMasuk ?>" fill="none" stroke="#1cc88a" stroke-width="2.5px" stroke-linejoin="round" stroke-linecap="round"/>
                        <!-- point circle series KELUAR (merah) -->
                        <?php foreach ($ptsKeluar as $p): ?>
                            <circle cx="<?= $p[0] ?>" cy="<?= $p[1] ?>" r="3.2" fill="#fff" stroke="#e74a3b" stroke-width="1.8"/>
                        <?php endforeach; ?>
                        <!-- point circle series MASUK (hijau) -->
                        <?php foreach ($ptsMasuk as $p): ?>
                            <circle cx="<?= $p[0] ?>" cy="<?= $p[1] ?>" r="3.2" fill="#fff" stroke="#1cc88a" stroke-width="1.8"/>
                        <?php endforeach; ?>
                        <!-- text value diatas point: KELUAR offset sedikit keatas (biar ga tabrakan sama MASUK) -->
                        <?php foreach ($ptsKeluar as $p): ?>
                            <text x="<?= $p[0] ?>" y="<?= $p[1] - 20 ?>" text-anchor="middle" font-size="11" font-family="Arial, sans-serif" fill="#e74a3b"><?= number_format($p[2], 0, ',', '.') ?></text>
                        <?php endforeach; ?>
                        <!-- text value diatas point: MASUK offset -10 (standar) -->
                        <?php foreach ($ptsMasuk as $p): ?>
                            <text x="<?= $p[0] ?>" y="<?= $p[1] - 10 ?>" text-anchor="middle" font-size="11" font-family="Arial, sans-serif" fill="#1cc88a"><?= number_format($p[2], 0, ',', '.') ?></text>
                        <?php endforeach; ?>
                        <!-- label bulan di X-axis, dirotate -18deg biar ga tumpang tindih -->
                        <?php foreach ($xLabels as $xl): ?>
                            <text x="<?= $xl['x'] ?>" y="<?= $H - $padB + 18 ?>" text-anchor="end" transform="rotate(-18 <?= $xl['x'] ?> <?= $H - $padB + 18 ?>)" font-size="11" font-family="Arial, sans-serif" fill="#6e707e"><?= htmlspecialchars($xl['label']) ?></text>
                        <?php endforeach; ?>
                    </svg>
                </div>

                <div class="gb-summary-row mt-3 border-top pt-2">
                    <span>Total <strong class="dot-masuk" style="color:#1cc88a;">Masuk:</strong> <strong><?= number_format($totalMasukAll, 0, ',', '.') ?></strong></span>
                    <span>Total <strong class="dot-keluar" style="color:#e74a3b;">Keluar:</strong> <strong><?= number_format($totalKeluarAll, 0, ',', '.') ?></strong></span>
                    <span>Net: <strong><?= number_format($totalMasukAll - $totalKeluarAll, 0, ',', '.') ?></strong></span>
                </div>

            </div>
        </div>
    </div>
</div>
