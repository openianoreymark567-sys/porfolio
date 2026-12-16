<?php
// Translate ?success=... / ?error=... redirects into a friendly toast message.
$flashMessages = [
    'success' => [
        'create' => 'Item added successfully.',
        'update' => 'Changes saved.',
        'delete' => 'Item deleted.',
        'mark_read' => 'Message marked as read.',
        'mark_unread' => 'Message marked as unread.',
        'reply_sent' => 'Your reply was sent.',
        'picture' => 'Profile picture updated.',
        'resume' => 'Resume uploaded.',
        'info' => 'Profile information saved.',
        'social' => 'Social links saved.',
        'reset' => 'Appearance reset to defaults.',
        'saved' => 'Saved successfully.',
        '1' => 'Saved successfully.',
    ],
    'error' => [
        'csrf' => 'Your session security token expired. Please try that again.',
        'forbidden' => 'You need administrator rights for that page.',
        'upload_failed' => 'Upload failed. Check the file type and size, then try again.',
        'mail_failed' => 'The reply could not be sent. Check the SMTP settings in config/mail.php.',
        'mail_not_configured' => 'Email is not configured yet. Copy config/mail.example.php to config/mail.php.',
        'empty_fields' => 'Please fill in all required fields.',
        'invalid_image_type' => 'That image type is not supported. Use JPG, PNG, GIF or WebP.',
        'image_too_large' => 'Image is too large (max 5 MB).',
        'invalid_cv_type' => 'Resume must be a PDF or Word document.',
        'cv_too_large' => 'Resume is too large (max 10 MB).',
        'email_exists' => 'Another account already uses that email.',
        'invalid_input' => 'Please enter a name and a valid email address.',
        'weak_password' => 'Passwords must be at least 8 characters.',
        'delete_self' => 'You cannot delete your own account while signed in.',
        'last_admin' => 'You cannot delete the last active administrator.',
    ],
];
$flash = null;
if (isset($_GET['error'])) {
    $flash = ['type' => 'error', 'message' => $flashMessages['error'][$_GET['error']] ?? 'Something went wrong. Please try again.'];
} elseif (isset($_GET['success'])) {
    $flash = ['type' => 'success', 'message' => $flashMessages['success'][$_GET['success']] ?? 'Saved successfully.'];
}
?>
    </div>

    <script src="<?= $baseUrl ?>/assets/js/dashboard.js?v=<?= filemtime(__DIR__ . '/../../assets/js/dashboard.js') ?>"></script>
    <?php if ($flash): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            showToast(<?= json_encode($flash['message']) ?>, <?= json_encode($flash['type']) ?>);
            // Clean the URL so a refresh doesn't show the message again
            var url = new URL(window.location.href);
            url.searchParams.delete('success');
            url.searchParams.delete('error');
            window.history.replaceState({}, '', url.pathname + (url.search || '') + url.hash);
        });
    </script>
    <?php endif; ?>
</body>
</html>
