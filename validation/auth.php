<?php

/**
 * Memuat file helper global untuk fungsi-fungsi pendukung.
 */
require_once __DIR__ . '/../config/helper.php';

/**
 * Mendefinisikan aturan validasi (validation rules) untuk proses autentikasi (login),
 * di mana field username dan password wajib diisi.
 */
$rules = [
    'username' => ['required'],
    'password' => ['required']
];

/**
 * Fungsi untuk memvalidasi data input autentikasi berdasarkan aturan ($rules) yang telah ditentukan.
 * 
 * @param array $data Data input yang akan divalidasi (biasanya dari $_POST).
 * @return array Mengembalikan array asosiatif yang berisi status validitas, daftar pesan error, dan data yang sudah dibersihkan.
 */
function validate_auth($data) {
    global $rules;

    $errors = [];
    $clean = [];

    // Melakukan perulangan pada setiap aturan field yang didefinisikan
    foreach ($rules as $field => $fieldRules) {
        // Mengambil nilai input, membersihkan spasi di awal/akhir, atau mengosongkannya jika tidak ada
        $value = isset($data[$field]) ? trim($data[$field]) : '';
        $clean[$field] = $value;

        // Mengecek setiap aturan pada field terkait
        foreach ($fieldRules as $rule) {
            // Jika aturan 'required' terpenuhi namun nilai input kosong, catat pesan error
            if ($rule === 'required' && $value === '') {
                $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' harus diisi';
                break;
            }
        }
    }

    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'data' => $clean
    ];
}

/**
 * Mengembalikan array aturan validasi agar dapat digunakan oleh file lain yang membutuhkan (return based configuration).
 */
return $rules;
