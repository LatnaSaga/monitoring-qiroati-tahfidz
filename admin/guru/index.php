<?php
require_once __DIR__ . '/../../auth/guard.php';
requireRole(['admin']);
require_once __DIR__ . '/../../config/db.php';
$pageTitle = 'Data Guru';
$activeMenu = 'guru';
function guruEscape($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$flash = $_SESSION['guru_delete_flash'] ?? '';
unset($_SESSION['guru_delete_flash']);
$cari = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
if (strlen($cari) > 400) { http_response_code(400); exit('Filter terlalu panjang.'); }
try {
    $sql = "SELECT g.id_pengguna, p.nama_lengkap, g.nip, g.spesialisasi, p.username,
        (SELECT COUNT(*) FROM kelompok_qiroati k WHERE k.id_guru=g.id_pengguna) AS jumlah_kelompok,
        (EXISTS(SELECT 1 FROM progress_qiroati q WHERE q.id_guru=g.id_pengguna)
         OR EXISTS(SELECT 1 FROM setoran_tahfidz t WHERE t.id_guru=g.id_pengguna)
         OR EXISTS(SELECT 1 FROM ujian_jilid u WHERE u.id_guru=g.id_pengguna)) AS punya_riwayat
        FROM guru g JOIN pengguna p ON p.id_pengguna=g.id_pengguna WHERE p.peran='guru'";
    $params = [];
    if ($cari !== '') {
        $sql .= " AND (p.nama_lengkap LIKE :nama ESCAPE '!' OR g.nip LIKE :nip ESCAPE '!' OR g.spesialisasi LIKE :spesialisasi ESCAPE '!' OR p.username LIKE :username ESCAPE '!')";
        $pattern = '%' . strtr($cari, ['!'=>'!!','%'=>'!%','_'=>'!_']) . '%';
        $params = array_fill_keys(['nama','nip','spesialisasi','username'], $pattern);
    }
    $sql .= ' ORDER BY g.id_pengguna ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $guru = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) { error_log($ex->getMessage()); http_response_code(500); exit('Data guru belum dapat dimuat.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Data Guru | Madani Qur'an</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="../../assets/css/admin.css">
<style>
.admin-guru .intro{margin-bottom:22px;color:#454545}
.admin-guru .count{font-size:16px;color:#596358;margin-top:5px}
.admin-guru .filters{display:flex;flex-wrap:wrap;align-items:end;gap:12px;margin:20px 0}
.admin-guru .field{display:flex;flex-direction:column;gap:5px;min-width:0}
.admin-guru .search-field{flex:1 1 220px}
.admin-guru label{font-weight:600;font-size:16px}
.admin-guru input,.admin-guru select{width:100%;min-height:48px;border:1px solid #849282;border-radius:4px;padding:8px 12px;background:white;font-size:17px;color:#242424}
.admin-guru .action{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:8px 16px;border:1px solid #24752D;border-radius:4px;background:#24752D;color:white;font-size:16px;font-weight:600;cursor:pointer}
.admin-guru .reset{background:white;color:#194B23}
.admin-guru button:disabled{background:#F4F6F2;color:#596358;border-color:#DDE3DA;cursor:not-allowed}
.admin-guru .table-wrap{overflow-x:auto;border:1px solid #DDE3DA;border-radius:4px}
.admin-guru table{width:100%;border-collapse:collapse;min-width:850px;font-size:16px;text-align:left}
.admin-guru th,.admin-guru td{padding:14px 12px;border-bottom:1px solid #DDE3DA;vertical-align:top;overflow-wrap:anywhere}
.admin-guru th{background:#E8EFE3;color:#194B23;font-weight:700}
.admin-guru tbody tr:nth-child(even){background:#F8FAF7}
.admin-guru .sub{display:block;color:#596358;font-size:15px}
.admin-guru .row-actions{display:flex;gap:8px;flex-wrap:wrap}
.admin-guru .row-actions button{font-size:15px;padding:6px 10px;min-height:44px;border:1px solid #DDE3DA;border-radius:4px}
.admin-guru .edit-link{display:inline-flex;align-items:center;min-height:44px;padding:6px 10px;border:1px solid #24752D;border-radius:4px;color:#194B23;font-weight:600}.admin-guru .empty{padding:24px;text-align:center;color:#596358}
@media(max-width:768px){.admin-guru .filters .field{flex:1 1 100%}.admin-guru .table-wrap{border:0;overflow:visible}.admin-guru table,.admin-guru tbody,.admin-guru tr,.admin-guru td{display:block;min-width:0;width:100%}.admin-guru thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}.admin-guru tbody tr{border:1px solid #DDE3DA;margin-bottom:12px;border-radius:4px;padding:8px 12px}.admin-guru td{padding:9px 0;display:grid;grid-template-columns:minmax(85px, 36%) minmax(0,1fr);gap:8px}.admin-guru td::before{content:attr(data-label);font-weight:600;color:#194B23}.admin-guru td:last-child{border-bottom:0}}

.admin-guru .protected{font-size:14px;color:#596358;display:block}
.admin-guru .delete-btn{background:#fff1f1;color:#a52218;cursor:pointer;font-weight:600}
.admin-guru .flash{padding:12px;background:#e8efe3;color:#194b23;margin-bottom:16px}
.admin-guru dialog{position:fixed;inset:0;margin:auto;width:calc(100% - 32px);max-width:540px;max-height:90vh;overflow:auto;border:1px solid #DDE3DA;border-radius:8px;padding:24px;color:#242424;background:white}
.admin-guru dialog:not([open]){display:none}.admin-guru dialog::backdrop{background:#0008}
.admin-guru dialog h2{font-size:24px;margin-bottom:12px}.admin-guru dialog p{margin:12px 0}.admin-guru dialog dl{background:#F4F6F2;padding:12px;overflow-wrap:anywhere}.admin-guru dialog dt{font-weight:600}.admin-guru dialog dd{margin:0 0 8px}.admin-guru .warning{color:#a52218}.admin-guru .confirm{background:#a52218;border-color:#a52218}
</style>
</head>
<body class="admin-page"><div class="admin-layout">
<?php require __DIR__ . '/../../includes/admin-sidebar.php'; ?>
<div class="admin-main-area">
<?php require __DIR__ . '/../../includes/admin-header.php'; ?>
<main class="admin-content admin-guru">
<p class="intro">Kelola identitas dan data tenaga pengajar Qiroati dan Tahfidz SDIT Madani.</p>
<?php if ($flash): ?><p class="flash" role="status"><?= guruEscape($flash) ?></p><?php endif; ?>
<section class="admin-content-panel">
<div class="admin-panel-heading"><div><h2>Daftar Guru</h2><p class="count"><?= count($guru) ?> guru ditampilkan</p></div><a class="action" href="create.php">+ Tambah Guru</a></div>
<form class="filters" method="get" action="index.php">
<div class="field search-field"><label for="cari">Pencarian guru</label><input id="cari" name="cari" maxlength="100" placeholder="Cari nama, NIP, spesialisasi, username..." value="<?= guruEscape($cari) ?>"></div>
<button class="action" type="submit">Cari</button><a class="action reset" href="index.php">Reset</a>
</form>
<?php if (!$guru): ?><p class="empty">Tidak ada guru yang sesuai dengan pencarian.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><?php foreach(['No.','Nama Guru','NIP','Spesialisasi','Username','Kelompok','Aksi'] as $label): ?><th scope="col"><?= guruEscape($label) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach($guru as $i=>$row): ?><tr>
<td data-label="No."><span><?= $i+1 ?></span></td>
<td data-label="Nama Guru"><strong><?= guruEscape($row['nama_lengkap']) ?></strong></td>
<td data-label="NIP"><span><?= guruEscape($row['nip']) ?></span></td>
<td data-label="Spesialisasi"><span><?= guruEscape($row['spesialisasi']) ?></span></td>
<td data-label="Username"><span><?= guruEscape($row['username']) ?></span></td>
<td data-label="Kelompok"><span><?= (int)$row['jumlah_kelompok'] ?></span></td>
<td data-label="Aksi"><div class="row-actions"><a class="edit-link" href="edit.php?id=<?= (int)$row['id_pengguna'] ?>">Edit</a><?php if ($row['jumlah_kelompok'] || $row['punya_riwayat']): ?><button type="button" disabled>Hapus</button><span class="protected">Memiliki penugasan atau riwayat</span><?php else: ?><form method="post" action="delete.php" class="guru-delete-form" data-nama="<?= guruEscape($row['nama_lengkap']) ?>" data-nip="<?= guruEscape($row['nip']) ?>" data-username="<?= guruEscape($row['username']) ?>" data-spesialisasi="<?= guruEscape($row['spesialisasi']) ?>"><input type="hidden" name="csrf_token" value="<?= guruEscape($_SESSION['csrf_token']) ?>"><input type="hidden" name="id_pengguna" value="<?= (int)$row['id_pengguna'] ?>"><button type="button" class="delete-btn">Hapus</button></form><?php endif; ?></div></td>
</tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<dialog id="guruDeleteDialog" aria-labelledby="guruDeleteTitle"><h2 id="guruDeleteTitle">Hapus Data Guru?</h2><p>Apakah Anda yakin ingin menghapus guru berikut?</p><dl><dt>Nama Guru</dt><dd id="delNama"></dd><dt>NIP</dt><dd id="delNip"></dd><dt>Username</dt><dd id="delUsername"></dd><dt>Spesialisasi</dt><dd id="delSpesialisasi"></dd></dl><p class="warning">Data guru beserta akun loginnya akan dihapus secara permanen.</p><div class="row-actions"><button type="button" class="action reset" id="delCancel">Batal</button><button type="button" class="action confirm" id="delConfirm">Ya, Hapus Guru</button></div></dialog>
<script>
(()=>{const dialog=document.getElementById('guruDeleteDialog'), cancel=document.getElementById('delCancel'), confirmButton=document.getElementById('delConfirm');let selected=null, trigger=null;
document.querySelectorAll('.guru-delete-form .delete-btn').forEach(button=>button.addEventListener('click',()=>{const form=button.closest('form');if(typeof dialog.showModal!=='function'){if(window.confirm('Hapus guru '+form.dataset.nama+' beserta akun loginnya?'))form.requestSubmit();return;}selected=form;trigger=button;for(const key of ['nama','nip','username','spesialisasi'])document.getElementById('del'+key[0].toUpperCase()+key.slice(1)).textContent=form.dataset[key];confirmButton.disabled=false;dialog.showModal();cancel.focus();}));cancel.addEventListener('click',()=>dialog.close());confirmButton.addEventListener('click',()=>{if(selected){confirmButton.disabled=true;selected.requestSubmit();}});dialog.addEventListener('close',()=>{if(trigger)trigger.focus();selected=null;trigger=null;});})();
</script></main><footer class="admin-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer>
</div></div></body></html>
