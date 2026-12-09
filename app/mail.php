<?php
defined('TJM') || exit;

require_once __DIR__ . '/vendor/phpmailer/Exception.php';
require_once __DIR__ . '/vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/vendor/phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Sends an email through the info@ mailbox. Returns true on success.
 * Never throws: a failed email must not lose a booking.
 */
function send_mail(string $to, string $subject, string $html, string $text, ?string $reply_to = null, array $attachments = []): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    try {
        if (cfg('mail_transport') === 'log') {
            $file = cfg('mail_log_file') ?: sys_get_temp_dir() . '/tjm-mail.log';
            $names = implode(', ', array_map(fn($a) => $a['name'], $attachments));
            file_put_contents($file, "=== " . now() . "\nTo: $to\nReply-To: " . ($reply_to ?? '') . "\nSubject: $subject\nAttachments: $names\n\n$text\n\n", FILE_APPEND);
            return true;
        }
        $m = new PHPMailer(true);
        $m->isSMTP();
        $m->Host = (string) cfg('smtp_host');
        $m->Port = (int) cfg('smtp_port', 465);
        $m->SMTPSecure = cfg('smtp_secure', 'ssl') === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
        $m->SMTPAuth = true;
        $m->Username = (string) cfg('smtp_user');
        $m->Password = (string) cfg('smtp_pass');
        $m->CharSet = 'UTF-8';
        $m->Timeout = 15;
        $m->setFrom((string) cfg('mail_from'), (string) cfg('mail_from_name', 'Team Jonty Massage'));
        $m->addAddress($to);
        if ($reply_to && filter_var($reply_to, FILTER_VALIDATE_EMAIL)) $m->addReplyTo($reply_to);
        $m->Subject = $subject;
        $m->isHTML(true);
        $m->Body = $html;
        $m->AltBody = $text;
        foreach ($attachments as $a) $m->addStringAttachment($a['data'], $a['name'], PHPMailer::ENCODING_BASE64, $a['type']);
        $m->send();
        return true;
    } catch (Throwable $e) {
        error_log('TJM mail failed to ' . $to . ': ' . $e->getMessage());
        return false;
    }
}

/* ---------- Templates ---------- */

function mail_layout(string $title, string $body_html): string
{
    $site = h(cfg('site_url', 'https://teamjontymassage.com'));
    return '<!DOCTYPE html><html lang="en-GB"><body style="margin:0;background:#f2f4f3;font-family:Arial,Helvetica,sans-serif;color:#1a1c1e">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f4f3;padding:24px 12px"><tr><td align="center">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff">'
        . '<tr><td style="background:#0b0c0d;padding:22px 28px;color:#ffffff;font-size:18px;font-weight:bold;letter-spacing:.5px">TEAM JONTY <span style="color:#5cab49">MASSAGE</span></td></tr>'
        . '<tr><td style="padding:28px;font-size:15px;line-height:1.6">'
        . '<h1 style="font-size:22px;margin:0 0 16px;color:#0b0c0d">' . h($title) . '</h1>' . $body_html . '</td></tr>'
        . '<tr><td style="padding:18px 28px;background:#f7f8f7;font-size:13px;color:#5b6168;line-height:1.5">'
        . 'Team Jonty Massage · White Horse Leisure &amp; Tennis Centre, Audlett Drive, Abingdon, OX14 3PJ<br>'
        . 'WhatsApp 07542 039366 · <a href="mailto:info@teamjontymassage.com" style="color:#3f8a30">info@teamjontymassage.com</a> · <a href="' . $site . '" style="color:#3f8a30">teamjontymassage.com</a>'
        . '</td></tr></table></td></tr></table></body></html>';
}

function mail_rows(array $rows): string
{
    $out = '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;margin:8px 0 18px">';
    foreach ($rows as $k => $v) {
        if ($v === '' || $v === null) continue;
        $out .= '<tr><td style="padding:8px 12px 8px 0;border-bottom:1px solid #e2e5e8;font-weight:bold;width:38%;vertical-align:top">' . h($k) . '</td>'
            . '<td style="padding:8px 0;border-bottom:1px solid #e2e5e8;vertical-align:top">' . nl2br(h($v)) . '</td></tr>';
    }
    return $out . '</table>';
}

