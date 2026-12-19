<?php
declare(strict_types=1);

/**
 * Repdoc — BDRIS Tools grace-period notice email (2026-12-13).
 *
 * Owner-approved draft (2026-12-13): pre-2026-12-12 approved accounts
 * without an active subscription are told the grace period ends
 * 2026-12-13 23:59 and BDRIS Tools needs a subscription from
 * 2026-12-14. Sending is idempotent: anyone already in mail_log with
 * this exact subject (status 'sent') is never mailed again.
 *
 * Send paths: admin/emails.php panel (manual, admin session) and
 * admin/grace-notice-trigger.php (token endpoint, hard time gate
 * 2026-12-13 11:00–23:59 Asia/Dhaka for the scheduled send).
 */

require_once __DIR__ . '/mail.php';

if (!function_exists('repdoc_grace_notice_subject')) {
    function repdoc_grace_notice_subject(): string
    {
        return 'আজই শেষ দিন: BDRIS Tools-এর গ্রেস পিরিয়ড আজ রাত ১১:৫৯-এ শেষ';
    }
}

if (!function_exists('repdoc_grace_notice_text')) {
    function repdoc_grace_notice_text(): string
    {
        return "আসসালামু আলাইকুম,\n\n"
            . "Repdoc-এর সঙ্গে থাকার জন্য ধন্যবাদ। একটি জরুরি খবর জানাচ্ছি, যাতে আপনার কাজে কোনো বিঘ্ন না ঘটে।\n\n"
            . "আজ, ১৩ ডিসেম্বর ২০২৬ রাত ১১:৫৯ পর্যন্ত BDRIS Tools আগের মতোই ফ্রি ব্যবহার করতে পারবেন। আগামীকাল, ১৪ ডিসেম্বর ২০২৬ থেকে BDRIS Tools ব্যবহার করতে সাবস্ক্রিপশন লাগবে।\n\n"
            . "সাবস্ক্রিপশন থাকলে BDRIS Tools-সহ Repdoc-এর সব টুলস ও রিসোর্স মেয়াদজুড়ে ব্যবহার করা যাবে — প্রতি-ব্যবহারে আলাদা কোনো চার্জ নেই। PDF Tools Pro-ও সাবস্ক্রাইবারদের জন্য উন্মুক্ত।\n\n"
            . "সাবস্ক্রিপশনের দাম:\n"
            . "• মাসিক (১ মাস) — ৳৪৯৯\n"
            . "• ৬ মাস — ৳৮৯৯ (মাসপ্রতি প্রায় ৳১৫০)\n"
            . "• ১ বছর — ৳১,২৯৯ (মাসপ্রতি প্রায় ৳১০৮)\n\n"
            . "কীভাবে সাবস্ক্রিপশন নেবেন:\n"
            . "১. https://repdoc.xyz/public/subscribe/ -এ গিয়ে নিজের Repdoc অ্যাকাউন্টে লগইন করুন।\n"
            . "২. পছন্দের প্যাকেজ বেছে নিন।\n"
            . "৩. পেমেন্ট পেজে দেখানো নম্বরে বিকাশ (bKash) অথবা নগদ (Nagad) Send Money করুন। প্রাপকের নাম দেখাবে: Repdoc। ঠিক প্যাকেজের পরিমাণটাই পাঠান (Send Money চার্জ আপনার)।\n"
            . "৪. পেমেন্টের TrxID পেমেন্ট পেজে জমা দিন।\n"
            . "৫. যাচাই সর্বোচ্চ ৫ মিনিটের মধ্যে হয়। অনুমোদন হলে ইমেইলে খবর পাবেন এবং সাবস্ক্রিপশন চালু হয়ে যাবে।\n\n"
            . "সতর্কতা: ভুল পরিমাণ পাঠালে দিনের হিসাব বদলে যাবে, এমনকি অর্ডার বাতিলও হতে পারে। Repdoc কখনো আপনার PIN বা OTP চাইবে না।\n\n"
            . "এখনই সাবস্ক্রিপশন নিন: https://repdoc.xyz/public/subscribe/\n\n"
            . "কোনো সমস্যা হলে যোগাযোগ করুন: support@repdoc.xyz · WhatsApp 01336710020\n\n"
            . "ধন্যবাদ,\n"
            . "Repdoc টিম\n"
            . "https://repdoc.xyz\n";
    }
}

