<?php
require_once __DIR__.'/../auth/guard.php';
requireRole(['guru']);
require_once __DIR__.'/../config/db.php';
$id_guru=(int)$_SESSION['id_pengguna'];
$pageTitle='Edit Ujian Jilid'; $activeMenu='ujian';
$namaGuru=$_SESSION['nama_lengkap']??'Guru';
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$opts=['options'=>['min_range'=>1,'max_range'=>4294967295]];
$id_siswa=filter_input(INPUT_GET,'id_siswa',FILTER_VALIDATE_INT,$opts);
$no_sesi=filter_input(INPUT_GET,'no_sesi_ujian',FILTER_VALIDATE_INT,$opts);
if (!$id_siswa||!$no_sesi){http_response_code(400);exit('Parameter tidak valid.');}
$sql="SELECT u.*,s.nama_siswa,s.kelas FROM ujian_jilid u JOIN siswa s ON s.id_siswa=u.id_siswa JOIN kelompok_qiroati k ON k.id_kelompok=s.id_kelompok WHERE u.id_siswa=? AND u.no_sesi_ujian=? AND u.id_guru=? AND k.id_guru=u.id_guru";
$stmt=$pdo->prepare($sql);$stmt->execute([$id_siswa,$no_sesi,$id_guru]);$row=$stmt->fetch(PDO::FETCH_ASSOC);
if (!$row){http_response_code(404);exit('Data tidak ditemukan atau akses ditolak.');}
$tanggal=$row['tanggal_ujian'];$status=$row['hasil'];$catatan=$row['catatan']??'';$pesan='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $token=$_POST['csrf_token']??null;
    if (!is_string($token)||!hash_equals($_SESSION['csrf_token'],$token)){http_response_code(403);exit('Permintaan tidak valid.');}
    $tanggal=is_string($_POST['tanggal']??null)?$_POST['tanggal']:'';
    $status=is_string($_POST['hasil']??null)?$_POST['hasil']:'';
    $catatan=is_string($_POST['catatan']??null)?trim($_POST['catatan']):'';
    $date=preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$tanggal)?DateTimeImmutable::createFromFormat('!Y-m-d',$tanggal):false;
    if (!$date||$date->format('Y-m-d')!==$tanggal||$tanggal<'1000-01-01'||$tanggal>'9999-12-31'||!in_array($status,['lulus','tidak_lulus'],true)||strlen($catatan)>65535||(isset($_POST['catatan'])&&!is_string($_POST['catatan']))) {
        $pesan='Data tidak valid. Periksa kembali formulir.';
    } else {
        try {
            // Pertahankan identitas dan jilid historis; periksa ulang penugasan saat UPDATE.
            $update=$pdo->prepare("UPDATE ujian_jilid u JOIN siswa s ON s.id_siswa=u.id_siswa JOIN kelompok_qiroati k ON k.id_kelompok=s.id_kelompok SET u.tanggal_ujian=?,u.hasil=?,u.catatan=? WHERE u.id_siswa=? AND u.no_sesi_ujian=? AND u.id_guru=? AND k.id_guru=u.id_guru");
            $update->execute([$tanggal,$status,$catatan===''?null:$catatan,$id_siswa,$no_sesi,$id_guru]);
            if ($update->rowCount()===0){$stmt->execute([$id_siswa,$no_sesi,$id_guru]);if (!$stmt->fetch(PDO::FETCH_ASSOC)){http_response_code(404);exit('Data tidak ditemukan atau akses ditolak.');}}
            header('Location: index.php');exit;
        } catch(PDOException $ex){error_log($ex->getMessage());$pesan='Perubahan gagal disimpan.';}
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Ujian Jilid | Madani Qur'an</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="guru-page">
<div class="guru-layout">
<?php require __DIR__.'/../includes/guru-sidebar.php'; ?>
<div class="guru-main-area">
<?php require __DIR__.'/../includes/guru-header.php'; ?>
<main class="guru-content">
<section class="guru-welcome"><p>Perbarui hasil ujian jilid siswa bimbingan Anda.</p></section>
<section class="guru-content-panel">
<a class="progress-back-link" href="index.php">&larr; Kembali ke daftar ujian</a>
<div class="guru-panel-heading"><h2>Formulir Ujian Jilid</h2></div>
<?php if ($pesan !== ''): ?><p role="alert" class="progress-form-alert" style="color:#a61b16"><?= e($pesan) ?></p><?php endif; ?>
<form method="POST" class="progress-form">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
<div class="progress-form-grid">
<div class="progress-field"><label for="id_siswa">Nama Siswa *</label>
<input id="id_siswa" value="<?= e($row['nama_siswa'].' - '.$row['kelas']) ?>" readonly></div>
<div class="progress-field"><label for="nama_guru">Nama Guru</label><input id="nama_guru" value="<?= e($namaGuru) ?>" readonly></div>
<div class="progress-field"><label for="no_sesi">Nomor Sesi *</label><input id="no_sesi" value="<?= e($no_sesi) ?>" readonly></div>
<div class="progress-field"><label for="tanggal">Tanggal Ujian *</label><input type="date" id="tanggal" name="tanggal" value="<?= e($tanggal) ?>" required></div>
<div class="progress-field progress-field-full"><label for="jilid">Jilid Diuji</label><input id="jilid" readonly value="<?= e($row['jilid_diuji']) ?>"></div>
<fieldset class="progress-field progress-field-full" style="border:0;padding:0;margin:0;min-width:0"><legend>Hasil Ujian *</legend><div class="progress-status-options">
<label class="progress-radio progress-radio-lancar"><input type="radio" name="hasil" value="lulus" <?= $status==='lulus'?'checked':'' ?> required> Lulus</label>
<label class="progress-radio progress-radio-mengulang"><input type="radio" name="hasil" value="tidak_lulus" <?= $status==='tidak_lulus'?'checked':'' ?> required> Tidak Lulus</label>
</div></fieldset>
<div class="progress-field progress-field-full"><label for="catatan">Catatan Guru</label><textarea id="catatan" name="catatan" rows="4" placeholder="Tuliskan catatan hasil ujian..."><?= e($catatan) ?></textarea></div>
</div>
<div class="progress-form-actions"><a href="index.php" class="progress-btn-secondary">Batal</a><button id="simpan" type="submit" class="progress-btn-primary">Simpan Perubahan</button></div>

</form>
</section>
</main>
<footer class="guru-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer>
</div></div>
<script src="../assets/js/main.js"></script>

</body></html>