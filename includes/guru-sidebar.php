
<?php
// PERLINDUNGAN AKSES SIDEBAR GURU
require_once __DIR__ . '/../auth/guard.php';
requireRole(['guru']);

$activeMenu = $activeMenu ?? 'dashboard';
?>

<aside class="guru-sidebar" id="guruSidebar">

    <div class="guru-sidebar-identity">

        <div class="guru-sidebar-brand">
            <span class="guru-sidebar-school">SDIT MADANI</span>
            <span class="guru-sidebar-subtitle">Portal Guru</span>
        </div>

        <button type="button"
                class="guru-mobile-toggle"
                id="guruMobileToggle"
                aria-expanded="false"
                aria-controls="guruSidebarNav guruSidebarBottom"
                aria-label="Buka menu navigasi">

            <svg width="26" height="26"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="2"
                 stroke-linecap="round"
                 aria-hidden="true">

                <path class="guru-icon-menu"
                      d="M3 6h18M3 12h18M3 18h18"/>

                <path class="guru-icon-close"
                      d="M6 6l12 12M18 6L6 18"/>

            </svg>

            <span>Menu</span>

        </button>

    </div>

    <!-- NAVIGASI PORTAL GURU -->
    <nav class="guru-sidebar-nav"
         id="guruSidebarNav"
         aria-label="Navigasi Portal Guru">

        <p class="guru-menu-label">MENU UTAMA</p>

        <!-- DASHBOARD -->
        <a href="/monitoring_qiroati/guru/index.php"
           class="guru-menu-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>"
           <?= $activeMenu === 'dashboard' ? 'aria-current="page"' : '' ?>>
            Dashboard
        </a>

        <!-- DATA SISWA -->
        <a href="/monitoring_qiroati/guru/siswa.php"
           class="guru-menu-link <?= $activeMenu === 'siswa' ? 'active' : '' ?>"
           <?= $activeMenu === 'siswa' ? 'aria-current="page"' : '' ?>>
            Data Siswa
        </a>

        <!-- PROGRESS QIROATI -->
        <a href="/monitoring_qiroati/progress/index.php"
           class="guru-menu-link <?= $activeMenu === 'progress' ? 'active' : '' ?>"
           <?= $activeMenu === 'progress' ? 'aria-current="page"' : '' ?>>
            Progress Qiroati
        </a>

        <!-- SETORAN TAHFIDZ: MENU DIAKTIFKAN -->
        <a href="/monitoring_qiroati/tahfidz/index.php"
           class="guru-menu-link <?= $activeMenu === 'tahfidz' ? 'active' : '' ?>"
           <?= $activeMenu === 'tahfidz' ? 'aria-current="page"' : '' ?>>
            Setoran Tahfidz
        </a>

        <!-- UJIAN JILID: MENU DIAKTIFKAN -->
<a href="/monitoring_qiroati/ujian/index.php"
   class="guru-menu-link <?= $activeMenu === 'ujian' ? 'active' : '' ?>"
   <?= $activeMenu === 'ujian' ? 'aria-current="page"' : '' ?>>
    Ujian Jilid
</a>

        <!-- TARGET HAFALAN: MENU DIAKTIFKAN -->
<a href="/monitoring_qiroati/target/index.php"
   class="guru-menu-link <?= $activeMenu === 'target' ? 'active' : '' ?>"
   <?= $activeMenu === 'target' ? 'aria-current="page"' : '' ?>>
    Target Hafalan
</a>

    </nav>

    <!-- LOGOUT -->
    <div class="guru-sidebar-bottom" id="guruSidebarBottom">

        <form action="/monitoring_qiroati/auth/logout.php"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit" class="guru-logout-button">
                Keluar
            </button>

        </form>

    </div>

</aside>

<!-- NAVIGASI MOBILE -->
<script>
(function () {

    const sidebar = document.getElementById('guruSidebar');
    const toggle = document.getElementById('guruMobileToggle');

    if (!sidebar || !toggle) return;

    const mobile = window.matchMedia('(max-width: 768px)');

    function setOpen(open) {

        sidebar.classList.toggle('guru-menu-open', open);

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

    sidebar.classList.add('guru-menu-ready');

})();
</script>
