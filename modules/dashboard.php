<?php

$currentUser = $_SESSION['user'] ?? [];

$userAktif = htmlspecialchars($currentUser['nama_lengkap'] ?? 'User');
$roleAktif = $currentUser['role'] ?? '-';
$id_user_login = (int)($_SESSION['user']['id'] ?? 0);

if ($roleAktif == "SPL"):

    $totalBarang = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang"))['total'];
    $totalNilaiStok = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(stok * harga_beli) AS total FROM barang"))['total'];
    $totalNilaiStok = $totalNilaiStok ?? 0;
    $stokMenipis = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang WHERE stok <= stok_minimum"))['total'];

    $bulanIni = date('Y-m');
    $transaksiMasuk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi_masuk WHERE DATE_FORMAT(tanggal_masuk, '%Y-%m') = '$bulanIni'"))['total'];
    $transaksiKeluar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi_keluar WHERE DATE_FORMAT(tanggal_keluar, '%Y-%m') = '$bulanIni'"))['total'];
    $transaksiBulanIni = $transaksiMasuk + $transaksiKeluar;

    $pmPendingAll = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM permintaan_barang WHERE status = 'Pending'"))['jml'];

    $barangMenipis = [];
    $res = mysqli_query($conn, "SELECT b.*, k.nama_tipe FROM barang b LEFT JOIN tipe_barang k ON k.id = b.id_tipe WHERE b.stok <= b.stok_minimum ORDER BY b.stok ASC LIMIT 5");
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
            <a href="<?= BASE_URL ?>/modules/validasi-permintaan/index?status=Pending" class="text-decoration-none">
                <div class="card border-left-warning shadow h-100 py-2 card-hover">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Permintaan Pending</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($pmPendingAll, 0, ',', '.') ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-hourglass-half fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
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
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                            <p class="small mb-0">Tidak ada stok menipis. Semua aman!</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <tbody>
                                    <?php foreach ($barangMenipis as $idx => $b): ?>
                                        <tr>
                                            <!-- Nomor Urut -->
                                            <td class="align-middle text-center text-muted font-weight-bold" width="35">
                                                <?= $idx + 1 ?>
                                            </td>

                                            <!-- Thumbnail Foto Barang -->
                                            <td class="align-middle" width="55">
                                                <?php
                                                $foto = $b['foto_barang'] ?? '';
                                                $foto_path = __DIR__ . '/../uploads/barang/' . $foto;
                                                if (!empty($foto) && file_exists($foto_path)):
                                                ?>
                                                    <img src="<?= BASE_URL ?>/uploads/barang/<?= htmlspecialchars($foto) ?>" alt="Foto" class="rounded shadow-sm" style="width: 42px; height: 42px; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="bg-light rounded d-flex align-items-center justify-content-center text-secondary border" style="width: 42px; height: 42px;">
                                                        <i class="fas fa-image fa-sm"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </td>

                                            <!-- Informasi Nama & Kode Barang -->
                                            <td class="align-middle">
                                                <div class="font-weight-bold text-dark mb-0 text-truncate" style="max-width: 200px;">
                                                    <?= htmlspecialchars($b['nama_barang']) ?>
                                                </div>
                                                <div class="text-xs text-muted">
                                                    <span class="badge badge-light border text-dark font-weight-normal"><?= htmlspecialchars($b['kode_barang']) ?></span>
                                                    <span class="mx-1">•</span>
                                                    <?= htmlspecialchars($b['nama_tipe'] ?? '-') ?>
                                                </div>
                                            </td>

                                            <!-- Badge Status Stok -->
                                            <td class="align-middle text-right" width="130">
                                                <?php
                                                $isHabis = ($b['stok'] == 0);
                                                $badgeClass = $isHabis ? 'badge-danger' : 'badge-warning text-dark';
                                                $iconStatus = $isHabis ? 'fa-times-circle' : 'fa-exclamation-triangle';
                                                ?>
                                                <span class="badge <?= $badgeClass ?> badge-pill px-3 py-2 shadow-sm">
                                                    <i class="fas <?= $iconStatus ?> mr-1"></i>
                                                    <?= $isHabis ? 'Habis' : 'Stok: ' . $b['stok'] ?>
                                                </span>
                                                <div class="text-xs text-muted mt-1">
                                                    Min: <strong><?= $b['stok_minimum'] ?></strong>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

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
                    $maxGB = 1;
                    $totalMasukAll = 0;
                    $totalKeluarAll = 0;
                    foreach ($grafikData as $d) {
                        $maxGB = max($maxGB, (int)$d['masuk'], (int)$d['keluar']);
                        $totalMasukAll += (int)$d['masuk'];
                        $totalKeluarAll += (int)$d['keluar'];
                    }
                    $niceMaxGB = svg_nice_max($maxGB);
                    $steps = 5;

                    $W = 800;
                    $H = 260;
                    $padL = 70;
                    $padR = 30;
                    $padT = 30;
                    $padB = 55;
                    $n = count($grafikData);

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

                    $bottomY = $H - $padB;
                    $areaPathMasuk = svg_smooth_area_path($ptsMasuk, $bottomY);
                    $linePathMasuk = svg_smooth_path($ptsMasuk);
                    $areaPathKeluar = svg_smooth_area_path($ptsKeluar, $bottomY);
                    $linePathKeluar = svg_smooth_path($ptsKeluar);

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
                                <linearGradient id="areaGradMasukDash" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#1cc88a" stop-opacity="0.25" />
                                    <stop offset="100%" stop-color="#1cc88a" stop-opacity="0" />
                                </linearGradient>
                                <linearGradient id="areaGradKeluarDash" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#e74a3b" stop-opacity="0.25" />
                                    <stop offset="100%" stop-color="#e74a3b" stop-opacity="0" />
                                </linearGradient>
                            </defs>
                            <?php foreach ($yLines as $yl): ?>
                                <line class="line-grid" x1="<?= $padL ?>" y1="<?= $yl['y'] ?>" x2="<?= $W - $padR ?>" y2="<?= $yl['y'] ?>" />
                                <text x="<?= $padL - 8 ?>" y="<?= $yl['y'] + 4 ?>" text-anchor="end" font-size="11" font-family="Arial, sans-serif" fill="#6e707e"><?= number_format($yl['val'], 0, ',', '.') ?></text>
                            <?php endforeach; ?>
                            <path d="<?= $areaPathMasuk ?>" fill="url(#areaGradMasukDash)" />
                            <path d="<?= $areaPathKeluar ?>" fill="url(#areaGradKeluarDash)" />
                            <path d="<?= $linePathKeluar ?>" fill="none" stroke="#e74a3b" stroke-width="2.5px" stroke-linejoin="round" stroke-linecap="round" />
                            <path d="<?= $linePathMasuk ?>" fill="none" stroke="#1cc88a" stroke-width="2.5px" stroke-linejoin="round" stroke-linecap="round" />
                            <?php foreach ($ptsKeluar as $p): ?>
                                <circle cx="<?= $p[0] ?>" cy="<?= $p[1] ?>" r="3.2" fill="#fff" stroke="#e74a3b" stroke-width="1.8" />
                            <?php endforeach; ?>
                            <?php foreach ($ptsMasuk as $p): ?>
                                <circle cx="<?= $p[0] ?>" cy="<?= $p[1] ?>" r="3.2" fill="#fff" stroke="#1cc88a" stroke-width="1.8" />
                            <?php endforeach; ?>
                            <?php foreach ($ptsKeluar as $p): ?>
                                <text x="<?= $p[0] ?>" y="<?= $p[1] - 20 ?>" text-anchor="middle" font-size="11" font-family="Arial, sans-serif" fill="#e74a3b"><?= number_format($p[2], 0, ',', '.') ?></text>
                            <?php endforeach; ?>
                            <?php foreach ($ptsMasuk as $p): ?>
                                <text x="<?= $p[0] ?>" y="<?= $p[1] - 10 ?>" text-anchor="middle" font-size="11" font-family="Arial, sans-serif" fill="#1cc88a"><?= number_format($p[2], 0, ',', '.') ?></text>
                            <?php endforeach; ?>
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

