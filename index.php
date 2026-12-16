<?php
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Profile.php';
require_once __DIR__ . '/classes/Skill.php';
require_once __DIR__ . '/classes/Education.php';
require_once __DIR__ . '/classes/Experience.php';
require_once __DIR__ . '/classes/Project.php';
require_once __DIR__ . '/classes/Service.php';
require_once __DIR__ . '/classes/Certification.php';
require_once __DIR__ . '/classes/Testimonial.php';
require_once __DIR__ . '/classes/Achievement.php';
require_once __DIR__ . '/classes/Contact.php';
require_once __DIR__ . '/classes/Gallery.php';
require_once __DIR__ . '/classes/Settings.php';

Auth::startSession();
$baseUrl = base_path();
header('Cache-Control: no-cache, must-revalidate');

// ------------------------------------------------------------------
// Helpers
// ------------------------------------------------------------------
function safe_color($value, $fallback) {
    return (is_string($value) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $value)) ? $value : $fallback;
}
function valid_date($date) {
    return $date && $date !== '0000-00-00' && strtotime($date) !== false && (int)date('Y', strtotime($date)) > 1900;
}
function fmt_date($date, $format = 'M Y') {
    return valid_date($date) ? date($format, strtotime($date)) : '';
}
/** Tags may be stored as a JSON array or a comma-separated string. */
function parse_tags($raw) {
    if (empty($raw)) return [];
    $tags = json_decode($raw, true);
    if (!is_array($tags)) $tags = explode(',', $raw);
    return array_values(array_filter(array_map(fn($t) => trim((string)$t), $tags), 'strlen'));
}
function asset_url($path) {
    global $baseUrl;
    if (!$path) return '';
    if (preg_match('#^https?://#i', $path)) return $path;
    return $baseUrl . '/' . ltrim($path, '/');
}
function safe_url($url) {
    return preg_match('#^(https?:|mailto:|tel:)#i', (string)$url) ? $url : '';
}
function is_video($path) {
    return (bool)preg_match('/\.(mp4|webm|ogg)$/i', (string)$path);
}

// ------------------------------------------------------------------
// Site settings & content
// ------------------------------------------------------------------
$siteSettings = (new Settings())->getAll();
$primaryColor = safe_color($siteSettings['primary_color'] ?? null, '#6366f1');
$accentColor = safe_color($siteSettings['accent_color'] ?? null, '#8b5cf6');
$bgColor = safe_color($siteSettings['bg_color'] ?? null, '#0b1020');
$textColor = safe_color($siteSettings['text_color'] ?? null, '#e5e9f2');
$fontFamily = preg_match('/^[A-Za-z0-9 ]{2,40}$/', $siteSettings['font_family'] ?? '') ? $siteSettings['font_family'] : 'Inter';

$profile = (new Profile())->getProfile() ?: [];
$allSkills = (new Skill())->findAll("FIELD(proficiency, 'expert', 'advanced', 'intermediate', 'beginner'), skills_name ASC");
$education = (new Education())->getTimeline();
$experience = (new Experience())->getTimeline();
$projects = (new Project())->getPublished();
$services = (new Service())->getOrdered();
$certifications = (new Certification())->getActive();
$testimonials = (new Testimonial())->findAll('is_featured DESC, rating DESC, created_at DESC');
$achievements = (new Achievement())->findAll('achievement_date DESC');
$galleryModel = new Gallery();
$trainings = $galleryModel->getByCategory('training');
$collections = $galleryModel->getByCategory('collection');

$name = trim($profile['fullname'] ?? '') ?: 'Portfolio';
$firstName = explode(' ', $name)[0];
$initials = strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', $name), 0, 2))));
$tagline = trim($profile['tagline'] ?? '');
$roles = array_values(array_filter(array_map('trim', explode(',', $tagline)))) ?: ['Developer'];
$bio = trim($profile['description'] ?? '');
$bioShort = mb_strlen($bio) > 190 ? rtrim(mb_substr($bio, 0, mb_strrpos(mb_substr($bio, 0, 190), ' '))) . '…' : $bio;
$photo = asset_url($profile['featured_image'] ?? '');
$cvUrl = asset_url($profile['cv_file'] ?? '');
$years = (int)($profile['year_experience'] ?? 0);

$socials = array_filter([
    'linkedin' => ['url' => safe_url($profile['linkedin_url'] ?? ''), 'icon' => 'fab fa-linkedin-in', 'label' => 'LinkedIn'],
    'github' => ['url' => safe_url($profile['github_url'] ?? ''), 'icon' => 'fab fa-github', 'label' => 'GitHub'],
    'scholar' => ['url' => safe_url($profile['google_scholar_url'] ?? ''), 'icon' => 'fas fa-graduation-cap', 'label' => 'Google Scholar'],
], fn($s) => $s['url'] !== '');

// Skills grouped by level, strongest first
$levels = [
    'expert' => ['Expert', 4, 'fa-crown'],
    'advanced' => ['Advanced', 3, 'fa-bolt'],
    'intermediate' => ['Intermediate', 2, 'fa-seedling'],
    'beginner' => ['Learning', 1, 'fa-book-open'],
];
$skillGroups = [];
foreach ($allSkills as $skill) {
    $lvl = isset($levels[$skill['proficiency']]) ? $skill['proficiency'] : 'intermediate';
    $skillGroups[$lvl][] = $skill;
}

// Project filters
$projectTags = [];
foreach ($projects as $i => $p) {
    $projects[$i]['_tags'] = parse_tags($p['tags'] ?? '');
    $gallery = json_decode($p['gallery_images'] ?? '', true);
    $projects[$i]['_gallery'] = is_array($gallery) ? array_values(array_filter($gallery)) : [];
    foreach ($projects[$i]['_tags'] as $t) {
        $key = mb_strtolower($t);
        $projectTags[$key] = ['label' => $t, 'count' => ($projectTags[$key]['count'] ?? 0) + 1];
    }
}

