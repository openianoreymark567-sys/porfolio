<?php
require_once __DIR__ . '/../../classes/Auth.php';
require_once __DIR__ . '/../../classes/Settings.php';

$auth = new Auth();
$auth->requireAuth();

$baseUrl = base_path();

$user = $auth->getUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

$settingsModel = new Settings();
$dashSettings = $settingsModel->getAll();

$primaryColor = $dashSettings['primary_color'] ?? '#6366f1';
$accentColor = $dashSettings['accent_color'] ?? '#8b5cf6';
$bgColor = $dashSettings['bg_color'] ?? '#0f172a';
$textColor = $dashSettings['text_color'] ?? '#f1f5f9';
$sidebarBg = $dashSettings['sidebar_bg'] ?? '#1e293b';
$cardBg = $dashSettings['card_bg'] ?? '#1e293b';
$navBg = $dashSettings['nav_bg'] ?? '#0f172a';
$fontFamily = $dashSettings['font_family'] ?? 'Inter';
$borderRadius = $dashSettings['border_radius'] ?? '0.75rem';
$theme = $dashSettings['theme'] ?? 'dark';

$isLight = ($theme === 'light');
$lightBg = '#f8fafc';
$lightText = '#1e293b';
$lightCard = '#ffffff';
$lightSidebar = '#f1f5f9';
$lightNav = 'rgba(248, 250, 252, 0.9)';
?>
<!DOCTYPE html>
<html lang="en" class="h-full" data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Dashboard') ?> · Portfolio Studio</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: { 50:'#eef2ff',100:'#e0e7ff',200:'#c7d2fe',300:'#a5b4fc',400:'#818cf8',500:'<?= $primaryColor ?>',600:'<?= $primaryColor ?>',700:'<?= $primaryColor ?>',800:'<?= $primaryColor ?>',900:'<?= $primaryColor ?>' },
                        dark: { 50:'#f8fafc',100:'#f1f5f9',200:'#e2e8f0',300:'#cbd5e1',400:'#94a3b8',500:'#64748b',600:'#475569',700:'#334155',800:'<?= $sidebarBg ?>',900:'<?= $sidebarBg ?>',950:'<?= $bgColor ?>' }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/dashboard.css?v=<?= filemtime(__DIR__ . '/../../assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/dashboard-shell.css?v=<?= filemtime(__DIR__ . '/../../assets/css/dashboard-shell.css') ?>">
    <meta name="csrf-token" content="<?= e(Auth::csrfToken()) ?>">
    <script>window.APP = { base: <?= json_encode($baseUrl) ?>, csrf: <?= json_encode(Auth::csrfToken()) ?> };</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=<?= str_replace(' ', '+', $fontFamily) ?>&display=swap" rel="stylesheet">
    <style>
        :root {
            --dash-primary: <?= $primaryColor ?>;
            --dash-accent: <?= $accentColor ?>;
            --dash-bg: <?= $bgColor ?>;
            --dash-text: <?= $textColor ?>;
            --dash-sidebar: <?= $sidebarBg ?>;
            --dash-card: <?= $cardBg ?>;
            --dash-nav: <?= $navBg ?>;
            --dash-font: '<?= $fontFamily ?>', sans-serif;
            --dash-radius: <?= $borderRadius ?>;
        }
        body { font-family: var(--dash-font); }

        /* --- Dark mode defaults --- */
        .bg-dark-900 { background-color: var(--dash-card) !important; }
        .bg-dark-950 { background-color: var(--dash-bg) !important; }
        .gradient-primary { background: linear-gradient(135deg, var(--dash-primary), var(--dash-accent)) !important; }
        .text-primary-400 { color: var(--dash-primary) !important; }
        .from-primary-500 { --tw-gradient-from: var(--dash-primary) !important; }
        .to-purple-600 { --tw-gradient-to: var(--dash-accent) !important; }
        .bg-primary-500\/10 { background-color: color-mix(in srgb, var(--dash-primary) 10%, transparent) !important; }
        .border-primary-500\/30 { border-color: color-mix(in srgb, var(--dash-primary) 30%, transparent) !important; }

        /* ============================================
           DASHBOARD LIGHT MODE
           ============================================ */
        [data-theme="light"] body {
            background-color: <?= $lightBg ?> !important;
            color: <?= $lightText ?> !important;
        }

        /* Backgrounds */
        [data-theme="light"] .bg-dark-950 { background-color: <?= $lightBg ?> !important; }
        [data-theme="light"] .bg-dark-900 { background-color: <?= $lightCard ?> !important; }
        [data-theme="light"] .bg-dark-900\/50 { background-color: rgba(255,255,255,0.7) !important; }
        [data-theme="light"] .bg-white\/5 { background-color: rgba(0,0,0,0.03) !important; }
        [data-theme="light"] .bg-white\/\[0\.03\] { background-color: rgba(0,0,0,0.03) !important; }
        [data-theme="light"] .bg-black\/40 { background-color: rgba(0,0,0,0.15) !important; }
        [data-theme="light"] .bg-black\/60 { background-color: rgba(0,0,0,0.25) !important; }
        [data-theme="light"] .bg-emerald-500\/10 { background-color: rgba(16,185,129,0.08) !important; }

        /* Text */
        [data-theme="light"] .text-white { color: <?= $lightText ?> !important; }
        [data-theme="light"] .text-gray-100 { color: <?= $lightText ?> !important; }
        [data-theme="light"] .text-gray-200 { color: #334155 !important; }
        [data-theme="light"] .text-gray-300 { color: #475569 !important; }
        [data-theme="light"] .text-gray-400 { color: #64748b !important; }
        [data-theme="light"] .text-gray-500 { color: #94a3b8 !important; }
        [data-theme="light"] .text-emerald-400 { color: #059669 !important; }

        /* Borders */
        [data-theme="light"] .border-white\/5 { border-color: rgba(0,0,0,0.08) !important; }
        [data-theme="light"] .border-white\/10 { border-color: rgba(0,0,0,0.12) !important; }
        [data-theme="light"] .border-white\/\[0\.06\] { border-color: rgba(0,0,0,0.06) !important; }

        /* Sidebar */
        [data-theme="light"] #sidebar {
            background-color: <?= $lightSidebar ?> !important;
            border-right-color: rgba(0,0,0,0.08) !important;
        }

        /* Header bar */
        [data-theme="light"] header {
            background-color: rgba(248,250,252,0.8) !important;
            border-bottom-color: rgba(0,0,0,0.08) !important;
        }

        /* Inputs */
        [data-theme="light"] input[type="text"],
        [data-theme="light"] input[type="email"],
        [data-theme="light"] input[type="password"],
        [data-theme="light"] textarea,
        [data-theme="light"] select {
            background-color: #f8fafc !important;
            color: <?= $lightText ?> !important;
            border-color: rgba(0,0,0,0.12) !important;
        }
        [data-theme="light"] select option { background-color: #ffffff; color: <?= $lightText ?>; }

        /* Tables */
        [data-theme="light"] table { color: <?= $lightText ?> !important; }
        [data-theme="light"] thead { background-color: #f1f5f9 !important; }
        [data-theme="light"] tbody tr { border-bottom-color: rgba(0,0,0,0.06) !important; }
        [data-theme="light"] tbody tr:hover { background-color: rgba(99,102,241,0.04) !important; }

        /* Badges */
        [data-theme="light"] .bg-emerald-400\/10 { background-color: rgba(52,211,153,0.12) !important; }
        [data-theme="light"] .text-emerald-400 { color: #059669 !important; }

        /* Modal overlays */
        [data-theme="light"] .fixed.inset-0 { background-color: rgba(0,0,0,0.3) !important; }
        [data-theme="light"] .bg-dark-900\/95 { background-color: rgba(255,255,255,0.97) !important; color: <?= $lightText ?> !important; }
    </style>
</head>
<body style="background-color: var(--dash-bg); color: var(--dash-text); font-family: var(--dash-font);">
    <div id="app" class="flex h-full">
