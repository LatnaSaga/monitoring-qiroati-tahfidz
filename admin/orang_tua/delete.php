<?php
require_once __DIR__ . '/../../auth/guard.php';
requireRole(['admin']);
require_once __DIR__ . '/../../config/db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); http_response_code(405); exit('Method Not Allowed'); }
$token = $_POST['csrf_token'] ?? null;
if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) { http_response_code(403); exit('Forbidden'); }
$id = filter_input(INPUT_POST, 'id_pengguna', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>4294967295]]);
if (!$id) { http_response_code(400); exit('ID orang tua tidak valid.'); }
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT id_pengguna FROM pengguna WHERE id_pengguna = ? AND peran = 'orang_tua' FOR UPDATE");
    $stmt->execute([$id]);
    if (!$stmt->fetchColumn()) { $pdo->rollBack(); http_response_code(404); exit('Orang tua tidak ditemukan.'); }
    $stmt = $pdo->prepare('SELECT id_pengguna FROM orang_tua WHERE id_pengguna = ? FOR UPDATE');
    $stmt->execute([$id]);
    if (!$stmt->fetchColumn()) { $pdo->rollBack(); http_response_code(404); exit('Orang tua tidak ditemukan.'); }
    $stmt = $pdo->prepare('SELECT id_siswa FROM siswa WHERE id_orang_tua = ? LIMIT 1 FOR UPDATE');
    $stmt->execute([$id]);
    if ($stmt->fetchColumn()) { $pdo->rollBack(); http_response_code(409); exit('Orang tua masih memiliki siswa terdaftar.'); }
    $stmt = $pdo->prepare('DELETE FROM orang_tua WHERE id_pengguna = ?');
    $stmt->execute([$id]);
    if ($stmt->rowCount() !== 1) throw new RuntimeException('Unexpected parent delete count');
    $stmt = $pdo->prepare("DELETE FROM pengguna WHERE id_pengguna = ? AND peran = 'orang_tua'");
    $stmt->execute([$id]);
    if ($stmt->rowCount() !== 1) throw new RuntimeException('Unexpected account delete count');
    $pdo->commit();
    $_SESSION['ortu_delete_flash'] = 'Data orang tua berhasil dihapus.';
    header('Location: index.php', true, 303);
    exit;
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($ex->getMessage());
    if ($ex instanceof PDOException && (int)($ex->errorInfo[1] ?? 0) === 1451) { http_response_code(409); exit('Data masih memiliki relasi dan tidak dapat dihapus.'); }
    http_response_code(500); exit('Data orang tua gagal dihapus.');
}
