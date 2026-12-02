<?php
require_once __DIR__ . '/../../auth/guard.php';
requireRole(['admin']);
require_once __DIR__ . '/../../config/db.php';
$pageTitle = 'Edit Guru';
$activeMenu = 'guru';
function eGuru($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>4294967295]]);
if (!$id) { http_response_code(400); exit('ID guru tidak valid.'); }
$sql = "SELECT p.nama_lengkap,p.username,g.nip,g.spesialisasi FROM pengguna p JOIN guru g ON g.id_pengguna=p.id_pengguna WHERE p.id_pengguna=:id AND p.peran='guru'";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id'=>$id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$data) { http_response_code(404); exit('Data guru tidak ditemukan.'); }
} catch (PDOException $ex) { error_log('Read edit guru gagal'); http_response_code(500); exit('Data guru belum dapat dimuat.'); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) { http_response_code(403); exit('Permintaan tidak valid.'); }
    foreach (['nama_lengkap'=>100,'nip'=>30,'spesialisasi'=>100] as $key=>$max) {
        $value = $_POST[$key] ?? null;
        $data[$key] = is_string($value) ? trim($value) : '';
        if (!preg_match('/\A.{1,'.$max.'}\z/us', $data[$key]) || preg_match('/[\x00-\x1F\x7F]/', $data[$key])) $error = 'Lengkapi seluruh identitas sesuai batas panjang kolom.';
    }
    if (!$error) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare($sql . ' FOR UPDATE');
            $stmt->execute(['id'=>$id]);
            if (!$stmt->fetch(PDO::FETCH_ASSOC)) { $pdo->rollBack(); http_response_code(404); exit('Data guru tidak ditemukan.'); }
            $stmt = $pdo->prepare("UPDATE pengguna SET nama_lengkap=:nama WHERE id_pengguna=:id AND peran='guru'");
            $stmt->execute(['nama'=>$data['nama_lengkap'],'id'=>$id]);
            $stmt = $pdo->prepare('UPDATE guru SET nip=:nip, spesialisasi=:spesialisasi WHERE id_pengguna=:id');
            $stmt->execute(['nip'=>$data['nip'],'spesialisasi'=>$data['spesialisasi'],'id'=>$id]);
            $pdo->commit();
            header('Location: index.php'); exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($ex instanceof PDOException && (int)($ex->errorInfo[1] ?? 0) === 1062) $error = 'NIP sudah digunakan.';
            else { error_log('Update guru gagal: '.get_class($ex)); $error = 'Perubahan data guru belum dapat disimpan.'; }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Edit Guru | Madani Qur'an</title>
<link rel="stylesheet" href="../../assets/css/style.css"><link rel="stylesheet" href="../../assets/css/admin.css">
<style>
.guru-create .back{display:inline-block;color:#24752D;font-weight:600;margin-bottom:20px}.guru-create .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;margin:20px 0}.guru-create .full{grid-column:1/-1}.guru-create label{display:block;font-weight:600;margin-bottom:7px;font-size:16px}.guru-create input{box-sizing:border-box;width:100%;min-height:48px;border:1px solid #849282;border-radius:4px;padding:10px 12px;font-size:17px;color:#242424;background:white}.guru-create input[readonly]{background:#F4F6F2}.guru-create h3{font-size:20px;color:#194B23;margin-top:22px}.guru-create .help{font-size:15px;color:#596358;margin:12px 0}.guru-create .actions{display:flex;justify-content:flex-end;gap:12px;flex-wrap:wrap;border-top:1px solid #DDE3DA;padding-top:20px;margin-top:24px}.guru-create .action{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:8px 16px;border:1px solid #24752D;border-radius:4px;background:#24752D;color:white;font-size:16px;font-weight:600;cursor:pointer}.guru-create .secondary{background:white;color:#194B23}.guru-create .error{padding:14px;background:#fff1f1;border:1px solid #a12626;color:#8b2020;margin:16px 0}.guru-create hr{border:0;border-top:1px solid #DDE3DA;margin:24px 0}@media(max-width:768px){.guru-create .form-grid{grid-template-columns:1fr}.guru-create .actions>*{flex:1 1 100%}}
</style></head><body class="admin-page"><div class="admin-layout">
<?php require __DIR__ . '/../../includes/admin-sidebar.php'; ?>
<div class="admin-main-area"><?php require __DIR__ . '/../../includes/admin-header.php'; ?>
<main class="admin-content guru-create"><a class="back" href="index.php">&larr; Kembali ke Data Guru</a>
<section class="admin-content-panel"><h2>Identitas Guru</h2>
<?php if ($error): ?><p class="error" role="alert"><?= eGuru($error) ?></p><?php endif; ?>
<form method="post" action="edit.php?id=<?= (int)$id ?>"><input type="hidden" name="csrf_token" value="<?= eGuru($_SESSION['csrf_token']) ?>">
<div class="form-grid"><div class="full"><label for="nama_lengkap">Nama Lengkap *</label><input id="nama_lengkap" name="nama_lengkap" required maxlength="100" value="<?= eGuru($data['nama_lengkap']) ?>"></div>
<div><label for="nip">NIP *</label><input id="nip" name="nip" required maxlength="30" placeholder="Contoh: G006" value="<?= eGuru($data['nip']) ?>"></div>
<div><label for="spesialisasi">Spesialisasi *</label><input id="spesialisasi" name="spesialisasi" required maxlength="100" placeholder="Contoh: Qiroati Jilid 1-2" value="<?= eGuru($data['spesialisasi']) ?>"></div></div>
<hr><h3>Informasi Akun</h3><div class="form-grid">
<div><label for="username">Username</label><input id="username" readonly value="<?= eGuru($data['username']) ?>"></div>
<div><label for="peran">Peran</label><input id="peran" value="Guru" readonly></div></div>
<p class="help">Perubahan username dan password dilakukan melalui Manajemen Akun (fitur direncanakan). Penugasan kelompok dikelola terpisah.</p>
<div class="actions"><a class="action secondary" href="index.php">Batal</a><button class="action" type="submit">Simpan Perubahan</button></div></form></section></main>
<footer class="admin-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer></div></div></body></html>