// ------------------------------------------------------------------
// Contact form (POST → redirect → GET, so refreshing never re-sends)
// ------------------------------------------------------------------
$contactErrors = [];
$old = ['name' => '', 'email' => '', 'subject' => '', 'body' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    foreach ($old as $k => $_) $old[$k] = trim((string)($_POST[$k] ?? ''));

    $isBot = !empty($_POST['website']) || (time() - (int)($_POST['form_ts'] ?? 0)) < 3;
    $tooSoon = isset($_SESSION['last_contact']) && time() - $_SESSION['last_contact'] < 30;

    if (!Auth::verifyCsrf()) $contactErrors['form'] = 'The form expired. Please send your message again.';
    if ($old['name'] === '' || mb_strlen($old['name']) > 100) $contactErrors['name'] = 'Please enter your name.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $contactErrors['email'] = 'Please enter a valid email address.';
    if ($old['subject'] === '' || mb_strlen($old['subject']) > 150) $contactErrors['subject'] = 'Please add a short subject.';
    if (mb_strlen($old['body']) < 10) $contactErrors['body'] = 'Your message should be at least 10 characters.';
    if (mb_strlen($old['body']) > 5000) $contactErrors['body'] = 'Please keep your message under 5000 characters.';
    if ($tooSoon && !$contactErrors) $contactErrors['form'] = 'You just sent a message. Please wait a moment before sending another.';

    if (!$contactErrors) {
        if (!$isBot) {
            (new Contact())->create([
                'name' => strip_tags($old['name']),
                'email' => $old['email'],
                'subject' => strip_tags($old['subject']),
                'body' => $old['body'],
                'is_read' => 0,
            ]);
            $_SESSION['last_contact'] = time();
        }
        header('Location: ' . $baseUrl . '/?sent=1#contact');
        exit;
    }
}
$contactSent = isset($_GET['sent']);

$navItems = ['about' => 'About', 'skills' => 'Skills', 'journey' => 'Journey', 'projects' => 'Projects', 'services' => 'Services'];
if ($certifications || $achievements) $navItems['recognition'] = 'Recognition';
if ($trainings || $collections) $navItems['gallery'] = 'Gallery';
if ($testimonials) $navItems['testimonials'] = 'Reviews';
$navItems['contact'] = 'Contact';

