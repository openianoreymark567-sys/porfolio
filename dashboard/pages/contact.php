<?php
require_once __DIR__ . '/../../classes/Auth.php';
$auth = new Auth();
$auth->requireAuth();

$baseUrl = base_path();

$pageTitle = 'Messages';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_read') {
        $db->update('tbl_contactus', ['is_read' => 1], 'id = ?', [$_POST['id']]);
    } else if ($action === 'mark_unread') {
        $db->update('tbl_contactus', ['is_read' => 0], 'id = ?', [$_POST['id']]);
    } else if ($action === 'delete') {
        $db->delete('tbl_contactus', 'id = ?', [$_POST['id']]);
    } else if ($action === 'reply') {
        $msgId = intval($_POST['id']);
        $replySubject = trim($_POST['reply_subject'] ?? '');
        $replyBody = trim($_POST['reply_body'] ?? '');
        
        $original = $db->fetch("SELECT * FROM tbl_contactus WHERE id = ?", [$msgId]);
        
        if ($original && $replySubject && $replyBody) {
            $mailCfg = file_exists(__DIR__ . "/../../config/mail.php") ? require __DIR__ . "/../../config/mail.php" : null;
            if (!$mailCfg || empty($mailCfg["password"])) {
                header("Location: ?error=mail_not_configured");
                exit;
            }
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = $mailCfg["host"];
                $mail->SMTPAuth   = true;
                $mail->Username   = $mailCfg["username"];
                $mail->Password   = $mailCfg["password"];
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = (int)$mailCfg["port"];
                $mail->CharSet    = "UTF-8";

                $mail->setFrom($mailCfg["from_email"], $mailCfg["from_name"]);
                $mail->addAddress($original["email"], $original["name"]);
                $mail->addReplyTo($mailCfg["from_email"], $mailCfg["from_name"]);
                
                $mail->isHTML(true);
                $mail->Subject = $replySubject;
                $mail->Body = '
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
                    <div style="background: linear-gradient(135deg, #6366f1, #8b5cf6); padding: 20px; border-radius: 8px 8px 0 0;">
                        <h2 style="color: white; margin: 0;">Reply from Portfolio</h2>
                    </div>
                    <div style="background: #1e293b; padding: 24px; border: 1px solid #334155; border-top: none; border-radius: 0 0 8px 8px;">
                        <p style="color: #94a3b8; font-size: 13px; margin-bottom: 16px;">Re: ' . htmlspecialchars($original['subject']) . '</p>
                        <div style="color: #e2e8f0; font-size: 14px; line-height: 1.6; white-space: pre-wrap;">' . nl2br(htmlspecialchars($replyBody)) . '</div>
                        <hr style="border: none; border-top: 1px solid #334155; margin: 20px 0;">
                        <p style="color: #64748b; font-size: 12px;">This is a reply to your message sent on ' . date('M d, Y', strtotime($original['created_at'])) . '.</p>
                    </div>
                </div>';
                $mail->AltBody = "Re: {$original['subject']}\n\n" . strip_tags($replyBody);
                
                $mail->send();
                header('Location: ?success=reply_sent');
                exit;
            } catch (Exception $e) {
                header('Location: ?error=mail_failed');
                exit;
            }
        } else {
            header('Location: ?error=empty_fields');
            exit;
        }
    }
    header('Location: ?success=' . urlencode($action ?? ($formType ?? 'saved')));
    exit;
}

$messages = $db->fetchAll("SELECT * FROM tbl_contactus ORDER BY created_at DESC");
$unreadCount = $db->count('tbl_contactus', 'is_read = 0');

