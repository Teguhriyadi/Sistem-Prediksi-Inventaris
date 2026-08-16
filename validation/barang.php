<?php

require_once __DIR__ . '/../config/helper.php';

$rules = [
    'kode_barang' => ['required', 'unique:barang,kode_barang', 'max:30'],
    'nama_barang' => ['required', 'max:200'],
    'id_kategori' => ['required', 'numeric'],
    'satuan' => ['required'],
    'harga_beli' => ['numeric', 'min:0'],
    'harga_jual' => ['numeric', 'min:0'],
    'stok' => ['integer', 'min:0'],
    'stok_minimum' => ['integer', 'min:0'],
    'stok_maksimum' => ['integer', 'min:0'],
    'lokasi_rak' => [],
    'deskripsi' => []
];

function validate_barang($data, $ignoreId = null) {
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

            if (str_starts_with($rule, 'max:')) {
                $max = (int)substr($rule, 4);
                if (strlen($value) > $max) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' maksimal ' . $max . ' karakter';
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

            if (str_starts_with($rule, 'min:')) {
                $min = (int)substr($rule, 4);
                if ($value !== '' && is_numeric($value) && (float)$value < $min) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' minimal ' . $min;
                    break;
                }
            }

            if (str_starts_with($rule, 'unique:')) {
                $parts = explode(',', substr($rule, 7));
                $table = $parts[0];
                $column = $parts[1] ?? $field;

                $sql = "SELECT id FROM $table WHERE $column = '" . escape($value) . "'";
                if ($ignoreId !== null) {
                    $sql .= " AND id != " . (int)$ignoreId;
                }
                $sql .= " LIMIT 1";

                $result = query($sql);
                if (fetch_one($result)) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' sudah digunakan';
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
