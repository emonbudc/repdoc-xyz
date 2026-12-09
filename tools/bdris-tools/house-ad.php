<?php
declare(strict_types=1);

/**
 * BDRIS Tools — house ads.
 *
 * The BDRIS Tools ad slots carry Repdoc's OWN tool promos (no
 * Adsterra, no ad manager). bt_house_ad() prints ONE banner picked
 * at random from the promo set; a per-request shown-set guarantees
 * two slots on the same page never show the same ad. An optional
 * $exclude key can also be kept out of a specific call.
 *
 * Styling lives in assets/bdris-redesign.css (.house-ad rules). The
 * older pages (correction, death, merge, find, copy) do not load
 * that sheet or the Material Icons font, so the first call on each
 * request also emits an identical fallback <style> + font <link>
 * block — same rules, so pages that DO load the sheet render
 * identically.
 */

function bt_house_ad_set(): array
{
    return [
        'pdf' => [
            'name' => 'PDF Tools',
            'pitch' => 'মার্জ, স্প্লিট, কমপ্রেস, কনভার্টসহ সব PDF টুল — সম্পূর্ণ ফ্রি',
            'icon' => 'picture_as_pdf',
            'url' => '/pdf-tools/',
            'cta' => 'খুলুন',
            'cta_icon' => 'arrow_forward',
        ],
        'prottoyon' => [
            'name' => 'প্রত্যয়ন জেনারেটর',
            'pitch' => '২৭ ধরনের প্রত্যয়ন ও সনদ তৈরি করুন',
            'icon' => 'workspace_premium',
            'url' => '/genaretor/prottoyon/',
            'cta' => 'খুলুন',
            'cta_icon' => 'arrow_forward',
        ],
        'cv' => [
            'name' => 'CV মেকার',
            'pitch' => '১৫টি টেমপ্লেটে প্রফেশনাল CV তৈরি করুন',
            'icon' => 'contact_page',
            'url' => '/genaretor/cvmaker/',
            'cta' => 'খুলুন',
            'cta_icon' => 'arrow_forward',
        ],
        'tempmail' => [
            'name' => 'টেম্প মেইল',
            'pitch' => 'টেম্পোরারি ইমেইল ও OTP ইনবক্স — সম্পূর্ণ ফ্রি',
            'icon' => 'mail',
            'url' => '/temp-mail/',
            'cta' => 'খুলুন',
            'cta_icon' => 'arrow_forward',
        ],
        'fee' => [
            'name' => 'দলিল রেজিস্ট্রি ফি ক্যালকুলেটর',
            'pitch' => 'সাফ কবলা, হেবা ও বণ্টননামা দলিলের রেজিস্ট্রি খরচের আনুমানিক হিসাব',
            'icon' => 'calculate',
            'url' => '/fee-calculator/',
            'cta' => 'খুলুন',
            'cta_icon' => 'arrow_forward',
        ],
        'office' => [
            'name' => 'অফিস ফাইল টেমপ্লেট',
            'pitch' => 'দৈনন্দিন অফিসের কাজের Word / Excel টেমপ্লেট — এডিট করে ব্যবহার করুন',
            'icon' => 'description',
            'url' => '/officefiles/',
            'cta' => 'খুলুন',
            'cta_icon' => 'arrow_forward',
        ],
        'voter' => [
            'name' => 'ভোটার সার্চ',
            'pitch' => 'ভোটার তালিকায় নাম ও তথ্য অনুসন্ধান করুন',
            'icon' => 'person_search',
            'url' => '/tools/votersearch-V2/find/index.php',
            'cta' => 'খুলুন',
            'cta_icon' => 'arrow_forward',
        ],
        'nid' => [
            'name' => 'NID টুল',
            'pitch' => 'এনআইডি ফেস ভেরিফিকেশন ও লাইভ স্ট্যাটাস যাচাই',
            'icon' => 'badge',
            'url' => '/tools/nid/',
            'cta' => 'খুলুন',
            'cta_icon' => 'arrow_forward',
        ],
        'advertise' => [
            'name' => 'এখানে আপনার বিজ্ঞাপন দিন',
            'pitch' => 'এখানে আপনার অ্যাড দিতে এডমিনের সাথে যোগাযোগ করুন',
            'icon' => 'campaign',
            'url' => 'mailto:support@repdoc.xyz',
            'cta' => 'যোগাযোগ করুন',
            'cta_icon' => 'mail',
        ],
    ];
}

/** Fallback font + styles, emitted once per request (see header note). */
function bt_house_ad_style_once(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@500;600;700;800&family=Material+Icons+Round&display=swap" rel="stylesheet">'
        . '<style>' . bt_house_ad_css() . '</style>';
}

