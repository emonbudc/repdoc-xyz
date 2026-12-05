/* Repdoc — Pdf Tools hub V2: inline SVG icons, live search filter, footer mail. Hub page only. */
(function(){
  "use strict";

  /* ---- Inline SVG icons (stroke style, drawn for this page — no icon font needed) ---- */
  var ICONS = {
    description: '<path d="M7 3h7l4 4v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M14 3v4h4"/><path d="M9.5 12h5M9.5 16h5"/>',
    verified: '<circle cx="12" cy="12" r="8.5"/><path d="M8.8 12.2l2.2 2.2 4.2-4.6"/>',
    grid_view: '<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/>',
    play_circle: '<circle cx="12" cy="12" r="8.5"/><path d="M10 8.8l5 3.2-5 3.2z"/>',
    handyman: '<path d="M20.3 7.2a5 5 0 0 1-6.5 4.7L7.4 18.3a2.05 2.05 0 0 1-2.9-2.9l6.4-6.4A5 5 0 0 1 17.4 3.5L14.9 6l1 2.5 2.5 1z"/>',
    upload_file: '<path d="M12 16V5.5"/><path d="M7 9.5l5-4.5 5 4.5"/><path d="M4 20h16"/>',
    timer: '<circle cx="12" cy="13" r="7.5"/><path d="M12 9.5V13l2.5 1.5"/><path d="M9.5 3h5"/>',
    payments: '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/><path d="M7 15.2h4"/>',
    shield_lock: '<path d="M12 3l7 2.5V11c0 4.6-3 8.4-7 10-4-1.6-7-5.4-7-10V5.5z"/><rect x="9.2" y="10.8" width="5.6" height="4.4" rx="1"/><path d="M10.6 10.8V9.2a1.4 1.4 0 0 1 2.8 0v1.6"/>',
    bolt: '<path d="M13 2.5L4.8 13.5h6L9.8 21.5l8.2-11h-6z"/>',
    search: '<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.3-4.3"/>',
    apps: '<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/>',
    reorder: '<circle cx="4.5" cy="6" r="1.1" fill="currentColor" stroke="none"/><circle cx="4.5" cy="12" r="1.1" fill="currentColor" stroke="none"/><circle cx="4.5" cy="18" r="1.1" fill="currentColor" stroke="none"/><path d="M9 6h11M9 12h11M9 18h11"/>',
    speed: '<path d="M4.8 18.5a9 9 0 1 1 14.4 0"/><path d="M12 14.5l3.8-4.8"/><circle cx="12" cy="14.5" r="1.2" fill="currentColor" stroke="none"/>',
    swap_horiz: '<path d="M4 8h12.5"/><path d="M13.5 4.5L17 8l-3.5 3.5"/><path d="M20 16H7.5"/><path d="M10.5 12.5L7 16l3.5 3.5"/>',
    edit_document: '<path d="M7 3h7l4 4v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M14 3v4h4"/><path d="M15.6 12.4l1.8 1.8-5.2 5.2-2.5.6.6-2.5z"/>',
    lock: '<rect x="5.5" y="10.5" width="13" height="9.5" rx="2"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/><circle cx="12" cy="15.2" r="1.3" fill="currentColor" stroke="none"/>',
    lock_open: '<rect x="5.5" y="10.5" width="13" height="9.5" rx="2"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 6.8-1.2"/><circle cx="12" cy="15.2" r="1.3" fill="currentColor" stroke="none"/>',
    merge_type: '<circle cx="6" cy="5.5" r="2.2"/><circle cx="18" cy="5.5" r="2.2"/><circle cx="12" cy="18.5" r="2.2"/><path d="M6 7.7v3.1a3.2 3.2 0 0 0 3.2 3.2h.6M18 7.7v3.1a3.2 3.2 0 0 1-3.2 3.2h-.6M12 14v2.3"/>',
    call_split: '<circle cx="12" cy="5.5" r="2.2"/><circle cx="6" cy="18.5" r="2.2"/><circle cx="18" cy="18.5" r="2.2"/><path d="M12 7.7v2.6a3.2 3.2 0 0 1-3.2 3.2H8.2M12 10.3a3.2 3.2 0 0 0 3.2 3.2h.6M6 16.3v-2.8M18 16.3v-2.8"/>',
    file_copy: '<rect x="8.5" y="8.5" width="11" height="12" rx="2"/><path d="M15.5 8.5h-7a2 2 0 0 1-2-2v-1a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v1"/><path d="M6.5 15.5h-1a2 2 0 0 1-2-2v-8"/>',
    delete_sweep: '<path d="M4 7h16"/><path d="M9.5 7V5.2A1.7 1.7 0 0 1 11.2 3.5h1.6a1.7 1.7 0 0 1 1.7 1.7V7"/><path d="M6.5 7l.9 12.2a1.5 1.5 0 0 0 1.5 1.3h6.2a1.5 1.5 0 0 0 1.5-1.3L17.5 7"/><path d="M10.2 11v5M13.8 11v5"/>',
    swap_vert: '<path d="M8 4v12.5"/><path d="M4.5 13.5L8 17l3.5-3.5"/><path d="M16 20V7.5"/><path d="M12.5 10.5L16 7l3.5 3.5"/>',
    compress: '<path d="M9.5 9.5L4 4"/><path d="M4 8V4h4"/><path d="M14.5 9.5L20 4"/><path d="M16 4h4v4"/><path d="M9.5 14.5L4 20"/><path d="M8 20H4v-4"/><path d="M14.5 14.5L20 20"/><path d="M20 16v4h-4"/>',
    healing: '<path d="M20.3 7.2a5 5 0 0 1-6.5 4.7L7.4 18.3a2.05 2.05 0 0 1-2.9-2.9l6.4-6.4A5 5 0 0 1 17.4 3.5L14.9 6l1 2.5 2.5 1z"/>',
    image: '<rect x="3.5" y="5" width="17" height="14" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M4 17.5l4.8-3.8 3.4 2.8 3.3-2.6 4.5 3.4"/>',
    picture_as_pdf: '<path d="M7 3h7l4 4v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M14 3v4h4"/><path d="M9.8 17.8v-5.4h2a1.9 1.9 0 0 1 0 3.8H9.8"/>',
    rotate_right: '<path d="M20 12a8 8 0 1 1-2.3-5.7"/><path d="M20.5 3.2v4.3h-4.3"/>',
    branding_watermark: '<path d="M12 3.5s6 6.6 6 11a6 6 0 0 1-12 0c0-4.4 6-11 6-11z"/><path d="M9.6 14.6a2.9 2.9 0 0 0 2.1 3.1"/>',
    format_list_numbered: '<path d="M10.5 6h10.5M10.5 12h10.5M10.5 18h10.5"/><path d="M4 5.2h1.4V10"/><path d="M3.9 16.9c.8-1 2.5-1.1 2.5.4 0 1-1.5 1.3-2.5 2.5h2.7"/>',
    crop: '<path d="M7 3v14h14"/><path d="M3 7h14v14"/>',
    tune: '<path d="M4 8h9.5M18 8h2"/><circle cx="15.8" cy="8" r="2.2"/><path d="M4 16h3.5M12 16h8"/><circle cx="9.8" cy="16" r="2.2"/>',
    download: '<path d="M12 4v10.5"/><path d="M7 10.8l5 5 5-5"/><path d="M4 20h16"/>',
    expand_more: '<path d="M6 9.5l6 6 6-6"/>',
    badge: '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="1.9"/><path d="M6 16.8c.6-1.6 1.7-2.4 3-2.4s2.4.8 3 2.4"/><path d="M15.2 9.8h3.8M15.2 13h3.8"/>',
    arrow_forward: '<path d="M4 12h15"/><path d="M13.5 6l6 6-6 6"/>',
    check_circle: '<circle cx="12" cy="12" r="8.5"/><path d="M8.8 12.2l2.2 2.2 4.2-4.6"/>',
    search_off: '<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.3-4.3"/><path d="M8.6 8.6l4.8 4.8M13.4 8.6l-4.8 4.8"/>',
    workspace_premium: '<path d="M3.5 8.5L8 12l4-6.5L16 12l4.5-3.5L19 17H5z"/><path d="M5 20.5h14"/>',
    how_to_vote: '<path d="M4 13.5h16V20a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1z"/><path d="M8.5 10.5l2.3 2.3L15.5 6"/><path d="M4 13.5h16"/>',
    menu_book: '<path d="M12 6c-1.7-1.5-4-2-8-2v14c4 0 6.3.5 8 2 1.7-1.5 4-2 8-2V4c-4 0-6.3.5-8 2z"/><path d="M12 6v14"/>',
    document_scanner: '<path d="M4 8V5.5A1.5 1.5 0 0 1 5.5 4H8M16 4h2.5A1.5 1.5 0 0 1 20 5.5V8M20 16v2.5a1.5 1.5 0 0 1-1.5 1.5H16M8 20H5.5A1.5 1.5 0 0 1 4 18.5V16"/><path d="M3.5 12h17"/>',
    science: '<path d="M10 3h4"/><path d="M11 3v5.3L5.6 17.8A2 2 0 0 0 7.4 21h9.2a2 2 0 0 0 1.8-3.2L13 8.3V3"/><path d="M8.2 15h7.6"/>'
  };
  document.querySelectorAll(".material-symbols-rounded").forEach(function(el){
    var name = (el.textContent || "").trim();
    var body = ICONS[name];
    el.setAttribute("aria-hidden", "true");
    if (body) {
      el.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + body + "</svg>";
    } else {
      el.textContent = "";
    }
  });
  /* ---- Search ---- */
  var search = document.getElementById("search");
  var cards = Array.prototype.slice.call(document.querySelectorAll(".card"));
  var blocks = Array.prototype.slice.call(document.querySelectorAll(".cat-block"));
  var emptyEl = document.getElementById("emptyState");

  function apply(){
    var q = (search.value || "").trim().toLowerCase();
    var visible = 0;
    cards.forEach(function(card){
      var hay = (card.getAttribute("data-search") + " " + card.textContent).toLowerCase();
      var show = !q || hay.indexOf(q) !== -1;
      card.hidden = !show;
      if (show) visible++;
    });
    blocks.forEach(function(block){
      var any = Array.prototype.some.call(block.querySelectorAll(".card"), function(c){ return !c.hidden; });
      block.hidden = !any;
    });
    var premIntro = document.getElementById("premiumIntro");
    if (premIntro) {
      premIntro.hidden = !blocks.some(function(b){ return b.classList.contains("premium-block") && !b.hidden; });
    }
    var freeIntro = document.getElementById("freeIntro");
    if (freeIntro) {
      freeIntro.hidden = !blocks.some(function(b){ return !b.classList.contains("premium-block") && !b.hidden; });
    }
    emptyEl.classList.toggle("show", visible === 0);
  }
  search.addEventListener("input", apply);

})();
/* Footer contact email — assembled on click, same as the Repdoc main site */
  document.querySelectorAll(".js-mail").forEach(function(a){
    a.addEventListener("click", function(e){
      e.preventDefault();
      window.location.href = "mailto:" + a.getAttribute("data-u") + "@" + a.getAttribute("data-d");
    });
  });
