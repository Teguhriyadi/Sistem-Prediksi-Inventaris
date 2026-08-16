<?php

/**
 * Memuat file konfigurasi utama aplikasi (termasuk inisialisasi session dan konstanta BASE_URL).
 */
require_once __DIR__ . '/../config/app.php';

/**
 * Pengecekan sesi pengguna:
 * Jika pengguna sudah dalam keadaan login (session 'user' tersedia),
 * maka pengguna akan langsung dialihkan (redirect) ke halaman dashboard 
 * agar tidak bisa mengakses halaman login/auth kembali, lalu menghentikan eksekusi script.
 */
if (isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL . '/modules/dashboard');
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login · Sistem Manajemen Inventaris</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f4f6f9;
        }

        .login-container {
            width: 380px;
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .logo {
            text-align: center;
            margin-bottom: 20px;
        }

        .logo img {
            width: 100px;
            height: auto;
        }

        h2 {
            text-align: center;
            margin-bottom: 8px;
            color: #333;
        }

        .subtitle {
            text-align: center;
            color: #777;
            font-size: 14px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            color: #333;
            font-size: 14px;
            font-weight: bold;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            outline: none;
            font-size: 14px;
        }

        .form-group input:focus {
            border-color: #007bff;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 7px;
            background: #007bff;
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-login:hover {
            background: #0069d9;
        }

        .error {
            background: #f8d7da;
            color: #842029;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 13px;
            text-align: center;
        }

        .alert-custom {
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 13px;
            text-align: center;
            font-weight: 500;
        }

        .alert-danger {
            background: #f8d7da;
            color: #842029;
            border: 1px solid #f5c2c7;
        }

        .alert-success {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
        }
    </style>
</head>

<body class="bg-gradient-primary">
    <div class="login-container">

        <div class="logo">
            <img src="<?php BASE_URL ?>/assets/img/logo-csna.png" alt="Logo">
        </div>

        <h2>Sistem Inventaris</h2>

        <p class="subtitle">
            Service Point Cirebon
        </p>

        <?php 
        /**
         * Menampilkan pesan flash khusus menggunakan styling CSS murni di halaman login
         */
        if (!empty($_SESSION['_flash'])) {
            foreach ($_SESSION['_flash'] as $key => $flash) {
                // Tentukan class berdasarkan tipe (danger/error atau success)
                $alertClass = ($flash['type'] === 'success') ? 'alert-success' : 'alert-danger';
                echo '<div class="alert-custom ' . $alertClass . '">' . htmlspecialchars($flash['message']) . '</div>';
                unset($_SESSION['_flash'][$key]);
            }
        }
        ?>

        <form action="<?= BASE_URL ?>/process/auth/login" method="POST">

            <div class="form-group">
                <label>Username</label>

                <input
                    type="text"
                    name="username"
                    placeholder="Masukkan username"
                    required>
            </div>

            <div class="form-group">
                <label>Password</label>

                <input
                    type="password"
                    name="password"
                    placeholder="Masukkan password"
                    required>
            </div>

            <button
                type="submit"
                name="login"
                class="btn-login">
                Login
            </button>

        </form>

    </div>

</body>

</html>