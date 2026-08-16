<?php

/**
 * Memuat file fungsi-fungsi helper global aplikasi dan file aturan validasi untuk proses autentikasi (login).
 */
require_once __DIR__ . '/../../config/helper.php';
require_once __DIR__ . '/../../validation/auth.php';

/**
 * Pengecekan metode request:
 * Jika halaman diproses bukan menggunakan metode HTTP POST (misalnya diakses langsung),
 * maka pengguna akan dialihkan kembali ke halaman form login.
 */
if (!is_post()) {
    redirect('/auth/login');
}

try {
    /**
     * Melakukan validasi data input dari form login ($_POST) menggunakan fungsi validate_auth().
     */
    $validation = validate_auth($_POST);

    /**
     * Jika proses validasi gagal (misalnya form kosong):
     * Simpan input lama ke session (_old), set pesan flash error, 
     * lalu arahkan kembali pengguna ke halaman login.
     */
    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        set_flash('error', 'Username dan password harus diisi', 'danger');
        redirect('/auth/login');
    }

    /**
     * Mengambil data yang telah divalidasi dan membersihkan input username agar aman dari SQL Injection.
     */
    $data = $validation['data'];
    $username = escape($data['username']);

    /**
     * Membentuk query SQL untuk mencari data pengguna di dalam tabel users berdasarkan username.
     */
    $sql = "SELECT * FROM users WHERE username = '$username' LIMIT 1";
    $result = query($sql);
    $user = fetch_one($result);

    /**
     * Pengecekan keberadaan user:
     * Jika data pengguna dengan username tersebut tidak ditemukan di database,
     * set pesan flash error dan alihkan kembali ke halaman login.
     */
    if (!$user) {
        set_flash('error', 'Username tidak ditemukan', 'danger');
        redirect('/auth/login');
    }

    /**
     * Pengecekan kecocokan password:
     * Membandingkan password yang diinput dengan hash password yang tersimpan di database menggunakan password_verify().
     * Jika salah, set pesan flash error dan alihkan kembali ke halaman login.
     */
    if (!password_verify($data['password'], $user['password'])) {
        set_flash('error', 'Password yang dimasukkan salah', 'danger');
        redirect('/auth/login');
    }

    /**
     * Melakukan regenerasi ID session untuk mencegah serangan Session Fixation demi keamanan.
     */
    session_regenerate_id(true);

    /**
     * Menyimpan data penting pengguna yang berhasil login ke dalam session utama aplikasi ('user').
     */
    $_SESSION['user'] = [
        'id' => $user['id'],
        'nama_lengkap' => $user['nama_lengkap'],
        'username' => $user['username'],
        'role' => $user['role']
    ];

    /**
     * Mencatat log aktivitas login berhasil ke dalam tabel database log_aktivitas.
     */
    log_aktivitas('Login', 'users', $user['id'], 'User berhasil login');

    /**
     * Membersihkan sisa pesan flash error dari percobaan sebelumnya agar tidak terbawa saat sukses.
     */
    unset($_SESSION['_flash']);

    /**
     * Menyetel pesan flash sukses penyambutan dan mengalihkan pengguna ke halaman dashboard utama.
     */
    set_flash('success', 'Login berhasil. Selamat datang, ' . $user['nama_lengkap'] . '!', 'success');
    redirect('/modules/dashboard');

} catch (Exception $e) {
    /**
     * Penanganan error tak terduga (Exception): 
     * Jika terjadi gangguan sistem atau database saat proses login, 
     * set pesan flash error umum dan arahkan kembali pengguna ke halaman login.
     */
    set_flash('error', 'Terjadi kesalahan saat login. Silakan coba lagi.', 'danger');
    redirect('/auth/login');
}
