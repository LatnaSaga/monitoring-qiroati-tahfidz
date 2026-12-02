<?php

// ========================================
// PERLINDUNGAN AKSES HALAMAN
// ========================================

require_once __DIR__ . '/../auth/guard.php';

requireRole(['guru']);
require_once __DIR__ . '/../config/db.php';

// ========================================
// KONFIGURASI HALAMAN
// ========================================

$pageTitle = 'Dashboard Guru';
$activeMenu = 'dashboard';

$namaGuru = $_SESSION['nama_lengkap'] ?? 'Guru';

// ========================================
// MENGAMBIL STATISTIK DASHBOARD GURU
// ========================================

// ID Guru berdasarkan akun yang sedang login
$id_guru = (int) $_SESSION['id_pengguna'];


// 1. JUMLAH SISWA

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM siswa s
    JOIN kelompok_qiroati k
        ON s.id_kelompok = k.id_kelompok
    WHERE k.id_guru = :id_guru
");

$stmt->execute([
    'id_guru' => $id_guru
]);

$jumlah_siswa = (int) $stmt->fetchColumn();


// 2. JUMLAH KELOMPOK QIROATI

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM kelompok_qiroati
    WHERE id_guru = :id_guru
");

$stmt->execute([
    'id_guru' => $id_guru
]);

$jumlah_kelompok = (int) $stmt->fetchColumn();


// 3. JUMLAH PROGRESS QIROATI

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM progress_qiroati p
    JOIN siswa s
        ON p.id_siswa = s.id_siswa
    JOIN kelompok_qiroati k
        ON s.id_kelompok = k.id_kelompok
    WHERE p.id_guru = :id_pencatat
        AND k.id_guru = :id_penugasan
");

$stmt->execute([
    'id_pencatat' => $id_guru,
    'id_penugasan' => $id_guru
]);

$jumlah_progress = (int) $stmt->fetchColumn();


// 4. JUMLAH SETORAN TAHFIDZ

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM setoran_tahfidz t
    JOIN siswa s
        ON t.id_siswa = s.id_siswa
    JOIN kelompok_qiroati k
        ON s.id_kelompok = k.id_kelompok
    WHERE t.id_guru = :id_pencatat
        AND k.id_guru = :id_penugasan
");

$stmt->execute([
    'id_pencatat' => $id_guru,
    'id_penugasan' => $id_guru
]);

$jumlah_setoran = (int) $stmt->fetchColumn();

// 5. JUMLAH UJIAN JILID
$stmt = $pdo->prepare('SELECT COUNT(*) FROM ujian_jilid u JOIN siswa s ON u.id_siswa=s.id_siswa JOIN kelompok_qiroati k ON s.id_kelompok=k.id_kelompok WHERE u.id_guru=:p AND k.id_guru=:k');
$stmt->execute(['p'=>$id_guru,'k'=>$id_guru]);
$jumlah_ujian = (int) $stmt->fetchColumn();

// 6. TARGET HAFALAN UNIK SESUAI PENUGASAN
$stmt = $pdo->prepare('SELECT COUNT(DISTINCT th.id_target) FROM target_hafalan th JOIN siswa s ON th.kelas=s.kelas JOIN kelompok_qiroati k ON s.id_kelompok=k.id_kelompok WHERE k.id_guru=:g');
$stmt->execute(['g'=>$id_guru]);
$jumlah_target = (int) $stmt->fetchColumn();

