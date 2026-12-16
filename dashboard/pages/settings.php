<?php
require_once __DIR__ . '/../../classes/Auth.php';
require_once __DIR__ . '/../../classes/Settings.php';
$auth = new Auth();
$auth->requireAdmin();

$pageTitle = 'Appearance';
$settingsModel = new Settings();

$defaults = [
    'theme' => 'dark',
    'primary_color' => '#6366f1',
    'accent_color' => '#8b5cf6',
    'bg_color' => '#0f172a',
    'text_color' => '#f1f5f9',
    'sidebar_bg' => '#1e293b',
    'card_bg' => '#1e293b',
    'font_family' => 'Inter',
];
$fonts = ['Inter', 'Poppins', 'Roboto', 'Open Sans', 'Lato', 'Montserrat', 'Nunito', 'DM Sans', 'Manrope', 'Plus Jakarta Sans'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update';
    if ($action === 'reset') {
        $settingsModel->setMultiple($defaults);
    } else {
        $data = [];
        foreach ($defaults as $key => $default) {
            $value = trim($_POST[$key] ?? $default);
            if (str_ends_with($key, '_color') || in_array($key, ['sidebar_bg', 'card_bg'], true)) {
                $value = preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : $default;
            } elseif ($key === 'theme') {
                $value = in_array($value, ['dark', 'light'], true) ? $value : 'dark';
            } elseif ($key === 'font_family') {
                $value = in_array($value, $fonts, true) ? $value : 'Inter';
            }
            $data[$key] = $value;
        }
        $settingsModel->setMultiple($data);
    }
    header('Location: ?success=' . ($action === 'reset' ? 'reset' : 'update'));
    exit;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$current = array_merge($defaults, array_intersect_key($settingsModel->getAll(), $defaults));
$colorFields = [
    'primary_color' => ['Primary color', 'Buttons, links and highlights'],
    'accent_color' => ['Accent color', 'Second color in gradients'],
    'bg_color' => ['Background (dark mode)', 'Page background on the public site and dashboard'],
    'text_color' => ['Text (dark mode)', 'Main text color'],
    'sidebar_bg' => ['Dashboard sidebar', 'Sidebar background in this dashboard'],
    'card_bg' => ['Dashboard cards', 'Panels and tables in this dashboard'],
];
?>
<main class="flex-1 min-w-0 overflow-y-auto">
    <header class="bg-dark-900/50 border-b border-white/5 px-4 sm:px-6 py-3 sticky top-0 z-30 backdrop-blur-xl flex items-center justify-between">
        <div class="flex items-center gap-3">
            <button onclick="toggleSidebar()" class="lg:hidden app-icon-btn" aria-label="Open menu"><i class="fas fa-bars"></i></button>
            <h1 class="text-lg font-bold text-white">Appearance</h1>
        </div>
        <a href="<?= $baseUrl ?>/" target="_blank" rel="noopener" class="text-sm text-gray-400 hover:text-white"><i class="fas fa-arrow-up-right-from-square text-xs mr-1"></i>Preview site</a>
    </header>

    <div class="p-4 sm:p-6 max-w-5xl">
        <p class="text-sm text-gray-400 mb-6">Choose the colors and font used on your public portfolio and in this dashboard. Visitors can still switch between light and dark mode on the site.</p>

        <form method="POST" id="appearanceForm" class="grid grid-cols-1 lg:grid-cols-5 gap-6">
            <input type="hidden" name="action" value="update">
            <div class="lg:col-span-3 space-y-6">
                <section class="overview-card p-5">
                    <h2 class="font-semibold text-white mb-4">Colors</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <?php foreach ($colorFields as $key => [$label, $hint]): ?>
                            <label class="block">
                                <span class="block text-sm text-gray-200 mb-1"><?= $label ?></span>
                                <span class="flex items-center gap-2">
                                    <input type="color" value="<?= e($current[$key]) ?>" data-sync="<?= $key ?>" class="w-11 h-10 rounded-lg border border-white/10 bg-transparent cursor-pointer p-0.5">
                                    <input type="text" name="<?= $key ?>" id="f_<?= $key ?>" value="<?= e($current[$key]) ?>" pattern="#[0-9a-fA-F]{6}" maxlength="7"
                                        class="flex-1 bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm font-mono">
                                </span>
                                <span class="block text-xs text-gray-500 mt-1"><?= $hint ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="overview-card p-5">
                    <h2 class="font-semibold text-white mb-4">Typography &amp; dashboard theme</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <label class="block">
                            <span class="block text-sm text-gray-200 mb-1">Font</span>
                            <select name="font_family" id="f_font_family" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm" style="background-color: var(--dash-card);">
                                <?php foreach ($fonts as $font): ?>
                                    <option value="<?= e($font) ?>" <?= $current['font_family'] === $font ? 'selected' : '' ?>><?= e($font) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <fieldset>
                            <legend class="block text-sm text-gray-200 mb-1">Dashboard theme</legend>
                            <div class="flex gap-2">
                                <?php foreach (['dark' => 'fa-moon', 'light' => 'fa-sun'] as $t => $icon): ?>
                                    <label class="flex-1 flex items-center gap-2 px-3 py-2 rounded-lg border border-white/10 cursor-pointer has-[:checked]:border-primary-500 has-[:checked]:bg-primary-500/10">
                                        <input type="radio" name="theme" value="<?= $t ?>" <?= $current['theme'] === $t ? 'checked' : '' ?> class="accent-current">
                                        <i class="fas <?= $icon ?> text-gray-400 text-sm"></i><span class="text-sm text-gray-200 capitalize"><?= $t ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    </div>
                </section>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="btn-primary px-5 py-2.5 rounded-lg text-sm font-medium"><i class="fas fa-check mr-1.5"></i>Save appearance</button>
                    <button type="submit" form="resetForm" class="btn-ghost px-5 py-2.5 rounded-lg text-sm"><i class="fas fa-rotate-left mr-1.5"></i>Reset to defaults</button>
                </div>
            </div>

            <!-- Live preview -->
            <aside class="lg:col-span-2">
                <div class="overview-card p-5 sticky top-20">
                    <h2 class="font-semibold text-white mb-1">Preview</h2>
                    <p class="text-xs text-gray-500 mb-4">Updates as you change the settings.</p>
                    <div id="preview" class="rounded-xl p-5 border border-white/10" style="background: <?= e($current['bg_color']) ?>; color: <?= e($current['text_color']) ?>; font-family: '<?= e($current['font_family']) ?>', sans-serif;">
                        <p class="text-xs uppercase tracking-widest font-semibold" data-p="primary-text" style="color: <?= e($current['primary_color']) ?>">— Portfolio</p>
                        <p class="text-xl font-bold mt-1">Selected projects</p>
                        <p class="text-sm opacity-70 mt-1">A short description of your work.</p>
                        <div class="mt-4 rounded-lg p-3 border border-white/10" data-p="card" style="background: <?= e($current['card_bg']) ?>;">
                            <p class="text-sm font-semibold">Project title</p>
                            <span class="inline-block mt-2 text-[11px] px-2 py-0.5 rounded-full" data-p="chip" style="color: <?= e($current['primary_color']) ?>; background: color-mix(in srgb, <?= e($current['primary_color']) ?> 15%, transparent);">Tag</span>
                        </div>
                        <span class="inline-flex mt-4 px-4 py-2 rounded-lg text-sm font-semibold text-white" data-p="button" style="background: linear-gradient(135deg, <?= e($current['primary_color']) ?>, <?= e($current['accent_color']) ?>);">View my work</span>
                    </div>
                </div>
            </aside>
        </form>
        <form method="POST" id="resetForm" data-confirm="Reset all appearance settings to their defaults?" data-confirm-label="Reset" data-confirm-tone="primary">
            <input type="hidden" name="action" value="reset">
        </form>
    </div>
</main>

<script>
(function () {
    const form = document.getElementById('appearanceForm');
    const preview = document.getElementById('preview');
    const val = (k) => document.getElementById('f_' + k).value;
    const isHex = (v) => /^#[0-9a-fA-F]{6}$/.test(v);

    function render() {
        const p = val('primary_color'), a = val('accent_color');
        if (isHex(val('bg_color'))) preview.style.background = val('bg_color');
        if (isHex(val('text_color'))) preview.style.color = val('text_color');
        preview.style.fontFamily = "'" + val('font_family') + "', sans-serif";
        if (isHex(val('card_bg'))) preview.querySelector('[data-p=card]').style.background = val('card_bg');
        if (isHex(p)) {
            preview.querySelector('[data-p=primary-text]').style.color = p;
            const chip = preview.querySelector('[data-p=chip]');
            chip.style.color = p;
            chip.style.background = 'color-mix(in srgb, ' + p + ' 15%, transparent)';
        }
        if (isHex(p) && isHex(a)) preview.querySelector('[data-p=button]').style.background = 'linear-gradient(135deg, ' + p + ', ' + a + ')';
    }

    // Keep the color picker and the hex text box in sync
    form.querySelectorAll('[data-sync]').forEach(picker => {
        const text = document.getElementById('f_' + picker.dataset.sync);
        picker.addEventListener('input', () => { text.value = picker.value; render(); });
        text.addEventListener('input', () => { if (isHex(text.value)) picker.value = text.value; render(); });
    });
    document.getElementById('f_font_family').addEventListener('change', function () {
        const id = 'gf-' + this.value.replace(/\s+/g, '-');
        if (!document.getElementById(id)) {
            const link = document.createElement('link');
            link.id = id; link.rel = 'stylesheet';
            link.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(this.value) + ':wght@400;600;700&display=swap';
            document.head.appendChild(link);
        }
        render();
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
