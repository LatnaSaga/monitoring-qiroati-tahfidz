
<?php

// ========================================
// MENGAMBIL PESAN KESALAHAN LOGIN
// ========================================

session_start();

$loginError = $_SESSION['login_error'] ?? '';

unset($_SESSION['login_error']);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Masuk Portal | Madani Qur'an</title>

    <link rel="stylesheet"
          href="assets/css/style.css">
</head>

<body class="login-page">

    <!-- ===================================
         HEADER LOGIN
    ==================================== -->

    <header class="portal-login-header">

        <div class="header-topbar">

            <div class="container topbar-inner">

                <span class="topbar-text">
                    Portal Pembelajaran SDIT Madani
                </span>

            </div>

        </div>

        <div class="container portal-login-nav">

            <a href="index.php" class="school-brand">

                <div class="school-identity">

                    <span class="school-name">
                        SDIT MADANI
                    </span>

                    <span class="school-subtitle">
                        Monitoring Qiroati &amp; Tahfidz
                    </span>

                </div>

            </a>

            <a href="index.php" class="back-home">
                Kembali ke Beranda
            </a>

        </div>

    </header>


    <!-- ===================================
         KONTEN LOGIN
    ==================================== -->

    <main class="portal-login-main">

        <div class="portal-login-layout">

            <!-- PANEL KIRI -->

            <section class="portal-login-intro">

                <div class="portal-login-accent"></div>

                <h1>
                    Portal Monitoring Qiroati &amp; Tahfidz
                </h1>

                <p>
                    Sistem informasi perkembangan bacaan
                    dan hafalan Al-Qur'an siswa SDIT Madani.
                </p>

                <div class="portal-login-roles">
                    Administrator &middot; Guru &middot; Orang Tua
                </div>

            </section>


            <!-- PANEL KANAN -->

            <section class="portal-login-form">

                <h2>Masuk ke Portal</h2>

                <p class="portal-login-description">
                    Gunakan akun yang telah terdaftar.
                </p>

                <!-- PESAN KESALAHAN -->

                <?php if ($loginError !== ''): ?>

                    <div class="login-error" role="alert">

                        <?= htmlspecialchars(
                            $loginError,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </div>

                <?php endif; ?>


                <!-- FORMULIR LOGIN -->

                <form action="auth/authenticate.php"
                      method="POST">

                    <div class="login-field">

                        <label for="username">
                            Username
                        </label>

                        <input type="text"
                               id="username"
                               name="username"
                               placeholder="Masukkan username"
                               autocomplete="username"
                               maxlength="50"
                               required>

                    </div>


                    <div class="login-field">

                        <label for="password">
                            Password
                        </label>

                        <div class="password-wrapper">

                            <input type="password"
                                   id="password"
                                   name="password"
                                   placeholder="Masukkan password"
                                   autocomplete="current-password"
                                   required>

                            <button type="button"
                                    id="togglePassword"
                                    class="toggle-password"
                                    aria-label="Tampilkan password"
                                    aria-pressed="false">

                                <svg id="eyeIcon"
                                     xmlns="http://www.w3.org/2000/svg"
                                     width="20"
                                     height="20"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.6"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">

                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/>

                                    <circle cx="12" cy="12" r="3"/>

                                    <line id="eyeSlash"
                                          x1="3" y1="3"
                                          x2="21" y2="21"
                                          style="display: none;"/>

                                </svg>

                            </button>

                        </div>

                    </div>


                    <button type="submit"
                            class="login-submit">
                        Masuk
                    </button>

                </form>

                <p class="login-help">
                    Butuh bantuan?
                    Hubungi administrator sekolah.
                </p>

            </section>

        </div>

    </main>


    <!-- FOOTER LOGIN -->

    <footer class="portal-login-footer">

        <div class="container">

            &copy; <?= date('Y') ?> SDIT Madani.
            Sistem Monitoring Qiroati &amp; Tahfidz.

        </div>

    </footer>

    <script src="assets/js/main.js"></script>

</body>

</html>