// RIWAYAT GABUNGAN: MAKSIMAL 5 CATATAN TERBARU
$stmt = $pdo->prepare("
 SELECT p.tanggal AS tanggal, s.nama_siswa, 'Qiroati' AS kegiatan,
 CONCAT('Halaman ', p.halaman) AS keterangan, p.status AS hasil,
 p.id_siswa, p.no_sesi_progress AS sesi, 1 AS jenis
 FROM progress_qiroati p JOIN siswa s ON p.id_siswa=s.id_siswa
 JOIN kelompok_qiroati k ON s.id_kelompok=k.id_kelompok
 WHERE p.id_guru=:p1 AND k.id_guru=:k1
 UNION ALL
 SELECT t.tanggal, s.nama_siswa, 'Tahfidz', su.nama_surat, t.status,
 t.id_siswa, t.no_sesi_tahfidz, 2
 FROM setoran_tahfidz t JOIN siswa s ON t.id_siswa=s.id_siswa
 JOIN kelompok_qiroati k ON s.id_kelompok=k.id_kelompok
 JOIN surat su ON t.id_surat=su.id_surat
 WHERE t.id_guru=:p2 AND k.id_guru=:k2
 UNION ALL
 SELECT u.tanggal_ujian, s.nama_siswa, 'Ujian Jilid', u.jilid_diuji, u.hasil,
 u.id_siswa, u.no_sesi_ujian, 3
 FROM ujian_jilid u JOIN siswa s ON u.id_siswa=s.id_siswa
 JOIN kelompok_qiroati k ON s.id_kelompok=k.id_kelompok
 WHERE u.id_guru=:p3 AND k.id_guru=:k3
 ORDER BY tanggal DESC, jenis ASC, sesi DESC, id_siswa ASC LIMIT 5
");
$stmt->execute(['p1'=>$id_guru,'k1'=>$id_guru,'p2'=>$id_guru,'k2'=>$id_guru,'p3'=>$id_guru,'k3'=>$id_guru]);
$riwayat = $stmt->fetchAll(PDO::FETCH_ASSOC);
$esc = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); };
$ringkasan = [ ['Siswa Bimbingan',$jumlah_siswa,'siswa.php'], ['Kelompok Qiroati',$jumlah_kelompok,null], ['Target Hafalan',$jumlah_target,'../target/index.php'] ];
$kegiatan = [ ['Progress Qiroati',$jumlah_progress,'../progress/','Catat Progress'], ['Setoran Tahfidz',$jumlah_setoran,'../tahfidz/','Catat Setoran'], ['Ujian Jilid',$jumlah_ujian,'../ujian/','Catat Ujian'] ];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Guru | Madani Qur'an</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.dashboard-guru {color:#242424;}
.dashboard-guru .dash-section {background:#fff;border:1px solid #DDE3DA;padding:24px;margin-bottom:22px;border-radius:4px;}
.dashboard-guru .dash-welcome {margin-bottom:22px;}
.dashboard-guru h2 {font-family:var(--font-heading,Montserrat,sans-serif);font-size:22px;color:#194B23;margin:0 0 12px;}
.dashboard-guru .dash-welcome h2 {font-size:26px;margin-bottom:8px;}
.dashboard-guru p {font-size:17px;margin:0;line-height:1.5;}
.dashboard-guru .dash-summary {display:grid;grid-template-columns:repeat(3,minmax(0,1fr));background:#F4F6F2;border-top:3px solid #24752D;padding:20px 0;}
.dashboard-guru .dash-metric {padding:0 22px;border-right:1px solid #DDE3DA;}
.dashboard-guru .dash-metric:last-child {border:0;}
.dashboard-guru .dash-number {font-size:32px;font-weight:700;color:#194B23;line-height:1.2;margin-bottom:8px;}
.dashboard-guru a {color:#24752D;font-weight:600;text-decoration:underline;text-underline-offset:3px;}
.dashboard-guru a:focus-visible {outline:2px solid #24752D;outline-offset:3px;}
.dashboard-guru .dash-table-wrap {overflow-x:auto;}
.dashboard-guru table {border-collapse:collapse;width:100%;font-size:17px;text-align:left;}
.dashboard-guru th {background:#F4F6F2;color:#194B23;font-weight:600;}
.dashboard-guru th,.dashboard-guru td {padding:14px 12px;border-bottom:1px solid #DDE3DA;vertical-align:middle;}
.dashboard-guru .dash-count {text-align:center;}
.dashboard-guru .dash-action {display:inline-flex;align-items:center;min-height:44px;}
.dashboard-guru .dash-history {min-width:680px;}
.dashboard-guru .dash-footnote {font-size:15px;color:#555;margin-top:14px;}
.dashboard-guru .dash-result {font-weight:600;color:#194B23;}
.dashboard-guru .dash-result.pending {color:#795900;}
@media(max-width:768px){.dashboard-guru .dash-section{padding:16px;margin-bottom:16px}.dashboard-guru .dash-metric{padding:0 10px}.dashboard-guru .dash-number{font-size:26px}.dashboard-guru .dash-summary p{font-size:16px}.dashboard-guru th,.dashboard-guru td{padding:10px 8px}.dashboard-guru .dash-records{min-width:440px}}
@media(max-width:420px){.dashboard-guru .dash-summary{grid-template-columns:1fr;padding:0 14px}.dashboard-guru .dash-metric{border-right:0;border-bottom:1px solid #DDE3DA;padding:12px 0;display:flex;align-items:center;gap:16px}.dashboard-guru .dash-number{margin:0;min-width:40px}}
</style>
</head>
<body class="guru-page">
<div class="guru-layout">
<?php require __DIR__ . '/../includes/guru-sidebar.php'; ?>
<div class="guru-main-area">
<?php require __DIR__ . '/../includes/guru-header.php'; ?>
<main class="guru-content dashboard-guru">
<section class="dash-welcome">
<h2>Selamat datang, <?= $esc($namaGuru) ?></h2>
<p>Kelola perkembangan bacaan dan hafalan Al-Qur'an siswa Anda.</p>
</section>
<section class="dash-section" aria-label="Ringkasan penugasan">
<h2>Ringkasan Penugasan</h2>
<div class="dash-summary">
<?php foreach ($ringkasan as [$label,$jumlah,$url]): ?>
<div class="dash-metric"><p class="dash-number"><?= $jumlah ?></p><p><?php if ($url): ?><a href="<?= $esc($url) ?>"><?= $esc($label) ?></a><?php else: ?><?= $esc($label) ?><?php endif; ?></p></div>
<?php endforeach; ?>
</div>
</section>
<section class="dash-section">
<h2>Pencatatan Pembelajaran</h2>
<div class="dash-table-wrap"><table class="dash-records">
<thead><tr><th scope="col">Kegiatan</th><th scope="col" class="dash-count">Catatan</th><th scope="col">Aksi</th></tr></thead>
<tbody><?php foreach ($kegiatan as [$label,$jumlah,$url,$aksi]): ?>
<tr><td><a href="<?= $esc($url) ?>index.php"><?= $esc($label) ?></a></td><td class="dash-count"><?= $jumlah ?></td><td><a class="dash-action" href="<?= $esc($url) ?>create.php">+ <?= $esc($aksi) ?></a></td></tr>
<?php endforeach; ?></tbody></table></div>
</section>
<section class="dash-section">
<h2>Riwayat Pembelajaran Terbaru</h2>
<?php if (!$riwayat): ?><p>Belum ada catatan pembelajaran.</p><?php else: ?>
<div class="dash-table-wrap"><table class="dash-history">
<thead><tr><th scope="col">Tanggal</th><th scope="col">Nama Siswa</th><th scope="col">Kegiatan</th><th scope="col">Keterangan</th><th scope="col">Hasil</th></tr></thead>
<tbody><?php foreach ($riwayat as $r): ?>
<tr><td><?= $esc(date('d/m/Y',strtotime($r['tanggal']))) ?></td><td><?= $esc($r['nama_siswa']) ?></td><td><?= $esc($r['kegiatan']) ?></td><td><?= $esc($r['keterangan']) ?></td><td><span class="dash-result <?= in_array($r['hasil'],['mengulang','tidak_lulus'],true)?'pending':'' ?>"><?= $esc(ucwords(str_replace('_',' ',$r['hasil']))) ?></span></td></tr>
<?php endforeach; ?></tbody></table></div>
<p class="dash-footnote">Menampilkan maksimal 5 catatan terbaru berdasarkan tanggal pembelajaran.</p>
<?php endif; ?>
</section>
</main>
<footer class="guru-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer>
</div></div>
<script src="../assets/js/main.js"></script>
</body></html>
