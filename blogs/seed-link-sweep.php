<?php
declare(strict_types=1);
/** ONE-TIME internal-link sweep (34 posts) 2026-12-12. Stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-sweep-2026') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$ops = [
 'jonmo-nibondhon-abedon-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/jonmo-nibondhon-songshodhon-guide/">জন্ম নিবন্ধন সংশোধন গাইড</a></li><li><a href="/blogs/jonmo-nibondhon-jachai-guide/">জন্ম নিবন্ধন যাচাই গাইড</a></li><li><a href="/blogs/jonmo-nibondhon-hariye-guide/">জন্ম নিবন্ধন হারিয়ে গেলে করণীয়</a></li><li><a href="/blogs/mrittu-nibondhon-guide/">মৃত্যু নিবন্ধন গাইড</a></li><li><a href="/blogs/bdris-tools-ki/">BDRIS Tools কি</a></li><li><a href="/blogs/prottoyonpotro-nite-ki-lage/">প্রত্যয়নপত্র/নাগরিক সনদ নিতে কী লাগে</a></li></ul>
',
 'jonmo-nibondhon-songshodhon-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/jonmo-nibondhon-jachai-guide/">জন্ম নিবন্ধন যাচাই গাইড</a></li><li><a href="/blogs/jonmo-nibondhon-hariye-guide/">জন্ম নিবন্ধন হারিয়ে গেলে করণীয়</a></li><li><a href="/blogs/mrittu-nibondhon-guide/">মৃত্যু নিবন্ধন গাইড</a></li><li><a href="/blogs/bdris-tools-ki/">BDRIS Tools কি</a></li><li><a href="/blogs/prottoyonpotro-nite-ki-lage/">প্রত্যয়নপত্র/নাগরিক সনদ নিতে কী লাগে</a></li><li><a href="/blogs/warish-sonod-guide/">ওয়ারিশ সনদ গাইড</a></li></ul>
',
 'jonmo-nibondhon-jachai-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/jonmo-nibondhon-hariye-guide/">জন্ম নিবন্ধন হারিয়ে গেলে করণীয়</a></li><li><a href="/blogs/mrittu-nibondhon-guide/">মৃত্যু নিবন্ধন গাইড</a></li><li><a href="/blogs/bdris-tools-ki/">BDRIS Tools কি</a></li><li><a href="/blogs/prottoyonpotro-nite-ki-lage/">প্রত্যয়নপত্র/নাগরিক সনদ নিতে কী লাগে</a></li><li><a href="/blogs/warish-sonod-guide/">ওয়ারিশ সনদ গাইড</a></li><li><a href="/blogs/vwb-abedon-guide/">VWB আবেদন গাইড</a></li></ul>
',
 'jonmo-nibondhon-hariye-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/mrittu-nibondhon-guide/">মৃত্যু নিবন্ধন গাইড</a></li><li><a href="/blogs/bdris-tools-ki/">BDRIS Tools কি</a></li><li><a href="/blogs/prottoyonpotro-nite-ki-lage/">প্রত্যয়নপত্র/নাগরিক সনদ নিতে কী লাগে</a></li><li><a href="/blogs/warish-sonod-guide/">ওয়ারিশ সনদ গাইড</a></li><li><a href="/blogs/vwb-abedon-guide/">VWB আবেদন গাইড</a></li><li><a href="/blogs/halafnama-guide/">হলফনামা গাইড</a></li></ul>
',
 'mrittu-nibondhon-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/bdris-tools-ki/">BDRIS Tools কি</a></li><li><a href="/blogs/prottoyonpotro-nite-ki-lage/">প্রত্যয়নপত্র/নাগরিক সনদ নিতে কী লাগে</a></li><li><a href="/blogs/warish-sonod-guide/">ওয়ারিশ সনদ গাইড</a></li><li><a href="/blogs/vwb-abedon-guide/">VWB আবেদন গাইড</a></li><li><a href="/blogs/halafnama-guide/">হলফনামা গাইড</a></li><li><a href="/blogs/jonmo-nibondhon-abedon-guide/">জন্ম নিবন্ধন আবেদন গাইড</a></li></ul>
',
 'bdris-tools-ki' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/prottoyonpotro-nite-ki-lage/">প্রত্যয়নপত্র/নাগরিক সনদ নিতে কী লাগে</a></li><li><a href="/blogs/warish-sonod-guide/">ওয়ারিশ সনদ গাইড</a></li><li><a href="/blogs/vwb-abedon-guide/">VWB আবেদন গাইড</a></li><li><a href="/blogs/halafnama-guide/">হলফনামা গাইড</a></li><li><a href="/blogs/pdf-rojer-5-kaj/">PDF নিয়ে রোজকার ৫ কাজ</a></li><li><a href="/blogs/professional-cv-banano-guide/">সিভি বানানোর গাইড</a></li></ul>
',
 'prottoyonpotro-nite-ki-lage' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/warish-sonod-guide/">ওয়ারিশ সনদ গাইড</a></li><li><a href="/blogs/vwb-abedon-guide/">VWB আবেদন গাইড</a></li><li><a href="/blogs/halafnama-guide/">হলফনামা গাইড</a></li><li><a href="/blogs/jonmo-nibondhon-abedon-guide/">জন্ম নিবন্ধন আবেদন গাইড</a></li><li><a href="/blogs/jonmo-nibondhon-songshodhon-guide/">জন্ম নিবন্ধন সংশোধন গাইড</a></li><li><a href="/blogs/jonmo-nibondhon-jachai-guide/">জন্ম নিবন্ধন যাচাই গাইড</a></li></ul>
',
 'warish-sonod-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/vwb-abedon-guide/">VWB আবেদন গাইড</a></li><li><a href="/blogs/halafnama-guide/">হলফনামা গাইড</a></li><li><a href="/blogs/namjari-mutation-guide/">নামজারি গাইড</a></li><li><a href="/blogs/khatian-jachai-guide/">খতিয়ান যাচাই গাইড</a></li><li><a href="/blogs/saf-kobla-dolil-guide/">সাফ কবলা দলিল গাইড</a></li><li><a href="/blogs/bainama-dolil-guide/">বায়নানামা দলিল গাইড</a></li></ul>
',
 'vwb-abedon-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/halafnama-guide/">হলফনামা গাইড</a></li><li><a href="/blogs/jonmo-nibondhon-abedon-guide/">জন্ম নিবন্ধন আবেদন গাইড</a></li><li><a href="/blogs/jonmo-nibondhon-songshodhon-guide/">জন্ম নিবন্ধন সংশোধন গাইড</a></li><li><a href="/blogs/jonmo-nibondhon-jachai-guide/">জন্ম নিবন্ধন যাচাই গাইড</a></li><li><a href="/blogs/jonmo-nibondhon-hariye-guide/">জন্ম নিবন্ধন হারিয়ে গেলে করণীয়</a></li><li><a href="/blogs/mrittu-nibondhon-guide/">মৃত্যু নিবন্ধন গাইড</a></li></ul>
',
 'halafnama-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/ammoktanama-guide/">আমমোক্তারনামা গাইড</a></li><li><a href="/blogs/ammoktanama-rohitkoron-guide/">আমমোক্তারনামা রহিতকরণ গাইড</a></li><li><a href="/blogs/saf-kobla-dolil-guide/">সাফ কবলা দলিল গাইড</a></li><li><a href="/blogs/ghoshonapatra-guide/">ঘোষণাপত্র গাইড</a></li><li><a href="/blogs/sokol-doliler-format/">সকল দলিলের ফরম্যাট</a></li><li><a href="/blogs/jonmo-nibondhon-abedon-guide/">জন্ম নিবন্ধন আবেদন গাইড</a></li></ul>
',
 'namjari-mutation-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/warish-sonod-guide/">ওয়ারিশ সনদ গাইড</a></li><li><a href="/blogs/bontonnama-guide/">বণ্টননামা দলিল গাইড</a></li><li><a href="/blogs/heba-dolil-guide/">হেবা দলিল গাইড</a></li><li><a href="/blogs/heba-bil-ewaz-guide/">হেবা বিল এওয়াজ গাইড</a></li><li><a href="/blogs/heba-ghoshonapatra-guide/">হেবার ঘোষণাপত্র গাইড</a></li><li><a href="/blogs/danpatra-guide/">দানপত্র দলিল গাইড</a></li></ul>
',
 'khatian-jachai-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/bontonnama-guide/">বণ্টননামা দলিল গাইড</a></li><li><a href="/blogs/namjari-mutation-guide/">নামজারি গাইড</a></li><li><a href="/blogs/saf-kobla-dolil-guide/">সাফ কবলা দলিল গাইড</a></li><li><a href="/blogs/bainama-dolil-guide/">বায়নানামা দলিল গাইড</a></li><li><a href="/blogs/bainama-batil-guide/">বায়নানামা বাতিল গাইড</a></li><li><a href="/blogs/bainama-vs-saf-kobla/">বায়নানামা বনাম সাফ কবলা</a></li></ul>
',
 'saf-kobla-dolil-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/ammoktanama-guide/">আমমোক্তারনামা গাইড</a></li><li><a href="/blogs/ammoktanama-rohitkoron-guide/">আমমোক্তারনামা রহিতকরণ গাইড</a></li><li><a href="/blogs/halafnama-guide/">হলফনামা গাইড</a></li><li><a href="/blogs/ghoshonapatra-guide/">ঘোষণাপত্র গাইড</a></li><li><a href="/blogs/namjari-mutation-guide/">নামজারি গাইড</a></li><li><a href="/blogs/khatian-jachai-guide/">খতিয়ান যাচাই গাইড</a></li></ul>
',
 'bainama-dolil-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/khatian-jachai-guide/">খতিয়ান যাচাই গাইড</a></li><li><a href="/blogs/saf-kobla-dolil-guide/">সাফ কবলা দলিল গাইড</a></li><li><a href="/blogs/bainama-batil-guide/">বায়নানামা বাতিল গাইড</a></li><li><a href="/blogs/bainama-vs-saf-kobla/">বায়নানামা বনাম সাফ কবলা</a></li><li><a href="/blogs/registryr-por-koroniyo/">রেজিস্ট্রির পর করণীয়</a></li><li><a href="/blogs/dolil-certified-copy-guide/">দলিলের সার্টিফাইড কপি গাইড</a></li></ul>
',
 'bainama-batil-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/saf-kobla-dolil-guide/">সাফ কবলা দলিল গাইড</a></li><li><a href="/blogs/bainama-dolil-guide/">বায়নানামা দলিল গাইড</a></li><li><a href="/blogs/bainama-vs-saf-kobla/">বায়নানামা বনাম সাফ কবলা</a></li><li><a href="/blogs/registryr-por-koroniyo/">রেজিস্ট্রির পর করণীয়</a></li><li><a href="/blogs/dolil-certified-copy-guide/">দলিলের সার্টিফাইড কপি গাইড</a></li><li><a href="/blogs/sokol-doliler-format/">সকল দলিলের ফরম্যাট</a></li></ul>
',
 'bainama-vs-saf-kobla' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/bainama-dolil-guide/">বায়নানামা দলিল গাইড</a></li><li><a href="/blogs/bainama-batil-guide/">বায়নানামা বাতিল গাইড</a></li><li><a href="/blogs/registryr-por-koroniyo/">রেজিস্ট্রির পর করণীয়</a></li><li><a href="/blogs/dolil-certified-copy-guide/">দলিলের সার্টিফাইড কপি গাইড</a></li><li><a href="/blogs/sokol-doliler-format/">সকল দলিলের ফরম্যাট</a></li><li><a href="/blogs/jomi-porimap-simana-guide/">জমি পরিমাপ ও সীমানা গাইড</a></li></ul>
',
 'registryr-por-koroniyo' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/bainama-batil-guide/">বায়নানামা বাতিল গাইড</a></li><li><a href="/blogs/bainama-vs-saf-kobla/">বায়নানামা বনাম সাফ কবলা</a></li><li><a href="/blogs/dolil-certified-copy-guide/">দলিলের সার্টিফাইড কপি গাইড</a></li><li><a href="/blogs/sokol-doliler-format/">সকল দলিলের ফরম্যাট</a></li><li><a href="/blogs/jomi-porimap-simana-guide/">জমি পরিমাপ ও সীমানা গাইড</a></li><li><a href="/blogs/flat-registry-guide/">ফ্ল্যাট রেজিস্ট্রি গাইড</a></li></ul>
',
 'dolil-certified-copy-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/bainama-vs-saf-kobla/">বায়নানামা বনাম সাফ কবলা</a></li><li><a href="/blogs/registryr-por-koroniyo/">রেজিস্ট্রির পর করণীয়</a></li><li><a href="/blogs/sokol-doliler-format/">সকল দলিলের ফরম্যাট</a></li><li><a href="/blogs/jomi-porimap-simana-guide/">জমি পরিমাপ ও সীমানা গাইড</a></li><li><a href="/blogs/flat-registry-guide/">ফ্ল্যাট রেজিস্ট্রি গাইড</a></li><li><a href="/blogs/warish-sonod-guide/">ওয়ারিশ সনদ গাইড</a></li></ul>
',
 'sokol-doliler-format' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/ammoktanama-guide/">আমমোক্তারনামা গাইড</a></li><li><a href="/blogs/ammoktanama-rohitkoron-guide/">আমমোক্তারনামা রহিতকরণ গাইড</a></li><li><a href="/blogs/halafnama-guide/">হলফনামা গাইড</a></li><li><a href="/blogs/namjari-mutation-guide/">নামজারি গাইড</a></li><li><a href="/blogs/khatian-jachai-guide/">খতিয়ান যাচাই গাইড</a></li><li><a href="/blogs/saf-kobla-dolil-guide/">সাফ কবলা দলিল গাইড</a></li></ul>
',
 'jomi-porimap-simana-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/dolil-certified-copy-guide/">দলিলের সার্টিফাইড কপি গাইড</a></li><li><a href="/blogs/sokol-doliler-format/">সকল দলিলের ফরম্যাট</a></li><li><a href="/blogs/flat-registry-guide/">ফ্ল্যাট রেজিস্ট্রি গাইড</a></li><li><a href="/blogs/warish-sonod-guide/">ওয়ারিশ সনদ গাইড</a></li><li><a href="/blogs/bontonnama-guide/">বণ্টননামা দলিল গাইড</a></li><li><a href="/blogs/namjari-mutation-guide/">নামজারি গাইড</a></li></ul>
',
 'flat-registry-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/sokol-doliler-format/">সকল দলিলের ফরম্যাট</a></li><li><a href="/blogs/jomi-porimap-simana-guide/">জমি পরিমাপ ও সীমানা গাইড</a></li><li><a href="/blogs/warish-sonod-guide/">ওয়ারিশ সনদ গাইড</a></li><li><a href="/blogs/bontonnama-guide/">বণ্টননামা দলিল গাইড</a></li><li><a href="/blogs/namjari-mutation-guide/">নামজারি গাইড</a></li><li><a href="/blogs/khatian-jachai-guide/">খতিয়ান যাচাই গাইড</a></li></ul>
',
 'heba-dolil-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/bontonnama-guide/">বণ্টননামা দলিল গাইড</a></li><li><a href="/blogs/namjari-mutation-guide/">নামজারি গাইড</a></li><li><a href="/blogs/sokol-doliler-format/">সকল দলিলের ফরম্যাট</a></li><li><a href="/blogs/heba-bil-ewaz-guide/">হেবা বিল এওয়াজ গাইড</a></li><li><a href="/blogs/heba-ghoshonapatra-guide/">হেবার ঘোষণাপত্র গাইড</a></li><li><a href="/blogs/danpatra-guide/">দানপত্র দলিল গাইড</a></li></ul>
',
 'heba-bil-ewaz-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/namjari-mutation-guide/">নামজারি গাইড</a></li><li><a href="/blogs/sokol-doliler-format/">সকল দলিলের ফরম্যাট</a></li><li><a href="/blogs/heba-dolil-guide/">হেবা দলিল গাইড</a></li><li><a href="/blogs/heba-ghoshonapatra-guide/">হেবার ঘোষণাপত্র গাইড</a></li><li><a href="/blogs/danpatra-guide/">দানপত্র দলিল গাইড</a></li><li><a href="/blogs/ghoshonapatra-guide/">ঘোষণাপত্র গাইড</a></li></ul>
',
 'heba-ghoshonapatra-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/sokol-doliler-format/">সকল দলিলের ফরম্যাট</a></li><li><a href="/blogs/heba-dolil-guide/">হেবা দলিল গাইড</a></li><li><a href="/blogs/heba-bil-ewaz-guide/">হেবা বিল এওয়াজ গাইড</a></li><li><a href="/blogs/danpatra-guide/">দানপত্র দলিল গাইড</a></li><li><a href="/blogs/ghoshonapatra-guide/">ঘোষণাপত্র গাইড</a></li><li><a href="/blogs/na-dabi-patra-guide/">না-দাবি পত্র গাইড</a></li></ul>
',
 'danpatra-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/heba-dolil-guide/">হেবা দলিল গাইড</a></li><li><a href="/blogs/heba-bil-ewaz-guide/">হেবা বিল এওয়াজ গাইড</a></li><li><a href="/blogs/heba-ghoshonapatra-guide/">হেবার ঘোষণাপত্র গাইড</a></li><li><a href="/blogs/ghoshonapatra-guide/">ঘোষণাপত্র গাইড</a></li><li><a href="/blogs/na-dabi-patra-guide/">না-দাবি পত্র গাইড</a></li><li><a href="/blogs/bontonnama-guide/">বণ্টননামা দলিল গাইড</a></li></ul>
',
 'ghoshonapatra-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/heba-bil-ewaz-guide/">হেবা বিল এওয়াজ গাইড</a></li><li><a href="/blogs/heba-ghoshonapatra-guide/">হেবার ঘোষণাপত্র গাইড</a></li><li><a href="/blogs/danpatra-guide/">দানপত্র দলিল গাইড</a></li><li><a href="/blogs/na-dabi-patra-guide/">না-দাবি পত্র গাইড</a></li><li><a href="/blogs/bontonnama-guide/">বণ্টননামা দলিল গাইড</a></li><li><a href="/blogs/namjari-mutation-guide/">নামজারি গাইড</a></li></ul>
',
 'na-dabi-patra-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/heba-ghoshonapatra-guide/">হেবার ঘোষণাপত্র গাইড</a></li><li><a href="/blogs/danpatra-guide/">দানপত্র দলিল গাইড</a></li><li><a href="/blogs/ghoshonapatra-guide/">ঘোষণাপত্র গাইড</a></li><li><a href="/blogs/bontonnama-guide/">বণ্টননামা দলিল গাইড</a></li><li><a href="/blogs/namjari-mutation-guide/">নামজারি গাইড</a></li><li><a href="/blogs/sokol-doliler-format/">সকল দলিলের ফরম্যাট</a></li></ul>
',
 'bontonnama-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/jomi-porimap-simana-guide/">জমি পরিমাপ ও সীমানা গাইড</a></li><li><a href="/blogs/flat-registry-guide/">ফ্ল্যাট রেজিস্ট্রি গাইড</a></li><li><a href="/blogs/warish-sonod-guide/">ওয়ারিশ সনদ গাইড</a></li><li><a href="/blogs/heba-dolil-guide/">হেবা দলিল গাইড</a></li><li><a href="/blogs/heba-bil-ewaz-guide/">হেবা বিল এওয়াজ গাইড</a></li><li><a href="/blogs/heba-ghoshonapatra-guide/">হেবার ঘোষণাপত্র গাইড</a></li></ul>
',
 'ammoktanama-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/ghoshonapatra-guide/">ঘোষণাপত্র গাইড</a></li><li><a href="/blogs/sokol-doliler-format/">সকল দলিলের ফরম্যাট</a></li><li><a href="/blogs/ammoktanama-rohitkoron-guide/">আমমোক্তারনামা রহিতকরণ গাইড</a></li><li><a href="/blogs/saf-kobla-dolil-guide/">সাফ কবলা দলিল গাইড</a></li><li><a href="/blogs/halafnama-guide/">হলফনামা গাইড</a></li></ul>
',
 'ammoktanama-rohitkoron-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/sokol-doliler-format/">সকল দলিলের ফরম্যাট</a></li><li><a href="/blogs/ammoktanama-guide/">আমমোক্তারনামা গাইড</a></li><li><a href="/blogs/saf-kobla-dolil-guide/">সাফ কবলা দলিল গাইড</a></li><li><a href="/blogs/halafnama-guide/">হলফনামা গাইড</a></li><li><a href="/blogs/ghoshonapatra-guide/">ঘোষণাপত্র গাইড</a></li></ul>
',
 'pdf-rojer-5-kaj' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/professional-cv-banano-guide/">সিভি বানানোর গাইড</a></li><li><a href="/blogs/temp-mail-ki-kokhon-bebohar/">টেম্প মেইল গাইড</a></li><li><a href="/blogs/bdris-tools-ki/">BDRIS Tools কি</a></li><li><a href="/blogs/repdoc-blog-welcome/">Repdoc ব্লগে স্বাগতম</a></li><li><a href="/blogs/jonmo-nibondhon-abedon-guide/">জন্ম নিবন্ধন আবেদন গাইড</a></li></ul>
',
 'professional-cv-banano-guide' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/temp-mail-ki-kokhon-bebohar/">টেম্প মেইল গাইড</a></li><li><a href="/blogs/bdris-tools-ki/">BDRIS Tools কি</a></li><li><a href="/blogs/repdoc-blog-welcome/">Repdoc ব্লগে স্বাগতম</a></li><li><a href="/blogs/jonmo-nibondhon-abedon-guide/">জন্ম নিবন্ধন আবেদন গাইড</a></li><li><a href="/blogs/pdf-rojer-5-kaj/">PDF নিয়ে রোজকার ৫ কাজ</a></li></ul>
',
 'temp-mail-ki-kokhon-bebohar' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/bdris-tools-ki/">BDRIS Tools কি</a></li><li><a href="/blogs/repdoc-blog-welcome/">Repdoc ব্লগে স্বাগতম</a></li><li><a href="/blogs/jonmo-nibondhon-abedon-guide/">জন্ম নিবন্ধন আবেদন গাইড</a></li><li><a href="/blogs/pdf-rojer-5-kaj/">PDF নিয়ে রোজকার ৫ কাজ</a></li><li><a href="/blogs/professional-cv-banano-guide/">সিভি বানানোর গাইড</a></li></ul>
',
 'repdoc-blog-welcome' => '<h2>সম্পর্কিত গাইড</h2>
<ul><li><a href="/blogs/bdris-tools-ki/">BDRIS Tools কি</a></li><li><a href="/blogs/jonmo-nibondhon-abedon-guide/">জন্ম নিবন্ধন আবেদন গাইড</a></li><li><a href="/blogs/pdf-rojer-5-kaj/">PDF নিয়ে রোজকার ৫ কাজ</a></li><li><a href="/blogs/professional-cv-banano-guide/">সিভি বানানোর গাইড</a></li><li><a href="/blogs/temp-mail-ki-kokhon-bebohar/">টেম্প মেইল গাইড</a></li></ul>
',
];
$urls = [];
foreach ($ops as $slug => $html) {
    $p = blog_post_by_slug($slug, true);
    if (!$p) { echo "NOT FOUND $slug\n"; continue; }
    $c = (string) $p['content_html'];
    if (strpos($c, '<h2>সম্পর্কিত গাইড</h2>') !== false) { echo "SKIP $slug\n"; continue; }
    $d = $p; unset($d['cat_slug'], $d['cat_name']);
    $d['content_html'] = $c . $html;
    $tags = array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $p['id']));
    $d['tags'] = implode(',', $tags);
    $saved = blog_admin_save_post($d, (int) $p['id']);
    echo ($saved > 0 ? "UPDATED $slug\n" : "SAVE FAILED $slug\n");
    if ($saved > 0) $urls[] = repdoc_canonical('blogs/' . $slug . '/');
}
if ($urls) { $res = repdoc_indexnow_submit($urls); echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"; }
echo "DONE\n";