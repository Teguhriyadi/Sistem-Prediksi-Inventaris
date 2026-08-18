<?php

require_once __DIR__ . '/../config/helper.php';

$rules = [
    'id_barang' => ['required', 'numeric'],
    'jumlah_permintaan' => ['required', 'integer', 'min:1'],
    'tujuan' => ['max:150'],
    'keterangan' => []
];

function validate_permintaan_barang($data) {
    global $rules;

    $errors = [];
    $clean = [];

    foreach ($rules as $field => $fieldRules) {
        $value = isset($data[$field]) ? trim($data[$field]) : '';
        $clean[$field] = $value;

        foreach ($fieldRules as $rule) {
            if ($rule === 'required') {
                if ($value === '') {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' harus diisi';
                    break;
                }
            }

            if (str_starts_with($rule, 'max:')) {
                $max = (int)substr($rule, 4);
                if (strlen($value) > $max) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' maksimal ' . $max . ' karakter';
                    break;
                }
            }

            if (str_starts_with($rule, 'min:')) {
                $min = (int)substr($rule, 4);
                if ($value !== '' && is_numeric($value) && (int)$value < $min) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' minimal ' . $min;
                    break;
                }
            }

            if ($rule === 'numeric' && $value !== '') {
                if (!is_numeric($value)) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' harus angka';
                    break;
                }
            }

            if ($rule === 'integer' && $value !== '') {
                if (!ctype_digit((string)$value) && !(is_numeric($value) && (int)$value == $value)) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' harus bilangan bulat';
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
