<?php
require_once __DIR__ . '/../../classes/Auth.php';
$auth = new Auth();
$auth->requireAuth();

$pageTitle = 'Skills';
require_once __DIR__ . '/../../classes/Skill.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $skillModel = new Skill();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $skillModel->create([
            'user_id' => $_SESSION['user_id'] ?? 1,
            'skills_name' => $_POST['skills_name'],
            'description' => $_POST['description'],
            'proficiency' => $_POST['proficiency']
        ]);
    } else if ($action === 'update') {
        $skillModel->updateById($_POST['id'], [
            'skills_name' => $_POST['skills_name'],
            'description' => $_POST['description'],
            'proficiency' => $_POST['proficiency']
        ]);
    } else if ($action === 'delete') {
        $skillModel->deleteById($_POST['id']);
    }
    header('Location: ?success=' . urlencode($action ?? ($formType ?? 'saved')));
    exit;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$skillModel = new Skill();
$skills = $skillModel->findAll('proficiency ASC, skills_name ASC');
?>

<main class="flex-1 min-w-0 overflow-y-auto page-enter">
    <header class="bg-dark-900/50 border-b border-white/5 px-4 py-3 sticky top-0 z-30 backdrop-blur-xl flex items-center justify-between header-animate">
        <div class="flex items-center gap-4">
            <button onclick="toggleSidebar()" class="lg:hidden text-gray-400 hover:text-white"><i class="fas fa-bars text-xl"></i></button>
            <h1 class="text-lg font-bold text-white">Skills Management</h1>
        </div>
        <button onclick="openModal('createModal')" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">
            <i class="fas fa-plus mr-1.5"></i>Add Skill
        </button>
    </header>
    
    <div class="p-4">
        
        <!-- Search & Info -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <input type="text" id="searchInput" placeholder="Search skills..." onkeyup="filterTable('skillsTable', this.value)"
                class="w-full sm:w-64 bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm placeholder-gray-500 focus:outline-none focus:border-primary-500 transition-all">
            <span class="text-xs text-gray-500">Total: <?= count($skills) ?> skills</span>
        </div>
        
        <!-- DataTable -->
        <div class="bg-dark-900 border border-white/5 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table id="skillsTable" class="w-full">
                    <thead>
                        <tr class="border-b border-white/5">
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">#</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">Skill Name</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400 hidden sm:table-cell">Description</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">Level</th>
                            <th class="text-right px-4 py-3 text-xs font-medium text-gray-400">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php foreach ($skills as $i => $skill): ?>
                            <tr class="hover:bg-white/5 transition-all table-row-animate skill-row" style="<?= $i >= 10 ? 'display:none' : '' ?>">
                                <td class="px-4 py-3 text-xs text-gray-500"><?= $i + 1 ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-primary-500/10 flex items-center justify-center flex-shrink-0">
                                            <i class="fas fa-code text-primary-400 text-xs"></i>
                                        </div>
                                        <span class="text-sm text-white font-medium"><?= htmlspecialchars($skill['skills_name']) ?></span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-400 hidden sm:table-cell max-w-[200px] truncate"><?= htmlspecialchars(substr($skill['description'] ?? '', 0, 50)) ?></td>
                                <td class="px-4 py-3">
                                    <span class="text-xs px-2 py-1 rounded-lg <?= match($skill['proficiency']) { 'expert' => 'bg-green-400/10 text-green-400', 'advanced' => 'bg-blue-400/10 text-blue-400', 'intermediate' => 'bg-yellow-400/10 text-yellow-400', default => 'bg-gray-400/10 text-gray-400' } ?> capitalize">
                                        <?= $skill['proficiency'] ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button onclick='editSkill(<?= json_encode($skill, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)' class="text-gray-400 hover:text-primary-400 mr-2"><i class="fas fa-edit text-sm"></i></button>
                                    <form method="POST" class="inline" data-confirm="Delete this skill?">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $skill['id'] ?>">
                                        <button type="submit" class="text-gray-400 hover:text-red-400"><i class="fas fa-trash text-sm"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (empty($skills)): ?>
                <p class="text-gray-500 text-sm text-center py-8">No skills found. Add your first skill!</p>
            <?php endif; ?>
            
            <!-- Pagination -->
            <?php if (count($skills) > 10): ?>
            <div class="p-3 border-t border-white/5 flex items-center justify-between">
                <span class="text-xs text-gray-500">Showing <span id="skillShowing">10</span> of <?= count($skills) ?></span>
                <div id="skillsPagination" class="flex items-center gap-1">
                    <button onclick="paginateTable('skill', -1)" class="prev-btn w-6 h-6 rounded bg-white/5 hover:bg-white/10 flex items-center justify-center text-gray-400 hover:text-white transition-all">
                        <i class="fas fa-chevron-left text-xs"></i>
                    </button>
                    <button onclick="paginateTable('skill', 1)" class="next-btn w-6 h-6 rounded bg-white/5 hover:bg-white/10 flex items-center justify-center text-gray-400 hover:text-white transition-all">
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
            <h3 class="text-base font-semibold text-white">Add New Skill</h3>
            <button onclick="closeModal('createModal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="space-y-3 modal-stagger">
            <input type="hidden" name="action" value="create">
            <div>
                <label class="block text-xs text-gray-400 mb-1">Skill Name</label>
                <input type="text" name="skills_name" required placeholder="e.g. JavaScript, PHP, Python"
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Description</label>
                <textarea name="description" rows="2" required placeholder="Brief description of your skill..."
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all"></textarea>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Proficiency Level</label>
                <select name="proficiency" required class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-primary-500 transition-all" style="color: #fff; background-color: #1e293b;">
                    <option value="" style="background:#1e293b; color:#fff;">Select level...</option>
                    <option value="beginner" style="background:#1e293b; color:#fff;">Beginner</option>
                    <option value="intermediate" style="background:#1e293b; color:#fff;">Intermediate</option>
                    <option value="advanced" style="background:#1e293b; color:#fff;">Advanced</option>
                    <option value="expert" style="background:#1e293b; color:#fff;">Expert</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-3">
                <button type="button" onclick="closeModal('createModal')" class="px-4 py-2 rounded-lg text-gray-400 hover:text-white text-sm transition-all">Cancel</button>
                <button type="submit" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">Save Skill</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-dark-800 border border-white/10 rounded-xl w-full max-w-md p-5 modal-enter">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-semibold text-white">Edit Skill</h3>
            <button onclick="closeModal('editModal')" class="text-gray-400 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="space-y-3 modal-stagger" id="editSkillForm">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editSkillId">
            <div>
                <label class="block text-xs text-gray-400 mb-1">Skill Name</label>
                <input type="text" name="skills_name" id="editSkillName" required
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Description</label>
                <textarea name="description" id="editSkillDesc" rows="2" required
                    class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all"></textarea>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Proficiency Level</label>
                <select name="proficiency" id="editSkillProficiency" required class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-primary-500 transition-all" style="color: #fff; background-color: #1e293b;">
                    <option value="" style="background:#1e293b; color:#fff;">Select level...</option>
                    <option value="beginner" style="background:#1e293b; color:#fff;">Beginner</option>
                    <option value="intermediate" style="background:#1e293b; color:#fff;">Intermediate</option>
                    <option value="advanced" style="background:#1e293b; color:#fff;">Advanced</option>
                    <option value="expert" style="background:#1e293b; color:#fff;">Expert</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-3">
                <button type="button" onclick="closeModal('editModal')" class="px-4 py-2 rounded-lg text-gray-400 hover:text-white text-sm transition-all">Cancel</button>
                <button type="submit" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">Update Skill</button>
            </div>
        </form>
    </div>
</div>

<script>
const tableConfig = { skill: { total: <?= count($skills) ?>, page: 0 } };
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

function editSkill(skill) {
    document.getElementById('editSkillId').value = skill.id;
    document.getElementById('editSkillName').value = skill.skills_name;
    document.getElementById('editSkillDesc').value = skill.description;
    document.getElementById('editSkillProficiency').value = skill.proficiency;
    openModal('editModal');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>