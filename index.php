<?php

session_start();

/**
 * Memuat file konfigurasi utama aplikasi (seperti koneksi database, inisialisasi session, dll).
 */
require_once __DIR__ . '/config/app.php';

/**
 * Memuat file fungsi-fungsi pembantu (helper) global yang sering digunakan di seluruh aplikasi.
 */
require_once __DIR__ . '/config/helper.php';

/**
 * Mengambil jalur (path) URI dari URL saat ini dan membuang trailing slash di ujungnya
 * agar pencocokan rute menjadi konsisten.
 */
$request = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$request = rtrim($request, '/');

/**
 * Jika URI kosong (mengakses root domain tanpa path), set request menjadi root ('/').
 */
if ($request === '') {
    $request = '/';
}

/**
 * Memeriksa apakah request URI secara langsung merujuk ke file fisik yang sudah ada 
 * di dalam direktori (misalnya file gambar, CSS, JS, atau aset statis lainnya).
 */
$file = __DIR__ . $request;

/**
 * Jika file fisik tersebut benar-benar ada, kembalikan nilai false 
 * agar web server (seperti PHP built-in server) melayani file tersebut secara langsung 
 * tanpa melewati routing sistem.
 */
if (is_file($file)) {
    return false;
}

$routes = [

    '/' => [
        'auth' => false,
        'layout' => false,
        'handler' => function() {
            if (auth()) {
                redirect('/modules/dashboard');
            } else {
                redirect('/auth/login');
            }
        }
    ],

    '/auth/login' => [
        'file' => __DIR__ . '/auth/login.php',
        'auth' => false,
        'layout' => false,
        'title' => 'Login'
    ],

    '/process/auth/login' => [
        'file' => __DIR__ . '/process/auth/login.php',
        'auth' => false,
        'layout' => false
    ],

    '/process/auth/logout' => [
        'file' => __DIR__ . '/process/auth/logout.php',
        'auth' => true,
        'layout' => false
    ],

    '/modules/dashboard' => [
        'file' => __DIR__ . '/modules/dashboard.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Dashboard'
    ],

    '/modules/tipe-barang/index' => [
        'file' => __DIR__ . '/modules/tipe-barang/index.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Tipe Barang'
    ],

    '/modules/tipe-barang/tambah' => [
        'file' => __DIR__ . '/modules/tipe-barang/tambah.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Tambah Tipe Barang'
    ],

    '/modules/tipe-barang/edit' => [
        'file' => __DIR__ . '/modules/tipe-barang/edit.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Edit Tipe Barang'
    ],

    '/process/tipe-barang/tambah' => [
        'file' => __DIR__ . '/process/tipe-barang/tambah.php',
        'auth' => true,
        'layout' => false
    ],

    '/process/tipe-barang/edit' => [
        'file' => __DIR__ . '/process/tipe-barang/edit.php',
        'auth' => true,
        'layout' => false
    ],

    '/process/tipe-barang/hapus' => [
        'file' => __DIR__ . '/process/tipe-barang/hapus.php',
        'auth' => true,
        'layout' => false
    ],

    '/modules/barang/index' => [
        'file' => __DIR__ . '/modules/barang/index.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Barang'
    ],

    '/modules/barang/tambah' => [
        'file' => __DIR__ . '/modules/barang/tambah.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Tambah Barang'
    ],

    '/modules/barang/edit' => [
        'file' => __DIR__ . '/modules/barang/edit.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Edit Barang'
    ],

    '/process/barang/tambah' => [
        'file' => __DIR__ . '/process/barang/tambah.php',
        'auth' => true,
        'layout' => false
    ],

    '/process/barang/edit' => [
        'file' => __DIR__ . '/process/barang/edit.php',
        'auth' => true,
        'layout' => false
    ],

    '/process/barang/hapus' => [
        'file' => __DIR__ . '/process/barang/hapus.php',
        'auth' => true,
        'layout' => false
    ],

    '/modules/transaksi-masuk/index' => [
        'file' => __DIR__ . '/modules/transaksi-masuk/index.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Transaksi Masuk'
    ],

    '/modules/transaksi-masuk/tambah' => [
        'file' => __DIR__ . '/modules/transaksi-masuk/tambah.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Tambah Transaksi Masuk'
    ],

    '/modules/transaksi-masuk/detail' => [
        'file' => __DIR__ . '/modules/transaksi-masuk/detail.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Detail Transaksi Masuk'
    ],

    '/process/transaksi-masuk/tambah' => [
        'file' => __DIR__ . '/process/transaksi-masuk/tambah.php',
        'auth' => true,
        'layout' => false
    ],

    '/process/transaksi-masuk/hapus' => [
        'file' => __DIR__ . '/process/transaksi-masuk/hapus.php',
        'auth' => true,
        'layout' => false
    ],

    '/modules/transaksi-keluar/index' => [
        'file' => __DIR__ . '/modules/transaksi-keluar/index.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Transaksi Keluar'
    ],

    '/modules/transaksi-keluar/tambah' => [
        'file' => __DIR__ . '/modules/transaksi-keluar/tambah.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Tambah Transaksi Keluar'
    ],

    '/modules/transaksi-keluar/detail' => [
        'file' => __DIR__ . '/modules/transaksi-keluar/detail.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Detail Transaksi Keluar'
    ],

    '/process/transaksi-keluar/tambah' => [
        'file' => __DIR__ . '/process/transaksi-keluar/tambah.php',
        'auth' => true,
        'layout' => false
    ],

    '/process/transaksi-keluar/hapus' => [
        'file' => __DIR__ . '/process/transaksi-keluar/hapus.php',
        'auth' => true,
        'layout' => false
    ],

    '/modules/prediksi/index' => [
        'file' => __DIR__ . '/modules/prediksi/index.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Prediksi Stok'
    ],

    '/process/prediksi/hitung' => [
        'file' => __DIR__ . '/process/prediksi/hitung.php',
        'auth' => true,
        'layout' => false
    ],

    '/process/prediksi/hapus' => [
        'file' => __DIR__ . '/process/prediksi/hapus.php',
        'auth' => true,
        'layout' => false
    ],

    '/modules/laporan/barang' => [
        'file' => __DIR__ . '/modules/laporan/barang.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Laporan Barang'
    ],

    '/modules/laporan/stok' => [
        'file' => __DIR__ . '/modules/laporan/stok.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Laporan Stok'
    ],

    '/modules/laporan/masuk' => [
        'file' => __DIR__ . '/modules/laporan/masuk.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Laporan Transaksi Masuk'
    ],

    '/modules/laporan/keluar' => [
        'file' => __DIR__ . '/modules/laporan/keluar.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Laporan Transaksi Keluar'
    ],

    '/modules/kelola-akun/index' => [
        'file' => __DIR__ . '/modules/kelola-akun/index.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Kelola Akun',
        'role' => 'SPL'
    ],

    '/modules/kelola-akun/tambah' => [
        'file' => __DIR__ . '/modules/kelola-akun/tambah.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Tambah Akun',
        'role' => 'SPL'
    ],

    '/modules/kelola-akun/edit' => [
        'file' => __DIR__ . '/modules/kelola-akun/edit.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Edit Akun',
        'role' => 'SPL'
    ],

    '/process/kelola-akun/tambah' => [
        'file' => __DIR__ . '/process/kelola-akun/tambah.php',
        'auth' => true,
        'layout' => false,
        'role' => 'SPL'
    ],

    '/process/kelola-akun/edit' => [
        'file' => __DIR__ . '/process/kelola-akun/edit.php',
        'auth' => true,
        'layout' => false,
        'role' => 'SPL'
    ],

    '/process/kelola-akun/hapus' => [
        'file' => __DIR__ . '/process/kelola-akun/hapus.php',
        'auth' => true,
        'layout' => false,
        'role' => 'SPL'
    ],

    '/process/kelola-akun/reset-password' => [
        'file' => __DIR__ . '/process/kelola-akun/reset-password.php',
        'auth' => true,
        'layout' => false,
        'role' => 'SPL'
    ],

    '/process/maintenance/rebuild-stok' => [
        'file' => __DIR__ . '/process/maintenance/rebuild-stok.php',
        'auth' => true,
        'layout' => false,
        'role' => 'SPL'
    ],

    '/modules/permintaan-barang/index' => [
        'file' => __DIR__ . '/modules/permintaan-barang/index.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Permintaan Barang Saya'
    ],

    '/modules/permintaan-barang/tambah' => [
        'file' => __DIR__ . '/modules/permintaan-barang/tambah.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Buat Permintaan Barang'
    ],

    '/modules/permintaan-barang/detail' => [
        'file' => __DIR__ . '/modules/permintaan-barang/detail.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Detail Permintaan Barang'
    ],

    '/process/permintaan-barang/tambah' => [
        'file' => __DIR__ . '/process/permintaan-barang/tambah.php',
        'auth' => true,
        'layout' => false
    ],

    '/modules/validasi-permintaan/index' => [
        'file' => __DIR__ . '/modules/validasi-permintaan/index.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Validasi Permintaan Barang',
        'role' => 'SPL'
    ],

    '/modules/validasi-permintaan/detail' => [
        'file' => __DIR__ . '/modules/validasi-permintaan/detail.php',
        'auth' => true,
        'layout' => true,
        'title' => 'Validasi Permintaan',
        'role' => 'SPL'
    ],

    '/process/validasi-permintaan/setujui' => [
        'file' => __DIR__ . '/process/validasi-permintaan/setujui.php',
        'auth' => true,
        'layout' => false,
        'role' => 'SPL'
    ],

    '/process/validasi-permintaan/tolak' => [
        'file' => __DIR__ . '/process/validasi-permintaan/tolak.php',
        'auth' => true,
        'layout' => false,
        'role' => 'SPL'
    ]

];