$metaDescription = $bioShort ?: ($name . ' — ' . $tagline);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" class="no-js">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($name) ?><?= $tagline ? ' — ' . e($tagline) : '' ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <meta property="og:title" content="<?= e($name) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <meta property="og:type" content="website">
    <?php if ($photo): ?><meta property="og:image" content="<?= e(Config::getInstance()->getBaseUrl() . '/' . ltrim($profile['featured_image'], '/')) ?>"><?php endif; ?>
    <meta name="theme-color" content="<?= $bgColor ?>">
    <script>
        // Apply the saved theme before first paint (no flash)
        (function () {
            var d = document.documentElement;
            d.classList.remove('no-js');
            var t = localStorage.getItem('theme');
            if (!t) t = window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
            d.setAttribute('data-theme', t);
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=<?= urlencode($fontFamily) ?>:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/landing.css?v=<?= filemtime(__DIR__ . '/assets/css/landing.css') ?>">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/landing-sections.css?v=<?= filemtime(__DIR__ . '/assets/css/landing-sections.css') ?>">
    <style>
        :root {
            --primary: <?= $primaryColor ?>;
            --accent: <?= $accentColor ?>;
            --font-body: '<?= $fontFamily ?>', system-ui, sans-serif;
        }
        :root:not([data-theme="light"]) { --bg: <?= $bgColor ?>; --text: <?= $textColor ?>; }
    </style>
</head>
<body>
<a href="#main" class="skip-link">Skip to content</a>

<!-- ============ Navigation ============ -->
<header class="site-nav" id="navbar">
    <div class="container">
        <a href="#top" class="brand" aria-label="<?= e($name) ?> — home">
            <span class="brand-mark"><?= e($initials) ?></span>
            <span class="hidden-sm"><?= e($name) ?></span>
        </a>
        <nav class="nav-links" aria-label="Main">
            <?php foreach ($navItems as $id => $label): ?>
                <a href="#<?= $id ?>" data-nav="<?= $id ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="nav-actions">
            <a href="<?= $baseUrl ?>/dashboard/login.php" class="btn btn-ghost btn-sm nav-login" title="Sign in to the dashboard"><i class="fas fa-right-to-bracket"></i><span>Login</span></a>
            <button class="icon-btn" id="themeToggle" type="button" aria-label="Switch to light theme" title="Toggle theme">
                <i class="fas fa-sun" id="themeIcon"></i>
            </button>
            <?php if ($cvUrl): ?>
                <a href="<?= e($cvUrl) ?>" class="btn btn-primary btn-sm nav-resume" download="<?= e(preg_replace('/\s+/', '_', $name)) ?>_Resume.<?= e(pathinfo($profile['cv_file'], PATHINFO_EXTENSION)) ?>">
                    <i class="fas fa-download"></i> Resume
                </a>
            <?php else: ?>
                <a href="#contact" class="btn btn-primary btn-sm nav-resume"><i class="fas fa-paper-plane"></i> Hire me</a>
            <?php endif; ?>
            <button class="icon-btn menu-btn" id="menuBtn" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="mobileMenu">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </div>
</header>
<div class="mobile-menu" id="mobileMenu">
    <nav aria-label="Mobile">
        <?php foreach ($navItems as $id => $label): ?>
            <a href="#<?= $id ?>" data-nav="<?= $id ?>"><?= $label ?></a>
        <?php endforeach; ?>
        <?php if ($cvUrl): ?>
            <a href="<?= e($cvUrl) ?>" download><i class="fas fa-download"></i>&nbsp; Download resume</a>
        <?php endif; ?>
        <a href="<?= $baseUrl ?>/dashboard/login.php" class="mobile-login"><i class="fas fa-right-to-bracket"></i>&nbsp; Login</a>
    </nav>
</div>

<main id="main">
<?php
// ---------- helpers for the sections below ----------
/** Icon + brand color for a skill name (falls back to a generic code icon). */
function skill_icon($name) {
    $n = mb_strtolower($name);
    $map = [
        'php' => ['fab fa-php', '#8892bf'], 'laravel' => ['fab fa-laravel', '#ff2d20'],
        'javascript' => ['fab fa-js', '#f7df1e'], 'typescript' => ['fab fa-js', '#3178c6'],
        'react' => ['fab fa-react', '#61dafb'], 'vue' => ['fab fa-vuejs', '#42b883'],
        'angular' => ['fab fa-angular', '#dd0031'], 'node' => ['fab fa-node-js', '#68a063'],
        'python' => ['fab fa-python', '#4b8bbe'], 'java' => ['fab fa-java', '#f89820'],
        'html' => ['fab fa-html5', '#e34f26'], 'css' => ['fab fa-css3-alt', '#264de4'],
        'tailwind' => ['fas fa-wind', '#38bdf8'], 'bootstrap' => ['fab fa-bootstrap', '#7952b3'],
        'git' => ['fab fa-git-alt', '#f05032'], 'github' => ['fab fa-github', '#a3a3a3'],
        'mysql' => ['fas fa-database', '#00a6d6'], 'sql' => ['fas fa-database', '#00a6d6'],
        'mongo' => ['fas fa-leaf', '#47a248'], 'docker' => ['fab fa-docker', '#2496ed'],
        'figma' => ['fab fa-figma', '#f24e1e'], 'photoshop' => ['fas fa-image', '#31a8ff'],
        'illustrator' => ['fas fa-pen-nib', '#ff9a00'], 'premier' => ['fas fa-film', '#9999ff'],
        'after effects' => ['fas fa-wand-magic-sparkles', '#9999ff'], 'canva' => ['fas fa-shapes', '#00c4cc'],
        'data' => ['fas fa-chart-pie', '#22c55e'], 'excel' => ['fas fa-table', '#21a366'],
        'full-stack' => ['fas fa-layer-group', '#a78bfa'], 'android' => ['fab fa-android', '#3ddc84'],
        'flutter' => ['fas fa-mobile-screen', '#02569b'], 'wordpress' => ['fab fa-wordpress', '#21759b'],
        'design' => ['fas fa-palette', '#ec4899'], 'research' => ['fas fa-microscope', '#10b981'],
    ];
    foreach ($map as $key => $icon) {
        if (str_contains($n, $key)) return $icon;
    }
    return ['fas fa-code', '#818cf8'];
}
/** Human readable length of a period, e.g. "2 yrs 3 mos". */
function duration_label($start, $end = null) {
    if (!valid_date($start)) return '';
    $a = new DateTime($start);
    $b = valid_date($end) ? new DateTime($end) : new DateTime();
    $d = $a->diff($b);
    $parts = [];
    if ($d->y) $parts[] = $d->y . ' yr' . ($d->y > 1 ? 's' : '');
    if ($d->m) $parts[] = $d->m . ' mo' . ($d->m > 1 ? 's' : '');
    return $parts ? implode(' ', $parts) : '< 1 mo';
}
/** Icon, color and a one-line summary for each role in the tagline. */
function role_meta($role) {
    $r = mb_strtolower($role);
    $roles = [
        'develop' => ['fa-code', '#6366f1', 'Building web and mobile applications from idea to launch.'],
        'program' => ['fa-code', '#6366f1', 'Writing clean, maintainable software.'],
        'engineer' => ['fa-gears', '#6366f1', 'Designing reliable software systems.'],
        'design' => ['fa-palette', '#ec4899', 'Layouts, branding and visual identity that stand out.'],
        'research' => ['fa-microscope', '#10b981', 'Investigating problems and sharing findings.'],
        'analy' => ['fa-chart-line', '#f59e0b', 'Turning raw data into clear, useful insights.'],
        'teach' => ['fa-chalkboard-user', '#06b6d4', 'Helping others learn and grow.'],
        'video' => ['fa-video', '#8b5cf6', 'Editing and producing engaging video.'],
    ];
    foreach ($roles as $key => $meta) {
        if (str_contains($r, $key)) return $meta;
    }
    return ['fa-star', '#8b5cf6', ''];
}

$levelMeta = [
    'expert' => ['Expert', 95, '#f59e0b', 'fa-crown'],
    'advanced' => ['Advanced', 80, '#8b5cf6', 'fa-bolt'],
    'intermediate' => ['Intermediate', 60, '#06b6d4', 'fa-seedling'],
    'beginner' => ['Learning', 35, '#10b981', 'fa-book-open'],
];
$journeyColors = ['#6366f1', '#ec4899', '#10b981', '#f59e0b', '#06b6d4', '#8b5cf6'];

// Orbiting icons in the hero: role icons on the inner ring, top skills on the outer ring
$heroRoleIcons = array_map(fn($r) => role_meta($r), array_slice($roles, 0, 4));
$heroSkillIcons = [];
foreach ($allSkills as $s) {
    $ic = skill_icon($s['skills_name']);
    if ($ic[0] !== 'fas fa-code' && !isset($heroSkillIcons[$ic[0]])) $heroSkillIcons[$ic[0]] = $ic + [2 => $s['skills_name']];
    if (count($heroSkillIcons) >= 6) break;
}
foreach ([['fab fa-html5', '#e34f26', 'HTML'], ['fab fa-css3-alt', '#264de4', 'CSS'], ['fab fa-git-alt', '#f05032', 'Git'], ['fas fa-database', '#00a6d6', 'Databases']] as $fill) {
    if (count($heroSkillIcons) >= 6) break;
    if (!isset($heroSkillIcons[$fill[0]])) $heroSkillIcons[$fill[0]] = $fill;
}
$heroSkillIcons = array_values($heroSkillIcons);

$expYears = 0;
foreach ($experience as $x) {
    if (valid_date($x['str_date'])) $expYears = max($expYears, (int)date('Y') - (int)date('Y', strtotime($x['str_date'])));
}
?>
<!-- ============ Hero ============ -->
<section class="hero" id="top">
    <div class="hero-bg" aria-hidden="true">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
        <div class="grid-lines"></div>
    </div>
    <div class="container">
        <div>
            <span class="status-pill"><span class="status-dot"></span>Available for new projects</span>
            <p class="hero-hello">Hi there, I'm</p>
            <h1 class="hero-name"><?= e($name) ?></h1>
            <p class="hero-role" aria-label="<?= e(implode(', ', $roles)) ?>">
                <span aria-hidden="true"><span class="typed" id="typedRole" data-roles='<?= e(json_encode($roles)) ?>'><?= e($roles[0]) ?></span><span class="caret"></span></span>
            </p>
            <?php if ($bioShort): ?>
                <p class="hero-lead"><?= e($bioShort) ?></p>
            <?php endif; ?>
            <div class="hero-ctas">
                <a href="#projects" class="btn btn-primary"><i class="fas fa-rocket"></i> View my work</a>
                <a href="#contact" class="btn btn-outline"><i class="fas fa-paper-plane"></i> Let's talk</a>
            </div>
            <?php if ($socials): ?>
                <div class="hero-socials">
                    <?php foreach ($socials as $s): ?>
                        <a href="<?= e($s['url']) ?>" class="icon-btn" target="_blank" rel="noopener noreferrer" aria-label="<?= e($s['label']) ?>" title="<?= e($s['label']) ?>"><i class="<?= $s['icon'] ?>"></i></a>
                    <?php endforeach; ?>
                    <?php if (!empty($profile['email'])): ?>
                        <a href="mailto:<?= e($profile['email']) ?>" class="icon-btn" aria-label="Email" title="Email"><i class="fas fa-envelope"></i></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="hero-stats">
                <div class="stat"><div class="stat-value"><span data-count="<?= $years ?>">0</span>+</div><div class="stat-label">Years experience</div></div>
                <div class="stat"><div class="stat-value" data-count="<?= count($projects) ?>">0</div><div class="stat-label">Projects</div></div>
                <div class="stat"><div class="stat-value" data-count="<?= count($allSkills) ?>">0</div><div class="stat-label">Skills</div></div>
                <div class="stat"><div class="stat-value" data-count="<?= count($certifications) + count($trainings) ?>">0</div><div class="stat-label">Certificates</div></div>
            </div>
        </div>

        <!-- Animated icon visual (replaces the photo) -->
        <div class="hero-visual" id="heroVisual" aria-hidden="true">
            <div class="orbit-track"></div>
            <div class="orbit orbit-outer" style="--dur: 60s">
                <?php $n = max(1, count($heroSkillIcons)); foreach ($heroSkillIcons as $i => [$icon, $color, $label]): ?>
                    <span class="orbit-item" style="--a: <?= round(360 / $n * $i) ?>deg; --r: var(--r-outer); --c: <?= $color ?>">
                        <span class="orbit-icon" title="<?= e($label) ?>"><i class="<?= $icon ?>"></i></span>
                    </span>
                <?php endforeach; ?>
            </div>
            <div class="core">
                <span class="core-ring"></span>
                <div class="core-inner"><i class="fas fa-laptop-code"></i></div>
            </div>
        </div>
    </div>
    <a href="#about" class="scroll-cue" aria-label="Scroll to About"><span></span>Scroll</a>
</section>

<!-- ============ About ============ -->
<section class="section" id="about">
    <div class="container about-grid">
        <div class="about-visual reveal">
            <div class="about-photo-ring">
                <div class="frame">
                    <?php if ($photo): ?>
                        <img src="<?= e($photo) ?>" alt="Portrait of <?= e($name) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="initials"><?= e($initials) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($years > 0): ?>
                <div class="about-badge badge-exp"><strong><?= $years ?>+</strong><span>Years of<br>experience</span></div>
            <?php endif; ?>
        </div>

        <div class="reveal">
            <span class="eyebrow">About me</span>
            <h2 class="section-title">Turning ideas into <span class="gradient-text">useful, beautiful work</span></h2>

            <div class="about-tabs" role="tablist" aria-label="About me">
                <button class="about-tab is-active" role="tab" aria-selected="true" data-about="story"><i class="fas fa-book-open"></i> My story</button>
                <button class="about-tab" role="tab" aria-selected="false" data-about="roles"><i class="fas fa-briefcase"></i> What I do</button>
                <button class="about-tab" role="tab" aria-selected="false" data-about="info"><i class="fas fa-id-card"></i> Quick facts</button>
            </div>

            <div class="about-panel" data-panel="story" role="tabpanel">
                <div class="about-bio">
                    <?php foreach (preg_split('/\n\s*\n/', $bio ?: 'Profile description coming soon.') as $para): ?>
                        <p><?= nl2br(e(trim($para))) ?></p>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="about-panel" data-panel="roles" role="tabpanel" hidden>
                <div class="role-grid">
                    <?php foreach ($roles as $role): [$icon, $color, $blurb] = role_meta($role); ?>
                        <div class="role-card" style="--c: <?= $color ?>">
                            <span class="role-ico"><i class="fas <?= $icon ?>"></i></span>
                            <div>
                                <h4><?= e($role) ?></h4>
                                <?php if ($blurb): ?><p><?= e($blurb) ?></p><?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="about-panel" data-panel="info" role="tabpanel" hidden>
                <div class="info-grid" style="margin-top:0">
                    <?php if (!empty($profile['address'])): ?>
                        <div class="card info-item" style="--c:#ec4899"><span class="ico"><i class="fas fa-location-dot"></i></span><div class="min-w-0"><small>Location</small><span><?= e($profile['address']) ?></span></div></div>
                    <?php endif; ?>
                    <?php if (!empty($profile['email'])): ?>
                        <a href="mailto:<?= e($profile['email']) ?>" class="card card-hover info-item" style="--c:#6366f1"><span class="ico"><i class="fas fa-envelope"></i></span><div class="min-w-0"><small>Email</small><span><?= e($profile['email']) ?></span></div></a>
                    <?php endif; ?>
                    <?php if (!empty($profile['phone_num'])): ?>
                        <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $profile['phone_num'])) ?>" class="card card-hover info-item" style="--c:#10b981"><span class="ico"><i class="fas fa-phone"></i></span><div class="min-w-0"><small>Phone</small><span><?= e($profile['phone_num']) ?></span></div></a>
                    <?php endif; ?>
                    <div class="card info-item" style="--c:#f59e0b"><span class="ico"><i class="fas fa-award"></i></span><div class="min-w-0"><small>Certificates</small><span><?= count($certifications) + count($trainings) ?> earned</span></div></div>
                    <div class="card info-item" style="--c:#06b6d4"><span class="ico"><i class="fas fa-layer-group"></i></span><div class="min-w-0"><small>Skills</small><span><?= count($allSkills) ?> tools &amp; disciplines</span></div></div>
                    <div class="card info-item" style="--c:#8b5cf6"><span class="ico"><i class="fas fa-handshake"></i></span><div class="min-w-0"><small>Open to</small><span>Freelance &amp; full-time</span></div></div>
                </div>
            </div>

            <div class="hero-ctas" style="margin-top:1.75rem">
                <?php if ($cvUrl): ?>
                    <a href="<?= e($cvUrl) ?>" class="btn btn-primary" download><i class="fas fa-file-arrow-down"></i> Download resume</a>
                <?php endif; ?>
                <a href="#contact" class="btn btn-outline"><i class="fas fa-comments"></i> Work with me</a>
                <?php foreach ($socials as $s): ?>
                    <a href="<?= e($s['url']) ?>" class="icon-btn" target="_blank" rel="noopener noreferrer" aria-label="<?= e($s['label']) ?>" title="<?= e($s['label']) ?>"><i class="<?= $s['icon'] ?>"></i></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- ============ Skills ============ -->
