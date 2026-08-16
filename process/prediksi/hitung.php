<?php

require_once __DIR__ . '/../../config/helper.php';
require_once __DIR__ . '/../../validation/prediksi.php';

if (!is_post()) {
    redirect('/modules/prediksi/index');
}

try {
    $validation = validate_prediksi($_POST);

    if (!$validation['valid']) {
        $_SESSION['_old'] = $_POST;
        $_SESSION['_validation_errors'] = $validation['errors'];
        set_flash('error', 'Periksa kembali isian formulir.', 'danger');
        redirect('/modules/prediksi/index');
    }

    $data = $validation['data'];
    $id_barang_input = (int)$data['id_barang'];
    $window_size = (int)$data['window_size'];
    $periode_target = escape($data['periode_target']);
    $periode_target_date = $periode_target . '-01';

    $barang_list = [];
    if ($id_barang_input === 0) {
        $sql = "SELECT id, kode_barang, nama_barang FROM barang ORDER BY id";
        $result = query($sql);
        $barang_list = fetch_all($result);
    } else {
        $sql = "SELECT id, kode_barang, nama_barang FROM barang WHERE id = $id_barang_input LIMIT 1";
        $result = query($sql);
        $row = fetch_one($result);
        if ($row) {
            $barang_list[] = $row;
        }
    }

    if (empty($barang_list)) {
        set_flash('error', 'Tidak ada data barang yang valid.', 'danger');
        redirect('/modules/prediksi/index');
    }

    $target_tahun = (int)substr($periode_target, 0, 4);
    $target_bulan = (int)substr($periode_target, 5, 2);

    $jumlah_sukses = 0;
    $jumlah_gagal = 0;

    foreach ($barang_list as $barang) {
        $id_barang = (int)$barang['id'];

        $periode_list = [];
        $t = $target_tahun;
        $b = $target_bulan;

        for ($i = 0; $i < $window_size; $i++) {
            $b--;
            if ($b < 1) {
                $b = 12;
                $t--;
            }
            $periode = sprintf('%04d-%02d-01', $t, $b);
            array_unshift($periode_list, $periode);
        }

        $nilai_array = [];
        foreach ($periode_list as $periode) {
            $sql = "SELECT jumlah_keluar FROM riwayat_stok WHERE id_barang = $id_barang AND periode = '$periode' LIMIT 1";
            $result = query($sql);
            $row = fetch_one($result);
            $nilai_array[] = $row ? (int)$row['jumlah_keluar'] : 0;
        }

        $jumlah_data = count($nilai_array);
        $nilai_prediksi = 0;
        $total_terpakai = 0;
        if ($jumlah_data > 0) {
            $nilai_prediksi = array_sum($nilai_array) / $jumlah_data;
            $total_terpakai = $jumlah_data;
        }

        $sql_cek_aktual = "SELECT jumlah_keluar FROM riwayat_stok WHERE id_barang = $id_barang AND periode = '$periode_target_date' LIMIT 1";
        $res_aktual = query($sql_cek_aktual);
        $row_aktual = fetch_one($res_aktual);
        $nilai_aktual = $row_aktual ? (int)$row_aktual['jumlah_keluar'] : null;

        $error = null;
        $abs_error = null;
        if ($nilai_aktual !== null) {
            $error = $nilai_aktual - $nilai_prediksi;
            $abs_error = abs($error);
        }

        $nilai_prediksi_sql = round($nilai_prediksi, 2);
        $nilai_aktual_sql = $nilai_aktual !== null ? (int)$nilai_aktual : 'NULL';
        $error_sql = $error !== null ? round($error, 2) : 'NULL';
        $abs_error_sql = $abs_error !== null ? round($abs_error, 2) : 'NULL';

        $sql_upsert = "INSERT INTO prediksi (id_barang, periode_prediksi, jumlah_data, window_size, nilai_aktual, nilai_prediksi, error, abs_error) VALUES (";
        $sql_upsert .= "$id_barang, '$periode_target_date', $total_terpakai, $window_size, $nilai_aktual_sql, $nilai_prediksi_sql, $error_sql, $abs_error_sql)";
        $sql_upsert .= " ON DUPLICATE KEY UPDATE ";
        $sql_upsert .= "jumlah_data = $total_terpakai, ";
        $sql_upsert .= "nilai_aktual = $nilai_aktual_sql, ";
        $sql_upsert .= "nilai_prediksi = $nilai_prediksi_sql, ";
        $sql_upsert .= "error = $error_sql, ";
        $sql_upsert .= "abs_error = $abs_error_sql";

        query($sql_upsert);
        $jumlah_sukses++;
    }

    log_aktivitas('Hitung', 'prediksi', null, "Hitung prediksi SMA window=$window_size, periode=$periode_target, " . $jumlah_sukses . " barang");

    if ($jumlah_gagal > 0) {
        set_flash('warning', "Prediksi selesai. $jumlah_sukses berhasil, $jumlah_gagal kurang data.", 'warning');
    } else {
        set_flash('success', "Prediksi berhasil dihitung untuk $jumlah_sukses barang.", 'success');
    }
    redirect('/modules/prediksi/index');

} catch (Exception $e) {
    set_flash('error', 'Terjadi kesalahan saat menghitung prediksi.', 'danger');
    redirect('/modules/prediksi/index');
}
