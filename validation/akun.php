<?php

/**
 * Memuat file helper global untuk fungsi-fungsi pendukung.
 */
require_once __DIR__ . '/../config/helper.php';

/**
 * Mendefinisikan aturan validasi (validation rules) untuk data akun pengguna,
 * termasuk batasan panjang karakter, keunikan username, format email, dan pilihan role.
 */
$rules = [
    'nama_lengkap' => ['required', 'max:100'],
    'username' => ['required', 'max:50', 'unique:users,username'],
    'password' => ['required', 'min:6'],
    'email' => ['valid_email'],
    'no_telepon' => ['max:20'],
    'role' => ['required', 'in:SPL,Teknisi']
];

/**
 * Fungsi untuk memvalidasi data input akun berdasarkan aturan ($rules) yang telah ditentukan.
 * 
 * @param array $data Data input yang akan divalidasi (biasanya dari $_POST).
 * @param int|null $ignoreId ID data yang diabaikan saat pengecekan keunikan (digunakan saat proses edit data).
 * @param bool $isEdit Status apakah validasi ini digunakan untuk mode edit (true) atau tambah (false).
 * @return array Mengembalikan array asosiatif yang berisi status validitas, daftar pesan error, dan data yang sudah dibersihkan.
 */
function validate_akun($data, $ignoreId = null, $isEdit = false) {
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
            // Aturan 'required': memastikan field tidak kosong
            if ($rule === 'required') {
                // Jika dalam mode edit dan password kosong, abaikan validasi required (password opsional saat edit)
                if ($field === 'password' && $isEdit && $value === '') {
                    continue;
                }
                if ($value === '') {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' harus diisi';
                    break;
                }
            }

            // Aturan 'max:X': membatasi panjang karakter maksimal
            if (str_starts_with($rule, 'max:')) {
                $max = (int)substr($rule, 4);
                if (strlen($value) > $max) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' maksimal ' . $max . ' karakter';
                    break;
                }
            }

            // Aturan 'min:X': memastikan panjang karakter minimal
            if (str_starts_with($rule, 'min:')) {
                $min = (int)substr($rule, 4);
                // Jika dalam mode edit dan password kosong, abaikan validasi min karakter
                if ($field === 'password' && $isEdit && $value === '') {
                    continue;
                }
                if ($value !== '' && strlen($value) < $min) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' minimal ' . $min . ' karakter';
                    break;
                }
            }

            // Aturan 'valid_email': memeriksa format alamat email yang valid
            if ($rule === 'valid_email' && $value !== '') {
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = 'Format email tidak valid';
                    break;
                }
            }

            // Aturan 'in:val1,val2,...': memastikan nilai input sesuai dengan daftar pilihan yang diizinkan
            if (str_starts_with($rule, 'in:')) {
                $allowed = explode(',', substr($rule, 3));
                if (!in_array($value, $allowed)) {
                    $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' tidak valid';
                    break;
                }
            }

            // Aturan 'unique:tabel,kolom': memastikan nilai input bersifat unik di dalam database
            if (str_starts_with($rule, 'unique:')) {
                $parts = explode(',', substr($rule, 7));
                $table = $parts[0];
                $column = $parts[1] ?? $field;

                $sql = "SELECT id FROM $table WHERE $column = '" . escape($value) . "'";
                // Jika mode edit, kecualikan ID data milik sendiri dari pengecekan keunikan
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

/**
 * Mengembalikan array aturan validasi agar dapat digunakan oleh file lain yang membutuhkan.
 */
return $rules;
