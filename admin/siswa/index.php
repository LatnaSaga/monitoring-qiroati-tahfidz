<?php
require_once __DIR__ . '/../../auth/guard.php';
requireRole(['admin']);
require_once __DIR__ . '/../../config/db.php';
$pageTitle = 'Data Siswa';
$activeMenu = 'siswa';
function siswaEscape($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$flash = $_SESSION['siswa_delete_flash'] ?? null; unset($_SESSION['siswa_delete_flash']);
$cari = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$kelas = isset($_GET['kelas']) && is_string($_GET['kelas']) ? trim($_GET['kelas']) : '';
if (strlen($cari) > 400 || strlen($kelas) > 80) { http_response_code(400); exit('Filter terlalu panjang.'); }
try {
    $daftarKelas = $pdo->query('SELECT DISTINCT kelas FROM siswa ORDER BY kelas')->fetchAll(PDO::FETCH_COLUMN);
    $sql = 'SELECT s.id_siswa, s.nama_siswa, s.kelas, p_ot.nama_lengkap AS nama_orang_tua,
        k.nama_kelompok, k.tingkat_jilid, p_guru.nama_lengkap AS nama_guru, (EXISTS(SELECT 1 FROM progress_qiroati p WHERE p.id_siswa=s.id_siswa) OR EXISTS(SELECT 1 FROM setoran_tahfidz t WHERE t.id_siswa=s.id_siswa) OR EXISTS(SELECT 1 FROM ujian_jilid u WHERE u.id_siswa=s.id_siswa)) AS punya_riwayat
        FROM siswa s JOIN orang_tua ot ON s.id_orang_tua = ot.id_pengguna
        JOIN pengguna p_ot ON ot.id_pengguna = p_ot.id_pengguna
        JOIN kelompok_qiroati k ON s.id_kelompok = k.id_kelompok
        JOIN guru g ON k.id_guru = g.id_pengguna
        JOIN pengguna p_guru ON g.id_pengguna = p_guru.id_pengguna WHERE 1=1';
    $params = [];
    if ($cari !== '') {
        $sql .= " AND s.nama_siswa LIKE :cari ESCAPE '!'";
        $params['cari'] = '%' . strtr($cari, ['!'=>'!!','%'=>'!%','_'=>'!_']) . '%';
    }
    if ($kelas !== '') { $sql .= ' AND s.kelas = :kelas'; $params['kelas'] = $kelas; }
    $sql .= ' ORDER BY s.id_siswa ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $siswa = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) { error_log($ex->getMessage()); http_response_code(500); exit('Data siswa belum dapat dimuat.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Data Siswa | Madani Qur'an</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<link rel="stylesheet" href="../../assets/css/admin.css">
<style>
.admin-siswa .intro{margin-bottom:22px;color:#454545}
.admin-siswa .count{font-size:16px;color:#596358;margin-top:5px}
.admin-siswa .filters{display:flex;flex-wrap:wrap;align-items:end;gap:12px;margin:20px 0}
.admin-siswa .field{display:flex;flex-direction:column;gap:5px;min-width:0}
.admin-siswa .search-field{flex:1 1 220px}
.admin-siswa label{font-weight:600;font-size:16px}
.admin-siswa input,.admin-siswa select{width:100%;min-height:48px;border:1px solid #849282;border-radius:4px;padding:8px 12px;background:white;font-size:17px;color:#242424}
.admin-siswa .action{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:8px 16px;border:1px solid #24752D;border-radius:4px;background:#24752D;color:white;font-size:16px;font-weight:600;cursor:pointer}
.admin-siswa .reset{background:white;color:#194B23}
.admin-siswa button:disabled{background:#F4F6F2;color:#596358;border-color:#DDE3DA;cursor:not-allowed}
.admin-siswa .table-wrap{overflow-x:auto;border:1px solid #DDE3DA;border-radius:4px}
.admin-siswa table{width:100%;border-collapse:collapse;min-width:850px;font-size:16px;text-align:left}
.admin-siswa th,.admin-siswa td{padding:14px 12px;border-bottom:1px solid #DDE3DA;vertical-align:top;overflow-wrap:anywhere}
.admin-siswa th{background:#E8EFE3;color:#194B23;font-weight:700}
.admin-siswa tbody tr:nth-child(even){background:#F8FAF7}
.admin-siswa .sub{display:block;color:#596358;font-size:15px}
.admin-siswa .row-actions{display:flex;gap:8px;flex-wrap:wrap}
.admin-siswa .row-actions button{font-size:15px;padding:6px 10px;min-height:44px;border:1px solid #DDE3DA;border-radius:4px}
.admin-siswa .edit-link{display:inline-flex;align-items:center;min-height:44px;padding:6px 10px;border:1px solid #24752D;border-radius:4px;color:#194B23;font-weight:600}.admin-siswa .empty{padding:24px;text-align:center;color:#596358}
@media(max-width:768px){.admin-siswa .filters .field{flex:1 1 100%}.admin-siswa .table-wrap{border:0;overflow:visible}.admin-siswa table,.admin-siswa tbody,.admin-siswa tr,.admin-siswa td{display:block;min-width:0;width:100%}.admin-siswa thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}.admin-siswa tbody tr{border:1px solid #DDE3DA;margin-bottom:12px;border-radius:4px;padding:8px 12px}.admin-siswa td{padding:9px 0;display:grid;grid-template-columns:minmax(85px, 36%) minmax(0,1fr);gap:8px}.admin-siswa td::before{content:attr(data-label);font-weight:600;color:#194B23}.admin-siswa td:last-child{border-bottom:0}}
.admin-siswa .delete-btn{color:#a12626;background:white;border-color:#a12626!important;cursor:pointer}.admin-siswa .notice{padding:14px;border:1px solid #849282;background:#f4f6f2;margin-bottom:16px}.admin-siswa dialog{position:fixed;inset:0;margin:auto;width:calc(100% - 32px);max-width:520px;max-height:90vh;overflow:auto;padding:24px;border:1px solid #DDE3DA;border-radius:6px;background:white;color:#242424}.admin-siswa dialog:not([open]){display:none}.admin-siswa dialog::backdrop{background:#0008}.admin-siswa dialog p{margin:14px 0}.admin-siswa dialog .row-actions{justify-content:flex-end}.admin-siswa dialog .danger{background:#a12626;color:white;border-color:#a12626}.admin-siswa .protected{font-size:14px;color:#596358;display:block}
</style>
</head>
<body class="admin-page"><div class="admin-layout">
<?php require __DIR__ . '/../../includes/admin-sidebar.php'; ?>
<div class="admin-main-area">
<?php require __DIR__ . '/../../includes/admin-header.php'; ?>
<main class="admin-content admin-siswa">
<p class="intro">Kelola identitas siswa, kelas, orang tua, dan penempatan kelompok Qiroati.</p>
<?php if ($flash): ?><p class="notice" role="status"><?= siswaEscape($flash) ?></p><?php endif; ?>
<section class="admin-content-panel">
<div class="admin-panel-heading"><div><h2>Daftar Siswa</h2><p class="count"><?= count($siswa) ?> siswa ditampilkan</p></div><a class="action" href="create.php">+ Tambah Siswa</a></div>
<form class="filters" method="get" action="index.php">
<div class="field search-field"><label for="cari">Nama siswa</label><input id="cari" name="cari" maxlength="100" placeholder="Cari nama siswa..." value="<?= siswaEscape($cari) ?>"></div>
<div class="field"><label for="kelas">Kelas</label><select id="kelas" name="kelas"><option value="">Semua kelas</option><?php if ($kelas !== '' && !in_array($kelas,$daftarKelas,true)): ?><option selected value="<?= siswaEscape($kelas) ?>"><?= siswaEscape($kelas) ?></option><?php endif; ?><?php foreach($daftarKelas as $k): ?><option value="<?= siswaEscape($k) ?>" <?= $kelas === $k ? 'selected' : '' ?>><?= siswaEscape($k) ?></option><?php endforeach; ?></select></div>
<button class="action" type="submit">Cari</button><a class="action reset" href="index.php">Reset</a>
</form>
<?php if (!$siswa): ?><p class="empty">Tidak ada siswa yang sesuai dengan pencarian.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><?php foreach(['Nama Siswa','Kelas','Orang Tua','Kelompok / Jilid','Guru Pembimbing','Aksi'] as $label): ?><th scope="col"><?= $label ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach($siswa as $row): ?><tr>
<td data-label="Nama Siswa"><strong><?= siswaEscape($row['nama_siswa']) ?></strong></td>
<td data-label="Kelas"><span><?= siswaEscape($row['kelas']) ?></span></td>
<td data-label="Orang Tua"><span><?= siswaEscape($row['nama_orang_tua']) ?></span></td>
<td data-label="Kelompok / Jilid"><div><?= siswaEscape($row['nama_kelompok']) ?><span class="sub"><?= siswaEscape($row['tingkat_jilid']) ?></span></div></td>
<td data-label="Guru Pembimbing"><span><?= siswaEscape($row['nama_guru']) ?></span></td>
<td data-label="Aksi"><div class="row-actions"><a class="edit-link" href="edit.php?id_siswa=<?= siswaEscape($row['id_siswa']) ?>">Edit</a><?php if ($row['punya_riwayat']): ?><button type="button" disabled title="Siswa memiliki riwayat pembelajaran">Hapus</button><span class="protected">Memiliki riwayat</span><?php else: ?><form method="post" action="delete.php" class="delete-form" data-nama="<?= siswaEscape($row['nama_siswa']) ?>" data-kelas="<?= siswaEscape($row['kelas']) ?>"><input type="hidden" name="csrf_token" value="<?= siswaEscape($_SESSION['csrf_token']) ?>"><input type="hidden" name="id_siswa" value="<?= (int)$row['id_siswa'] ?>"><button type="button" class="delete-btn">Hapus</button></form><?php endif; ?></div></td>
</tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section><dialog id="deleteSiswaDialog" aria-labelledby="deleteSiswaTitle"><h2 id="deleteSiswaTitle">Hapus Data Siswa?</h2><p id="deleteSiswaDetail"></p><p>Data siswa akan dihapus permanen. Siswa yang memiliki riwayat pembelajaran tidak dapat dihapus.</p><div class="row-actions"><button type="button" class="action reset" id="cancelSiswa">Batal</button><button type="button" class="action danger" id="confirmSiswa">Ya, Hapus</button></div></dialog></main><footer class="admin-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer>
</div></div><script>(()=>{const dialog=document.getElementById('deleteSiswaDialog'),cancel=document.getElementById('cancelSiswa'),confirmButton=document.getElementById('confirmSiswa');let selected=null,trigger=null;document.querySelectorAll('.delete-form .delete-btn').forEach(btn=>btn.addEventListener('click',()=>{const form=btn.closest('form');if(typeof dialog.showModal!=='function'){if(window.confirm('Hapus siswa '+form.dataset.nama+'?'))form.requestSubmit();return;}selected=form;trigger=btn;document.getElementById('deleteSiswaDetail').textContent=form.dataset.nama+' — Kelas '+form.dataset.kelas;confirmButton.disabled=false;dialog.showModal();cancel.focus();}));cancel.addEventListener('click',()=>dialog.close());confirmButton.addEventListener('click',()=>{if(selected){confirmButton.disabled=true;selected.requestSubmit();}});dialog.addEventListener('close',()=>{if(trigger)trigger.focus();selected=null;trigger=null;});})();</script></body></html>