/** The .house-ad rules — mirrored in assets/bdris-redesign.css. */
function bt_house_ad_css(): string
{
    return '.house-ad{display:flex;align-items:center;gap:14px;box-sizing:border-box;min-height:100px;margin:16px 0;padding:16px 20px;border-radius:14px;color:#fff;text-decoration:none;font-family:\'Anek Bangla\',system-ui,sans-serif;box-shadow:0 1px 2px rgba(16,24,40,.08),0 4px 14px rgba(16,24,40,.08);transition:filter .15s ease}'
        . '.house-ad:hover{filter:brightness(1.07)}'
        . '.house-ad .mi{font-family:\'Material Icons Round\';font-weight:normal;font-style:normal;line-height:1;letter-spacing:normal;text-transform:none;display:inline-block;white-space:nowrap;word-wrap:normal;direction:ltr;-webkit-font-smoothing:antialiased;flex:0 0 auto}'
        . '.house-ad-ic{width:52px;height:52px;flex:0 0 52px;border-radius:14px;background:rgba(255,255,255,.18);display:grid;place-items:center}'
        . '.house-ad-ic .mi{font-size:28px;color:#fff}'
        . '.house-ad-body{flex:1 1 auto;min-width:0}'
        . '.house-ad-name{display:block;font-size:16px;font-weight:700;line-height:1.35;color:#fff}'
        . '.house-ad-pitch{display:block;font-size:13.5px;line-height:1.45;color:rgba(255,255,255,.92)}'
        . '.house-ad-cta{flex:0 0 auto;display:inline-flex;align-items:center;gap:6px;background:#fff;color:#141a26;border-radius:999px;padding:9px 16px;font-size:13.5px;font-weight:700;white-space:nowrap}'
        . '.house-ad-cta .mi{font-size:17px}'
        . '.ha-pdf{background:linear-gradient(120deg,#b3261e,#d93025 55%,#e8710a)}'
        . '.ha-prottoyon{background:linear-gradient(120deg,#0958d9,#1677ff 55%,#4096ff)}'
        . '.ha-cv{background:linear-gradient(120deg,#531dab,#722ed1 55%,#9254de)}'
        . '.ha-tempmail{background:linear-gradient(120deg,#006d75,#08979c 55%,#13c2c2)}'
        . '.ha-fee{background:linear-gradient(120deg,#ad6800,#d48806 55%,#faad14)}'
        . '.ha-office{background:linear-gradient(120deg,#1d4e89,#2b579a 55%,#1677ff)}'
        . '.ha-voter{background:linear-gradient(120deg,#1d39c4,#2f54eb 55%,#597ef7)}'
        . '.ha-nid{background:linear-gradient(120deg,#05080f,#0a2540 60%,#1677ff)}'
        . '.ha-advertise{background:linear-gradient(120deg,#141a26,#0a2540 60%,#1d3a5f)}'
        . '@media(max-width:720px){.house-ad{min-height:84px;padding:12px 14px;gap:10px;margin:12px 0}.house-ad-ic{width:44px;height:44px;flex-basis:44px;border-radius:12px}.house-ad-ic .mi{font-size:24px}.house-ad-name{font-size:15px}.house-ad-pitch{font-size:12.5px}.house-ad-cta{padding:8px 12px;font-size:12.5px}}'
        . '@media print{.house-ad{display:none!important}}';
}

/**
 * Print one house-ad banner.
 *
 * @param string $seed    Slot identifier (kept as a data attribute).
 * @param string $exclude Ad key that must not be picked by this call.
 */
function bt_house_ad(string $seed = '', string $exclude = ''): void
{
    static $shown = [];
    bt_house_ad_style_once();

    $set = bt_house_ad_set();
    $pool = [];
    foreach ($set as $key => $ad) {
        if ($key === $exclude || in_array($key, $shown, true)) {
            continue;
        }
        $pool[$key] = $ad;
    }
    if (!$pool) {
        // Everything already shown on this page — reuse the set,
        // still honouring the explicit exclusion when possible.
        foreach ($set as $key => $ad) {
            if ($key !== $exclude) {
                $pool[$key] = $ad;
            }
        }
        if (!$pool) {
            $pool = $set;
        }
    }
    $key = (string) array_rand($pool);
    $shown[] = $key;
    $ad = $pool[$key];

    $h = static function ($v): string {
        return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };
    echo '<a class="house-ad ha-' . $h($key) . '" href="' . $h($ad['url']) . '"'
        . ($seed !== '' ? ' data-ad-slot="' . $h($seed) . '"' : '')
        . ' data-ad-key="' . $h($key) . '">'
        . '<span class="house-ad-ic"><span class="mi" aria-hidden="true">' . $h($ad['icon']) . '</span></span>'
        . '<span class="house-ad-body"><strong class="house-ad-name">' . $h($ad['name']) . '</strong>'
        . '<span class="house-ad-pitch">' . $h($ad['pitch']) . '</span></span>'
        . '<span class="house-ad-cta">' . $h($ad['cta']) . '<span class="mi" aria-hidden="true">' . $h($ad['cta_icon']) . '</span></span>'
        . '</a>';
}
