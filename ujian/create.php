<?php
require_once __DIR__.'/../auth/guard.php';
requireRole(['guru']);
require_once __DIR__.'/../config/db.php';
$id_guru=(int)$_SESSION['id_pengguna'];
$pageTitle='Tambah Ujian Jilid'; $activeMenu='ujian';
$namaGuru=$_SESSION['nama_lengkap']??'Guru';
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$stmt=$pdo->prepare("SELECT s.id_siswa,s.nama_siswa,s.kelas,k.tingkat_jilid FROM siswa s JOIN kelompok_qiroati k ON k.id_kelompok=s.id_kelompok WHERE k.id_guru=? AND CHAR_LENGTH(TRIM(k.tingkat_jilid)) BETWEEN 1 AND 20 ORDER BY s.nama_siswa");
$stmt->execute([$id_guru]); $siswa=$stmt->fetchAll(PDO::FETCH_ASSOC);
$pesan=''; $id_siswa=$no_sesi=null; $tanggal=date('Y-m-d'); $status=$catatan='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $token=$_POST['csrf_token']??null;
    if (!is_string($token)||!hash_equals($_SESSION['csrf_token'],$token)){http_response_code(403);exit('Permintaan tidak valid.');}
    $opts=['options'=>['min_range'=>1,'max_range'=>4294967295]];
    $id_siswa=filter_input(INPUT_POST,'id_siswa',FILTER_VALIDATE_INT,$opts);
    $no_sesi=filter_input(INPUT_POST,'no_sesi_ujian',FILTER_VALIDATE_INT,$opts);
    $tanggal=is_string($_POST['tanggal']??null)?$_POST['tanggal']:'';
    $status=is_string($_POST['hasil']??null)?$_POST['hasil']:'';
    $catatan=is_string($_POST['catatan']??null)?trim($_POST['catatan']):'';
    $date=preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$tanggal)?DateTimeImmutable::createFromFormat('!Y-m-d',$tanggal):false;
    if (!$id_siswa||!$no_sesi||!$date||$date->format('Y-m-d')!==$tanggal||$tanggal<'1000-01-01'||$tanggal>'9999-12-31'||!in_array($status,['lulus','tidak_lulus'],true)||strlen($catatan)>65535||(isset($_POST['catatan'])&&!is_string($_POST['catatan']))) {
        $pesan='Data tidak valid. Periksa kembali formulir.';
    } else {
        try {
            // Jilid dan guru ditentukan oleh server berdasarkan penugasan saat ini.
            $stmt=$pdo->prepare("INSERT INTO ujian_jilid (id_siswa,no_sesi_ujian,id_guru,tanggal_ujian,jilid_diuji,hasil,catatan) SELECT s.id_siswa,?,k.id_guru,?,k.tingkat_jilid,?,? FROM siswa s JOIN kelompok_qiroati k ON k.id_kelompok=s.id_kelompok WHERE s.id_siswa=? AND k.id_guru=? AND CHAR_LENGTH(TRIM(k.tingkat_jilid)) BETWEEN 1 AND 20");
            $stmt->execute([$no_sesi,$tanggal,$status,$catatan===''?null:$catatan,$id_siswa,$id_guru]);
            if ($stmt->rowCount()===1){header('Location: index.php');exit;}
            http_response_code(403); $pesan='Siswa atau jilid tidak sesuai penugasan.';
        } catch(PDOException $ex){error_log($ex->getMessage());$pesan=($ex->errorInfo[1]??null)==1062?'Nomor sesi sudah digunakan untuk siswa ini.':'Ujian gagal disimpan.';}
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tambah Ujian Jilid | Madani Qur'an</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="guru-page">
<div class="guru-layout">
<?php require __DIR__.'/../includes/guru-sidebar.php'; ?>
<div class="guru-main-area">
<?php require __DIR__.'/../includes/guru-header.php'; ?>
<main class="guru-content">
<section class="guru-welcome"><p>Catat hasil ujian jilid siswa bimbingan Anda.</p></section>
<section class="guru-content-panel">
<a class="progress-back-link" href="index.php">&larr; Kembali ke daftar ujian</a>
<div class="guru-panel-heading"><h2>Formulir Ujian Jilid</h2></div>
<?php if ($pesan !== ''): ?><p role="alert" class="progress-form-alert" style="color:#a61b16"><?= e($pesan) ?></p><?php endif; ?>
<?php if (!$siswa): ?><p role="alert">Belum ada siswa dengan jilid kelompok yang valid.</p><?php endif; ?>
<form method="POST" class="progress-form">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
<div class="progress-form-grid">
<div class="progress-field"><label for="id_siswa">Nama Siswa *</label>
<select id="id_siswa" name="id_siswa" required><option value="">Pilih siswa</option>
<?php foreach ($siswa as $s): ?><option data-jilid="<?= e($s['tingkat_jilid']) ?>" value="<?= e($s['id_siswa']) ?>" <?= (string)$id_siswa === (string)$s['id_siswa'] ? 'selected' : '' ?>><?= e($s['nama_siswa'].' - '.$s['kelas']) ?></option><?php endforeach; ?>
</select></div>
<div class="progress-field"><label for="nama_guru">Nama Guru</label><input id="nama_guru" value="<?= e($namaGuru) ?>" readonly></div>
<div class="progress-field"><label for="no_sesi">Nomor Sesi *</label><input type="number" id="no_sesi" name="no_sesi_ujian" min="1" max="4294967295" value="<?= e($no_sesi) ?>" required></div>
<div class="progress-field"><label for="tanggal">Tanggal Ujian *</label><input type="date" id="tanggal" name="tanggal" value="<?= e($tanggal) ?>" required></div>
<div class="progress-field progress-field-full"><label for="jilid">Jilid Diuji</label><input id="jilid" readonly placeholder="Otomatis sesuai kelompok siswa"></div>
<fieldset class="progress-field progress-field-full" style="border:0;padding:0;margin:0;min-width:0"><legend>Hasil Ujian *</legend><div class="progress-status-options">
<label class="progress-radio progress-radio-lancar"><input type="radio" name="hasil" value="lulus" <?= $status==='lulus'?'checked':'' ?> required> Lulus</label>
<label class="progress-radio progress-radio-mengulang"><input type="radio" name="hasil" value="tidak_lulus" <?= $status==='tidak_lulus'?'checked':'' ?> required> Tidak Lulus</label>
</div></fieldset>
<div class="progress-field progress-field-full"><label for="catatan">Catatan Guru</label><textarea id="catatan" name="catatan" rows="4" placeholder="Tuliskan catatan hasil ujian..."><?= e($catatan) ?></textarea></div>
</div>
<div class="progress-form-actions"><a href="index.php" class="progress-btn-secondary">Batal</a><button id="simpan" type="submit" class="progress-btn-primary" <?= !$siswa ? 'disabled' : '' ?>>Simpan Ujian</button></div>
<noscript>Jilid akan ditentukan oleh server saat penyimpanan.</noscript>
</form>
</section>
</main>
<footer class="guru-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer>
</div></div>
<script src="../assets/js/main.js"></script>
<script>
const siswaSelect=document.getElementById('id_siswa');
function updateJilid(){document.getElementById('jilid').value=siswaSelect.selectedOptions[0]?.dataset.jilid||'';}
siswaSelect.addEventListener('change',updateJilid);updateJilid();
</script>
</body></html>