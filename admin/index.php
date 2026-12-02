<?php
require_once __DIR__ . '/../auth/guard.php';
requireRole(['admin']);
$pageTitle = 'Dashboard Admin';
$activeMenu = 'dashboard';
$namaAdmin = $_SESSION['nama_lengkap'] ?? 'Admin';
require_once __DIR__ . '/../config/db.php';

// Statistik seluruh sekolah (query tetap, tanpa input pengguna).
try {
    $sekolah = $pdo->query("SELECT (SELECT COUNT(*) FROM siswa) AS siswa,
        (SELECT COUNT(*) FROM guru) AS guru,
        (SELECT COUNT(*) FROM orang_tua) AS orang_tua,
        (SELECT COUNT(*) FROM kelompok_qiroati) AS kelompok")->fetch(PDO::FETCH_ASSOC);
    $monitoring = $pdo->query("SELECT (SELECT COUNT(*) FROM progress_qiroati) AS progress,
        (SELECT COUNT(*) FROM setoran_tahfidz) AS setoran,
        (SELECT COUNT(*) FROM ujian_jilid) AS ujian,
        (SELECT COUNT(*) FROM target_hafalan) AS target")->fetch(PDO::FETCH_ASSOC);
    $akun = ['admin' => 0, 'guru' => 0, 'orang_tua' => 0];
    $totalAkun = 0;
    foreach ($pdo->query("SELECT peran, COUNT(*) AS jumlah FROM pengguna GROUP BY peran") as $row) {
        $akun[$row['peran']] = (int) $row['jumlah'];
        $totalAkun += (int) $row['jumlah'];
    }
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    http_response_code(500);
    exit('Statistik dashboard belum dapat dimuat.');
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | Madani Qur'an</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
    .admin-dashboard .admin-content-panel { margin-bottom: 22px; }
    .admin-dashboard .school-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); background:#F4F6F2; border-top:3px solid #24752D; margin-top:18px; }
    .admin-dashboard .school-summary > div { padding:18px; border-right:1px solid #DDE3DA; overflow-wrap:anywhere; }
    .admin-dashboard .school-summary > div:last-child { border-right:0; }
    .admin-dashboard .school-summary dt { font-size:17px; }
    .admin-dashboard .school-summary dd { font:700 32px var(--font-heading); color:#194B23; margin-bottom:6px; }
    .admin-dashboard .summary-table { width:100%; border-collapse:collapse; margin-top:16px; font-size:17px; }
    .admin-dashboard .summary-table th,.admin-dashboard .summary-table td { text-align:left; padding:12px 10px; border-bottom:1px solid #DDE3DA; overflow-wrap:anywhere; }
    .admin-dashboard .summary-table th { background:#F4F6F2; color:#194B23; }
    .admin-dashboard .summary-table th:last-child,.admin-dashboard .summary-table td:last-child { text-align:right; }
    @media(max-width:1000px){.admin-dashboard .school-summary{grid-template-columns:repeat(2,minmax(0,1fr));}.admin-dashboard .school-summary > div{border-bottom:1px solid #DDE3DA;}}
    @media(max-width:480px){.admin-dashboard .school-summary > div{padding:12px;}.admin-dashboard .summary-table th,.admin-dashboard .summary-table td{padding:10px 6px; font-size:16px;}}
    </style>
</head>
<body class="admin-page">
<div class="admin-layout">
    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <div class="admin-main-area">
        <?php require __DIR__ . '/../includes/admin-header.php'; ?>
        <main class="admin-content admin-dashboard">
            <section class="admin-welcome">
                <h2>Selamat datang, <?= htmlspecialchars($namaAdmin, ENT_QUOTES, 'UTF-8') ?></h2>
                <p>Kelola data sekolah dan pantau perkembangan pembelajaran siswa.</p>
            </section>
            <section class="admin-content-panel">
                <div class="admin-panel-heading"><h2>Ringkasan Data Sekolah</h2></div>
                <dl class="school-summary">
                    <?php foreach (['siswa'=>'Siswa','guru'=>'Guru','orang_tua'=>'Orang Tua','kelompok'=>'Kelompok Qiroati'] as $key=>$label): ?>
                    <div><dt><?= $label ?></dt><dd><?= (int) $sekolah[$key] ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </section>
            <section class="admin-content-panel">
                <div class="admin-panel-heading"><h2>Monitoring Pembelajaran</h2></div>
                <table class="summary-table">
                    <thead><tr><th scope="col">Kegiatan</th><th scope="col">Jumlah catatan</th></tr></thead>
                    <tbody>
                    <?php foreach (['progress'=>'Progress Qiroati','setoran'=>'Setoran Tahfidz','ujian'=>'Ujian Jilid','target'=>'Target Hafalan'] as $key=>$label): ?>
                    <tr><td><?= $label ?></td><td><?= (int) $monitoring[$key] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
            <section class="admin-content-panel">
                <div class="admin-panel-heading"><h2>Manajemen Akun Pengguna</h2></div>
                <table class="summary-table">
                    <thead><tr><th scope="col">Hak akses</th><th scope="col">Jumlah akun</th></tr></thead>
                    <tbody>
                    <?php foreach ($akun as $role=>$jumlah): ?>
                    <tr><td><?= htmlspecialchars(ucwords(str_replace('_', ' ', $role)), ENT_QUOTES, 'UTF-8') ?></td><td><?= $jumlah ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr><th scope="row">Total akun</th><td><strong><?= $totalAkun ?></strong></td></tr></tfoot>
                </table>
            </section>
        </main>
        <footer class="admin-footer"><p>&copy; <?= date('Y') ?> SDIT Madani. Sistem Monitoring Qiroati &amp; Tahfidz.</p></footer>
    </div>
</div>
</body>
</html>
