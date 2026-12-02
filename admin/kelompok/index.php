<?php
require_once __DIR__ . '/../../auth/guard.php';
requireRole(['admin']);
require_once __DIR__ . '/../../config/db.php';
$activeMenu = 'kelompok';
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$pageTitle = 'Kelompok Qiroati';
$flash = $_SESSION['kelompok_flash'] ?? ''; unset($_SESSION['kelompok_flash']);
$cari = is_string($_GET['cari'] ?? null) ? trim($_GET['cari']) : '';
if(strlen($cari)>400){http_response_code(400);exit('Filter terlalu panjang.');}
try {
$sql = "SELECT k.*, p.nama_lengkap, (SELECT COUNT(*) FROM siswa s WHERE s.id_kelompok=k.id_kelompok) AS jumlah_siswa FROM kelompok_qiroati k JOIN guru g ON g.id_pengguna=k.id_guru JOIN pengguna p ON p.id_pengguna=g.id_pengguna";
$params=[];
if($cari!==''){$sql.=" WHERE (k.nama_kelompok LIKE ? ESCAPE '!' OR p.nama_lengkap LIKE ? ESCAPE '!' OR k.tingkat_jilid LIKE ? ESCAPE '!')"; $params=array_fill(0,3,'%'.strtr($cari,['!'=>'!!','%'=>'!%','_'=>'!_']).'%');}
$stmt=$pdo->prepare($sql.' ORDER BY k.id_kelompok');$stmt->execute($params);$rows=$stmt->fetchAll(PDO::FETCH_ASSOC);
}catch(Throwable $ex){error_log($ex->getMessage());http_response_code(500);exit('Data kelompok gagal dimuat.');}
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($pageTitle) ?> | Madani Qur'an</title><link rel="stylesheet" href="../../assets/css/style.css"><link rel="stylesheet" href="../../assets/css/admin.css"><style>
.admin-kelompok .success-message{padding:14px;border:1px solid #24752D;background:#E8EFE3;color:#194B23;margin-bottom:16px}
.admin-kelompok .intro{margin-bottom:22px;color:#454545}
.admin-kelompok .count{font-size:16px;color:#596358;margin-top:5px}
.admin-kelompok .filters{display:flex;flex-wrap:wrap;align-items:end;gap:12px;margin:20px 0}
.admin-kelompok .field{display:flex;flex-direction:column;gap:5px;min-width:0}
.admin-kelompok .search-field{flex:1 1 220px}
.admin-kelompok label{font-weight:600;font-size:16px}
.admin-kelompok input,.admin-kelompok select{width:100%;min-height:48px;border:1px solid #849282;border-radius:4px;padding:8px 12px;background:white;font-size:17px;color:#242424}
.admin-kelompok .action{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:8px 16px;border:1px solid #24752D;border-radius:4px;background:#24752D;color:white;font-size:16px;font-weight:600;cursor:pointer}
.admin-kelompok .reset{background:white;color:#194B23}
.admin-kelompok button:disabled{background:#F4F6F2;color:#596358;border-color:#DDE3DA;cursor:not-allowed}
.admin-kelompok .table-wrap{overflow-x:auto;border:1px solid #DDE3DA;border-radius:4px}
.admin-kelompok table{width:100%;border-collapse:collapse;min-width:760px;font-size:16px;text-align:left}
.admin-kelompok th,.admin-kelompok td{padding:14px 12px;border-bottom:1px solid #DDE3DA;vertical-align:top;overflow-wrap:anywhere}
.admin-kelompok th{background:#E8EFE3;color:#194B23;font-weight:700}
.admin-kelompok tbody tr:nth-child(even){background:#F8FAF7}
.admin-kelompok .sub{display:block;color:#596358;font-size:15px}
.admin-kelompok .row-actions{display:flex;gap:8px;flex-wrap:wrap}
.admin-kelompok .row-actions button{font-size:15px;padding:6px 10px;min-height:44px;border:1px solid #DDE3DA;border-radius:4px}
.admin-kelompok .edit-link{display:inline-flex;align-items:center;min-height:44px;padding:6px 10px;border:1px solid #24752D;border-radius:4px;color:#194B23;font-weight:600}.admin-kelompok .empty{padding:24px;text-align:center;color:#596358}
@media(max-width:768px){.admin-kelompok .filters .field{flex:1 1 100%}.admin-kelompok .table-wrap{border:0;overflow:visible}.admin-kelompok table,.admin-kelompok tbody,.admin-kelompok tr,.admin-kelompok td{display:block;min-width:0;width:100%}.admin-kelompok thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}.admin-kelompok tbody tr{border:1px solid #DDE3DA;margin-bottom:12px;border-radius:4px;padding:8px 12px}.admin-kelompok td{padding:9px 0;display:grid;grid-template-columns:minmax(85px, 36%) minmax(0,1fr);gap:8px}.admin-kelompok td::before{content:attr(data-label);font-weight:600;color:#194B23}.admin-kelompok td:last-child{border-bottom:0}}

.admin-kelompok .protected{font-size:14px;color:#596358;display:block}
.admin-kelompok .delete-btn{background:white;color:#B42318;border-color:#B42318!important;cursor:pointer;font-weight:600}.admin-kelompok dialog{width:min(480px,92vw);max-height:90vh;overflow:auto;margin:auto;padding:24px;border:1px solid #DDE3DA;border-radius:8px;color:#242424}.admin-kelompok dialog::backdrop{background:rgba(0,0,0,.5)}.admin-kelompok dialog p{margin:12px 0}.admin-kelompok dialog dd{margin:0 0 10px;overflow-wrap:anywhere}.admin-kelompok dialog dt{font-weight:600}.admin-kelompok .dialog-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap}.admin-kelompok .dialog-actions button{min-height:48px;padding:10px 16px;border:1px solid #B42318;border-radius:4px;cursor:pointer}.admin-kelompok .confirm-delete{background:#B42318;color:white}
</style></head><body class="admin-page"><div class="admin-layout"><?php require __DIR__ . '/../../includes/admin-sidebar.php'; ?><div class="admin-main-area"><?php require __DIR__ . '/../../includes/admin-header.php'; ?><main class="admin-content admin-kelompok"><p class="intro">Kelola kelompok pembelajaran, guru pembimbing, dan tingkat jilid siswa.</p><?php if($flash): ?><p class="success-message" role="status"><?= e($flash) ?></p><?php endif; ?><section class="admin-content-panel"><div class="admin-panel-heading"><div><h2>Daftar Kelompok Qiroati</h2><p class="count"><?= count($rows) ?> kelompok ditampilkan</p></div><a class="action" href="create.php">+ Tambah Kelompok</a></div><form class="filters" method="get"><div class="field search-field"><label for="cari">Pencarian kelompok</label><input id="cari" name="cari" maxlength="100" value="<?= e($cari) ?>" placeholder="Cari kelompok, guru, atau jilid..."></div><button class="action">Cari</button><a class="action reset" href="index.php">Reset</a></form><?php if(!$rows): ?><p class="empty">Tidak ada kelompok yang sesuai.</p><?php else: ?><div class="table-wrap"><table><thead><tr><?php foreach(['No.','Kelompok / Jilid','Guru Pembimbing','Jumlah Siswa','Aksi'] as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach($rows as $i=>$r): ?><tr><td data-label="No."><?= $i+1 ?></td><td data-label="Kelompok / Jilid"><div><strong><?= e($r['nama_kelompok']) ?></strong><span class="sub"><?= e($r['tingkat_jilid']) ?></span></div></td><td data-label="Guru Pembimbing"><?= e($r['nama_lengkap']) ?></td><td data-label="Jumlah Siswa"><?= (int)$r['jumlah_siswa'] ?></td><td data-label="Aksi"><div class="row-actions"><a class="edit-link" href="edit.php?id=<?= (int)$r['id_kelompok'] ?>">Edit</a><?php if($r['jumlah_siswa']>0): ?><button disabled>Hapus</button><span class="protected">Memiliki siswa terdaftar</span><?php else: ?><form method="post" action="delete.php" class="delete-form" data-nama="<?= e($r['nama_kelompok']) ?>"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="id_kelompok" value="<?= (int)$r['id_kelompok'] ?>"><button class="delete-btn">Hapus</button></form><?php endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section></main><footer class="admin-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer></div></div><script>document.querySelectorAll('.delete-form').forEach(f=>f.addEventListener('submit',ev=>{if(!confirm('Hapus '+f.dataset.nama+' secara permanen?'))ev.preventDefault();}));</script></body></html>