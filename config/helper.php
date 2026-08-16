<?php

require_once __DIR__ . '/database.php';

/**
 * Polyfill untuk fungsi str_starts_with() (tersedia mulai PHP 8.0).
 * Mengecek apakah sebuah string ($haystack) diawali dengan string tertentu ($needle).
 */
if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle) {
        return $needle === '' || strpos($haystack, $needle) === 0;
    }
}

/**
 * Polyfill untuk fungsi str_ends_with() (tersedia mulai PHP 8.0).
 * Mengecek apakah sebuah string ($haystack) diakhiri dengan string tertentu ($needle).
 */
if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle) {
        return $needle === '' || substr($haystack, -strlen($needle)) === $needle;
    }
}

/**
 * Melakukan pengalihan halaman (redirect) ke URL tertentu digabung dengan konstanta BASE_URL,
 * lalu menghentikan eksekusi script.
 */
function redirect($url) {
    header('Location: ' . BASE_URL . $url);
    exit;
}

/**
 * Menyimpan pesan flash (pesan sementara yang biasanya ditampilkan sekali) ke dalam session.
 */
function set_flash($key, $msg, $type = 'info') {
    $_SESSION['_flash'][$key] = [
        'message' => $msg,
        'type' => $type
    ];
}

/**
 * Mengambil pesan flash berdasarkan key tertentu, lalu langsung menghapusnya dari session 
 * agar tidak muncul kembali pada halaman berikutnya.
 */
function get_flash($key) {
    if (isset($_SESSION['_flash'][$key])) {
        $flash = $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $flash;
    }
    return null;
}

/**
 * Menampilkan seluruh pesan flash yang tersimpan di session dalam bentuk komponen alert Bootstrap,
 * kemudian menghapusnya dari session.
 */
function show_flash() {
    if (empty($_SESSION['_flash'])) {
        return;
    }

    // Mapping tipe pesan flash ke kelas alert Bootstrap
    $typeMap = [
        'success' => 'success',
        'error' => 'danger',
        'warning' => 'warning',
        'info' => 'info',
        'danger' => 'danger'
    ];
    foreach ($_SESSION['_flash'] as $key => $flash) {
        $type = $typeMap[$flash['type']] ?? 'info';
        echo '<div class="alert alert-' . $type . ' py-2 px-3 mb-3 small">' . htmlspecialchars($flash['message']) . '</div>';
        unset($_SESSION['_flash'][$key]);
    }
}

/**
 * Mengambil nilai input form sebelumnya (old input) setelah validasi gagal,
 * lalu menghapusnya dari session. Jika tidak ada, mengembalikan nilai default.
 */
function old($key, $default = '') {
    if (isset($_SESSION['_old'][$key])) {
        $value = $_SESSION['_old'][$key];
        unset($_SESSION['_old'][$key]);
        return $value;
    }
    return $default;
}

/**
 * Mengecek apakah metode request HTTP saat ini adalah POST.
 */
