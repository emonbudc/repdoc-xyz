<?php
declare(strict_types=1);

/**
 * মাতৃত্বকালীন ভাতা — one form for all three documents.
 *
 * Saves via AJAX (the page never reloads, so an error can never wipe
 * the typed data); a plain POST still works as a fallback. A local
 * draft is also kept in the browser as a second safety net.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/_ui.php';

$me = current_user();
$userId = (int) ($me['id'] ?? 0);
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');

function lac_respond(bool $ajax, bool $ok, string $msg, int $pkgId): void
{
    if ($ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => $ok,
            'id' => $pkgId,
            'error' => $ok ? '' : $msg,
            'print_url' => $pkgId > 0 ? 'print.php?id=' . $pkgId : '',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $_SESSION[$ok ? 'lac_flash_ok' : 'lac_flash_err'] = $msg;
    header('Location: ' . ($ok && $pkgId > 0 ? 'print.php?id=' . $pkgId : 'form.php' . ($pkgId > 0 ? '?id=' . $pkgId : '')));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify_request()) {
        lac_respond($isAjax, false, 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।', $id);
    }
    $in = [];
    foreach (['fiscal_year', 'month_ym', 'month_label', 'union_no', 'union_name', 'upazila', 'district',
              'chairman_name', 'meeting_date', 'meeting_time', 'meeting_place',
              'memo_no', 'memo_date', 'recipient',
              'certifier_name', 'certifier_title', 'certifier_mobile'] as $k) {
        $in[$k] = (string) ($_POST[$k] ?? '');
    }
    $in['agenda'] = [
        (string) ($_POST['agenda1'] ?? ''),
        (string) ($_POST['agenda2'] ?? ''),
        (string) ($_POST['agenda3'] ?? ''),
    ];
    $in['beneficiaries'] = [];
    $names = (array) ($_POST['ben_name'] ?? []);
    foreach ($names as $i => $nm) {
        $in['beneficiaries'][] = [
            'name'      => (string) $nm,
            'nid'       => (string) ($_POST['ben_nid'][$i] ?? ''),
            'mobile'    => (string) ($_POST['ben_mobile'][$i] ?? ''),
            'pregnancy' => (string) ($_POST['ben_preg'][$i] ?? ''),
            'remark'    => (string) ($_POST['ben_remark'][$i] ?? ''),
        ];
    }
    $in['attendees'] = [];
    $anames = (array) ($_POST['att_name'] ?? []);
    foreach ($anames as $i => $nm) {
        $in['attendees'][] = [
            'name'        => (string) $nm,
            'designation' => (string) ($_POST['att_desig'][$i] ?? ''),
            'present'     => isset($_POST['att_present'][$i]) ? 1 : 0,
        ];
    }
    $newId = lactating_save($userId, $in, $id);
    if ($newId > 0) {
        lac_respond($isAjax, true, 'প্যাকেজ সেভ হয়েছে। এখন যেকোনো ডকুমেন্ট প্রিন্ট করতে পারবেন।', $newId);
    }
    lac_respond($isAjax, false, 'সেভ করা যায়নি — আপনার লেখা তথ্য ফরমেই আছে, আবার চেষ্টা করুন।', $id);
}

if ($id > 0) {
    $pkg = lactating_get($id, $userId);
    if (!$pkg) {
        $_SESSION['lac_flash_err'] = 'প্যাকেজটি পাওয়া যায়নি।';
        header('Location: index.php');
        exit;
    }
    $d = $pkg['data'];
} else {
    $d = lactating_defaults();
}

$fyOptions = lactating_fiscal_years();
if ($d['fiscal_year'] !== '' && !in_array($d['fiscal_year'], $fyOptions, true)) {
    array_unshift($fyOptions, $d['fiscal_year']); // keep an older saved year selectable
}

lac_ui_head($id > 0 ? 'প্যাকেজ সম্পাদনা' : 'নতুন প্যাকেজ');
?>
<main><div class="wrap">
    <div class="hero">
        <h1><?= $id > 0 ? 'প্যাকেজ সম্পাদনা' : 'নতুন প্যাকেজ' ?></h1>
        <p>একবার তথ্য দিলেই রেজোলিউশন, ফরওয়ার্ডিং চিঠি ও প্রত্যয়নপত্র — তিনটি ডকুমেন্ট তৈরি হবে। মাস সিলেক্ট করলেই সব ডকুমেন্টে সেই মাস বসে যাবে।</p>
    </div>
    <?php lac_flash(); ?>
    <div id="ajaxFlash"></div>
    <div id="draftNote"></div>
    <form method="post" action="form.php" id="lacForm">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="f_id" value="<?= $id ?>">

        <div class="card">
            <h2 class="sec-title">সাধারণ তথ্য</h2>
            <p class="sec-sub">ইউনিয়নের তথ্য My Union প্রোফাইল থেকে এসেছে — দরকার হলে বদলে নিন, প্যাকেজের সঙ্গেই সেভ থাকবে।</p>
            <div class="grid3">
                <div class="field"><label class="fl" for="f_month">ভাতার মাস ও সাল *</label>
                    <input type="month" id="f_month" name="month_ym" value="<?= e($d['month_ym']) ?>">
                    <div style="margin-top:5px;color:var(--mut);font-size:14px">ডকুমেন্টে ছাপা হবে: <strong id="monthPreview" style="color:var(--ink)"><?= e($d['month_label']) ?></strong></div>
                </div>
                <div class="field"><label class="fl" for="f_fy">অর্থবছর</label>
                    <select id="f_fy" name="fiscal_year">
                        <?php foreach ($fyOptions as $fy): ?>
                            <option value="<?= e($fy) ?>" <?= $d['fiscal_year'] === $fy ? 'selected' : '' ?>><?= e($fy) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div style="margin-top:5px;color:var(--mut);font-size:14px">মাস অনুযায়ী অটো সিলেক্ট হয়, বদলানোও যায়।</div>
                </div>
                <div class="field"><label class="fl" for="f_chair">চেয়ারম্যানের নাম</label><input type="text" id="f_chair" name="chairman_name" value="<?= e($d['chairman_name']) ?>"></div>
            </div>
            <div class="grid3">
                <div class="field"><label class="fl" for="f_uno">ইউনিয়ন নং</label><input type="text" id="f_uno" name="union_no" value="<?= e($d['union_no']) ?>" placeholder="০২নং"></div>
                <div class="field"><label class="fl" for="f_union">ইউনিয়নের নাম</label><input type="text" id="f_union" name="union_name" value="<?= e($d['union_name']) ?>"></div>
                <div class="field"><label class="fl" for="f_upa">উপজেলা</label><input type="text" id="f_upa" name="upazila" value="<?= e($d['upazila']) ?>"></div>
            </div>
            <div class="grid3">
                <div class="field"><label class="fl" for="f_dis">জেলা</label><input type="text" id="f_dis" name="district" value="<?= e($d['district']) ?>"></div>
            </div>
        </div>

        <div class="card">
            <h2 class="sec-title">উপকারভোগীর তালিকা</h2>
            <p class="sec-sub">এই একই তালিকা তিনটি ডকুমেন্টেই যাবে। গর্ভাবস্থার সময়কাল ও মন্তব্য শুধু প্রত্যয়নপত্রে ছাপা হবে। NID ও মোবাইল ইংরেজি সংখ্যায় লিখলেও প্রিন্টে বাংলা সংখ্যা হয়ে যাবে।</p>
            <div class="tblwrap"><table class="edit" id="benTable">
                <thead><tr><th style="width:34px">ক্র:</th><th>নাম</th><th>জাতীয় পরিচয়পত্র নং</th><th>মোবাইল নং</th><th>গর্ভাবস্থার সময়কাল</th><th>মন্তব্য</th><th style="width:40px"></th></tr></thead>
                <tbody>
                <?php foreach ($d['beneficiaries'] as $b): ?>
                    <tr>
                        <td class="ben-no"></td>
                        <td><input type="text" name="ben_name[]" value="<?= e($b['name']) ?>" placeholder="মোছাঃ ..."></td>
                        <td><input type="text" name="ben_nid[]" value="<?= e($b['nid']) ?>" inputmode="numeric"></td>
                        <td><input type="text" name="ben_mobile[]" value="<?= e($b['mobile']) ?>" inputmode="tel"></td>
                        <td><input type="text" name="ben_preg[]" value="<?= e($b['pregnancy']) ?>" placeholder="যেমন: ৭ মাস"></td>
                        <td><input type="text" name="ben_remark[]" value="<?= e($b['remark']) ?>"></td>
                        <td><button type="button" class="rowbtn" onclick="delRow(this)" title="মুছুন">✕</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <button type="button" class="btn ghost small" onclick="addBen()">+ সারি যোগ করুন</button>
        </div>

        <div class="card">
            <h2 class="sec-title">সভা ও উপস্থিতি (রেজোলিউশনের জন্য)</h2>
            <p class="sec-sub">সদস্যদের নাম My Union Members থেকে এসেছে। যারা উপস্থিত থাকবেন তাদের টিক দিন — শুধু তারাই রেজোলিউশনে ছাপা হবে। সভার তারিখ সিলেক্ট করলে স্মারকের তারিখও একই হয়ে যাবে।</p>
            <div class="grid3">
                <div class="field"><label class="fl" for="f_mdate">সভার তারিখ</label><input type="date" id="f_mdate" name="meeting_date" value="<?= e($d['meeting_date']) ?>"></div>
                <div class="field"><label class="fl" for="f_mtime">সময়</label><input type="text" id="f_mtime" name="meeting_time" value="<?= e($d['meeting_time']) ?>"></div>
                <div class="field"><label class="fl" for="f_mplace">স্থান</label><input type="text" id="f_mplace" name="meeting_place" value="<?= e($d['meeting_place']) ?>" placeholder="খালি রাখলে: ইউপি কার্যালয়"></div>
            </div>
            <div class="field"><label class="fl" for="f_ag1">আলোচ্য বিষয় ১</label><input type="text" id="f_ag1" name="agenda1" value="<?= e($d['agenda'][0]) ?>"></div>
            <div class="field"><label class="fl" for="f_ag2">আলোচ্য বিষয় ২</label><input type="text" id="f_ag2" name="agenda2" value="<?= e($d['agenda'][1]) ?>" placeholder="খালি রাখলে মাস অনুযায়ী অটো তৈরি হবে"></div>
            <div class="field"><label class="fl" for="f_ag3">আলোচ্য বিষয় ৩</label><input type="text" id="f_ag3" name="agenda3" value="<?= e($d['agenda'][2]) ?>"></div>
            <div class="tblwrap"><table class="edit" id="attTable">
                <thead><tr><th style="width:60px">উপস্থিত</th><th>নাম</th><th>পদবী</th><th style="width:40px"></th></tr></thead>
                <tbody>
                <?php foreach ($d['attendees'] as $i => $a): ?>
                    <tr>
                        <td style="text-align:center"><input type="checkbox" name="att_present[<?= $i ?>]" value="1" <?= !empty($a['present']) ? 'checked' : '' ?>></td>
                        <td><input type="text" name="att_name[]" value="<?= e($a['name']) ?>"></td>
                        <td><input type="text" name="att_desig[]" value="<?= e($a['designation']) ?>"></td>
                        <td><button type="button" class="rowbtn" onclick="delRow(this)" title="মুছুন">✕</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <button type="button" class="btn ghost small" onclick="addAtt()">+ সদস্য যোগ করুন</button>
        </div>

        <div class="card">
            <h2 class="sec-title">ফরওয়ার্ডিং ও প্রত্যয়ন</h2>
            <div class="grid3">
                <div class="field"><label class="fl" for="f_memo">স্মারক নং</label><input type="text" id="f_memo" name="memo_no" value="<?= e($d['memo_no']) ?>"></div>
                <div class="field"><label class="fl" for="f_memod">স্মারকের তারিখ</label><input type="date" id="f_memod" name="memo_date" value="<?= e($d['memo_date']) ?>"></div>
                <div class="field"><label class="fl" for="f_rec">প্রাপক</label><input type="text" id="f_rec" name="recipient" value="<?= e($d['recipient']) ?>"></div>
            </div>
            <div class="grid3">
                <div class="field"><label class="fl" for="f_cn">প্রত্যয়নকারীর নাম</label><input type="text" id="f_cn" name="certifier_name" value="<?= e($d['certifier_name']) ?>"></div>
                <div class="field"><label class="fl" for="f_ct">প্রত্যয়নকারীর পদবী</label><input type="text" id="f_ct" name="certifier_title" value="<?= e($d['certifier_title']) ?>"></div>
                <div class="field"><label class="fl" for="f_cm">প্রত্যয়নকারীর মোবাইল</label><input type="text" id="f_cm" name="certifier_mobile" value="<?= e($d['certifier_mobile']) ?>" inputmode="tel"></div>
            </div>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
            <button class="btn" type="submit" id="saveBtn">সেভ করুন</button>
            <a class="btn ghost" href="index.php">তালিকায় ফিরুন</a>
            <span id="saveState" style="color:var(--mut);font-size:14px"></span>
        </div>

        <div class="card" id="printCard" style="margin-top:16px;<?= $id > 0 ? '' : 'display:none' ?>">
            <h2 class="sec-title">ডকুমেন্ট প্রিন্ট করুন</h2>
            <p class="sec-sub">সেভ করা প্যাকেজ থেকে তিনটি ডকুমেন্টই প্রিন্ট করা যাবে।</p>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <a class="btn" id="printResolution" href="<?= $id > 0 ? 'print.php?id=' . $id . '&doc=resolution' : '#' ?>">রেজোলিউশন</a>
                <a class="btn ghost" id="printForwarding" href="<?= $id > 0 ? 'print.php?id=' . $id . '&doc=forwarding' : '#' ?>">ফরওয়ার্ডিং চিঠি</a>
                <a class="btn ghost" id="printProttoyon" href="<?= $id > 0 ? 'print.php?id=' . $id . '&doc=prottoyon' : '#' ?>">প্রত্যয়নপত্র</a>
                <a class="btn ghost" id="printAll" href="<?= $id > 0 ? 'print.php?id=' . $id . '&doc=all' : '#' ?>">সব একসাথে</a>
            </div>
        </div>
    </form>
</div></main>
<script>
var BN_MONTHS = ['জানুয়ারি','ফেব্রুয়ারি','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টেম্বর','অক্টোবর','নভেম্বর','ডিসেম্বর'];
function bnNum(s){ return String(s).replace(/\d/g, function(d){ return '০১২৩৪৫৬৭৮৯'[d]; }); }
function monthLabel(ym){
  var m = /^(\d{4})-(\d{2})$/.exec(ym || '');
  if (!m) return '';
  return BN_MONTHS[parseInt(m[2], 10) - 1] + '/' + bnNum(m[1]);
}
function fyFor(ym){
  var m = /^(\d{4})-(\d{2})$/.exec(ym || '');
  if (!m) return '';
  var start = parseInt(m[2], 10) >= 7 ? parseInt(m[1], 10) : parseInt(m[1], 10) - 1;
  return bnNum(start) + '-' + bnNum(String(start + 1).slice(-2));
}
var monthInput = document.getElementById('f_month');
var fySelect = document.getElementById('f_fy');
var fyTouched = false;
fySelect.addEventListener('change', function(){ fyTouched = true; });
monthInput.addEventListener('change', function(){
  document.getElementById('monthPreview').textContent = monthLabel(monthInput.value);
  var fy = fyFor(monthInput.value);
  if (!fyTouched && fy) {
    var found = false;
    for (var i = 0; i < fySelect.options.length; i++) {
      if (fySelect.options[i].value === fy) { fySelect.selectedIndex = i; found = true; break; }
    }
    if (!found) { // e.g. a Jul-2025–Jun-2026 month needs ২০২৫-২৬, outside the 10 listed years
      var opt = document.createElement('option');
      opt.value = fy; opt.textContent = fy;
      fySelect.appendChild(opt); fySelect.value = fy;
    }
  }
  saveDraft();
});
var mdate = document.getElementById('f_mdate');
var memodate = document.getElementById('f_memod');
mdate.addEventListener('change', function(){ memodate.value = mdate.value; saveDraft(); });

function renumber(){
  document.querySelectorAll('#benTable tbody tr').forEach(function(tr, i){
    tr.querySelector('.ben-no').textContent = bnNum(i + 1);
  });
}
function delRow(btn){
  btn.closest('tr').remove();
  renumber(); saveDraft();
}
function addBen(data){
  data = data || {};
  var tb = document.querySelector('#benTable tbody');
  var tr = document.createElement('tr');
  tr.innerHTML = '<td class="ben-no"></td>'
    + '<td><input type="text" name="ben_name[]" placeholder="মোছাঃ ..."></td>'
    + '<td><input type="text" name="ben_nid[]" inputmode="numeric"></td>'
    + '<td><input type="text" name="ben_mobile[]" inputmode="tel"></td>'
    + '<td><input type="text" name="ben_preg[]" placeholder="যেমন: ৭ মাস"></td>'
    + '<td><input type="text" name="ben_remark[]"></td>'
    + '<td><button type="button" class="rowbtn" onclick="delRow(this)" title="মুছুন">✕</button></td>';
  tb.appendChild(tr);
  var ins = tr.querySelectorAll('input');
  ins[0].value = data.name || ''; ins[1].value = data.nid || ''; ins[2].value = data.mobile || '';
  ins[3].value = data.pregnancy || ''; ins[4].value = data.remark || '';
  renumber();
}
function addAtt(data){
  data = data || {};
  var tb = document.querySelector('#attTable tbody');
  var idx = tb.querySelectorAll('tr').length;
  var tr = document.createElement('tr');
  tr.innerHTML = '<td style="text-align:center"><input type="checkbox" name="att_present[' + idx + ']" value="1" checked></td>'
    + '<td><input type="text" name="att_name[]"></td>'
    + '<td><input type="text" name="att_desig[]"></td>'
    + '<td><button type="button" class="rowbtn" onclick="delRow(this)" title="মুছুন">✕</button></td>';
  tb.appendChild(tr);
  var ins = tr.querySelectorAll('input');
  ins[1].value = data.name || ''; ins[2].value = data.designation || '';
  ins[0].checked = data.present !== 0;
}

/* ---------- Draft safety net (browser-local) ---------- */
var form = document.getElementById('lacForm');
var draftKey = 'lac_draft_' + (document.getElementById('f_id').value || 'new');
var draftTimer = null;
function collectDraft(){
  var o = { scalars: {}, bens: [], atts: [] };
  form.querySelectorAll('input[type=text], input[type=month], input[type=date], select').forEach(function(el){
    if (el.name && el.name.indexOf('ben_') !== 0 && el.name.indexOf('att_') !== 0) o.scalars[el.name] = el.value;
  });
  document.querySelectorAll('#benTable tbody tr').forEach(function(tr){
    var ins = tr.querySelectorAll('input');
    o.bens.push({ name: ins[0].value, nid: ins[1].value, mobile: ins[2].value, pregnancy: ins[3].value, remark: ins[4].value });
  });
  document.querySelectorAll('#attTable tbody tr').forEach(function(tr){
    var ins = tr.querySelectorAll('input');
    o.atts.push({ name: ins[1].value, designation: ins[2].value, present: ins[0].checked ? 1 : 0 });
  });
  return o;
}
function saveDraft(){
  clearTimeout(draftTimer);
  draftTimer = setTimeout(function(){
    try { localStorage.setItem(draftKey, JSON.stringify(collectDraft())); } catch (e) {}
  }, 400);
}
function applyDraft(o){
  Object.keys(o.scalars || {}).forEach(function(name){
    var el = form.querySelector('[name="' + name + '"]');
    if (el) el.value = o.scalars[name];
  });
  document.getElementById('monthPreview').textContent = monthLabel(monthInput.value);
  document.querySelector('#benTable tbody').innerHTML = '';
  (o.bens || []).forEach(addBen);
  if (!o.bens || !o.bens.length) addBen();
  document.querySelector('#attTable tbody').innerHTML = '';
  (o.atts || []).forEach(addAtt);
  renumber();
}
form.addEventListener('input', saveDraft);
form.addEventListener('change', saveDraft);
(function restoreDraft(){
  try {
    var raw = localStorage.getItem(draftKey);
    if (!raw) return;
    var o = JSON.parse(raw);
    var hasData = (o.bens || []).some(function(b){ return b.name || b.nid || b.mobile; });
    if (!hasData) return;
    applyDraft(o);
    document.getElementById('draftNote').innerHTML = '<div class="flash ok">আগের অসমাপ্ত লেখা ফিরিয়ে আনা হয়েছে — যাচাই করে সেভ করুন।</div>';
  } catch (e) {}
})();

