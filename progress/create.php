
<?php

// ========================================
// 1. PERLINDUNGAN AKSES HALAMAN
// ========================================

require_once __DIR__ . '/../auth/guard.php';

requireRole(['guru']);

require_once __DIR__ . '/../config/db.php';

// TAMBAHAN: Fungsi penugasan siswa
require_once __DIR__ . '/../auth/penugasan.php';

$id_guru = (int) $_SESSION['id_pengguna'];

$pesan = "";
$pageTitle = 'Tambah Progress Qiroati';
$activeMenu = 'progress';

$namaGuru = $_SESSION['nama_lengkap'] ?? 'Guru';

// Nilai awal formulir
$id_siswa = null;
$no_sesi = null;
$tanggal = '';
$halaman = null;
$status = '';
$catatan = '';

// ========================================
// 2. MENGAMBIL DAFTAR SISWA PENUGASAN
// ========================================

$daftar_siswa = getSiswaPenugasan($pdo, $id_guru);


// ========================================
// 3. MEMPROSES FORMULIR
// ========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Validasi token CSRF
    $token = $_POST["csrf_token"] ?? "";

    if (
        empty($_SESSION["csrf_token"]) ||
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        http_response_code(403);
        exit("Permintaan tidak valid.");
    }

    // Mengambil data formulir
    $id_siswa = filter_input(
        INPUT_POST, "id_siswa", FILTER_VALIDATE_INT
    );

    $no_sesi = filter_input(
        INPUT_POST, "no_sesi_progress", FILTER_VALIDATE_INT
    );

    $tanggal = $_POST["tanggal"] ?? "";

    $halaman = filter_input(
        INPUT_POST, "halaman", FILTER_VALIDATE_INT
    );

    $status = $_POST["status"] ?? "";
    $catatan = $_POST["catatan"] ?? "";

    if (!is_string($tanggal) ||
        !is_string($status) ||
        !is_string($catatan)) {

        http_response_code(400);
        exit("Data tidak valid.");
    }

    $catatan = trim($catatan);

    $tanggal_valid = DateTimeImmutable::createFromFormat(
        "!Y-m-d", $tanggal
    );


    // ========================================
    // 4. VALIDASI DATA
    // ========================================

    if (
        !$id_siswa || $id_siswa < 1 ||
        !$no_sesi || $no_sesi < 1 ||
        !$id_guru || $id_guru < 1 ||
        !$halaman || $halaman < 1 ||
        $halaman > 65535 ||
        !$tanggal_valid ||
        $tanggal_valid->format("Y-m-d") !== $tanggal ||
        !in_array($status, ["lancar", "mengulang"], true)
    ) {

        $pesan = "Data tidak valid. Periksa kembali form.";

    // TAMBAHAN: Validasi penugasan siswa
    } elseif (!isSiswaPenugasan($pdo, $id_siswa, $id_guru)) {

        http_response_code(403);

        $pesan = "Anda tidak memiliki hak akses terhadap siswa tersebut.";

    } else {

        // ========================================
        // 5. MENYIMPAN DATA PROGRESS
        // ========================================

        try {

            $sql = "INSERT INTO progress_qiroati
                    (id_siswa, no_sesi_progress, id_guru,
                     tanggal, halaman, status, catatan)
                    SELECT
                        s.id_siswa, :no_sesi, k.id_guru,
                        :tanggal, :halaman, :status, :catatan
                    FROM siswa s
                    JOIN kelompok_qiroati k
                        ON s.id_kelompok = k.id_kelompok
                    WHERE s.id_siswa = :id_siswa
                    AND k.id_guru = :id_guru";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":id_siswa" => $id_siswa,
                ":no_sesi" => $no_sesi,
                ":id_guru" => $id_guru,
                ":tanggal" => $tanggal,
                ":halaman" => $halaman,
                ":status" => $status,
                ":catatan" => $catatan
            ]);

            if ($stmt->rowCount() === 0) {
                http_response_code(403);
                exit("Penugasan siswa tidak valid.");
            }

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $pesan = "Gagal menyimpan data. Periksa kembali nomor sesi dan data yang dimasukkan.";
        }
    }
}

?>


