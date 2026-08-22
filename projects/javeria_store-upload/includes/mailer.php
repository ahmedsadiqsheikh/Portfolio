<?php
/**
 * Mailer Helper (PHPMailer + SMTP, with file-log fallback)
 * =========================================================
 * send_email() is the single entry point for ALL outgoing mail.
 *
 * Behaviour:
 *  - If MAIL_ENABLED && vendor/autoload.php exists → real SMTP delivery via PHPMailer.
 *  - Otherwise → the composed message is appended to logs/emails.log so the
 *    notification pipeline can be verified without a live SMTP server.
 *  - Never throws / never kills the request — email failures are logged only.
 *
 * Usage:
 *   include_once __DIR__ . '/mailer.php';
 *   send_email($to, $to_name, $subject, $html_body, $alt_text);
 *   send_email_to_admin($subject, $html_body, $alt_text);
 */

require_once __DIR__ . '/../config/mail.php';

if (!defined('MAILER_AUTOLOADED')) {
    define('MAILER_AUTOLOADED', true);
    if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
        require_once __DIR__ . '/../vendor/autoload.php';
    }
}

/**
 * Append a formatted entry to logs/emails.log (creates the dir/file).
 */
function mail_log($type, $to, $subject, $body = '') {
    $dir  = MAIL_LOG_DIR;
    $file = $dir . '/emails.log';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $entry = '[' . date('Y-m-d H:i:s') . '] [' . strtoupper($type) . '] To: ' . $to
        . ' | Subject: ' . $subject;
    if ($body !== '') {
        // Keep the log readable — strip HTML tags and cap the length.
        $clean = trim(preg_replace('/\s+/', ' ', strip_tags($body)));
        $entry .= ' | Body: ' . (mb_strlen($clean) > 400 ? mb_substr($clean, 0, 400) . '…' : $clean);
    }
    @file_put_contents($file, $entry . PHP_EOL, FILE_APPEND | LOCK_EX);
}

/**
 * Build the From / Reply-To header block used by both delivery modes.
 */
function mail_headers_meta() {
    return [
        'from_email' => defined('MAIL_FROM_EMAIL') ? MAIL_FROM_EMAIL : 'no-reply@javeriastore.pk',
        'from_name'  => defined('MAIL_FROM_NAME')  ? MAIL_FROM_NAME  : 'Javeria Store',
        'reply_to'   => defined('MAIL_REPLY_TO')   ? MAIL_REPLY_TO   : '',
    ];
}

/**
 * Send an email. Returns true when accepted (SMTP send OR log fallback).
 *
 * @param string $to           Recipient email
 * @param string $to_name      Recipient display name (optional)
 * @param string $subject      Subject line
 * @param string $html         HTML body
 * @param string $alt          Plain-text body (optional; derived from $html if empty)
 * @param string $attach_name  Optional attachment filename (e.g. 'invoice.pdf')
 * @param string $attach_data  Optional attachment content (file bytes)
 * @return bool
 */
function send_email($to, $to_name, $subject, $html, $alt = '', $attach_name = '', $attach_data = '') {
    // Sanity: never attempt delivery to an empty address.
    if (!is_string($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        log_error('send_email() called with invalid recipient', ['to' => $to]);
        return false;
    }

    $meta = mail_headers_meta();
    $alt  = $alt !== '' ? $alt : trim(preg_replace('/\s+/', ' ', strip_tags($html)));

    // ── 1) Real delivery when configured ──
    if (defined('MAIL_ENABLED') && MAIL_ENABLED && class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true); // exceptions enabled
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->SMTPAuth   = (bool)MAIL_SMTP_AUTH;
            $mail->Username   = MAIL_USERNAME;
            $mail->Password   = MAIL_PASSWORD;
            $mail->Port       = (int)MAIL_PORT;
            if (defined('MAIL_ENCRYPTION') && MAIL_ENCRYPTION !== '') {
                $mail->SMTPSecure = MAIL_ENCRYPTION;
            }
            $mail->CharSet = 'UTF-8';

            $mail->setFrom($meta['from_email'], $meta['from_name']);
            $mail->addAddress($to, $to_name);
            if ($meta['reply_to'] !== '') {
                $mail->addReplyTo($meta['reply_to'], $meta['from_name']);
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $html;
            $mail->AltBody = $alt;

            // Optional attachment (e.g. the invoice PDF)
            if ($attach_name !== '' && $attach_data !== '') {
                $mail->addStringAttachment($attach_data, $attach_name);
            }

            $ok = $mail->send();
            mail_log('smtp-sent', $to . ($to_name ? " ($to_name)" : ''), $subject, $html);
            return $ok;
        } catch (Throwable $e) {
            log_error('SMTP delivery failed', [
                'to'      => $to,
                'subject' => $subject,
                'error'   => $e->getMessage(),
            ]);
            mail_log('smtp-failed', $to, $subject, $html);
            return false;
        }
    }

    // ── 2) Log fallback (dev / not yet configured) ──
    $attach_note = $attach_name !== '' ? ' | Attachment: ' . $attach_name . ' (' . strlen($attach_data) . ' bytes)' : '';
    mail_log('log-only', $to . ($to_name ? " ($to_name)" : ''), $subject . $attach_note, $html);
    return true;
}

/**
 * Send a notification to the store admin (new order / new message alerts).
 *
 * @return bool
 */
function send_email_to_admin($subject, $html, $alt = '') {
    $to   = defined('MAIL_ADMIN_EMAIL') && MAIL_ADMIN_EMAIL !== '' ? MAIL_ADMIN_EMAIL : 'admin@javeriastore.pk';
    $name = defined('MAIL_ADMIN_NAME')  && MAIL_ADMIN_NAME  !== '' ? MAIL_ADMIN_NAME  : 'Javeria Store Admin';
    return send_email($to, $name, $subject, $html, $alt);
}
