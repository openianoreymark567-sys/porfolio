<?php
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Settings.php';
require_once __DIR__ . '/../classes/Profile.php';

$auth = new Auth();
$baseUrl = base_path();

/** Only allow redirects back into this dashboard (no open redirects). */
function safe_redirect_target($target, $baseUrl) {
    $target = (string)$target;
    if ($target === '' || !str_starts_with($target, $baseUrl . '/dashboard') || str_contains($target, '//') || str_contains($target, "\\")) {
        return $baseUrl . '/dashboard/';
    }
    if (str_contains($target, '/login.php')) return $baseUrl . '/dashboard/';
    return $target;
}

$redirectTo = safe_redirect_target($_GET['redirect'] ?? $_POST['redirect'] ?? '', $baseUrl);

if ($auth->isLoggedIn()) {
    header('Location: ' . $redirectTo);
    exit;
}

$error = '';
$notice = '';
$email = '';

if (isset($_GET['logged_out'])) $notice = 'You have been signed out.';
if (isset($_GET['expired'])) $notice = 'Your session expired. Please sign in again.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!Auth::verifyCsrf()) {
        $error = 'This form expired. Please try signing in again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $result = $auth->login($email, $password, !empty($_POST['remember']));
        if ($result['success']) {
            header('Location: ' . $redirectTo);
            exit;
        }
        $error = $result['message'];
    }
}

