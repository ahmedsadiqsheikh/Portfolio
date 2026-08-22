<?php
/**
 * Mail Configuration (PHPMailer + SMTP)
 * =====================================
 * Production-ready defaults: the ONLY thing you must supply to start sending
 * real mail is an SMTP account — MAIL_USERNAME + MAIL_PASSWORD (via env vars
 * on your host, e.g. cPanel "Environment Variables", or by editing below):
 *
 *   MAIL_USERNAME=you@yourdomain.com
 *   MAIL_PASSWORD=your-smtp-password-or-app-password
 *
 * Everything else is derived:
 *   - MAIL_ENABLED is turned ON automatically once MAIL_USERNAME is set.
 *     Force it with the MAIL_ENABLED env var (true/false) if you ever need to
 *     override (e.g. keep log-only mode during a dry run).
 *   - MAIL_FROM_EMAIL defaults to your SMTP username (a real, owned address),
 *     so emails never come from a non-existent placeholder domain.
 *   - MAIL_ADMIN_EMAIL (new-order / new-message alerts) defaults to the same
 *     From address; set it to your store's support inbox to override.
 *
 * When mail is NOT configured, every email is still composed and written to
 * logs/emails.log so the pipeline stays verifiable in dev.
 *
 * Quick SMTP references:
 *   - Gmail:      smtp.gmail.com, port 587, tls, app password
 *   - Mailtrap:   smtp.mailtrap.io, port 2525, tls
 *   - SendGrid:   smtp.sendgrid.net, port 587, tls
 *   - cPanel:     mail.yourdomain.com, port 465 (ssl) or 587 (tls)
 */

// ── SMTP credentials (defined first — later defaults derive from them) ──
if (!defined('MAIL_USERNAME')) {
    define('MAIL_USERNAME', getenv('MAIL_USERNAME') ?: '');   // your SMTP username / email
}
if (!defined('MAIL_PASSWORD')) {
    define('MAIL_PASSWORD', getenv('MAIL_PASSWORD') ?: '');   // your SMTP password / app password
}

if (!defined('MAIL_HOST')) {
    define('MAIL_HOST', getenv('MAIL_HOST') ?: 'smtp.gmail.com');
}
if (!defined('MAIL_PORT')) {
    define('MAIL_PORT', 587);
}
if (!defined('MAIL_SMTP_AUTH')) {
    define('MAIL_SMTP_AUTH', true);
}
if (!defined('MAIL_ENCRYPTION')) {
    define('MAIL_ENCRYPTION', 'tls');       // 'tls' | 'ssl' | ''
}

// ── Master switch ──
// An explicit MAIL_ENABLED env var wins; otherwise mail is enabled automatically
// once SMTP credentials exist (MAIL_USERNAME is set). Until then, emails are
// logged to logs/emails.log instead of being sent.
if (!defined('MAIL_ENABLED')) {
    $env_mail_enabled = getenv('MAIL_ENABLED');
    if ($env_mail_enabled !== false) {
        define('MAIL_ENABLED', in_array(strtolower(trim($env_mail_enabled)), ['1', 'true', 'yes', 'on'], true));
    } else {
        define('MAIL_ENABLED', MAIL_USERNAME !== '');
    }
}

// ── From header ──
// Default to the authenticated SMTP username so the From address is always a
// real, owned mailbox. Override with MAIL_FROM_EMAIL for a branded address on
// the same domain (some relays require From == authenticated user).
if (!defined('MAIL_FROM_EMAIL')) {
    define('MAIL_FROM_EMAIL', MAIL_USERNAME !== '' ? MAIL_USERNAME : 'no-reply@javeriastore.pk');
}
if (!defined('MAIL_FROM_NAME')) {
    define('MAIL_FROM_NAME', 'Javeria Store');
}
if (!defined('MAIL_REPLY_TO')) {
    define('MAIL_REPLY_TO', '');            // optional; shown as Reply-To
}

// Where admin notifications (new order, new contact message) are sent.
// Defaults to the From address; set MAIL_ADMIN_EMAIL to your support inbox.
if (!defined('MAIL_ADMIN_EMAIL')) {
    $env_admin_email = getenv('MAIL_ADMIN_EMAIL');
    define('MAIL_ADMIN_EMAIL', ($env_admin_email !== false && $env_admin_email !== '')
        ? $env_admin_email
        : MAIL_FROM_EMAIL);
}
if (!defined('MAIL_ADMIN_NAME')) {
    define('MAIL_ADMIN_NAME', 'Javeria Store Admin');
}

// Log directory for the fallback email log.
if (!defined('MAIL_LOG_DIR')) {
    define('MAIL_LOG_DIR', __DIR__ . '/../logs');
}
