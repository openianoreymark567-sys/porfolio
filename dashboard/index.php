<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/ActivityLog.php';
require_once __DIR__ . '/../classes/Profile.php';

$db = Database::getInstance();
$activityLog = new ActivityLog();
$profile = (new Profile())->getProfile() ?: [];

$count = function ($table, $where = '1') use ($db) {
    try { return (int)$db->count($table, $where); } catch (Exception $e) { return 0; }
};

$stats = [
    'projects' => $count('tbl_projects'),
    'published' => $count('tbl_projects', 'is_published = 1'),
    'skills' => $count('tbl_skills'),
    'services' => $count('tbl_services'),
    'messages' => $count('tbl_contactus'),
    'unread' => $count('tbl_contactus', 'is_read = 0'),
    'testimonials' => $count('tbl_testimonials'),
    'education' => $count('tbl_education'),
    'experience' => $count('tbl_experience'),
    'certifications' => $count('tbl_certifications'),
    'gallery' => $count('tbl_gallery'),
    'achievements' => $count('tbl_achievements'),
    'resources' => $count('tbl_resources'),
];

$recentActivity = $activityLog->getRecent(8);
$recentProjects = $db->fetchAll("SELECT id, title, featured_image, is_published, created_at FROM tbl_projects ORDER BY created_at DESC LIMIT 5");
$recentMessages = $db->fetchAll("SELECT id, name, email, subject, is_read, created_at FROM tbl_contactus ORDER BY created_at DESC LIMIT 5");

// Profile completeness checklist — tells the owner what is still missing on the public site
$checklist = [
    ['Profile photo', !empty($profile['featured_image']), 'pages/profile.php'],
    ['Name, tagline & bio', !empty($profile['fullname']) && !empty($profile['tagline']) && !empty($profile['description']), 'pages/profile.php'],
    ['Contact details', !empty($profile['email']) && !empty($profile['phone_num']), 'pages/profile.php'],
    ['Resume / CV uploaded', !empty($profile['cv_file']), 'pages/profile.php'],
    ['At least 3 published projects', $stats['published'] >= 3, 'pages/projects.php'],
    ['At least 5 skills', $stats['skills'] >= 5, 'pages/skills.php'],
    ['Work experience', $stats['experience'] > 0, 'pages/experience.php'],
    ['Services offered', $stats['services'] > 0, 'pages/services.php'],
    ['A testimonial', $stats['testimonials'] > 0, 'pages/testimonials.php'],
];
$done = count(array_filter($checklist, fn($c) => $c[1]));
$completion = (int) round($done / count($checklist) * 100);

function time_ago($datetime) {
    if (!$datetime) return '—';
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M j, Y', strtotime($datetime));
}

$activityIcons = [
    'login' => ['fa-right-to-bracket', 'text-emerald-400 bg-emerald-400/10'],
    'logout' => ['fa-right-from-bracket', 'text-gray-400 bg-gray-400/10'],
    'login_failed' => ['fa-triangle-exclamation', 'text-red-400 bg-red-400/10'],
];

$hour = (int)date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', trim($user['name'] ?? 'there'))[0];

$statCards = [
    ['Projects', $stats['projects'], 'fa-diagram-project', 'primary', 'pages/projects.php', $stats['published'] . ' published'],
    ['Messages', $stats['messages'], 'fa-envelope', 'cyan', 'pages/contact.php', $stats['unread'] > 0 ? $stats['unread'] . ' unread' : 'All read'],
    ['Skills', $stats['skills'], 'fa-layer-group', 'purple', 'pages/skills.php', null],
    ['Experience', $stats['experience'], 'fa-briefcase', 'blue', 'pages/experience.php', null],
    ['Education', $stats['education'], 'fa-graduation-cap', 'emerald', 'pages/education.php', null],
    ['Services', $stats['services'], 'fa-concierge-bell', 'pink', 'pages/services.php', null],
    ['Certifications', $stats['certifications'], 'fa-certificate', 'orange', 'pages/certifications.php', null],
    ['Gallery items', $stats['gallery'], 'fa-images', 'teal', 'pages/gallery.php', null],
    ['Achievements', $stats['achievements'], 'fa-trophy', 'yellow', 'pages/achievements.php', null],
    ['Testimonials', $stats['testimonials'], 'fa-quote-right', 'rose', 'pages/testimonials.php', null],
];
?>

