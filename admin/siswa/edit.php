<?php
require_once __DIR__ . '/../../auth/guard.php';
requireRole(['admin']);
require_once __DIR__ . '/../../config/db.php';
$pageTitle = 'Edit Siswa';
$activeMenu = 'siswa';
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function field($key) { return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : ''; }
function validText($v, $max) { return $v !== '' && preg_match('/\A[^\x00-\x1F\x7F]{1,'.$max.'}\z/u', $v) === 1; }
$id = filter_input(INPUT_GET, 'id_siswa', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>4294967295]]);
if (!$id) { http_response_code(400); exit('ID siswa tidak valid.'); }
$pesan = '';
try {
    $stmt = $pdo->prepare('SELECT * FROM siswa WHERE id_siswa=:id');
    $stmt->execute(['id'=>$id]);
    $siswa = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$siswa) { http_response_code(404); exit('Siswa tidak ditemukan.'); }
    $nama=$siswa['nama_siswa']; $kelas=$siswa['kelas']; $ortu=(string)$siswa['id_orang_tua']; $kelompok=(string)$siswa['id_kelompok'];
} catch (PDOException $ex) { error_log($ex->getMessage()); http_response_code(500); exit('Data siswa belum dapat dimuat.'); }
try {
    $orangTua = $pdo->query("SELECT ot.id_pengguna, p.nama_lengkap FROM orang_tua ot JOIN pengguna p ON p.id_pengguna=ot.id_pengguna WHERE p.peran='orang_tua' ORDER BY p.nama_lengkap, ot.id_pengguna")->fetchAll(PDO::FETCH_ASSOC);
    $kelompokList = $pdo->query('SELECT k.id_kelompok,k.nama_kelompok,k.tingkat_jilid,p.nama_lengkap AS nama_guru FROM kelompok_qiroati k JOIN guru g ON g.id_pengguna=k.id_guru JOIN pengguna p ON p.id_pengguna=g.id_pengguna ORDER BY k.nama_kelompok,k.id_kelompok')->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) { error_log($ex->getMessage()); http_response_code(500); exit('Pilihan data belum dapat dimuat.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !is_string($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) { http_response_code(403); exit('Permintaan tidak valid.'); }
    $nama=field('nama_siswa'); $kelas=field('kelas'); $ortu=field('id_orang_tua'); $kelompok=field('id_kelompok');
    $ortuValid=in_array($ortu,array_map('strval',array_column($orangTua,'id_pengguna')),true);
    $kelompokValid=in_array($kelompok,array_map('strval',array_column($kelompokList,'id_kelompok')),true);
    if (!validText($nama,100) || !validText($kelas,20) || !$ortuValid || !$kelompokValid) { $pesan='Data tidak valid. Periksa nama, kelas, orang tua, dan kelompok.'; }
    else {
        try {
            $stmt=$pdo->prepare('UPDATE siswa SET nama_siswa=:nama,kelas=:kelas,id_orang_tua=:ortu,id_kelompok=:kelompok WHERE id_siswa=:id');
            $stmt->execute(['nama'=>$nama,'kelas'=>$kelas,'ortu'=>$ortu,'kelompok'=>$kelompok,'id'=>$id]);
            header('Location: index.php',true,303); exit;
        } catch (PDOException $ex) { error_log($ex->getMessage()); $pesan='Data belum berhasil disimpan. Periksa pilihan dan coba kembali.'; }
    }
}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Edit Siswa | Madani Qur'an</title>
<link rel="stylesheet" href="../../assets/css/style.css"><link rel="stylesheet" href="../../assets/css/admin.css">
<style>
.siswa-create .back{display:inline-block;color:#194B23;font-weight:600;margin-bottom:18px}.siswa-create .intro{margin-bottom:20px;color:#454545}.siswa-create .fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px;margin-top:22px}.siswa-create label{display:block;font-weight:600;margin-bottom:8px}.siswa-create input,.siswa-create select{width:100%;min-height:52px;padding:10px 12px;border:1px solid #849282;border-radius:4px;background:white;color:#242424;font-size:18px}.siswa-create .actions{display:flex;gap:12px;justify-content:flex-end;flex-wrap:wrap;margin-top:28px;border-top:1px solid #DDE3DA;padding-top:20px}.siswa-create .btn{display:inline-flex;align-items:center;justify-content:center;min-height:50px;padding:10px 22px;border:1px solid #24752D;border-radius:4px;background:#24752D;color:white;font-weight:600;cursor:pointer}.siswa-create .cancel{background:white;color:#194B23}.siswa-create button:disabled{opacity:.6;cursor:not-allowed}.siswa-create .error{padding:12px;background:#FDECEC;color:#A52A2A;margin-top:16px;border-left:3px solid #A52A2A}@media(max-width:768px){.siswa-create .fields{grid-template-columns:1fr}.siswa-create .actions>*{flex:1 1 100%}}
</style></head><body class="admin-page"><div class="admin-layout">
<?php require __DIR__ . '/../../includes/admin-sidebar.php'; ?>
<div class="admin-main-area"><?php require __DIR__ . '/../../includes/admin-header.php'; ?>
<main class="admin-content siswa-create"><a class="back" href="index.php">&larr; Kembali ke Data Siswa</a><p class="intro">Perbarui identitas siswa, orang tua, dan kelompok Qiroati.</p><section class="admin-content-panel"><div class="admin-panel-heading"><h2>Formulir Data Siswa</h2></div>
<?php if($pesan): ?><p class="error" role="alert"><?= e($pesan) ?></p><?php endif; ?>
<?php if(!$orangTua || !$kelompokList): ?><p class="error">Data orang tua dan kelompok harus tersedia sebelum memperbarui siswa.</p><?php endif; ?>
<form method="post"><p>ID Siswa: <?= e($id) ?></p><p>Perubahan orang tua atau kelompok dapat mengubah akses terhadap data siswa.</p><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><div class="fields">
<div><label for="nama">Nama siswa</label><input id="nama" name="nama_siswa" maxlength="100" required value="<?= e($nama) ?>"></div>
<div><label for="kelas">Kelas</label><input id="kelas" name="kelas" maxlength="20" required placeholder="Contoh: 1A" value="<?= e($kelas) ?>"></div>
<div><label for="ortu">Orang tua</label><select id="ortu" name="id_orang_tua" required><option value="">Pilih orang tua</option><?php foreach($orangTua as $o): ?><option value="<?= e($o['id_pengguna']) ?>" <?= $ortu===(string)$o['id_pengguna']?'selected':'' ?>><?= e($o['nama_lengkap']) ?> (ID <?= e($o['id_pengguna']) ?>)</option><?php endforeach; ?></select></div>
<div><label for="kelompok">Kelompok Qiroati</label><select id="kelompok" name="id_kelompok" required><option value="">Pilih kelompok</option><?php foreach($kelompokList as $k): ?><option value="<?= e($k['id_kelompok']) ?>" <?= $kelompok===(string)$k['id_kelompok']?'selected':'' ?>><?= e($k['nama_kelompok'].' — '.$k['tingkat_jilid'].' — '.$k['nama_guru']) ?></option><?php endforeach; ?></select></div>
</div><div class="actions"><a class="btn cancel" href="index.php">Batal</a><button class="btn" type="submit" <?= (!$orangTua || !$kelompokList)?'disabled':'' ?>>Simpan Perubahan</button></div></form></section></main><footer class="admin-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer></div></div></body></html>