if (!isset($routes[$request])) {
    http_response_code(404);
    echo '404 - Halaman tidak ditemukan';
    exit;
}

/**
 * Mengambil definisi rute (route) berdasarkan URI request saat ini dari array konfigurasi rute.
 */
$route = $routes[$request];

/**
 * Pengecekan autentikasi: 
 * Jika rute membutuhkan login ($route['auth'] bernilai true) namun pengguna belum login,
 * maka pengguna akan dialihkan (redirect) ke halaman login.
 */
if ($route['auth'] && !auth()) {
    redirect('/auth/login');
}

/**
 * Pengecekan hak akses (role): 
 * Jika rute memerlukan role tertentu dan role pengguna yang sedang login tidak sesuai,
 * pengguna akan dialihkan kembali ke halaman dashboard.
 */
if (isset($route['role']) && role() !== $route['role']) {
    redirect('/modules/dashboard');
}

if (role() === 'Teknisi') {
    $allowedRoutes = [
        '/modules/dashboard',
        '/modules/permintaan-barang/index',
        '/modules/permintaan-barang/tambah',
        '/modules/permintaan-barang/detail',
        '/process/permintaan-barang/tambah',
        '/process/auth/logout'
    ];
    if (!in_array($request, $allowedRoutes)) {
        redirect('/modules/dashboard');
    }
}

