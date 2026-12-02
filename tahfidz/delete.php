<?php
// 1. Autentikasi dan otorisasi Guru.
require_once __DIR__ . '/../auth/guard.php';
requireRole(['guru']);

// 2. Penghapusan hanya melalui POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

// 3. Validasi CSRF token.
$token = $_POST['csrf_token'] ?? null;
$sessionToken = $_SESSION['csrf_token'] ?? null;
if (!is_string($token) || !is_string($sessionToken) ||
    $sessionToken === '' || !hash_equals($sessionToken, $token)) {
    http_response_code(403);
    exit('Permintaan tidak valid.');
}

// 4. Validasi composite primary key.
$options = ['options' => ['min_range' => 1, 'max_range' => 4294967295]];
$id_siswa = filter_input(INPUT_POST, 'id_siswa', FILTER_VALIDATE_INT, $options);
$no_sesi = filter_input(INPUT_POST, 'no_sesi_tahfidz', FILTER_VALIDATE_INT, $options);
$id_guru = (int) $_SESSION['id_pengguna'];
if (!$id_siswa || !$no_sesi) {
    http_response_code(400);
    exit('Identitas setoran tidak valid.');
}

require_once __DIR__ . '/../config/db.php';

// 5. Hapus hanya catatan milik Guru untuk siswa penugasannya.
try {
    $sql = 'DELETE st FROM setoran_tahfidz st
            WHERE st.id_siswa = :id_siswa
              AND st.no_sesi_tahfidz = :no_sesi
              AND st.id_guru = :id_guru
              AND EXISTS (
                  SELECT 1 FROM siswa s
                  JOIN kelompok_qiroati k ON k.id_kelompok = s.id_kelompok
                  WHERE s.id_siswa = st.id_siswa
                    AND k.id_guru = st.id_guru
              )';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'id_siswa' => $id_siswa,
        'no_sesi' => $no_sesi,
        'id_guru' => $id_guru
    ]);
    if ($stmt->rowCount() !== 1) {
        http_response_code(404);
        exit('Data setoran tidak ditemukan atau Anda tidak memiliki hak akses.');
    }
    header('Location: index.php', true, 303);
    exit;
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    http_response_code(500);
    exit('Setoran gagal dihapus. Silakan coba kembali.');
}
