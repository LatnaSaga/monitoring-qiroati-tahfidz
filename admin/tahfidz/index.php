<?php
require_once __DIR__.'/../../auth/guard.php';
requireRole(['admin']);
require_once __DIR__.'/../../config/db.php';
$pageTitle='Setoran Tahfidz'; $activeMenu='tahfidz';
function eMon($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function paramMon($k){$v=$_GET[$k]??'';if(!is_string($v)||strlen($v)>400){http_response_code(400);exit('Filter tidak valid.');}return trim($v);}
function validDateMon($v){if($v==='')return true;$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);return $d&&$d->format('Y-m-d')===$v&&$v>='1000-01-01'&&$v<='9999-12-31';}
$cari=paramMon('cari');$kelas=paramMon('kelas');$status=paramMon('status');$awal=paramMon('awal');$akhir=paramMon('akhir');
$options=['lancar'=>'Lancar','mengulang'=>'Mengulang'];$columns=['Nama Siswa'=>'nama_siswa','Kelas Saat Ini'=>'kelas','Guru Pencatat'=>'nama_guru','Sesi'=>'sesi','Tanggal'=>'tanggal','Surat'=>'nama_surat','Target'=>'target_surat','Semester'=>'semester','Status'=>'status','Catatan'=>'catatan'];
if(($status!==''&&!isset($options[$status]))||!validDateMon($awal)||!validDateMon($akhir)||($awal!==''&&$akhir!==''&&$awal>$akhir)){http_response_code(400);exit('Filter status atau rentang tanggal tidak valid.');}
try{
$classes=$pdo->query('SELECT DISTINCT kelas FROM siswa ORDER BY kelas')->fetchAll(PDO::FETCH_COLUMN);
$sql='SELECT s.nama_siswa,s.kelas,p.nama_lengkap AS nama_guru,r.no_sesi_tahfidz AS sesi,r.tanggal AS tanggal,r.status AS status,r.catatan,su.nama_surat,t.target_surat,t.semester FROM setoran_tahfidz r JOIN siswa s ON s.id_siswa=r.id_siswa JOIN guru g ON g.id_pengguna=r.id_guru JOIN pengguna p ON p.id_pengguna=g.id_pengguna JOIN surat su ON su.id_surat=r.id_surat JOIN target_hafalan t ON t.id_target=r.id_target WHERE 1=1';$params=[];
if($cari!==''){$sql.=" AND s.nama_siswa LIKE ? ESCAPE '!'";$params[]='%'.strtr($cari,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';}
if($kelas!==''){$sql.=' AND s.kelas=?';$params[]=$kelas;}
if($status!==''){$sql.=' AND r.status=?';$params[]=$status;}
if($awal!==''){$sql.=' AND r.tanggal>=?';$params[]=$awal;}
if($akhir!==''){$sql.=' AND r.tanggal<=?';$params[]=$akhir;}
$stmt=$pdo->prepare($sql.' ORDER BY r.tanggal DESC,r.id_siswa,r.no_sesi_tahfidz DESC');$stmt->execute($params);$rows=$stmt->fetchAll(PDO::FETCH_ASSOC);
}catch(Throwable $ex){error_log($ex->getMessage());http_response_code(500);exit('Data monitoring gagal dimuat.');}
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= eMon($pageTitle) ?> | Madani Qur'an</title><link rel="stylesheet" href="../../assets/css/style.css"><link rel="stylesheet" href="../../assets/css/admin.css"><style>
.admin-monitoring .success-message{padding:14px;border:1px solid #24752D;background:#E8EFE3;color:#194B23;margin-bottom:16px}
.admin-monitoring .intro{margin-bottom:22px;color:#454545}
.admin-monitoring .count{font-size:16px;color:#596358;margin-top:5px}
.admin-monitoring .filters{display:flex;flex-wrap:wrap;align-items:end;gap:12px;margin:20px 0}
.admin-monitoring .field{display:flex;flex-direction:column;gap:5px;min-width:0}
.admin-monitoring .search-field{flex:1 1 220px}
.admin-monitoring label{font-weight:600;font-size:16px}
.admin-monitoring input,.admin-monitoring select{width:100%;min-height:48px;border:1px solid #849282;border-radius:4px;padding:8px 12px;background:white;font-size:17px;color:#242424}
.admin-monitoring .action{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:8px 16px;border:1px solid #24752D;border-radius:4px;background:#24752D;color:white;font-size:16px;font-weight:600;cursor:pointer}
.admin-monitoring .reset{background:white;color:#194B23}
.admin-monitoring button:disabled{background:#F4F6F2;color:#596358;border-color:#DDE3DA;cursor:not-allowed}
.admin-monitoring .table-wrap{overflow-x:auto;border:1px solid #DDE3DA;border-radius:4px}
.admin-monitoring table{width:100%;border-collapse:collapse;min-width:760px;font-size:16px;text-align:left}
.admin-monitoring th,.admin-monitoring td{padding:14px 12px;border-bottom:1px solid #DDE3DA;vertical-align:top;overflow-wrap:anywhere}
.admin-monitoring th{background:#E8EFE3;color:#194B23;font-weight:700}
.admin-monitoring tbody tr:nth-child(even){background:#F8FAF7}
.admin-monitoring .sub{display:block;color:#596358;font-size:15px}
.admin-monitoring .row-actions{display:flex;gap:8px;flex-wrap:wrap}
.admin-monitoring .row-actions button{font-size:15px;padding:6px 10px;min-height:44px;border:1px solid #DDE3DA;border-radius:4px}
.admin-monitoring .edit-link{display:inline-flex;align-items:center;min-height:44px;padding:6px 10px;border:1px solid #24752D;border-radius:4px;color:#194B23;font-weight:600}.admin-monitoring .empty{padding:24px;text-align:center;color:#596358}
@media(max-width:768px){.admin-monitoring .filters .field{flex:1 1 100%}.admin-monitoring .table-wrap{border:0;overflow:visible}.admin-monitoring table,.admin-monitoring tbody,.admin-monitoring tr,.admin-monitoring td{display:block;min-width:0;width:100%}.admin-monitoring thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}.admin-monitoring tbody tr{border:1px solid #DDE3DA;margin-bottom:12px;border-radius:4px;padding:8px 12px}.admin-monitoring td{padding:9px 0;display:grid;grid-template-columns:minmax(85px, 36%) minmax(0,1fr);gap:8px}.admin-monitoring td::before{content:attr(data-label);font-weight:600;color:#194B23}.admin-monitoring td:last-child{border-bottom:0}}

.admin-monitoring .protected{font-size:14px;color:#596358;display:block}
.admin-monitoring .delete-btn{background:white;color:#B42318;border-color:#B42318!important;cursor:pointer;font-weight:600}.admin-monitoring dialog{width:min(480px,92vw);max-height:90vh;overflow:auto;margin:auto;padding:24px;border:1px solid #DDE3DA;border-radius:8px;color:#242424}.admin-monitoring dialog::backdrop{background:rgba(0,0,0,.5)}.admin-monitoring dialog p{margin:12px 0}.admin-monitoring dialog dd{margin:0 0 10px;overflow-wrap:anywhere}.admin-monitoring dialog dt{font-weight:600}.admin-monitoring .dialog-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap}.admin-monitoring .dialog-actions button{min-height:48px;padding:10px 16px;border:1px solid #B42318;border-radius:4px;cursor:pointer}.admin-monitoring .confirm-delete{background:#B42318;color:white}

.admin-monitoring .status-text{font-weight:600}.admin-monitoring table{min-width:1000px}.admin-monitoring td{white-space:normal}.admin-monitoring .field{flex:1 1 145px}.admin-monitoring .search-field{flex:2 1 220px}@media(max-width:768px){.admin-monitoring table{min-width:0}}

/* Revisi keterbacaan tabel monitoring */
.admin-monitoring th,.admin-monitoring td{overflow-wrap:normal;word-break:normal;padding:12px 10px}
.admin-monitoring .status-text{display:inline-block;justify-self:start;white-space:nowrap;padding:4px 10px;border-radius:4px;font-weight:600;background:#F4F6F2;color:#242424}
.admin-monitoring .status-lancar{background:#E8F3E5;color:#194B23}
.admin-monitoring .status-mengulang{background:#FFF3D6;color:#805500}
.admin-monitoring td[data-key="catatan"]{overflow-wrap:anywhere}
@media(min-width:769px){
.admin-monitoring table{table-layout:auto;min-width:1320px}
.admin-monitoring th,.admin-monitoring td[data-key="sesi"],.admin-monitoring td[data-key="tanggal"],.admin-monitoring td[data-key="halaman"],.admin-monitoring td[data-key="status"],.admin-monitoring td[data-key="semester"]{white-space:nowrap}
.admin-monitoring td[data-key="nama_siswa"],.admin-monitoring td[data-key="nama_guru"]{min-width:135px;overflow-wrap:anywhere}
.admin-monitoring td[data-key="catatan"]{min-width:180px;max-width:320px}
.admin-monitoring td[data-key="kelas"]{min-width:75px}
}
@media(max-width:768px){.admin-monitoring td{padding:9px 0;overflow-wrap:anywhere}.admin-monitoring .status-text{max-width:100%;white-space:normal}.admin-monitoring td[data-key="tanggal"]{overflow-wrap:normal}}
</style></head><body class="admin-page"><div class="admin-layout"><?php require __DIR__.'/../../includes/admin-sidebar.php'; ?><div class="admin-main-area"><?php require __DIR__.'/../../includes/admin-header.php'; ?><main class="admin-content admin-monitoring"><p class="intro">Pantau riwayat <?= eMon($pageTitle) ?> seluruh siswa. Data hanya dapat dilihat; pencatatan dilakukan oleh guru.</p><section class="admin-content-panel"><div class="admin-panel-heading"><div><h2>Riwayat <?= eMon($pageTitle) ?></h2><p class="count"><?= count($rows) ?> record ditampilkan</p></div></div><form class="filters" method="get"><div class="field search-field"><label for="cari">Nama siswa</label><input id="cari" name="cari" maxlength="100" value="<?= eMon($cari) ?>" placeholder="Cari nama siswa..."></div><div class="field"><label for="kelas">Kelas saat ini</label><select id="kelas" name="kelas"><option value="">Semua Kelas</option><?php foreach($classes as $c): ?><option value="<?= eMon($c) ?>" <?= $kelas===$c?'selected':'' ?>><?= eMon($c) ?></option><?php endforeach; ?></select></div><div class="field"><label for="status">Status / hasil</label><select id="status" name="status"><option value="">Semua</option><?php foreach($options as $k=>$v): ?><option value="<?= eMon($k) ?>" <?= $status===$k?'selected':'' ?>><?= eMon($v) ?></option><?php endforeach; ?></select></div><div class="field"><label for="awal">Dari tanggal</label><input type="date" id="awal" name="awal" value="<?= eMon($awal) ?>"></div><div class="field"><label for="akhir">Sampai tanggal</label><input type="date" id="akhir" name="akhir" value="<?= eMon($akhir) ?>"></div><button class="action">Filter</button><a class="action reset" href="index.php">Reset</a></form><?php if(!$rows): ?><p class="empty">Tidak ada riwayat yang sesuai.</p><?php else: ?><div class="table-wrap"><table><thead><tr><?php foreach($columns as $label=>$key): ?><th scope="col"><?= eMon($label) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach($rows as $r): ?><tr><?php foreach($columns as $label=>$key): ?><td data-key="<?= eMon($key) ?>" data-label="<?= eMon($label) ?>"><?php if($key==='status'): ?><span class="status-text <?= $r[$key]==='lancar'?'status-lancar':($r[$key]==='mengulang'?'status-mengulang':'') ?>"><?= eMon($options[$r[$key]]??$r[$key]) ?></span><?php elseif($key==='tanggal'): ?><?= eMon(date('d/m/Y',strtotime($r[$key]))) ?><?php else: ?><?= eMon($r[$key]===null||$r[$key]===''?'—':$r[$key]) ?><?php endif; ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section></main><footer class="admin-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer></div></div></body></html>