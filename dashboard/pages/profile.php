<?php
$pageTitle = 'Profile';
require_once __DIR__ . '/../../classes/Auth.php';
require_once __DIR__ . '/../../classes/Profile.php';

$auth = new Auth();
$auth->requireAuth();

$baseUrl = base_path();

// Handle POST before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $profileModel = new Profile();
    $profile = $profileModel->getProfile() ?? [];
    $formType = $_POST['form_type'] ?? '';
    
    if ($formType === 'picture') {
        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['featured_image'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $maxSize = 5 * 1024 * 1024;
            
            if (!in_array($file['type'], $allowedTypes)) {
                header('Location: ?error=invalid_image_type');
                exit;
            }
            if ($file['size'] > $maxSize) {
                header('Location: ?error=image_too_large');
                exit;
            }
            
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $filename = 'profile_' . uniqid() . '.' . $ext;
            $uploadDir = __DIR__ . '/../../uploads/images/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                if (!empty($profile['featured_image']) && file_exists(__DIR__ . '/../../' . $profile['featured_image'])) {
                    unlink(__DIR__ . '/../../' . $profile['featured_image']);
                }
                $profileModel->updateOrCreate(['featured_image' => 'uploads/images/' . $filename]);
            }
        }
        header('Location: ?success=' . urlencode($formType ?? 'saved'));
        exit;
        
    } elseif ($formType === 'resume') {
        if (isset($_FILES['cv_file']) && $_FILES['cv_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['cv_file'];
            $allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            $maxSize = 10 * 1024 * 1024;
            
            if (!in_array($file['type'], $allowedTypes)) {
                header('Location: ?error=invalid_cv_type');
                exit;
            }
            if ($file['size'] > $maxSize) {
                header('Location: ?error=cv_too_large');
                exit;
            }
            
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $filename = 'cv_' . uniqid() . '.' . $ext;
            $uploadDir = __DIR__ . '/../../uploads/documents/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                if (!empty($profile['cv_file']) && file_exists(__DIR__ . '/../../' . $profile['cv_file'])) {
                    unlink(__DIR__ . '/../../' . $profile['cv_file']);
                }
                $profileModel->updateOrCreate(['cv_file' => 'uploads/documents/' . $filename]);
            }
        }
        header('Location: ?success=' . urlencode($formType ?? 'saved'));
        exit;
        
    } elseif ($formType === 'info') {
        $data = [
            'fullname' => $_POST['fullname'] ?? '',
            'email' => $_POST['email'] ?? '',
            'phone_num' => $_POST['phone_num'] ?? '',
            'address' => $_POST['address'] ?? '',
            'description' => $_POST['description'] ?? '',
            'tagline' => $_POST['tagline'] ?? '',
            'year_experience' => intval($_POST['year_experience'] ?? 0)
        ];
        $profileModel->updateOrCreate($data);
        header('Location: ?success=' . urlencode($formType ?? 'saved'));
        exit;
    } elseif ($formType === 'social') {
        $data = [
            'linkedin_url' => $_POST['linkedin_url'] ?? '',
            'github_url' => $_POST['github_url'] ?? '',
            'google_scholar_url' => $_POST['google_scholar_url'] ?? ''
        ];
        $profileModel->updateOrCreate($data);
        header('Location: ?success=' . urlencode($formType ?? 'saved'));
        exit;
    }
}

// Now output HTML
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$profileModel = new Profile();
$profile = $profileModel->getProfile() ?? [];
?>

