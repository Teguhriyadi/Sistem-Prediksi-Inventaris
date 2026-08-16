<?php

/**
 * Memuat file fungsi-fungsi helper global aplikasi dan file aturan validasi untuk akun pengguna.
 */
require_once __DIR__ . '/../../config/helper.php';
require_once __DIR__ . '/../../validation/akun.php';

/**
 * Pengecekan metode request:
 * Jika halaman diakses bukan menggunakan metode HTTP POST,
 * maka pengguna akan dialihkan kembali ke halaman indeks kelola akun.
 */
if (!is_post()) {
    redirect('/modules/kelola-akun/index');
}

try {
    /**
     * Mengambil dan membersihkan ID akun yang dikirimkan melalui data POST,
     * memastikan nilainya berupa integer positif.
     */
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    /**
     * Jika ID tidak valid (kurang dari atau sama dengan 0), 
     * set pesan flash error dan alihkan kembali ke halaman indeks kelola akun.
     */
    if ($id <= 0) {
        set_flash('error', 'Data tidak valid.', 'danger');
        redirect('/modules/kelola-akun/index');
    }

    /**
     * Melakukan validasi data input dari form edit akun ($_POST) menggunakan fungsi validate_akun(),
     * dengan menyertakan $id untuk pengecekan keunikan (unique) dan flag true untuk mode edit.
     */
    $validation = validate_akun($_POST, $id, true);

    /**
     * Jika proses validasi gagal:
     * Simpan data input lama ke session (_old), simpan daftar pesan error validasi, 
     * set pesan flash peringatan, lalu arahkan kembali pengguna ke halaman form edit akun terkait.
     */
    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        $_SESSION['_validation_errors'] = $validation['errors'];
        set_flash('error', 'Periksa kembali isian formulir.', 'danger');
        redirect('/modules/kelola-akun/edit?id=' . $id);
    }

    /**
     * Mengambil data yang telah divalidasi dan dibersihkan.
     */
    $data = $validation['data'];

    /**
     * Melakukan sanitasi input atribut akun (nama, username, email, no telepon, role) 
     * agar aman sebelum dimasukkan ke dalam query database.
     */
    $nama_lengkap = escape($data['nama_lengkap']);
    $username = escape($data['username']);
    $email = escape($data['email']);
    $no_telepon = escape($data['no_telepon']);
    $role = escape($data['role']);

    /**
     * Membentuk bagian awal query SQL untuk memperbarui data pada tabel users.
     */
    $sql = "UPDATE users SET nama_lengkap = '$nama_lengkap', username = '$username', email = '$email', no_telepon = '$no_telepon', role = '$role'";

    /**
     * Pengecekan password: 
     * Jika kolom password diisi oleh pengguna saat mengedit, lakukan hashing password menggunakan bcrypt 
     * dan tambahkan pembaruan kolom password ke dalam query SQL. Jika kosong, password lama dipertahankan.
     */
    if (!empty($data['password'])) {
        $password = password_hash($data['password'], PASSWORD_BCRYPT);
        $sql .= ", password = '$password'";
    }

    /**
     * Menambahkan klausa WHERE berdasarkan ID akun, lalu menjalankan query ke database.
     */
    $sql .= " WHERE id = $id";
    query($sql);

    /**
     * Mencatat log aktivitas perubahan data akun pengguna ke dalam sistem.
     */
    log_aktivitas('Edit', 'users', $id, 'Edit akun user: ' . $nama_lengkap . ' (' . $role . ')');

    /**
     * Menyetel pesan flash sukses dan mengalihkan pengguna kembali ke halaman indeks kelola akun.
     */
    set_flash('success', 'Akun user berhasil diperbarui.', 'success');
    redirect('/modules/kelola-akun/index');

} catch (Exception $e) {
    /**
     * Penanganan error: Jika terjadi kesalahan sistem atau database saat proses pembaruan data,
     * set pesan flash error dan arahkan kembali pengguna ke halaman form edit (atau indeks jika ID belum terdefinisi).
     */
    set_flash('error', 'Terjadi kesalahan. Data gagal diperbarui.', 'danger');
    redirect('/modules/kelola-akun/edit?id=' . ($id ?? 0));
}
