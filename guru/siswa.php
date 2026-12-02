
<?php

// ========================================
// 1. PERLINDUNGAN AKSES
// ========================================

require_once __DIR__ . '/../auth/guard.php';

requireRole(['guru']);

require_once __DIR__ . '/../config/db.php';


// ========================================
// 2. KONFIGURASI HALAMAN
// ========================================

$pageTitle = 'Data Siswa';
$activeMenu = 'siswa';

$id_guru = (int) $_SESSION['id_pengguna'];


// ========================================
// 3. MENGAMBIL DATA SISWA
// ========================================

$stmt = $pdo->prepare("
    SELECT
        s.id_siswa,
        s.nama_siswa,
        s.kelas,
        k.nama_kelompok,
        k.tingkat_jilid

    FROM siswa s

    JOIN kelompok_qiroati k
        ON s.id_kelompok = k.id_kelompok

    WHERE k.id_guru = :id_guru

    ORDER BY
        s.nama_siswa ASC,
        s.id_siswa ASC
");

$stmt->execute([
    'id_guru' => $id_guru
]);

$daftar_siswa = $stmt->fetchAll(PDO::FETCH_ASSOC);

$jumlah_siswa = count($daftar_siswa);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Data Siswa | Madani Qur'an</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

</head>

<body class="guru-page">

    <div class="guru-layout">

        <!-- SIDEBAR -->

        <?php require __DIR__ . '/../includes/guru-sidebar.php'; ?>


        <div class="guru-main-area">

            <!-- HEADER -->

            <?php require __DIR__ . '/../includes/guru-header.php'; ?>


            <main class="guru-content">

                <!-- INFORMASI HALAMAN -->

                <section class="guru-welcome">

                    <h2>Data Siswa Bimbingan</h2>

                    <p>
                        Daftar siswa yang berada dalam
                        penugasan Anda.
                    </p>

                </section>


                <!-- TABEL DATA SISWA -->

                <section class="guru-content-panel">

                    <div class="guru-panel-heading">

                        <h2>Daftar Siswa</h2>

                        <p>
                            Total: <?= $jumlah_siswa ?> siswa
                        </p>

                    </div>


                    <?php if (empty($daftar_siswa)): ?>

                        <div class="guru-empty-state">

                            <p>
                                Belum ada siswa dalam
                                penugasan Anda.
                            </p>

                        </div>

                    <?php else: ?>

                        <div class="guru-table-wrapper"
                             tabindex="0"
                             role="region"
                             aria-label="Tabel daftar siswa">

                            <table class="guru-data-table">

                                <thead>

                                    <tr>
                                        <th scope="col">No.</th>
                                        <th scope="col">Nama Siswa</th>
                                        <th scope="col">Kelas</th>
                                        <th scope="col">Kelompok</th>
                                        <th scope="col">Jilid Saat Ini</th>
                                    </tr>

                                </thead>

                                <tbody>

                                    <?php foreach ($daftar_siswa as $index => $siswa): ?>

                                        <tr>

                                            <td>
                                                <?= $index + 1 ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $siswa['nama_siswa'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $siswa['kelas'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $siswa['nama_kelompok'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $siswa['tingkat_jilid'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php endif; ?>


                    <div class="guru-table-footer">

                        <p>
                            Menampilkan <?= $jumlah_siswa ?> siswa.
                        </p>

                    </div>

                </section>

            </main>


            <!-- FOOTER -->

            <footer class="guru-footer">

                <p>
                    &copy; <?= date('Y') ?> SDIT Madani.
                    Sistem Monitoring Qiroati &amp; Tahfidz.
                </p>

            </footer>

        </div>

    </div>

    <script src="../assets/js/main.js"></script>

</body>

</html>
