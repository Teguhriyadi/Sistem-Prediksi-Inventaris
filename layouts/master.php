<?php

/**
 * Memuat file konfigurasi koneksi database aplikasi.
 */
require_once __DIR__ . '/../config/database.php';

/**
 * Mengambil data pengguna yang sedang login dari session. 
 * Jika tidak ada, diinisialisasi sebagai null.
 */
$currentUser = $_SESSION['user'] ?? null;

/**
 * Mengambil dan membersihkan nama lengkap pengguna untuk mencegah XSS. 
 * Menggunakan nilai default 'User' jika data tidak ditemukan.
 */
$nama_user = htmlspecialchars($currentUser['nama_lengkap'] ?? 'User');

/**
 * Mengambil dan membersihkan informasi role pengguna. 
 * Menggunakan nilai default 'SPL' jika tidak ada.
 */
$role_user = htmlspecialchars($currentUser['role'] ?? 'SPL');

/**
 * Membuat inisial dari huruf pertama nama pengguna, diubah menjadi huruf kapital 
 * (biasanya digunakan untuk avatar atau ikon profil).
 */
$inisial = strtoupper(substr($nama_user, 0, 1));

/**
 * Mengambil jalur (path) URI dari URL saat ini dan membuang trailing slash di ujungnya
 * untuk keperluan pengecekan menu aktif.
 */
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = rtrim($uri, '/');

/**
 * Fungsi helper untuk mengecek apakah suatu path URL cocok atau sedang diakses saat ini 
 * (digunakan untuk memberikan kelas 'active' pada menu navigasi sidebar/navbar).
 * 
 * @param string|array $paths Path tunggal atau daftar path yang ingin dicocokkan.
 * @return bool Mengembalikan true jika URI cocok atau mengandung path tersebut.
 */
function isActive($paths)
{
    global $uri;
    foreach ((array)$paths as $p) {
        if ($uri === $p || strpos($uri, $p) !== false) {
            return true;
        }
    }
    return false;
}

/**
 * Variabel penanda apakah role pengguna saat ini adalah 'SPL' (Supervisor / Level tertentu).
 */
$isSPL = ($role_user === 'SPL');

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= isset($title) ? htmlspecialchars($title) . ' · ' : '' ?>Sistem Manajemen Inventaris - PT Cybersmart Network Asia</title>

    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">
    <link href="<?= BASE_URL ?>/template/vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/template/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/template/css/sb-admin-2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-4.min.css" rel="stylesheet" />
    <link href="<?= BASE_URL ?>/assets/css/app.css" rel="stylesheet">
</head>

