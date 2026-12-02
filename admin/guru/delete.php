<?php
require_once __DIR__ . '/../../auth/guard.php';
requireRole(['admin']);
require_once __DIR__ . '/../../config/db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); http_response_code(405); exit('Metode tidak diizinkan.'); }
$token = $_POST['csrf_token'] ?? null;
if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) { http_response_code(403); exit('Permintaan tidak valid.'); }
$id = filter_input(INPUT_POST, 'id_pengguna', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>4294967295]]);
if (!$id) { http_response_code(400); exit('ID guru tidak valid.'); }
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT id_pengguna FROM pengguna WHERE id_pengguna=? AND peran='guru' FOR UPDATE");
    $stmt->execute([$id]);
    if (!$stmt->fetchColumn()) { $pdo->rollBack(); http_response_code(404); exit('Guru tidak ditemukan.'); }
    $stmt = $pdo->prepare('SELECT id_pengguna FROM guru WHERE id_pengguna=? FOR UPDATE');
    $stmt->execute([$id]);
    if (!$stmt->fetchColumn()) { $pdo->rollBack(); http_response_code(404); exit('Guru tidak ditemukan.'); }
    foreach (['kelompok_qiroati','progress_qiroati','setoran_tahfidz','ujian_jilid'] as $table) {
        $stmt = $pdo->prepare("SELECT id_guru FROM $table WHERE id_guru=? LIMIT 1 FOR UPDATE");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn()) { $pdo->rollBack(); http_response_code(409); exit('Guru memiliki penugasan atau riwayat dan tidak dapat dihapus.'); }
    }
    $stmt = $pdo->prepare('DELETE FROM guru WHERE id_pengguna=?');
    $stmt->execute([$id]);
    if ($stmt->rowCount() !== 1) { throw new RuntimeException('Delete guru gagal'); }
    $stmt = $pdo->prepare("DELETE FROM pengguna WHERE id_pengguna=? AND peran='guru'");
    $stmt->execute([$id]);
    if ($stmt->rowCount() !== 1) { throw new RuntimeException('Delete pengguna gagal'); }
    $pdo->commit();
    $_SESSION['guru_delete_flash'] = 'Data guru dan akun pengguna berhasil dihapus.';
    header('Location: index.php', true, 303); exit;
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($ex->getMessage());
    if ($ex instanceof PDOException && (int)($ex->errorInfo[1] ?? 0) === 1451) { http_response_code(409); exit('Guru masih memiliki data terkait.'); }
    http_response_code(500); exit('Penghapusan gagal. Silakan coba kembali.');
}
