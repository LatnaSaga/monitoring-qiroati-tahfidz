<?php
// PERLINDUNGAN AKSES SIDEBAR ORTU
require_once __DIR__ . '/../auth/guard.php';
requireRole(['orang_tua']);

$activeMenu = $activeMenu ?? 'dashboard';
?>

<aside class="ortu-sidebar" id="ortuSidebar">

    <div class="ortu-sidebar-identity">

        <div class="ortu-sidebar-brand">
            <span class="ortu-sidebar-school">SDIT MADANI</span>
            <span class="ortu-sidebar-subtitle">Portal Orang Tua</span>
        </div>

        <button type="button"
                class="ortu-mobile-toggle"
                id="ortuMobileToggle"
                aria-expanded="false"
                aria-controls="ortuSidebarNav ortuSidebarBottom"
                aria-label="Buka menu navigasi">

            <svg width="26" height="26"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="2"
                 stroke-linecap="round"
                 aria-hidden="true">

                <path class="ortu-icon-menu"
                      d="M3 6h18M3 12h18M3 18h18"/>

                <path class="ortu-icon-close"
                      d="M6 6l12 12M18 6L6 18"/>

            </svg>

            <span>Menu</span>

        </button>

    </div>

    <!-- NAVIGASI PORTAL ORANG TUA -->
    <nav class="ortu-sidebar-nav"
         id="ortuSidebarNav"
         aria-label="Navigasi Portal Orang Tua">

        <p class="ortu-menu-label">MENU UTAMA</p>

        <!-- DASHBOARD -->
        <a href="/monitoring_qiroati/orang_tua/index.php"
           class="ortu-menu-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>"
           <?= $activeMenu === 'dashboard' ? 'aria-current="page"' : '' ?>>
            Dashboard
        </a>

        <!-- progress qiroati-->
        <a href="/monitoring_qiroati/orang_tua/ortu_progress_qiroati.php"
           class="ortu-menu-link <?= $activeMenu === 'progress' ? 'active' : '' ?>"
           <?= $activeMenu === 'progress' ? 'aria-current="page"' : '' ?>>
            Progress Qiroati
        </a>
        <!--riwayat setoran tahfidz -->
        <a href="/monitoring_qiroati/orang_tua/ortu_riwayat_setoran_tahfidz.php"
           class="ortu-menu-link <?= $activeMenu === 'tahfidz' ? 'active' : '' ?>"
           <?= $activeMenu === 'tahfidz' ? 'aria-current="page"' : '' ?>>
            Setoran Tahfidz
        </a>
        <!--ujian jilid -->
        <a href="/monitoring_qiroati/orang_tua/ortu_ujian_jilid.php"
           class="ortu-menu-link <?= $activeMenu === 'ujian' ? 'active' : '' ?>"
           <?= $activeMenu === 'ujian' ? 'aria-current="page"' : '' ?>>
            Ujian Jilid
        </a>


    </nav>

    <!-- LOGOUT -->
    <div class="ortu-sidebar-bottom" id="ortuSidebarBottom">

        <form action="/monitoring_qiroati/auth/logout.php"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit" class="ortu-logout-button">
                Keluar
            </button>

        </form>

    </div>

</aside>

<!-- NAVIGASI MOBILE -->
<script>
(function () {

    const sidebar = document.getElementById('ortuSidebar');
    const toggle = document.getElementById('ortuMobileToggle');

    if (!sidebar || !toggle) return;

    const mobile = window.matchMedia('(max-width: 768px)');

    function setOpen(open) {

        sidebar.classList.toggle('ortu-menu-open', open);

        toggle.setAttribute('aria-expanded', String(open));

        toggle.setAttribute(
            'aria-label',
            open ? 'Tutup menu navigasi' : 'Buka menu navigasi'
        );

    }

    toggle.addEventListener('click', function () {

        setOpen(toggle.getAttribute('aria-expanded') !== 'true');

    });

    sidebar.addEventListener('keydown', function (event) {

        if (
            event.key === 'Escape' &&
            mobile.matches &&
            toggle.getAttribute('aria-expanded') === 'true'
        ) {

            setOpen(false);
            toggle.focus();

        }

    });

    mobile.addEventListener('change', function () {
        setOpen(false);
    });

    setOpen(false);

    sidebar.classList.add('ortu-menu-ready');

})();
</script>
