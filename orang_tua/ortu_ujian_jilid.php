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
$pageTitle='Ujian Jilid'; $activeMenu='ujian';
$data=readOrtu($pdo, 'SELECT s.nama_siswa,p.no_sesi_ujian AS sesi,p.tanggal_ujian AS tanggal,p.jilid_diuji,u.nama_lengkap AS guru,p.hasil,p.catatan FROM ujian_jilid p JOIN siswa s ON s.id_siswa=p.id_siswa JOIN pengguna u ON u.id_pengguna=p.id_guru WHERE s.id_orang_tua=? ORDER BY p.tanggal_ujian DESC,p.no_sesi_ujian DESC,s.id_siswa', [$id_ortu]);
$rows=[]; foreach($data as $r) $rows[]=[eOrtu($r['nama_siswa']),eOrtu($r['sesi']),eOrtu(dateOrtu($r['tanggal'])),eOrtu($r['jilid_diuji']),eOrtu($r['guru']),statusOrtu($r['hasil']),eOrtu($r['catatan'] ?? '—')];
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= eOrtu($pageTitle) ?> | Madani Qur’an</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/ortu-dash-style.css?v=2"></head><body class="ortu-page"><div class="ortu-layout"><?php require __DIR__.'/../includes/ortu-sidebar.php'; ?><div class="ortu-main-area"><?php require __DIR__.'/../includes/ortu-header.php'; ?><main class="ortu-content">
<section class="ortu-welcome"><p>Pantau hasil ujian jilid putra/putri Anda.</p></section><section class="ortu-content-panel"><h2>Riwayat Ujian Jilid</h2><p><?= count($data) ?> catatan</p><?php tableOrtu(['Nama Siswa', 'Sesi', 'Tanggal', 'Jilid Diuji', 'Guru', 'Hasil', 'Catatan'],$rows); ?></section></main><footer class="ortu-footer"><p>© 2026 SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer></div></div></body></html>