if (isset($_GET['view'])) {
    $msgId = intval($_GET['view']);
    $message = $db->fetch("SELECT * FROM tbl_contactus WHERE id = ?", [$msgId]);
    if ($message && !$message['is_read']) {
        $db->update('tbl_contactus', ['is_read' => 1], 'id = ?', [$msgId]);
        $message['is_read'] = 1;
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="flex-1 min-w-0 overflow-y-auto page-enter">
    <header class="bg-dark-900/50 border-b border-white/5 px-4 py-3 sticky top-0 z-30 backdrop-blur-xl flex items-center justify-between header-animate">
        <div class="flex items-center gap-4">
            <button onclick="toggleSidebar()" class="lg:hidden text-gray-400 hover:text-white"><i class="fas fa-bars text-xl"></i></button>
            <h1 class="text-lg font-bold text-white">Messages</h1>
            <?php if ($unreadCount > 0): ?>
                <span class="text-xs bg-primary-500/10 text-primary-400 px-2 py-1 rounded-lg"><?= $unreadCount ?> unread</span>
            <?php endif; ?>
        </div>
    </header>
    
    <div class="p-4">
        
        <?php if (isset($message)): ?>
            <!-- Message Detail View -->
            <div class="mb-4">
                <a href="<?= $baseUrl ?>/dashboard/pages/contact.php" class="text-primary-400 hover:text-primary-300 text-sm"><i class="fas fa-arrow-left mr-1"></i>Back to Messages</a>
            </div>
            <div class="max-w-3xl space-y-4">
                <!-- Original Message -->
                <div class="bg-dark-900 border border-white/5 rounded-xl p-5">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2 class="text-lg font-bold text-white"><?= htmlspecialchars($message['name']) ?></h2>
                            <p class="text-sm text-gray-400"><?= htmlspecialchars($message['email']) ?></p>
                        </div>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-xs text-gray-400 mb-1">Subject</h3>
                        <p class="text-white font-medium text-sm"><?= htmlspecialchars($message['subject']) ?></p>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-xs text-gray-400 mb-1">Message</h3>
                        <div class="bg-white/5 rounded-lg p-3 text-gray-300 text-sm leading-relaxed whitespace-pre-wrap"><?= nl2br(htmlspecialchars($message['body'])) ?></div>
                    </div>
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span><i class="fas fa-clock mr-1"></i><?= date('M d, Y h:i A', strtotime($message['created_at'])) ?></span>
                        <div class="flex items-center gap-2">
                            <form method="POST" class="inline" data-confirm="Delete this message?">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $message['id'] ?>">
                                <button type="submit" class="text-red-400 hover:text-red-300"><i class="fas fa-trash mr-1"></i>Delete</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Reply Form -->
                <div class="bg-dark-900 border border-white/5 rounded-xl p-5">
                    <h3 class="text-sm font-bold text-white mb-4 flex items-center gap-2">
                        <i class="fas fa-reply text-primary-400"></i>Reply to <?= htmlspecialchars($message['name']) ?>
                    </h3>
                    <form method="POST" class="space-y-3">
                        <input type="hidden" name="action" value="reply">
                        <input type="hidden" name="id" value="<?= $message['id'] ?>">
                        <div>
                            <label class="text-xs text-gray-400 mb-1 block">Subject</label>
                            <input type="text" name="reply_subject" value="Re: <?= htmlspecialchars($message['subject']) ?>" required
                                class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all">
                        </div>
                        <div>
                            <label class="text-xs text-gray-400 mb-1 block">Message</label>
                            <textarea name="reply_body" rows="5" required placeholder="Type your reply..."
                                class="w-full bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm focus:outline-none focus:border-primary-500 transition-all resize-none"></textarea>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="bg-gradient-to-r from-primary-500 to-purple-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-purple-700 transition-all">
                                <i class="fas fa-paper-plane mr-1.5"></i>Send Reply
                            </button>
                            <span class="text-[11px] text-gray-500">via choopaxcreative@gmail.com</span>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Messages List -->
            <!-- Search & Info -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <input type="text" id="searchInput" placeholder="Search messages..." onkeyup="filterTable('msgTable', this.value)"
                    class="w-full sm:w-64 bg-white/5 border border-white/10 rounded-lg px-3 py-2 text-white text-sm placeholder-gray-500 focus:outline-none focus:border-primary-500 transition-all">
                <span class="text-xs text-gray-500">Total: <?= count($messages) ?> records</span>
            </div>
            
            <!-- DataTable -->
            <div class="bg-dark-900 border border-white/5 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table id="msgTable" class="w-full">
                        <thead>
                            <tr class="border-b border-white/5">
                                <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">#</th>
                                <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">From</th>
                                <th class="text-left px-4 py-3 text-xs font-medium text-gray-400 hidden sm:table-cell">Subject</th>
                                <th class="text-left px-4 py-3 text-xs font-medium text-gray-400">Date</th>
                                <th class="text-right px-4 py-3 text-xs font-medium text-gray-400">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5">
                            <?php foreach ($messages as $i => $msg): ?>
                            <tr class="hover:bg-white/5 transition-all table-row-animate msg-row <?= !$msg['is_read'] ? 'bg-primary-500/5' : '' ?>" style="<?= $i >= 10 ? 'display:none' : '' ?>">
                                <td class="px-4 py-3 text-xs text-gray-500"><?= $i + 1 ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <?php if (!$msg['is_read']): ?><span class="w-2 h-2 rounded-full bg-primary-500 flex-shrink-0"></span><?php endif; ?>
                                        <div class="w-8 h-8 rounded-lg bg-blue-500/10 flex items-center justify-center flex-shrink-0">
                                            <i class="fas fa-user text-blue-400 text-xs"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-sm font-medium <?= !$msg['is_read'] ? 'text-white' : 'text-gray-300' ?>"><?= htmlspecialchars($msg['name']) ?></h4>
                                            <p class="text-xs text-gray-500"><?= htmlspecialchars($msg['email']) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs hidden sm:table-cell">
                                    <p class="<?= !$msg['is_read'] ? 'text-white font-medium' : 'text-gray-300' ?> truncate max-w-[200px]"><?= htmlspecialchars($msg['subject']) ?></p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-xs px-2 py-1 rounded-lg bg-white/5 text-gray-300">
                                        <?= date('M d, Y', strtotime($msg['created_at'])) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="?view=<?= $msg['id'] ?>" class="text-gray-400 hover:text-primary-400 mr-2"><i class="fas fa-eye text-sm"></i></a>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="<?= $msg['is_read'] ? 'mark_unread' : 'mark_read' ?>">
                                        <input type="hidden" name="id" value="<?= $msg['id'] ?>">
                                        <button type="submit" class="text-gray-400 hover:text-amber-400 mr-2" title="<?= $msg['is_read'] ? 'Mark as unread' : 'Mark as read' ?>">
                                            <i class="fas <?= $msg['is_read'] ? 'fa-envelope' : 'fa-envelope-open' ?> text-sm"></i>
                                        </button>
                                    </form>
                                    <form method="POST" class="inline" data-confirm="Delete this message?">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $msg['id'] ?>">
                                        <button type="submit" class="text-gray-400 hover:text-red-400"><i class="fas fa-trash text-sm"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (empty($messages)): ?>
                    <p class="text-gray-500 text-sm text-center py-8">No messages found.</p>
                <?php endif; ?>
                
                <!-- Pagination -->
                <?php if (count($messages) > 10): ?>
                <div class="p-3 border-t border-white/5 flex items-center justify-between">
                    <span class="text-xs text-gray-500">Showing <span id="msgShowing">10</span> of <?= count($messages) ?></span>
                    <div id="msgPagination" class="flex items-center gap-1">
                        <button onclick="paginateTable('msg', -1)" class="prev-btn w-6 h-6 rounded bg-white/5 hover:bg-white/10 flex items-center justify-center text-gray-400 hover:text-white transition-all">
                            <i class="fas fa-chevron-left text-xs"></i>
                        </button>
                        <button onclick="paginateTable('msg', 1)" class="next-btn w-6 h-6 rounded bg-white/5 hover:bg-white/10 flex items-center justify-center text-gray-400 hover:text-white transition-all">
                            <i class="fas fa-chevron-right text-xs"></i>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
const tableConfig = { msg: { total: <?= count($messages) ?>, page: 0 } };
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