function text_rows(array $rows): string
{
    $out = '';
    foreach ($rows as $k => $v) if ($v !== '' && $v !== null) $out .= "$k: $v\n";
    return $out;
}

function booking_summary_rows(array $b, bool $for_admin = false): array
{
    $rows = [
        'Reference' => $b['ref'],
        'Treatment' => $b['treatment_name'] . ' (' . (int) $b['duration_min'] . ' min, ' . money((int) $b['price_pence']) . ')',
    ];
    if ($b['start_at']) {
        $rows['Appointment'] = fmt_dt($b['start_at']);
    } else {
        $rows['Preferred'] = trim(($b['preferred_date'] ? fmt_date($b['preferred_date']) : 'Any day') . ', ' . ($b['preferred_time'] ?: 'any time'));
    }
    if ($for_admin) {
        $rows['Name'] = $b['client_name'];
        $rows['Mobile'] = $b['client_phone'];
        $rows['Email'] = $b['client_email'];
        $rows['First visit'] = $b['first_visit'] ? 'Yes' : 'No';
        $rows['What\'s bothering them'] = $b['message'] ?? '';
    }
    return $rows;
}

function mail_new_request_to_steve(array $b): bool
{
    $link = cfg('site_url') . '/admin/booking.php?id=' . (int) $b['id'];
    $rows = booking_summary_rows($b, true);
    $html = '<p>A new booking request has come in from the website.</p>' . mail_rows($rows)
        . '<p><a href="' . h($link) . '" style="display:inline-block;background:#5cab49;color:#071005;padding:12px 20px;font-weight:bold;text-decoration:none">Open in admin</a></p>'
        . '<p style="font-size:13px;color:#5b6168">Reply to this email to answer ' . h($b['client_name']) . ' directly.</p>';
    $text = "New booking request from the website.\n\n" . text_rows($rows) . "\nOpen in admin: $link\n";
    return send_mail((string) cfg('notify_to'), 'New booking request: ' . $b['client_name'] . ', ' . $b['treatment_name'], mail_layout('New booking request', $html), $text, $b['client_email'] ?: null);
}

function mail_request_received(array $b): bool
{
    $first = explode(' ', trim($b['client_name']))[0];
    $rows = booking_summary_rows($b);
    $html = '<p>Hi ' . h($first) . ',</p><p>Thanks for your booking request. I\'ll check my diary and confirm your appointment, usually the same day.</p>'
        . mail_rows($rows)
        . '<p>No payment is taken now. Payment details will come with your confirmation.</p><p>If anything changes, just reply to this email or message me on WhatsApp on 07542 039366.</p><p>Steve<br>Team Jonty Massage</p>';
    $text = "Hi $first,\n\nThanks for your booking request. I'll check my diary and confirm your appointment, usually the same day.\n\n" . text_rows($rows)
        . "\nNo payment is taken now. Payment details will come with your confirmation.\n\nIf anything changes, reply to this email or WhatsApp 07542 039366.\n\nSteve\nTeam Jonty Massage\n";
    return send_mail($b['client_email'], 'Booking request received (' . $b['ref'] . ')', mail_layout('Booking request received', $html), $text, (string) cfg('notify_to'));
}

