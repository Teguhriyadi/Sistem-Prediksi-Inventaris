<?php

require_once __DIR__ . '/../config/helper.php';

$rules = [
    'kode_transaksi' => [],
    'tanggal_keluar' => ['required', 'date'],
    'id_barang' => ['required', 'numeric'],
    'jumlah_keluar' => ['required', 'integer', 'gt:0'],
    'tujuan' => [],
    'penerima' => [],
    'no_permintaan' => [],
    'catatan' => []
];

function validate_transaksi_keluar($data) {
    global $rules;

    $errors = [];
    $clean = [];

    foreach ($rules as $field => $fieldRules) {
        $value = isset($data[$field]) ? trim($data[$field]) : '';
        $clean[$field] = $value;

        foreach ($fieldRules as $rule) {
            if ($rule === 'required' && $value === '') {
                $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' harus diisi';
                break;
            }

            if ($rule === 'date' && $value !== '') {
                $d = DateTime::createFromFormat('Y-m-d', $value);
                if (!$d || $d->format('Y-m-d') !== $value) {
                    $errors[$field] = 'Format tanggal tidak valid (YYYY-MM-DD)';
                    break;
                }
            }

            if ($rule === 'numeric' && $value !== '') {
                if (!is_numeric($value)) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' harus berupa angka';
                    break;
                }
            }

            if ($rule === 'integer' && $value !== '') {
                if (!ctype_digit($value) && !(is_numeric($value) && (int)$value == $value)) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' harus berupa bilangan bulat';
                    break;
                }
            }

            if (str_starts_with($rule, 'gt:')) {
                $gt = (int)substr($rule, 3);
                if ($value !== '' && is_numeric($value) && (int)$value <= $gt) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' harus lebih besar dari ' . $gt;
                    break;
                }
            }
        }
    }

    if (empty($errors) && !empty($clean['id_barang']) && !empty($clean['jumlah_keluar'])) {
        $id_barang = (int)$clean['id_barang'];
        $sql = "SELECT stok FROM barang WHERE id = $id_barang LIMIT 1";
        $result = query($sql);
        $barang = fetch_one($result);

        if ($barang) {
            $stok_tersedia = (int)$barang['stok'];
            $jumlah_keluar = (int)$clean['jumlah_keluar'];
            if ($jumlah_keluar > $stok_tersedia) {
                $errors['jumlah_keluar'] = 'Stok tidak mencukupi. Stok tersedia ' . $stok_tersedia;
            }
        }
    }

    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'data' => $clean
    ];
}

return $rules;
