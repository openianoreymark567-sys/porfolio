<?php
require_once __DIR__ . '/../../classes/Auth.php';
$auth = new Auth();
$auth->requireAuth();
$pageTitle = 'Blog';
require_once __DIR__ . '/../../classes/Blog.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $blogModel = new Blog();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $blogModel->create([
            'user_id' => $_SESSION['user_id'] ?? 1,
            'title' => $_POST['title'],
            'slug' => $_POST['slug'] ?? strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['title']), '-')),
            'excerpt' => $_POST['excerpt'] ?? '',
            'content' => $_POST['content'] ?? '',
            'category' => $_POST['category'] ?? '',
            'tags' => $_POST['tags'] ?? '',
            'is_published' => isset($_POST['is_published']) ? 1 : 0
        ]);
    } else if ($action === 'update') {
        $blogModel->updateById($_POST['id'], [
            'title' => $_POST['title'],
            'slug' => $_POST['slug'] ?? strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['title']), '-')),
            'excerpt' => $_POST['excerpt'] ?? '',
            'content' => $_POST['content'] ?? '',
            'category' => $_POST['category'] ?? '',
            'tags' => $_POST['tags'] ?? '',
            'is_published' => isset($_POST['is_published']) ? 1 : 0
        ]);
    } else if ($action === 'delete') {
        $blogModel->deleteById($_POST['id']);
    }
    header('Location: ?success=' . urlencode($action ?? ($formType ?? 'saved')));
    exit;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$blogModel = new Blog();
$items = $blogModel->findAll('created_at DESC');
?>

