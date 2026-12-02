<?php

// ========================================
// 1. PERLINDUNGAN AKSES HALAMAN
// ========================================

require_once __DIR__ . '/../auth/guard.php';

requireRole(['guru']);

require_once __DIR__ . '/../config/db.php';

$id_guru = (int) $_SESSION['id_pengguna'];


// ========================================
// 2. KONFIGURASI HALAMAN
// ========================================

$pageTitle = 'Progress Qiroati';
$activeMenu = 'progress';

$namaGuru = $_SESSION['nama_lengkap'] ?? 'Guru';


// ========================================
// 3. MENGAMBIL DATA PROGRESS QIROATI
// ========================================

$sql = "
    SELECT
        p.*,
        s.nama_siswa

    FROM progress_qiroati p

    JOIN siswa s
        ON p.id_siswa = s.id_siswa

    JOIN kelompok_qiroati k
        ON s.id_kelompok = k.id_kelompok

    WHERE p.id_guru = :id_pencatat
        AND k.id_guru = :id_penugasan

    ORDER BY
        p.tanggal DESC,
        p.no_sesi_progress DESC,
        p.id_siswa ASC
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'id_pencatat' => $id_guru,
    'id_penugasan' => $id_guru
]);

$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$jumlah_progress = count($data);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Progress Qiroati | Madani Qur'an</title>

    <link rel="stylesheet"
          href="../assets/css/style.css?v=24">

</head>

