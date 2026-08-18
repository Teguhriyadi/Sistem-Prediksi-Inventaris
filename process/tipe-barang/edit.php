<?php

/**
 * Memuat file fungsi-fungsi helper global aplikasi dan file aturan validasi untuk tipe barang.
 */
require_once __DIR__ . '/../../config/helper.php';
require_once __DIR__ . '/../../validation/tipe-barang.php';

/**
 * Pengecekan metode request:
 * Jika halaman diakses bukan menggunakan metode HTTP POST,
 * maka pengguna akan dialihkan kembali ke halaman indeks tipe barang.
 */
if (!is_post()) {
    redirect('/modules/tipe-barang/index');
}

try {
    /**
     * Mengambil dan membersihkan ID tipe barang yang dikirimkan melalui data POST,
     * memastikan nilainya berupa integer positif.
     */
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    /**
     * Jika ID tidak valid (kurang dari atau sama dengan 0), 
     * set pesan flash error dan alihkan kembali ke halaman indeks tipe barang.
     */
    if ($id <= 0) {
        set_flash('error', 'Data tidak valid.', 'danger');
        redirect('/modules/tipe-barang/index');
    }

    /**
     * Melakukan validasi data input dari form edit tipe barang ($_POST) menggunakan fungsi validate_tipe_barang(),
     * dengan menyertakan $id agar pengecekan keunikan (unique) mengabaikan data milik sendiri.
     */
    $validation = validate_tipe_barang($_POST, $id);

    /**
     * Jika proses validasi gagal:
     * Simpan data input lama ke session (_old), simpan daftar pesan error validasi, 
     * set pesan flash peringatan, lalu arahkan kembali pengguna ke halaman form edit tipe barang terkait.
     */
    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        $_SESSION['_validation_errors'] = $validation['errors'];
        set_flash('error', 'Periksa kembali isian formulir.', 'danger');
        redirect('/modules/tipe-barang/edit?id=' . $id);
    }

    /**
     * Mengambil data yang telah divalidasi dan dibersihkan.
     */
    $data = $validation['data'];

    /**
     * Melakukan sanitasi input kode, nama, dan deskripsi tipe barang agar aman sebelum masuk ke query database.
     */
    $kode = escape($data['kode_tipe']);
    $nama = escape($data['nama_tipe']);
    $deskripsi = escape($data['deskripsi']);

    /**
     * Membentuk dan menjalankan query SQL untuk memperbarui (UPDATE) data tipe barang berdasarkan ID.
     */
    $sql = "UPDATE tipe_barang SET kode_tipe = '$kode', nama_tipe = '$nama', deskripsi = '$deskripsi' WHERE id = $id";
    query($sql);

    /**
     * Mencatat log aktivitas perubahan data tipe barang ke dalam sistem.
     */
    log_aktivitas('Edit', 'tipe_barang', $id, 'Edit tipe barang: ' . $nama);

    /**
     * Menyetel pesan flash sukses dan mengalihkan pengguna kembali ke halaman indeks tipe barang.
     */
    set_flash('success', 'tipe barang berhasil diperbarui.', 'success');
    redirect('/modules/tipe-barang/index');

} catch (Exception $e) {
    /**
     * Penanganan error: Jika terjadi kesalahan sistem atau database saat proses pembaruan data,
     * set pesan flash error dan arahkan kembali pengguna ke halaman form edit (atau indeks jika ID belum terdefinisi).
     */
    set_flash('error', 'Terjadi kesalahan. Data gagal diperbarui.', 'danger');
    redirect('/modules/tipe-barang/edit?id=' . ($id ?? 0));
}
