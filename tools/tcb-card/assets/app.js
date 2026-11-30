/**
 * TCB Card PHP — ব্রাউজার-সাইড ছোট সহায়ক স্ক্রিপ্ট।
 *
 * কাজ: কার্ডের ছবি বাছলে QR পড়ার চেষ্টা (jsQR, CDN থেকে — না
 * পাওয়া গেলে হাতে লেখা ফিল্ডই ভরসা), কার্ডের নিচের Code 128
 * বারকোড থেকে Beneficiary ID পড়া (ZXing, CDN থেকে), আর ছবির
 * প্রিভিউ দেখানো।
 * কোনো গোপন কোড বা সার্ভার-কল এখানে নেই — সব API কল PHP দিয়ে হয়।
 */
(function () {
  'use strict';

  // ছবির প্রিভিউ + বাছা ফাইলের নাম
  function bindPreview(inputId, imgId) {
    var input = document.getElementById(inputId);
    var img = document.getElementById(imgId);
    if (!input || !img) return;
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      var nameEl = document.getElementById(inputId.replace('_image', '_file_name'));
      if (!file) { img.style.display = 'none'; if (nameEl) nameEl.textContent = ''; return; }
      if (nameEl) nameEl.textContent = 'বাছা ফাইল: ' + file.name;
      var reader = new FileReader();
      reader.onload = function (e) {
        img.src = e.target.result;
        img.style.display = 'block';
      };
      reader.readAsDataURL(file);
    });
  }
  bindPreview('card_image', 'card_preview');
  bindPreview('face_image', 'face_preview');

  // ছবি দেওয়ার দুই অপশন: ক্যামেরা / আপলোড
  // (একটাই file input; বাটন চাপলে capture অ্যাট্রিবিউট বসিয়ে/সরিয়ে খোলা হয়)
  var captureValues = { card_image: 'environment', face_image: 'user' };
  var fileButtons = document.querySelectorAll('[data-file-target]');
  Array.prototype.forEach.call(fileButtons, function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-file-target'));
      if (!input) return;
      if (btn.getAttribute('data-file-mode') === 'capture') {
        input.setAttribute('capture', captureValues[input.id] || 'environment');
      } else {
        input.removeAttribute('capture');
      }
      input.click();
    });
  });

  // QR (jsQR) + বারকোড (ZXing) পড়ার চেষ্টা
  var qrInput = document.getElementById('card_image');
  var qrNote = document.getElementById('qr_note');
  var nidField = document.getElementById('qr_nid_number');
  var benField = document.getElementById('beneficiary_id');
  if (!qrInput) return;

  // কার্ডের নিচের Code 128 বারকোডে Beneficiary ID থাকে — jsQR বারকোড
  // পড়ে না, তাই ZXing দিয়ে আলাদা করে পড়া হয়। বারকোডের অংশটুকু
  // আসল রেজোলিউশনে ক্রপ করে দিলে তবেই ZXing পড়তে পারে (পুরো ছবি
  // ছোট করে দিলে বারকোডের দাগ মিলিয়ে যায়)।
  function decodeBarcodeCanvas(cv) {
    var source = new ZXing.HTMLCanvasElementLuminanceSource(cv);
    var bitmap = new ZXing.BinaryBitmap(new ZXing.HybridBinarizer(source));
    var hints = new Map();
    hints.set(ZXing.DecodeHintType.POSSIBLE_FORMATS, [ZXing.BarcodeFormat.CODE_128]);
    hints.set(ZXing.DecodeHintType.TRY_HARDER, true);
    var reader = new ZXing.MultiFormatReader();
    reader.setHints(hints);
    var res = reader.decode(bitmap);
    return res && res.getText ? String(res.getText()).trim() : '';
  }

  function findBeneficiaryId(img) {
    if (!window.ZXing || !benField || benField.value) return '';
    var bands = [[0.55, 0.90], [0.60, 0.84]];
    for (var i = 0; i < bands.length; i++) {
      try {
        var y0 = Math.floor(img.height * bands[i][0]);
        var y1 = Math.floor(img.height * bands[i][1]);
        var cv = document.createElement('canvas');
        cv.width = img.width;
        cv.height = y1 - y0;
        var cx = cv.getContext('2d');
        cx.drawImage(img, 0, y0, img.width, y1 - y0, 0, 0, cv.width, cv.height);
        var t = decodeBarcodeCanvas(cv);
        if (/^[0-9]+$/.test(t)) return t;
      } catch (e) { /* এই ব্যান্ডে বারকোড মেলেনি — পরেরটা দেখুন */ }
    }
    return '';
  }

  qrInput.addEventListener('change', function () {
    var file = qrInput.files && qrInput.files[0];
    if (!file) return;
    if (qrNote) qrNote.textContent = 'ছবি পড়া হচ্ছে…';
    var url = URL.createObjectURL(file);
    var img = new Image();
    img.onload = function () {
      // আগে বারকোড (আসল রেজোলিউশনের ছবি লাগে), পরে QR
      var benText = findBeneficiaryId(img);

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

      // দুটোই পাওয়া গেলে নিজে থেকেই সাবমিট — পরের ধাপে চলে যাবে
      if (qrFilled && benFilled) {
        if (qrNote) qrNote.textContent = 'কার্ড পাওয়া গেছে — যাচাই করে পরের ধাপে নেওয়া হচ্ছে…';
        var form = qrInput.form;
        if (form) {
          if (form.requestSubmit) form.requestSubmit();
          else form.submit();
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
            : 'QR পাওয়া গেছে, কিন্তু বারকোড পড়া যায়নি — Beneficiary ID লিখে বোতাম চাপুন।';
        } else if (text) {
          qrNote.textContent = 'QR পড়া গেছে, কিন্তু ভেতরের ফরম্যাট চেনা যায়নি — তথ্য হাতে লিখুন। QR-এর লেখা: ' + text;
        } else {
          qrNote.textContent = 'ছবিতে QR/বারকোড পড়া যায়নি — আরেকটা স্পষ্ট ছবি দিন, অথবা তথ্য হাতে লিখুন।';
        }
      }
    };
    img.onerror = function () { URL.revokeObjectURL(url); };
    img.src = url;
  });
})();
