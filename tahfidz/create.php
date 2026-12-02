<?php
require_once __DIR__ . '/../auth/guard.php';
requireRole(['guru']);
require_once __DIR__ . '/../config/db.php';

$id_guru = (int) $_SESSION['id_pengguna'];
$pageTitle = 'Tambah Setoran Tahfidz';
$activeMenu = 'tahfidz';
$namaGuru = $_SESSION['nama_lengkap'] ?? 'Guru';
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function positiveId($name) {
    return filter_input(INPUT_POST, $name, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
}

// Pilihan siswa dan pasangan target/surat yang sesuai kelas.
$stmt = $pdo->prepare('SELECT s.id_siswa, s.nama_siswa, s.kelas FROM siswa s JOIN kelompok_qiroati k ON k.id_kelompok=s.id_kelompok WHERE k.id_guru=? ORDER BY s.nama_siswa');
$stmt->execute([$id_guru]);
$siswa = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt = $pdo->prepare('SELECT s.id_siswa, th.id_target, th.semester, th.target_surat, su.id_surat, su.nama_surat FROM siswa s JOIN kelompok_qiroati k ON k.id_kelompok=s.id_kelompok JOIN target_hafalan th ON th.kelas=s.kelas JOIN surat su ON su.nama_surat=th.target_surat WHERE k.id_guru=? ORDER BY th.semester, th.id_target');
$stmt->execute([$id_guru]);
$pilihan = $stmt->fetchAll(PDO::FETCH_ASSOC);
$pesan = '';
$id_siswa = $id_target = $no_sesi = null;
$tanggal = date('Y-m-d');
$status = $catatan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403); exit('Permintaan tidak valid.');
    }
    $id_siswa = positiveId('id_siswa');
    $id_target = positiveId('id_target');
    $no_sesi = positiveId('no_sesi_tahfidz');
    $tanggal = is_string($_POST['tanggal'] ?? null) ? $_POST['tanggal'] : '';
    $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
    $catatan = is_string($_POST['catatan'] ?? null) ? trim($_POST['catatan']) : '';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
    if (!$id_siswa || !$id_target || !$no_sesi || !$date || $date->format('Y-m-d') !== $tanggal || $tanggal < '1000-01-01' || $tanggal > '9999-12-31' || !in_array($status, ['lancar','mengulang'], true) || strlen($catatan)>65535 || (isset($_POST['catatan']) && !is_string($_POST['catatan']))) {
        $pesan = 'Data tidak valid. Periksa siswa, target, nomor sesi, tanggal, status dan catatan.';
    } else {
        try {
            // Surat ditentukan oleh server, bukan oleh nilai dari browser.
            $sql = 'INSERT INTO setoran_tahfidz (id_siswa,no_sesi_tahfidz,id_guru,id_target,id_surat,tanggal,status,catatan)
                SELECT s.id_siswa, :sesi, k.id_guru, th.id_target, su.id_surat, :tanggal, :status, :catatan
                FROM siswa s JOIN kelompok_qiroati k ON k.id_kelompok=s.id_kelompok
                JOIN target_hafalan th ON th.kelas=s.kelas
                JOIN surat su ON su.nama_surat=th.target_surat
                WHERE s.id_siswa=:siswa AND k.id_guru=:guru AND th.id_target=:target';
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['sesi'=>$no_sesi,'tanggal'=>$tanggal,'status'=>$status,'catatan'=>$catatan === '' ? null : $catatan,'siswa'=>$id_siswa,'guru'=>$id_guru,'target'=>$id_target]);
            if ($stmt->rowCount() !== 1) {
                http_response_code(403);
                $pesan = 'Siswa atau target hafalan tidak sesuai dengan penugasan.';
            } else { header('Location: index.php'); exit; }
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $pesan = ($ex->errorInfo[1] ?? null) == 1062 ? 'Nomor sesi sudah digunakan untuk siswa ini.' : 'Setoran gagal disimpan. Silakan coba kembali.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tambah Setoran Tahfidz | Madani Qur'an</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="guru-page">
<div class="guru-layout">
<?php require __DIR__.'/../includes/guru-sidebar.php'; ?>
<div class="guru-main-area">
<?php require __DIR__.'/../includes/guru-header.php'; ?>
<main class="guru-content">
<section class="guru-welcome"><p>Catat perkembangan hafalan siswa bimbingan Anda.</p></section>
<section class="guru-content-panel">
<a class="progress-back-link" href="index.php">&larr; Kembali ke daftar setoran</a>
<div class="guru-panel-heading"><h2>Formulir Setoran Tahfidz</h2></div>
<?php if ($pesan !== ''): ?><p role="alert" class="progress-form-alert" style="color:#a61b16"><?= e($pesan) ?></p><?php endif; ?>
<?php if (!$pilihan): ?><p role="alert">Belum ada siswa dengan target hafalan dan surat yang sesuai.</p><?php endif; ?>
<form method="POST" class="progress-form">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
<div class="progress-form-grid">
<div class="progress-field"><label for="id_siswa">Nama Siswa *</label>
<select id="id_siswa" name="id_siswa" required><option value="">Pilih siswa</option>
<?php foreach ($siswa as $s): ?><option value="<?= e($s['id_siswa']) ?>" <?= (string)$id_siswa === (string)$s['id_siswa'] ? 'selected' : '' ?>><?= e($s['nama_siswa'].' - '.$s['kelas']) ?></option><?php endforeach; ?>
</select></div>
<div class="progress-field"><label for="nama_guru">Nama Guru</label><input id="nama_guru" value="<?= e($namaGuru) ?>" readonly></div>
<div class="progress-field"><label for="no_sesi">Nomor Sesi *</label><input type="number" id="no_sesi" name="no_sesi_tahfidz" min="1" max="4294967295" value="<?= e($no_sesi) ?>" required></div>
<div class="progress-field"><label for="tanggal">Tanggal Setoran *</label><input type="date" id="tanggal" name="tanggal" value="<?= e($tanggal) ?>" required></div>
<div class="progress-field"><label for="id_target">Target Hafalan *</label><select id="id_target" name="id_target" required><option value="">Pilih siswa terlebih dahulu</option></select></div>
<div class="progress-field"><label for="surat">Surat</label><input id="surat" readonly placeholder="Otomatis sesuai target"></div>
<fieldset class="progress-field progress-field-full" style="border:0;padding:0;margin:0;min-width:0"><legend>Status Hafalan *</legend><div class="progress-status-options">
<label class="progress-radio progress-radio-lancar"><input type="radio" name="status" value="lancar" <?= $status==='lancar'?'checked':'' ?> required> Lancar</label>
<label class="progress-radio progress-radio-mengulang"><input type="radio" name="status" value="mengulang" <?= $status==='mengulang'?'checked':'' ?> required> Mengulang</label>
</div></fieldset>
<div class="progress-field progress-field-full"><label for="catatan">Catatan Guru</label><textarea id="catatan" name="catatan" rows="4" placeholder="Tuliskan perkembangan hafalan siswa..."><?= e($catatan) ?></textarea></div>
</div>
<div class="progress-form-actions"><a href="index.php" class="progress-btn-secondary">Batal</a><button id="simpan" type="submit" class="progress-btn-primary" disabled>Simpan Setoran</button></div>
<noscript>Aktifkan JavaScript untuk memilih target hafalan.</noscript>
</form>
</section>
</main>
<footer class="guru-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer>
</div></div>
<script src="../assets/js/main.js"></script>
<script>
const pilihan = <?= json_encode($pilihan, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const siswa = document.getElementById('id_siswa');
const target = document.getElementById('id_target');
const surat = document.getElementById('surat');
const simpan = document.getElementById('simpan');
function updateSurat() {
    const row = pilihan.find(p => String(p.id_siswa) === siswa.value && String(p.id_target) === target.value);
    surat.value = row ? row.nama_surat : '';
    simpan.disabled = !row;
}
function updateTarget(selected = '') {
    target.replaceChildren(new Option('Pilih target hafalan', ''));
    const rows = pilihan.filter(p => String(p.id_siswa) === siswa.value);
    rows.forEach(p => target.add(new Option(p.target_surat + ' - Semester ' + p.semester, p.id_target)));
    if (selected && rows.some(p => String(p.id_target) === selected)) target.value = selected;
    else if (rows.length === 1) target.value = String(rows[0].id_target);
    target.disabled = rows.length === 0;
    updateSurat();
}
siswa.addEventListener('change', () => updateTarget());
target.addEventListener('change', updateSurat);
updateTarget(<?= json_encode((string)$id_target) ?>);
</script>
</body>
</html>