if (!function_exists('repdoc_grace_notice_html')) {
    function repdoc_grace_notice_html(): string
    {
        $p = 'margin:0 0 16px;font-size:15px;line-height:1.85;color:#334155;';
        $content = '<p style="' . $p . 'font-weight:700;color:#0b1b3f;">আসসালামু আলাইকুম,</p>'
            . '<p style="' . $p . '">Repdoc-এর সঙ্গে থাকার জন্য ধন্যবাদ। একটি জরুরি খবর জানাচ্ছি, যাতে আপনার কাজে কোনো বিঘ্ন না ঘটে।</p>'
            . '<div style="margin:0 0 18px;padding:16px 18px;border-radius:12px;background:#fffbeb;border:1px solid #fde68a;font-size:15px;line-height:1.85;color:#92400e;">'
            . 'আজ, <strong>১৩ ডিসেম্বর ২০২৬ রাত ১১:৫৯ পর্যন্ত</strong> BDRIS Tools আগের মতোই ফ্রি ব্যবহার করতে পারবেন। আগামীকাল, <strong>১৪ ডিসেম্বর ২০২৬ থেকে</strong> BDRIS Tools ব্যবহার করতে সাবস্ক্রিপশন লাগবে।'
            . '</div>'
            . '<p style="' . $p . '">সাবস্ক্রিপশন থাকলে BDRIS Tools-সহ Repdoc-এর সব টুলস ও রিসোর্স মেয়াদজুড়ে ব্যবহার করা যাবে — প্রতি-ব্যবহারে আলাদা কোনো চার্জ নেই। PDF Tools Pro-ও সাবস্ক্রাইবারদের জন্য উন্মুক্ত।</p>'
            . '<p style="' . $p . 'font-weight:700;color:#0b1b3f;">সাবস্ক্রিপশনের দাম:</p>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;font-size:15px;color:#334155;">'
            . '<tr><td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;">মাসিক (১ মাস)</td><td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;text-align:right;font-weight:700;color:#0b1b3f;">৳৪৯৯</td></tr>'
            . '<tr><td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;">৬ মাস <span style="color:#64748b;font-size:13px;">(মাসপ্রতি প্রায় ৳১৫০)</span></td><td style="padding:12px 16px;border-bottom:1px solid #e2e8f0;text-align:right;font-weight:700;color:#0b1b3f;">৳৮৯৯</td></tr>'
            . '<tr><td style="padding:12px 16px;">১ বছর <span style="color:#64748b;font-size:13px;">(মাসপ্রতি প্রায় ৳১০৮)</span></td><td style="padding:12px 16px;text-align:right;font-weight:700;color:#0b1b3f;">৳১,২৯৯</td></tr>'
            . '</table>'
            . '<p style="' . $p . 'font-weight:700;color:#0b1b3f;">কীভাবে সাবস্ক্রিপশন নেবেন:</p>'
            . '<ol style="margin:0 0 18px;padding-left:22px;font-size:15px;line-height:1.85;color:#334155;">'
            . '<li><a href="https://repdoc.xyz/public/subscribe/" style="color:#1d6ef5;">repdoc.xyz/public/subscribe</a>-এ গিয়ে নিজের Repdoc অ্যাকাউন্টে লগইন করুন।</li>'
            . '<li>পছন্দের প্যাকেজ বেছে নিন।</li>'
            . '<li>পেমেন্ট পেজে দেখানো নম্বরে বিকাশ (bKash) অথবা নগদ (Nagad) Send Money করুন। প্রাপকের নাম দেখাবে: <strong>Repdoc</strong>। ঠিক প্যাকেজের পরিমাণটাই পাঠান (Send Money চার্জ আপনার)।</li>'
            . '<li>পেমেন্টের TrxID পেমেন্ট পেজে জমা দিন।</li>'
            . '<li>যাচাই সর্বোচ্চ ৫ মিনিটের মধ্যে হয়। অনুমোদন হলে ইমেইলে খবর পাবেন এবং সাবস্ক্রিপশন চালু হয়ে যাবে।</li>'
            . '</ol>'
            . '<div style="margin:0 0 20px;padding:14px 16px;border-radius:12px;background:#fef2f2;border:1px solid #fecaca;font-size:14px;line-height:1.8;color:#991b1b;">'
            . 'সতর্কতা: ভুল পরিমাণ পাঠালে দিনের হিসাব বদলে যাবে, এমনকি অর্ডার বাতিলও হতে পারে। Repdoc কখনো আপনার PIN বা OTP চাইবে না।'
            . '</div>'
            . '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 20px;"><tr><td style="border-radius:12px;background:#1d6ef5;">'
            . '<a href="https://repdoc.xyz/public/subscribe/" style="display:inline-block;padding:15px 30px;color:#ffffff;font-size:15px;font-weight:700;text-decoration:none;border-radius:12px;">এখনই সাবস্ক্রিপশন নিন</a>'
            . '</td></tr></table>'
            . '<p style="' . $p . '">কোনো সমস্যা হলে যোগাযোগ করুন: <a href="mailto:support@repdoc.xyz" style="color:#1d6ef5;">support@repdoc.xyz</a> · WhatsApp 01336710020</p>'
            . '<p style="margin:0;font-size:15px;line-height:1.85;color:#334155;">ধন্যবাদ,<br><strong style="color:#0b1b3f;">Repdoc টিম</strong><br>'
            . '<a href="https://repdoc.xyz" style="color:#1d6ef5;">https://repdoc.xyz</a></p>';

        return '<!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>' . e(repdoc_grace_notice_subject()) . '</title></head>'
            . '<body style="margin:0;padding:0;background:#eef4fb;font-family:Arial,sans-serif;color:#0b1b3f;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef4fb;padding:32px 14px;">'
            . '<tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:22px;overflow:hidden;box-shadow:0 18px 40px rgba(15,40,80,.10);">'
            . '<tr><td style="padding:26px 30px;background:linear-gradient(135deg,#1d6ef5,#0b4fd6);color:#ffffff;">'
            . '<div style="font-size:22px;font-weight:800;letter-spacing:-.02em;">Repdoc</div>'
            . '<div style="margin-top:4px;font-size:13px;opacity:.85;">BDRIS Tools গ্রেস পিরিয়ড নোটিস</div>'
            . '</td></tr>'
            . '<tr><td style="padding:30px;">' . $content . '</td></tr>'
            . '<tr><td style="padding:18px 30px;background:#f8fafc;color:#94a3b8;font-size:12px;line-height:1.7;">'
            . 'সাহায্যের জন্য যোগাযোগ করুন: <a href="mailto:support@repdoc.xyz" style="color:#1d6ef5;">support@repdoc.xyz</a>'
            . '</td></tr>'
            . '</table></td></tr></table></body></html>';
    }
}

