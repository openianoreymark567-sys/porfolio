<?php
require_once __DIR__ . '/../../classes/Auth.php';
$auth = new Auth();
$auth->requireAuth();

$baseUrl = base_path();

$pageTitle = 'Projects';
require_once __DIR__ . '/../../classes/Project.php';
require_once __DIR__ . '/../../classes/Database.php';
$db = Database::getInstance();
$projectModel = new Project();
$uploadDir = __DIR__ . '/../../uploads/projects/';
$tempDir = __DIR__ . '/../../uploads/projects/temp/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
if (!is_dir($tempDir)) mkdir($tempDir, 0755, true);

function uploadProjectImage($file, $uploadDir) {
    if (!is_array($file) || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) return null;
    if (!isset($file['type']) || !isset($file['tmp_name']) || !isset($file['name']) || !isset($file['size'])) return null;
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024;
    if (!in_array($file['type'], $allowedTypes)) return null;
    if ($file['size'] > $maxSize) return null;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'project_' . uniqid() . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        return 'uploads/projects/' . $filename;
    }
    return null;
}

function moveTempToFinal($tempPath, $uploadDir) {
    if (strpos($tempPath, 'uploads/projects/temp/') !== 0) return $tempPath;
    $basename = basename($tempPath);
    $finalPath = $uploadDir . $basename;
    $fullTempPath = __DIR__ . '/../../' . $tempPath;
    if (file_exists($fullTempPath)) {
        rename($fullTempPath, $finalPath);
        return 'uploads/projects/' . $basename;
    }
    return null;
}

