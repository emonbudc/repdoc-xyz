/* Repdoc Temp Mail — public tool UI. Talks to temp-mail/api.php;
   every reply carries a fresh CSRF token (rotating-token scheme). */
(function () {
  'use strict';
  var api = window.TM_API;
  var csrf = window.TM_CSRF;
  var address = null;
  var pollTimer = null;
  var viewing = false;

  function $(id) { return document.getElementById(id); }
  var elCreate = $('tmCreate'), elInbox = $('tmInbox'), elForm = $('tmCreateForm'),
      elName = $('tmName'), elSuffix = $('tmSuffix'), elAddr = $('tmAddrText'),
      elList = $('tmList'), elEmpty = $('tmEmpty'), elStatus = $('tmInboxStatus'),
      elMsg = $('tmMsgView'), elListWrap = $('tmListWrap'),
      elPop = $('tmPop'), elPopText = $('tmPopText');

  var BN = '০১২৩৪৫৬৭৮৯';
  function bn(s) { return String(s).replace(/\d/g, function (d) { return BN[+d]; }); }
  function fmtTime(iso) {
    if (!iso) return '';
    var d = new Date(iso);
    if (isNaN(d.getTime())) return '';
    try {
      return bn(d.toLocaleString('en-GB', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit', hour12: true, timeZone: 'Asia/Dhaka' }));
    } catch (e) { return bn(d.toLocaleString()); }
  }
  function popup(msg) { elPopText.textContent = msg; elPop.hidden = false; }
  $('tmPopClose').addEventListener('click', function () { elPop.hidden = true; });

  function post(data) {
    var fd = new FormData();
    fd.append('csrf_token', csrf);
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j && j.csrf) csrf = j.csrf; return j; })
      .catch(function () { return { ok: false, error: 'নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।' }; });
  }

  function copyText(text, btn) {
    function done() {
      if (!btn) return;
      var old = btn.innerHTML;
      btn.innerHTML = '<span class="material-icons" aria-hidden="true">check</span>';
      setTimeout(function () { btn.innerHTML = old; }, 1400);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(done).catch(function () { fallback(); });
    } else { fallback(); }
    function fallback() {
      var ta = document.createElement('textarea');
      ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
      document.body.appendChild(ta); ta.select();
      try { document.execCommand('copy'); done(); } catch (e) { popup('কপি করা যায়নি — ঠিকানাটা চেপে ধরে কপি করুন।'); }
      document.body.removeChild(ta);
    }
  }

  function showCreate() {
    address = null; viewing = false;
    stopPoll();
    elInbox.hidden = true; elCreate.hidden = false;
  }
  function showInbox(addr) {
    address = addr;
    elAddr.textContent = addr;
    elCreate.hidden = true; elInbox.hidden = false;
    elMsg.hidden = true; elListWrap.hidden = false; viewing = false;
    loadMessages();
    startPoll();
  }
  function startPoll() {
    stopPoll();
    pollTimer = setInterval(function () {
      if (!document.hidden && address && !viewing) loadMessages();
    }, 12000);
  }
  function stopPoll() { if (pollTimer) { clearInterval(pollTimer); pollTimer = null; } }

  function renderList(items) {
    elList.innerHTML = '';
    elEmpty.style.display = items.length ? 'none' : '';
    items.forEach(function (m) {
      var li = document.createElement('li');
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'tm-item' + (m.seen ? '' : ' unread');
      var top = document.createElement('div'); top.className = 'tm-item-top';
      var from = document.createElement('span'); from.className = 'tm-item-from'; from.textContent = m.from || '(অজানা প্রেরক)';
      var time = document.createElement('span'); time.className = 'tm-item-time'; time.textContent = fmtTime(m.at);
      top.appendChild(from); top.appendChild(time);
      var subj = document.createElement('div'); subj.className = 'tm-item-subject'; subj.textContent = m.subject;
      b.appendChild(top); b.appendChild(subj);
      if (m.intro) {
        var intro = document.createElement('div'); intro.className = 'tm-item-intro'; intro.textContent = m.intro;
        b.appendChild(intro);
      }
      b.addEventListener('click', function () { openMessage(m.id, b); });
      li.appendChild(b);
      elList.appendChild(li);
    });
  }

  function loadMessages() {
    if (!address) return;
    post({ action: 'messages' }).then(function (j) {
      if (!j) return;
      if (j.ok) {
        renderList(j.items || []);
        elStatus.textContent = 'শেষ হালনাগাদ: ' + fmtTime(new Date().toISOString()) + ' · অটো-রিফ্রেশ চালু';
      } else if (j.code === 'noaccount') {
        showCreate();
      }
    });
  }

  function openMessage(id) {
    post({ action: 'message', id: id }).then(function (j) {
      if (!j || !j.ok) { popup((j && j.error) || 'মেইলটি খোলা যাচ্ছে না।'); return; }
      viewing = true;
      elListWrap.hidden = true; elMsg.hidden = false;
      $('tmMsgSubject').textContent = j.subject;
      $('tmMsgMeta').textContent = 'প্রেরক: ' + (j.from || '') + ' · ' + fmtTime(j.at);
      var codes = $('tmCodes'), chips = $('tmCodeChips');
      chips.innerHTML = '';
      if (j.codes && j.codes.length) {
        codes.hidden = false;
        j.codes.forEach(function (c) {
          var chip = document.createElement('button');
          chip.type = 'button'; chip.className = 'tm-code-chip';
          chip.innerHTML = '<span class="material-icons" aria-hidden="true">content_copy</span>';
          chip.appendChild(document.createTextNode(bn(c)));
          chip.title = 'কোড কপি করুন';
          chip.addEventListener('click', function () { copyText(c, chip); });
          chips.appendChild(chip);
        });
      } else { codes.hidden = true; }
      var body = $('tmMsgBody');
      body.innerHTML = '';
      if (j.text) {
        var pre = document.createElement('pre');
        pre.textContent = j.text;
        body.appendChild(pre);
      } else if (j.html) {
        var ifr = document.createElement('iframe');
        ifr.setAttribute('sandbox', '');
        ifr.srcdoc = j.html;
        body.appendChild(ifr);
      } else {
        body.textContent = '(মেইলে কোনো লেখা নেই)';
      }
      elMsg.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  }

  $('tmBackBtn').addEventListener('click', function () {
    viewing = false;
    elMsg.hidden = true; elListWrap.hidden = false;
    loadMessages();
  });

  function doCreate(name, btn) {
    btn.disabled = true;
    post({ action: 'create', name: name }).then(function (j) {
      btn.disabled = false;
      if (j && j.ok && j.address) { showInbox(j.address); }
      else { popup((j && j.error) || 'অ্যাড্রেস তৈরি করা যায়নি।'); }
    });
  }
  elForm.addEventListener('submit', function (ev) {
    ev.preventDefault();
    doCreate(elName.value.trim(), $('tmCreateBtn'));
  });
  $('tmRandomBtn').addEventListener('click', function () { doCreate('', this); });

  $('tmCopyBtn').addEventListener('click', function () { if (address) copyText(address, this); });
  $('tmRefreshBtn').addEventListener('click', function () {
    var b = this; b.classList.add('spinning');
    loadMessages();
    setTimeout(function () { b.classList.remove('spinning'); }, 900);
  });

  function dropAddress(after) {
    post({ action: 'delete' }).then(function () { showCreate(); if (after) after(); });
  }
  $('tmDeleteBtn').addEventListener('click', function () {
    if (window.confirm('এই অ্যাড্রেস ও এর সব মেইল মুছে যাবে। নিশ্চিত?')) dropAddress();
  });
  $('tmNewBtn').addEventListener('click', function () {
    if (window.confirm('নতুন অ্যাড্রেস নিলে বর্তমান অ্যাড্রেস ও এর মেইল মুছে যাবে। এগিয়ে যাবেন?')) dropAddress();
  });

  // Initial state: restore the session mailbox if one exists.
  post({ action: 'state' }).then(function (j) {
    if (j && j.domain) elSuffix.textContent = '@' + j.domain;
    if (j && j.address) showInbox(j.address);
  });
})();