if (!function_exists('repdoc_grace_notice_base_where')) {
    /** Eligible-universe WHERE fragment + params (without the already-sent filter). */
    function repdoc_grace_notice_base_where(string $now): array
    {
        $sql = "u.status = 'approved'"
            . " AND u.role <> 'admin'"
            . " AND u.created_at < '2026-12-12 00:00:00'"
            . ' AND NOT EXISTS (SELECT 1 FROM subscription_grants g'
            . '   WHERE g.user_id = u.id AND g.expires_at > ?)';
        return [$sql, [$now]];
    }
}

if (!function_exists('repdoc_grace_notice_recipients')) {
    /**
     * Remaining recipients (not yet sent this notice), oldest first.
     * $limit 0 = all. Invalid emails are filtered out in PHP.
     *
     * @return array<int, array{id:int, fullname:string, email:string}>
     */
    function repdoc_grace_notice_recipients(PDO $db, int $limit = 0, ?string $now = null): array
    {
        $now = $now ?? date('Y-m-d H:i:s');
        [$where, $params] = repdoc_grace_notice_base_where($now);
        $sql = 'SELECT u.id, u.fullname, u.email FROM users u WHERE ' . $where
            . ' AND NOT EXISTS (SELECT 1 FROM mail_log m'
            . "   WHERE m.subject = ? AND m.status = 'sent'"
            . '     AND (m.user_id = u.id OR m.to_email = u.email))'
            . ' ORDER BY u.id ASC';
        $params[] = repdoc_grace_notice_subject();
        if ($limit > 0) {
            // Fetch extra rows so invalid-email filtering cannot starve the batch.
            $sql .= ' LIMIT ' . (int) ($limit * 2 + 10);
        }
        $st = $db->prepare($sql);
        $st->execute($params);
        $out = [];
        foreach ($st->fetchAll() as $row) {
            $email = trim((string) ($row['email'] ?? ''));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
            $out[] = [
                'id' => (int) $row['id'],
                'fullname' => (string) ($row['fullname'] ?? ''),
                'email' => $email,
            ];
            if ($limit > 0 && count($out) >= $limit) break;
        }
        return $out;
    }
}