/** Accept only files inside uploads/projects/temp/ (prevents deleting arbitrary files). */
function safeTempPath($path) {
    $path = (string)$path;
    if (strpos($path, 'uploads/projects/temp/') !== 0) return null;
    $name = basename($path);
    if (!preg_match('/^temp_[A-Za-z0-9]+\.(jpe?g|png|gif|webp)$/i', $name)) return null;
    return 'uploads/projects/temp/' . $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jsonBody = json_decode(file_get_contents('php://input'), true);
    $action = $_POST['action'] ?? ($jsonBody['action'] ?? '');

    if ($action === 'upload_temp') {
        header('Content-Type: application/json');
        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'error' => 'No image uploaded']);
            exit;
        }
        $file = $_FILES['image'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowedTypes)) {
            echo json_encode(['success' => false, 'error' => 'Invalid file type']);
            exit;
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'error' => 'File too large (max 5MB)']);
            exit;
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'temp_' . uniqid() . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], $tempDir . $filename)) {
            echo json_encode(['success' => true, 'path' => 'uploads/projects/temp/' . $filename]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to save file']);
        }
        exit;
    }

    if ($action === 'replace_temp') {
        header('Content-Type: application/json');
        $oldPath = safeTempPath($_POST['old_path'] ?? '');
        $file = $_FILES['image'] ?? null;

        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'error' => 'No image uploaded']);
            exit;
        }
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowedTypes)) {
            echo json_encode(['success' => false, 'error' => 'Invalid file type']);
            exit;
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'error' => 'File too large (max 5MB)']);
            exit;
        }

        if ($oldPath && file_exists(__DIR__ . '/../../' . $oldPath)) {
            unlink(__DIR__ . '/../../' . $oldPath);
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'temp_' . uniqid() . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], $tempDir . $filename)) {
            echo json_encode(['success' => true, 'path' => 'uploads/projects/temp/' . $filename]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to save file']);
        }
        exit;
    }

    if ($action === 'delete_temp') {
        header('Content-Type: application/json');
        $path = safeTempPath($jsonBody['path'] ?? $_POST['path'] ?? '');
        if ($path && file_exists(__DIR__ . '/../../' . $path)) {
            unlink(__DIR__ . '/../../' . $path);
        }
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'create') {
        $slug = !empty($_POST['slug']) ? strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['slug']), '-')) : strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['title']), '-'));
        if (empty($slug)) $slug = 'project-' . uniqid();
        $existingSlug = $db->fetch("SELECT id FROM tbl_projects WHERE slug = ?", [$slug]);
        if ($existingSlug) $slug = $slug . '-' . uniqid();
        $data = [
            'title' => $_POST['title'],
            'slug' => $slug,
            'description' => $_POST['description'] ?? '',
            'project_url' => $_POST['project_url'] ?? '',
            'tags' => $_POST['tags'] ?? '',
            'is_published' => isset($_POST['is_published']) ? 1 : 0,
            'completion_date' => $_POST['completion_date'] ?? ''
        ];
        if (isset($_FILES['featured_image']) && is_array($_FILES['featured_image'])) {
            $img = uploadProjectImage($_FILES['featured_image'], $uploadDir);
            if ($img) $data['featured_image'] = $img;
        }

        $gallery = [];
        $galleryJson = $_POST['gallery_json'] ?? '[]';
        $galleryPaths = json_decode($galleryJson, true);
        if (is_array($galleryPaths)) {
            foreach ($galleryPaths as $path) {
                $finalPath = moveTempToFinal($path, $uploadDir);
                if ($finalPath) $gallery[] = $finalPath;
            }
        }
        if (!empty($gallery)) $data['gallery_images'] = json_encode($gallery);

        $projectModel->create($data);
        header('Location: ?success=' . urlencode($action ?? ($formType ?? 'saved')));
        exit;
    }

    if ($action === 'update') {
        $slug = !empty($_POST['slug']) ? strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['slug']), '-')) : strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['title']), '-'));
        if (empty($slug)) $slug = 'project-' . uniqid();
        $existingSlug = $db->fetch("SELECT id FROM tbl_projects WHERE slug = ? AND id != ?", [$slug, $_POST['id']]);
        if ($existingSlug) $slug = $slug . '-' . uniqid();
        $data = [
            'title' => $_POST['title'],
            'slug' => $slug,
            'description' => $_POST['description'] ?? '',
            'project_url' => $_POST['project_url'] ?? '',
            'tags' => $_POST['tags'] ?? '',
            'is_published' => isset($_POST['is_published']) ? 1 : 0,
            'completion_date' => $_POST['completion_date'] ?? ''
        ];
        // Replace the featured image only when a new one was actually uploaded
        $img = isset($_FILES['featured_image']) ? uploadProjectImage($_FILES['featured_image'], $uploadDir) : null;
        if ($img) {
            $existing = $projectModel->findById($_POST['id']);
            if (!empty($existing['featured_image']) && file_exists(__DIR__ . '/../../' . $existing['featured_image'])) {
                unlink(__DIR__ . '/../../' . $existing['featured_image']);
            }
            $data['featured_image'] = $img;
        } elseif (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            header('Location: ?error=invalid_image_type');
            exit;
        }

        $gallery = [];
        $galleryJson = $_POST['gallery_json'] ?? '[]';
        $galleryPaths = json_decode($galleryJson, true);
        if (is_array($galleryPaths)) {
            foreach ($galleryPaths as $path) {
                if (strpos($path, 'uploads/projects/temp/') === 0) {
                    $finalPath = moveTempToFinal($path, $uploadDir);
                    if ($finalPath) $gallery[] = $finalPath;
                } elseif (is_string($path) && strpos($path, 'uploads/projects/') === 0 && strpos($path, '..') === false) {
                    $gallery[] = $path;
                }
            }
        }

        $existing = $projectModel->findById($_POST['id']);
        if ($existing && !empty($existing['gallery_images'])) {
            $oldGallery = json_decode($existing['gallery_images'], true) ?: [];
            foreach ($oldGallery as $oldPath) {
                if (!in_array($oldPath, $gallery) && file_exists(__DIR__ . '/../../' . $oldPath)) {
                    unlink(__DIR__ . '/../../' . $oldPath);
                }
            }
        }

        $data['gallery_images'] = json_encode($gallery);
        $projectModel->updateById($_POST['id'], $data);
        header('Location: ?success=' . urlencode($action ?? ($formType ?? 'saved')));
        exit;
    }

    if ($action === 'delete') {
        $existing = $projectModel->findById($_POST['id']);
        if ($existing) {
            if (!empty($existing['featured_image']) && file_exists(__DIR__ . '/../../' . $existing['featured_image'])) {
                unlink(__DIR__ . '/../../' . $existing['featured_image']);
            }
            if (!empty($existing['gallery_images'])) {
                $gallery = json_decode($existing['gallery_images'], true) ?: [];
                foreach ($gallery as $img) {
                    if (file_exists(__DIR__ . '/../../' . $img)) {
                        unlink(__DIR__ . '/../../' . $img);
                    }
                }
            }
        }
        $projectModel->deleteById($_POST['id']);
        header('Location: ?success=' . urlencode($action ?? ($formType ?? 'saved')));
        exit;
    }

    header('Location: ?success=' . urlencode($action ?? ($formType ?? 'saved')));
    exit;
}

