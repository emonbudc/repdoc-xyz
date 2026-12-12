/**
 * TCB Card PHP — ব্রাউজার-সাইড সহায়ক স্ক্রিপ্ট।
 *
 * কাজ: ছবির প্রিভিউ, ক্যামেরা/আপলোড বোতাম, কার্ডের ছবি বাছলে QR
 * পড়া (jsQR, CDN থেকে) ও কার্ডের নিচের Code 128 বারকোড থেকে
 * Beneficiary ID পড়া (ZXing, CDN থেকে) — দুটো মিললে মানগুলো
 * হাতে-লেখার ঘরে ভরে দেখানো হয়, ব্যবহারকারী মিলিয়ে নিজে সাবমিট
 * করে (আগে নিজে থেকেই সাবমিট হতো — P1-৬-এ বদলানো হয়েছে)।
 * সব লিসেনার document-এ delegation দিয়ে বাঁধা, যাতে AJAX-এ
 * (flow.js) ধাপের HTML বদলে গেলেও হ্যান্ডলারগুলো কাজ করে।
 * কোনো গোপন কোড বা সার্ভার-কল এখানে নেই — সব API কল PHP দিয়ে হয়।
 */
(function () {
  'use strict';

  // ছবির প্রিভিউ + বাছা ফাইলের নাম
  document.addEventListener('change', function (ev) {
    var input = ev.target;
    if (!input || (input.id !== 'card_image' && input.id !== 'face_image')) return;
    var img = document.getElementById(input.id.replace('_image', '_preview'));
    var nameEl = document.getElementById(input.id.replace('_image', '_file_name'));
    var file = input.files && input.files[0];
    if (!file) {
      if (img) img.style.display = 'none';
      if (nameEl) nameEl.textContent = '';
      return;
    }
    if (nameEl) nameEl.textContent = 'বাছা ফাইল: ' + file.name;
    if (!img) return;
    var reader = new FileReader();
    reader.onload = function (e) {
      img.src = e.target.result;
      img.style.display = 'block';
    };
    reader.readAsDataURL(file);
  });

  // ছবি দেওয়ার দুই অপশন: ক্যামেরা / আপলোড
  // (একটাই file input; বাটন চাপলে capture অ্যাট্রিবিউট বসিয়ে/সরিয়ে খোলা হয়)
  var captureValues = { card_image: 'environment', face_image: 'user' };
  document.addEventListener('click', function (ev) {
    var btn = ev.target && ev.target.closest ? ev.target.closest('[data-file-target]') : null;
    if (!btn) return;
    var input = document.getElementById(btn.getAttribute('data-file-target'));
    if (!input) return;
    if (btn.getAttribute('data-file-mode') === 'capture') {
      input.setAttribute('capture', captureValues[input.id] || 'environment');
    } else {
      input.removeAttribute('capture');
    }
    input.click();
  });

  // কার্ডের নিচের Code 128 বারকোডে Beneficiary ID থাকে — jsQR বারকোড
  // পড়ে না, তাই ZXing দিয়ে আলাদা করে পড়া হয়। বারকোডের অংশটুকু
  // আসল রেজোলিউশনে ক্রপ করে দিলে তবেই ZXing পড়তে পারে (পুরো ছবি
  // ছোট করে দিলে বারকোডের দাগ মিলিয়ে যায়)। ফোনের আসল ছবি (বড়
  // রেজোলিউশন/আলাদা ফ্রেমিং) সামলাতে কয়েকভাবে চেষ্টা করা হয়:
  // দুই বাইনারাইজার × কয়েকটি ব্যান্ড × উল্টো দিক।
  function zxingRead(source) {
    var binarizers = [ZXing.HybridBinarizer, ZXing.GlobalHistogramBinarizer];
    for (var b = 0; b < binarizers.length; b++) {
      try {
        var bitmap = new ZXing.BinaryBitmap(new binarizers[b](source));
        var hints = new Map();
        hints.set(ZXing.DecodeHintType.POSSIBLE_FORMATS, [ZXing.BarcodeFormat.CODE_128]);
        hints.set(ZXing.DecodeHintType.TRY_HARDER, true);
        var reader = new ZXing.MultiFormatReader();
        reader.setHints(hints);
        var res = reader.decode(bitmap);
        var t = res && res.getText ? String(res.getText()).trim() : '';
        if (/^[0-9]+$/.test(t)) return t;
      } catch (e) { /* এইভাবে মেলেনি — পরেরটা */ }
    }
    return '';
  }

  function canvasSource(cv) {
    var cx = cv.getContext('2d');
    var id = cx.getImageData(0, 0, cv.width, cv.height);
    var px = id.data;
    var argb = new Int32Array(cv.width * cv.height);
    for (var i = 0; i < argb.length; i++) {
      var o = i * 4;
      argb[i] = 0xFF000000 | ((px[o] & 0xff) << 16) | ((px[o + 1] & 0xff) << 8) | (px[o + 2] & 0xff);
    }
    return new ZXing.RGBLuminanceSource(argb, cv.width, cv.height);
  }

  function cropCanvas(img, fy0, fy1, flip, targetW) {
    var y0 = Math.floor(img.height * fy0);
    var y1 = Math.floor(img.height * fy1);
    var w = targetW && targetW < img.width ? targetW : img.width;
    var h = Math.round((y1 - y0) * (w / img.width));
    var cv = document.createElement('canvas');
    cv.width = w;
    cv.height = h;
    var cx = cv.getContext('2d');
    if (flip) {
      cx.translate(w, h);
      cx.rotate(Math.PI);
    }
    cx.drawImage(img, 0, y0, img.width, y1 - y0, 0, 0, w, h);
    return cv;
  }

  function findBeneficiaryId(img, benField) {
    if (!window.ZXing || !benField || benField.value) return '';
    // বাস্তব কার্ডের ছবিতে দেখা গেছে: আসল রেজোলিউশনে ZXing মাঝে
    // মাঝে বারকোড ধরতে পারে না, কিন্তু একই অংশ ১২০০px-এ নামিয়ে
    // দিলে পড়ে — তাই প্রতি ব্যান্ডে আসল + ছোট দুই সাইজেই চেষ্টা।
    var bands = [[0.55, 0.90], [0.60, 0.84], [0.50, 0.95]];
    var tries = [];
    for (var bi = 0; bi < bands.length; bi++) {
      tries.push(cropCanvas(img, bands[bi][0], bands[bi][1], false, 0));
      if (img.width > 1300) {
        tries.push(cropCanvas(img, bands[bi][0], bands[bi][1], false, 1200));
        tries.push(cropCanvas(img, bands[bi][0], bands[bi][1], false, 900));
      }
    }
    tries.push(cropCanvas(img, 0.55, 0.90, true, 0));
    if (img.width * img.height <= 8000000) {
      var full = document.createElement('canvas');
      full.width = img.width;
      full.height = img.height;
      full.getContext('2d').drawImage(img, 0, 0);
      tries.push(full);
    }
    for (var i = 0; i < tries.length; i++) {
      try {
        var t = zxingRead(canvasSource(tries[i]));
        if (t) return t;
      } catch (e) { /* পরের চেষ্টা */ }
    }
    return '';
  }

  // কার্ডের ছবি বাছলে QR + বারকোড পড়া (delegation)
  document.addEventListener('change', function (ev) {
    var qrInput = ev.target;
    if (!qrInput || qrInput.id !== 'card_image') return;
    var qrNote = document.getElementById('qr_note');
    var nidField = document.getElementById('qr_nid_number');
    var benField = document.getElementById('beneficiary_id');
    var file = qrInput.files && qrInput.files[0];
    if (!file) return;
    if (qrNote) qrNote.textContent = 'ছবি পড়া হচ্ছে…';
    var url = URL.createObjectURL(file);
    var img = new Image();
    img.onload = function () {
      // আগে বারকোড (আসল রেজোলিউশনের ছবি লাগে), পরে QR
      var benText = findBeneficiaryId(img, benField);

      var code = null;
      if (window.jsQR) {
        var canvas = document.createElement('canvas');
        var scale = Math.min(1, 1200 / Math.max(img.width, img.height));
        canvas.width = Math.round(img.width * scale);
        canvas.height = Math.round(img.height * scale);
        var ctx = canvas.getContext('2d');
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
        var data = ctx.getImageData(0, 0, canvas.width, canvas.height);
        try { code = window.jsQR(data.data, data.width, data.height); } catch (e) { code = null; }
      }
      URL.revokeObjectURL(url);

      var qrFilled = false;
      var benFilled = false;
      var text = code && code.data ? String(code.data).trim() : '';
      if (text) {
        // QR-এর ভেতর JSON থাকলে beneficiary_id / nid খোঁজা
        try {
          var obj = JSON.parse(text);
          if (obj && typeof obj === 'object') {
            var nid = obj.qr_nid_number || obj.nid_number || obj.nid || obj.NID || '';
            var ben = obj.beneficiary_id || obj.beneficiaryId || obj.beneficiary || '';
            if (nid && nidField && !nidField.value) { nidField.value = String(nid); qrFilled = true; }
            if (ben && benField && !benField.value) { benField.value = String(ben); benFilled = true; }
          }
        } catch (e) { /* JSON নয় — নিচে দেখুন */ }
        // TCB কার্ডের QR: "সংখ্যা,সংখ্যা" — পুরো স্ট্রিংটাই qr_nid_number-এ যায়
        if (!qrFilled && /^[0-9]+,[0-9]+$/.test(text)) {
          if (nidField && !nidField.value) { nidField.value = text; qrFilled = true; }
        }
        // শুধু সংখ্যা হলে NID ধরা
        if (!qrFilled && /^[0-9]{10,17}$/.test(text)) {
          if (nidField && !nidField.value) { nidField.value = text; qrFilled = true; }
        }
      }
      // বারকোড থেকে Beneficiary ID (JSON-এ না পেলে)
      if (!benFilled && benText && benField && !benField.value) {
        benField.value = benText;
        benFilled = true;
      }

      // দুটোই পাওয়া গেলে হাতে-লেখার ঘর খুলে মানগুলো দেখানো হয় —
      // ব্যবহারকারী মিলিয়ে দেখে নিজে "কার্ড খুঁজুন" চাপবে (P1-৬)।
      // আগে এখানে নিজে থেকেই সাবমিট হতো — একটা সংখ্যা ভুল পড়লে
      // ব্যবহারকারী দেখতেই পেত না, সার্চ ব্যর্থ হয়ে পুরো ফ্লো
      // আবার শুরু করতে হতো।
      if (qrFilled && benFilled) {
        if (qrNote) qrNote.textContent = 'QR ও বারকোড পড়া হয়েছে — নিচের তথ্য মিলিয়ে দেখে "কার্ড খুঁজুন" চাপুন।';
        var manual = document.getElementById('manual_fields');
        if (manual) {
          manual.style.display = '';
          var submitBtn = manual.querySelector('button[type="submit"]');
          if (submitBtn) submitBtn.focus();
          manual.scrollIntoView({ block: 'nearest' });
        }
        return;
      }

      // কিছু পাওয়া যায়নি/অর্ধেক পাওয়া গেছে — হাতে লেখার ঘর দেখান
      var manual = document.getElementById('manual_fields');
      if (manual) manual.style.display = '';
      if (qrNote) {
        if (benFilled) {
          qrNote.textContent = 'বারকোড থেকে Beneficiary ID পাওয়া গেছে — QR-এর লেখাটা লিখে বোতাম চাপুন।';
        } else if (qrFilled) {
          qrNote.textContent = !window.ZXing
            ? 'QR পাওয়া গেছে, তবে বারকোড রিডার লোড হয়নি — Beneficiary ID লিখে বোতাম চাপুন।'
            : 'QR পাওয়া গেছে, কিন্তু বারকোড পড়া যায়নি — Beneficiary ID লিখে বোতাম চাপুন। (ছবি: ' + img.width + '×' + img.height + ')';
        } else if (text) {
          qrNote.textContent = 'QR পড়া গেছে, কিন্তু ভেতরের ফরম্যাট চেনা যায়নি — তথ্য হাতে লিখুন। QR-এর লেখা: ' + text;
        } else {
          qrNote.textContent = 'ছবিতে QR/বারকোড পড়া যায়নি — আরেকটা স্পষ্ট ছবি দিন, অথবা তথ্য হাতে লিখুন। (ছবি: ' + img.width + '×' + img.height + ')';
        }
      }
    };
    img.onerror = function () { URL.revokeObjectURL(url); };
    img.src = url;
  });
})();
