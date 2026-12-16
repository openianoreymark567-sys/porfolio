<?php
/**
 * SMTP settings used to reply to contact messages from the dashboard.
 * Copy this file to config/mail.php and fill in your own values.
 * For Gmail, create an App Password (Google Account > Security > App passwords).
 * config/mail.php is ignored by git — never commit real credentials.
 */
return [
    'host'       => 'smtp.gmail.com',
    'port'       => 587,
    'username'   => 'you@example.com',
    'password'   => 'your-app-password',
    'from_email' => 'you@example.com',
    'from_name'  => 'Your Name',
];
