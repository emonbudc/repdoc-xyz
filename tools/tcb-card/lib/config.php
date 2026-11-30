<?php
/**
 * TCB Card PHP — কনফিগ
 *
 * TCB Card Sheba অ্যাপের public card activation ফ্লো-র ওয়েব সংস্করণ।
 * ব্রাউজার কখনো সরাসরি tcbsheba.com-এ কল করে না — সব কল যায়
 * এই সার্ভারের PHP কোড (lib/tcb_api.php) দিয়ে, cURL প্রক্সি হিসেবে।
 */
declare(strict_types=1);

// অ্যাপ DateTime.now() অর্থাৎ ডিভাইসের স্থানীয় তারিখ ব্যবহার করে;
// লাইভ পরীক্ষায় Asia/Dhaka তারিখ দিয়েই HTTP 200 পাওয়া গেছে।
date_default_timezone_set('Asia/Dhaka');

// TCB সার্ভার
define('TCB_API_BASE', 'https://tcbsheba.com/api/');

// অ্যাপের ভার্সন — অ্যাপ যেমন পাঠায়, PHP-ও তেমনই পাঠাবে।
define('TCB_APP_VERSION', '4.7.79');

// cURL টাইমআউট (সেকেন্ড)। সার্ভার একবার ধীর ছিল (৩০ সেকেন্ডে
// উত্তর আসেনি), তাই ৬০ সেকেন্ড রাখা হয়েছে।
define('TCB_API_TIMEOUT', 60);

// আপলোড করা ছবি (কার্ড/মুখ) — সেশন চলাকালীন অস্থায়ীভাবে থাকে,
// ফ্লো শেষে মুছে ফেলা হয়।
define('TCB_UPLOAD_DIR', __DIR__ . '/../uploads/');
define('TCB_MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB
define('TCB_ALLOWED_IMAGE_MIME', ['image/jpeg', 'image/png']);
