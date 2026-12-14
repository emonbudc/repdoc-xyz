<?php
// ext.php — BDRIS Chrome extension bridge (owner order 2026-12-14).
//
// The extension (chairman ID, birth list download button) identifies the
// BRN, fetches the record from BDRIS with the chairman session, and opens
// this page in a new tab with the record fields in the URL fragment
// (#<base64url JSON> — fragments never reach the server). This page then
// auto-submits the প্রতিলিপি form to ../birth/output.php, whose own
// scripts download the PDF. No form is shown; admin-only.
require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_login();
repdoc_security_headers();

if (!is_admin()) {
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>প্রবেশ নিষেধ</title>'
        . '<p style="font:16px/1.7 system-ui,sans-serif;max-width:520px;'
        . 'margin:80px auto;text-align:center">'
        . 'এই পেজটি শুধু অ্যাডমিনের জন্য।</p>';
    exit;
}
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>প্রতিলিপি তৈরি হচ্ছে…</title>
<style>
  body{font:16px/1.7 system-ui,sans-serif;margin:0;display:flex;
    min-height:100vh;align-items:center;justify-content:center;
    background:#f6f8ff;color:#26348a;text-align:center;padding:20px}
</style>
</head>
<body>
<div>
  <p id="msg" style="font-size:18px;font-weight:700">প্রতিলিপি তৈরি হচ্ছে…</p>
  <p>PDF ডাউনলোড শুরু হলেই এই ট্যাব বন্ধ করতে পারবেন।</p>
</div>
<form id="extForm" action="../birth/output.php" method="post" style="display:none">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="generator_source" value="v2">
</form>
<script>
(function () {
  var msg = document.getElementById('msg');
  function fail(t) { msg.textContent = t; msg.style.color = '#c0392b'; }
  var raw = location.hash.replace(/^#/, '');
  if (!raw) { fail('তথ্য পাওয়া যায়নি — এক্সটেনশন থেকে আবার চেষ্টা করুন।'); return; }
  var r;
  try {
    var b64 = raw.replace(/-/g, '+').replace(/_/g, '/');
    while (b64.length % 4) b64 += '=';
    var bin = atob(b64);
    var bytes = new Uint8Array(bin.length);
    for (var i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
    r = JSON.parse(new TextDecoder('utf-8').decode(bytes));
  } catch (e) { fail('তথ্য পড়া যায়নি — এক্সটেনশন থেকে আবার চেষ্টা করুন।'); return; }

  function ddmmyyyyToIso(s) {
    var m = /(\d{1,2})\/(\d{1,2})\/(\d{4})/.exec(s || '');
    if (!m) return '';
    return m[3] + '-' + ('0' + m[2]).slice(-2) + '-' + ('0' + m[1]).slice(-2);
  }
  function numToText(n) {
    var ones = ['','One','Two','Three','Four','Five','Six','Seven','Eight',
      'Nine','Ten','Eleven','Twelve','Thirteen','Fourteen','Fifteen',
      'Sixteen','Seventeen','Eighteen','Nineteen'];
    var tens = ['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy',
      'Eighty','Ninety'];
    if (n < 20) return ones[n];
    return tens[Math.floor(n / 10)] + (n % 10 ? ' ' + ones[n % 10] : '');
  }
  function yearToText(y) {
    if (y >= 2000 && y < 3000) {
      var rem = y % 1000;
      if (rem === 0) return 'Two Thousand';
      return 'Two Thousand ' + numToText(rem);
    }
    if (y >= 1900 && y < 2000) {
      var t = y % 100;
      return 'Nineteen ' + (t === 0 ? 'Hundred' : numToText(t));
    }
    return String(y);
  }
  function dobText(iso) {
    if (!iso) return '';
    var p = iso.split('-').map(Number);
    var ord = ['First','Second','Third','Fourth','Fifth','Sixth','Seventh',
      'Eighth','Ninth','Tenth','Eleventh','Twelfth','Thirteenth',
      'Fourteenth','Fifteenth','Sixteenth','Seventeenth','Eighteenth',
      'Nineteenth','Twentieth','Twenty First','Twenty Second',
      'Twenty Third','Twenty Fourth','Twenty Fifth','Twenty Sixth',
      'Twenty Seventh','Twenty Eighth','Twenty Ninth','Thirtieth',
      'Thirty First'];
    var mon = ['January','February','March','April','May','June','July',
      'August','September','October','November','December'];
    return ord[p[2] - 1] + ' of ' + mon[p[1] - 1] + ' ' + yearToText(p[0]);
  }
  function appendCountry(v, suffix) {
    return v && v.indexOf(suffix) === -1 ? v + suffix : (v || '');
  }
  function titleCase(s) {
    return (s || '').replace(/\w\S*/g, function (w) {
      return w[0].toUpperCase() + w.slice(1).toLowerCase();
    });
  }

  var dobIso = ddmmyyyyToIso(r.personBirthDate);
  var regIso = ddmmyyyyToIso(r.dateOfRegistration);
  // Owner rule (2026-12-14): birth place is only Bogura, Bangladesh;
  // permanent address is -----------, Sonatola, Bogura.
  var bpBn = 'বগুড়া, বাংলাদেশ';
  var bpEn = 'Bogura, Bangladesh';
  // Permanent address: village/post/ward from the record, then
  // Sonatola, Bogura (owner format 2026-12-14).
  function permAddress(shortVal, fullVal, tail, cutMarkers) {
    var v = (shortVal || '').trim();
    if (!v && fullVal) {
      v = fullVal.trim();
      for (var i = 0; i < cutMarkers.length; i++) {
        var idx = v.indexOf(cutMarkers[i]);
        if (idx !== -1) { v = v.slice(0, idx); break; }
      }
    }
    v = v.replace(/[,\s]+$/, '');
    return v ? v + tail : tail.replace(/^, /, '');
  }
  var permBn = permAddress(r.permAddrBn, r.fullPermAddrBn,
    ', সোনাতলা, বগুড়া', [', বালুয়া', ', সোনাতলা']);
  var permEn = permAddress(r.permAddrEn, r.fullPermAddrEn,
    ', Sonatola, Bogura', [', BALUA', ', SONATOLA']);
  var gender = '';
  var g = (r.gender || '').toUpperCase();
  if (g === 'MALE') gender = 'Male';
  else if (g === 'FEMALE') gender = 'Female';
  else if (g.indexOf('THIRD') !== -1) gender = 'Third Gender';

  var fields = {
    birth_registration_number: r.ubrn || '',
    name_bn: r.personNameBn || '',
    name_en: r.personNameEn || '',
    father_name_bn: r.fatherNameBn || '',
    father_name_en: r.fatherNameEn || '',
    mother_name_bn: r.motherNameBn || '',
    mother_name_en: r.motherNameEn || '',
    dob: dobIso,
    dobt: dobText(dobIso),
    gender: gender,
    bp_bn: bpBn,
    bp_en: bpEn,
    addressx: permBn,
    address: permEn,
    givendate: regIso,
    issuedate: regIso,
    nibkar: titleCase(r.registrationOfficeName || ''),
    thanaandzilla: 'Sonatola, Bogura'
  };
  if (!fields.birth_registration_number || !fields.name_bn || !dobIso) {
    fail('রেকর্ডের তথ্য অসম্পূর্ণ — প্রতিলিপি তৈরি করা যায়নি।');
    return;
  }
  var form = document.getElementById('extForm');
  Object.keys(fields).forEach(function (k) {
    var input = document.createElement('input');
    input.type = 'hidden';
    input.name = k;
    input.value = fields[k];
    form.appendChild(input);
  });
  form.submit();
})();
</script>
</body>
</html>
