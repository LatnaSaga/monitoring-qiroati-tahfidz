
<?php

// ========================================
// 1. PERLINDUNGAN AKSES HALAMAN
// ========================================

require_once __DIR__ . '/../auth/guard.php';

requireRole(['guru']);

require_once __DIR__ . '/../config/db.php';

// PERBAIKAN: Identitas guru dari session
$id_guru = (int) $_SESSION['id_pengguna'];
// ========================================
// TAMBAHAN: KONFIGURASI PORTAL GURU
// ========================================

$pageTitle = 'Edit Progress Qiroati';
$activeMenu = 'progress';

$namaGuru = $_SESSION['nama_lengkap'] ?? 'Guru';

// ========================================
// 2. MENGAMBIL IDENTITAS DATA
// ========================================

$id_siswa = filter_input(
    INPUT_GET, 'id_siswa', FILTER_VALIDATE_INT
);

$no_sesi_progress = filter_input(
    INPUT_GET, 'no_sesi_progress', FILTER_VALIDATE_INT
);

if (!$id_siswa || !$no_sesi_progress ||
    $id_siswa < 1 || $no_sesi_progress < 1) {

    http_response_code(400);
    exit("Identitas data tidak valid.");
}


// ========================================
// 3. MENGAMBIL DATA LAMA
// ========================================

// PERBAIKAN: Membatasi data berdasarkan ID guru

$sql = "
    SELECT
        p.*,
        s.nama_siswa,
        s.kelas

    FROM progress_qiroati p

    JOIN siswa s
        ON p.id_siswa = s.id_siswa

    JOIN kelompok_qiroati k
        ON s.id_kelompok = k.id_kelompok

    WHERE p.id_siswa = :id_siswa
        AND p.no_sesi_progress = :no_sesi_progress
        AND p.id_guru = :id_guru
        AND k.id_guru = p.id_guru
";


$stmt = $pdo->prepare($sql);

$stmt->execute([
    'id_siswa' => $id_siswa,
    'no_sesi_progress' => $no_sesi_progress,
    'id_guru' => $id_guru
]);

$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    http_response_code(404);
    exit("Data progress tidak ditemukan atau Anda tidak memiliki hak akses.");
}


// ========================================
// 4. MEMPROSES PERUBAHAN DATA
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // TAMBAHAN: Validasi token CSRF
    $token = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_token']) ||
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        exit("Permintaan tidak valid.");
    }

    // Mengambil data dari formulir
    $tanggal = $_POST['tanggal'] ?? '';
    $halaman = filter_input(
        INPUT_POST, 'halaman', FILTER_VALIDATE_INT
    );
    $status = $_POST['status'] ?? '';
    $catatan = $_POST['catatan'] ?? '';

    if (!is_string($tanggal) ||
        !is_string($status) ||
        !is_string($catatan)) {

        http_response_code(400);
        exit("Data tidak valid.");
    }

    $catatan = trim($catatan);

    // Validasi tanggal
    $cek_tanggal = DateTimeImmutable::createFromFormat(
        '!Y-m-d', $tanggal
    );

    // Validasi data
    if (
        !$halaman || $halaman < 1 || $halaman > 65535 ||
        !$cek_tanggal ||
        $cek_tanggal->format('Y-m-d') !== $tanggal ||
        !in_array($status, ['lancar', 'mengulang'], true)
    ) {
        http_response_code(400);
        exit("Data yang dimasukkan tidak valid.");
    }


    // ========================================
    // 5. QUERY UPDATE
    // ========================================

    // PERBAIKAN:
    // ID guru tidak dapat diubah.
    // UPDATE hanya berlaku untuk data milik guru
    // yang sedang login.

    $sql = "UPDATE progress_qiroati p
        SET tanggal = :tanggal,
            halaman = :halaman,
            status = :status,
            catatan = :catatan
        WHERE p.id_siswa = :id_siswa
        AND p.no_sesi_progress = :no_sesi_progress
        AND p.id_guru = :id_guru
        AND EXISTS (
            SELECT 1
            FROM siswa s
            JOIN kelompok_qiroati k
                ON s.id_kelompok = k.id_kelompok
            WHERE s.id_siswa = p.id_siswa
            AND k.id_guru = p.id_guru
        )";

    try {

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            'tanggal' => $tanggal,
            'halaman' => $halaman,
            'status' => $status,
            'catatan' => $catatan,
            'id_siswa' => $id_siswa,
            'no_sesi_progress' => $no_sesi_progress,
            'id_guru' => $id_guru
        ]);

        header("Location: index.php");
        exit;

    } catch (PDOException $e) {

        error_log($e->getMessage());

        http_response_code(500);
        exit("Gagal memperbarui data progress.");
    }
}

?>


<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Progress Qiroati | Madani Qur'an</title>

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

                    <h2>Edit Progress Qiroati</h2>

                    <p>
                        Perbarui catatan perkembangan bacaan
                        Qiroati siswa bimbingan Anda.
                    </p>

                </section>


                <!-- PANEL FORMULIR -->

                <section class="guru-content-panel">

                    <div class="guru-panel-heading">

                        <h2>Informasi Pembelajaran</h2>

                    </div>


                    <!-- FORMULIR EDIT -->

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

                                <label for="nama_siswa">
                                    Nama Siswa
                                </label>

                                <input type="text"
                                       id="nama_siswa"
                                       value="<?= htmlspecialchars(
                                           $data['nama_siswa'] . ' - ' . $data['kelas'],
                                           ENT_QUOTES,
                                           'UTF-8'
                                       ) ?>"
                                       readonly>

                                <small>
                                    Identitas siswa tidak dapat diubah.
                                </small>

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
                                    Nomor Sesi Progress
                                </label>

                                <input type="number"
                                       id="no_sesi_progress"
                                       value="<?= (int) $data['no_sesi_progress'] ?>"
                                       readonly>

                                <small>
                                    Nomor sesi tidak dapat diubah.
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
                                           $data['tanggal'],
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
                                       value="<?= (int) $data['halaman'] ?>"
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
                                               <?= $data['status'] === 'lancar'
                                                   ? 'checked'
                                                   : '' ?>
                                               required>

                                        <span>Lancar</span>

                                    </label>


                                    <label class="progress-radio progress-radio-mengulang">

                                        <input type="radio"
                                               name="status"
                                               value="mengulang"
                                               <?= $data['status'] === 'mengulang'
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
                                              $data['catatan'] ?? '',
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
                                    class="progress-btn-primary">

                                Simpan Perubahan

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