<?php else:

    $pmPendingSaya = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM permintaan_barang WHERE id_user_pemohon = $id_user_login AND status = 'Pending'"))['jml'];
    $pmSetujuiSaya = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM permintaan_barang WHERE id_user_pemohon = $id_user_login AND status = 'Disetujui'"))['jml'];
    $pmTolakSaya = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM permintaan_barang WHERE id_user_pemohon = $id_user_login AND status = 'Ditolak'"))['jml'];
    $totalPM = $pmPendingSaya + $pmSetujuiSaya + $pmTolakSaya;

    $recentPM = [];
    $res = mysqli_query($conn, "SELECT pb.*, pb.created_at AS tgl_pm, b.nama_barang
                           FROM permintaan_barang pb 
                           LEFT JOIN barang b ON b.id = pb.id_barang
                           WHERE pb.id_user_pemohon = $id_user_login 
                           ORDER BY pb.id DESC 
                           LIMIT 5");
    while ($row = mysqli_fetch_assoc($res)) {
        $recentPM[] = $row;
    }
?>

    <?php show_flash(); ?>

    <div class="mb-4">
        <div class="card border-left-primary shadow py-3 mb-4">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center text-white font-weight-bold" style="width:3.5rem;height:3.5rem;font-size:1.5rem;">
                        <?= strtoupper(substr($userAktif, 0, 1)) ?>
                    </div>
                    <div class="ml-4">
                        <h4 class="font-weight-bold text-gray-800 mb-0">Selamat datang, <?= htmlspecialchars($userAktif) ?></h4>
                        <div class="text-sm text-gray-500 mt-1">
                            <span class="badge badge-primary badge-pill mr-2"><?= htmlspecialchars($roleAktif) ?></span>
                            <span>Silakan ajukan permintaan barang melalui menu di samping kiri.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <a href="<?= BASE_URL ?>/modules/permintaan-barang/tambah" class="text-decoration-none">
                <div class="card border-left-primary shadow h-100 py-2 card-hover">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Buat Permintaan Baru</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><i class="fas fa-plus-circle mr-1"></i> Ajukan</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-hand-holding fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <a href="<?= BASE_URL ?>/modules/permintaan-barang/index?status=Pending" class="text-decoration-none">
                <div class="card border-left-warning shadow h-100 py-2 card-hover">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pending</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($pmPendingSaya, 0, ',', '.') ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-clock fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <a href="<?= BASE_URL ?>/modules/permintaan-barang/index?status=Disetujui" class="text-decoration-none">
                <div class="card border-left-success shadow h-100 py-2 card-hover">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Disetujui</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($pmSetujuiSaya, 0, ',', '.') ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <a href="<?= BASE_URL ?>/modules/permintaan-barang/index?status=Ditolak" class="text-decoration-none">
                <div class="card border-left-danger shadow h-100 py-2 card-hover">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Ditolak</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($pmTolakSaya, 0, ',', '.') ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12 mb-4">
            <div class="card shadow">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-history mr-2"></i>Riwayat Permintaan Terakhir</h6>
                    <a href="<?= BASE_URL ?>/modules/permintaan-barang/index" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-list mr-1"></i>Lihat Semua
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($recentPM)): ?>
                        <div class="text-center text-gray-500 py-5">
                            <i class="fas fa-inbox fa-3x mb-3 text-gray-300"></i>
                            <p class="mb-0">Belum ada riwayat permintaan. Klik "Ajukan" untuk membuat permintaan barang pertama Anda.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm table-hover text-sm" width="100%">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="text-center" width="50">No</th>
                                        <th width="140">Kode / Tgl</th>
                                        <th>Barang (Daftar)</th>
                                        <th class="text-center" width="120">Status</th>
                                        <th class="text-center" width="100">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1;
                                    foreach ($recentPM as $pm): ?>
                                        <tr>
                                            <td class="text-center align-middle"><?= $no++ ?></td>
                                            <td class="align-middle">
                                                <div class="font-weight-bold text-gray-800 small"><?= htmlspecialchars($pm['kode_permintaan']) ?></div>
                                                <div class="text-xs text-gray-500"><?= date('d M Y', strtotime($pm['tgl_pm'])) ?></div>
                                            </td>
                                            <td class="align-middle">
                                                <div class="mb-1">
                                                    <span class="font-weight-bold small"><?= htmlspecialchars($pm['nama_barang']) ?></span>
                                                    <span class="text-primary small">×<?= number_format($pm['jumlah_permintaan'], 0, ',', '.') ?></span>
                                                </div>
                                                <?php if (!empty($pm['tujuan'])): ?>
                                                    <div class="text-xs text-gray-500 mt-1">
                                                        <i class="fas fa-map-marker-alt mr-1"></i><?= htmlspecialchars($pm['tujuan']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center align-middle">
                                                <?php
                                                $sc = 'warning';
                                                if ($pm['status'] === 'Disetujui') $sc = 'success';
                                                if ($pm['status'] === 'Ditolak') $sc = 'danger';
                                                ?>
                                                <span class="badge badge-<?= $sc ?> badge-pill px-3 py-1"><?= htmlspecialchars($pm['status']) ?></span>
                                            </td>
                                            <td class="text-center align-middle">
                                                <a href="<?= BASE_URL ?>/modules/permintaan-barang/detail?id=<?= $pm['id'] ?>" class="btn btn-info btn-sm btn-tabel"><i class="fas fa-eye"></i></a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<?php endif; ?>