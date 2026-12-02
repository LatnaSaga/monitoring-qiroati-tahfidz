<?php
require_once __DIR__ . '/../auth/guard.php';
requireRole(['guru']);
require_once __DIR__ . '/../config/db.php';
$id_guru = (int) $_SESSION['id_pengguna'];
$pageTitle = 'Edit Setoran Tahfidz';
$activeMenu = 'tahfidz';
$namaGuru = $_SESSION['nama_lengkap'] ?? 'Guru';
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
// Identitas catatan tidak dapat diubah melalui formulir.
$options = ['options'=>['min_range'=>1,'max_range'=>4294967295]];
$id_siswa = filter_input(INPUT_GET,'id_siswa',FILTER_VALIDATE_INT,$options);
$no_sesi = filter_input(INPUT_GET,'no_sesi_tahfidz',FILTER_VALIDATE_INT,$options);
if (!$id_siswa || !$no_sesi) { http_response_code(400); exit('Identitas setoran tidak valid.'); }
$sql = 'SELECT st.*, s.nama_siswa,s.kelas,th.semester,th.target_surat,su.nama_surat
 FROM setoran_tahfidz st JOIN siswa s ON s.id_siswa=st.id_siswa
 JOIN kelompok_qiroati k ON k.id_kelompok=s.id_kelompok
 JOIN target_hafalan th ON th.id_target=st.id_target
 JOIN surat su ON su.id_surat=st.id_surat
 WHERE st.id_siswa=? AND st.no_sesi_tahfidz=? AND st.id_guru=? AND k.id_guru=st.id_guru';
$stmt=$pdo->prepare($sql); $stmt->execute([$id_siswa,$no_sesi,$id_guru]);
$row=$stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) { http_response_code(404); exit('Data setoran tidak ditemukan atau Anda tidak memiliki hak akses.'); }
$tanggal=$row['tanggal']; $status=$row['status']; $catatan=$row['catatan'] ?? ''; $pesan='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $token=$_POST['csrf_token'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'],$token)) { http_response_code(403); exit('Permintaan tidak valid.'); }
    $tanggal=is_string($_POST['tanggal'] ?? null)?$_POST['tanggal']:'';
    $status=is_string($_POST['status'] ?? null)?$_POST['status']:'';
    $catatan=is_string($_POST['catatan'] ?? null)?trim($_POST['catatan']):'';
    $date=preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$tanggal)?DateTimeImmutable::createFromFormat('!Y-m-d',$tanggal):false;
    if (!$date || $date->format('Y-m-d')!==$tanggal || $tanggal<'1000-01-01' || $tanggal>'9999-12-31' || !in_array($status,['lancar','mengulang'],true) || strlen($catatan)>65535 || (isset($_POST['catatan']) && !is_string($_POST['catatan']))) {
        $pesan='Data tidak valid. Periksa tanggal, status dan catatan.';
    } else {
        try {
            // Periksa kembali kepemilikan dan penugasan pada saat UPDATE.
            $stmt=$pdo->prepare('UPDATE setoran_tahfidz st JOIN siswa s ON s.id_siswa=st.id_siswa JOIN kelompok_qiroati k ON k.id_kelompok=s.id_kelompok SET st.tanggal=?,st.status=?,st.catatan=? WHERE st.id_siswa=? AND st.no_sesi_tahfidz=? AND st.id_guru=? AND k.id_guru=st.id_guru');
            $stmt->execute([$tanggal,$status,$catatan===''?null:$catatan,$id_siswa,$no_sesi,$id_guru]);
            if ($stmt->rowCount()===0) {
                $check=$pdo->prepare($sql); $check->execute([$id_siswa,$no_sesi,$id_guru]);
                if (!$check->fetch()) { http_response_code(404); exit('Data setoran tidak ditemukan atau Anda tidak memiliki hak akses.'); }
            }
            header('Location: index.php'); exit;
        } catch (PDOException $ex) { error_log($ex->getMessage()); $pesan='Setoran gagal diperbarui. Silakan coba kembali.'; }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Setoran Tahfidz | Madani Qur'an</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="guru-page">
<div class="guru-layout">
<?php require __DIR__.'/../includes/guru-sidebar.php'; ?>
<div class="guru-main-area">
<?php require __DIR__.'/../includes/guru-header.php'; ?>
<main class="guru-content">
<section class="guru-welcome"><p>Perbarui catatan hafalan siswa bimbingan Anda.</p></section>
<section class="guru-content-panel">
<a class="progress-back-link" href="index.php">&larr; Kembali ke daftar setoran</a>
<div class="guru-panel-heading"><h2>Formulir Setoran Tahfidz</h2></div>
<?php if ($pesan !== ''): ?><p role="alert" class="progress-form-alert" style="color:#a61b16"><?= e($pesan) ?></p><?php endif; ?>
<form method="POST" class="progress-form">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
<div class="progress-form-grid">
<div class="progress-field"><label for="nama_siswa">Nama Siswa</label><input id="nama_siswa" value="<?= e($row['nama_siswa'].' - '.$row['kelas']) ?>" readonly></div>
<div class="progress-field"><label for="nama_guru">Nama Guru</label><input id="nama_guru" value="<?= e($namaGuru) ?>" readonly></div>
<div class="progress-field"><label for="no_sesi">Nomor Sesi</label><input id="no_sesi" value="<?= e($no_sesi) ?>" readonly></div>
<div class="progress-field"><label for="tanggal">Tanggal Setoran *</label><input type="date" id="tanggal" name="tanggal" value="<?= e($tanggal) ?>" required></div>
<div class="progress-field"><label for="target">Target Hafalan</label><input id="target" value="<?= e($row['target_surat'].' - Semester '.$row['semester']) ?>" readonly></div>
<div class="progress-field"><label for="surat">Surat</label><input id="surat" value="<?= e($row['nama_surat']) ?>" readonly></div>
<fieldset class="progress-field progress-field-full" style="border:0;padding:0;margin:0;min-width:0"><legend>Status Hafalan *</legend><div class="progress-status-options">
<label class="progress-radio progress-radio-lancar"><input type="radio" name="status" value="lancar" <?= $status==='lancar'?'checked':'' ?> required> Lancar</label>
<label class="progress-radio progress-radio-mengulang"><input type="radio" name="status" value="mengulang" <?= $status==='mengulang'?'checked':'' ?> required> Mengulang</label>
</div></fieldset>
<div class="progress-field progress-field-full"><label for="catatan">Catatan Guru</label><textarea id="catatan" name="catatan" rows="4" placeholder="Tuliskan perkembangan hafalan siswa..."><?= e($catatan) ?></textarea></div>
</div>
<div class="progress-form-actions"><a href="index.php" class="progress-btn-secondary">Batal</a><button type="submit" class="progress-btn-primary">Simpan Perubahan</button></div>

</form>
</section>
</main>
<footer class="guru-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer>
</div></div>

</body>
</html>
