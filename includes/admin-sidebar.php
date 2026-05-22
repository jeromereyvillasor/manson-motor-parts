<?php
/**
 * Admin Sidebar – shared reusable component.
 * Include this file inside the <body> of every admin page.
 *
 * Expects:  $_SESSION['user_name']  (already set by auth check before include)
 * Optional: $dashboardLink  – override dashboard href (manager vs admin)
 */
if (!isset($dashboardLink)) {
    $dashboardLink = 'dashboard.php';
}

// Detect current page filename so we can highlight the active link
$currentPage = basename($_SERVER['PHP_SELF']);

// Build correct base path for nav links depending on which folder we're in
$_sidebarDir = basename(dirname($_SERVER['PHP_SELF']));
$_adminBase  = ($_sidebarDir === 'manager') ? '../admin/' : '';

$_isManager = ($_SESSION['user_type'] ?? '') === 'manager';

/**
 * Helper: return the full class string for a nav link.
 * $pages = array of filenames that should match this link.
 */
if (!function_exists('sidebarLinkClass')) {
    function sidebarLinkClass(string $current, array $pages): string {
        return in_array($current, $pages, true)
            ? 'admin-nav-active'
            : 'admin-nav-item';
    }
}
?>

<?php if ($_isManager): ?>
<style>
:root {
    --sb-accent:       #ea580c;
    --sb-accent-hover: #c2410c;
    --sb-active-bg:    rgba(234,88,12,0.18);
}
.admin-sidebar-logo { box-shadow: 0 2px 10px rgba(234,88,12,.45); }
.admin-sidebar-nav::-webkit-scrollbar-thumb { background: rgba(234,88,12,.4); }
</style>
<?php endif; ?>
<!-- ═══════════════════════════════════════════════════════
     ADMIN SIDEBAR  –  position:fixed, full-height, dark navy
     ═══════════════════════════════════════════════════════ -->
<aside id="adminSidebar" class="admin-sidebar" role="navigation" aria-label="Admin navigation">

    <!-- Brand header -->
    <div class="admin-sidebar-brand">
        <div class="admin-sidebar-logo">
            <i class="fas <?php echo $_isManager ? 'fa-user-tie' : 'fa-user-shield'; ?>"></i>
        </div>
        <span class="admin-sidebar-title"><?php echo $_isManager ? 'Manager Panel' : 'Admin Panel'; ?></span>
        <!-- Mobile close button -->
        <button id="sidebarClose" class="admin-sidebar-close md:hidden" aria-label="Close sidebar">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- Scrollable nav area -->
    <div class="admin-sidebar-nav">

        <!-- MAIN -->
        <p class="admin-nav-section">Main</p>
        <a href="<?php echo $dashboardLink; ?>"
           class="<?php echo sidebarLinkClass($currentPage, ['dashboard.php']); ?>">
            <i class="fas fa-chart-line admin-nav-icon"></i>
            <span>Dashboard</span>
        </a>

        <!-- MANAGEMENT -->
        <p class="admin-nav-section">Management</p>
        <a href="<?php echo $_adminBase; ?>inventory.php"
           class="<?php echo sidebarLinkClass($currentPage, ['inventory.php']); ?>">
            <i class="fas fa-box admin-nav-icon"></i>
            <span>Inventory</span>
        </a>
        <a href="<?php echo $_adminBase; ?>stock.php"
           class="<?php echo sidebarLinkClass($currentPage, ['stock.php']); ?>">
            <i class="fas fa-boxes admin-nav-icon"></i>
            <span>Stock</span>
        </a>
        <a href="<?php echo $_adminBase; ?>reservations.php"
           class="<?php echo sidebarLinkClass($currentPage, ['reservations.php']); ?>">
            <i class="fas fa-calendar admin-nav-icon"></i>
            <span>Reservations</span>
        </a>
<?php if (!$_isManager): ?>
        <a href="<?php echo $_adminBase; ?>categories.php"
           class="<?php echo sidebarLinkClass($currentPage, ['categories.php']); ?>">
            <i class="fas fa-tag admin-nav-icon"></i>
            <span>Categories</span>
        </a>
        <a href="<?php echo $_adminBase; ?>orders.php"
           class="<?php echo sidebarLinkClass($currentPage, ['orders.php']); ?>">
            <i class="fas fa-shopping-cart admin-nav-icon"></i>
            <span>Orders</span>
        </a>
        <a href="<?php echo $_adminBase; ?>users.php"
           class="<?php echo sidebarLinkClass($currentPage, ['users.php']); ?>">
            <i class="fas fa-users admin-nav-icon"></i>
            <span>Users</span>
        </a>