<body id="page-top">

    <div id="wrapper">

        <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion toggled" id="accordionSidebar">

            <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= BASE_URL ?>/modules/dashboard">
                <div class="sidebar-brand-icon sidebar-brand-logo">
                    <span class="csna-text">CSNA</span>
                </div>
                <div class="sidebar-brand-text mx-2 text-left sidebar-brand-full">
                    <div class="brand-line-1"><b>Sistem Manajemen</b></div>
                    <div class="brand-line-2"><b>Inventaris</b></div>
                    <div class="brand-line-3">Service Point Cirebon</div>
                    <div class="brand-line-4">PT Cybersmart Network Asia</div>
                </div>
            </a>

            <hr class="sidebar-divider my-0">

            <li class="nav-item <?= isActive('/modules/dashboard') ? 'active' : '' ?>">
                <a class="nav-link" href="<?= BASE_URL ?>/modules/dashboard">
                    <i class="fas fa-fw fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <?php if ($isSPL): ?>
                <hr class="sidebar-divider">

                <div class="sidebar-heading">Data Master</div>

                <li class="nav-item <?= isActive('/modules/tipe-barang') ? 'active' : '' ?>">
                    <a class="nav-link" href="<?= BASE_URL ?>/modules/tipe-barang/index">
                        <i class="fas fa-fw fa-tags"></i>
                        <span>Tipe Barang</span>
                    </a>
                </li>

                <li class="nav-item <?= isActive('/modules/barang') ? 'active' : '' ?>">
                    <a class="nav-link" href="<?= BASE_URL ?>/modules/barang/index">
                        <i class="fas fa-fw fa-cubes"></i>
                        <span>Data Barang</span>
                    </a>
                </li>

                <hr class="sidebar-divider">

                <div class="sidebar-heading">Transaksi</div>

                <li class="nav-item <?= isActive('/modules/transaksi-masuk') ? 'active' : '' ?>">
                    <a class="nav-link" href="<?= BASE_URL ?>/modules/transaksi-masuk/index">
                        <i class="fas fa-fw fa-box-open"></i>
                        <span>Barang Masuk</span>
                    </a>
                </li>

                <li class="nav-item <?= isActive('/modules/validasi-permintaan') ? 'active' : '' ?>">
                    <a class="nav-link" href="<?= BASE_URL ?>/modules/validasi-permintaan/index">
                        <i class="fas fa-fw fa-clipboard-check"></i>
                        <span>Validasi Permintaan</span>
                    </a>
                </li>

                <li class="nav-item <?= isActive('/modules/transaksi-keluar') ? 'active' : '' ?>">
                    <a class="nav-link" href="<?= BASE_URL ?>/modules/transaksi-keluar/index">
                        <i class="fas fa-fw fa-dolly"></i>
                        <span>Barang Keluar</span>
                    </a>
                </li>

                <hr class="sidebar-divider">

                <div class="sidebar-heading">Prediksi &amp; Laporan</div>

                <li class="nav-item <?= isActive('/modules/prediksi') ? 'active' : '' ?>">
                    <a class="nav-link" href="<?= BASE_URL ?>/modules/prediksi/index">
                        <i class="fas fa-fw fa-chart-line"></i>
                        <span>Prediksi Stok (SMA)</span>
                    </a>
                </li>

                <li class="nav-item <?= strpos($_SERVER['REQUEST_URI'], '/modules/laporan/') !== false ? 'active' : '' ?>">
                    <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/modules/laporan/') !== false ? '' : 'collapsed' ?>" href="#" data-toggle="collapse" data-target="#laporanMenu"
                        aria-expanded="<?= strpos($_SERVER['REQUEST_URI'], '/modules/laporan/') !== false ? 'true' : 'false' ?>" aria-controls="laporanMenu">
                        <i class="fas fa-fw fa-file-alt"></i>
                        <span>Laporan</span>
                    </a>

                    <!-- Submenu Dropdown -->
                    <div id="laporanMenu" class="collapse <?= strpos($_SERVER['REQUEST_URI'], '/modules/laporan/') !== false ? 'show' : '' ?>" data-parent="#accordionSidebar">
                        <div class="bg-white py-2 collapse-inner rounded">
                            <a class="collapse-item <?= strpos($_SERVER['REQUEST_URI'], '/modules/laporan/barang') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/laporan/barang">Data Barang</a>
                            <a class="collapse-item <?= strpos($_SERVER['REQUEST_URI'], '/modules/laporan/stok') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/laporan/stok">Stok Bulanan</a>
                            <a class="collapse-item <?= strpos($_SERVER['REQUEST_URI'], '/modules/laporan/masuk') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/laporan/masuk">Barang Masuk</a>
                            <a class="collapse-item <?= strpos($_SERVER['REQUEST_URI'], '/modules/laporan/keluar') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/laporan/keluar">Barang Keluar</a>
                        </div>
                    </div>
                </li>

                <hr class="sidebar-divider">
                <div class="sidebar-heading">Pengaturan</div>

                <li class="nav-item <?= isActive('/modules/kelola-akun') ? 'active' : '' ?>">
                    <a class="nav-link" href="<?= BASE_URL ?>/modules/kelola-akun/index">
                        <i class="fas fa-fw fa-users-cog"></i>
                        <span>Kelola Akun</span>
                    </a>
                </li>
            <?php else: ?>
                <hr class="sidebar-divider">

                <div class="sidebar-heading">Menu Teknisi</div>

                <li class="nav-item <?= isActive('/modules/permintaan-barang') ? 'active' : '' ?>">
                    <a class="nav-link" href="<?= BASE_URL ?>/modules/permintaan-barang/index">
                        <i class="fas fa-fw fa-hand-holding"></i>
                        <span>Permintaan Barang</span>
                    </a>
                </li>
            <?php endif; ?>

            <hr class="sidebar-divider d-none d-md-block">

            <div class="text-center d-none d-md-inline">
                <button class="rounded-circle border-0" id="sidebarToggle"></button>
            </div>

        </ul>

        <div id="content-wrapper" class="d-flex flex-column">

            <div id="content">

                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                        <i class="fa fa-bars"></i>
                    </button>

                    <div class="d-none d-sm-inline-block form-inline mr-auto ml-md-3 my-2 my-md-0 mw-100 navbar-search">
                    </div>

                    <ul class="navbar-nav ml-auto">

                        <li class="nav-item dropdown no-arrow d-sm-none">
                        </li>

                        <div class="topbar-divider d-none d-sm-block"></div>

                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="mr-2 d-none d-lg-inline text-gray-600 small">
                                    <?= $nama_user ?>
                                    <span class="badge badge-primary badge-pill ml-1"><?= $role_user ?></span>
                                </span>
                                <div class="img-profile rounded-circle bg-primary d-inline-flex align-items-center justify-content-center text-white font-weight-bold"
                                    style="width:2rem;height:2rem;">
                                    <?= $inisial ?>
                                </div>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
                                aria-labelledby="userDropdown">
                                <div class="dropdown-item disabled text-muted small px-4">
                                    <div class="font-weight-bold text-dark"><?= $nama_user ?></div>
                                    <div><?= $role_user ?></div>
                                </div>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                                    <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                                    Logout
                                </a>
                            </div>
                        </li>

                    </ul>

                </nav>

                <div class="container-fluid">
                    <?php if (isset($title)): ?>
                        <h1 class="h3 mb-3 text-gray-800"><?= htmlspecialchars($title) ?></h1>
                    <?php endif; ?>

                    <?= $content ?? '' ?>
                </div>

            </div>

            <footer class="sticky-footer bg-white border-top">
                <div class="container my-auto py-2">
                    <div class="text-center text-muted" style="font-size: 0.75rem; line-height: 1.4;">
                        <span class="font-weight-semibold">Sistem Manajemen Inventaris</span>
                        <span class="mx-1 text-gray-400">·</span>
                        <span>Service Point Cirebon</span>
                        <span class="mx-1 text-gray-400">·</span>
                        <span>© <?= date('Y') ?> PT Cybersmart Network Asia</span>
                    </div>
                </div>
            </footer>

        </div>

    </div>

    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog"
        aria-labelledby="logoutModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="logoutModalLabel">Logout</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">Apakah Anda yakin ingin keluar dari sistem?</div>
                <div class="modal-footer">
                    <button class="btn btn-secondary btn-sm" type="button" data-dismiss="modal">Batal</button>
                    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/process/auth/logout">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Hapus Data</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">Data akan dihapus secara permanen, lanjutkan?</div>
                <div class="modal-footer">
                    <button class="btn btn-secondary btn-sm" type="button" data-dismiss="modal">Batal</button>
                    <form id="confirmDeleteForm" method="POST" class="d-inline">
                        <button type="submit" name="hapus" class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= BASE_URL ?>/template/vendor/jquery/jquery.min.js"></script>
    <script src="<?= BASE_URL ?>/template/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="<?= BASE_URL ?>/template/vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="<?= BASE_URL ?>/template/js/sb-admin-2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
    <script>
        $(document).on('click', '[data-delete]', function(e) {
            e.preventDefault();
            var rawUrl = $(this).attr('data-delete');
            var hasIdParam = (rawUrl.indexOf('?') !== -1);
            var pathOnly = rawUrl.split('#')[0].split('?')[0];
            var queryId = '';
            if (hasIdParam) {
                var qs = rawUrl.substring(rawUrl.indexOf('?') + 1);
                var parts = qs.split('&');
                for (var i = 0; i < parts.length; i++) {
                    var kv = parts[i].split('=');
                    if (decodeURIComponent(kv[0]) === 'id' || decodeURIComponent(kv[0]) === 'hapus') {
                        queryId = decodeURIComponent(kv[1] || '');
                        if (queryId !== '') break;
                    }
                }
            }

            $('#confirmDeleteForm').attr('action', pathOnly);
            $('#confirmDeleteForm').find('input[name="id"]').remove();
            if (queryId !== '') {
                $('<input>').attr({
                    type: 'hidden',
                    name: 'id',
                    value: queryId
                }).appendTo('#confirmDeleteForm');
            }
            $('#confirmDeleteModal').modal('show');
        });
    </script>
</body>

</html>