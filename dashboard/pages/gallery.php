<?php
require_once __DIR__ . '/../../classes/Auth.php';
$auth = new Auth();
$auth->requireAuth();

$pageTitle = 'Gallery';
require_once __DIR__ . '/../../classes/Gallery.php';

function handleGalleryUpload() {
    if (!isset($_FILES['file_upload']) || $_FILES['file_upload']['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $file = $_FILES['file_upload'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'mp4', 'webm'];
    if (!in_array($ext, $allowed)) {
        return null;
    }
    $uploadDir = __DIR__ . '/../../uploads/gallery/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $filename = 'gallery_' . uniqid() . '.' . $ext;
    $filepath = $uploadDir . $filename;
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return 'uploads/gallery/' . $filename;
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $galleryModel = new Gallery();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $filePath = handleGalleryUpload();
        if (!$filePath) {
            header('Location: ?error=upload_failed');
            exit;
        }
        $galleryModel->create([
            'user_id' => $_SESSION['user_id'] ?? 1,
            'title' => $_POST['title'],
            'description' => $_POST['description'] ?? '',
            'file_path' => $filePath,
            'file_type' => $_POST['file_type'] ?? 'image',
            'category' => $_POST['category'] ?? 'general',
            'tags' => !empty($_POST['tags']) ? json_encode(array_map('trim', explode(',', $_POST['tags']))) : null,
            'sort_order' => intval($_POST['sort_order'] ?? 0),
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0
        ]);
    } else if ($action === 'update') {
        $data = [
            'title' => $_POST['title'],
            'description' => $_POST['description'] ?? '',
            'file_type' => $_POST['file_type'] ?? 'image',
            'category' => $_POST['category'] ?? 'general',
            'tags' => !empty($_POST['tags']) ? json_encode(array_map('trim', explode(',', $_POST['tags']))) : null,
            'sort_order' => intval($_POST['sort_order'] ?? 0),
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0
        ];
        $filePath = handleGalleryUpload();
        if ($filePath) {
            $data['file_path'] = $filePath;
        }
        $galleryModel->updateById($_POST['id'], $data);
    } else if ($action === 'delete') {
        $galleryModel->deleteById($_POST['id']);
    }
    header('Location: ?success=' . urlencode($action ?? ($formType ?? 'saved')));
    exit;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$galleryModel = new Gallery();
$items = $galleryModel->findAll('created_at DESC');
?>

<main class="flex-1 min-w-0 overflow-y-auto page-enter">
    <header class="bg-dark-900/50 border-b border-white/5 px-4 py-3 sticky top-0 z-30 backdrop-blur-xl flex items-center justify-between header-animate">
        <div class="flex items-center gap-4">
            <button onclick="toggleSidebar()" class="lg:hidden text-gray-400 hover:text-white"><i class="fas fa-bars text-xl"></i></button>
            <h1 class="text-lg font-bold text-white">Gallery Management</h1>
        </div>
        <button onclick="openModal('createModal')" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">
            <i class="fas fa-plus mr-1.5"></i>Add Item
        </button>
    </header>
    
    <div class="p-4">
        
        <!-- Search & Info -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <input type="text" id="searchInput" placeholder="Search gallery..." onkeyup="filterTable('galleryTable', this.value)"
                class="w-full sm:w-64 bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm placeholder-gray-500 focus:outline-none focus:border-primary-500 transition-all">
            <span class="text-xs text-gray-500">Total: <?= count($items) ?> records</span>
        </div>
        
        <!-- DataTable -->
        <div class="bg-dark-900 border border-white/5 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table id="galleryTable" class="w-full">
                    <thead>
                        <tr class="border-b border-white/5">
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">#</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">Title</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400 hidden sm:table-cell">Type</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400 hidden md:table-cell">Category</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400 hidden lg:table-cell">Tags</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400 hidden sm:table-cell">Order</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">Featured</th>
                            <th class="text-right px-4 py-3 text-xs font-medium text-gray-400">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php foreach ($items as $i => $item): ?>
                        <tr class="hover:bg-white/5 transition-all table-row-animate gallery-row" style="<?= $i >= 10 ? 'display:none' : '' ?>">
                            <td class="px-4 py-3 text-xs text-gray-500"><?= $i + 1 ?></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-cyan-500/10 flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-image text-cyan-400 text-xs"></i>
                                    </div>
                                    <span class="text-sm text-white font-medium truncate max-w-[150px]"><?= htmlspecialchars($item['title']) ?></span>
                                </div>
                            </td>
                            <td class="px-4 py-3 hidden sm:table-cell">
                                <span class="text-xs px-2 py-1 rounded-lg bg-primary-500/10 text-primary-400 capitalize"><?= $item['file_type'] ?></span>
                            </td>
                            <td class="px-4 py-3 hidden md:table-cell">
                                <span class="text-xs px-2 py-1 rounded-lg bg-white/5 text-gray-300"><?= htmlspecialchars($item['category']) ?></span>
                            </td>
                            <td class="px-4 py-3 hidden lg:table-cell">
                                <?php
                                $itemTags = !empty($item['tags']) ? json_decode($item['tags'], true) : [];
                                if (!is_array($itemTags)) $itemTags = [];
                                ?>
                                <div class="flex flex-wrap gap-1">
                                    <?php foreach (array_slice($itemTags, 0, 3) as $tag): ?>
                                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-primary-500/10 text-primary-400"><?= htmlspecialchars($tag) ?></span>
                                    <?php endforeach; ?>
                                    <?php if (count($itemTags) > 3): ?>
                                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-white/5 text-gray-500">+<?= count($itemTags) - 3 ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-4 py-3 hidden sm:table-cell">
                                <span class="text-xs text-gray-400"><?= $item['sort_order'] ?? 0 ?></span>
                            </td>
                            <td class="px-4 py-3">
                                <?= $item['is_featured'] ? '<span class="text-xs px-2 py-1 rounded-lg bg-amber-400/10 text-amber-400">Featured</span>' : '<span class="text-xs text-gray-500">-</span>' ?>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button onclick='editItem(<?= json_encode($item, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)' class="text-gray-400 hover:text-primary-400 mr-2"><i class="fas fa-edit text-sm"></i></button>
                                <form method="POST" class="inline" data-confirm="Delete?">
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
                <p class="text-gray-500 text-sm text-center py-8">No gallery items found. Add your first item!</p>
            <?php endif; ?>
            
            <!-- Pagination -->
            <?php if (count($items) > 10): ?>
            <div class="p-3 border-t border-white/5 flex items-center justify-between">
                <span class="text-xs text-gray-500">Showing <span id="galleryShowing">10</span> of <?= count($items) ?></span>
                <div id="galleryPagination" class="flex items-center gap-1">
                    <button onclick="paginateTable('gallery', -1)" class="prev-btn w-6 h-6 rounded bg-white/5 hover:bg-white/10 flex items-center justify-center text-gray-400 hover:text-white transition-all">
                        <i class="fas fa-chevron-left text-xs"></i>
                    </button>
                    <button onclick="paginateTable('gallery', 1)" class="next-btn w-6 h-6 rounded bg-white/5 hover:bg-white/10 flex items-center justify-center text-gray-400 hover:text-white transition-all">
                        <i class="fas fa-chevron-right text-xs"></i>
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Create Modal -->
<div id="createModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-dark-800 border border-white/10 rounded-xl w-full max-w-md p-5 modal-enter">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-semibold text-white">Add Gallery Item</h3>
            <button onclick="closeModal('createModal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" enctype="multipart/form-data" class="space-y-3 modal-stagger">
            <input type="hidden" name="action" value="create">
            <div>
                <label class="block text-xs text-gray-400 mb-1">Title</label>
                <input type="text" name="title" required placeholder="e.g. Project Screenshot"
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs text-gray-400 mb-1">File Type</label>
                    <select name="file_type" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-primary-500 transition-all" style="color: #fff; background-color: #1e293b;">
                        <option value="image" style="background:#1e293b; color:#fff;">Image</option>
                        <option value="video" style="background:#1e293b; color:#fff;">Video</option>
                        <option value="document" style="background:#1e293b; color:#fff;">Document</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Category</label>
                    <select name="category" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                        <option value="general" style="background:#1e293b; color:#fff;">General</option>
                        <option value="training" style="background:#1e293b; color:#fff;">Training</option>
                        <option value="projects" style="background:#1e293b; color:#fff;">Projects</option>
                        <option value="collection" style="background:#1e293b; color:#fff;">Creative Outputs</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Tags</label>
                <input type="text" name="tags" placeholder="e.g. Graphic Design, Poster, Logo (comma-separated)"
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                <p class="text-xs text-gray-500 mt-1">Separate tags with commas</p>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Sort Order</label>
                <input type="number" name="sort_order" value="0" min="0"
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Upload Image</label>
                <input type="file" name="file_upload" accept="image/*,video/*" required
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-primary-500/20 file:text-primary-400 hover:file:bg-primary-500/30 file:cursor-pointer">
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" name="is_featured" class="rounded border-white/10 text-primary-500 focus:ring-primary-500 bg-white/5">
                <label class="text-xs text-gray-400">Featured</label>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Description</label>
                <textarea name="description" rows="2" placeholder="Brief description..."
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3">
                <button type="button" onclick="closeModal('createModal')" class="px-4 py-2 rounded-lg text-gray-400 hover:text-white text-sm transition-all">Cancel</button>
                <button type="submit" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-dark-800 border border-white/10 rounded-xl w-full max-w-md p-5 modal-enter">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-semibold text-white">Edit Gallery Item</h3>
            <button onclick="closeModal('editModal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" enctype="multipart/form-data" class="space-y-3 modal-stagger" id="editForm">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editId">
            <div>
                <label class="block text-xs text-gray-400 mb-1">Title</label>
                <input type="text" name="title" id="editTitle" required
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs text-gray-400 mb-1">File Type</label>
                    <select name="file_type" id="editFileType" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-primary-500 transition-all" style="color: #fff; background-color: #1e293b;">
                        <option value="image" style="background:#1e293b; color:#fff;">Image</option>
                        <option value="video" style="background:#1e293b; color:#fff;">Video</option>
                        <option value="document" style="background:#1e293b; color:#fff;">Document</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Category</label>
                    <select name="category" id="editCategory" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                        <option value="general" style="background:#1e293b; color:#fff;">General</option>
                        <option value="training" style="background:#1e293b; color:#fff;">Training</option>
                        <option value="projects" style="background:#1e293b; color:#fff;">Projects</option>
                        <option value="collection" style="background:#1e293b; color:#fff;">Creative Outputs</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Tags</label>
                <input type="text" name="tags" id="editTags" placeholder="e.g. Graphic Design, Poster, Logo (comma-separated)"
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                <p class="text-xs text-gray-500 mt-1">Separate tags with commas</p>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Sort Order</label>
                <input type="number" name="sort_order" id="editSortOrder" value="0" min="0"
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Replace Image (leave blank to keep current)</label>
                <input type="file" name="file_upload" accept="image/*,video/*"
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-primary-500/20 file:text-primary-400 hover:file:bg-primary-500/30 file:cursor-pointer">
                <input type="hidden" name="existing_file_path" id="editFilePath">
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" name="is_featured" id="editIsFeatured" class="rounded border-white/10 text-primary-500 focus:ring-primary-500 bg-white/5">
                <label class="text-xs text-gray-400">Featured</label>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Description</label>
                <textarea name="description" id="editDescription" rows="2"
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3">
                <button type="button" onclick="closeModal('editModal')" class="px-4 py-2 rounded-lg text-gray-400 hover:text-white text-sm transition-all">Cancel</button>
                <button type="submit" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">Update</button>
            </div>
        </form>
    </div>
</div>

<script>
const tableConfig = { gallery: { total: <?= count($items) ?>, page: 0 } };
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

function editItem(item) {
    document.getElementById('editId').value = item.id;
    document.getElementById('editTitle').value = item.title;
    document.getElementById('editFileType').value = item.file_type || 'image';
    document.getElementById('editCategory').value = item.category || '';
    document.getElementById('editFilePath').value = item.file_path || '';
    document.getElementById('editIsFeatured').checked = item.is_featured == 1;
    document.getElementById('editDescription').value = item.description || '';
    document.getElementById('editSortOrder').value = item.sort_order || 0;
    let tags = [];
    try { tags = JSON.parse(item.tags || '[]'); } catch(e) {}
    document.getElementById('editTags').value = Array.isArray(tags) ? tags.join(', ') : '';
    openModal('editModal');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