function mail_confirmed(array $b, bool $updated = false): bool
{
    $first = explode(' ', trim($b['client_name']))[0];
    $rows = booking_summary_rows($b);
    $rows['Where'] = 'White Horse Leisure & Tennis Centre, Audlett Drive, Abingdon, OX14 3PJ';
    $intro = $updated ? 'Your appointment has been updated. Here are the new details:' : 'Your appointment is confirmed. See you soon!';
    $info = '<p><strong>Finding me:</strong> if you\'re not a leisure centre member, tell reception you\'re here for sports massage and they\'ll let you through. I\'m happy to meet you in reception.</p>'
        . '<p><strong>Payment:</strong> exact cash or bank transfer on the day. Please ask if you need bank details.</p>'
        . '<p><strong>What to wear:</strong> your modesty is always covered. Tight sports leggings are fine if you\'d rather keep them on, and please bring a bobble for long hair.</p>'
        . '<p><strong>Cancellations:</strong> please give at least 24 hours\' notice, otherwise the full fee is charged.</p>';
    $html = '<p>Hi ' . h($first) . ',</p><p>' . h($intro) . '</p>' . mail_rows($rows) . $info
        . '<p>A calendar invite is attached. Any questions, reply here or WhatsApp 07542 039366.</p><p>Steve<br>Team Jonty Massage</p>';
    $text = "Hi $first,\n\n$intro\n\n" . text_rows($rows)
        . "\nFinding me: if you're not a member, tell reception you're here for sports massage.\nPayment: exact cash or bank transfer on the day.\nCancellations: at least 24 hours' notice, otherwise the full fee is charged.\n\nSteve\nTeam Jonty Massage\nWhatsApp 07542 039366\n";
    $subject = ($updated ? 'Appointment updated: ' : 'Appointment confirmed: ') . fmt_dt($b['start_at']);
    return send_mail($b['client_email'], $subject, mail_layout($updated ? 'Appointment updated' : 'Appointment confirmed', $html), $text, (string) cfg('notify_to'), [
        ['data' => booking_ics($b), 'name' => 'team-jonty-massage.ics', 'type' => 'text/calendar; charset=utf-8; method=PUBLISH'],
    ]);
}

function mail_cancelled(array $b): bool
{
    $first = explode(' ', trim($b['client_name']))[0];
    $when = $b['start_at'] ? ' on ' . fmt_dt($b['start_at']) : '';
    $html = '<p>Hi ' . h($first) . ',</p><p>Your ' . h($b['treatment_name']) . ' appointment' . h($when) . ' (ref ' . h($b['ref']) . ') has been cancelled.</p>'
        . '<p>If you\'d like to rebook, reply to this email, message me on WhatsApp on 07542 039366, or request a new time at <a href="' . h(cfg('site_url')) . '/contact-us/#book" style="color:#3f8a30">teamjontymassage.com</a>.</p><p>Steve<br>Team Jonty Massage</p>';
    $text = "Hi $first,\n\nYour {$b['treatment_name']} appointment$when (ref {$b['ref']}) has been cancelled.\n\nTo rebook, reply to this email, WhatsApp 07542 039366, or visit " . cfg('site_url') . "/contact-us/\n\nSteve\nTeam Jonty Massage\n";
    return send_mail($b['client_email'], 'Appointment cancelled (' . $b['ref'] . ')', mail_layout('Appointment cancelled', $html), $text, (string) cfg('notify_to'));
}

function ics_escape(string $s): string
{
    return str_replace(["\\", ';', ',', "\n"], ["\\\\", '\;', '\,', '\n'], $s);
}

function booking_ics(array $b): string
{
    $tz = new DateTimeZone((string) cfg('timezone', 'Europe/London'));
    $utc = new DateTimeZone('UTC');
    $start = (new DateTime($b['start_at'], $tz))->setTimezone($utc);
    $end = (clone $start)->modify('+' . (int) $b['duration_min'] . ' minutes');
    $host = parse_url((string) cfg('site_url'), PHP_URL_HOST) ?: 'teamjontymassage.com';
    $lines = [
        'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Team Jonty Massage//Bookings//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
        'BEGIN:VEVENT',
        'UID:' . $b['ref'] . '@' . $host,
        'DTSTAMP:' . gmdate('Ymd\THis\Z'),
        'DTSTART:' . $start->format('Ymd\THis\Z'),
        'DTEND:' . $end->format('Ymd\THis\Z'),
        'SUMMARY:' . ics_escape($b['treatment_name'] . ' with Steve, Team Jonty Massage'),
        'LOCATION:' . ics_escape('White Horse Leisure & Tennis Centre, Audlett Drive, Abingdon, OX14 3PJ'),
        'DESCRIPTION:' . ics_escape('Ref ' . $b['ref'] . '. Questions or changes: WhatsApp 07542 039366 or info@teamjontymassage.com. 24 hours\' notice needed for cancellations.'),
        'END:VEVENT', 'END:VCALENDAR',
    ];
    return implode("\r\n", $lines) . "\r\n";
}
