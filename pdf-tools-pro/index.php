<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/subscription.php';
require_login();
$user = current_user();
$sub = is_admin() || user_has_active_subscription((int)$user['id']);
$tools = [
 ['merge','PDF মার্জ','একাধিক PDF একত্র করুন',1,'.pdf'],
 ['split','PDF স্প্লিট','পৃষ্ঠা আলাদা করুন',0,'.pdf'],
 ['compress','PDF কমপ্রেস','সাইজ ছোট করুন',0,'.pdf'],
 ['pdf-img','PDF → ছবি','পৃষ্ঠা ছবিতে রূপান্তর',0,'.pdf'],
 ['img-pdf','ছবি → PDF','ছবি থেকে PDF বানান',1,'image/*'],
 ['pdf-word','PDF → Word','Word ফাইলে রূপান্তর',0,'.pdf'],
 ['password','পাসওয়ার্ড দিন','PDF লক করুন',0,'.pdf'],
 ['unlock','পাসওয়ার্ড খুলুন','লক খুলুন',0,'.pdf'],
 ['watermark','ওয়াটারমার্ক','লেখা বসান',0,'.pdf'],
 ['page-numbers','পেজ নম্বর','নম্বর বসান',0,'.pdf'],
 ['rotate','ঘোরান','পৃষ্ঠা ঘোরান',0,'.pdf'],
 ['ocr','OCR (বাংলা)','স্ক্যান থেকে লেখা বের করুন',0,'.pdf'],
];
?><!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>PDF Tools Pro | Repdoc</title><meta name="robots" content="noindex">
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/fonts/fonts.css')) ?>">
<style>
*{box-sizing:border-box}body{margin:0;font-family:'Anek Bangla',sans-serif;background:#f4f6fb;color:#0B1424}
header{background:#0B1424;color:#fff;padding:14px 20px;display:flex;gap:12px;align-items:center}
header img{width:36px;height:36px}header b{font-size:20px}.hot{background:#e11;color:#fff;font-size:11px;padding:2px 8px;border-radius:99px}
.wrap{max-width:960px;margin:0 auto;padding:24px 16px}h1{font-size:26px;margin:0 0 6px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;margin-top:18px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px}
.card h2{font-size:18px;margin:0 0 4px}.card p{color:#64748b;margin:0 0 12px;font-size:14px}
input[type=file],input[type=text],input[type=password],select{width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:8px;margin-bottom:10px;font:inherit;font-size:16px}
button{width:100%;min-height:44px;background:#1E4FE0;color:#fff;border:0;border-radius:8px;font:inherit;font-weight:700;cursor:pointer}
button:disabled{opacity:.6}.cta{background:#fff;border-radius:14px;padding:32px;text-align:center}
.cta a{display:inline-block;background:#1E4FE0;color:#fff;padding:12px 28px;border-radius:8px;text-decoration:none;font-weight:700}
#toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#0B1424;color:#fff;padding:12px 20px;border-radius:10px;display:none;z-index:9}
footer{text-align:center;color:#64748b;padding:24px;font-size:13px}
</style></head><body>
<header><img src="<?= e(repdoc_url('public/icon-68.png')) ?>" alt="Repdoc লোগো"><b>Repdoc</b><span>PDF Tools Pro</span><span class="hot">HOT</span></header>
<div class="wrap"><h1>PDF Tools Pro</h1><p>সাবস্ক্রাইবারদের জন্য — সর্বোচ্চ 50 MB, ঘণ্টায় ৩০টা। ফাইল সংরক্ষণ হয় না।</p>
<?php if (!$sub): ?>
<div class="cta"><h2>শুধু সাবস্ক্রাইবারদের জন্য</h2><p>মাসিক ৳৪৯৯ / ৬ মাস ৳৮৯৯ / ১ বছর ৳১,২৯৯</p>
<a href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রাইব করুন</a></div>
<?php else: ?>
<div class="grid">
<?php foreach ($tools as [$key,$title,$desc,$multi,$accept]): ?>
<form class="card" data-tool="<?= e($key) ?>"><h2><?= e($title) ?></h2><p><?= e($desc) ?></p>
<input type="file" name="fileInput" accept="<?= e($accept) ?>" <?= $multi?'multiple':'' ?> required>
<?php if ($key==='password'||$key==='unlock'): ?><input type="password" name="password" placeholder="পাসওয়ার্ড" required><?php endif; ?>
<?php if ($key==='watermark'): ?><input type="text" name="watermarkText" placeholder="ওয়াটারমার্ক লেখা"><?php endif; ?>
<?php if ($key==='rotate'): ?><select name="angle"><option value="90">৯০°</option><option value="180">১৮০°</option><option value="270">২৭০°</option></select><?php endif; ?>
<?php if ($key==='ocr'): ?><select name="languages"><option value="ben">বাংলা</option><option value="eng">English</option></select><?php endif; ?>
<button type="submit">চালান</button></form>
<?php endforeach; ?>
</div><?php endif; ?></div>
<footer>© ২০২৬ Repdoc · বগুড়া, বাংলাদেশ · সর্বশেষ হালনাগাদ: ১৩ ডিসেম্বর ২০২৬</footer>
<div id="toast"></div>
<script>
let csrf=<?= json_encode(csrf_token()) ?>;
const toast=m=>{const t=document.getElementById('toast');t.textContent=m;t.style.display='block';setTimeout(()=>t.style.display='none',4000)};
document.querySelectorAll('form[data-tool]').forEach(f=>f.addEventListener('submit',async e=>{
 e.preventDefault();const btn=f.querySelector('button');btn.disabled=true;btn.textContent='প্রসেস হচ্ছে…';
 try{
  const fd=new FormData(f);
  let r=await fetch('api.php?tool='+f.dataset.tool,{method:'POST',headers:{'X-CSRF-Token':csrf},body:fd});
  if(r.headers.get('X-CSRF-Token'))csrf=r.headers.get('X-CSRF-Token');
  if(!r.ok){const d=await r.json().catch(()=>({}));throw new Error(d.error||'ব্যর্থ হয়েছে')}
  const blob=await r.blob();const a=document.createElement('a');
  a.href=URL.createObjectURL(blob);
  a.download=(r.headers.get('Content-Disposition')||'').match(/filename="([^"]+)"/)?.[1]||'output.pdf';
  a.click();toast('হয়ে গেছে — ডাউনলোড হচ্ছে');
 }catch(err){toast(err.message)}finally{btn.disabled=false;btn.textContent='চালান'}
}));
</script></body></html>
