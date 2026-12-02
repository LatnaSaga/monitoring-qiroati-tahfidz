
<?php

// ========================================
// PERLINDUNGAN AKSES HEADER GURU
// ========================================

require_once __DIR__ . '/../auth/guard.php';

requireRole(['admin']);


// ========================================
// INFORMASI HALAMAN DAN PENGGUNA
// ========================================

$pageTitle = $pageTitle ?? 'Dashboard Admin';

$namaAdmin = $_SESSION['nama_lengkap'] ?? 'Admin';

?>

<header class="admin-header">

    <!-- TOP BAR -->

    <div class="admin-header-topbar">

        Sistem Monitoring Qiroati &amp; Tahfidz

    </div>


    <!-- HEADER UTAMA -->

    <div class="admin-header-main">

        <!-- INFORMASI HALAMAN -->

        <div class="admin-page-identity">

            <h1 class="admin-page-title">

                <?= htmlspecialchars(
                    $pageTitle,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </h1>

            <p class="admin-page-subtitle">
                Portal Pembelajaran SDIT Madani
            </p>

        </div>


        <!-- INFORMASI AKUN GURU -->

        <div class="admin-account">

            <div class="admin-account-icon"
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

            <div class="admin-account-info">

                <span class="admin-account-name">

                    <?= htmlspecialchars(
                        $namaAdmin,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </span>

                <span class="admin-account-role">
                    Admin
                </span>

            </div>

        </div>

    </div>

</header>
