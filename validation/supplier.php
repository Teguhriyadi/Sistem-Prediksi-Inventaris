<?php

require_once __DIR__ . '/../config/helper.php';

$rules = [
    'kode_supplier' => ['required', 'unique:supplier,kode_supplier', 'max:20'],
    'nama_supplier' => ['required', 'max:150'],
    'alamat' => [],
    'no_telepon' => ['max:20'],
    'email' => ['valid_email'],
    'nama_kontak' => ['max:100']
];

function validate_supplier($data, $ignoreId = null) {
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

            if ($rule === 'valid_email' && $value !== '') {
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = 'Format email tidak valid';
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
