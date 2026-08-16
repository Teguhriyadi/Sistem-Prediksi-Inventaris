<?php

require_once __DIR__ . '/../config/helper.php';

$rules = [
    'kode_kategori' => ['required', 'unique:kategori_barang,kode_kategori', 'max:20'],
    'nama_kategori' => ['required', 'max:100'],
    'deskripsi' => []
];

function validate_kategori_barang($data, $ignoreId = null) {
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
