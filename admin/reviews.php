<?php
declare(strict_types=1);

/**
 * Repdoc — admin: subscriber review moderation.
 *
 * Reviews arrive 'pending' from active subscribers (public/subscribe/);
 * approving publishes them in the subscribe-page section and in the
 * Product aggregateRating/review JSON-LD, rejecting keeps them hidden.
 * Approve/reject run via Ajax with toasts; the no-JS path posts and
 * redirects with a flash. CSRF on every POST.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/reviews.php';

$adminId = (int) (current_user()['id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
        || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    $finish = static function (bool $ok, string $message) use ($isAjax): void {
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode([
                'ok' => $ok,
                'message' => $message,
                'csrf_token' => csrf_token(),
                'counts' => repdoc_reviews_admin_counts(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
        flash_set($ok ? 'success' : 'error', $message);
        redirect('reviews.php?status=' . rawurlencode((string) ($_POST['back_status'] ?? 'pending')));
    };
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $finish(false, 'নিরাপত্তা টোকেন মেলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।');
    }
    $action = (string) ($_POST['action'] ?? '');
    $reviewId = (int) ($_POST['review_id'] ?? 0);
    if ($action === 'approve' || $action === 'reject') {
        $done = repdoc_review_set_status($reviewId, $action === 'approve' ? 'approved' : 'rejected', $adminId);
        $finish($done, $done
            ? ($action === 'approve' ? 'রিভিউ অনুমোদিত ও প্রকাশিত হয়েছে।' : 'রিভিউ বাতিল করা হয়েছে।')
            : 'রিভিউটি পাওয়া যায়নি — পেজটি রিফ্রেশ করুন।');
    }
    $finish(false, 'অজানা অ্যাকশন।');
}

$status = (string) ($_GET['status'] ?? 'pending');
if (!in_array($status, ['pending', 'approved', 'rejected'], true)) $status = 'pending';
$counts = repdoc_reviews_admin_counts();
$reviews = repdoc_reviews_admin_list($status);
$flash = flash_get();

$bn = static fn($v): string => strtr((string) $v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
$statusLabels = ['pending' => 'অনুমোদনের অপেক্ষায়', 'approved' => 'প্রকাশিত', 'rejected' => 'বাতিল'];

admin_page_start('সাবস্ক্রাইবার রিভিউ', 'reviews.php');
?>
<style>
.rv-admin{font-family:"Anek Bangla",sans-serif}
.rv-admin .rv-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(170px,100%),1fr));gap:12px;margin-bottom:16px}
.rv-admin .rv-stat{background:#fff;border:1px solid #e3eaf6;border-radius:14px;padding:16px 18px}
.rv-admin .rv-stat b{display:block;font-size:28px;color:#0b2a5b;line-height:1.1}
.rv-admin .rv-stat span{font-size:13.5px;color:#5b6b84}
.rv-admin .rv-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}
.rv-admin .rv-tabs a{padding:8px 16px;border-radius:999px;border:1px solid #d4def2;background:#fff;color:#0b2a5b;font-weight:700;font-size:14px;text-decoration:none}
.rv-admin .rv-tabs a.is-on{background:#0b2a5b;color:#fff;border-color:#0b2a5b}
.rv-admin .rv-card{background:#fff;border:1px solid #e3eaf6;border-radius:14px;padding:16px 18px;margin-bottom:12px}
.rv-admin .rv-head{display:flex;align-items:center;gap:11px;flex-wrap:wrap}
.rv-admin .rv-avatar{flex:none;width:40px;height:40px;border-radius:50%;background:#0b2a5b;color:#fff;font-weight:800;font-size:17px;display:flex;align-items:center;justify-content:center}
.rv-admin .rv-who{display:flex;flex-direction:column;min-width:0}
.rv-admin .rv-name{font-weight:700;color:#0b2a5b;font-size:15px}
.rv-admin .rv-meta{font-size:12.5px;color:#7a8aa3;overflow-wrap:anywhere}
.rv-admin .rv-stars{display:inline-flex;gap:1px;margin-left:auto}
.rv-admin .rv-stars .material-icons{font-size:20px}
.rv-admin .rv-on{color:#f59e0b}.rv-admin .rv-off{color:#c6d2e4}
.rv-admin .rv-body{margin:10px 0 0;font-size:15px;line-height:1.7;color:#33415c;white-space:pre-line;overflow-wrap:anywhere}
.rv-admin .rv-actions{display:flex;gap:9px;margin-top:14px;flex-wrap:wrap}
.rv-admin .rv-btn{display:inline-flex;align-items:center;gap:7px;min-height:42px;padding:0 20px;border:0;border-radius:11px;font:inherit;font-size:14.5px;font-weight:800;cursor:pointer}
.rv-admin .rv-btn:disabled{opacity:.6;cursor:wait}
.rv-admin .rv-approve{background:#16a34a;color:#fff}
.rv-admin .rv-reject{background:#fff;color:#b91c1c;border:1.5px solid #f0b4b4}
.rv-admin .rv-empty{border:1.5px dashed #b9c9e2;border-radius:14px;padding:30px 20px;text-align:center;color:#5b6b84;background:#f8fafd;font-size:15px}
.rv-admin .rv-flash{border-radius:12px;padding:12px 16px;margin-bottom:14px;font-size:14.5px}
.rv-admin .rv-flash.is-success{background:#eaf7ee;border:1px solid #bfe6cc;color:#166534}
.rv-admin .rv-flash.is-error{background:#fdecec;border:1px solid #f5c6c6;color:#b91c1c}
.rv-toast{position:fixed;left:50%;bottom:22px;transform:translate(-50%,16px);background:#0b2a5b;color:#fff;font-family:"Anek Bangla",sans-serif;font-size:14.5px;font-weight:700;border-radius:12px;padding:12px 20px;box-shadow:0 12px 30px rgba(11,20,36,.3);opacity:0;pointer-events:none;transition:opacity .2s ease,transform .2s ease;z-index:999;max-width:calc(100vw - 32px);text-align:center}
.rv-toast.is-show{opacity:1;transform:translate(-50%,0)}
.rv-toast.is-error{background:#b91c1c}
.rv-admin .rv-spinner{width:15px;height:15px;border-radius:50%;border:2.5px solid rgba(127,127,127,.35);border-top-color:currentColor;animation:rv-spin .7s linear infinite}
@keyframes rv-spin{to{transform:rotate(360deg)}}
</style>
<div class="rv-admin">
    <?php if ($flash): ?>
        <div class="rv-flash is-<?= e((string) ($flash['type'] ?? 'success')) ?>" role="status"><?= e((string) ($flash['message'] ?? '')) ?></div>
    <?php endif; ?>

    <div class="rv-stats">
        <div class="rv-stat"><b data-count="pending"><?= $bn($counts['pending']) ?></b><span>অনুমোদনের অপেক্ষায়</span></div>
        <div class="rv-stat"><b data-count="approved"><?= $bn($counts['approved']) ?></b><span>প্রকাশিত</span></div>
        <div class="rv-stat"><b data-count="rejected"><?= $bn($counts['rejected']) ?></b><span>বাতিল</span></div>
    </div>

    <nav class="rv-tabs" aria-label="রিভিউ অবস্থা">
        <?php foreach ($statusLabels as $key => $label): ?>
            <a href="reviews.php?status=<?= e($key) ?>" class="<?= $status === $key ? 'is-on' : '' ?>"><?= e($label) ?> (<?= $bn($counts[$key]) ?>)</a>
        <?php endforeach; ?>
    </nav>

    <?php if ($reviews === []): ?>
        <div class="rv-empty">
            <?php if ($status === 'pending'): ?>
                অনুমোদনের অপেক্ষায় কোনো রিভিউ নেই।
            <?php elseif ($status === 'approved'): ?>
                এখনো কোনো রিভিউ প্রকাশিত হয়নি।
            <?php else: ?>
                বাতিল করা কোনো রিভিউ নেই।
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php foreach ($reviews as $rv): ?>
        <?php
        $name = trim((string) ($rv['fullname'] ?? ''));
        $initial = $name !== '' ? (function_exists('mb_substr') ? mb_substr($name, 0, 1, 'UTF-8') : substr($name, 0, 1)) : '?';
        $when = strtotime((string) ($rv['updated_at'] ?? $rv['created_at'] ?? ''));
        ?>
        <article class="rv-card" data-review-card="<?= (int) $rv['id'] ?>">
            <div class="rv-head">
                <span class="rv-avatar" aria-hidden="true"><?= e($initial) ?></span>
                <div class="rv-who">
                    <span class="rv-name"><?= e($name) ?></span>
                    <span class="rv-meta"><?= e((string) ($rv['email'] ?? '')) ?><?php if (!empty($rv['phone'])): ?> · <?= e((string) $rv['phone']) ?><?php endif; ?><?php if ($when): ?> · <?= e(date('d M Y, h:i A', $when)) ?><?php endif; ?></span>
                </div>
                <span class="rv-stars" role="img" aria-label="<?= $bn((int) $rv['stars']) ?> / ৫ স্টার">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span class="material-icons <?= $i <= (int) $rv['stars'] ? 'rv-on' : 'rv-off' ?>" aria-hidden="true"><?= $i <= (int) $rv['stars'] ? 'star' : 'star_border' ?></span>
                    <?php endfor; ?>
                </span>
            </div>
            <p class="rv-body"><?= e((string) $rv['body']) ?></p>
            <div class="rv-actions">
                <?php if ($status !== 'approved'): ?>
                    <form method="post" action="reviews.php" data-review-action>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="review_id" value="<?= (int) $rv['id'] ?>">
                        <input type="hidden" name="back_status" value="<?= e($status) ?>">
                        <button type="submit" class="rv-btn rv-approve"><span class="material-icons" aria-hidden="true">check_circle</span> অনুমোদন ও প্রকাশ</button>
                    </form>
                <?php endif; ?>
                <?php if ($status !== 'rejected'): ?>
                    <form method="post" action="reviews.php" data-review-action>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="review_id" value="<?= (int) $rv['id'] ?>">
                        <input type="hidden" name="back_status" value="<?= e($status) ?>">
                        <button type="submit" class="rv-btn rv-reject"><span class="material-icons" aria-hidden="true">cancel</span> বাতিল</button>
                    </form>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<div class="rv-toast" id="rvToast" role="status" aria-live="polite"></div>
<script>
(function () {
    'use strict';
    var BN = '০১২৩৪৫৬৭৮৯';
    function toBn(n) { return String(n).replace(/[0-9]/g, function (d) { return BN.charAt(+d); }); }
    var toast = document.getElementById('rvToast');
    var toastTimer = null;
    function showToast(ok, message) {
        if (!toast) return;
        toast.textContent = message;
        toast.className = 'rv-toast is-show' + (ok ? '' : ' is-error');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toast.className = 'rv-toast'; }, 3600);
    }
    document.querySelectorAll('form[data-review-action]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            var card = form.closest('[data-review-card]');
            var buttons = card ? card.querySelectorAll('button') : form.querySelectorAll('button');
            var btn = form.querySelector('button');
            buttons.forEach(function (b) { b.disabled = true; });
            var spinner = document.createElement('span');
            spinner.className = 'rv-spinner';
            if (btn) btn.appendChild(spinner);
            fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                credentials: 'same-origin'
            }).then(function (res) {
                return res.json().catch(function () { return { ok: false, message: 'সার্ভার থেকে উত্তর মেলেনি।' }; });
            }).then(function (data) {
                if (data && data.csrf_token) {
                    document.querySelectorAll('input[name="csrf_token"]').forEach(function (f) { f.value = data.csrf_token; });
                }
                if (data && data.counts) {
                    Object.keys(data.counts).forEach(function (key) {
                        var el = document.querySelector('[data-count="' + key + '"]');
                        if (el) el.textContent = toBn(data.counts[key]);
                    });
                }
                showToast(!!(data && data.ok), (data && data.message) || 'কিছুই হয়নি — আবার চেষ্টা করুন।');
                if (data && data.ok && card) {
                    card.style.transition = 'opacity .25s ease';
                    card.style.opacity = '0';
                    setTimeout(function () { card.remove(); }, 260);
                } else {
                    buttons.forEach(function (b) { b.disabled = false; });
                    spinner.remove();
                }
            }).catch(function () {
                showToast(false, 'নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।');
                buttons.forEach(function (b) { b.disabled = false; });
                spinner.remove();
            });
        });
    });
})();
</script>
<?php admin_page_end(); ?>