<?php if ($allSkills): ?>
<section class="section section-alt" id="skills">
    <div class="container">
        <div class="section-head center reveal">
            <span class="eyebrow">Skills</span>
            <h2 class="section-title">My <span class="gradient-text">toolkit</span></h2>
            <p class="section-sub">Tools and disciplines I use day to day. Filter by level or search for a skill.</p>
        </div>

        <div class="skills-toolbar reveal">
            <div class="skill-filters" role="toolbar" aria-label="Filter skills by level">
                <button class="skill-filter is-active" data-level="all" aria-pressed="true">All <span><?= count($allSkills) ?></span></button>
                <?php foreach ($levelMeta as $key => [$label, $pct, $color, $icon]): if (empty($skillGroups[$key])) continue; ?>
                    <button class="skill-filter" data-level="<?= $key ?>" aria-pressed="false" style="--c: <?= $color ?>"><i class="fas <?= $icon ?>"></i> <?= $label ?> <span><?= count($skillGroups[$key]) ?></span></button>
                <?php endforeach; ?>
            </div>
            <label class="skill-search">
                <i class="fas fa-magnifying-glass"></i>
                <input type="search" id="skillSearch" placeholder="Search skills…" aria-label="Search skills">
            </label>
        </div>

        <div class="skills-grid reveal-stagger" id="skillsGrid">
            <?php foreach ($allSkills as $skill):
                $lvl = isset($levelMeta[$skill['proficiency']]) ? $skill['proficiency'] : 'intermediate';
                [$lvlLabel, $pct, $lvlColor] = $levelMeta[$lvl];
                [$icon, $brand] = skill_icon($skill['skills_name']);
            ?>
                <article class="skill-card" data-level="<?= $lvl ?>" data-name="<?= e(mb_strtolower($skill['skills_name'])) ?>" style="--brand: <?= $brand ?>; --lvl: <?= $lvlColor ?>; --pct: <?= $pct ?>%" tabindex="0">
                    <div class="skill-top">
                        <span class="skill-ico"><i class="<?= $icon ?>"></i></span>
                        <span class="skill-level"><?= $lvlLabel ?></span>
                    </div>
                    <h3><?= e($skill['skills_name']) ?></h3>
                    <?php if (!empty($skill['description'])): ?><p><?= e($skill['description']) ?></p><?php endif; ?>
                    <div class="skill-bar" role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pct ?>" aria-label="<?= e($skill['skills_name']) ?> proficiency"><span></span></div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="empty-state" id="skillsEmpty" hidden>No skills match your search.</p>
    </div>