<main class="flex-1 min-w-0 overflow-y-auto">
    <header class="bg-dark-900/50 border-b border-white/5 px-4 sm:px-6 py-3 flex items-center justify-between sticky top-0 z-30 backdrop-blur-xl">
        <div class="flex items-center gap-3 min-w-0">
            <button onclick="toggleSidebar()" class="lg:hidden app-icon-btn" aria-label="Open menu"><i class="fas fa-bars"></i></button>
            <div class="min-w-0">
                <h1 class="text-base sm:text-lg font-bold text-white leading-tight truncate"><?= $greeting ?>, <?= e($firstName) ?> 👋</h1>
                <p class="text-[11px] text-gray-500 hidden sm:block"><?= date('l, F j') ?> ·
                    <?php if ($stats['unread'] > 0): ?>
                        <a href="pages/contact.php" class="text-primary-400 hover:underline"><?= $stats['unread'] ?> unread message<?= $stats['unread'] === 1 ? '' : 's' ?></a>
                    <?php else: ?>no unread messages<?php endif; ?>
                </p>
            </div>
        </div>
        <a href="<?= $baseUrl ?>/" target="_blank" rel="noopener" class="hidden sm:inline-flex items-center gap-2 text-sm text-gray-400 hover:text-white px-3 py-1.5 rounded-lg border border-white/10 hover:bg-white/5 transition-all flex-shrink-0">
            <i class="fas fa-arrow-up-right-from-square text-xs"></i>View site
        </a>
    </header>

    <div class="overview">
        <!-- Stats: one compact row -->
        <section class="overview-stats" aria-label="Content summary">
            <?php foreach ($statCards as [$label, $value, $icon, $color, $href, $hint]): ?>
                <a href="<?= $href ?>" class="stat-tile hover:border-<?= $color ?>-500/40" title="<?= e($label . ($hint ? ' — ' . $hint : '')) ?>">
                    <span class="stat-tile__ico bg-<?= $color ?>-500/10 text-<?= $color ?>-400"><i class="fas <?= $icon ?>"></i></span>
                    <span class="min-w-0">
                        <span class="stat-tile__num" data-count="<?= $value ?>"><?= $value ?></span>
                        <span class="stat-tile__label"><?= $label ?></span>
                    </span>
                    <?php if ($hint && str_contains($hint, 'unread')): ?><span class="stat-tile__dot" aria-label="<?= e($hint) ?>"></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </section>

        <!-- Three panels that share the remaining height -->
        <div class="overview-panels">
            <!-- Column 1: completeness + quick actions -->
            <section class="overview-card panel">
                <div class="panel__head">
                    <h2>Portfolio completeness</h2>
                    <span class="text-sm font-semibold <?= $completion === 100 ? 'text-emerald-400' : 'text-primary-400' ?>"><?= $completion ?>%</span>
                </div>
                <div class="panel__body">
                    <div class="progress-track mb-3"><div class="progress-fill" style="width: <?= $completion ?>%"></div></div>
                    <ul class="checklist">
                        <?php foreach ($checklist as [$label, $ok, $href]): ?>
                            <li>
                                <a href="<?= $href ?>" class="<?= $ok ? 'is-done' : '' ?>">
                                    <i class="<?= $ok ? 'fas fa-circle-check text-emerald-400' : 'far fa-circle text-gray-500' ?>"></i>
                                    <span><?= e($label) ?></span>
                                    <?php if (!$ok): ?><em>Add <i class="fas fa-arrow-right text-[9px]"></i></em><?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <h3 class="panel__sub">Quick actions</h3>
                    <div class="quick-grid">
                        <?php
                        $actions = [
                            ['New project', 'fa-plus', 'primary', 'pages/projects.php?new=1'],
                            ['Messages', 'fa-reply', 'cyan', 'pages/contact.php'],
                            ['Profile', 'fa-user-pen', 'purple', 'pages/profile.php'],
                            ['New skill', 'fa-layer-group', 'emerald', 'pages/skills.php?new=1'],
                            ['Experience', 'fa-briefcase', 'blue', 'pages/experience.php?new=1'],
                            ['Gallery', 'fa-image', 'pink', 'pages/gallery.php?new=1'],
                        ];
                        foreach ($actions as [$title, $icon, $color, $href]): ?>
                            <a href="<?= $href ?>" class="quick-btn">
                                <span class="bg-<?= $color ?>-500/10 text-<?= $color ?>-400"><i class="fas <?= $icon ?>"></i></span><?= e($title) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- Column 2: recent projects -->
            <section class="overview-card panel">
                <div class="panel__head">
                    <h2>Recent projects</h2>
                    <a href="pages/projects.php" class="text-primary-400 text-xs hover:underline">View all</a>
                </div>
                <ul class="panel__body panel__list">
                    <?php foreach ($recentProjects as $project): ?>
                        <li>
                            <a href="pages/projects.php" class="list-row">
                                <?php if (!empty($project['featured_image'])): ?>
                                    <img src="<?= $baseUrl . '/' . e($project['featured_image']) ?>" alt="" class="w-10 h-8 rounded-md object-cover flex-shrink-0 border border-white/10" loading="lazy">
                                <?php else: ?>
                                    <span class="w-10 h-8 rounded-md bg-primary-500/10 flex items-center justify-center flex-shrink-0"><i class="fas fa-code text-primary-400 text-xs"></i></span>
                                <?php endif; ?>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm text-white truncate"><?= e(trim($project['title'])) ?></span>
                                    <span class="block text-[11px] text-gray-500"><?= time_ago($project['created_at']) ?></span>
                                </span>
                                <span class="text-[10px] px-2 py-0.5 rounded-full flex-shrink-0 <?= $project['is_published'] ? 'bg-emerald-400/10 text-emerald-400' : 'bg-amber-400/10 text-amber-400' ?>">
                                    <?= $project['is_published'] ? 'Live' : 'Draft' ?>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <?php if (empty($recentProjects)): ?>
                        <li class="empty">No projects yet. <a href="pages/projects.php?new=1" class="text-primary-400 hover:underline">Add one</a></li>
                    <?php endif; ?>
                </ul>
            </section>

            <!-- Column 3: messages + activity -->
            <div class="panel-stack">
                <section class="overview-card panel">
                    <div class="panel__head">
                        <h2>Latest messages</h2>
                        <a href="pages/contact.php" class="text-primary-400 text-xs hover:underline">Inbox</a>
                    </div>
                    <ul class="panel__body panel__list">
                        <?php foreach ($recentMessages as $msg): ?>
                            <li>
                                <a href="pages/contact.php?view=<?= (int)$msg['id'] ?>" class="list-row">
                                    <span class="w-8 h-8 rounded-full bg-cyan-500/10 flex items-center justify-center flex-shrink-0 text-cyan-400 text-xs font-semibold"><?= e(strtoupper(mb_substr($msg['name'], 0, 1))) ?></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm truncate <?= $msg['is_read'] ? 'text-gray-300' : 'text-white font-semibold' ?>"><?= e($msg['name']) ?></span>
                                        <span class="block text-[11px] text-gray-500 truncate"><?= e($msg['subject']) ?></span>
                                    </span>
                                    <span class="text-[10px] text-gray-500 flex-shrink-0"><?= time_ago($msg['created_at']) ?></span>
                                    <?php if (!$msg['is_read']): ?><span class="w-2 h-2 rounded-full bg-primary-500 flex-shrink-0" title="Unread"></span><?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                        <?php if (empty($recentMessages)): ?>
                            <li class="empty">No messages yet.</li>
                        <?php endif; ?>
                    </ul>
                </section>

                <section class="overview-card panel">
                    <div class="panel__head">
                        <h2>Recent activity</h2>
                        <span class="text-[11px] text-gray-500">Sign-ins</span>
                    </div>
                    <ul class="panel__body panel__list">
                        <?php foreach ($recentActivity as $activity):
                            [$icon, $cls] = $activityIcons[$activity['action']] ?? ['fa-circle-dot', 'text-primary-400 bg-primary-500/10'];
                        ?>
                            <li class="list-row">
                                <span class="w-7 h-7 rounded-md flex items-center justify-center flex-shrink-0 <?= $cls ?>"><i class="fas <?= $icon ?> text-[10px]"></i></span>
                                <span class="min-w-0 flex-1 text-xs text-gray-300 truncate" title="<?= e($activity['description']) ?>"><?= e($activity['description']) ?></span>
                                <span class="text-[10px] text-gray-500 flex-shrink-0" title="<?= e($activity['created_at']) ?>"><?= time_ago($activity['created_at']) ?></span>
                            </li>
                        <?php endforeach; ?>
                        <?php if (empty($recentActivity)): ?>
                            <li class="empty">No activity yet.</li>
                        <?php endif; ?>
                    </ul>
                </section>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
