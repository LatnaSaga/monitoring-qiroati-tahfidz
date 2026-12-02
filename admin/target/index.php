<?php
require_once __DIR__ . '/../../auth/guard.php';
requireRole(['admin']);
require_once __DIR__ . '/../../config/db.php';
$activeMenu = 'target';
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$pageTitle='Target Hafalan';
$flash=$_SESSION['target_flash']??'';unset($_SESSION['target_flash']);
$cari=is_string($_GET['cari']??null)?trim($_GET['cari']):'';
$kelas=is_string($_GET['kelas']??null)?trim($_GET['kelas']):'';
$semester=is_string($_GET['semester']??null)?$_GET['semester']:'';
if(strlen($cari)>400||strlen($kelas)>80||!in_array($semester,['','1','2'],true)){http_response_code(400);exit('Filter tidak valid.');}
try{
$classes=$pdo->query('SELECT kelas FROM siswa UNION SELECT kelas FROM target_hafalan ORDER BY kelas')->fetchAll(PDO::FETCH_COLUMN);
$sql='SELECT t.*, (SELECT COUNT(*) FROM setoran_tahfidz s WHERE s.id_target=t.id_target) AS jumlah_setoran FROM target_hafalan t WHERE 1=1';$params=[];
if($cari!==''){$sql.=" AND t.target_surat LIKE ? ESCAPE '!'";$params[]='%'.strtr($cari,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';}
if($kelas!==''){$sql.=' AND t.kelas=?';$params[]=$kelas;}
if($semester!==''){$sql.=' AND t.semester=?';$params[]=$semester;}
$stmt=$pdo->prepare($sql.' ORDER BY t.kelas,t.semester,t.id_target');$stmt->execute($params);$rows=$stmt->fetchAll(PDO::FETCH_ASSOC);
}catch(Throwable $ex){error_log($ex->getMessage());http_response_code(500);exit('Target gagal dimuat.');}
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($pageTitle) ?> | Madani Qur'an</title><link rel="stylesheet" href="../../assets/css/style.css"><link rel="stylesheet" href="../../assets/css/admin.css"><style>
.admin-target .success-message{padding:14px;border:1px solid #24752D;background:#E8EFE3;color:#194B23;margin-bottom:16px}
.admin-target .intro{margin-bottom:22px;color:#454545}
.admin-target .count{font-size:16px;color:#596358;margin-top:5px}
.admin-target .filters{display:flex;flex-wrap:wrap;align-items:end;gap:12px;margin:20px 0}
.admin-target .field{display:flex;flex-direction:column;gap:5px;min-width:0}
.admin-target .search-field{flex:1 1 220px}
.admin-target label{font-weight:600;font-size:16px}
.admin-target input,.admin-target select{width:100%;min-height:48px;border:1px solid #849282;border-radius:4px;padding:8px 12px;background:white;font-size:17px;color:#242424}
.admin-target .action{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:8px 16px;border:1px solid #24752D;border-radius:4px;background:#24752D;color:white;font-size:16px;font-weight:600;cursor:pointer}
.admin-target .reset{background:white;color:#194B23}
.admin-target button:disabled{background:#F4F6F2;color:#596358;border-color:#DDE3DA;cursor:not-allowed}
.admin-target .table-wrap{overflow-x:auto;border:1px solid #DDE3DA;border-radius:4px}
.admin-target table{width:100%;border-collapse:collapse;min-width:760px;font-size:16px;text-align:left}
.admin-target th,.admin-target td{padding:14px 12px;border-bottom:1px solid #DDE3DA;vertical-align:top;overflow-wrap:anywhere}
.admin-target th{background:#E8EFE3;color:#194B23;font-weight:700}
.admin-target tbody tr:nth-child(even){background:#F8FAF7}
.admin-target .sub{display:block;color:#596358;font-size:15px}
.admin-target .row-actions{display:flex;gap:8px;flex-wrap:wrap}
.admin-target .row-actions button{font-size:15px;padding:6px 10px;min-height:44px;border:1px solid #DDE3DA;border-radius:4px}
.admin-target .edit-link{display:inline-flex;align-items:center;min-height:44px;padding:6px 10px;border:1px solid #24752D;border-radius:4px;color:#194B23;font-weight:600}.admin-target .empty{padding:24px;text-align:center;color:#596358}
@media(max-width:768px){.admin-target .filters .field{flex:1 1 100%}.admin-target .table-wrap{border:0;overflow:visible}.admin-target table,.admin-target tbody,.admin-target tr,.admin-target td{display:block;min-width:0;width:100%}.admin-target thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}.admin-target tbody tr{border:1px solid #DDE3DA;margin-bottom:12px;border-radius:4px;padding:8px 12px}.admin-target td{padding:9px 0;display:grid;grid-template-columns:minmax(85px, 36%) minmax(0,1fr);gap:8px}.admin-target td::before{content:attr(data-label);font-weight:600;color:#194B23}.admin-target td:last-child{border-bottom:0}}

.admin-target .protected{font-size:14px;color:#596358;display:block}
.admin-target .delete-btn{background:white;color:#B42318;border-color:#B42318!important;cursor:pointer;font-weight:600}.admin-target dialog{width:min(480px,92vw);max-height:90vh;overflow:auto;margin:auto;padding:24px;border:1px solid #DDE3DA;border-radius:8px;color:#242424}.admin-target dialog::backdrop{background:rgba(0,0,0,.5)}.admin-target dialog p{margin:12px 0}.admin-target dialog dd{margin:0 0 10px;overflow-wrap:anywhere}.admin-target dialog dt{font-weight:600}.admin-target .dialog-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap}.admin-target .dialog-actions button{min-height:48px;padding:10px 16px;border:1px solid #B42318;border-radius:4px;cursor:pointer}.admin-target .confirm-delete{background:#B42318;color:white}
</style></head><body class="admin-page"><div class="admin-layout"><?php require __DIR__ . '/../../includes/admin-sidebar.php'; ?><div class="admin-main-area"><?php require __DIR__ . '/../../includes/admin-header.php'; ?><main class="admin-content admin-target"><p class="intro">Kelola target hafalan Al-Qur'an berdasarkan kelas dan semester.</p><?php if($flash): ?><p class="success-message" role="status"><?= e($flash) ?></p><?php endif; ?><section class="admin-content-panel"><div class="admin-panel-heading"><div><h2>Daftar Target Hafalan</h2><p class="count"><?= count($rows) ?> target ditampilkan</p></div><a class="action" href="create.php">+ Tambah Target</a></div><form class="filters" method="get"><div class="field search-field"><label for="cari">Nama surat</label><input id="cari" name="cari" maxlength="100" value="<?= e($cari) ?>" placeholder="Cari nama surat..."></div><div class="field"><label for="kelas">Kelas</label><select id="kelas" name="kelas"><option value="">Semua Kelas</option><?php foreach($classes as $c): ?><option value="<?= e($c) ?>" <?= $kelas===$c?'selected':'' ?>><?= e($c) ?></option><?php endforeach; ?></select></div><div class="field"><label for="semester">Semester</label><select id="semester" name="semester"><option value="">Semua Semester</option><?php foreach(['1','2'] as $s): ?><option value="<?= $s ?>" <?= $semester===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?></select></div><button class="action">Filter</button><a class="action reset" href="index.php">Reset</a></form><?php if(!$rows): ?><p class="empty">Tidak ada target yang sesuai.</p><?php else: ?><div class="table-wrap"><table><thead><tr><?php foreach(['No.','Kelas','Semester','Target Surat','Jumlah Setoran','Aksi'] as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach($rows as $i=>$r): ?><tr><td data-label="No."><?= $i+1 ?></td><td data-label="Kelas"><?= e($r['kelas']) ?></td><td data-label="Semester"><?= (int)$r['semester'] ?></td><td data-label="Target Surat"><strong><?= e($r['target_surat']) ?></strong></td><td data-label="Jumlah Setoran"><?= (int)$r['jumlah_setoran'] ?></td><td data-label="Aksi"><div class="row-actions"><?php if($r['jumlah_setoran']>0): ?><button disabled>Edit</button><button disabled>Hapus</button><span class="protected">Memiliki riwayat setoran</span><?php else: ?><a class="edit-link" href="edit.php?id=<?= (int)$r['id_target'] ?>">Edit</a><form method="post" action="delete.php" class="delete-form" data-nama="<?= e($r['target_surat'].' — '.$r['kelas'].' semester '.$r['semester']) ?>"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="id_target" value="<?= (int)$r['id_target'] ?>"><button class="delete-btn">Hapus</button></form><?php endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section></main><footer class="admin-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer></div></div><script>document.querySelectorAll('.delete-form').forEach(f=>f.addEventListener('submit',ev=>{if(!confirm('Hapus target '+f.dataset.nama+' secara permanen?'))ev.preventDefault();}));</script></body></html>