/* ---------- AJAX save ---------- */
form.addEventListener('submit', function(ev){
  ev.preventDefault();
  document.querySelectorAll('#attTable tbody input[type=checkbox]').forEach(function(cb, i){
    cb.name = 'att_present[' + i + ']';
  });
  var btn = document.getElementById('saveBtn');
  var state = document.getElementById('saveState');
  btn.disabled = true; state.textContent = 'সেভ হচ্ছে…';
  fetch('form.php', { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function(r){ return r.json(); })
    .then(function(res){
      btn.disabled = false;
      if (res.ok) {
        document.getElementById('f_id').value = res.id;
        draftKey = 'lac_draft_' + res.id;
        try { localStorage.removeItem('lac_draft_new'); localStorage.removeItem(draftKey); } catch (e) {}
        document.getElementById('ajaxFlash').innerHTML = '<div class="flash ok">প্যাকেজ সেভ হয়েছে। এখন যেকোনো ডকুমেন্ট প্রিন্ট করতে পারবেন।</div>';
        state.textContent = 'সেভ হয়েছে ✓';
        var pc = document.getElementById('printCard');
        pc.style.display = '';
        document.getElementById('printResolution').href = res.print_url + '&doc=resolution';
        document.getElementById('printForwarding').href = res.print_url + '&doc=forwarding';
        document.getElementById('printProttoyon').href = res.print_url + '&doc=prottoyon';
        document.getElementById('printAll').href = res.print_url + '&doc=all';
        pc.scrollIntoView({ behavior: 'smooth', block: 'center' });
      } else {
        document.getElementById('ajaxFlash').innerHTML = '<div class="flash err">' + (res.error || 'সেভ করা যায়নি — আপনার লেখা তথ্য ফরমেই আছে, আবার চেষ্টা করুন।') + '</div>';
        state.textContent = '';
        saveDraft();
      }
    })
    .catch(function(){
      btn.disabled = false; state.textContent = '';
      document.getElementById('ajaxFlash').innerHTML = '<div class="flash err">নেটওয়ার্ক সমস্যা — সেভ হয়নি। আপনার লেখা তথ্য ফরমেই আছে, আবার চেষ্টা করুন।</div>';
      saveDraft();
    });
});
renumber();
</script>
<?php lac_ui_foot(); ?>
