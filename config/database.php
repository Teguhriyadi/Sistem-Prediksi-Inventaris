<?php

require_once __DIR__ . '/app.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "inventaris";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal : " . mysqli_connect_error());
}

/**
 * Menjalankan query SQL menggunakan koneksi database global ($conn).
 * Jika query gagal dieksekusi, script akan dihentikan dan menampilkan pesan error dari database.
 */
function query($sql) {
    global $conn;
    $result = mysqli_query($conn, $sql);
    if (!$result) {
        die("Query gagal: " . mysqli_error($conn));
    }
    return $result;
}

/**
 * Melakukan escaping pada string menggunakan koneksi database global ($conn) 
 * untuk mencegah serangan SQL Injection sebelum dimasukkan ke dalam query.
 */
function escape($str) {
    global $conn;
    return mysqli_real_escape_string($conn, $str);
}

/**
 * Mengambil seluruh baris hasil query SQL ke dalam bentuk array asosiatif multidimensi.
 */
function fetch_all($result) {
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

/**
 * Mengambil satu baris data pertama dari hasil query SQL ke dalam bentuk array asosiatif.
 */
function fetch_one($result) {
    return mysqli_fetch_assoc($result);
}

/**
 * Mendapatkan ID (auto-increment) yang dihasilkan oleh operasi INSERT terakhir 
 * pada koneksi database aktif.
 */
function insert_id() {
    global $conn;
    return mysqli_insert_id($conn);
}
