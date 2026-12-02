
<?php
require_once __DIR__ . '/../auth/guard.php';
requireRole(['admin']);

$activeMenu = $activeMenu ?? 'dashboard';
?>

<aside class="admin-sidebar" id="adminSidebar">

    <div class="admin-sidebar-identity">

        <div class="admin-sidebar-brand">
            <span class="admin-sidebar-school">SDIT MADANI</span>
            <span class="admin-sidebar-subtitle">Portal Admin</span>
        </div>

        <button type="button"
                class="admin-mobile-toggle"
                id="adminMobileToggle"
                aria-expanded="false"
                aria-controls="adminSidebarNav adminSidebarBottom"
                aria-label="Buka menu navigasi">

            <svg width="26" height="26"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="2"
                 stroke-linecap="round"
                 aria-hidden="true">

                <path class="admin-icon-menu"
                      d="M3 6h18M3 12h18M3 18h18"/>

                <path class="admin-icon-close"
                      d="M6 6l12 12M18 6L6 18"/>

            </svg>

            <span>Menu</span>

        </button>

    </div>

    <!-- NAVIGASI PORTAL ADMIN -->
    <nav class="admin-sidebar-nav"
         id="adminSidebarNav"
         aria-label="Navigasi Portal Admin">

        <p class="admin-menu-label">MENU UTAMA</p>

        <a href="/monitoring_qiroati/admin/index.php"
           class="admin-menu-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>"
           <?= $activeMenu === 'dashboard' ? 'aria-current="page"' : '' ?>>
            Dashboard
        </a>

        <?php
        // ==========================================
        // DAFTAR KELOMPOK MENU ADMIN
        // ==========================================
        $adminGroups = [
            'MASTER DATA' => [
                'Data Siswa',
                'Data Guru',
                'Data Orang Tua',
                'Kelompok Qiroati',
                'Target Hafalan'
            ],
            'MONITORING' => [
                'Progress Qiroati',
                'Setoran Tahfidz',
                'Ujian Jilid'
            ],
            'PENGATURAN' => [
                'Manajemen Akun'
            ],
        ];

        // ==========================================
        // SELURUH MENU ADMIN
        // ==========================================
        $adminActiveLinks = [

            // MASTER DATA
            'Data Siswa' => [
                'url' => '/monitoring_qiroati/admin/siswa/index.php',
                'key' => 'siswa'
            ],

            'Data Guru' => [
                'url' => '/monitoring_qiroati/admin/guru/index.php',
                'key' => 'guru'
            ],

            'Data Orang Tua' => [
                'url' => '/monitoring_qiroati/admin/orang_tua/index.php',
                'key' => 'orang_tua'
            ],

            'Kelompok Qiroati' => [
                'url' => '/monitoring_qiroati/admin/kelompok/index.php',
                'key' => 'kelompok'
            ],

            'Target Hafalan' => [
                'url' => '/monitoring_qiroati/admin/target/index.php',
                'key' => 'target'
            ],

            // MONITORING
            'Progress Qiroati' => [
                'url' => '/monitoring_qiroati/admin/progress/index.php',
                'key' => 'progress'
            ],

            'Setoran Tahfidz' => [
                'url' => '/monitoring_qiroati/admin/tahfidz/index.php',
                'key' => 'tahfidz'
            ],

            'Ujian Jilid' => [
                'url' => '/monitoring_qiroati/admin/ujian/index.php',
                'key' => 'ujian'
            ],

            // PENGATURAN
            'Manajemen Akun' => [
                'url' => '/monitoring_qiroati/admin/akun/index.php',
                'key' => 'akun'
            ],

        ];

        foreach ($adminGroups as $group => $items): ?>

            <p class="admin-menu-label admin-menu-group">
                <?= htmlspecialchars($group, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <?php foreach ($items as $item): ?>

                <?php if (isset($adminActiveLinks[$item])): ?>

                    <?php
                    $link = $adminActiveLinks[$item];
                    $isActive = $activeMenu === $link['key'];
                    ?>

                    <a href="<?= htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8') ?>"
                       class="admin-menu-link <?= $isActive ? 'active' : '' ?>"
                       <?= $isActive ? 'aria-current="page"' : '' ?>>

                        <?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?>

                    </a>

                <?php else: ?>

                    <span class="admin-menu-link menu-disabled"
                          aria-disabled="true"
                          title="Belum tersedia">

                        <?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?>

                    </span>

                <?php endif; ?>

            <?php endforeach; ?>

        <?php endforeach; ?>

    </nav>

    <!-- LOGOUT -->
    <div class="admin-sidebar-bottom" id="adminSidebarBottom">

        <form action="/monitoring_qiroati/auth/logout.php"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit" class="admin-logout-button">
                Keluar
            </button>

        </form>

    </div>

</aside>

<!-- NAVIGASI MOBILE -->
<script>
(function () {

    const sidebar = document.getElementById('adminSidebar');
    const toggle = document.getElementById('adminMobileToggle');

    if (!sidebar || !toggle) return;

    const mobile = window.matchMedia('(max-width: 768px)');

    function setOpen(open) {

        sidebar.classList.toggle('admin-menu-open', open);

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

    sidebar.classList.add('admin-menu-ready');

})();
</script>
