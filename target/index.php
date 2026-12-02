<?php
// 1. PERLINDUNGAN AKSES
require_once __DIR__ . '/../auth/guard.php';
requireRole(['guru']);
require_once __DIR__ . '/../config/db.php';

$id_guru = (int) $_SESSION['id_pengguna'];
$pageTitle = 'Target Hafalan';
$activeMenu = 'target';
$namaGuru = $_SESSION['nama_lengkap'] ?? 'Guru';

// 2. TARGET SESUAI KELAS SISWA DALAM PENUGASAN
$sql = "SELECT DISTINCT th.id_target, th.kelas, th.semester, th.target_surat
        FROM target_hafalan th
        JOIN siswa s ON th.kelas = s.kelas
        JOIN kelompok_qiroati k ON s.id_kelompok = k.id_kelompok
        WHERE k.id_guru = :id_guru
        ORDER BY th.kelas, th.semester, th.id_target";
$stmt = $pdo->prepare($sql);
$stmt->execute(['id_guru' => $id_guru]);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Target Hafalan | Madani Qur'an</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=24">
    <style>
        .target-list-page .target-count { margin: 6px 0 0; color: #454545; font-size: 17px; }
        .target-list-page .guru-data-table { min-width: 0; }
        .target-list-page .guru-data-table td:last-child { text-align: left; overflow-wrap: anywhere; }
        @media (max-width: 768px) {
            .target-list-page .guru-data-table { min-width: 0; }
        }
    </style>
</head>
<body class="guru-page">
<div class="guru-layout">
    <?php require __DIR__ . '/../includes/guru-sidebar.php'; ?>
    <div class="guru-main-area">
        <?php require __DIR__ . '/../includes/guru-header.php'; ?>
        <main class="guru-content progress-list-page target-list-page">
            <section class="guru-welcome">
                <p>Lihat target hafalan berdasarkan kelas siswa dalam penugasan Anda.</p>
            </section>
            <section class="guru-content-panel">
                <div class="guru-panel-heading">
                    <div>
                        <h2>Daftar Target Hafalan</h2>
                        <p class="target-count"><?= count($data) ?> target hafalan</p>
                    </div>
                </div>
                <?php if (empty($data)): ?>
                    <div class="guru-empty-state">
                        <p>Belum ada target hafalan untuk kelas siswa dalam penugasan Anda.</p>
                    </div>
                <?php else: ?>
                    <div class="guru-table-wrapper progress-responsive-wrapper" tabindex="0" role="region" aria-label="Tabel Target Hafalan">
                        <table class="guru-data-table progress-responsive-table" role="table">
                            <thead role="rowgroup">
                                <tr role="row">
                                    <th scope="col" role="columnheader">No.</th>
                                    <th scope="col" role="columnheader">Kelas</th>
                                    <th scope="col" role="columnheader">Semester</th>
                                    <th scope="col" role="columnheader">Target Surat</th>
                                </tr>
                            </thead>
                            <tbody role="rowgroup">
                                <?php foreach ($data as $i => $row): ?>
                                    <tr role="row">
                                        <td role="cell"><span class="progress-cell-label">No.</span><span><?= $i + 1 ?></span></td>
                                        <td role="cell"><span class="progress-cell-label">Kelas</span><span><?= htmlspecialchars($row['kelas'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td role="cell"><span class="progress-cell-label">Semester</span><span><?= (int) $row['semester'] ?></span></td>
                                        <td role="cell"><span class="progress-cell-label">Target Surat</span><strong><?= htmlspecialchars($row['target_surat'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </main>
        <footer class="guru-footer">&copy; <?= date('Y') ?> SDIT Madani</footer>
    </div>
</div>
</body>
</html>
