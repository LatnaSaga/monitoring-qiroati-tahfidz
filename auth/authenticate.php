
<?php

// ========================================
// AUTENTIKASI PENGGUNA
// ========================================

// 1. Memulai session
session_start();

// 2. Menghubungkan database
require_once __DIR__ . '/../config/db.php';

// 3. Memastikan request menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

// 4. Mengambil data dari form login
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// 5. Memeriksa input kosong
if ($username === '' || $password === '') {
    $_SESSION['login_error'] =
        'Username dan password wajib diisi.';

    header('Location: ../login.php');
    exit;
}

// 6. Mencari pengguna berdasarkan username
$sql = "SELECT id_pengguna,
               username,
               password,
               nama_lengkap,
               peran
        FROM pengguna
        WHERE username = :username
        LIMIT 1";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'username' => $username
]);

$pengguna = $stmt->fetch(PDO::FETCH_ASSOC);

// 7. Memeriksa username dan password
if (!$pengguna ||
    !password_verify($password, $pengguna['password'])) {

    $_SESSION['login_error'] =
        'Username atau password salah.';

    header('Location: ../login.php');
    exit;
}

// 8. Memastikan peran pengguna valid
$peranValid = ['admin', 'guru', 'orang_tua'];

if (!in_array($pengguna['peran'], $peranValid, true)) {
    $_SESSION['login_error'] =
        'Akun tidak dapat digunakan.';

    header('Location: ../login.php');
    exit;
}

// 9. Membuat session pengguna
session_regenerate_id(true);

unset($_SESSION['login_error']);

$_SESSION['id_pengguna'] = $pengguna['id_pengguna'];
$_SESSION['username'] = $pengguna['username'];
$_SESSION['nama_lengkap'] = $pengguna['nama_lengkap'];
$_SESSION['peran'] = $pengguna['peran'];


// ========================================
// 10. REDIRECT BERDASARKAN PERAN
// ========================================

switch ($pengguna['peran']) {

    case 'admin':
        header('Location: ../admin/index.php');
        exit;

    case 'guru':
        header('Location: ../guru/index.php');
        exit;

    case 'orang_tua':
        header('Location: ../orang_tua/index.php');
        exit;

    default:
        http_response_code(403);
        exit('Peran pengguna tidak valid.');
}
