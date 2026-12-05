/* Repdoc homepage (Ant + Bento) behaviour: live search filter (+ AutoAnimate
   on the tools grid), scroll reveal, Bengali count-up, phone float, FAQ
   animation, seal draw-on. Adapted from the approved design preview;
   transform/opacity only, with tiered prefers-reduced-motion handling. */
var $$=function(s,r){return Array.prototype.slice.call((r||document).querySelectorAll(s))};
var input=document.getElementById('searchInput');
var toolsGrid=document.getElementById('toolsGrid');
var noResultEl=document.getElementById('noResult');
var gridCards=[];
toolsGrid.querySelectorAll('[data-search]').forEach(function(el){gridCards.push(el);});
var moreCards=[];
var moreGrid=document.getElementById('moreTools');
if(moreGrid){moreGrid.querySelectorAll('[data-search]').forEach(function(el){moreCards.push(el);});}
var holdingBox=document.createElement('div');
holdingBox.hidden=true;
holdingBox.setAttribute('aria-hidden','true');
document.body.appendChild(holdingBox);
/* AutoAnimate on the tools grid: non-matching cards are really removed from the
   grid (into holdingBox) and matching ones re-inserted in original order, so the
   library can animate the add/remove + layout shifts. If the library is missing
   (load blocked) or motion is reduced, aaActive stays false and the original
   class-based show/hide below runs unchanged. */
var aaCtl=null,aaActive=false;
try{
  if(typeof window.autoAnimate==='function'&&!window.matchMedia('(prefers-reduced-motion: reduce)').matches){
    aaCtl=window.autoAnimate(toolsGrid,{duration:250,easing:'ease-out'});
    aaActive=true;
  }
}catch(err){aaCtl=null;aaActive=false;}
function cardHit(el,q){return !q||el.getAttribute('data-search').toLowerCase().indexOf(q)>-1||el.textContent.toLowerCase().indexOf(q)>-1;}
function placeCard(el,lastPlaced){
  var ref=lastPlaced?lastPlaced.nextSibling:noResultEl;
  if(lastPlaced&&!ref)ref=noResultEl;
  if(!lastPlaced&&toolsGrid.firstElementChild)ref=toolsGrid.firstElementChild;
  toolsGrid.insertBefore(el,ref);
}
function applySearch(){
  var q=input.value.trim().toLowerCase();var visible=0;
  var reduceM=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if(aaActive&&!reduceM){
    try{if(aaCtl&&aaCtl.enable){aaCtl.enable();}}catch(err){}
    var lastPlaced=null;
    gridCards.forEach(function(el){
      if(el._hideTimer){clearTimeout(el._hideTimer);el._hideTimer=null;}
      el.classList.remove('hidden-by-search','filter-leaving','filter-entering');
      if(!cardHit(el,q)){
        if(el.parentNode===toolsGrid){holdingBox.appendChild(el);}
        return;
      }
      visible++;
      var inPlace=el.parentNode===toolsGrid&&(lastPlaced?el.previousElementSibling===lastPlaced:!el.previousElementSibling);
      if(!inPlace){placeCard(el,lastPlaced);}
      lastPlaced=el;
    });
  }else{
    if(holdingBox.childNodes.length){
      try{if(aaCtl&&aaCtl.disable){aaCtl.disable();}}catch(err){}
      var lp=null;
      gridCards.forEach(function(el){
        if(el.parentNode===holdingBox){placeCard(el,lp);}
        if(el.parentNode===toolsGrid){lp=el;}
      });
    }
    gridCards.forEach(function(el){
      var hit=cardHit(el,q);
      if(hit)visible++;
      if(reduceM){
        if(el._hideTimer){clearTimeout(el._hideTimer);el._hideTimer=null;}
        el.classList.remove('filter-leaving','filter-entering');
        el.classList.toggle('hidden-by-search',!hit);
        return;
      }
      if(hit){
        if(el._hideTimer){clearTimeout(el._hideTimer);el._hideTimer=null;}
        el.classList.remove('filter-leaving');
        if(el.classList.contains('hidden-by-search')){
          el.classList.remove('hidden-by-search');
          el.classList.add('filter-entering');
          requestAnimationFrame(function(){requestAnimationFrame(function(){el.classList.remove('filter-entering');});});
        }
      }else{
        el.classList.remove('filter-entering');
        if(!el.classList.contains('hidden-by-search')&&!el.classList.contains('filter-leaving')){
          el.classList.add('filter-leaving');
          el._hideTimer=setTimeout(function(){el.classList.add('hidden-by-search');el.classList.remove('filter-leaving');el._hideTimer=null;},200);
        }
      }
    });
  }
  moreCards.forEach(function(el){
    var hit=cardHit(el,q);
    if(hit)visible++;
    if(el._hideTimer){clearTimeout(el._hideTimer);el._hideTimer=null;}
    el.classList.remove('filter-leaving','filter-entering');
    el.classList.toggle('hidden-by-search',!hit);
  });
  noResultEl.hidden=visible>0;
  document.querySelectorAll('#toolTable tr').forEach(function(tr){
    var hit=!q||tr.textContent.toLowerCase().indexOf(q)>-1;
    tr.style.display=hit?'':'none';
  });
}
input.addEventListener('input',applySearch);
document.getElementById('searchForm').addEventListener('submit',function(e){e.preventDefault();applySearch();document.getElementById('tools').scrollIntoView({behavior:'smooth'});});
document.querySelectorAll('.quick-chip').forEach(function(chip){chip.addEventListener('click',function(){input.value=chip.textContent.trim();applySearch();document.getElementById('tools').scrollIntoView({behavior:'smooth'});});});