</section>
<?php endif; ?>

<!-- ============ Journey (experience + education) ============ -->
<?php if ($experience || $education): ?>
<section class="section journey" id="journey">
    <div class="container">
        <div class="section-head center reveal">
            <span class="eyebrow">Journey</span>
            <h2 class="section-title">Experience &amp; <span class="gradient-text">education</span></h2>
            <p class="section-sub">Where I've worked and what I've studied. Click a card to read more.</p>
        </div>

        <div class="journey-tabs reveal" role="tablist" aria-label="Journey">
            <?php if ($experience): ?>
                <button class="journey-tab is-active" role="tab" aria-selected="true" data-journey="work" style="--c:#6366f1">
                    <i class="fas fa-briefcase"></i><span><strong>Work</strong><small><?= count($experience) ?> role<?= count($experience) === 1 ? '' : 's' ?></small></span>
                </button>
            <?php endif; ?>
            <?php if ($education): ?>
                <button class="journey-tab <?= $experience ? '' : 'is-active' ?>" role="tab" aria-selected="<?= $experience ? 'false' : 'true' ?>" data-journey="edu" style="--c:#ec4899">
                    <i class="fas fa-graduation-cap"></i><span><strong>Education</strong><small><?= count($education) ?> degree<?= count($education) === 1 ? '' : 's' ?></small></span>
                </button>
            <?php endif; ?>
        </div>

        <?php if ($experience): ?>
        <div class="jtimeline" data-jpanel="work">
            <div class="jline"><span class="jline-fill"></span></div>
            <?php foreach ($experience as $i => $exp):
                $techs = parse_tags($exp['technologies'] ?? '');
                $current = !empty($exp['is_current']) || !valid_date($exp['end_date'] ?? null);
                $color = $journeyColors[$i % count($journeyColors)];
                $dur = duration_label($exp['str_date'], $current ? null : $exp['end_date']);
            ?>
                <article class="jitem <?= $i % 2 ? 'right' : 'left' ?> reveal" style="--c: <?= $color ?>">
                    <span class="jnode"><i class="fas fa-briefcase"></i></span>
                    <div class="jcard <?= $current ? 'is-current' : '' ?>" tabindex="0" role="button" aria-expanded="false">
                        <div class="jcard-head">
                            <span class="jdate"><i class="far fa-calendar"></i> <?= e(implode(' — ', array_filter([fmt_date($exp['str_date']), $current ? 'Present' : fmt_date($exp['end_date'])]))) ?></span>
                            <?php if ($current): ?><span class="jbadge live"><span></span>Current</span><?php elseif ($dur): ?><span class="jbadge"><?= $dur ?></span><?php endif; ?>
                        </div>
                        <h3><?= e($exp['title']) ?></h3>
                        <p class="jorg"><i class="fas fa-building"></i> <?= e($exp['company']) ?><?php if (!empty($exp['location'])): ?> <span>· <?= e($exp['location']) ?></span><?php endif; ?></p>
                        <?php if (!empty($exp['description'])): ?>
                            <div class="jdesc"><p><?= nl2br(e($exp['description'])) ?></p></div>
                            <button type="button" class="jmore" tabindex="-1"><span>Read more</span> <i class="fas fa-chevron-down"></i></button>
                        <?php endif; ?>
                        <?php if ($techs): ?>
                            <div class="jtags"><?php foreach ($techs as $t): ?><span><?= e($t) ?></span><?php endforeach; ?></div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($education): ?>
        <div class="jtimeline" data-jpanel="edu" <?= $experience ? 'hidden' : '' ?>>
            <div class="jline"><span class="jline-fill"></span></div>
            <?php foreach ($education as $i => $edu):
                $color = $journeyColors[($i + 1) % count($journeyColors)];
                $ongoing = empty($edu['end_year']);
            ?>
                <article class="jitem <?= $i % 2 ? 'right' : 'left' ?> reveal" style="--c: <?= $color ?>">
                    <span class="jnode"><i class="fas fa-graduation-cap"></i></span>
                    <div class="jcard <?= $ongoing ? 'is-current' : '' ?>" tabindex="0" role="button" aria-expanded="false">
                        <div class="jcard-head">
                            <span class="jdate"><i class="far fa-calendar"></i> <?= e($edu['str_year']) ?> — <?= e($edu['end_year'] ?: 'Present') ?></span>
                            <?php if ($ongoing): ?><span class="jbadge live"><span></span>Ongoing</span><?php endif; ?>
                        </div>
                        <h3><?= e($edu['degree']) ?></h3>
                        <p class="jorg"><i class="fas fa-building-columns"></i> <?= e($edu['institution']) ?></p>
                        <?php if (!empty($edu['department'])): ?><p class="jsub"><?= e($edu['department']) ?></p><?php endif; ?>
                        <?php if (!empty($edu['description'])): ?>
                            <div class="jdesc"><p><?= nl2br(e($edu['description'])) ?></p></div>
                            <button type="button" class="jmore" tabindex="-1"><span>Read more</span> <i class="fas fa-chevron-down"></i></button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<!-- ============ Projects ============ -->