try {
    $settings = (new Settings())->getAll();
    $profile = (new Profile())->getProfile() ?: [];
} catch (Exception $e) {
    $settings = [];
    $profile = [];
}
$primary = preg_match('/^#[0-9a-f]{3,8}$/i', $settings['primary_color'] ?? '') ? $settings['primary_color'] : '#6366f1';
$accent = preg_match('/^#[0-9a-f]{3,8}$/i', $settings['accent_color'] ?? '') ? $settings['accent_color'] : '#8b5cf6';
$ownerName = $profile['fullname'] ?? 'Portfolio';
$avatar = !empty($profile['featured_image']) ? $baseUrl . '/' . $profile['featured_image'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Sign in · Portfolio Studio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --primary: <?= $primary ?>;
            --accent: <?= $accent ?>;
            --bg: #070b16;
            --panel: #0d1424;
            --line: rgba(255,255,255,.08);
            --text: #e2e8f0;
            --muted: #8b97ab;
            --danger: #f87171;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text);
            -webkit-font-smoothing: antialiased;
        }
        a { color: inherit; }

        .layout { min-height: 100%; display: grid; grid-template-columns: 1fr; }
        @media (min-width: 960px) { .layout { grid-template-columns: 1.05fr 1fr; } }

        /* ---- Brand panel ---- */
        .brand {
            position: relative; overflow: hidden; display: none;
            padding: 3rem; flex-direction: column; justify-content: space-between;
            background:
                radial-gradient(60% 50% at 20% 15%, color-mix(in srgb, var(--primary) 45%, transparent), transparent 70%),
                radial-gradient(50% 45% at 85% 85%, color-mix(in srgb, var(--accent) 40%, transparent), transparent 70%),
                #0a1020;
            border-right: 1px solid var(--line);
        }
        @media (min-width: 960px) { .brand { display: flex; } }
        .brand::after {
            content: ""; position: absolute; inset: 0; pointer-events: none;
            background-image: linear-gradient(rgba(255,255,255,.035) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.035) 1px, transparent 1px);
            background-size: 44px 44px;
            mask-image: radial-gradient(ellipse at center, #000 30%, transparent 75%);
        }
        .brand > * { position: relative; z-index: 1; }
        .brand-top { display: flex; align-items: center; gap: .75rem; font-weight: 600; }
        .logo {
            width: 2.5rem; height: 2.5rem; border-radius: .8rem; display: grid; place-items: center; color: #fff;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            box-shadow: 0 10px 30px -10px var(--primary);
        }
        .brand h2 { font-size: 2.1rem; line-height: 1.15; letter-spacing: -.02em; max-width: 26rem; }
        .brand h2 span { background: linear-gradient(90deg, #fff, color-mix(in srgb, var(--primary) 55%, #fff)); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .brand p.lead { color: #a8b3c7; margin-top: 1rem; max-width: 26rem; line-height: 1.6; font-size: .95rem; }
        .features { list-style: none; display: grid; gap: .8rem; margin-top: 2rem; }
        .features li { display: flex; gap: .75rem; align-items: center; color: #cbd5e1; font-size: .9rem; }
        .features i { width: 2rem; height: 2rem; border-radius: .6rem; display: grid; place-items: center; background: rgba(255,255,255,.06); border: 1px solid var(--line); color: color-mix(in srgb, var(--primary) 60%, #fff); font-size: .8rem; }
        .brand-foot { color: var(--muted); font-size: .8rem; }

        /* ---- Form panel ---- */
        .panel { display: flex; align-items: center; justify-content: center; padding: 2rem 1.25rem; }
        .card { width: 100%; max-width: 24rem; }
        .owner { display: flex; align-items: center; gap: .75rem; margin-bottom: 2rem; }
        .owner img, .owner .initial {
            width: 3rem; height: 3rem; border-radius: 999px; object-fit: cover;
            border: 2px solid rgba(255,255,255,.1);
        }
        .owner .initial { display: grid; place-items: center; font-weight: 700; color: #fff; background: linear-gradient(135deg, var(--primary), var(--accent)); }
        .owner small { display: block; color: var(--muted); font-size: .78rem; }
        .owner strong { font-size: .95rem; }
        h1 { font-size: 1.6rem; letter-spacing: -.02em; }
        .sub { color: var(--muted); font-size: .9rem; margin-top: .35rem; margin-bottom: 1.75rem; }

        .alert { display: flex; gap: .6rem; align-items: flex-start; padding: .75rem .9rem; border-radius: .75rem; font-size: .85rem; margin-bottom: 1.25rem; line-height: 1.4; }
        .alert-error { background: rgba(239,68,68,.1); border: 1px solid rgba(239,68,68,.3); color: #fecaca; }
        .alert-error i { color: var(--danger); margin-top: .1rem; }
        .alert-info { background: color-mix(in srgb, var(--primary) 12%, transparent); border: 1px solid color-mix(in srgb, var(--primary) 30%, transparent); color: #dbe4ff; }

        .field { margin-bottom: 1rem; }
        .field label { display: flex; justify-content: space-between; font-size: .8rem; font-weight: 500; color: #cbd5e1; margin-bottom: .4rem; }
        .input-wrap { position: relative; }
        .input-wrap > i { position: absolute; left: .9rem; top: 50%; transform: translateY(-50%); color: #64748b; font-size: .85rem; pointer-events: none; transition: color .15s; }
        .input-wrap input {
            width: 100%; height: 2.9rem; padding: 0 2.75rem 0 2.5rem;
            background: rgba(255,255,255,.04); color: var(--text);
            border: 1px solid var(--line); border-radius: .75rem;
            font: inherit; font-size: .92rem; transition: border-color .15s, box-shadow .15s, background-color .15s;
        }
        .input-wrap input::placeholder { color: #5b667a; }
        .input-wrap input:hover { border-color: rgba(255,255,255,.14); }
        .input-wrap input:focus { outline: none; border-color: var(--primary); background: rgba(255,255,255,.06); box-shadow: 0 0 0 4px color-mix(in srgb, var(--primary) 20%, transparent); }
        .input-wrap input:focus + i, .input-wrap:focus-within > i { color: color-mix(in srgb, var(--primary) 70%, #fff); }
        .input-wrap.has-error input { border-color: rgba(239,68,68,.55); }
        .toggle-pw {
            position: absolute; right: .4rem; top: 50%; transform: translateY(-50%);
            width: 2.2rem; height: 2.2rem; border: 0; border-radius: .55rem; background: transparent; color: #8b97ab; cursor: pointer;
        }
        .toggle-pw:hover { color: #fff; background: rgba(255,255,255,.06); }
        .toggle-pw:focus-visible { outline: 2px solid var(--primary); }
        .caps { display: none; margin-top: .4rem; font-size: .75rem; color: #fbbf24; }
        .caps.show { display: block; }

        .row { display: flex; align-items: center; justify-content: space-between; margin: .25rem 0 1.5rem; font-size: .82rem; }
        .check { display: inline-flex; align-items: center; gap: .5rem; color: #cbd5e1; cursor: pointer; user-select: none; }
        .check input { width: 1rem; height: 1rem; accent-color: var(--primary); cursor: pointer; }

        .btn {
            width: 100%; height: 2.9rem; border: 0; border-radius: .75rem; cursor: pointer;
            font: inherit; font-weight: 600; font-size: .92rem; color: #fff;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            box-shadow: 0 10px 25px -10px var(--primary);
            display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
            transition: transform .15s, filter .15s, box-shadow .15s;
        }
        .btn:hover { filter: brightness(1.08); transform: translateY(-1px); }
        .btn:active { transform: translateY(0); }
        .btn:focus-visible { outline: 2px solid #fff; outline-offset: 2px; }
        .btn[disabled] { opacity: .75; cursor: progress; transform: none; }

        .back { display: inline-flex; align-items: center; gap: .5rem; margin-top: 1.75rem; color: var(--muted); font-size: .85rem; text-decoration: none; }
        .back:hover { color: #fff; }
        .secure { margin-top: 2.5rem; padding-top: 1.25rem; border-top: 1px solid var(--line); color: #5b667a; font-size: .75rem; display: flex; gap: .5rem; align-items: center; }

        @keyframes shake { 10%, 90% { transform: translateX(-1px); } 20%, 80% { transform: translateX(2px); } 30%, 50%, 70% { transform: translateX(-4px); } 40%, 60% { transform: translateX(4px); } }
        .shake { animation: shake .45s; }
        @media (prefers-reduced-motion: reduce) { .shake { animation: none; } .btn:hover { transform: none; } }
    </style>
</head>
<body>
<div class="layout">
    <aside class="brand" aria-hidden="true">
        <div class="brand-top">
            <div class="logo"><i class="fas fa-cube"></i></div>
            Portfolio Studio
        </div>
        <div>
            <h2>Keep your portfolio <span>fresh and up to date.</span></h2>
            <p class="lead">Update projects, skills, experience and messages in one place. Changes go live on your site instantly.</p>
            <ul class="features">
                <li><i class="fas fa-diagram-project"></i>Showcase projects with image galleries</li>
                <li><i class="fas fa-envelope-open-text"></i>Read and reply to messages from visitors</li>
                <li><i class="fas fa-shield-halved"></i>Protected sign-in with lockout on repeated failures</li>
            </ul>
        </div>
        <div class="brand-foot">&copy; <?= date('Y') ?> <?= e($ownerName) ?></div>
    </aside>

    <main class="panel">
        <div class="card">
            <div class="owner">
                <?php if ($avatar): ?>
                    <img src="<?= e($avatar) ?>" alt="">
                <?php else: ?>
                    <div class="initial"><?= e(strtoupper(mb_substr($ownerName, 0, 1))) ?></div>
                <?php endif; ?>
                <div>
                    <small>Admin dashboard</small>
                    <strong><?= e($ownerName) ?></strong>
                </div>
            </div>

            <h1>Welcome back</h1>
            <p class="sub">Sign in to manage your portfolio.</p>

            <?php if ($error): ?>
                <div class="alert alert-error" role="alert" id="formError">
                    <i class="fas fa-circle-exclamation"></i><span><?= e($error) ?></span>
                </div>
            <?php elseif ($notice): ?>
                <div class="alert alert-info" role="status">
                    <i class="fas fa-circle-info"></i><span><?= e($notice) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" id="loginForm" novalidate class="<?= $error ? 'shake' : '' ?>">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="redirect" value="<?= e($redirectTo) ?>">

                <div class="field">
                    <label for="email">Email or username</label>
                    <div class="input-wrap <?= $error ? 'has-error' : '' ?>">
                        <input type="text" id="email" name="email" value="<?= e($email) ?>" required
                               autocomplete="username" autocapitalize="off" spellcheck="false"
                               placeholder="you@example.com" <?= $email ? '' : 'autofocus' ?>
                               <?= $error ? 'aria-describedby="formError" aria-invalid="true"' : '' ?>>
                        <i class="fas fa-envelope"></i>
                    </div>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="input-wrap <?= $error ? 'has-error' : '' ?>">
                        <input type="password" id="password" name="password" required
                               autocomplete="current-password" placeholder="Enter your password" <?= $email ? 'autofocus' : '' ?>>
                        <i class="fas fa-lock"></i>
                        <button type="button" class="toggle-pw" id="togglePw" aria-label="Show password" aria-pressed="false">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <p class="caps" id="capsWarn"><i class="fas fa-triangle-exclamation"></i> Caps Lock is on</p>
                </div>

                <div class="row">
                    <label class="check"><input type="checkbox" name="remember" value="1" <?= !empty($_POST['remember']) ? 'checked' : '' ?>> Keep me signed in</label>
                </div>

                <button type="submit" class="btn" id="submitBtn">
                    <span>Sign in</span><i class="fas fa-arrow-right"></i>
                </button>
            </form>

            <a href="<?= $baseUrl ?>/" class="back"><i class="fas fa-arrow-left"></i> Back to portfolio</a>

            <p class="secure"><i class="fas fa-lock"></i> Forgot your password? Ask another admin to reset it from the Users page.</p>
        </div>
    </main>
</div>

<script>
(function () {
    var form = document.getElementById('loginForm');
    var email = document.getElementById('email');
    var pw = document.getElementById('password');
    var toggle = document.getElementById('togglePw');
    var caps = document.getElementById('capsWarn');
    var btn = document.getElementById('submitBtn');

    toggle.addEventListener('click', function () {
        var show = pw.type === 'password';
        pw.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(show));
        toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        toggle.innerHTML = '<i class="fas ' + (show ? 'fa-eye-slash' : 'fa-eye') + '"></i>';
        pw.focus();
    });

    ['keydown', 'keyup'].forEach(function (evt) {
        pw.addEventListener(evt, function (e) {
            if (e.getModifierState) caps.classList.toggle('show', e.getModifierState('CapsLock'));
        });
    });
    pw.addEventListener('blur', function () { caps.classList.remove('show'); });

    form.addEventListener('submit', function (e) {
        var missing = !email.value.trim() ? email : (!pw.value ? pw : null);
        if (missing) {
            e.preventDefault();
            missing.closest('.input-wrap').classList.add('has-error');
            missing.focus();
            form.classList.remove('shake'); void form.offsetWidth; form.classList.add('shake');
            return;
        }
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i><span>Signing in…</span>';
    });

    [email, pw].forEach(function (el) {
        el.addEventListener('input', function () { el.closest('.input-wrap').classList.remove('has-error'); });
    });

    // Re-enable the button if the user navigates back to this page
    window.addEventListener('pageshow', function () {
        btn.disabled = false;
        btn.innerHTML = '<span>Sign in</span><i class="fas fa-arrow-right"></i>';
    });
})();
</script>
</body>
</html>
