<?php
require_once __DIR__ . '/../../auth/guard.php';
requireRole(['admin']);
require_once __DIR__ . '/../../config/db.php';
$pageTitle = 'Data Orang Tua';
$activeMenu = 'orang_tua';
function ortuEscape($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$flash = $_SESSION['ortu_delete_flash'] ?? $_SESSION['ortu_edit_flash'] ?? $_SESSION['ortu_create_flash'] ?? '';
unset($_SESSION['ortu_create_flash'], $_SESSION['ortu_edit_flash'], $_SESSION['ortu_delete_flash']);
$cari = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
if (strlen($cari) > 400) { http_response_code(400); exit('Filter terlalu panjang.'); }
try {
    $sql = "SELECT ot.id_pengguna, p.nama_lengkap, ot.no_telepon, ot.alamat, p.username,
        (SELECT COUNT(*) FROM siswa s WHERE s.id_orang_tua=ot.id_pengguna) AS jumlah_anak
        FROM orang_tua ot JOIN pengguna p ON p.id_pengguna=ot.id_pengguna WHERE p.peran='orang_tua'";
    $params = [];
    if ($cari !== '') {
        $sql .= " AND (p.nama_lengkap LIKE :nama ESCAPE '!' OR ot.no_telepon LIKE :telepon ESCAPE '!' OR ot.alamat LIKE :alamat ESCAPE '!' OR p.username LIKE :username ESCAPE '!')";
        $pattern = '%' . strtr($cari, ['!'=>'!!','%'=>'!%','_'=>'!_']) . '%';
        $params = array_fill_keys(['nama','telepon','alamat','username'], $pattern);
    }
    $sql .= ' ORDER BY ot.id_pengguna ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orangTua = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) { error_log($ex->getMessage()); http_response_code(500); exit('Data orang tua belum dapat dimuat.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Data Orang Tua | Madani Qur'an</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="../../assets/css/admin.css">
<style>
.admin-ortu .success-message{padding:14px;border:1px solid #24752D;background:#E8EFE3;color:#194B23;margin-bottom:16px}
.admin-ortu .intro{margin-bottom:22px;color:#454545}
.admin-ortu .count{font-size:16px;color:#596358;margin-top:5px}
.admin-ortu .filters{display:flex;flex-wrap:wrap;align-items:end;gap:12px;margin:20px 0}
.admin-ortu .field{display:flex;flex-direction:column;gap:5px;min-width:0}
.admin-ortu .search-field{flex:1 1 220px}
.admin-ortu label{font-weight:600;font-size:16px}
.admin-ortu input,.admin-ortu select{width:100%;min-height:48px;border:1px solid #849282;border-radius:4px;padding:8px 12px;background:white;font-size:17px;color:#242424}
.admin-ortu .action{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:8px 16px;border:1px solid #24752D;border-radius:4px;background:#24752D;color:white;font-size:16px;font-weight:600;cursor:pointer}
.admin-ortu .reset{background:white;color:#194B23}
.admin-ortu button:disabled{background:#F4F6F2;color:#596358;border-color:#DDE3DA;cursor:not-allowed}
.admin-ortu .table-wrap{overflow-x:auto;border:1px solid #DDE3DA;border-radius:4px}
.admin-ortu table{width:100%;border-collapse:collapse;min-width:1000px;font-size:16px;text-align:left}
.admin-ortu th,.admin-ortu td{padding:14px 12px;border-bottom:1px solid #DDE3DA;vertical-align:top;overflow-wrap:anywhere}
.admin-ortu th{background:#E8EFE3;color:#194B23;font-weight:700}
.admin-ortu tbody tr:nth-child(even){background:#F8FAF7}
.admin-ortu .sub{display:block;color:#596358;font-size:15px}
.admin-ortu .row-actions{display:flex;gap:8px;flex-wrap:wrap}
.admin-ortu .row-actions button{font-size:15px;padding:6px 10px;min-height:44px;border:1px solid #DDE3DA;border-radius:4px}
.admin-ortu .edit-link{display:inline-flex;align-items:center;min-height:44px;padding:6px 10px;border:1px solid #24752D;border-radius:4px;color:#194B23;font-weight:600}.admin-ortu .empty{padding:24px;text-align:center;color:#596358}
@media(max-width:768px){.admin-ortu .filters .field{flex:1 1 100%}.admin-ortu .table-wrap{border:0;overflow:visible}.admin-ortu table,.admin-ortu tbody,.admin-ortu tr,.admin-ortu td{display:block;min-width:0;width:100%}.admin-ortu thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}.admin-ortu tbody tr{border:1px solid #DDE3DA;margin-bottom:12px;border-radius:4px;padding:8px 12px}.admin-ortu td{padding:9px 0;display:grid;grid-template-columns:minmax(85px, 36%) minmax(0,1fr);gap:8px}.admin-ortu td::before{content:attr(data-label);font-weight:600;color:#194B23}.admin-ortu td:last-child{border-bottom:0}}

.admin-ortu .protected{font-size:14px;color:#596358;display:block}
.admin-ortu .delete-btn{background:white;color:#B42318;border-color:#B42318!important;cursor:pointer;font-weight:600}.admin-ortu dialog{width:min(480px,92vw);max-height:90vh;overflow:auto;margin:auto;padding:24px;border:1px solid #DDE3DA;border-radius:8px;color:#242424}.admin-ortu dialog::backdrop{background:rgba(0,0,0,.5)}.admin-ortu dialog p{margin:12px 0}.admin-ortu dialog dd{margin:0 0 10px;overflow-wrap:anywhere}.admin-ortu dialog dt{font-weight:600}.admin-ortu .dialog-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap}.admin-ortu .dialog-actions button{min-height:48px;padding:10px 16px;border:1px solid #B42318;border-radius:4px;cursor:pointer}.admin-ortu .confirm-delete{background:#B42318;color:white}
</style>
</head>
<body class="admin-page"><div class="admin-layout">
<?php require __DIR__ . '/../../includes/admin-sidebar.php'; ?>
<div class="admin-main-area">
<?php require __DIR__ . '/../../includes/admin-header.php'; ?>
<main class="admin-content admin-ortu">
<p class="intro">Kelola identitas dan akun orang tua siswa SDIT Madani.</p>
<?php if ($flash): ?><p class="success-message" role="status"><?= ortuEscape($flash) ?></p><?php endif; ?>
<section class="admin-content-panel">
<div class="admin-panel-heading"><div><h2>Daftar Orang Tua</h2><p class="count"><?= count($orangTua) ?> orang tua ditampilkan</p></div><a class="action" href="create.php">+ Tambah Orang Tua</a></div>
<form class="filters" method="get" action="index.php">
<div class="field search-field"><label for="cari">Pencarian orang tua</label><input id="cari" name="cari" maxlength="100" placeholder="Cari nama, telepon, alamat, username..." value="<?= ortuEscape($cari) ?>"></div>
<button class="action" type="submit">Cari</button><a class="action reset" href="index.php">Reset</a>
</form>
<?php if (!$orangTua): ?><p class="empty">Tidak ada orang tua yang sesuai dengan pencarian.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><?php foreach(['No.','Nama Orang Tua','Nomor Telepon','Alamat','Username','Jumlah Anak','Aksi'] as $label): ?><th scope="col"><?= ortuEscape($label) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach($orangTua as $i=>$row): ?><tr>
<td data-label="No."><span><?= $i+1 ?></span></td>
<td data-label="Nama Orang Tua"><strong><?= ortuEscape($row['nama_lengkap']) ?></strong></td>
<td data-label="Nomor Telepon"><span><?= ortuEscape($row['no_telepon']) ?></span></td>
<td data-label="Alamat"><span><?= ortuEscape($row['alamat']) ?></span></td>
<td data-label="Username"><span><?= ortuEscape($row['username']) ?></span></td>
<td data-label="Jumlah Anak"><span><?= (int)$row['jumlah_anak'] ?></span></td>
<td data-label="Aksi"><div class="row-actions"><a class="edit-link" href="edit.php?id=<?= (int)$row['id_pengguna'] ?>">Edit</a><?php if ((int)$row['jumlah_anak'] > 0): ?><button type="button" disabled>Hapus</button><span class="protected">Memiliki anak terdaftar</span><?php else: ?><form method="post" action="delete.php" class="ortu-delete-form" data-nama="<?= ortuEscape($row['nama_lengkap']) ?>" data-username="<?= ortuEscape($row['username']) ?>" data-telepon="<?= ortuEscape($row['no_telepon']) ?>" data-alamat="<?= ortuEscape($row['alamat']) ?>"><input type="hidden" name="csrf_token" value="<?= ortuEscape($_SESSION['csrf_token']) ?>"><input type="hidden" name="id_pengguna" value="<?= (int)$row['id_pengguna'] ?>"><button type="submit" class="delete-btn">Hapus</button></form><?php endif; ?></div></td>
</tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section><dialog id="ortuDeleteDialog" aria-labelledby="ortuDeleteTitle"><h2 id="ortuDeleteTitle">Hapus Data Orang Tua?</h2><p>Pastikan data berikut benar.</p><dl><dt>Nama lengkap</dt><dd id="delNama"></dd><dt>Username</dt><dd id="delUsername"></dd><dt>Nomor telepon</dt><dd id="delTelepon"></dd><dt>Alamat</dt><dd id="delAlamat"></dd><dt>Jumlah anak</dt><dd>0 siswa</dd></dl><p>Data orang tua beserta akun login akan dihapus permanen.</p><div class="dialog-actions"><button type="button" id="cancelDelete" autofocus>Batal</button><button type="button" id="confirmDelete" class="confirm-delete">Ya, Hapus Data</button></div></dialog></main><footer class="admin-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer>
</div></div><script>
(()=>{const dialog=document.getElementById('ortuDeleteDialog');let pending=null,approved=false;const confirmBtn=document.getElementById('confirmDelete');document.querySelectorAll('.ortu-delete-form').forEach(form=>form.addEventListener('submit',e=>{if(approved&&pending===form)return;e.preventDefault();if(typeof dialog.showModal!=='function'){if(window.confirm('Hapus data dan akun '+form.dataset.nama+' secara permanen?')){pending=form;approved=true;form.requestSubmit();}return;}pending=form;for(const [id,key] of [['delNama','nama'],['delUsername','username'],['delTelepon','telepon'],['delAlamat','alamat']])document.getElementById(id).textContent=form.dataset[key];dialog.showModal();}));document.getElementById('cancelDelete').addEventListener('click',()=>dialog.close());dialog.addEventListener('close',()=>{if(!approved){pending?.querySelector('button')?.focus();pending=null;}});confirmBtn.addEventListener('click',()=>{if(!pending||approved)return;approved=true;confirmBtn.disabled=true;pending.requestSubmit();});})();
</script></body></html>
