<?php
require_once __DIR__ . '/../../auth/guard.php';
requireRole(['admin']);
require_once __DIR__ . '/../../config/db.php';
$pageTitle = 'Tambah Orang Tua';
$activeMenu = 'orang_tua';
function eOrtu($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$fields = ['nama_lengkap'=>100, 'no_telepon'=>20, 'alamat'=>255, 'username'=>50];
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
        if (!preg_match('/\A.{1,'.$max.'}\z/us', $data[$key]) || preg_match($key === 'alamat' ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/', $data[$key])) $error = 'Lengkapi seluruh identitas sesuai batas panjang kolom.';
    }
    $password = $_POST['password'] ?? null;
    $confirm = $_POST['konfirmasi_password'] ?? null;
    if (!$error && !preg_match('/\A\+?[0-9][0-9 ()-]*\z/', $data['no_telepon'])) $error = 'Nomor telepon tidak valid.';
    if (!$error && !preg_match('/\A[A-Za-z0-9_.-]{1,50}\z/', $data['username'])) $error = 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
    if (!$error && (!is_string($password) || !preg_match('/\A.{8,}\z/us', $password) || strlen($password)>72 || strpos($password,"\0")!==false)) $error = 'Password minimal 8 karakter dan maksimal 72 byte dan tidak mengandung karakter null.';
    if (!$error && $password !== $confirm) $error = 'Konfirmasi password tidak cocok.';
    if (!$error) {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO pengguna (username,password,nama_lengkap,peran) VALUES (:username,:password,:nama,'orang_tua')");
            $stmt->execute(['username'=>$data['username'],'password'=>$hash,'nama'=>$data['nama_lengkap']]);
            $id = $pdo->lastInsertId();
            $stmt = $pdo->prepare('INSERT INTO orang_tua (id_pengguna,no_telepon,alamat) VALUES (:id,:telepon,:alamat)');
            $stmt->execute(['id'=>$id,'telepon'=>$data['no_telepon'],'alamat'=>$data['alamat']]);
            $pdo->commit();
            $_SESSION['ortu_create_flash'] = 'Data orang tua berhasil ditambahkan.';
            header('Location: index.php', true, 303); exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($ex instanceof PDOException && (int)($ex->errorInfo[1] ?? 0) === 1062) $error = 'Username sudah digunakan.';
            else { error_log('Create orang tua gagal: '.get_class($ex)); $error = 'Data orang tua belum dapat disimpan.'; }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Tambah Orang Tua | Madani Qur'an</title>
<link rel="stylesheet" href="../../assets/css/style.css"><link rel="stylesheet" href="../../assets/css/admin.css">
<style>
.ortu-create .back{display:inline-block;color:#24752D;font-weight:600;margin-bottom:20px}.ortu-create .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;margin:20px 0}.ortu-create .full{grid-column:1/-1}.ortu-create label{display:block;font-weight:600;margin-bottom:7px;font-size:16px}.ortu-create input,.ortu-create textarea{box-sizing:border-box;width:100%;min-height:48px;border:1px solid #849282;border-radius:4px;padding:10px 12px;font-size:17px;color:#242424;background:white}.ortu-create textarea{resize:vertical;font-family:inherit}.ortu-create input[readonly]{background:#F4F6F2}.ortu-create h3{font-size:20px;color:#194B23;margin-top:22px}.ortu-create .help{font-size:15px;color:#596358;margin:12px 0}.ortu-create .actions{display:flex;justify-content:flex-end;gap:12px;flex-wrap:wrap;border-top:1px solid #DDE3DA;padding-top:20px;margin-top:24px}.ortu-create .action{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:8px 16px;border:1px solid #24752D;border-radius:4px;background:#24752D;color:white;font-size:16px;font-weight:600;cursor:pointer}.ortu-create .secondary{background:white;color:#194B23}.ortu-create .error{padding:14px;background:#fff1f1;border:1px solid #a12626;color:#8b2020;margin:16px 0}.ortu-create hr{border:0;border-top:1px solid #DDE3DA;margin:24px 0}@media(max-width:768px){.ortu-create .form-grid{grid-template-columns:1fr}.ortu-create .actions>*{flex:1 1 100%}}
</style></head><body class="admin-page"><div class="admin-layout">
<?php require __DIR__ . '/../../includes/admin-sidebar.php'; ?>
<div class="admin-main-area"><?php require __DIR__ . '/../../includes/admin-header.php'; ?>
<main class="admin-content ortu-create"><a class="back" href="index.php">&larr; Kembali ke Data Orang Tua</a>
<section class="admin-content-panel"><h2>Identitas Orang Tua</h2>
<?php if ($error): ?><p class="error" role="alert"><?= eOrtu($error) ?></p><?php endif; ?>
<form method="post" action="create.php"><input type="hidden" name="csrf_token" value="<?= eOrtu($_SESSION['csrf_token']) ?>">
<div class="form-grid"><div class="full"><label for="nama_lengkap">Nama Lengkap *</label><input id="nama_lengkap" name="nama_lengkap" required maxlength="100" value="<?= eOrtu($data['nama_lengkap']) ?>"></div>
<div class="full"><label for="no_telepon">Nomor Telepon *</label><input id="no_telepon" name="no_telepon" type="tel" required maxlength="20" placeholder="Contoh: 081234567890" value="<?= eOrtu($data['no_telepon']) ?>"></div>
<div class="full"><label for="alamat">Alamat *</label><textarea id="alamat" name="alamat" required maxlength="255" rows="3" placeholder="Masukkan alamat lengkap"><?= eOrtu($data['alamat']) ?></textarea></div></div>
<hr><h3>Akun Pengguna</h3><div class="form-grid">
<div><label for="username">Username *</label><input id="username" name="username" required maxlength="50" pattern="[A-Za-z0-9_.\-]+" autocomplete="off" value="<?= eOrtu($data['username']) ?>"></div>
<div><label for="peran">Peran</label><input id="peran" value="Orang Tua" readonly></div>
<div><label for="password">Password *</label><input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></div>
<div><label for="konfirmasi_password">Konfirmasi Password *</label><input id="konfirmasi_password" name="konfirmasi_password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></div></div>
<p class="help">Gunakan password unik minimal 8 karakter. Akun dapat digunakan setelah data tersimpan. Relasi anak ditentukan melalui Manajemen Data Siswa.</p>
<div class="actions"><a class="action secondary" href="index.php">Batal</a><button class="action" type="submit">Simpan Data Orang Tua</button></div></form></section></main>
<footer class="admin-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer></div></div></body></html>