<body class="guru-page">

    <div class="guru-layout">

        <!-- SIDEBAR -->

        <?php require __DIR__ . '/../includes/guru-sidebar.php'; ?>


        <div class="guru-main-area">

            <!-- HEADER -->

            <?php require __DIR__ . '/../includes/guru-header.php'; ?>


            <main class="guru-content progress-list-page">

                <!-- JUDUL HALAMAN -->

                <section class="guru-welcome">

                    <h2>Progress Qiroati</h2>

                    <p>
                        Kelola catatan perkembangan bacaan
                        Qiroati siswa bimbingan Anda.
                    </p>

                </section>


                <!-- PANEL DAFTAR PROGRESS -->

                <section class="guru-content-panel">

                    <div class="guru-panel-heading">

                        <h2>Daftar Progress Qiroati</h2>

                        <a href="create.php"
                           class="progress-btn-primary">

                            + Tambah Progress

                        </a>

                    </div>

                    <p class="progress-total">
                        Total: <?= $jumlah_progress ?> catatan progress
                    </p>


                    <?php if (empty($data)): ?>

                        <!-- KONDISI DATA KOSONG -->

                        <div class="guru-empty-state">

                            <p>
                                Belum ada catatan Progress Qiroati.
                                Silakan tambahkan progress siswa.
                            </p>

                        </div>

                    <?php else: ?>

                        <!-- TABEL PROGRESS -->

                        <div class="guru-table-wrapper progress-responsive-wrapper"
                             tabindex="0"
                             role="region"
                             aria-label="Tabel Progress Qiroati">

                            <table class="guru-data-table progress-data-table progress-responsive-table" role="table">

                                <thead role="rowgroup">

                                    <tr role="row">
                                        <th scope="col" role="columnheader">Nama Siswa</th>
                                        <th scope="col" role="columnheader">Sesi</th>
                                        <th scope="col" role="columnheader">Tanggal</th>
                                        <th scope="col" role="columnheader">Halaman</th>
                                        <th scope="col" role="columnheader">Status</th>
                                        <th scope="col" role="columnheader">Catatan</th>
                                        <th scope="col" role="columnheader">Aksi</th>
                                    </tr>

                                </thead>

                                <tbody role="rowgroup">

                                    <?php foreach ($data as $row): ?>

                                        <tr role="row">

                                            <!-- NAMA SISWA -->

                                            <td role="cell" class="progress-card-name">
                                                <span class="progress-cell-label">Nama Siswa</span>

                                                <span><?= htmlspecialchars(
                                                    $row['nama_siswa'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?></span>
                                            </td>


                                            <!-- NOMOR SESI -->

                                            <td role="cell">
                                                <span class="progress-cell-label">Nomor Sesi</span>

                                                <span><?= (int) $row['no_sesi_progress'] ?></span>
                                            </td>


                                            <!-- TANGGAL -->

                                            <td role="cell">
                                                <span class="progress-cell-label">Tanggal</span>

                                                <span><?= date(
                                                    'd/m/Y',
                                                    strtotime($row['tanggal'])
                                                ) ?></span>
                                            </td>


                                            <!-- HALAMAN -->

                                            <td role="cell">
                                                <span class="progress-cell-label">Halaman</span>

                                                <span><?= (int) $row['halaman'] ?></span>
                                            </td>


                                            <!-- STATUS -->

                                            <td role="cell" class="progress-card-status">
                                                <span class="progress-cell-label">Status</span>


                                                <span class="guru-status <?=
                                                    $row['status'] === 'lancar'
                                                        ? 'status-lancar'
                                                        : (
                                                            $row['status'] === 'mengulang'
                                                                ? 'status-mengulang'
                                                                : 'status-lain'
                                                        )
                                                ?>">

                                                    <?= htmlspecialchars(
                                                        ucfirst($row['status']),
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>

                                                </span>

                                            </td>


                                            <!-- CATATAN -->

                                            <td role="cell" class="progress-note">
                                                <span class="progress-cell-label">Catatan</span>


                                                <span><?= htmlspecialchars(
                                                    (string) ($row['catatan'] ?? '—'),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?></span>

                                            </td>


                                            <!-- AKSI -->

                                            <td role="cell" class="progress-card-actions">

                                                <div class="progress-actions">

                                                    <!-- TOMBOL EDIT -->

                                                    <a class="progress-btn-edit"
                                                       href="edit.php?id_siswa=<?= urlencode((string) $row['id_siswa']) ?>&amp;no_sesi_progress=<?= urlencode((string) $row['no_sesi_progress']) ?>">

                                                        Edit

                                                    </a>


                                                    <!-- FORM HAPUS -->

                                                    <form
                                                        action="delete.php"
                                                        method="POST"
                                                        class="progress-delete-form"

                                                        data-nama-siswa="<?= htmlspecialchars(
                                                            $row['nama_siswa'],
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ) ?>"

                                                        data-sesi="<?= (int) $row['no_sesi_progress'] ?>"

                                                        data-tanggal="<?= date(
                                                            'd/m/Y',
                                                            strtotime($row['tanggal'])
                                                        ) ?>"

                                                        data-halaman="<?= (int) $row['halaman'] ?>"

                                                        data-status="<?= htmlspecialchars(
                                                            ucfirst($row['status']),
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ) ?>">

                                                        <!-- TOKEN CSRF -->

                                                        <input type="hidden"
                                                               name="csrf_token"
                                                               value="<?= htmlspecialchars(
                                                                   $_SESSION['csrf_token'],
                                                                   ENT_QUOTES,
                                                                   'UTF-8'
                                                               ) ?>">


                                                        <!-- ID SISWA -->

                                                        <input type="hidden"
                                                               name="id_siswa"
                                                               value="<?= (int) $row['id_siswa'] ?>">


                                                        <!-- NOMOR SESI -->

                                                        <input type="hidden"
                                                               name="no_sesi_progress"
                                                               value="<?= (int) $row['no_sesi_progress'] ?>">


                                                        <!-- TOMBOL BUKA MODAL -->

                                                        <button type="button"
                                                                class="progress-btn-delete progress-open-delete"
                                                                aria-haspopup="dialog">

                                                            Hapus

                                                        </button>

                                                    </form>

                                                </div>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php endif; ?>


                    <!-- INFORMASI BAWAH TABEL -->

                    <div class="guru-table-footer">

                        <p>
                            Menampilkan <?= $jumlah_progress ?>
                            catatan progress.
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


    <!-- ========================================
         MODAL KONFIRMASI PENGHAPUSAN
    ========================================= -->

    <dialog id="progressDeleteModal"
            class="progress-delete-modal"
            aria-labelledby="deleteModalTitle"
            aria-describedby="deleteModalDescription">

        <div class="progress-modal-content">

            <!-- IKON -->

            <div class="progress-modal-icon"
                 aria-hidden="true">

                <svg width="28"
                     height="28"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2"
                     stroke-linecap="round"
                     stroke-linejoin="round">

                    <path d="M3 6h18"/>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                    <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    <path d="M10 11v6"/>
                    <path d="M14 11v6"/>

                </svg>

            </div>


            <!-- JUDUL MODAL -->

            <h2 id="deleteModalTitle">

                Hapus Progress Qiroati?

            </h2>

            <p id="deleteModalDescription">

                Apakah Anda yakin ingin menghapus
                catatan pembelajaran berikut?

            </p>


            <!-- DETAIL DATA -->

            <dl class="progress-delete-details">

                <div>
                    <dt>Nama Siswa</dt>
                    <dd id="deleteNamaSiswa">—</dd>
                </div>

                <div>
                    <dt>Nomor Sesi</dt>
                    <dd id="deleteSesi">—</dd>
                </div>

                <div>
                    <dt>Tanggal</dt>
                    <dd id="deleteTanggal">—</dd>
                </div>

                <div>
                    <dt>Halaman</dt>
                    <dd id="deleteHalaman">—</dd>
                </div>

                <div>
                    <dt>Status</dt>
                    <dd id="deleteStatus">—</dd>
                </div>

            </dl>


            <!-- PERINGATAN -->

            <div class="progress-delete-warning">

                <strong>Perhatian!</strong>

                <p>
                    Data yang telah dihapus tidak dapat
                    dikembalikan melalui portal.
                </p>

            </div>


            <!-- TOMBOL AKSI MODAL -->

            <div class="progress-modal-actions">

                <button type="button"
                        id="cancelDeleteProgress"
                        class="progress-btn-secondary"
                        autofocus>

                    Batal

                </button>

                <button type="button"
                        id="confirmDeleteProgress"
                        class="progress-btn-danger">

                    Hapus Data

                </button>

            </div>

        </div>

    </dialog>


    <!-- JAVASCRIPT -->

    <script src="../assets/js/main.js?v=2"></script>

</body>

</html>