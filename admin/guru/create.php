<?php
require_once __DIR__ . '/../../auth/guard.php';
requireRole(['admin']);
require_once __DIR__ . '/../../config/db.php';
$pageTitle = 'Tambah Guru';
$activeMenu = 'guru';
function eGuru($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$fields = ['nama_lengkap'=>100, 'nip'=>30, 'spesialisasi'=>100, 'username'=>50];
$data = array_fill_keys(array_keys($fields), '');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403); exit('Permintaan tidak valid.');
    }
    foreach ($fields as $key=>$max) {
        $value = $_POST[$key] ?? null;
        $data[$key] = is_string($value) ? trim($value) : '';
        if (!preg_match('/\A.{1,'.$max.'}\z/us', $data[$key]) || preg_match('/[\x00-\x1F\x7F]/', $data[$key])) $error = 'Lengkapi seluruh identitas sesuai batas panjang kolom.';
    }
    $password = $_POST['password'] ?? null;
    $confirm = $_POST['konfirmasi_password'] ?? null;
    if (!$error && !preg_match('/\A[A-Za-z0-9_.-]{1,50}\z/', $data['username'])) $error = 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
    if (!$error && (!is_string($password) || strlen($password)<8 || strlen($password)>72 || strpos($password,"\0")!==false)) $error = 'Password harus terdiri dari 8 sampai 72 byte dan tidak mengandung karakter null.';
    if (!$error && $password !== $confirm) $error = 'Konfirmasi password tidak cocok.';
    if (!$error) {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO pengguna (username,password,nama_lengkap,peran) VALUES (:username,:password,:nama,'guru')");
            $stmt->execute(['username'=>$data['username'],'password'=>$hash,'nama'=>$data['nama_lengkap']]);
            $id = $pdo->lastInsertId();
            $stmt = $pdo->prepare('INSERT INTO guru (id_pengguna,nip,spesialisasi) VALUES (:id,:nip,:spesialisasi)');
            $stmt->execute(['id'=>$id,'nip'=>$data['nip'],'spesialisasi'=>$data['spesialisasi']]);
            $pdo->commit();
            header('Location: index.php'); exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($ex instanceof PDOException && (int)($ex->errorInfo[1] ?? 0) === 1062) $error = 'Username atau NIP sudah digunakan.';
            else { error_log('Create guru gagal: '.get_class($ex)); $error = 'Data guru belum dapat disimpan.'; }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Tambah Guru | Madani Qur'an</title>
<link rel="stylesheet" href="../../assets/css/style.css"><link rel="stylesheet" href="../../assets/css/admin.css">
<style>
.guru-create .back{display:inline-block;color:#24752D;font-weight:600;margin-bottom:20px}.guru-create .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;margin:20px 0}.guru-create .full{grid-column:1/-1}.guru-create label{display:block;font-weight:600;margin-bottom:7px;font-size:16px}.guru-create input{box-sizing:border-box;width:100%;min-height:48px;border:1px solid #849282;border-radius:4px;padding:10px 12px;font-size:17px;color:#242424;background:white}.guru-create input[readonly]{background:#F4F6F2}.guru-create h3{font-size:20px;color:#194B23;margin-top:22px}.guru-create .help{font-size:15px;color:#596358;margin:12px 0}.guru-create .actions{display:flex;justify-content:flex-end;gap:12px;flex-wrap:wrap;border-top:1px solid #DDE3DA;padding-top:20px;margin-top:24px}.guru-create .action{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:8px 16px;border:1px solid #24752D;border-radius:4px;background:#24752D;color:white;font-size:16px;font-weight:600;cursor:pointer}.guru-create .secondary{background:white;color:#194B23}.guru-create .error{padding:14px;background:#fff1f1;border:1px solid #a12626;color:#8b2020;margin:16px 0}.guru-create hr{border:0;border-top:1px solid #DDE3DA;margin:24px 0}@media(max-width:768px){.guru-create .form-grid{grid-template-columns:1fr}.guru-create .actions>*{flex:1 1 100%}}
</style></head><body class="admin-page"><div class="admin-layout">
<?php require __DIR__ . '/../../includes/admin-sidebar.php'; ?>
<div class="admin-main-area"><?php require __DIR__ . '/../../includes/admin-header.php'; ?>
<main class="admin-content guru-create"><a class="back" href="index.php">&larr; Kembali ke Data Guru</a>
<section class="admin-content-panel"><h2>Identitas Guru</h2>
<?php if ($error): ?><p class="error" role="alert"><?= eGuru($error) ?></p><?php endif; ?>
<form method="post" action="create.php"><input type="hidden" name="csrf_token" value="<?= eGuru($_SESSION['csrf_token']) ?>">
<div class="form-grid"><div class="full"><label for="nama_lengkap">Nama Lengkap *</label><input id="nama_lengkap" name="nama_lengkap" required maxlength="100" value="<?= eGuru($data['nama_lengkap']) ?>"></div>
<div><label for="nip">NIP *</label><input id="nip" name="nip" required maxlength="30" placeholder="Contoh: G006" value="<?= eGuru($data['nip']) ?>"></div>
<div><label for="spesialisasi">Spesialisasi *</label><input id="spesialisasi" name="spesialisasi" required maxlength="100" placeholder="Contoh: Qiroati Jilid 1-2" value="<?= eGuru($data['spesialisasi']) ?>"></div></div>
<hr><h3>Akun Pengguna</h3><div class="form-grid">
<div><label for="username">Username *</label><input id="username" name="username" required maxlength="50" pattern="[A-Za-z0-9_.\-]+" autocomplete="off" value="<?= eGuru($data['username']) ?>"></div>
<div><label for="peran">Peran</label><input id="peran" value="Guru" readonly></div>
<div><label for="password">Password *</label><input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></div>
<div><label for="konfirmasi_password">Konfirmasi Password *</label><input id="konfirmasi_password" name="konfirmasi_password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></div></div>
<p class="help">Gunakan password unik minimal 8 karakter. Akun dapat digunakan setelah data tersimpan. Penugasan kelompok dilakukan terpisah.</p>
<div class="actions"><a class="action secondary" href="index.php">Batal</a><button class="action" type="submit">Simpan Data Guru</button></div></form></section></main>
<footer class="admin-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer></div></div></body></html>