function is_post() {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Mengambil data pengguna yang sedang login dari session.
 */
function auth() {
    return $_SESSION['user'] ?? null;
}

/**
 * Mengambil informasi hak akses (role) dari pengguna yang sedang login.
 */
function role() {
    if (isset($_SESSION['user']['role'])) {
        return $_SESSION['user']['role'];
    }
    return null;
}

/**
 * Fungsi helper untuk melakukan debug variabel (Dump and Die) 
 * dengan mencetak format pre-formatted dan menghentikan eksekusi script.
 */
function dd($v) {
    echo '<pre>';
    var_dump($v);
    echo '</pre>';
    die;
}

/**
 * Memformat angka menjadi format mata uang Rupiah (contoh: Rp 150.000).
 */
function rp($n) {
    return 'Rp ' . number_format($n, 0, ',', '.');
}

/**
 * Melakukan enkoding string menggunakan htmlspecialchars untuk mencegah celah XSS.
 */
function e($s) {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/**
 * Mengubah format tanggal standar database menjadi format tanggal Indonesia lengkap dengan nama bulan.
 */
function bulan_indo($tanggal) {
    $bulan = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];

    $t = strtotime($tanggal);
    if (!$t) {
        return $tanggal;
    }

    $d = date('j', $t);
    $m = (int)date('n', $t);
    $y = date('Y', $t);

    return $d . ' ' . $bulan[$m] . ' ' . $y;
}

/**
 * Menghasilkan kode otomatis berformat khusus (contoh: PRF-YYYYMMDD-001) 
 * berdasarkan data terakhir di dalam database.
 */
function generate_kode($prefix, $table, $kolom) {
    $today = date('Ymd');
    $pattern = $prefix . '-' . $today . '-%';

    $sql = "SELECT $kolom FROM $table WHERE $kolom LIKE '" . escape($pattern) . "' ORDER BY $kolom DESC LIMIT 1";
    $result = query($sql);
    $row = fetch_one($result);

    $nomor = 1;
    if ($row) {
        $parts = explode('-', $row[$kolom]);
        $nomor = (int)end($parts) + 1;
    }

    return sprintf('%s-%s-%03d', $prefix, $today, $nomor);
}

/**
 * Mencatat riwayat atau log aktivitas pengguna ke dalam tabel database log_aktivitas 
 * beserta informasi IP address dan user agent.
 */
function log_aktivitas($aksi, $tabel = null, $id_data = null, $keterangan = null) {
    $id_user = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;

    $sql = "INSERT INTO log_aktivitas (id_user, aksi, tabel_terkait, id_data, keterangan, ip_address, user_agent) VALUES (";
    $sql .= ($id_user !== null) ? $id_user : "NULL";
    $sql .= ", '" . escape($aksi) . "'";
    $sql .= ", " . ($tabel !== null ? "'" . escape($tabel) . "'" : "NULL");
    $sql .= ", " . ($id_data !== null ? (int)$id_data : "NULL");
    $sql .= ", " . ($keterangan !== null ? "'" . escape($keterangan) . "'" : "NULL");
    $sql .= ", " . ($ip_address !== null ? "'" . escape($ip_address) . "'" : "NULL");
    $sql .= ", " . ($user_agent !== null ? "'" . escape($user_agent) . "'" : "NULL");
    $sql .= ")";

    query($sql);
}

// --- SVG HELPER: bikin path line chart smooth pake cardinal spline ---
// input array points [[x,y,val],...], tension 0.5 default (biar ga terlalu keriting / terlalu lurus)
// edge case handle: 0 point kosong, 1 point cuma MoveTo, 2 point straight Line (ga perlu spline)
// algonya: untuk tiap segment P1->P2, hitung 2 control point dari tetangga P0 & P3
function svg_smooth_path($points, $tension = 0.5) {
    $n = count($points);
    if ($n === 0) return '';
    if ($n === 1) return 'M ' . $points[0][0] . ' ' . $points[0][1];
    if ($n === 2) return 'M ' . $points[0][0] . ' ' . $points[0][1] . ' L ' . $points[1][0] . ' ' . $points[1][1];

    $s = (1 - $tension) / 2;
    $path = 'M ' . $points[0][0] . ' ' . $points[0][1];

    for ($i = 0; $i < $n - 1; $i++) {
        $p0 = $points[max(0, $i - 1)];
        $p1 = $points[$i];
        $p2 = $points[$i + 1];
        $p3 = $points[min($n - 1, $i + 2)];

        $cp1x = $p1[0] + $s * ($p2[0] - $p0[0]);
        $cp1y = $p1[1] + $s * ($p2[1] - $p0[1]);
        $cp2x = $p2[0] - $s * ($p3[0] - $p1[0]);
        $cp2y = $p2[1] - $s * ($p3[1] - $p1[1]);

        $path .= sprintf(' C %.3f %.3f, %.3f %.3f, %.3f %.3f', $cp1x, $cp1y, $cp2x, $cp2y, $p2[0], $p2[1]);
    }
    return $path;
}

// --- SVG HELPER: bikin path AREA fill dibawah line chart ---
// tinggal panggil svg_smooth_path() buat line atasnya, lalu tutup ke bottomY (sumbu X)
// bentuknya kayak polyline tertutup: line smooth -> kanan bawah -> kiri bawah -> close Z
function svg_smooth_area_path($points, $bottomY, $tension = 0.5) {
    $n = count($points);
    if ($n === 0) return '';
    $linePath = svg_smooth_path($points, $tension);
    $lastX = $points[$n - 1][0];
    $firstX = $points[0][0];
    return $linePath . " L {$lastX} {$bottomY} L {$firstX} {$bottomY} Z";
}

// --- SVG HELPER: cari batas atas Y axis yang "cantik" (bulat bagus) ---
// biar label angka Y ga aneh (misal max 378, niceMax nya jadi 400, bukan 378)
// langkah: cari magnitude (10^n), lihat residual nya, bulatkan ke 1/2/5/10 * magnitude
// kalo masih kurang dari value asli, tambahin sampe >= value (biar data ga kepotong)
// default steps=5 biar y-ticks 5 garis, enak dilihat ga terlalu ramai
function svg_nice_max($value, $steps = 5) {
    if ($value <= 0) $value = 1;
    $magnitude = pow(10, floor(log10($value)));
    $residual = $value / $magnitude;
    if ($residual <= 1) $nice = 1;
    elseif ($residual <= 2) $nice = 2;
    elseif ($residual <= 5) $nice = 5;
    else $nice = 10;
    $niceMax = $nice * $magnitude;
    while ($niceMax < $value) $niceMax += $magnitude;
    return $niceMax;
}
