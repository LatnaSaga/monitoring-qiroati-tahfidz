<?php

// ========================================
// 1. PERLINDUNGAN AKSES UJIAN JILID
// ========================================

require_once __DIR__ . '/../auth/guard.php';

requireRole(['guru']);

require_once __DIR__ . '/../config/db.php';

$id_guru = (int) $_SESSION['id_pengguna'];


// ========================================
// 2. KONFIGURASI UJIAN JILID
// ========================================

$pageTitle = 'Ujian Jilid';
$activeMenu = 'ujian';

$namaGuru = $_SESSION['nama_lengkap'] ?? 'Guru';


// ========================================
// 3. MENGAMBIL DATA UJIAN JILID
// ========================================

$sql = "
    SELECT
        p.*,
        s.nama_siswa,
        s.kelas

    FROM ujian_jilid p

    JOIN siswa s ON p.id_siswa = s.id_siswa
    JOIN kelompok_qiroati k ON s.id_kelompok = k.id_kelompok

    WHERE p.id_guru = :id_pencatat
        AND k.id_guru = :id_penugasan

    ORDER BY
        p.tanggal_ujian DESC,
        p.no_sesi_ujian DESC,
        p.id_siswa ASC
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'id_pencatat' => $id_guru,
    'id_penugasan' => $id_guru
]);

$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$jumlah_ujian = count($data);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Ujian Jilid | Madani Qur'an</title>

    <link rel="stylesheet"
          href="../assets/css/style.css?v=24">

    <!-- Penyesuaian lokal: tidak mengubah CSS global Portal Guru. -->
    <style>
        .ujian-list-page a[aria-disabled="true"], .ujian-list-page button:disabled { opacity: .55; cursor: not-allowed; }
        .ujian-list-page .ujian-count {
            margin: 6px 0 0;
            color: #454545;
            font-size: 17px;
        }
        .ujian-list-page .ujian-jilid strong,
        .ujian-list-page .ujian-jilid small {
            display: block;
            overflow-wrap: anywhere;
        }
        .ujian-list-page .ujian-jilid small {
            font-size: 16px;
            color: #454545;
        }
        @media (min-width: 769px) {
            .ujian-list-page .progress-data-table {
                min-width: 1050px;
            }
            .ujian-list-page .progress-card-actions {
                min-width: 170px;
            }
            .ujian-list-page .progress-actions {
                flex-wrap: nowrap;
                align-items: center;
            }
            .ujian-list-page .progress-actions form {
                margin: 0;
            }
            .ujian-list-page .ujian-jilid {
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


            <main class="guru-content progress-list-page ujian-list-page">

                <!-- JUDUL HALAMAN -->

                <section class="guru-welcome">

                    <p>
                        Kelola hasil ujian jilid siswa bimbingan Anda.
                    </p>

                </section>


                <!-- PANEL DAFTAR UJIAN -->

                <section class="guru-content-panel">

                    <div class="guru-panel-heading">

                        <div>
                            <h2>Daftar Ujian</h2>
                            <p class="ujian-count"><?= $jumlah_ujian ?> catatan ujian</p>
                        </div>

                        <a href="create.php"
                           class="progress-btn-primary">

                            + Tambah Ujian

                        </a>

                    </div>

                    <?php if (empty($data)): ?>

                        <!-- KONDISI DATA KOSONG -->

                        <div class="guru-empty-state">

                            <p>
                                Belum ada catatan Ujian Jilid.
                                Silakan tambahkan hasil ujian siswa.
                            </p>

                        </div>

                    <?php else: ?>

                        <!-- TABEL UJIAN -->

                        <div class="guru-table-wrapper progress-responsive-wrapper"
                             tabindex="0"
                             role="region"
                             aria-label="Tabel Ujian Jilid">

                            <table class="guru-data-table progress-data-table progress-responsive-table" role="table">

                                <thead role="rowgroup">

                                    <tr role="row">
                                        <th scope="col" role="columnheader">Nama Siswa</th>
                                        <th scope="col" role="columnheader">Sesi</th>
                                        <th scope="col" role="columnheader">Tanggal</th>
                                        <th scope="col" role="columnheader">Jilid Diuji</th>
                                        <th scope="col" role="columnheader">Hasil</th>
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

                                                <span><?= (int) $row['no_sesi_ujian'] ?></span>
                                            </td>


                                            <!-- TANGGAL -->

                                            <td role="cell">
                                                <span class="progress-cell-label">Tanggal</span>

                                                <span><?= date(
                                                    'd/m/Y',
                                                    strtotime($row['tanggal_ujian'])
                                                ) ?></span>
                                            </td>


                                            <!-- JILID DIUJI -->
                                            <td role="cell" class="ujian-jilid">
                                                <span class="progress-cell-label">Jilid Diuji</span>
                                                <strong><?= htmlspecialchars($row['jilid_diuji'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            </td>

                                            <!-- STATUS -->

                                            <td role="cell" class="progress-card-status">
                                                <span class="progress-cell-label">Hasil</span>


                                                <span class="guru-status <?=
                                                    $row['hasil'] === 'lulus'
                                                        ? 'status-lancar'
                                                        : (
                                                            $row['hasil'] === 'tidak_lulus'
                                                                ? 'status-mengulang'
                                                                : 'status-lain'
                                                        )
                                                ?>">

                                                    <?= htmlspecialchars(
                                                        ucfirst(str_replace('_', ' ', $row['hasil'])),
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
                                                       href="edit.php?id_siswa=<?= urlencode((string) $row['id_siswa']) ?>&amp;no_sesi_ujian=<?= urlencode((string) $row['no_sesi_ujian']) ?>">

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

                                                        data-sesi="<?= (int) $row['no_sesi_ujian'] ?>"

                                                        data-tanggal="<?= date(
                                                            'd/m/Y',
                                                            strtotime($row['tanggal_ujian'])
                                                        ) ?>"

                                                        data-halaman="<?= htmlspecialchars($row['jilid_diuji'], ENT_QUOTES, 'UTF-8') ?>"

                                                        data-status="<?= htmlspecialchars(
                                                            ucfirst(str_replace('_', ' ', $row['hasil'])),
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
                                                               name="no_sesi_ujian"
                                                               value="<?= (int) $row['no_sesi_ujian'] ?>">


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

                Hapus Ujian Jilid?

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
                    <dt>Jilid Diuji</dt>
                    <dd id="deleteHalaman">—</dd>
                </div>

                <div>
                    <dt>Hasil</dt>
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

    <!-- Modal memakai kontrak data-halaman/deleteHalaman dari JS bersama; isinya jilid diuji. -->
    <script src="../assets/js/main.js?v=2"></script>

</body>

</html>