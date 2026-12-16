<?php
require_once __DIR__ . '/../../classes/Auth.php';
$auth = new Auth();
$auth->requireAdmin();   // only admins may manage accounts

$pageTitle = 'Users';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/User.php';

$db = Database::getInstance();
$userModel = new User();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = intval($_POST['id'] ?? 0);
    $me = intval($auth->getUserId());
    $email = trim($_POST['email'] ?? '');
    $role = in_array($_POST['role'] ?? 'user', ['admin', 'user'], true) ? $_POST['role'] : 'user';
    $password = $_POST['password'] ?? '';

    if (in_array($action, ['create', 'update'], true)) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || trim($_POST['name'] ?? '') === '') {
            header('Location: ?error=invalid_input'); exit;
        }
        $existing = $userModel->findByEmail($email);
        if ($existing && intval($existing['id']) !== $id) {
            header('Location: ?error=email_exists'); exit;
        }
        if (($action === 'create' || $password !== '') && strlen($password) < 8) {
            header('Location: ?error=weak_password'); exit;
        }
    }

    if ($action === 'create') {
        $userModel->create([
            'name' => trim($_POST['name']),
            'username' => trim($_POST['username'] ?? '') ?: null,
            'email' => $email,
            'role' => $role,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ]);
    } else if ($action === 'update') {
        $data = [
            'name' => trim($_POST['name']),
            'username' => trim($_POST['username'] ?? '') ?: null,
            'email' => $email,
            'role' => $role,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        // Never let an admin lock themselves out
        if ($id === $me) {
            $data['role'] = 'admin';
            $data['is_active'] = 1;
        }
        if ($password !== '') {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $userModel->updateById($id, $data);
    } else if ($action === 'delete') {
        $target = $userModel->findById($id);
        $adminCount = $db->count('users', "role = 'admin' AND is_active = 1");
        if ($id === $me) {
            header('Location: ?error=delete_self'); exit;
        }
        if ($target && $target['role'] === 'admin' && $adminCount <= 1) {
            header('Location: ?error=last_admin'); exit;
        }
        $userModel->deleteById($id);
    }
    header('Location: ?success=' . urlencode($action ?: 'saved'));
    exit;
}

$items = $userModel->findAll('id ASC');

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="flex-1 min-w-0 overflow-y-auto page-enter">
    <header class="bg-dark-900/50 border-b border-white/5 px-4 py-3 sticky top-0 z-30 backdrop-blur-xl flex items-center justify-between header-animate">
        <div class="flex items-center gap-4">
            <button onclick="toggleSidebar()" class="lg:hidden text-gray-400 hover:text-white"><i class="fas fa-bars text-xl"></i></button>
            <h1 class="text-lg font-bold text-white">User Management</h1>
        </div>
        <button onclick="openModal('createModal')" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">
            <i class="fas fa-plus mr-1.5"></i>Add User
        </button>
    </header>
    
    <div class="p-4">
        
        <!-- Search & Info -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <input type="text" id="searchInput" placeholder="Search users..." onkeyup="filterTable('userTable', this.value)"
                class="w-full sm:w-64 bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm placeholder-gray-500 focus:outline-none focus:border-primary-500 transition-all">
            <span class="text-xs text-gray-500">Total: <?= count($items) ?> records</span>
        </div>
        
        <!-- DataTable -->
        <div class="bg-dark-900 border border-white/5 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table id="userTable" class="w-full">
                    <thead>
                        <tr class="border-b border-white/5">
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">#</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">User</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400 hidden sm:table-cell">Role</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400 hidden md:table-cell">Status</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400 hidden lg:table-cell">Joined</th>
                            <th class="text-right px-4 py-3 text-xs font-medium text-gray-400">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php foreach ($items as $i => $item): ?>
                        <tr class="hover:bg-white/5 transition-all table-row-animate user-row" style="<?= $i >= 10 ? 'display:none' : '' ?>">
                            <td class="px-4 py-3 text-xs text-gray-500"><?= $i + 1 ?></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-primary-500/10 flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-user text-primary-400 text-xs"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-medium text-white"><?= htmlspecialchars($item['name']) ?></h4>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars($item['email']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 hidden sm:table-cell">
                                <span class="text-xs px-2 py-1 rounded-lg <?= $item['role'] === 'admin' ? 'bg-amber-400/10 text-amber-400' : 'bg-blue-400/10 text-blue-400' ?> capitalize">
                                    <?= $item['role'] ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 hidden md:table-cell">
                                <span class="text-xs px-2 py-1 rounded-lg <?= $item['is_active'] ? 'bg-green-400/10 text-green-400' : 'bg-red-400/10 text-red-400' ?>">
                                    <?= $item['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 hidden lg:table-cell">
                                <span class="text-xs text-gray-400"><?= date('M d, Y', strtotime($item['created_at'])) ?></span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <?php $itemSafe = $item; unset($itemSafe['password']); ?>
                                <button onclick='editUser(<?= json_encode($itemSafe, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)' class="text-gray-400 hover:text-primary-400 mr-2"><i class="fas fa-edit text-sm"></i></button>
                                <?php if (intval($item['id']) !== 1): ?>
                                <form method="POST" class="inline" data-confirm="Delete this user?">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                    <button type="submit" class="text-gray-400 hover:text-red-400"><i class="fas fa-trash text-sm"></i></button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (empty($items)): ?>
                <p class="text-gray-500 text-sm text-center py-8">No users found.</p>
            <?php endif; ?>
            
            <!-- Pagination -->
            <?php if (count($items) > 10): ?>
            <div class="p-3 border-t border-white/5 flex items-center justify-between">
                <span class="text-xs text-gray-500">Showing <span id="userShowing">10</span> of <?= count($items) ?></span>
                <div id="userPagination" class="flex items-center gap-1">
                    <button onclick="paginateTable('user', -1)" class="prev-btn w-6 h-6 rounded bg-white/5 hover:bg-white/10 flex items-center justify-center text-gray-400 hover:text-white transition-all">
                        <i class="fas fa-chevron-left text-xs"></i>
                    </button>
                    <button onclick="paginateTable('user', 1)" class="next-btn w-6 h-6 rounded bg-white/5 hover:bg-white/10 flex items-center justify-center text-gray-400 hover:text-white transition-all">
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
    <div class="bg-dark-900 border border-white/10 rounded-xl w-full max-w-md p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-white">Add New User</h3>
            <button onclick="closeModal('createModal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="action" value="create">
            <div>
                <label class="text-xs text-gray-400 mb-1 block">Full Name *</label>
                <input type="text" name="name" required class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500">
            </div>
            <div>
                <label class="text-xs text-gray-400 mb-1 block">Username</label>
                <input type="text" name="username" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500">
            </div>
            <div>
                <label class="text-xs text-gray-400 mb-1 block">Email *</label>
                <input type="email" name="email" required class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500">
            </div>
            <div>
                <label class="text-xs text-gray-400 mb-1 block">Password *</label>
                <input type="password" name="password" required class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-xs text-gray-400 mb-1 block">Role</label>
                    <select name="role" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="flex items-end pb-1">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 rounded bg-white/5 border-white/10 text-primary-500 focus:ring-primary-500">
                        <span class="text-xs text-gray-400">Active</span>
                    </label>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('createModal')" class="px-4 py-2 rounded-lg bg-white/5 text-gray-400 text-sm hover:bg-white/10 transition-all">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-gradient-to-r from-primary-500 to-purple-600 text-white text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">Create User</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-dark-900 border border-white/10 rounded-xl w-full max-w-md p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-white">Edit User</h3>
            <button onclick="closeModal('editModal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editUserId">
            <div>
                <label class="text-xs text-gray-400 mb-1 block">Full Name *</label>
                <input type="text" name="name" id="editUserName" required class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500">
            </div>
            <div>
                <label class="text-xs text-gray-400 mb-1 block">Username</label>
                <input type="text" name="username" id="editUserUsername" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500">
            </div>
            <div>
                <label class="text-xs text-gray-400 mb-1 block">Email *</label>
                <input type="email" name="email" id="editUserEmail" required class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500">
            </div>
            <div>
                <label class="text-xs text-gray-400 mb-1 block">Password (leave blank to keep)</label>
                <input type="password" name="password" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-xs text-gray-400 mb-1 block">Role</label>
                    <select name="role" id="editUserRole" class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="flex items-end pb-1">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" id="editUserActive" value="1" class="w-4 h-4 rounded bg-white/5 border-white/10 text-primary-500 focus:ring-primary-500">
                        <span class="text-xs text-gray-400">Active</span>
                    </label>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('editModal')" class="px-4 py-2 rounded-lg bg-white/5 text-gray-400 text-sm hover:bg-white/10 transition-all">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-gradient-to-r from-primary-500 to-purple-600 text-white text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">Update User</button>
            </div>
        </form>
    </div>
</div>

<script>
const tableConfig = { user: { total: <?= count($items) ?>, page: 0 } };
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

function editUser(user) {
    document.getElementById('editUserId').value = user.id;
    document.getElementById('editUserName').value = user.name;
    document.getElementById('editUserUsername').value = user.username || '';
    document.getElementById('editUserEmail').value = user.email;
    document.getElementById('editUserRole').value = user.role;
    document.getElementById('editUserActive').checked = parseInt(user.is_active) === 1;
    openModal('editModal');
}

function openModal(id) {
    const modal = document.getElementById(id);
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeModal(id) {
    const modal = document.getElementById(id);
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
