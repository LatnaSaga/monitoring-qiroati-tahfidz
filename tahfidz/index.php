<?php

// ========================================
// 1. PERLINDUNGAN AKSES SURAT
// ========================================

require_once __DIR__ . '/../auth/guard.php';

requireRole(['guru']);

require_once __DIR__ . '/../config/db.php';

$id_guru = (int) $_SESSION['id_pengguna'];


// ========================================
// 2. KONFIGURASI SURAT
// ========================================

$pageTitle = 'Setoran Tahfidz';
$activeMenu = 'tahfidz';

$namaGuru = $_SESSION['nama_lengkap'] ?? 'Guru';


// ========================================
// 3. MENGAMBIL DATA SETORAN TAHFIDZ
// ========================================

$sql = "
    SELECT
        p.*,
        s.nama_siswa,
        th.target_surat,
        th.semester,
        su.nama_surat

    FROM setoran_tahfidz p

    JOIN siswa s
        ON p.id_siswa = s.id_siswa

    JOIN kelompok_qiroati k
        ON s.id_kelompok = k.id_kelompok

    JOIN target_hafalan th
        ON p.id_target = th.id_target

    JOIN surat su
        ON p.id_surat = su.id_surat

    WHERE p.id_guru = :id_pencatat
        AND k.id_guru = :id_penugasan

    ORDER BY
        p.tanggal DESC,
        p.no_sesi_tahfidz DESC,
        p.id_siswa ASC
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'id_pencatat' => $id_guru,
    'id_penugasan' => $id_guru
]);

$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$jumlah_setoran = count($data);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Setoran Tahfidz | Madani Qur'an</title>

    <link rel="stylesheet"
          href="../assets/css/style.css?v=24">

    <!-- Penyesuaian lokal: tidak mengubah CSS global Portal Guru. -->
    <style>
        .tahfidz-list-page .tahfidz-count {
            margin: 6px 0 0;
            color: #454545;
            font-size: 17px;
        }
        .tahfidz-list-page .tahfidz-hafalan strong,
        .tahfidz-list-page .tahfidz-hafalan small {
            display: block;
            overflow-wrap: anywhere;
        }
        .tahfidz-list-page .tahfidz-hafalan small {
            font-size: 16px;
            color: #454545;
        }
        @media (min-width: 769px) {
            .tahfidz-list-page .progress-data-table {
                min-width: 1050px;
            }
            .tahfidz-list-page .progress-card-actions {
                min-width: 170px;
            }
            .tahfidz-list-page .progress-actions {
                flex-wrap: nowrap;
                align-items: center;
            }
            .tahfidz-list-page .progress-actions form {
                margin: 0;
            }
            .tahfidz-list-page .tahfidz-hafalan {
                text-align: left;
            }
        }
    </style>

</head>

<body class="guru-page">

    <div class="guru-layout">

        <!-- SIDEBAR -->

        <?php require __DIR__ . '/../includes/guru-sidebar.php'; ?>


        <div class="guru-main-area">

            <!-- HEADER -->

            <?php require __DIR__ . '/../includes/guru-header.php'; ?>


            <main class="guru-content progress-list-page tahfidz-list-page">

                <!-- JUDUL HALAMAN -->

                <section class="guru-welcome">

                    <p>
                        Kelola catatan perkembangan hafalan
                        Al-Qur'an siswa bimbingan Anda.
                    </p>

                </section>


                <!-- PANEL DAFTAR SETORAN -->

                <section class="guru-content-panel">

                    <div class="guru-panel-heading">

                        <div>
                            <h2>Daftar Setoran</h2>
                            <p class="tahfidz-count"><?= $jumlah_setoran ?> catatan setoran</p>
                        </div>

                        <a href="create.php"
                           class="progress-btn-primary">

                            + Tambah Setoran

                        </a>

                    </div>

                    <?php if (empty($data)): ?>

                        <!-- KONDISI DATA KOSONG -->

                        <div class="guru-empty-state">

                            <p>
                                Belum ada catatan Setoran Tahfidz.
                                Silakan tambahkan setoran siswa.
                            </p>

                        </div>

                    <?php else: ?>

                        <!-- TABEL SETORAN -->

                        <div class="guru-table-wrapper progress-responsive-wrapper"
                             tabindex="0"
                             role="region"
                             aria-label="Tabel Setoran Tahfidz">

                            <table class="guru-data-table progress-data-table progress-responsive-table" role="table">

                                <thead role="rowgroup">

                                    <tr role="row">
                                        <th scope="col" role="columnheader">Nama Siswa</th>
                                        <th scope="col" role="columnheader">Sesi</th>
                                        <th scope="col" role="columnheader">Tanggal</th>
                                        <th scope="col" role="columnheader">Hafalan</th>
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

                                                <span><?= (int) $row['no_sesi_tahfidz'] ?></span>
                                            </td>


                                            <!-- TANGGAL -->

                                            <td role="cell">
                                                <span class="progress-cell-label">Tanggal</span>

                                                <span><?= date(
                                                    'd/m/Y',
                                                    strtotime($row['tanggal'])
                                                ) ?></span>
                                            </td>


                                            <!-- HAFALAN DAN TARGET -->

                                            <td role="cell" class="tahfidz-hafalan">
                                                <span class="progress-cell-label">Hafalan</span>
                                                <span>
                                                    <strong><?= htmlspecialchars(
                                                        $row['nama_surat'], ENT_QUOTES, 'UTF-8'
                                                    ) ?></strong>
                                                    <?php if ($row['nama_surat'] !== $row['target_surat']): ?>
                                                        <small>Target: <?= htmlspecialchars(
                                                            $row['target_surat'], ENT_QUOTES, 'UTF-8'
                                                        ) ?></small>
                                                    <?php endif; ?>
                                                    <small>Semester <?= (int) $row['semester'] ?></small>
                                                </span>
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
                                                       href="edit.php?id_siswa=<?= urlencode((string) $row['id_siswa']) ?>&amp;no_sesi_tahfidz=<?= urlencode((string) $row['no_sesi_tahfidz']) ?>">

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

                                                        data-sesi="<?= (int) $row['no_sesi_tahfidz'] ?>"

                                                        data-tanggal="<?= date(
                                                            'd/m/Y',
                                                            strtotime($row['tanggal'])
                                                        ) ?>"

                                                        data-halaman="<?= htmlspecialchars($row['nama_surat'], ENT_QUOTES, 'UTF-8') ?>"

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
                                                               name="no_sesi_tahfidz"
                                                               value="<?= (int) $row['no_sesi_tahfidz'] ?>">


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

                Hapus Setoran Tahfidz?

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
                    <dt>Surat</dt>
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

    <!-- Modal memakai kontrak data-halaman/deleteHalaman dari JS bersama; isinya nama surat. -->
    <script src="../assets/js/main.js?v=2"></script>

</body>

</html>