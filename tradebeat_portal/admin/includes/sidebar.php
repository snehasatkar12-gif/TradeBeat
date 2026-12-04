
<?php

// Set the active page before including this file.
// dashboard, applications, enquiries,
// followups, students, reports

$activePage = $activePage ?? '';

$adminMenu = [
    'dashboard' => [
        'label' => 'Dashboard',
        'url' => 'dashboard.php',
        'icon' => '⌂'
    ],
    'applications' => [
        'label' => 'Applications',
        'url' => 'applications.php',
        'icon' => '▤'
    ],
    'enquiries' => [
        'label' => 'Enquiries',
        'url' => 'enquiries.php',
        'icon' => '✉'
    ],
    'followups' => [
        'label' => 'Follow-ups',
        'url' => 'followups.php',
        'icon' => '◷'
    ],
    'students' => [
        'label' => 'Students',
        'url' => 'students.php',
        'icon' => '♙'
    ],
    'reports' => [
        'label' => 'Reports',
        'url' => 'reports.php',
        'icon' => '▥'
    ]
];

?>

<!-- HAMBURGER BUTTON -->

<button
    type="button"
    class="admin-menu-toggle"
    id="adminMenuToggle"
    aria-label="Toggle navigation"
    aria-controls="tradebeatSidebar"
    aria-expanded="true"
>
    <span class="menu-toggle-icon" aria-hidden="true">☰</span>
</button>

<!-- MOBILE BACKDROP -->

<div
    class="admin-sidebar-backdrop"
    id="adminSidebarBackdrop"
    aria-hidden="true"
></div>

<!-- SIDEBAR -->

<aside class="admin-sidebar" id="tradebeatSidebar">

    <!-- BRAND -->

    <div class="admin-brand">

        <img
            src="../images/tradebeat-logo.webp.png"
            alt="TradeBeat Trading Institute"
            class="admin-brand-logo"
        >

        <div class="admin-brand-caption">
            ADMIN PORTAL
        </div>

    </div>

    <!-- NAVIGATION -->

    <nav class="admin-navigation" aria-label="Admin navigation">

        <div class="admin-nav-heading">
            WORKSPACE
        </div>

        <?php foreach ($adminMenu as $key => $item): ?>

            <a
                href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"
                class="admin-nav-link <?= $activePage === $key ? 'active' : '' ?>"
                <?= $activePage === $key ? 'aria-current="page"' : '' ?>
                title="<?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>"
            >

                <span class="admin-nav-icon" aria-hidden="true">
                    <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>
                </span>

                <span class="admin-nav-text">
                    <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                </span>

                <?php if ($activePage === $key): ?>

                    <span class="admin-nav-indicator"></span>

                <?php endif; ?>

            </a>

        <?php endforeach; ?>

    </nav>

    <!-- SIDEBAR FOOTER -->

    <div class="admin-sidebar-bottom">

        <div class="admin-user-label">

            <span class="admin-user-dot"></span>

            <span>Administrator</span>

        </div>

        <a href="logout.php" class="admin-logout-link">

            <span aria-hidden="true">↪</span>

            <span>Logout</span>

        </a>

    </div>

</aside>

<!-- SIDEBAR SCRIPT -->

<script>
(function () {

    const layout = document.querySelector('.admin-layout');
    const toggle = document.getElementById('adminMenuToggle');
    const backdrop = document.getElementById('adminSidebarBackdrop');

    if (!layout || !toggle || !backdrop) {
        return;
    }

    function isMobile() {
        return window.innerWidth <= 760;
    }

    function updateButton() {

        const icon = toggle.querySelector('.menu-toggle-icon');

        if (isMobile()) {

            const opened = layout.classList.contains('admin-sidebar-open');

            toggle.setAttribute('aria-expanded', opened ? 'true' : 'false');
            toggle.setAttribute('aria-label', opened ? 'Close navigation' : 'Open navigation');

            icon.textContent = opened ? '✕' : '☰';

        } else {

            const collapsed = layout.classList.contains('admin-sidebar-collapsed');

            toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            toggle.setAttribute('aria-label', collapsed ? 'Expand navigation' : 'Collapse navigation');

            icon.textContent = '☰';
        }
    }

    function closeMobileMenu() {

        layout.classList.remove('admin-sidebar-open');
        document.body.classList.remove('admin-menu-lock');

        updateButton();
    }

    toggle.addEventListener('click', function () {

        if (isMobile()) {

            layout.classList.toggle('admin-sidebar-open');

            document.body.classList.toggle(
                'admin-menu-lock',
                layout.classList.contains('admin-sidebar-open')
            );

        } else {

            layout.classList.toggle('admin-sidebar-collapsed');

        }

        updateButton();
    });

    backdrop.addEventListener('click', closeMobileMenu);

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {
            closeMobileMenu();
        }

    });

    document.querySelectorAll('.admin-nav-link').forEach(function (link) {

        link.addEventListener('click', function () {

            if (isMobile()) {
                closeMobileMenu();
            }

        });

    });

    window.addEventListener('resize', function () {

        if (!isMobile()) {
            closeMobileMenu();
        }

        updateButton();

    });

    updateButton();

})();
</script>