$items = $projectModel->findAll('created_at DESC');

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<main class="flex-1 min-w-0 overflow-y-auto page-enter">
    <header class="bg-dark-900/50 border-b border-white/5 px-4 py-3 sticky top-0 z-30 backdrop-blur-xl flex items-center justify-between header-animate">
        <div class="flex items-center gap-4">
            <button onclick="toggleSidebar()" class="lg:hidden text-gray-400 hover:text-white"><i class="fas fa-bars text-xl"></i></button>
            <h1 class="text-lg font-bold text-white">Projects Management</h1>
        </div>
        <button onclick="openModal('createModal')" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">
            <i class="fas fa-plus mr-1.5"></i>Add Project
        </button>
    </header>
    
    <div class="p-4">
        
        <!-- Search & Info -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <input type="text" id="searchInput" placeholder="Search projects..." onkeyup="filterTable('projectsTable', this.value)"
                class="w-full sm:w-64 bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm placeholder-gray-500 focus:outline-none focus:border-primary-500 transition-all">
            <span class="text-xs text-gray-500">Total: <?= count($items) ?> projects</span>
        </div>
        
        <!-- DataTable -->
        <div class="bg-dark-900 border border-white/5 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table id="projectsTable" class="w-full">
                    <thead>
                        <tr class="border-b border-white/5">
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">#</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">Title</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400 hidden sm:table-cell">Tags</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">Status</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400 hidden md:table-cell">Date</th>
                            <th class="text-right px-4 py-3 text-xs font-medium text-gray-400">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php foreach ($items as $i => $item):
                            $validDate = !empty($item['completion_date']) && $item['completion_date'] !== '0000-00-00';
                            $tagList = json_decode($item['tags'] ?? '', true);
                            if (!is_array($tagList)) $tagList = array_filter(array_map('trim', explode(',', (string)($item['tags'] ?? ''))));
                            $galleryCount = count(json_decode($item['gallery_images'] ?? '', true) ?: []);
                        ?>
                        <tr class="hover:bg-white/5 transition-all table-row-animate project-row" style="<?= $i >= 10 ? 'display:none' : '' ?>">
                            <td class="px-4 py-3 text-xs text-gray-500"><?= $i + 1 ?></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <?php if (!empty($item['featured_image'])): ?>
                                        <img src="<?= $baseUrl . '/' . htmlspecialchars($item['featured_image']) ?>" alt="" class="w-12 h-9 rounded-md object-cover flex-shrink-0 border border-white/10" loading="lazy" onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'w-12 h-9 rounded-md bg-red-500/10 flex items-center justify-center flex-shrink-0 text-red-400 text-[10px]',title:'Image file missing — edit the project to upload a new one',innerHTML:'<i class=&quot;fas fa-image&quot;></i>'}))">
                                    <?php else: ?>
                                        <div class="w-12 h-9 rounded-md bg-primary-500/10 flex items-center justify-center flex-shrink-0" title="No featured image">
                                            <i class="fas fa-image text-primary-400 text-xs"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="min-w-0">
                                        <span class="block text-sm text-white font-medium truncate max-w-[220px]"><?= htmlspecialchars(trim($item['title'])) ?></span>
                                        <span class="block text-[11px] text-gray-500"><i class="fas fa-images mr-1"></i><?= $galleryCount ?> image<?= $galleryCount === 1 ? '' : 's' ?><?php if (!empty($item['project_url'])): ?> · <a href="<?= htmlspecialchars($item['project_url']) ?>" target="_blank" rel="noopener" class="hover:text-primary-400">link <i class="fas fa-arrow-up-right-from-square text-[9px]"></i></a><?php endif; ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 hidden sm:table-cell">
                                <div class="flex flex-wrap gap-1 max-w-[200px]">
                                    <?php foreach (array_slice($tagList, 0, 3) as $t): ?><span class="text-[11px] px-2 py-0.5 rounded-md bg-white/5 text-gray-300"><?= htmlspecialchars($t) ?></span><?php endforeach; ?>
                                    <?php if (!$tagList): ?><span class="text-xs text-gray-600">—</span><?php endif; ?>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-xs px-2 py-1 rounded-lg <?= $item['is_published'] ? 'bg-green-400/10 text-green-400' : 'bg-yellow-400/10 text-yellow-400' ?>">
                                    <?= $item['is_published'] ? 'Published' : 'Draft' ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-400 hidden md:table-cell"><?= $validDate ? date('M d, Y', strtotime($item['completion_date'])) : '<span class="text-gray-600" title="No completion date set">—</span>' ?></td>
                            <td class="px-4 py-3 text-right">
                                <button class="edit-project-btn text-gray-400 hover:text-primary-400 mr-2"
                                    data-id="<?= $item['id'] ?>"
                                    data-title="<?= htmlspecialchars($item['title']) ?>"
                                    data-slug="<?= htmlspecialchars($item['slug'] ?? '') ?>"
                                    data-url="<?= htmlspecialchars($item['project_url'] ?? '') ?>"
                                    data-tags="<?= htmlspecialchars($item['tags'] ?? '') ?>"
                                    data-date="<?= $validDate ? htmlspecialchars($item['completion_date']) : '' ?>"
                                    data-published="<?= $item['is_published'] ?>"
                                    data-description="<?= htmlspecialchars($item['description'] ?? '') ?>"
                                    data-featured="<?= htmlspecialchars($item['featured_image'] ?? '') ?>"
                                    data-gallery="<?= htmlspecialchars($item['gallery_images'] ?? '') ?>"><i class="fas fa-edit text-sm"></i></button>
                                <form method="POST" class="inline" data-confirm="Delete this project?">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                    <button type="submit" class="text-gray-400 hover:text-red-400"><i class="fas fa-trash text-sm"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (empty($items)): ?>
                <p class="text-gray-500 text-sm text-center py-8">No projects found.</p>
            <?php endif; ?>
            
            <!-- Pagination -->
            <?php if (count($items) > 10): ?>
            <div class="p-3 border-t border-white/5 flex items-center justify-between">
                <span class="text-xs text-gray-500">Showing <span id="projectShowing">10</span> of <?= count($items) ?></span>
                <div id="projectPagination" class="flex items-center gap-1">
                    <button onclick="paginateTable('project', -1)" class="prev-btn w-6 h-6 rounded bg-white/5 hover:bg-white/10 flex items-center justify-center text-gray-400 hover:text-white transition-all">
                        <i class="fas fa-chevron-left text-xs"></i>
                    </button>
                    <button onclick="paginateTable('project', 1)" class="next-btn w-6 h-6 rounded bg-white/5 hover:bg-white/10 flex items-center justify-center text-gray-400 hover:text-white transition-all">
                        <i class="fas fa-chevron-right text-xs"></i>
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<div id="createModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-dark-800 border border-white/10 rounded-2xl w-full max-w-2xl p-6 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-6"><h3 class="text-lg font-semibold text-white">Add Project</h3><button onclick="closeModal('createModal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button></div>
        <form method="POST" enctype="multipart/form-data" class="space-y-4 modal-stagger" id="createForm">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="gallery_json" id="createGalleryJson" value="[]">
            <div><label class="block text-sm text-gray-400 mb-2">Title</label><input type="text" name="title" required class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-primary-500 transition-all"></div>
            <div><label class="block text-sm text-gray-400 mb-2">Slug</label><input type="text" name="slug" placeholder="auto-generated" class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-primary-500 transition-all"></div>
            <div><label class="block text-sm text-gray-400 mb-2">Project URL</label><input type="url" name="project_url" placeholder="https://..." class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-primary-500 transition-all"></div>
            <div><label class="block text-sm text-gray-400 mb-2">Tags</label><input type="text" name="tags" placeholder="PHP, Laravel, MySQL" class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-primary-500 transition-all"></div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm text-gray-400 mb-2">Completion Date</label><input type="date" name="completion_date" class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-primary-500 transition-all"></div>
                <div class="flex items-center gap-2 mt-6"><input type="checkbox" name="is_published" class="rounded border-white/10 text-primary-500 focus:ring-primary-500 bg-white/5"><label class="text-sm text-gray-400">Published</label></div>
            </div>
            <div><label class="block text-sm text-gray-400 mb-2">Description</label><textarea name="description" rows="4" class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-primary-500 transition-all"></textarea></div>
            <div><label class="block text-sm text-gray-400 mb-2">Featured Image</label><input type="file" name="featured_image" accept="image/*" class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-primary-500/20 file:text-primary-400 file:text-sm file:font-medium file:cursor-pointer hover:file:bg-primary-500/30 transition-all"><p class="text-xs text-gray-500 mt-1">JPG, PNG, GIF or WebP. Max 5MB.</p></div>
            <div>
                <label class="block text-sm text-gray-400 mb-2">Gallery Images</label>
                <div id="createGalleryContainer" class="mb-3">
                    <div id="createGalleryGrid" class="grid grid-cols-3 gap-3 mb-3"></div>
                    <div id="createGalleryEmpty" class="text-center py-4 border border-dashed border-white/10 rounded-xl">
                        <i class="fas fa-images text-gray-600 text-2xl mb-2"></i>
                        <p class="text-xs text-gray-500">No gallery images yet</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <label class="flex-1">
                        <input type="file" id="createGalleryFileInput" accept="image/*" multiple class="hidden">
                        <span class="flex items-center justify-center gap-2 w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm cursor-pointer hover:bg-white/10 transition-all">
                            <i class="fas fa-plus text-primary-400"></i>Add images
                        </span>
                    </label>
                </div>
                <p class="gallery-uploading hidden text-xs text-amber-400 mt-2"><i class="fas fa-circle-notch fa-spin mr-1"></i>Uploading <span>0</span> image(s)… please wait before saving.</p>
                <p class="text-xs text-gray-500 mt-1"><i class="fas fa-pen text-primary-400"></i> Edit &nbsp; <i class="fas fa-trash text-red-400"></i> Delete &nbsp; Drag to reorder</p>
            </div>
            <div class="flex justify-end gap-3 pt-4"><button type="button" onclick="closeModal('createModal')" class="px-5 py-2.5 rounded-xl text-gray-400 hover:text-white transition-all">Cancel</button><button type="submit" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-5 py-2.5 rounded-xl hover:from-primary-600 hover:to-purple-700 transition-all font-medium">Save</button></div>
        </form>
    </div>
