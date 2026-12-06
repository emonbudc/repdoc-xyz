/* Repdoc — দলিল রেজিস্ট্রি খরচ ক্যালকুলেটর (হিসাব-লজিক)।
   সব হার assets/rates.js-এর RATES অবজেক্ট থেকে আসে — এখানে
   কোনো হার হার্ড-কোড করা নেই। হিসাব সম্পূর্ণ ব্রাউজারেই হয়। */
(function () {
  "use strict";

  /* ---------- Bengali numeral helpers ---------- */
  var BN_DIGITS = "০১২৩৪৫৬৭৮৯";
  function toBn(str) {
    return String(str).replace(/[0-9]/g, function (d) { return BN_DIGITS[+d]; });
  }
  /* Lakh-style grouping: last 3 digits, then pairs (en-IN style) */
  function groupLakh(intStr) {
    var s = String(intStr);
    if (s.length <= 3) return s;
    var last3 = s.slice(-3), rest = s.slice(0, -3), parts = [];
    while (rest.length > 2) { parts.unshift(rest.slice(-2)); rest = rest.slice(0, -2); }
    if (rest) parts.unshift(rest);
    return parts.join(",") + "," + last3;
  }
  function fmtMoney(n) {
    var neg = n < 0;
    var s = groupLakh(Math.round(Math.abs(n)));
    return (neg ? "-" : "") + toBn(s) + " টাকা";
  }
  function fmtNum(n) { return toBn(groupLakh(Math.round(n))); }
  function fmtPct(p) {
    var s = String(p);
    if (s.indexOf(".") >= 0) s = s.replace(/0+$/, "").replace(/\.$/, "");
    return toBn(s) + "%";
  }
  /* Parse input accepting Bengali or English digits */
  function parseNum(str) {
    if (str == null) return NaN;
    var en = String(str)
      .replace(/[০-৯]/g, function (d) { return BN_DIGITS.indexOf(d); })
      .replace(/[,،\s]/g, "");
    if (en === "") return NaN;
    var v = parseFloat(en);
    return isNaN(v) ? NaN : v;
  }

  /* ---------- Elements ---------- */
  var form = document.getElementById("calcForm");
  if (!form) return;
  var valueField = document.getElementById("valueField");
  var valueLabel = document.getElementById("valueLabel");
  var valueHelper = document.getElementById("valueHelper");
  var valueInput = document.getElementById("valueInput");
  var areaField = document.getElementById("areaField");
  var sourceField = document.getElementById("sourceField");
  var sourceInput = document.getElementById("sourceInput");
  var pagesInput = document.getElementById("pagesInput");
  var linesEl = document.getElementById("lines");
  var totalEl = document.getElementById("totalAmt");
  var noteEl = document.getElementById("deedNote");
  var subEl = document.getElementById("resultsSub");
  var sourceLineEl = document.getElementById("sourceLine");

  var F = RATES.fixed;

  var currentDeed = "safKabala";
  var deedBtns = form.querySelectorAll(".fc-deed-opt");
  function selectedDeed() { return currentDeed; }
  function selectedArea() {
    var el = form.querySelector('input[name="area"]:checked');
    return el ? el.value : "union";
  }
  function pctOf(value, pct) { return Math.round(value * pct / 100); }

  /* Lines shared by every deed type */
  function fixedLines(pages) {
    return [
      { name: "হলফনামার স্ট্যাম্প", basis: fmtMoney(F.affidavitStamp) + " (স্থির)", amount: F.affidavitStamp },
      { name: "ই-ফি", basis: fmtMoney(F.eFee) + " (স্থির)", amount: F.eFee },
      { name: "এন-ফি", basis: fmtMoney(F.nFeePerPage) + " × " + fmtNum(pages) + " পৃষ্ঠা", amount: F.nFeePerPage * pages },
      { name: "এনএন-ফি", basis: fmtMoney(F.nnFeePerPage) + " × " + fmtNum(pages) + " পৃষ্ঠা", amount: F.nnFeePerPage * pages },
      { name: "কোর্ট ফি", basis: fmtMoney(F.courtFee) + " (স্থির)", amount: F.courtFee }
    ];
  }

  function compute() {
    var deed = selectedDeed();
    var pagesRaw = parseNum(pagesInput.value);
    var pages = isNaN(pagesRaw) ? 0 : Math.max(0, Math.floor(pagesRaw));
    var valueRaw = parseNum(valueInput.value);
    var value = isNaN(valueRaw) ? 0 : Math.max(0, valueRaw);
    var lines = [], note = null, sub = "";

    if (deed === "safKabala") {
      var R = RATES.deeds.safKabala;
      var area = selectedArea();
      var lgRate = R.localGovtTax[area];
      lines.push({ name: "স্ট্যাম্প শুল্ক", basis: "মূল্যের " + fmtPct(R.stampPercent), amount: pctOf(value, R.stampPercent) });
      lines.push({
        name: "রেজিস্ট্রেশন ফি",
        basis: "মূল্যের " + fmtPct(R.registrationPercent) + " · সর্বনিম্ন " + fmtMoney(R.registrationMin),
        amount: Math.max(pctOf(value, R.registrationPercent), R.registrationMin)
      });
      lines.push({ name: "স্থানীয় সরকার কর", basis: "মূল্যের " + fmtPct(lgRate), amount: pctOf(value, lgRate) });
      var srcRate = parseNum(sourceInput.value);
      if (!isNaN(srcRate) && srcRate > 0) {
        lines.push({ name: "উৎস কর", basis: "মূল্যের " + fmtPct(srcRate) + " (আপনার বসানো হার)", amount: pctOf(value, srcRate) });
      } else {
        lines.push({ name: "উৎস কর — ধরা হয়নি (হার বসাননি)", basis: "ঐচ্ছিক — মৌজার হার বসালে হিসাবে আসবে", amount: null });
      }
      sub = R.labelFull + " · মূল্য " + fmtMoney(value);
    } else if (deed === "heba") {
      var H = RATES.deeds.heba;
      lines.push({ name: "স্ট্যাম্প শুল্ক", basis: fmtMoney(H.stampFixed) + " (স্থির)", amount: H.stampFixed });
      lines.push({ name: "রেজিস্ট্রেশন ফি", basis: fmtMoney(H.registrationFixed) + " (স্থির)", amount: H.registrationFixed });
      note = H.note;
      sub = H.labelFull + " · মূল্যনির্ভর ফি নেই";
    } else {
      var B = RATES.deeds.bonton;
      var slabFee = B.registrationSlabs[B.registrationSlabs.length - 1].fee;
      for (var i = 0; i < B.registrationSlabs.length; i++) {
        var s = B.registrationSlabs[i];
        if (s.upTo === null || value <= s.upTo) { slabFee = s.fee; break; }
      }
      lines.push({ name: "স্ট্যাম্প শুল্ক", basis: fmtMoney(B.stampFixed) + " (স্থির)", amount: B.stampFixed });
      lines.push({ name: "রেজিস্ট্রেশন ফি", basis: "বণ্টনযোগ্য মূল্যের ধাপ অনুযায়ী", amount: slabFee });
      note = B.note;
      sub = B.labelFull + " · বণ্টনযোগ্য মূল্য " + fmtMoney(value);
    }

    lines = lines.concat(fixedLines(pages));

    var total = 0, html = "";
    lines.forEach(function (ln) {
      if (ln.amount != null) total += ln.amount;
      html += "<li><span><span class=\"fc-line-name\">" + ln.name + "</span>" +
        "<span class=\"fc-line-basis\">" + ln.basis + "</span></span>" +
        (ln.amount == null
          ? "<span class=\"fc-line-amt fc-none\">—</span>"
          : "<span class=\"fc-line-amt\">" + fmtMoney(ln.amount) + "</span>") +
        "</li>";
    });
    linesEl.innerHTML = html;
    totalEl.textContent = fmtMoney(total);
    subEl.textContent = sub;
    if (note) { noteEl.textContent = note; noteEl.hidden = false; }
    else { noteEl.hidden = true; }
  }

  /* Show/hide conditional inputs per deed type */
  function syncVisibility() {
    var deed = selectedDeed();
    valueField.hidden = deed === "heba";
    areaField.hidden = deed !== "safKabala";
    sourceField.hidden = deed !== "safKabala";
    valueLabel.textContent = deed === "bonton" ? "বণ্টনযোগ্য মূল্য (টাকা)" : "দলিল মূল্য (টাকা)";
    valueHelper.hidden = deed !== "bonton";
  }

  /* Reformat the value field with Bengali lakh grouping as the user types */
  valueInput.addEventListener("input", function () {
    var v = parseNum(valueInput.value);
    if (!isNaN(v) && v > 0) valueInput.value = toBn(groupLakh(Math.floor(v)));
    compute();
  });
  valueInput.addEventListener("blur", function () {
    var v = parseNum(valueInput.value);
    valueInput.value = isNaN(v) ? "" : toBn(groupLakh(Math.floor(v)));
  });
  pagesInput.addEventListener("input", function () {
    var v = parseNum(pagesInput.value);
    if (!isNaN(v)) pagesInput.value = toBn(Math.floor(v));
    compute();
  });
  sourceInput.addEventListener("input", compute);
  deedBtns.forEach(function (btn) {
    btn.addEventListener("click", function () {
      currentDeed = btn.getAttribute("data-deed");
      deedBtns.forEach(function (b) {
        var on = b === btn;
        b.classList.toggle("is-active", on);
        b.setAttribute("aria-checked", on ? "true" : "false");
      });
      syncVisibility();
      compute();
    });
  });
  form.addEventListener("change", function () { syncVisibility(); compute(); });
  form.addEventListener("submit", function (e) { e.preventDefault(); });

  sourceLineEl.textContent = "হারের সূত্র: " + RATES.meta.sourceLabel + " · সর্বশেষ যাচাই: " + RATES.meta.lastVerifiedBn;
  syncVisibility();
  compute();
})();
