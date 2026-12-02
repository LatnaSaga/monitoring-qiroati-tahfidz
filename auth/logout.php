
<?php

// ========================================
// LOGOUT PENGGUNA
// ========================================

session_start();

// 1. Logout hanya melalui metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

// 2. Validasi token keamanan CSRF
$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit('Permintaan tidak valid.');
}

// 3. Menghapus seluruh data session
$_SESSION = [];

// 4. Menghapus cookie session
if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// 5. Menghancurkan session
session_destroy();

// 6. Kembali ke halaman login
header('Location: ../login.php');
exit;
