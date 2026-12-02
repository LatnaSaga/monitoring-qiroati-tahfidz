
<?php

// ========================================
// AUTHENTICATION & AUTHORIZATION GUARD
// ========================================

// 1. Memulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Membuat token keamanan CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 2. Memastikan pengguna sudah login
function requireLogin()
{
    if (empty($_SESSION['id_pengguna'])) {

        $_SESSION['login_error'] =
            'Silakan login terlebih dahulu.';

        header('Location: /monitoring_qiroati/login.php');
        exit;
    }
}

// 3. Memastikan peran pengguna sesuai
function requireRole($allowedRoles)
{
    requireLogin();

    $peran = $_SESSION['peran'] ?? '';

    if (!in_array($peran, $allowedRoles, true)) {

        http_response_code(403);

        exit('403 Forbidden - Anda tidak memiliki hak akses.');
    }
}