<main class="flex-1 min-w-0 overflow-y-auto page-enter">
    <header class="bg-dark-900/50 border-b border-white/5 px-4 py-3 sticky top-0 z-30 backdrop-blur-xl flex items-center justify-between header-animate">
        <div class="flex items-center gap-4">
            <button onclick="toggleSidebar()" class="lg:hidden text-gray-400 hover:text-white"><i class="fas fa-bars text-xl"></i></button>
            <h1 class="text-lg font-bold text-white">Blog Management</h1>
        </div>
        <button onclick="openModal('createModal')" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">
            <i class="fas fa-plus mr-1.5"></i>Add Post
        </button>
    </header>
    
    <div class="p-4">
        
        <!-- Search & Info -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <input type="text" id="searchInput" placeholder="Search blog posts..." onkeyup="filterTable('blogTable', this.value)"
                class="w-full sm:w-64 bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm placeholder-gray-500 focus:outline-none focus:border-primary-500 transition-all">
            <span class="text-xs text-gray-500">Total: <?= count($items) ?> records</span>
        </div>
        
        <!-- DataTable -->
        <div class="bg-dark-900 border border-white/5 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table id="blogTable" class="w-full">
                    <thead>
                        <tr class="border-b border-white/5">
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">#</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">Title</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400 hidden sm:table-cell">Category</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">Status</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400 hidden md:table-cell">Date</th>
                            <th class="text-right px-4 py-3 text-xs font-medium text-gray-400">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php foreach ($items as $i => $item): ?>
                        <tr class="hover:bg-white/5 transition-all table-row-animate blog-row" style="<?= $i >= 10 ? 'display:none' : '' ?>">
                            <td class="px-4 py-3 text-xs text-gray-500"><?= $i + 1 ?></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-rose-500/10 flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-newspaper text-rose-400 text-xs"></i>
                                    </div>
                                    <div>
                                        <span class="text-sm text-white font-medium truncate max-w-[150px] block"><?= htmlspecialchars($item['title']) ?></span>
                                        <p class="text-xs text-gray-500 mt-0.5 truncate max-w-[150px]"><?= htmlspecialchars($item['excerpt']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 hidden sm:table-cell">
                                <span class="text-xs px-2 py-1 rounded-lg bg-primary-500/10 text-primary-400"><?= htmlspecialchars($item['category']) ?: 'Uncategorized' ?></span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-xs px-2 py-1 rounded-lg <?= $item['is_published'] ? 'bg-green-400/10 text-green-400' : 'bg-yellow-400/10 text-yellow-400' ?>">
                                    <?= $item['is_published'] ? 'Published' : 'Draft' ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 hidden md:table-cell">
                                <span class="text-xs px-2 py-1 rounded-lg bg-white/5 text-gray-300">
                                    <?= date('M d, Y', strtotime($item['created_at'])) ?>
                                </span>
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
                <p class="text-gray-500 text-sm text-center py-8">No blog posts found. Write your first post!</p>
            <?php endif; ?>
            
            <!-- Pagination -->
            <?php if (count($items) > 10): ?>
            <div class="p-3 border-t border-white/5 flex items-center justify-between">
                <span class="text-xs text-gray-500">Showing <span id="blogShowing">10</span> of <?= count($items) ?></span>
                <div id="blogPagination" class="flex items-center gap-1">
                    <button onclick="paginateTable('blog', -1)" class="prev-btn w-6 h-6 rounded bg-white/5 hover:bg-white/10 flex items-center justify-center text-gray-400 hover:text-white transition-all">
                        <i class="fas fa-chevron-left text-xs"></i>
                    </button>
                    <button onclick="paginateTable('blog', 1)" class="next-btn w-6 h-6 rounded bg-white/5 hover:bg-white/10 flex items-center justify-center text-gray-400 hover:text-white transition-all">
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
            <h3 class="text-base font-semibold text-white">Add Blog Post</h3>
            <button onclick="closeModal('createModal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="space-y-3 modal-stagger">
            <input type="hidden" name="action" value="create">
            <div>
                <label class="block text-xs text-gray-400 mb-1">Title</label>
                <input type="text" name="title" required placeholder="e.g. Getting Started with Laravel"
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Slug</label>
                    <input type="text" name="slug" placeholder="auto-generated"
                        class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                </div>
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Category</label>
                    <input type="text" name="category" placeholder="e.g. Tutorial"
                        class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                </div>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Tags</label>
                <input type="text" name="tags" placeholder="php, laravel, tutorial"
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" name="is_published" class="rounded border-white/10 text-primary-500 focus:ring-primary-500 bg-white/5">
                <label class="text-xs text-gray-400">Published</label>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Excerpt</label>
                <textarea name="excerpt" rows="2" placeholder="Short summary..."
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all"></textarea>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Content</label>
                <textarea name="content" rows="4" placeholder="Write your post content..."
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all font-mono"></textarea>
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
            <h3 class="text-base font-semibold text-white">Edit Blog Post</h3>
            <button onclick="closeModal('editModal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="space-y-3 modal-stagger" id="editForm">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editId">
            <div>
                <label class="block text-xs text-gray-400 mb-1">Title</label>
                <input type="text" name="title" id="editTitle" required
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Slug</label>
                    <input type="text" name="slug" id="editSlug"
                        class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                </div>
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Category</label>
                    <input type="text" name="category" id="editCategory"
                        class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                </div>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Tags</label>
                <input type="text" name="tags" id="editTags"
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" name="is_published" id="editIsPublished" class="rounded border-white/10 text-primary-500 focus:ring-primary-500 bg-white/5">
                <label class="text-xs text-gray-400">Published</label>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Excerpt</label>
                <textarea name="excerpt" id="editExcerpt" rows="2"
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all"></textarea>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Content</label>
                <textarea name="content" id="editContent" rows="4"
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all font-mono"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3">
                <button type="button" onclick="closeModal('editModal')" class="px-4 py-2 rounded-lg text-gray-400 hover:text-white text-sm transition-all">Cancel</button>
                <button type="submit" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">Update</button>
            </div>
        </form>
    </div>
</div>

<script>
const tableConfig = { blog: { total: <?= count($items) ?>, page: 0 } };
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
    document.getElementById('editSlug').value = item.slug || '';
    document.getElementById('editCategory').value = item.category || '';
    document.getElementById('editTags').value = item.tags || '';
    document.getElementById('editIsPublished').checked = item.is_published == 1;
    document.getElementById('editExcerpt').value = item.excerpt || '';
    document.getElementById('editContent').value = item.content || '';
    openModal('editModal');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
