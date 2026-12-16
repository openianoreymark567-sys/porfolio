<?php
$baseUrl = base_path();

try {
    $unreadMessages = (int) Database::getInstance()->count('tbl_contactus', 'is_read = 0');
} catch (Exception $e) {
    $unreadMessages = 0;
}

$navGroups = [
    'Overview' => [
        ['index', '/dashboard/', 'fa-chart-pie', 'Dashboard'],
    ],
    'About you' => [
        ['profile', '/dashboard/pages/profile.php', 'fa-user-circle', 'Profile'],
        ['skills', '/dashboard/pages/skills.php', 'fa-layer-group', 'Skills'],
        ['education', '/dashboard/pages/education.php', 'fa-graduation-cap', 'Education'],
        ['experience', '/dashboard/pages/experience.php', 'fa-briefcase', 'Experience'],
    ],
    'Your work' => [
        ['projects', '/dashboard/pages/projects.php', 'fa-diagram-project', 'Projects'],
        ['services', '/dashboard/pages/services.php', 'fa-concierge-bell', 'Services'],
        ['gallery', '/dashboard/pages/gallery.php', 'fa-images', 'Gallery'],
        ['resources', '/dashboard/pages/resources.php', 'fa-file-arrow-down', 'Resources'],
    ],
    'Credibility' => [
        ['certifications', '/dashboard/pages/certifications.php', 'fa-certificate', 'Certifications'],
        ['achievements', '/dashboard/pages/achievements.php', 'fa-trophy', 'Achievements'],
        ['testimonials', '/dashboard/pages/testimonials.php', 'fa-quote-right', 'Testimonials'],
    ],
    'Inbox' => [
        ['contact', '/dashboard/pages/contact.php', 'fa-envelope', 'Messages', $unreadMessages],
    ],
];
if ($auth->isAdmin()) {
    $navGroups['Administration'] = [
        ['settings', '/dashboard/pages/settings.php', 'fa-palette', 'Appearance'],
        ['users', '/dashboard/pages/users.php', 'fa-users-gear', 'Users'],
    ];
}
?>
<div id="sidebarBackdrop" class="sidebar-backdrop" onclick="toggleSidebar(false)"></div>
<aside id="sidebar" class="app-sidebar" aria-label="Dashboard navigation">
    <div class="app-sidebar__brand">
        <a href="<?= $baseUrl ?>/dashboard/" class="flex items-center gap-3 min-w-0">
            <div class="app-logo"><i class="fas fa-cube"></i></div>
            <div class="min-w-0">
                <span class="block font-semibold text-sm leading-tight truncate" style="color: var(--dash-text);">Portfolio Studio</span>
                <span class="block text-[11px] text-gray-500">Content manager</span>
            </div>
        </a>
        <button class="lg:hidden app-icon-btn" onclick="toggleSidebar(false)" aria-label="Close menu"><i class="fas fa-times"></i></button>
    </div>

    <nav class="app-sidebar__nav">
        <?php foreach ($navGroups as $_navGroup => $_navItems): ?>
            <div class="app-nav-group">
                <p class="app-nav-label"><?= e($_navGroup) ?></p>
                <?php foreach ($_navItems as $_navItem):
                    [$_navKey, $_navHref, $_navIcon, $_navLabel] = $_navItem;
                    $_navBadge = $_navItem[4] ?? 0;
                    $_navActive = $currentPage === $_navKey;
                ?>
                    <a href="<?= $baseUrl . $_navHref ?>" class="app-nav-link <?= $_navActive ? 'is-active' : '' ?>" <?= $_navActive ? 'aria-current="page"' : '' ?>>
                        <i class="fas <?= $_navIcon ?>"></i>
                        <span class="flex-1"><?= e($_navLabel) ?></span>
                        <?php if ($_navBadge > 0): ?>
                            <span class="app-nav-badge" title="<?= $_navBadge ?> unread"><?= $_navBadge > 99 ? '99+' : $_navBadge ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; unset($_navGroup, $_navItems, $_navItem, $_navKey, $_navHref, $_navIcon, $_navLabel, $_navBadge, $_navActive); ?>
    </nav>

    <div class="app-sidebar__footer">
        <a href="<?= $baseUrl ?>/" target="_blank" rel="noopener" class="app-nav-link">
            <i class="fas fa-arrow-up-right-from-square"></i><span class="flex-1">View live site</span>
        </a>
        <div class="app-user">
            <div class="app-avatar"><?= e(strtoupper(mb_substr($user['name'] ?? 'A', 0, 1))) ?></div>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-medium truncate" style="color: var(--dash-text);"><?= e($user['name'] ?? 'Admin') ?></p>
                <p class="text-[11px] text-gray-500 truncate capitalize"><?= e($user['role'] ?? 'user') ?></p>
            </div>
            <form method="POST" action="<?= $baseUrl ?>/api/auth.php?action=logout" data-confirm="Sign out of the dashboard?" data-confirm-label="Sign out" data-confirm-tone="primary">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="logout" value="1">
                <button type="submit" class="app-icon-btn hover:!text-red-400" title="Sign out" aria-label="Sign out">
                    <i class="fas fa-right-from-bracket"></i>
                </button>
            </form>
        </div>
    </div>
</aside>