<section class="section section-alt" id="projects">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Portfolio</span>
            <h2 class="section-title">Selected projects</h2>
            <p class="section-sub">A few things I've designed and built. Click a project for details, screenshots and links.</p>
        </div>
        <?php if ($projects): ?>
            <?php if (count($projectTags) > 1): ?>
                <div class="filter-bar reveal" role="toolbar" aria-label="Filter projects">
                    <button class="filter-btn is-active" data-filter="all" aria-pressed="true">All <span class="count"><?= count($projects) ?></span></button>
                    <?php foreach ($projectTags as $key => $t): ?>
                        <button class="filter-btn" data-filter="<?= e($key) ?>" aria-pressed="false"><?= e($t['label']) ?> <span class="count"><?= $t['count'] ?></span></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="projects-grid reveal-stagger" id="projectsGrid">
                <?php foreach ($projects as $p):
                    $data = [
                        'title' => $p['title'],
                        'description' => $p['description'] ?? '',
                        'url' => safe_url($p['project_url'] ?? ''),
                        'date' => fmt_date($p['completion_date'] ?? null, 'F Y'),
                        'tags' => $p['_tags'],
                        'image' => asset_url($p['featured_image'] ?? ''),
                        'gallery' => array_map('asset_url', $p['_gallery']),
                    ];
                ?>
                    <button type="button" class="card card-hover project-card" data-tags="<?= e(mb_strtolower(implode('|', $p['_tags']))) ?>" data-project='<?= e(json_encode($data)) ?>' aria-label="View details for <?= e($p['title']) ?>">
                        <div class="project-thumb">
                            <?php if ($data['image']): ?>
                                <img src="<?= e($data['image']) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <div class="placeholder"><i class="fas fa-code"></i></div>
                            <?php endif; ?>
                            <?php if ($data['gallery']): ?>
                                <span class="badge-count"><i class="fas fa-images"></i><?= count($data['gallery']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="project-body">
                            <h3><?= e(trim($p['title'])) ?></h3>
                            <?php if (!empty($p['description'])): ?><p><?= e($p['description']) ?></p><?php endif; ?>
                            <div class="project-foot">
                                <div class="project-tags">
                                    <?php foreach (array_slice($p['_tags'], 0, 3) as $t): ?><span class="chip"><?= e($t) ?></span><?php endforeach; ?>
                                </div>
                                <span class="project-link">Details <i class="fas fa-arrow-right"></i></span>
                            </div>
                        </div>
                    </button>
                <?php endforeach; ?>
            </div>
            <p class="empty-state" id="projectsEmpty" hidden>No projects match this filter yet.</p>
        <?php else: ?>
            <p class="empty-state">Projects are on their way — check back soon.</p>
        <?php endif; ?>
    </div>
</section>

<!-- ============ Services ============ -->
<?php if ($services): ?>
<section class="section" id="services">
    <div class="container">
        <div class="section-head center reveal">
            <span class="eyebrow">Services</span>
            <h2 class="section-title">How I can help</h2>
            <p class="section-sub">Ways we can work together on your next idea.</p>
        </div>
        <div class="services-grid reveal-stagger">
            <?php foreach ($services as $i => $service):
                $icon = preg_match('/^[a-z0-9 -]+$/i', $service['icon_class'] ?? '') ? $service['icon_class'] : 'fas fa-cog'; ?>
                <article class="card card-hover service-card">
                    <span class="num" aria-hidden="true"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
                    <div class="ico"><i class="<?= e($icon) ?>"></i></div>
                    <h3><?= e($service['service_name']) ?></h3>
                    <p><?= e($service['description']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
        <div style="text-align:center;margin-top:2.5rem" class="reveal">
            <a href="#contact" class="btn btn-outline">Start a project <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ============ Recognition ============ -->
<?php if ($certifications || $achievements): ?>
<section class="section section-alt" id="recognition">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Recognition</span>
            <h2 class="section-title">Certifications &amp; achievements</h2>
        </div>
        <?php if ($certifications): ?>
            <h3 class="sub-heading reveal"><i class="fas fa-certificate text-primary"></i> Certifications</h3>
            <div class="cert-grid reveal-stagger">
                <?php foreach ($certifications as $cert): $credUrl = safe_url($cert['credential_url'] ?? ''); ?>
                    <article class="card card-hover cert-card">
                        <span class="ico"><i class="fas fa-award"></i></span>
                        <div style="min-width:0">
                            <h4><?= e($cert['cert_name']) ?></h4>
                            <p class="issuer"><?= e($cert['issuer']) ?></p>
                            <div class="meta">
                                <?php if (fmt_date($cert['issue_date'] ?? null)): ?><span><i class="far fa-calendar"></i> <?= fmt_date($cert['issue_date']) ?></span><?php endif; ?>
                                <?php if ($credUrl): ?><a href="<?= e($credUrl) ?>" target="_blank" rel="noopener noreferrer">Verify <i class="fas fa-arrow-up-right-from-square"></i></a><?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($achievements): ?>
            <h3 class="sub-heading reveal"><i class="fas fa-trophy text-primary"></i> Achievements</h3>
            <div class="ach-grid reveal-stagger">
                <?php foreach ($achievements as $ach):
                    $icon = preg_match('/^[a-z0-9 -]+$/i', $ach['icon_class'] ?? '') ? $ach['icon_class'] : 'fas fa-trophy'; ?>
                    <article class="card card-hover ach-card">
                        <div class="ico"><i class="<?= e($icon) ?>"></i></div>
                        <h4><?= e($ach['title']) ?></h4>
                        <?php if (!empty($ach['description'])): ?><p><?= e($ach['description']) ?></p><?php endif; ?>
                        <?php if (fmt_date($ach['achievement_date'] ?? null)): ?><p class="date"><i class="far fa-calendar"></i> <?= fmt_date($ach['achievement_date']) ?></p><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<!-- ============ Gallery ============ -->
<?php if ($trainings || $collections): ?>
<section class="section section-alt" id="gallery">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Gallery</span>
            <h2 class="section-title">Trainings &amp; creative work</h2>
            <p class="section-sub">Certificates from trainings I've completed and a selection of my design work.</p>
        </div>
        <?php
        $galleries = [];
        if ($trainings) $galleries['training'] = ['Trainings', 'fa-chalkboard-user', $trainings, true];
        if ($collections) $galleries['collection'] = ['Creative outputs', 'fa-palette', $collections, false];
        ?>
        <?php if (count($galleries) > 1): ?>
            <div class="tabs reveal" role="tablist" aria-label="Gallery category">
                <?php $first = true; foreach ($galleries as $key => [$label, $icon, $items]): ?>
                    <button class="tab <?= $first ? 'is-active' : '' ?>" role="tab" aria-selected="<?= $first ? 'true' : 'false' ?>" aria-controls="gallery-<?= $key ?>" data-tab="<?= $key ?>">
                        <i class="fas <?= $icon ?>"></i> <?= $label ?> <span class="text-subtle">(<?= count($items) ?>)</span>
                    </button>
                <?php $first = false; endforeach; ?>
            </div>
        <?php endif; ?>
        <?php $first = true; foreach ($galleries as $key => [$label, $icon, $items, $contain]): ?>
            <div class="gallery-panel" id="gallery-<?= $key ?>" role="tabpanel" <?= $first ? '' : 'hidden' ?>>
                <div class="gallery-grid reveal-stagger" data-lightbox-group="<?= $key ?>">
                    <?php foreach ($items as $item): $src = asset_url($item['file_path']); ?>
                        <button type="button" class="gallery-item <?= $contain ? 'contain' : '' ?>" data-src="<?= e($src) ?>" data-caption="<?= e($item['title']) ?>" aria-label="Open <?= e($item['title']) ?>">
                            <?php if (is_video($item['file_path'])): ?>
                                <video src="<?= e($src) ?>" muted playsinline preload="metadata"></video>
                            <?php else: ?>
                                <img src="<?= e($src) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
                            <?php endif; ?>
                            <span class="caption"><?= e($item['title']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php $first = false; endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- ============ Testimonials ============ -->
<?php if ($testimonials):
    $ratings = array_map(fn($t) => max(1, min(5, (int)($t['rating'] ?: 5))), $testimonials);
    $avgRating = round(array_sum($ratings) / count($ratings), 1);
?>
<section class="section" id="testimonials">
    <div class="container">
        <div class="section-head center reveal">
            <span class="eyebrow">Testimonials</span>
            <h2 class="section-title">What clients <span class="gradient-text">say</span></h2>
            <div class="rating-summary">
                <span class="stars" aria-hidden="true"><?php for ($s = 1; $s <= 5; $s++): ?><i class="<?= $s <= round($avgRating) ? 'fas' : 'far' ?> fa-star"></i><?php endfor; ?></span>
                <strong><?= number_format($avgRating, 1) ?></strong>
                <span>average from <?= count($testimonials) ?> review<?= count($testimonials) === 1 ? '' : 's' ?></span>
            </div>
        </div>

        <div class="tcarousel reveal" id="tCarousel" role="region" aria-roledescription="carousel" aria-label="Client testimonials">
            <div class="tviewport">
                <div class="ttrack" id="tTrack">
                    <?php foreach ($testimonials as $i => $t):
                        $rating = $ratings[$i];
                        $role = trim(($t['client_title'] ?? '') . (!empty($t['client_company']) ? ' · ' . $t['client_company'] : ''), ' ·');
                        $avatar = !empty($t['client_avatar']) ? asset_url($t['client_avatar']) : '';
                    ?>
                        <figure class="tslide" role="group" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= count($testimonials) ?>">
                            <div class="tcard">
                                <i class="fas fa-quote-left tquote" aria-hidden="true"></i>
                                <div class="stars tstars" aria-label="Rated <?= $rating ?> out of 5">
                                    <?php for ($s = 1; $s <= 5; $s++): ?><i class="<?= $s <= $rating ? 'fas' : 'far' ?> fa-star" style="--d: <?= $s * 80 ?>ms"></i><?php endfor; ?>
                                </div>
                                <blockquote><?= nl2br(e($t['testimonial_text'])) ?></blockquote>
                                <figcaption class="tperson">
                                    <?php if ($avatar): ?>
                                        <img src="<?= e($avatar) ?>" alt="" class="tavatar" loading="lazy">
                                    <?php else: ?>
                                        <span class="tavatar"><?= e(strtoupper(mb_substr(trim($t['client_name']), 0, 1))) ?></span>
                                    <?php endif; ?>
                                    <div>
                                        <strong><?= e($t['client_name']) ?></strong>
                                        <?php if ($role): ?><span><?= e($role) ?></span><?php endif; ?>
                                    </div>
                                </figcaption>
                            </div>
                        </figure>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (count($testimonials) > 1): ?>
                <div class="tcontrols">
                    <button type="button" class="icon-btn" data-t="prev" aria-label="Previous testimonial"><i class="fas fa-arrow-left"></i></button>
                    <div class="tdots" role="tablist" aria-label="Choose testimonial">
                        <?php foreach ($testimonials as $i => $t): ?>
                            <button type="button" class="tdot <?= $i === 0 ? 'is-active' : '' ?>" data-i="<?= $i ?>" role="tab" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" aria-label="Testimonial from <?= e($t['client_name']) ?>"></button>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="icon-btn" data-t="next" aria-label="Next testimonial"><i class="fas fa-arrow-right"></i></button>
                </div>
                <div class="tprogress" aria-hidden="true"><span id="tProgress"></span></div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ============ Contact ============ -->
<section class="section" id="contact">
    <div class="container contact-grid">
        <div class="reveal">
            <span class="eyebrow">Contact</span>
            <h2 class="section-title">Let's build something together</h2>
            <p class="section-sub">Have a project in mind, a question, or just want to say hi? Send a message and I'll get back to you as soon as I can.</p>
            <div style="margin-top:2rem">
                <?php if (!empty($profile['email'])): ?>
                    <div class="card contact-card"><span class="ico"><i class="fas fa-envelope"></i></span><div style="min-width:0"><small>Email</small><a href="mailto:<?= e($profile['email']) ?>"><?= e($profile['email']) ?></a></div></div>
                <?php endif; ?>
                <?php if (!empty($profile['phone_num'])): ?>
                    <div class="card contact-card"><span class="ico"><i class="fas fa-phone"></i></span><div><small>Phone</small><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $profile['phone_num'])) ?>"><?= e($profile['phone_num']) ?></a></div></div>
                <?php endif; ?>
                <?php if (!empty($profile['address'])): ?>
                    <div class="card contact-card"><span class="ico"><i class="fas fa-location-dot"></i></span><div><small>Based in</small><span><?= e($profile['address']) ?></span></div></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="reveal">
            <form method="POST" action="<?= $baseUrl ?>/#contact" class="card form-card" id="contactForm" novalidate>
                <?php if ($contactSent): ?>
                    <div class="alert alert-success" role="status"><i class="fas fa-circle-check"></i><div><strong>Thanks — your message was sent!</strong><br>I'll reply to you by email soon.</div></div>
                <?php elseif (!empty($contactErrors['form'])): ?>
                    <div class="alert alert-error" role="alert"><i class="fas fa-circle-exclamation"></i><div><?= e($contactErrors['form']) ?></div></div>
                <?php elseif ($contactErrors): ?>
                    <div class="alert alert-error" role="alert"><i class="fas fa-circle-exclamation"></i><div>Please fix the highlighted fields.</div></div>
                <?php endif; ?>

                <?= Auth::csrfField() ?>
                <input type="hidden" name="form_ts" value="<?= time() ?>">
                <div class="hp-field" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                <div class="form-row two">
                    <div class="field <?= isset($contactErrors['name']) ? 'has-error' : '' ?>">
                        <label for="c-name">Your name</label>
                        <input class="input" id="c-name" name="name" type="text" required maxlength="100" autocomplete="name" placeholder="Jane Smith" value="<?= e($old['name']) ?>">
                        <p class="field-error"><?= e($contactErrors['name'] ?? 'Please enter your name.') ?></p>
                    </div>
                    <div class="field <?= isset($contactErrors['email']) ? 'has-error' : '' ?>">
                        <label for="c-email">Email</label>
                        <input class="input" id="c-email" name="email" type="email" required maxlength="255" autocomplete="email" placeholder="jane@example.com" value="<?= e($old['email']) ?>">
                        <p class="field-error"><?= e($contactErrors['email'] ?? 'Please enter a valid email address.') ?></p>
                    </div>
                </div>
                <div class="form-row" style="margin-top:1rem">
                    <div class="field <?= isset($contactErrors['subject']) ? 'has-error' : '' ?>">
                        <label for="c-subject">Subject</label>
                        <input class="input" id="c-subject" name="subject" type="text" required maxlength="150" placeholder="Project inquiry" value="<?= e($old['subject']) ?>">
                        <p class="field-error"><?= e($contactErrors['subject'] ?? 'Please add a short subject.') ?></p>
                    </div>
                    <div class="field <?= isset($contactErrors['body']) ? 'has-error' : '' ?>">
                        <label for="c-body">Message</label>
                        <textarea class="input" id="c-body" name="body" required minlength="10" maxlength="5000" rows="6" placeholder="Tell me a little about your project, timeline and budget…"><?= e($old['body']) ?></textarea>
                        <p class="char-count"><span id="charCount"><?= mb_strlen($old['body']) ?></span> / 5000</p>
                        <p class="field-error"><?= e($contactErrors['body'] ?? 'Your message should be at least 10 characters.') ?></p>
                    </div>
                </div>
                <div class="form-foot">
                    <p class="form-note"><i class="fas fa-lock"></i> Your details are only used to reply to you.</p>
                    <button type="submit" name="contact_submit" value="1" class="btn btn-primary" id="contactSubmit"><i class="fas fa-paper-plane"></i> Send message</button>
                </div>
            </form>
        </div>
    </div>
</section>
</main>

<!-- ============ Footer ============ -->
<footer class="site-footer">
    <div class="container">
        <div class="footer-top">
            <div>
                <a href="#top" class="brand"><span class="brand-mark"><?= e($initials) ?></span><?= e($name) ?></a>
                <?php if ($tagline): ?><p class="text-muted" style="margin-top:.75rem;max-width:26rem;font-size:.9rem"><?= e($tagline) ?></p><?php endif; ?>
            </div>
            <nav class="footer-links" aria-label="Footer">
                <?php foreach ($navItems as $id => $label): ?><a href="#<?= $id ?>"><?= $label ?></a><?php endforeach; ?>
            </nav>
            <?php if ($socials): ?>
                <div style="display:flex;gap:.5rem">
                    <?php foreach ($socials as $s): ?>
                        <a href="<?= e($s['url']) ?>" class="icon-btn" target="_blank" rel="noopener noreferrer" aria-label="<?= e($s['label']) ?>"><i class="<?= $s['icon'] ?>"></i></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> <?= e($name) ?>. All rights reserved.</p>
            <a href="<?= $baseUrl ?>/dashboard/login.php" rel="nofollow"><i class="fas fa-lock"></i> Admin</a>
        </div>
    </div>
</footer>

<!-- ============ Project drawer ============ -->
<div class="drawer" id="projectDrawer" aria-hidden="true">
    <div class="drawer-backdrop" data-close></div>
    <aside class="drawer-panel" role="dialog" aria-modal="true" aria-labelledby="drawerTitle">
        <div class="drawer-head">
            <p>Project details</p>
            <button class="icon-btn" data-close aria-label="Close project details"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="drawer-body">
            <div class="drawer-hero" id="drawerHero" hidden><img id="drawerImg" src="" alt=""></div>
            <h2 id="drawerTitle"></h2>
            <div class="drawer-meta" id="drawerMeta"></div>
            <p class="drawer-desc" id="drawerDesc"></p>
            <div id="drawerGalleryWrap" hidden>
                <h3 style="font-size:1rem;margin-top:2rem">Screenshots</h3>
                <div class="drawer-gallery" id="drawerGallery"></div>
            </div>
        </div>
        <div class="drawer-foot" id="drawerFoot" hidden>
            <a href="#" class="btn btn-primary" id="drawerLink" target="_blank" rel="noopener noreferrer" style="width:100%"><i class="fas fa-arrow-up-right-from-square"></i> Visit project</a>
        </div>
    </aside>
</div>

<!-- ============ Lightbox ============ -->
<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Image viewer">
    <button class="lb-btn lb-close" data-lb="close" aria-label="Close"><i class="fas fa-xmark"></i></button>
    <button class="lb-btn lb-prev" data-lb="prev" aria-label="Previous"><i class="fas fa-chevron-left"></i></button>
    <figure>
        <img id="lbImg" src="" alt="">
        <video id="lbVideo" controls playsinline hidden></video>
        <figcaption><span id="lbCaption"></span><span id="lbCounter"></span></figcaption>
    </figure>
    <button class="lb-btn lb-next" data-lb="next" aria-label="Next"><i class="fas fa-chevron-right"></i></button>
    <div class="lb-thumbs" id="lbThumbs"></div>
</div>

<!-- ============ Chat + back to top ============ -->
<div class="chatbot" id="chatbot" role="dialog" aria-label="Chat assistant">
    <div class="chat-head">
        <div class="who">
            <span class="bot-ico"><i class="fas fa-robot"></i></span>
            <div><strong>Ask about <?= e($firstName) ?></strong><small id="chatbotStatus">Online</small></div>
        </div>
        <button type="button" id="chatClose" aria-label="Close chat"><i class="fas fa-xmark"></i></button>
    </div>
    <div class="chat-messages" id="chatMessages" aria-live="polite">
        <div class="msg msg-bot">Hi! 👋 I'm an assistant for <strong><?= e($name) ?></strong>. Ask me about skills, projects, experience or how to get in touch.</div>
        <div class="quick-replies" id="quickReplies">
            <button type="button" data-q="What are your main skills?">Skills</button>
            <button type="button" data-q="Tell me about your projects">Projects</button>
            <button type="button" data-q="What is your experience?">Experience</button>
            <button type="button" data-q="What services do you offer?">Services</button>
            <button type="button" data-q="How can I contact you?">Contact</button>
        </div>
    </div>
    <form class="chat-input" id="chatForm">
        <input type="text" id="chatInput" placeholder="Type a question…" maxlength="500" autocomplete="off" aria-label="Message">
        <button type="submit" aria-label="Send"><i class="fas fa-paper-plane"></i></button>
    </form>
</div>
<div class="fab-stack">
    <button class="icon-btn to-top" id="toTop" aria-label="Back to top"><i class="fas fa-arrow-up"></i></button>
    <button class="chat-fab" id="chatFab" aria-label="Open chat assistant" aria-expanded="false" aria-controls="chatbot"><i class="fas fa-comments"></i><span class="ping"></span></button>
</div>

<script>window.APP = { base: <?= json_encode($baseUrl) ?> };</script>
<script src="<?= $baseUrl ?>/assets/js/app.js?v=<?= filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
</body>
</html>
