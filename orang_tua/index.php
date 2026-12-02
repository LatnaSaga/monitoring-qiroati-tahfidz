<?php
require_once __DIR__ . '/../auth/guard.php';
requireRole(['orang_tua']);
require_once __DIR__ . '/../config/db.php';
$id_ortu = (int) ($_SESSION['id_pengguna'] ?? 0);
function eOrtu($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function readOrtu($pdo, $sql, $params): array { $stmt=$pdo->prepare($sql); $stmt->execute($params); return $stmt->fetchAll(PDO::FETCH_ASSOC); }
function dateOrtu($v): string { return $v ? date('d/m/Y', strtotime($v)) : '—'; }
function statusOrtu($v): string { $map=['lancar'=>['Lancar','good'],'mengulang'=>['Mengulang','warn'],'lulus'=>['Lulus','good'],'tidak_lulus'=>['Tidak Lulus','bad']]; [$label,$class]=$map[$v ?? ''] ?? ['Belum Setoran','']; return '<span class="parent-status '.$class.'">'.eOrtu($label).'</span>'; }
function tableOrtu($headers,$rows): void {
 if (!$rows) { echo '<p class="parent-empty">Belum ada catatan.</p>'; return; }
 echo '<div class="parent-table-wrap"><table class="parent-table"><thead><tr>';
 foreach ($headers as $h) echo '<th scope="col">'.eOrtu($h).'</th>';
 echo '</tr></thead><tbody>';
 foreach ($rows as $row) { echo '<tr>'; foreach ($row as $i=>$cell) echo '<td data-label="'.eOrtu($headers[$i]).'">'.$cell.'</td>'; echo '</tr>'; }
 echo '</tbody></table></div>';
}
$pageTitle='Dashboard Orang Tua'; $activeMenu='dashboard';
$children=readOrtu($pdo,'SELECT s.id_siswa,s.nama_siswa,s.kelas,k.nama_kelompok,k.tingkat_jilid FROM siswa s JOIN kelompok_qiroati k ON k.id_kelompok=s.id_kelompok WHERE s.id_orang_tua=? ORDER BY s.nama_siswa,s.id_siswa',[$id_ortu]);
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= eOrtu($pageTitle) ?> | Madani Qur’an</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/ortu-dash-style.css?v=2"></head><body class="ortu-page"><div class="ortu-layout"><?php require __DIR__.'/../includes/ortu-sidebar.php'; ?><div class="ortu-main-area"><?php require __DIR__.'/../includes/ortu-header.php'; ?><main class="ortu-content">
<section class="ortu-welcome"><h2>Selamat datang, <?= eOrtu($_SESSION['nama_lengkap'] ?? 'Orang Tua') ?></h2><p>Pantau perkembangan bacaan dan hafalan Al-Qur’an putra/putri Anda.</p></section>
<?php if (!$children): ?><section class="ortu-content-panel"><p>Belum ada siswa yang terhubung dengan akun Anda.</p></section><?php endif; ?>
<?php foreach ($children as $child):
$id=(int)$child['id_siswa'];
$activities=[]; $counts=[];
foreach ([['Progress Qiroati','progress_qiroati','tanggal','no_sesi_progress','halaman','status'],['Setoran Tahfidz','setoran_tahfidz','tanggal','no_sesi_tahfidz','id_surat','status'],['Ujian Jilid','ujian_jilid','tanggal_ujian','no_sesi_ujian','jilid_diuji','hasil']] as [$label,$table,$date,$session,$detail,$status]) {
// Nama tabel dan kolom berasal dari daftar tetap, bukan input pengguna.
$join=$table==='setoran_tahfidz'?' JOIN surat su ON su.id_surat=p.id_surat ':'';
$detailExpr=$table==='setoran_tahfidz'?'su.nama_surat':"p.$detail";
$base=" FROM $table p JOIN siswa s ON s.id_siswa=p.id_siswa $join WHERE s.id_orang_tua=? AND s.id_siswa=?";
$counts[$label]=readOrtu($pdo,'SELECT COUNT(*) AS n'.$base,[$id_ortu,$id])[0]['n'];
$latest=readOrtu($pdo,"SELECT p.$date AS tanggal,$detailExpr AS detail,p.$status AS status".$base." ORDER BY p.$date DESC,p.$session DESC LIMIT 1",[$id_ortu,$id]);
if ($latest) { $r=$latest[0]; $activities[]=[$label,$r['tanggal'],($table==='progress_qiroati'?'Halaman ':'').$r['detail'],$r['status']]; }
}
usort($activities,fn($a,$b)=>strcmp($b[1],$a[1]));
$targets=readOrtu($pdo,'SELECT th.target_surat,th.semester,p.status,p.catatan FROM siswa s JOIN target_hafalan th ON th.kelas=s.kelas LEFT JOIN setoran_tahfidz p ON p.id_siswa=s.id_siswa AND p.id_target=th.id_target AND NOT EXISTS (SELECT 1 FROM setoran_tahfidz newer WHERE newer.id_siswa=p.id_siswa AND newer.id_target=p.id_target AND (newer.tanggal>p.tanggal OR (newer.tanggal=p.tanggal AND newer.no_sesi_tahfidz>p.no_sesi_tahfidz))) WHERE s.id_orang_tua=? AND s.id_siswa=? ORDER BY th.semester,th.id_target',[$id_ortu,$id]);
?>
<section class="ortu-content-panel"><h2>Identitas Siswa</h2><h3><?= eOrtu($child['nama_siswa']) ?></h3><div class="parent-grid"><?php foreach (['Kelas'=>'kelas','Kelompok Qiroati'=>'nama_kelompok','Tingkat Jilid'=>'tingkat_jilid'] as $label=>$key): ?><div><span><?= eOrtu($label) ?></span><strong><?= eOrtu($child[$key]) ?></strong></div><?php endforeach; ?></div></section>
<section class="ortu-content-panel"><h2>Ringkasan Pembelajaran</h2><div class="parent-grid"><?php foreach ($counts as $label=>$n): ?><div><span><?= eOrtu($label) ?></span><strong><?= eOrtu($n) ?> catatan</strong></div><?php endforeach; ?></div></section>
<section class="ortu-content-panel"><h2>Perkembangan Terbaru</h2><?php $rows=[]; foreach($activities as $a) $rows[]=[eOrtu($a[0]),eOrtu(dateOrtu($a[1])),eOrtu($a[2]),statusOrtu($a[3])]; tableOrtu(['Kegiatan','Tanggal','Detail','Status'],$rows); ?></section>
<section class="ortu-content-panel"><h2>Target Hafalan</h2><?php $rows=[]; foreach($targets as $r) $rows[]=[eOrtu($r['target_surat']),eOrtu($r['semester']),statusOrtu($r['status']),eOrtu($r['catatan'] ?? '—')]; tableOrtu(['Nama Surat','Semester','Status','Catatan'],$rows); ?></section>
<?php endforeach; ?>
</main><footer class="ortu-footer"><p>© 2026 SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer></div></div></body></html>