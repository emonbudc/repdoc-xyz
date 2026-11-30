/**
 * TCB Card PHP — ব্রাউজার-সাইড ছোট সহায়ক স্ক্রিপ্ট।
 *
 * কাজ: কার্ডের ছবি বাছলে QR পড়ার চেষ্টা (jsQR, CDN থেকে — না
 * পাওয়া গেলে হাতে লেখা ফিল্ডই ভরসা), আর ছবির প্রিভিউ দেখানো।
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

  // QR পড়ার চেষ্টা (jsQR থাকলে)
  var qrInput = document.getElementById('card_image');
  var qrNote = document.getElementById('qr_note');
  var nidField = document.getElementById('qr_nid_number');
  var benField = document.getElementById('beneficiary_id');
  if (!qrInput || !window.jsQR) return;

  qrInput.addEventListener('change', function () {
    var file = qrInput.files && qrInput.files[0];
    if (!file) return;
    var url = URL.createObjectURL(file);
    var img = new Image();
    img.onload = function () {
      var canvas = document.createElement('canvas');
      var scale = Math.min(1, 1200 / Math.max(img.width, img.height));
      canvas.width = Math.round(img.width * scale);
      canvas.height = Math.round(img.height * scale);
      var ctx = canvas.getContext('2d');
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
      var data = ctx.getImageData(0, 0, canvas.width, canvas.height);
      var code = null;
      try { code = window.jsQR(data.data, data.width, data.height); } catch (e) { code = null; }
      URL.revokeObjectURL(url);
      if (!code || !code.data) {
        if (qrNote) qrNote.textContent = 'ছবিতে QR পাওয়া যায়নি — NID নম্বর ও Beneficiary ID হাতে লিখুন।';
        return;
      }
      var text = String(code.data).trim();
      var filled = false;
      // QR-এর ভেতর JSON থাকলে beneficiary_id / nid খোঁজা
      try {
        var obj = JSON.parse(text);
        if (obj && typeof obj === 'object') {
          var nid = obj.qr_nid_number || obj.nid_number || obj.nid || obj.NID || '';
          var ben = obj.beneficiary_id || obj.beneficiaryId || obj.beneficiary || '';
          if (nid && nidField && !nidField.value) { nidField.value = String(nid); filled = true; }
          if (ben && benField && !benField.value) { benField.value = String(ben); filled = true; }
        }
      } catch (e) { /* JSON নয় — নিচে দেখুন */ }
      // TCB কার্ডের QR: "সংখ্যা,সংখ্যা" — পুরো স্ট্রিংটাই qr_nid_number-এ যায়
      if (!filled && /^[0-9]+,[0-9]+$/.test(text)) {
        if (nidField && !nidField.value) { nidField.value = text; filled = true; }
      }
      // শুধু সংখ্যা হলে NID ধরা
      if (!filled && /^[0-9]{10,17}$/.test(text)) {
        if (nidField && !nidField.value) { nidField.value = text; filled = true; }
      }
      if (qrNote) {
        qrNote.textContent = filled
          ? 'QR থেকে তথ্য পাওয়া গেছে — ঠিক আছে কি না মিলিয়ে নিন।'
          : 'QR পড়া গেছে, কিন্তু ভেতরের ফরম্যাট চেনা যায়নি — তথ্য হাতে লিখুন। QR-এর লেখা: ' + text;
      }
    };
    img.onerror = function () { URL.revokeObjectURL(url); };
    img.src = url;
  });
})();