<?php endif; ?>

        <!-- REPORTS -->
        <p class="admin-nav-section">Reports</p>
        <a href="<?php echo $_adminBase; ?>sales-report.php"
           class="<?php echo sidebarLinkClass($currentPage, ['sales-report.php']); ?>">
            <i class="fas fa-chart-bar admin-nav-icon"></i>
            <span>Sales Report</span>
        </a>
<?php if (!$_isManager): ?>
        <a href="<?php echo $_adminBase; ?>analytics.php"
           class="<?php echo sidebarLinkClass($currentPage, ['analytics.php']); ?>">
            <i class="fas fa-chart-pie admin-nav-icon"></i>
            <span>Analytics</span>
        </a>
<?php endif; ?>

<?php if ($_isManager): ?>
        <!-- POS – manager shortcut -->
        <p class="admin-nav-section">Operations</p>
        <a href="<?php echo ($_sidebarDir === 'manager') ? '../worker/pos.php' : '../../pages/worker/pos.php'; ?>"
           class="admin-nav-item">
            <i class="fas fa-cash-register admin-nav-icon"></i>
            <span>POS</span>
        </a>
<?php else: ?>
        <!-- SYSTEM -->
        <p class="admin-nav-section">System</p>
        <a href="<?php echo $_adminBase; ?>settings.php"
           class="<?php echo sidebarLinkClass($currentPage, ['settings.php']); ?>">
            <i class="fas fa-cog admin-nav-icon"></i>
            <span>Settings</span>
        </a>
        <a href="<?php echo $_adminBase; ?>permissions.php"
           class="<?php echo sidebarLinkClass($currentPage, ['permissions.php']); ?>">
            <i class="fas fa-key admin-nav-icon"></i>
            <span>Permissions</span>
        </a>
<?php endif; ?>

    </div><!-- /.admin-sidebar-nav -->

    <!-- Bottom user bar -->
    <div class="admin-sidebar-footer">
        <div class="admin-sidebar-user">
            <i class="fas fa-user-circle text-xl text-gray-400"></i>
            <span class="truncate text-sm text-gray-300">
                <?php echo isset($_SESSION['user_name']) ? htmlspecialchars((string)$_SESSION['user_name']) : 'Admin'; ?>
            </span>
        </div>
    </div>

</aside>

<!-- Overlay (mobile) – positioned below the fixed nav -->
<div id="sidebarOverlay" class="admin-sidebar-overlay" style="top:var(--nav-height,64px)" aria-hidden="true"></div>

<!-- Sidebar JS initialisation – safe to call multiple times -->
<script>
(function () {
    'use strict';
    if (window.__adminSidebarInit) return;
    window.__adminSidebarInit = true;

    const sidebar  = document.getElementById('adminSidebar');
    const overlay  = document.getElementById('sidebarOverlay');
    const toggles  = document.querySelectorAll('#sidebarToggle, #sidebarToggleTop');
    const closeBtn = document.getElementById('sidebarClose');

    function openSidebar() {
        sidebar.classList.add('is-open');
        overlay.classList.add('is-visible');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        sidebar.classList.remove('is-open');
        overlay.classList.remove('is-visible');
        document.body.style.overflow = '';
    }

    toggles.forEach(btn => btn && btn.addEventListener('click', function () {
        sidebar.classList.contains('is-open') ? closeSidebar() : openSidebar();
    }));

    closeBtn && closeBtn.addEventListener('click', closeSidebar);
    overlay  && overlay.addEventListener('click', closeSidebar);

    // Close automatically on mobile when a nav link is clicked
    sidebar.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth < 768) closeSidebar();
        });
    });

    // Restore on desktop resize
    window.addEventListener('resize', function () {
        if (window.innerWidth >= 768) {
            sidebar.classList.remove('is-open');
            overlay.classList.remove('is-visible');
            document.body.style.overflow = '';
        }
    });
}());
</script>
