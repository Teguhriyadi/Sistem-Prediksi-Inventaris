<?php

require_once __DIR__ . '/../config/helper.php';

$rules = [
    'kode_transaksi' => [],
    'tanggal_masuk' => ['required', 'date'],
    'id_supplier' => ['numeric'],
    'id_barang' => ['required', 'numeric'],
    'jumlah_masuk' => ['required', 'integer', 'gt:0'],
    'harga_satuan' => ['numeric', 'min:0'],
    'no_surat_jalan' => [],
    'catatan' => []
];

function validate_transaksi_masuk($data) {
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

            if (str_starts_with($rule, 'min:')) {
                $min = (int)substr($rule, 4);
                if ($value !== '' && is_numeric($value) && (float)$value < $min) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' minimal ' . $min;
                    break;
                }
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