/**
 * Pengecekan handler berbasis fungsi: 
 * Jika rute mendefinisikan fungsi handler khusus, jalankan fungsi tersebut 
 * lalu hentikan eksekusi script.
 */
if (isset($route['handler'])) {
    $route['handler']();
    exit;
}

/**
 * Pengecekan proses backend: 
 * Jika request mengarah ke folder proses (misalnya untuk aksi CRUD), 
 * langsung muat file proses terkait tanpa layout tampilan, lalu hentikan eksekusi.
 */
if (str_starts_with($request, '/process/')) {
    require $route['file'];
    exit;
}

/**
 * Menentukan judul halaman (title). Mengambil dari konfigurasi rute jika ada,
 * atau menggunakan nilai default 'Sistem Inventaris'.
 */
$title = $route['title'] ?? 'Sistem Inventaris';

/**
 * Pengecekan layout: 
 * Jika rute diset agar tidak menggunakan layout utama ($route['layout'] bernilai false),
 * langsung muat file view/modul terkait saja, lalu hentikan eksekusi.
 */
if ($route['layout'] === false) {
    require $route['file'];
    exit;
}

/**
 * Memulai output buffering untuk menangkap konten dari file view/modul yang dimuat,
 * agar nantinya dapat disisipkan ke dalam kerangka layout utama (master layout).
 */
ob_start();

// Memuat file modul atau halaman utama sesuai rute
require $route['file'];

// Menyimpan hasil output buffer ke dalam variabel $content dan membersihkan buffer
$content = ob_get_clean();

// Memuat master layout utama aplikasi yang membungkus konten halaman
require __DIR__ . '/layouts/master.php';
