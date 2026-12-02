<?php
require_once __DIR__ . '/../../auth/guard.php';
requireRole(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); http_response_code(405); exit('Metode tidak diizinkan.'); }
$token = $_POST['csrf_token'] ?? null;
if (!is_string($token) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) { http_response_code(403); exit('Permintaan tidak valid.'); }
$id = filter_input(INPUT_POST, 'id_siswa', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>4294967295]]);
if (!$id) { http_response_code(400); exit('ID siswa tidak valid.'); }
require_once __DIR__ . '/../../config/db.php';
try {
    $stmt = $pdo->prepare('DELETE FROM siswa WHERE id_siswa = :id AND NOT EXISTS (SELECT 1 FROM progress_qiroati p WHERE p.id_siswa=siswa.id_siswa) AND NOT EXISTS (SELECT 1 FROM setoran_tahfidz t WHERE t.id_siswa=siswa.id_siswa) AND NOT EXISTS (SELECT 1 FROM ujian_jilid u WHERE u.id_siswa=siswa.id_siswa)');
    $stmt->execute(['id'=>$id]);
    $_SESSION['siswa_delete_flash'] = $stmt->rowCount() === 1 ? 'Data siswa berhasil dihapus.' : 'Siswa tidak ditemukan atau memiliki riwayat pembelajaran sehingga tidak dapat dihapus.';
} catch (PDOException $ex) {
    if ((int)($ex->errorInfo[1] ?? 0) === 1451) { $_SESSION['siswa_delete_flash'] = 'Siswa masih memiliki data terkait sehingga tidak dapat dihapus.'; }
    else { error_log($ex->getMessage()); http_response_code(500); exit('Penghapusan belum dapat dilakukan.'); }
}
header('Location: index.php', true, 303);
exit;
