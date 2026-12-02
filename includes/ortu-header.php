<?php

// ========================================
// PERLINDUNGAN AKSES HEADER ORTU
// ========================================

require_once __DIR__ . '/../auth/guard.php';

requireRole(['orang_tua']);

// ========================================
// INFORMASI HALAMAN DAN PENGGUNA
// ========================================

$pageTitle = $pageTitle ?? 'Dashboard Orang Tua';

$namaOrtu = $_SESSION['nama_lengkap'] ?? 'Orang Tua';

?>

<header class="ortu-header">

    <!-- TOP BAR -->
    <div class="ortu-header-topbar">
        Sistem Monitoring Qiroati &amp; Tahfidz
    </div>

    <!-- HEADER UTAMA -->
    <div class="ortu-header-main">

        <!-- INFORMASI HALAMAN -->
        
        <div class="ortu-page-identity">

            <h1 class="ortu-page-title">
                <?= htmlspecialchars(
                    $pageTitle,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </h1>

            <p class="ortu-page-subtitle">

                Portal Pembelajaran SDIT Madani

            </p>

        </div>

        <!-- INFORMASI AKUN ORANG TUA -->
        <div class="ortu-account">

            <div class="ortu-account-icon"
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

            <div class="ortu-account-info">

                <span class="ortu-account-name">
                    <?= htmlspecialchars(
                        $namaOrtu,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </span>

                <span class="ortu-account-role">
                    Orang Tua
                </span>

            </div>

        </div>

    </div>

</header>