</div>

<div id="editModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-dark-800 border border-white/10 rounded-2xl w-full max-w-2xl p-6 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-6"><h3 class="text-lg font-semibold text-white">Edit Project</h3><button onclick="closeModal('editModal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button></div>
        <form method="POST" enctype="multipart/form-data" class="space-y-4 modal-stagger" id="editForm">
            <input type="hidden" name="action" value="update"><input type="hidden" name="id" id="editId">
            <input type="hidden" name="gallery_json" id="editGalleryJson" value="[]">
            <div><label class="block text-sm text-gray-400 mb-2">Title</label><input type="text" name="title" id="editTitle" required class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-primary-500 transition-all"></div>
            <div><label class="block text-sm text-gray-400 mb-2">Slug</label><input type="text" name="slug" id="editSlug" class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-primary-500 transition-all"></div>
            <div><label class="block text-sm text-gray-400 mb-2">Project URL</label><input type="url" name="project_url" id="editProjectUrl" class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-primary-500 transition-all"></div>
            <div><label class="block text-sm text-gray-400 mb-2">Tags</label><input type="text" name="tags" id="editTags" class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-primary-500 transition-all"></div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm text-gray-400 mb-2">Completion Date</label><input type="date" name="completion_date" id="editCompletionDate" class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-primary-500 transition-all"></div>
                <div class="flex items-center gap-2 mt-6"><input type="checkbox" name="is_published" id="editIsPublished" class="rounded border-white/10 text-primary-500 focus:ring-primary-500 bg-white/5"><label class="text-sm text-gray-400">Published</label></div>
            </div>
            <div><label class="block text-sm text-gray-400 mb-2">Description</label><textarea name="description" id="editDescription" rows="4" class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-primary-500 transition-all"></textarea></div>
            <div>
                <label class="block text-sm text-gray-400 mb-2">Featured Image</label>
                <div id="editFeaturedPreview" class="hidden mb-2"><img src="" alt="Preview" class="w-32 h-24 object-cover rounded-xl border border-white/10"></div>
                <input type="file" name="featured_image" accept="image/*" class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-primary-500/20 file:text-primary-400 file:text-sm file:font-medium file:cursor-pointer hover:file:bg-primary-500/30 transition-all">
                <p class="text-xs text-gray-500 mt-1">Leave empty to keep current image.</p>
            </div>
            <div>
                <label class="block text-sm text-gray-400 mb-2">Gallery Images</label>
                <div id="editGalleryContainer" class="mb-3">
                    <div id="editGalleryGrid" class="grid grid-cols-3 gap-3 mb-3"></div>
                    <div id="editGalleryEmpty" class="text-center py-4 border border-dashed border-white/10 rounded-xl">
                        <i class="fas fa-images text-gray-600 text-2xl mb-2"></i>
                        <p class="text-xs text-gray-500">No gallery images yet</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <label class="flex-1">
                        <input type="file" id="editGalleryFileInput" accept="image/*" multiple class="hidden">
                        <span class="flex items-center justify-center gap-2 w-full bg-white/5 border border-white/10 rounded-xl px-4 py-2.5 text-white text-sm cursor-pointer hover:bg-white/10 transition-all">
                            <i class="fas fa-plus text-primary-400"></i>Add images
                        </span>
                    </label>
                </div>
                <p class="gallery-uploading hidden text-xs text-amber-400 mt-2"><i class="fas fa-circle-notch fa-spin mr-1"></i>Uploading <span>0</span> image(s)… please wait before saving.</p>
                <p class="text-xs text-gray-500 mt-1"><i class="fas fa-pen text-primary-400"></i> Edit &nbsp; <i class="fas fa-trash text-red-400"></i> Delete &nbsp; Drag to reorder</p>
            </div>
            <div class="flex justify-end gap-3 pt-4"><button type="button" onclick="closeModal('editModal')" class="px-5 py-2.5 rounded-xl text-gray-400 hover:text-white transition-all">Cancel</button><button type="submit" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-5 py-2.5 rounded-xl hover:from-primary-600 hover:to-purple-700 transition-all font-medium">Update</button></div>
        </form>
    </div>