if (!function_exists('repdoc_grace_notice_counts')) {
    /** @return array{eligible_remaining:int, already_sent:int} */
    function repdoc_grace_notice_counts(PDO $db, ?string $now = null): array
    {
        $now = $now ?? date('Y-m-d H:i:s');
        $remaining = count(repdoc_grace_notice_recipients($db, 0, $now));

        [$where, $params] = repdoc_grace_notice_base_where($now);
        $sql = 'SELECT u.email FROM users u WHERE ' . $where
            . ' AND EXISTS (SELECT 1 FROM mail_log m'
            . "   WHERE m.subject = ? AND m.status = 'sent'"
            . '     AND (m.user_id = u.id OR m.to_email = u.email))';
        $params[] = repdoc_grace_notice_subject();
        $st = $db->prepare($sql);
        $st->execute($params);
        $sent = 0;
        foreach ($st->fetchAll() as $row) {
            if (filter_var(trim((string) ($row['email'] ?? '')), FILTER_VALIDATE_EMAIL)) $sent++;
        }
        return ['eligible_remaining' => $remaining, 'already_sent' => $sent];
    }
}

if (!function_exists('repdoc_grace_notice_send_batch')) {
    /**
     * Send to the next $limit remaining recipients via the logged mailer.
     * @return array{sent:int, failed:int, remaining:int}
     */
    function repdoc_grace_notice_send_batch(PDO $db, int $limit = 25): array
    {
        $limit = max(1, min(50, $limit));
        $subject = repdoc_grace_notice_subject();
        $html = repdoc_grace_notice_html();
        $text = repdoc_grace_notice_text();
        $sent = 0;
        $failed = 0;
        foreach (repdoc_grace_notice_recipients($db, $limit) as $r) {
            if (repdoc_send_logged_mail($r['email'], $subject, $html, $text, $r['id'])) {
                $sent++;
            } else {
                $failed++;
            }
        }
        $remaining = repdoc_grace_notice_counts($db)['eligible_remaining'];
        return ['sent' => $sent, 'failed' => $failed, 'remaining' => $remaining];
    }
}

if (!function_exists('repdoc_grace_notice_send_window')) {
    /**
     * Hard schedule gate for the token trigger: sending is allowed only
     * 2026-12-13 11:00:00–23:59:59 Asia/Dhaka.
     * @return string 'ok' | 'too_early' | 'too_late'
     */
    function repdoc_grace_notice_send_window(?DateTimeImmutable $now = null): string
    {
        $tz = new DateTimeZone('Asia/Dhaka');
        $now = $now === null
            ? new DateTimeImmutable('now', $tz)
            : $now->setTimezone($tz);
        $start = new DateTimeImmutable('2026-12-13 11:00:00', $tz);
        $end = new DateTimeImmutable('2026-12-13 23:59:59', $tz);
        if ($now < $start) return 'too_early';
        if ($now > $end) return 'too_late';
        return 'ok';
    }
}
