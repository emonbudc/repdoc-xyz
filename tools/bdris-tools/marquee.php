<?php
/**
 * BDRIS Tools — shared announcement marquee.
 *
 * Self-contained (inline CSS, no external stylesheet) copy of the
 * login page's .notice-marquee (public/login/index.php +
 * src/assets/css/login.css): dark green #0e6b2e bar, white text,
 * right-to-left scroll, pauses on hover, static under
 * prefers-reduced-motion. Included at the very top of <body> on
 * every BDRIS Tools page. Class names are bt- prefixed so they can
 * never collide with a page's own styles.
 */
$btMarqueeText = "জরুরি বিজ্ঞপ্তি: সরকারি BDRIS সেবা এখন শনিবার–বৃহস্পতিবার সকাল ৯টা–রাত ৯টা পর্যন্ত চালু, শুক্রবার বন্ধ। বন্ধের সময় আবেদন পাঠানো যাবে না, তবে খসড়া ছবিসহ তৈরি করে রাখা যাবে — সেবা খুললেই পাঠাতে পারবেন। — কর্তৃপক্ষ";
?>
<style>
.bt-notice-marquee{background:#0e6b2e;color:#fff;overflow:hidden;padding:9px 0;font-size:.95rem;font-weight:600;line-height:1.5;position:relative;z-index:60;font-family:'Anek Bangla','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif}
.bt-notice-marquee-track{display:flex;width:max-content;animation:bt-notice-marquee-scroll 30s linear infinite}
.bt-notice-marquee-track span{white-space:nowrap;padding-right:4rem}
.bt-notice-marquee:hover .bt-notice-marquee-track,.bt-notice-marquee:active .bt-notice-marquee-track{animation-play-state:paused}
@keyframes bt-notice-marquee-scroll{from{transform:translateX(0)}to{transform:translateX(-50%)}}
@media print{.bt-notice-marquee{display:none!important}}
@media (prefers-reduced-motion:reduce){.bt-notice-marquee-track{animation:none;flex-wrap:wrap;width:auto}.bt-notice-marquee-track span{white-space:normal;padding:0 16px}.bt-notice-marquee-track span[aria-hidden]{display:none}}
</style>
<div class="bt-notice-marquee" role="status" aria-label="জরুরি বিজ্ঞপ্তি"><div class="bt-notice-marquee-track"><span><?php echo htmlspecialchars($btMarqueeText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span><span aria-hidden="true"><?php echo htmlspecialchars($btMarqueeText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span></div></div>
<?php
// New-device approval popup (src/device_auth.php): this include sits at
// the top of <body> on every BDRIS/generator shell page, and the popup
// is position:fixed, so it can ride along here. Guests get '' back.
if (function_exists('repdoc_device_popup_html')) {
    echo repdoc_device_popup_html();
}
?>