</div>

<input type="file" id="hiddenEditFileInput" accept="image/*" class="hidden">

<script>
var currentEditProjectId = null;
var currentGallery = [];
var createGalleryPaths = [];
var editGalleryPaths = [];

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.edit-project-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            currentEditProjectId = btn.dataset.id;
            document.getElementById('editId').value = btn.dataset.id;
            document.getElementById('editTitle').value = btn.dataset.title || '';
            document.getElementById('editSlug').value = btn.dataset.slug || '';
            document.getElementById('editProjectUrl').value = btn.dataset.url || '';
            document.getElementById('editTags').value = btn.dataset.tags || '';
            document.getElementById('editCompletionDate').value = btn.dataset.date || '';
            document.getElementById('editIsPublished').checked = btn.dataset.published == '1';
            document.getElementById('editDescription').value = btn.dataset.description || '';
            
            var featuredPreview = document.getElementById('editFeaturedPreview');
            if (btn.dataset.featured) {
                featuredPreview.classList.remove('hidden');
                featuredPreview.querySelector('img').src = '<?= $baseUrl ?>/' + btn.dataset.featured;
            } else {
                featuredPreview.classList.add('hidden');
            }
            
            try {
                editGalleryPaths = JSON.parse(btn.dataset.gallery || '[]');
            } catch(e) {
                editGalleryPaths = [];
            }
            renderEditGalleryGrid();
            openModal('editModal');
        });
    });

    document.getElementById('createGalleryFileInput').addEventListener('change', function(e) {
        var files = e.target.files;
        if (!files.length) return;
        uploadTempImages(files, 'create');
        e.target.value = '';
    });

    document.getElementById('editGalleryFileInput').addEventListener('change', function(e) {
        var files = e.target.files;
        if (!files.length) return;
        uploadTempImages(files, 'edit');
        e.target.value = '';
    });

    document.getElementById('hiddenEditFileInput').addEventListener('change', function(e) {
        var file = e.target.files[0];
        if (!file || !this.dataset.index) return;
        var index = parseInt(this.dataset.index);
        replaceEditGalleryImage(index, file);
        e.target.value = '';
    });

    // Fill the gallery list before submit; wait if images are still uploading.
    // Registered in the capture phase so it runs before dashboard.js disables the button.
    document.getElementById('createForm').addEventListener('submit', function(e) {
        if (pendingUploads > 0) { e.preventDefault(); e.stopImmediatePropagation(); showToast('Please wait — images are still uploading.', 'warning'); return; }
        document.getElementById('createGalleryJson').value = JSON.stringify(createGalleryPaths);
    }, true);

    document.getElementById('editForm').addEventListener('submit', function(e) {
        if (pendingUploads > 0) { e.preventDefault(); e.stopImmediatePropagation(); showToast('Please wait — images are still uploading.', 'warning'); return; }
        document.getElementById('editGalleryJson').value = JSON.stringify(editGalleryPaths);
    }, true);
});

