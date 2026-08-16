<?php

require_once __DIR__ . '/../config/helper.php';

$rules = [
    'id_barang' => ['required'],
    'window_size' => ['required', 'in:3,4,6'],
    'periode_target' => ['required', 'format:YYYY-MM']
];

function validate_prediksi($data) {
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

            if (str_starts_with($rule, 'in:')) {
                $allowed = explode(',', substr($rule, 3));
                if (!in_array($value, $allowed)) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' tidak valid';
                    break;
                }
            }

            if ($rule === 'format:YYYY-MM' && $value !== '') {
                if (!preg_match('/^\d{4}-\d{2}$/', $value)) {
                    $errors[$field] = 'Format periode harus YYYY-MM';
                    break;
                }
                $parts = explode('-', $value);
                $tahun = (int)$parts[0];
                $bulan = (int)$parts[1];
                if ($bulan < 1 || $bulan > 12) {
                    $errors[$field] = 'Bulan tidak valid';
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