<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Tambah Progress Qiroati | Madani Qur'an</title>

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

                <!-- NAVIGASI KEMBALI -->

                <a href="index.php"
                   class="progress-back-link">

                    ← Kembali ke Daftar Progress

                </a>


                <!-- JUDUL HALAMAN -->

                <section class="guru-welcome">

                    <h2>Tambah Progress Qiroati</h2>

                    <p>
                        Catat perkembangan bacaan Qiroati
                        siswa bimbingan Anda.
                    </p>

                </section>


                <!-- PANEL FORMULIR -->

                <section class="guru-content-panel">

                    <div class="guru-panel-heading">

                        <h2>Informasi Pembelajaran</h2>

                    </div>


                    <!-- PESAN KESALAHAN -->

                    <?php if ($pesan !== ""): ?>

                        <div class="progress-alert progress-alert-error"
                             role="alert">

                            <?= htmlspecialchars(
                                $pesan,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </div>

                    <?php endif; ?>


                    <!-- KONDISI TIDAK ADA SISWA -->

                    <?php if (empty($daftar_siswa)): ?>

                        <div class="progress-alert progress-alert-warning"
                             role="alert">

                            Belum ada siswa yang ditugaskan
                            kepada Anda. Hubungi administrator sekolah.

                        </div>

                    <?php endif; ?>


                    <!-- FORMULIR TAMBAH PROGRESS -->

                    <form method="POST"
                          class="progress-form">

                        <!-- TOKEN CSRF -->

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars(
                                   $_SESSION['csrf_token'],
                                   ENT_QUOTES,
                                   'UTF-8'
                               ) ?>">


                        <div class="progress-form-grid">


                            <!-- 1. NAMA SISWA -->

                            <div class="progress-field">

                                <label for="id_siswa">
                                    Nama Siswa *
                                </label>

                                <select id="id_siswa"
                                        name="id_siswa"
                                        required>

                                    <option value="">
                                        -- Pilih Siswa --
                                    </option>

                                    <?php foreach ($daftar_siswa as $siswa): ?>

                                        <option
                                            value="<?= (int) $siswa['id_siswa'] ?>"
                                            <?= (int) $id_siswa === (int) $siswa['id_siswa']
                                                ? 'selected'
                                                : '' ?>>

                                            <?= htmlspecialchars(
                                                $siswa['nama_siswa'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                            -

                                            <?= htmlspecialchars(
                                                $siswa['kelas'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <!-- 2. NAMA GURU -->

                            <div class="progress-field">

                                <label for="nama_guru">
                                    Nama Guru
                                </label>

                                <input type="text"
                                       id="nama_guru"
                                       value="<?= htmlspecialchars(
                                           $namaGuru,
                                           ENT_QUOTES,
                                           'UTF-8'
                                       ) ?>"
                                       readonly>

                            </div>


                            <!-- 3. NOMOR SESI -->

                            <div class="progress-field">

                                <label for="no_sesi_progress">
                                    Nomor Sesi Progress *
                                </label>

                                <input type="number"
                                       id="no_sesi_progress"
                                       name="no_sesi_progress"
                                       min="1"
                                       max="4294967295"
                                       placeholder="Contoh: 3"
                                       value="<?= htmlspecialchars(
                                           (string) $no_sesi,
                                           ENT_QUOTES,
                                           'UTF-8'
                                       ) ?>"
                                       required>

                                <small>
                                    Masukkan nomor sesi pembelajaran siswa.
                                </small>

                            </div>


                            <!-- 4. TANGGAL -->

                            <div class="progress-field">

                                <label for="tanggal">
                                    Tanggal *
                                </label>

                                <input type="date"
                                       id="tanggal"
                                       name="tanggal"
                                       value="<?= htmlspecialchars(
                                           $tanggal,
                                           ENT_QUOTES,
                                           'UTF-8'
                                       ) ?>"
                                       required>

                            </div>


                            <!-- 5. HALAMAN -->

                            <div class="progress-field progress-field-full">

                                <label for="halaman">
                                    Halaman *
                                </label>

                                <input type="number"
                                       id="halaman"
                                       name="halaman"
                                       min="1"
                                       max="65535"
                                       placeholder="Contoh: 13"
                                       value="<?= htmlspecialchars(
                                           (string) $halaman,
                                           ENT_QUOTES,
                                           'UTF-8'
                                       ) ?>"
                                       required>

                            </div>


                            <!-- 6. STATUS PEMBELAJARAN -->

                            <fieldset class="progress-field progress-field-full">

                                <legend>
                                    Status Pembelajaran *
                                </legend>

                                <div class="progress-status-options">

                                    <label class="progress-radio progress-radio-lancar">

                                        <input type="radio"
                                               name="status"
                                               value="lancar"
                                               <?= $status === 'lancar'
                                                   ? 'checked'
                                                   : '' ?>
                                               required>

                                        <span>Lancar</span>

                                    </label>


                                    <label class="progress-radio progress-radio-mengulang">

                                        <input type="radio"
                                               name="status"
                                               value="mengulang"
                                               <?= $status === 'mengulang'
                                                   ? 'checked'
                                                   : '' ?>
                                               required>

                                        <span>Mengulang</span>

                                    </label>

                                </div>

                            </fieldset>


                            <!-- 7. CATATAN -->

                            <div class="progress-field progress-field-full">

                                <label for="catatan">
                                    Catatan (opsional)
                                </label>

                                <textarea id="catatan"
                                          name="catatan"
                                          rows="4"
                                          placeholder="Tuliskan catatan perkembangan bacaan siswa..."><?= htmlspecialchars(
                                              $catatan,
                                              ENT_QUOTES,
                                              'UTF-8'
                                          ) ?></textarea>

                            </div>

                        </div>


                        <!-- KETERANGAN -->

                        <p class="progress-form-hint">
                            * Wajib diisi
                        </p>


                        <!-- TOMBOL AKSI -->

                        <div class="progress-form-actions">

                            <a href="index.php"
                               class="progress-btn-secondary">

                                Batal

                            </a>

                            <button type="submit"
                                    class="progress-btn-primary"
                                    <?= empty($daftar_siswa)
                                        ? 'disabled'
                                        : '' ?>>

                                Simpan Progress

                            </button>

                        </div>

                    </form>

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