// Number of gallery uploads still in progress (Save waits for them)
var pendingUploads = 0;

function setUploading(delta) {
    pendingUploads = Math.max(0, pendingUploads + delta);
    document.querySelectorAll('.gallery-uploading').forEach(function(el) {
        el.classList.toggle('hidden', pendingUploads === 0);
        var n = el.querySelector('span');
        if (n) n.textContent = pendingUploads;
    });
}

function uploadTempImages(files, mode) {
    Array.from(files).forEach(function(file) {
        if (!file.type.startsWith('image/')) {
            showToast('"' + file.name + '" is not an image.', 'error');
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            showToast('"' + file.name + '" is larger than 5 MB.', 'error');
            return;
        }
        var formData = new FormData();
        formData.append('image', file);
        formData.append('action', 'upload_temp');
        setUploading(1);

        fetch('<?= $baseUrl ?>/dashboard/pages/projects.php', {
            method: 'POST',
            body: formData
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                if (mode === 'create') {
                    createGalleryPaths.push(data.path);
                    renderCreateGalleryGrid();
                } else {
                    editGalleryPaths.push(data.path);
                    renderEditGalleryGrid();
                }
            } else {
                showToast('Could not upload "' + file.name + '": ' + (data.error || 'unknown error'), 'error');
            }
        })
        .catch(function() {
            showToast('Upload failed for "' + file.name + '". Check your connection and try again.', 'error');
        })
        .finally(function() { setUploading(-1); });
    });
}