<main class="flex-1 min-w-0 overflow-y-auto page-enter">
    <header class="bg-dark-900/50 border-b border-white/5 px-4 py-3 sticky top-0 z-30 backdrop-blur-xl header-animate">
        <div class="flex items-center gap-4">
            <button onclick="toggleSidebar()" class="lg:hidden text-gray-400 hover:text-white"><i class="fas fa-bars text-xl"></i></button>
            <h1 class="text-lg font-bold text-white">Profile Management</h1>
        </div>
    </header>
    
    <div class="p-4 space-y-4">
        

        <!-- Row 1: Profile Picture + Resume/CV -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <!-- Profile Picture Section -->
            <form method="POST" enctype="multipart/form-data" class="bg-dark-900 border border-white/5 rounded-xl p-4 modal-stagger">
                <input type="hidden" name="form_type" value="picture">
                <h2 class="text-sm font-semibold text-white border-b border-white/5 pb-2 mb-3">Profile Picture</h2>
                
                <div class="flex items-start gap-4">
                    <div class="flex-shrink-0">
                        <div id="imagePreview" class="w-24 h-24 rounded-xl overflow-hidden border-2 border-white/10 bg-gradient-to-br from-primary-500/20 to-purple-500/20 flex items-center justify-center">
                            <?php if (!empty($profile['featured_image'])): ?>
                                <img src="<?= $baseUrl ?>/<?= htmlspecialchars($profile['featured_image']) ?>" alt="Profile" class="w-full h-full object-cover">
                            <?php else: ?>
                                <span class="text-2xl font-bold text-white/50"><?= strtoupper(substr($profile['fullname'] ?? 'U', 0, 1)) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="flex-1 space-y-3">
                        <div>
                            <input type="file" name="featured_image" id="imageInput" accept="image/*"
                                class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-xs file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:bg-primary-500/20 file:text-primary-400 file:text-xs file:font-medium file:cursor-pointer hover:file:bg-primary-500/30 transition-all">
                            <p class="text-xs text-gray-500 mt-1">JPG, PNG, GIF, WebP. Max 5MB.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-1.5 rounded-lg text-xs font-medium hover:from-primary-600 hover:to-purple-700 transition-all">
                                <i class="fas fa-upload mr-1"></i>Upload
                            </button>
                            <?php if (!empty($profile['featured_image'])): ?>
                                <span class="text-xs text-green-400"><i class="fas fa-check-circle mr-1"></i>Uploaded</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </form>

            <!-- CV/Resume Section -->
            <form method="POST" enctype="multipart/form-data" class="bg-dark-900 border border-white/5 rounded-xl p-4 modal-stagger">
                <input type="hidden" name="form_type" value="resume">
                <h2 class="text-sm font-semibold text-white border-b border-white/5 pb-2 mb-3">Resume / CV</h2>
                
                <div class="space-y-3">
                    <?php if (!empty($profile['cv_file'])): ?>
                        <div class="flex items-center gap-3 p-3 bg-white/5 border border-white/10 rounded-lg">
                            <div class="w-9 h-9 rounded-lg bg-green-500/10 flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-file-pdf text-green-400 text-sm"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs text-white font-medium truncate"><?= basename($profile['cv_file']) ?></p>
                            </div>
                            <a href="<?= $baseUrl ?>/<?= htmlspecialchars($profile['cv_file']) ?>" download class="text-primary-400 hover:text-primary-300 text-xs transition-colors">
                                <i class="fas fa-download"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <div>
                        <input type="file" name="cv_file" id="cvInput" accept=".pdf,.doc,.docx"
                            class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-xs file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:bg-primary-500/20 file:text-primary-400 file:text-xs file:font-medium file:cursor-pointer hover:file:bg-primary-500/30 transition-all">
                        <p class="text-xs text-gray-500 mt-1">PDF, DOC, DOCX. Max 10MB.</p>
                    </div>
                    
                    <button type="submit" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-1.5 rounded-lg text-xs font-medium hover:from-primary-600 hover:to-purple-700 transition-all">
                        <i class="fas fa-upload mr-1"></i>Upload Resume
                    </button>
                </div>
            </form>
        </div>

        <!-- Row 2: Personal Information + Social Media Links -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <!-- Personal Information -->
            <form method="POST" class="bg-dark-900 border border-white/5 rounded-xl p-4 space-y-3 modal-stagger">
                <input type="hidden" name="form_type" value="info">
                <h2 class="text-sm font-semibold text-white border-b border-white/5 pb-2">Personal Information</h2>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Full Name</label>
                        <input type="text" name="fullname" value="<?= htmlspecialchars($profile['fullname'] ?? '') ?>" required
                            class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($profile['email'] ?? '') ?>" required
                            class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Phone</label>
                        <input type="text" name="phone_num" value="<?= htmlspecialchars($profile['phone_num'] ?? '') ?>"
                            class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Address</label>
                        <input type="text" name="address" value="<?= htmlspecialchars($profile['address'] ?? '') ?>"
                            class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Tagline</label>
                        <input type="text" name="tagline" value="<?= htmlspecialchars($profile['tagline'] ?? '') ?>"
                            class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Years of Experience</label>
                        <input type="number" name="year_experience" value="<?= htmlspecialchars($profile['year_experience'] ?? 0) ?>" min="0"
                            class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                    </div>
                </div>
                
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Description / Bio</label>
                    <textarea name="description" rows="4"
                        class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all"><?= htmlspecialchars($profile['description'] ?? '') ?></textarea>
                </div>
                
                <div class="flex justify-end">
                    <button type="submit" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">
                        <i class="fas fa-save mr-1.5"></i>Save Changes
                    </button>
                </div>
            </form>

            <!-- Social Media Links -->
            <form method="POST" class="bg-dark-900 border border-white/5 rounded-xl p-4 space-y-3 modal-stagger">
                <input type="hidden" name="form_type" value="social">
                <h2 class="text-sm font-semibold text-white border-b border-white/5 pb-2">Social Media Links</h2>
                
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1"><i class="fab fa-linkedin mr-1.5"></i>LinkedIn URL</label>
                        <input type="url" name="linkedin_url" value="<?= htmlspecialchars($profile['linkedin_url'] ?? '') ?>" placeholder="https://linkedin.com/in/yourprofile"
                            class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1"><i class="fab fa-github mr-1.5"></i>GitHub URL</label>
                        <input type="url" name="github_url" value="<?= htmlspecialchars($profile['github_url'] ?? '') ?>" placeholder="https://github.com/yourusername"
                            class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1"><i class="fas fa-graduation-cap mr-1.5"></i>Google Scholar URL</label>
                        <input type="url" name="google_scholar_url" value="<?= htmlspecialchars($profile['google_scholar_url'] ?? '') ?>" placeholder="https://scholar.google.com/citations?user=YOUR_ID"
                            class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                    </div>
                </div>
                
                <div class="flex justify-end">
                    <button type="submit" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">
                        <i class="fas fa-save mr-1.5"></i>Save Social Links
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
document.getElementById('imageInput')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(ev) {
            document.getElementById('imagePreview').innerHTML = 
                `<img src="${ev.target.result}" alt="Preview" class="w-full h-full object-cover">`;
        };
        reader.readAsDataURL(file);
    }
});

document.getElementById('cvInput')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const label = this.parentElement.querySelector('p');
        if (label) label.textContent = `Selected: ${file.name}`;
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
