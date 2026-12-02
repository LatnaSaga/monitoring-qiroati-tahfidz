
<?php

// ========================================
// PERLINDUNGAN AKSES HEADER GURU
// ========================================

require_once __DIR__ . '/../auth/guard.php';

requireRole(['guru']);


// ========================================
// INFORMASI HALAMAN DAN PENGGUNA
// ========================================

$pageTitle = $pageTitle ?? 'Dashboard Guru';

$namaGuru = $_SESSION['nama_lengkap'] ?? 'Guru';

?>

<header class="guru-header">

    <!-- TOP BAR -->

    <div class="guru-header-topbar">

        Sistem Monitoring Qiroati &amp; Tahfidz

    </div>


    <!-- HEADER UTAMA -->

    <div class="guru-header-main">

        <!-- INFORMASI HALAMAN -->

        <div class="guru-page-identity">

            <h1 class="guru-page-title">

                <?= htmlspecialchars(
                    $pageTitle,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </h1>

            <p class="guru-page-subtitle">
                Portal Pembelajaran SDIT Madani
            </p>

        </div>


        <!-- INFORMASI AKUN GURU -->

        <div class="guru-account">

            <div class="guru-account-icon"
                 aria-hidden="true">

                <svg xmlns="http://www.w3.org/2000/svg"
                     width="26"
                     height="26"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round"
                     stroke-linejoin="round">

                    <circle cx="12" cy="8" r="4"/>

                    <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>

                </svg>

            </div>

            <div class="guru-account-info">

                <span class="guru-account-name">

                    <?= htmlspecialchars(
                        $namaGuru,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </span>

                <span class="guru-account-role">
                    Guru
                </span>

            </div>

        </div>

    </div>

</header>