function renderCreateGalleryGrid() {
    var grid = document.getElementById('createGalleryGrid');
    var empty = document.getElementById('createGalleryEmpty');
    
    if (createGalleryPaths.length === 0) {
        grid.innerHTML = '';
        empty.classList.remove('hidden');
        return;
    }
    
    empty.classList.add('hidden');
    grid.innerHTML = '';
    
    createGalleryPaths.forEach(function(img, index) {
        var div = document.createElement('div');
        div.className = 'relative group rounded-xl overflow-hidden border border-white/10 aspect-[4/3] cursor-move';
        div.draggable = true;
        div.dataset.index = index;
        
        var imgEl = document.createElement('img');
        imgEl.src = '<?= $baseUrl ?>/' + img;
        imgEl.className = 'w-full h-full object-cover';
        imgEl.alt = 'Gallery ' + (index + 1);
        
        var overlay = document.createElement('div');
        overlay.className = 'absolute inset-0 bg-black/0 group-hover:bg-black/50 transition-all flex items-center justify-center gap-2 opacity-0 group-hover:opacity-100';
        overlay.innerHTML = 
            '<button type="button" onclick="editCreateGalleryImage(' + index + ')" class="w-8 h-8 rounded-full bg-primary-500/80 hover:bg-primary-500 flex items-center justify-center text-white text-xs transition-all transform scale-75 group-hover:scale-100" title="Edit image"><i class="fas fa-pen"></i></button>' +
            '<button type="button" onclick="removeCreateGalleryImage(' + index + ')" class="w-8 h-8 rounded-full bg-red-500/80 hover:bg-red-500 flex items-center justify-center text-white text-xs transition-all transform scale-75 group-hover:scale-100" title="Delete image"><i class="fas fa-trash"></i></button>';
        
        var counter = document.createElement('div');
        counter.className = 'absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/60 to-transparent px-2 py-1';
        counter.innerHTML = '<span class="text-xs text-white/70">' + (index + 1) + ' / ' + createGalleryPaths.length + '</span>';
        
        div.appendChild(imgEl);
        div.appendChild(overlay);
        div.appendChild(counter);
        
        div.addEventListener('dragstart', function(e) {
            e.dataTransfer.setData('text/plain', index);
            div.classList.add('opacity-50');
        });
        div.addEventListener('dragend', function() { div.classList.remove('opacity-50'); });
        div.addEventListener('dragover', function(e) { e.preventDefault(); div.classList.add('ring-2', 'ring-primary-500'); });
        div.addEventListener('dragleave', function() { div.classList.remove('ring-2', 'ring-primary-500'); });
        div.addEventListener('drop', function(e) {
            e.preventDefault();
            div.classList.remove('ring-2', 'ring-primary-500');
            var fromIndex = parseInt(e.dataTransfer.getData('text/plain'));
            if (fromIndex !== index) {
                var item = createGalleryPaths.splice(fromIndex, 1)[0];
                createGalleryPaths.splice(index, 0, item);
                renderCreateGalleryGrid();
            }
        });
        
        grid.appendChild(div);
    });
}

