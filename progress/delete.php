
<?php

// ========================================
// 1. PERLINDUNGAN AKSES HALAMAN
// ========================================

require_once __DIR__ . '/../auth/guard.php';

requireRole(['guru']);

require_once __DIR__ . '/../config/db.php';

// TAMBAHAN: Identitas guru dari session
$id_guru = (int) $_SESSION['id_pengguna'];


// ========================================
// 2. VALIDASI METODE REQUEST
// ========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);
    header('Allow: POST');

    exit("Metode request tidak diizinkan.");
}


// ========================================
// 3. VALIDASI TOKEN CSRF
// ========================================

// TAMBAHAN BARU
$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {

    http_response_code(403);

    exit("Permintaan tidak valid.");
}


// ========================================
// 4. MENGAMBIL IDENTITAS DATA
// ========================================

$id_siswa = filter_input(
    INPUT_POST,
    'id_siswa',
    FILTER_VALIDATE_INT
);

$no_sesi_progress = filter_input(
    INPUT_POST,
    'no_sesi_progress',
    FILTER_VALIDATE_INT
);


// ========================================
// 5. VALIDASI IDENTITAS DATA
// ========================================

if (
    !$id_siswa || $id_siswa < 1 ||
    !$no_sesi_progress || $no_sesi_progress < 1
) {

    http_response_code(400);

    exit("Identitas data tidak valid.");
}


// ========================================
// 6. QUERY DELETE
// ========================================

// PERBAIKAN: Hanya menghapus data milik
// guru yang sedang login

$sql = "DELETE p
        FROM progress_qiroati p
        WHERE p.id_siswa = :id_siswa
        AND p.no_sesi_progress = :no_sesi_progress
        AND p.id_guru = :id_guru
        AND EXISTS (
            SELECT 1
            FROM siswa s
            JOIN kelompok_qiroati k
                ON s.id_kelompok = k.id_kelompok
            WHERE s.id_siswa = p.id_siswa
            AND k.id_guru = p.id_guru
        )";

try {

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'id_siswa' => $id_siswa,
        'no_sesi_progress' => $no_sesi_progress,
        'id_guru' => $id_guru
    ]);

    // Memastikan data berhasil dihapus
    if ($stmt->rowCount() === 0) {

        http_response_code(404);

        exit("Data progress tidak ditemukan atau Anda tidak memiliki hak akses.");
    }

    // Kembali ke halaman daftar progress
    header("Location: index.php");
    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit("Gagal menghapus data progress.");
}


