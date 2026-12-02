<?php
require_once __DIR__ . '/../../auth/guard.php';
requireRole(['admin']);
require_once __DIR__ . '/../../config/db.php';
$pageTitle = 'Edit Orang Tua';
$activeMenu = 'orang_tua';
function eOrtu($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>4294967295]]);
if (!$id) { http_response_code(400); exit('ID orang tua tidak valid.'); }
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET','POST'], true)) { http_response_code(405); exit('Metode tidak diizinkan.'); }
if ($method === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) { http_response_code(403); exit('Permintaan tidak valid.'); }
}
try {
    $stmt = $pdo->prepare("SELECT p.nama_lengkap,p.username,ot.no_telepon,ot.alamat,(SELECT COUNT(*) FROM siswa s WHERE s.id_orang_tua=ot.id_pengguna) AS jumlah_anak FROM pengguna p JOIN orang_tua ot ON ot.id_pengguna=p.id_pengguna WHERE p.id_pengguna=:id AND p.peran='orang_tua'");
    $stmt->execute(['id'=>$id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$record) { http_response_code(404); exit('Data orang tua tidak ditemukan.'); }
} catch (Throwable $ex) { error_log('Read edit orang tua gagal: '.get_class($ex)); http_response_code(500); exit('Data belum dapat dimuat.'); }
$fields = ['nama_lengkap'=>100,'no_telepon'=>20,'alamat'=>255];
$data = array_intersect_key($record,$fields);
$error = '';
if ($method === 'POST') {
    foreach ($fields as $key=>$max) {
        $value = $_POST[$key] ?? null;
        $data[$key] = is_string($value) ? trim($value) : '';
        if (!preg_match('/\A.{1,'.$max.'}\z/us', $data[$key]) || preg_match($key === 'alamat' ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/', $data[$key])) $error = 'Lengkapi seluruh identitas sesuai batas panjang kolom.';
    }
    if (!$error && !preg_match('/\A\+?[0-9][0-9 ()-]*\z/', $data['no_telepon'])) $error = 'Nomor telepon tidak valid.';
    if (!$error) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT id_pengguna FROM pengguna WHERE id_pengguna=:id AND peran='orang_tua' FOR UPDATE");
            $stmt->execute(['id'=>$id]);
            if (!$stmt->fetchColumn()) { $pdo->rollBack(); http_response_code(404); exit('Data orang tua tidak ditemukan.'); }
            $stmt = $pdo->prepare('SELECT id_pengguna FROM orang_tua WHERE id_pengguna=:id FOR UPDATE');
            $stmt->execute(['id'=>$id]);
            if (!$stmt->fetchColumn()) { $pdo->rollBack(); http_response_code(404); exit('Data orang tua tidak ditemukan.'); }
            $stmt = $pdo->prepare("UPDATE pengguna SET nama_lengkap=:nama WHERE id_pengguna=:id AND peran='orang_tua'");
            $stmt->execute(['nama'=>$data['nama_lengkap'],'id'=>$id]);
            $stmt = $pdo->prepare('UPDATE orang_tua SET no_telepon=:telepon,alamat=:alamat WHERE id_pengguna=:id');
            $stmt->execute(['telepon'=>$data['no_telepon'],'alamat'=>$data['alamat'],'id'=>$id]);
            $pdo->commit();
            $_SESSION['ortu_edit_flash'] = 'Data orang tua berhasil diperbarui.';
            header('Location: index.php', true, 303); exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Update orang tua gagal: '.get_class($ex));
            $error = 'Perubahan data orang tua belum dapat disimpan.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Edit Orang Tua | Madani Qur'an</title>
<link rel="stylesheet" href="../../assets/css/style.css"><link rel="stylesheet" href="../../assets/css/admin.css">
<style>
.ortu-create .back{display:inline-block;color:#24752D;font-weight:600;margin-bottom:20px}.ortu-create .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;margin:20px 0}.ortu-create .full{grid-column:1/-1}.ortu-create label{display:block;font-weight:600;margin-bottom:7px;font-size:16px}.ortu-create input,.ortu-create textarea{box-sizing:border-box;width:100%;min-height:48px;border:1px solid #849282;border-radius:4px;padding:10px 12px;font-size:17px;color:#242424;background:white}.ortu-create textarea{resize:vertical;font-family:inherit}.ortu-create input[readonly]{background:#F4F6F2}.ortu-create h3{font-size:20px;color:#194B23;margin-top:22px}.ortu-create .help{font-size:15px;color:#596358;margin:12px 0}.ortu-create .actions{display:flex;justify-content:flex-end;gap:12px;flex-wrap:wrap;border-top:1px solid #DDE3DA;padding-top:20px;margin-top:24px}.ortu-create .action{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:8px 16px;border:1px solid #24752D;border-radius:4px;background:#24752D;color:white;font-size:16px;font-weight:600;cursor:pointer}.ortu-create .secondary{background:white;color:#194B23}.ortu-create .error{padding:14px;background:#fff1f1;border:1px solid #a12626;color:#8b2020;margin:16px 0}.ortu-create hr{border:0;border-top:1px solid #DDE3DA;margin:24px 0}@media(max-width:768px){.ortu-create .form-grid{grid-template-columns:1fr}.ortu-create .actions>*{flex:1 1 100%}}
</style></head><body class="admin-page"><div class="admin-layout">
<?php require __DIR__ . '/../../includes/admin-sidebar.php'; ?>
<div class="admin-main-area"><?php require __DIR__ . '/../../includes/admin-header.php'; ?>
<main class="admin-content ortu-create"><a class="back" href="index.php">&larr; Kembali ke Data Orang Tua</a>
<section class="admin-content-panel"><h2>Identitas Orang Tua</h2>
<?php if ($error): ?><p class="error" role="alert"><?= eOrtu($error) ?></p><?php endif; ?>
<form method="post" action="edit.php?id=<?= $id ?>"><input type="hidden" name="csrf_token" value="<?= eOrtu($_SESSION['csrf_token']) ?>">
<div class="form-grid"><div class="full"><label for="nama_lengkap">Nama Lengkap *</label><input id="nama_lengkap" name="nama_lengkap" required maxlength="100" value="<?= eOrtu($data['nama_lengkap']) ?>"></div>
<div class="full"><label for="no_telepon">Nomor Telepon *</label><input id="no_telepon" name="no_telepon" type="tel" required maxlength="20" placeholder="Contoh: 081234567890" value="<?= eOrtu($data['no_telepon']) ?>"></div>
<div class="full"><label for="alamat">Alamat *</label><textarea id="alamat" name="alamat" required maxlength="255" rows="3" placeholder="Masukkan alamat lengkap"><?= eOrtu($data['alamat']) ?></textarea></div></div>
<hr><h3>Informasi Akun</h3><div class="form-grid">
<div><label for="username">Username</label><input id="username" value="<?= eOrtu($record['username']) ?>" readonly></div>
<div><label for="peran">Peran</label><input id="peran" value="Orang Tua" readonly></div>
<div class="full"><label for="jumlah_anak">Jumlah Anak Terdaftar</label><input id="jumlah_anak" value="<?= (int)$record['jumlah_anak'] ?> siswa" readonly></div></div>
<p class="help">Perubahan identitas tidak mengubah akun login atau relasi siswa. Relasi anak dikelola melalui Manajemen Data Siswa.</p>
<div class="actions"><a class="action secondary" href="index.php">Batal</a><button class="action" type="submit">Simpan Perubahan</button></div></form></section></main>
<footer class="admin-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer></div></div></body></html>