function editCreateGalleryImage(index) {
    var input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/*';
    input.onchange = function(e) {
        var file = e.target.files[0];
        if (!file) return;
        var oldPath = createGalleryPaths[index];
        var formData = new FormData();
        formData.append('image', file);
        formData.append('old_path', oldPath);
        formData.append('action', 'replace_temp');
        
        fetch('<?= $baseUrl ?>/dashboard/pages/projects.php', {
            method: 'POST',
            body: formData
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                fetch('<?= $baseUrl ?>/dashboard/pages/projects.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'delete_temp', path: oldPath})
                });
                createGalleryPaths[index] = data.path;
                renderCreateGalleryGrid();
            }
        });
    };
    input.click();
}

async function removeCreateGalleryImage(index) {
    if (!(await confirmDialog('Remove this image from the gallery?'))) return;
    var path = createGalleryPaths[index];
    fetch('<?= $baseUrl ?>/dashboard/pages/projects.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'delete_temp', path: path})
    });
    createGalleryPaths.splice(index, 1);
    renderCreateGalleryGrid();
}

function renderEditGalleryGrid() {
    var grid = document.getElementById('editGalleryGrid');
    var empty = document.getElementById('editGalleryEmpty');
    
    if (editGalleryPaths.length === 0) {
        grid.innerHTML = '';
        empty.classList.remove('hidden');
        return;
    }
    
    empty.classList.add('hidden');
    grid.innerHTML = '';
    
    editGalleryPaths.forEach(function(img, index) {
        var div = document.createElement('div');
        div.className = 'relative group rounded-xl overflow-hidden border border-white/10 aspect-[4/3] cursor-move';
        div.draggable = true;
        div.dataset.index = index;
        
        var imgEl = document.createElement('img');
        imgEl.src = '<?= $baseUrl ?>/' + img;
        imgEl.className = 'w-full h-full object-cover';
        imgEl.alt = 'Gallery ' + (index + 1);
        
        var overlay = document.createElement('div');
        overlay.className = 'absolute inset-0 bg-black/0 group-hover:bg-black/50 transition-all flex items-center justify-center gap-2 opacity-0 group-hover:opacity-100';
        overlay.innerHTML = 
            '<button type="button" onclick="editEditGalleryImage(' + index + ')" class="w-8 h-8 rounded-full bg-primary-500/80 hover:bg-primary-500 flex items-center justify-center text-white text-xs transition-all transform scale-75 group-hover:scale-100" title="Edit image"><i class="fas fa-pen"></i></button>' +
            '<button type="button" onclick="removeEditGalleryImage(' + index + ')" class="w-8 h-8 rounded-full bg-red-500/80 hover:bg-red-500 flex items-center justify-center text-white text-xs transition-all transform scale-75 group-hover:scale-100" title="Delete image"><i class="fas fa-trash"></i></button>';
        
        var counter = document.createElement('div');
        counter.className = 'absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/60 to-transparent px-2 py-1';
        counter.innerHTML = '<span class="text-xs text-white/70">' + (index + 1) + ' / ' + editGalleryPaths.length + '</span>';
        
        div.appendChild(imgEl);
        div.appendChild(overlay);
        div.appendChild(counter);
        
        div.addEventListener('dragstart', function(e) {
            e.dataTransfer.setData('text/plain', index);
            div.classList.add('opacity-50');
        });
        div.addEventListener('dragend', function() { div.classList.remove('opacity-50'); });
        div.addEventListener('dragover', function(e) { e.preventDefault(); div.classList.add('ring-2', 'ring-primary-500'); });
        div.addEventListener('dragleave', function() { div.classList.remove('ring-2', 'ring-primary-500'); });
        div.addEventListener('drop', function(e) {
            e.preventDefault();
            div.classList.remove('ring-2', 'ring-primary-500');
            var fromIndex = parseInt(e.dataTransfer.getData('text/plain'));
            if (fromIndex !== index) {
                var item = editGalleryPaths.splice(fromIndex, 1)[0];
                editGalleryPaths.splice(index, 0, item);
                renderEditGalleryGrid();
            }
        });
        
        grid.appendChild(div);
    });
}

function editEditGalleryImage(index) {
    var input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/*';
    input.onchange = function(e) {
        var file = e.target.files[0];
        if (!file) return;
        var oldPath = editGalleryPaths[index];
        var formData = new FormData();
        formData.append('image', file);
        formData.append('old_path', oldPath);
        formData.append('action', 'replace_temp');
        
        fetch('<?= $baseUrl ?>/dashboard/pages/projects.php', {
            method: 'POST',
            body: formData
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                if (oldPath.indexOf('uploads/projects/temp/') === 0) {
                    fetch('<?= $baseUrl ?>/dashboard/pages/projects.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({action: 'delete_temp', path: oldPath})
                    });
                }
                editGalleryPaths[index] = data.path;
                renderEditGalleryGrid();
            }
        });
    };
    input.click();
}

async function removeEditGalleryImage(index) {
    if (!(await confirmDialog('Remove this image from the gallery?'))) return;
    var path = editGalleryPaths[index];
    if (path.indexOf('uploads/projects/temp/') === 0) {
        fetch('<?= $baseUrl ?>/dashboard/pages/projects.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'delete_temp', path: path})
        });
    }
    editGalleryPaths.splice(index, 1);
    renderEditGalleryGrid();
}

// Pagination
const tableConfig = { project: { total: <?= count($items) ?>, page: 0 } };
const perPage = 10;

function paginateTable(type, dir) {
    const config = tableConfig[type];
    const maxPage = Math.ceil(config.total / perPage) - 1;
    
    let page = config.page + dir;
    if (page < 0) page = 0;
    if (page > maxPage) page = maxPage;
    config.page = page;
    
    const rows = document.querySelectorAll('.' + type + '-row');
    const start = page * perPage;
    
    rows.forEach((row, i) => {
        row.style.display = (i >= start && i < start + perPage) ? '' : 'none';
    });
    
    const showingEl = document.getElementById(type + 'Showing');
    if (showingEl) {
        showingEl.textContent = Math.min(start + perPage, config.total);
    }
}

function filterTable(tableId, query) {
    const table = document.getElementById(tableId);
    const rows = table.querySelectorAll('tbody tr');
    const lower = query.toLowerCase();
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(lower) ? '' : 'none';
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