/* Contact email assembled in JS so Cloudflare's email-obfuscation rewrite
   (and its CSP-blocked decode script) is never triggered on this page —
   same pattern as the previous homepage. */
$$('.js-mail').forEach(function(a){var addr=a.getAttribute('data-u')+'@'+a.getAttribute('data-d');a.href='mailto:'+addr;a.textContent=addr;});
/* Shared header shadow state (the .s class public-theme styles). */
var headEl=document.querySelector('.bdris-head');
if(headEl){var onScrollHead=function(){headEl.classList.toggle('s',window.scrollY>20);};window.addEventListener('scroll',onScrollHead,{passive:true});onScrollHead();}


(function(){
  var reduceMQ=window.matchMedia('(prefers-reduced-motion: reduce)');
  var motionOK=!reduceMQ.matches;
  var hasIO='IntersectionObserver' in window;
  var bnDigits='০১২৩৪৫৬৭৮৯';
  function toBn(v){return String(v).replace(/\d/g,function(d){return bnDigits[+d];});}
  function toEn(s){return s.replace(/[০-৯]/g,function(c){return bnDigits.indexOf(c);});}

  /* FAQ: wrap body for the grid-rows animation (native behaviour kept when reduced) */
  document.querySelectorAll('details.faq').forEach(function(d){
    var p=d.querySelector('p');if(!p)return;
    var body=document.createElement('div');body.className='faq-body';
    var inner=document.createElement('div');inner.className='faq-inner';
    inner.appendChild(p);body.appendChild(inner);d.appendChild(body);
    if(!motionOK)return;
    var summary=d.querySelector('summary');if(!summary)return;
    summary.addEventListener('click',function(e){
      e.preventDefault();
      if(d.dataset.animating)return;
      if(d.open){
        d.dataset.animating='1';
        body.style.gridTemplateRows='0fr';body.style.opacity='0';
        setTimeout(function(){d.open=false;body.style.gridTemplateRows='';body.style.opacity='';delete d.dataset.animating;},340);
      }else{
        d.dataset.animating='1';
        d.open=true;
        body.style.gridTemplateRows='0fr';body.style.opacity='0';
        requestAnimationFrame(function(){requestAnimationFrame(function(){
          body.style.gridTemplateRows='1fr';body.style.opacity='1';
          setTimeout(function(){body.style.gridTemplateRows='';body.style.opacity='';delete d.dataset.animating;},360);
        });});
      }
    });
  });

  /* Seal draw-on: final state at once when reduced */
  var thumbs=document.querySelector('.doc-thumbs');
  if(thumbs){
    if(!motionOK||!hasIO){thumbs.classList.add('drawn');}
    else{
      var sealIO=new IntersectionObserver(function(entries){
        if(entries[0].isIntersecting){thumbs.classList.add('drawn');sealIO.disconnect();}
      },{threshold:.3});
      sealIO.observe(thumbs);
    }
  }

  if(!motionOK)return; /* reveal, count-up and float stay in final state */

  /* 1) Scroll reveal — once, staggered ~70ms within each group */
  var revealEls=[];
  document.querySelectorAll('.bento,.steps-grid,.faq-list,.more-grid,.ha-pdf-grid,.ha-blog-band').forEach(function(group){
    Array.prototype.forEach.call(group.children,function(el,i){
      if(el.id==='noResult')return;
      el.classList.add('reveal');
      el.style.setProperty('--reveal-delay',(i*70)+'ms');
      revealEls.push(el);
    });
  });
  document.querySelectorAll('.sec-head,.contact-line').forEach(function(el){
    if(revealEls.indexOf(el)>-1)return;
    el.classList.add('reveal');revealEls.push(el);
  });
  function markRevealed(el){
    if(el.classList.contains('revealed'))return;
    el.classList.add('revealed');
    var delay=parseInt(el.style.getPropertyValue('--reveal-delay'),10)||0;
    setTimeout(function(){el.classList.remove('reveal','revealed');el.style.removeProperty('--reveal-delay');},delay+750);
  }
  if(hasIO){
    var revealIO=new IntersectionObserver(function(entries){
      entries.forEach(function(en){
        if(en.isIntersecting){markRevealed(en.target);revealIO.unobserve(en.target);}
      });
    },{threshold:.1,rootMargin:'0px 0px -8% 0px'});
    revealEls.forEach(function(el){revealIO.observe(el);});
  }else{
    revealEls.forEach(markRevealed);
  }

  /* 2) Stats count-up — Bengali digits at every step, exact target at the end */
  var statNums=[];
  document.querySelectorAll('.stat strong').forEach(function(st){
    var node=null;
    for(var i=0;i<st.childNodes.length;i++){if(st.childNodes[i].nodeType===3){node=st.childNodes[i];break;}}
    if(!node)return;
    var m=toEn(node.textContent).match(/(\d+)(\D*)/);if(!m)return;
    statNums.push({node:node,target:parseInt(m[1],10),suffix:m[2]||''});
  });
  if(statNums.length){
    statNums.forEach(function(s){s.node.textContent=toBn(0)+s.suffix;});
    var runCount=function(){
      var t0=null;
      function step(ts){
        if(!t0)t0=ts;
        var p=Math.min((ts-t0)/900,1);
        var e=1-Math.pow(1-p,3);
        statNums.forEach(function(s){s.node.textContent=toBn(Math.round(s.target*e))+s.suffix;});
        if(p<1){requestAnimationFrame(step);}
        else{statNums.forEach(function(s){s.node.textContent=toBn(s.target)+s.suffix;});}
      }
      requestAnimationFrame(step);
    };
    var statsEl=document.querySelector('.stats');
    if(hasIO&&statsEl){
      var statIO=new IntersectionObserver(function(entries){
        if(entries[0].isIntersecting){runCount();statIO.disconnect();}
      },{threshold:.35});
      statIO.observe(statsEl);
    }else{runCount();}
  }

  /* 3) Phone float — pause off-screen and when the tab is hidden */
  var phone=document.querySelector('.phone');
  if(phone){
    var phoneInView=true;
    var updateFloat=function(){
      phone.classList.toggle('float-paused',!phoneInView||document.hidden);
    };
    if(hasIO){
      var phoneIO=new IntersectionObserver(function(entries){
        phoneInView=entries[0].isIntersecting;updateFloat();
      },{threshold:.05});
      phoneIO.observe(phone);
    }
    document.addEventListener('visibilitychange',updateFloat);
    updateFloat();
  }
})();
