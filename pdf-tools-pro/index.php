<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/subscription.php';
$user = current_user();
$sub = $user && (is_admin() || user_has_active_subscription((int)$user['id']));
$state = !$user ? 'guest' : ($sub ? 'pro' : 'free');
$tools = [
 ['merge','PDF মার্জ','একাধিক PDF এক ফাইলে জোড়া দিন','#1E4FE0','#E7EEFE','merge_type','.pdf',1,'একাধিক PDF ফাইল'],
 ['split','PDF স্প্লিট','একটি PDF ভেঙে আলাদা পেজ বের করুন','#7C3AED','#F0E9FE','call_split','.pdf',0,'একটি PDF ফাইল'],
 ['compress','PDF কমপ্রেস','মান ঠিক রেখে ফাইলের সাইজ কমান','#0E9F6E','#E3F6EE','compress','.pdf',0,'একটি PDF ফাইল'],
 ['pdf-img','PDF → ছবি','প্রতিটি পেজ JPG বা PNG ছবি বানান','#DB2777','#FCE7F1','image','.pdf',0,'একটি PDF ফাইল'],
 ['img-pdf','ছবি → PDF','ছবি সাজিয়ে একটি PDF বানান','#EA7A28','#FDEEE0','picture_as_pdf','image/*',1,'একাধিক ছবি ফাইল'],
 ['pdf-word','PDF → Word','PDF থেকে সম্পাদনাযোগ্য Word ফাইল','#2563EB','#E3EBFD','description','.pdf',0,'একটি PDF ফাইল'],
 ['password','পাসওয়ার্ড','PDF-এ পাসওয়ার্ড দিন বা খুলুন','#B7791F','#FEF3DC','lock','.pdf',0,'একটি PDF ফাইল'],
 ['watermark','ওয়াটারমার্ক','প্রতিটি পেজে নাম বা লোগোর ছাপ দিন','#0891B2','#E0F4FA','water_drop','.pdf',0,'একটি PDF ফাইল'],
 ['page-numbers','পেজ নম্বর','সব পেজে স্বয়ংক্রিয় নম্বর বসান','#4F46E5','#E8E7FD','format_list_numbered','.pdf',0,'একটি PDF ফাইল'],
 ['rotate','পেজ ঘোরানো','উল্টো পেজ সোজা করে ঘোরান','#0D9488','#DEF5F1','rotate_right','.pdf',0,'একটি PDF ফাইল'],
 ['ocr','OCR (বাংলা + ইংরেজি)','স্ক্যান করা PDF থেকে লেখা বের করুন','#C2410C','#FDEBDD','document_scanner','.pdf',0,'একটি PDF ফাইল'],
];
$usage = 0; $until = null;
if ($sub) {
  $until = user_subscription_until((int)$user['id']);
  $db = repdoc_db();
  if ($db) { try { $st=$db->prepare("SELECT COUNT(*) FROM pdf_pro_usage WHERE user_id=? AND created_at > NOW() - INTERVAL 1 HOUR"); $st->execute([(int)$user['id']]); $usage=(int)$st->fetchColumn(); } catch(Throwable $e){ try{$st=$db->prepare("SELECT COUNT(*) FROM pdf_pro_usage WHERE user_id=? AND created_at > datetime('now','-1 hour')");$st->execute([(int)$user['id']]);$usage=(int)$st->fetchColumn();}catch(Throwable $e2){} } }
}
$name = $user ? trim((string)($user['fullname'] ?? $user['name'] ?? '')) : '';
if ($name==='') $name = $user ? (string)$user['email'] : '';
$first = $name!=='' ? explode(' ', $name)[0] : '';
$daysLeft = $until ? max(0,(int)ceil((strtotime($until)-time())/86400)) : null;
$bn = fn($s)=>repdoc_bn_digits((string)$s);
$admin = $user && is_admin();
$shell = $user && (is_udc() || is_admin());
if ($shell) { require_once dirname(__DIR__) . '/Entrepreneur/panel/includes/layout.php'; udc_page_start('PDF Tools Pro', 'tool:pdf-tools-pro'); }
?><?php if (!$shell): ?><!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>PDF Tools Pro | Repdoc</title><meta name="robots" content="noindex">
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/fonts/fonts.css')) ?>">
</head><body><?php endif; ?>
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/fonts/fonts.css')) ?>">
<style>
:root{--blue:#1E4FE0;--blue-dark:#173FAF;--blue-soft:#E7EEFE;--navy:#0B1424;--ink:#16233C;--muted:#5B6B87;--line:#DCE5F5;--bg:#F3F6FD;--green:#0E9F6E;--green-soft:#E3F6EE;--amber:#B7791F;--amber-soft:#FEF3DC;--red:#D64545;--red-soft:#FDECEC;--yellow:#FFC531;--radius:16px;--shadow:0 1px 2px rgba(11,20,36,.05),0 8px 24px -12px rgba(11,20,36,.14);color-scheme:light}
.pdfpro,.pdfpro *{box-sizing:border-box}.pdfpro{margin:0;font-family:'Anek Bangla',sans-serif;background:var(--bg);color:var(--ink)}
.admin-main .wrap{max-width:none;padding:0}.wrap{max-width:1080px;margin:0 auto;padding:0 16px}
.pdfpro-head{background:#fff;border-bottom:1px solid var(--line)}
.hbar{display:flex;align-items:center;gap:14px;padding:14px 0}
.logo{width:38px;height:38px;border-radius:11px;background:var(--blue);display:grid;place-items:center;color:#fff}
.brand b{font-size:21px;font-weight:800;color:var(--navy)}.brand b span{color:var(--blue)}
.brand small{display:block;font-size:11.5px;color:var(--muted)}
.pdfpro-head nav{margin-left:auto;display:flex;align-items:center}
.pdfpro-head nav a{color:var(--ink);text-decoration:none;font-size:15px;font-weight:600;padding:8px 12px;border-radius:10px}
.pdfpro-head nav a:hover{background:var(--blue-soft)}.pdfpro-head nav a.cur{color:var(--blue)}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;cursor:pointer;font:inherit;font-weight:700;text-decoration:none;border-radius:12px;padding:10px 20px;font-size:15px;min-height:44px}
.btn-p{background:var(--blue);color:#fff;box-shadow:0 8px 20px -8px rgba(30,79,224,.6)}.btn-p:hover{background:var(--blue-dark)}
.btn-p:disabled{opacity:.45;cursor:not-allowed}
.btn-g{background:#fff;color:var(--blue);border:1.5px solid var(--line)}
.pill{display:inline-flex;align-items:center;gap:6px;background:var(--blue-soft);border-radius:99px;padding:5px 14px 5px 6px;font-weight:700;color:var(--navy);font-size:14px;margin-left:8px}
.avatar{width:28px;height:28px;border-radius:50%;background:var(--blue);color:#fff;display:grid;place-items:center;font-size:14px}
.tag{font-size:11.5px;font-weight:800;border-radius:99px;padding:2px 9px}
.tag-free{background:var(--amber-soft);color:var(--amber)}.tag-pro{background:var(--green-soft);color:#087A53}
.hero{padding-top:30px}
.eyebrow{display:inline-flex;gap:6px;align-items:center;background:var(--blue-soft);color:var(--blue-dark);font-size:13.5px;font-weight:700;padding:5px 13px;border-radius:99px}
.pdfpro h1{font-size:30px;font-weight:800;color:var(--navy);line-height:1.3;margin:14px 0 8px}.pdfpro h1 span{color:var(--blue)}
.lead{font-size:16.5px;color:var(--muted);line-height:1.65;max-width:640px;margin:0}
.facts{display:flex;flex-wrap:wrap;gap:10px;margin-top:18px}
.fact{display:inline-flex;gap:7px;align-items:center;background:#fff;border:1px solid var(--line);border-radius:99px;padding:7px 14px;font-size:14px;font-weight:600}
.fact .material-icons{color:var(--blue);font-size:16px}
.panel{padding:22px 0 44px;animation:fade .25s}@keyframes fade{from{opacity:0;transform:translateY(6px)}}
.cta{border-radius:16px;padding:22px;background:linear-gradient(120deg,#0B1424,#16294F);color:#fff;display:flex;flex-wrap:wrap;gap:18px;align-items:center;margin-bottom:22px}
.cta-ic{width:52px;height:52px;border-radius:15px;background:rgba(255,255,255,.12);display:grid;place-items:center;color:var(--yellow)}
.cta h2{font-size:20px;font-weight:800;margin:0 0 4px}.cta p{color:#B9C6E4;font-size:15px;margin:0;max-width:560px}
.cta-btns{margin-left:auto;display:flex;gap:10px;flex-wrap:wrap}
.btn-w{background:#fff;color:var(--navy)}.btn-o{background:transparent;color:#fff;border:1.5px solid rgba(255,255,255,.4)}
.shead{display:flex;flex-wrap:wrap;align-items:baseline;gap:10px;margin:6px 0 16px}
.shead h2{font-size:20px;font-weight:800;color:var(--navy);margin:0}.shead span{font-size:14.5px;color:var(--muted)}
.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
.card{position:relative;background:#fff;border:1.5px solid var(--line);border-radius:16px;padding:18px 16px;box-shadow:var(--shadow);text-align:left;font:inherit;width:100%}
button.card{cursor:pointer}button.card:hover{border-color:var(--blue);transform:translateY(-2px)}
button.card.sel{border-color:var(--blue);box-shadow:0 0 0 3px var(--blue-soft)}
.card.locked{opacity:.82}.card.locked .ic{filter:grayscale(.55)}
.ic{width:46px;height:46px;border-radius:13px;display:grid;place-items:center;margin-bottom:12px}
.ic .material-icons{font-size:24px}
.card h3{font-size:16.5px;font-weight:700;color:var(--navy);margin:0 0 4px}
.card p{font-size:13.5px;color:var(--muted);line-height:1.55;margin:0}
.lockb{position:absolute;top:12px;right:12px;width:28px;height:28px;border-radius:50%;background:var(--bg);border:1px solid var(--line);display:grid;place-items:center;color:var(--muted)}
.lockb .material-icons{font-size:15px}
.plans{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.plan{position:relative;background:#fff;border:1.5px solid var(--line);border-radius:20px;padding:24px 22px;box-shadow:var(--shadow);display:flex;flex-direction:column;text-align:left;font:inherit;cursor:pointer;width:100%}
.plan.sel{border-color:var(--blue);box-shadow:0 0 0 3px var(--blue-soft)}
.plan.feat{background:linear-gradient(180deg,#F2F6FF,#fff 55%);border-color:var(--blue)}
.pop{position:absolute;top:-13px;left:50%;transform:translateX(-50%);background:var(--blue);color:#fff;font-size:13px;font-weight:800;padding:4px 16px;border-radius:99px;white-space:nowrap}
.pname{font-size:16px;font-weight:700;color:var(--muted)}
.price{font-size:34px;font-weight:800;color:var(--navy)}.per{font-size:14.5px;color:var(--muted);font-weight:600}
.monthly{font-size:13.5px;font-weight:700;color:var(--green);min-height:20px}
.feats{list-style:none;padding:0;margin:14px 0;display:grid;gap:9px;font-size:14.5px}
.feats li{display:flex;gap:8px;align-items:center}.feats .material-icons{color:var(--green);font-size:18px}
.pick{margin-top:auto;border:1.5px solid var(--line);border-radius:12px;padding:11px;text-align:center;font-size:15px;font-weight:700;color:var(--muted)}
.plan.sel .pick{background:var(--blue);color:#fff;border-color:var(--blue)}
.subbar{background:var(--navy);border-radius:16px;padding:20px 22px;display:flex;flex-wrap:wrap;gap:16px;align-items:center;margin-top:22px}
.subbar b{color:#fff;font-size:17px;display:block}.subbar span{color:#B9C6E4;font-size:14px}
.btn-y{background:var(--yellow);color:var(--navy);margin-left:auto}
.paynote{display:flex;gap:8px;align-items:center;font-size:13.5px;color:var(--muted);margin-top:14px}
.paynote .material-icons{color:var(--blue);font-size:18px}
.sub-bar{background:#fff;border:1.5px solid var(--line);border-radius:16px;box-shadow:var(--shadow);padding:16px 20px;display:flex;flex-wrap:wrap;gap:20px;align-items:center;margin-bottom:22px}
.who{display:flex;gap:12px;align-items:center}.who .avatar{width:42px;height:42px;font-size:18px}
.who b{color:var(--navy);font-size:16px;display:block}.who small{color:var(--muted);font-size:13.5px}
.usage{flex:1;min-width:200px}.usage-top{display:flex;justify-content:space-between;font-size:13.5px;font-weight:600;color:var(--muted);margin-bottom:7px}
.usage-top b{color:var(--navy)}
.track{height:9px;background:var(--blue-soft);border-radius:99px;overflow:hidden}.fill{height:100%;background:var(--blue);border-radius:99px}
.expiry{text-align:right}.expiry b{color:var(--navy);font-size:16px;display:block}.expiry small{color:var(--muted);font-size:13.5px}
.search{display:flex;align-items:center;gap:10px;background:#fff;border:1.5px solid var(--line);border-radius:12px;padding:0 14px;margin-bottom:16px;color:var(--muted)}
.search:focus-within{border-color:var(--blue);box-shadow:0 0 0 3px var(--blue-soft)}
.search input{flex:1;border:0;outline:0;font:inherit;font-size:16px;padding:12px 0;background:transparent}
.noresult{background:#fff;border:1.5px dashed var(--line);border-radius:16px;padding:28px;text-align:center;color:var(--muted);font-size:15px;display:none}
.upload{margin-top:22px;background:#fff;border:1.5px solid var(--blue);border-radius:20px;box-shadow:0 18px 40px -18px rgba(30,79,224,.4);padding:24px;display:none}
.up-head{display:flex;gap:14px;align-items:center;margin-bottom:18px}
.up-head .ic{width:50px;height:50px;border-radius:14px;margin:0}
.up-head h3{font-size:19px;font-weight:800;color:var(--navy);margin:0}.up-head p{font-size:14px;color:var(--muted);margin:0}
.close{margin-left:auto;width:44px;height:44px;border-radius:50%;border:0;background:var(--bg);color:var(--muted);cursor:pointer;font-size:18px}
.drop{border:2px dashed #B9CCF5;border-radius:16px;background:#F8FAFF;padding:34px 20px;text-align:center;cursor:pointer;width:100%;font:inherit}
.drop:hover,.drop.drag{border-color:var(--blue);background:var(--blue-soft)}
.drop-ic{width:58px;height:58px;border-radius:50%;background:var(--blue-soft);color:var(--blue);display:grid;place-items:center;margin:0 auto 12px}
.drop b{display:block;font-size:16.5px;color:var(--navy)}.drop span{font-size:14px;color:var(--muted)}
.drop .facts{justify-content:center;margin-top:14px}
.frow{display:flex;gap:12px;align-items:center;background:var(--bg);border:1px solid var(--line);border-radius:14px;padding:13px 16px;margin-top:14px}
.frow .fic{width:40px;height:40px;border-radius:10px;background:var(--red-soft);color:var(--red);display:grid;place-items:center;flex:none}
.frow b{color:var(--navy);font-size:15px;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:60vw}
.frow small{color:var(--muted);font-size:13px}
.trash{margin-left:auto;width:44px;height:44px;border-radius:50%;border:0;background:transparent;color:var(--muted);cursor:pointer;flex:none}
.trash:hover{background:#fff;color:var(--red)}
.opts{display:grid;gap:10px;margin-top:14px}
.opts label{font-size:14px;font-weight:600;color:var(--navy)}
.opts input,.opts select{width:100%;padding:12px;border:1.5px solid var(--line);border-radius:12px;font:inherit;font-size:16px;margin-top:6px}
.seg{display:flex;gap:8px}.seg button{flex:1;padding:11px;border:1.5px solid var(--line);background:#fff;border-radius:12px;font:inherit;font-weight:700;cursor:pointer;min-height:44px}
.seg button.sel{border-color:var(--blue);background:var(--blue-soft);color:var(--blue-dark)}
.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:16px}
.actions .btn{flex:1;min-width:170px;padding:13px 20px;font-size:16px}
.privacy{display:flex;gap:8px;align-items:center;font-size:13.5px;color:var(--muted);margin-top:14px}
.privacy .material-icons{color:var(--green);font-size:18px}
.center{text-align:center;padding:20px 0}
.spinner{width:56px;height:56px;border:5px solid var(--blue-soft);border-top-color:var(--blue);border-radius:50%;margin:0 auto 16px;animation:spin .8s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
.done-ic{width:62px;height:62px;border-radius:50%;background:var(--green-soft);color:var(--green);display:grid;place-items:center;margin:0 auto 14px}
.btn-green{background:var(--green);color:#fff}
.pdfpro-foot{background:var(--navy);color:#B9C6E4;margin-top:8px}
.foot{padding:34px 0 30px;display:flex;flex-wrap:wrap;gap:28px;justify-content:space-between}
.foot b{color:#fff;font-size:20px}.foot b span{color:#7FA6FF}
.foot p{font-size:14px;max-width:330px}
.foot h4{color:#fff;font-size:15.5px;margin:0 0 10px}
.foot a{display:block;color:#B9C6E4;text-decoration:none;font-size:14.5px;padding:5px 0}.foot a:hover{color:#fff}
.fbot{border-top:1px solid rgba(255,255,255,.12);margin-top:26px;padding:18px 0 30px;display:flex;flex-wrap:wrap;gap:10px;justify-content:space-between;font-size:13.5px}
.fbot b{color:#fff;font-size:13.5px}
.pdfpro a:focus-visible,.pdfpro button:focus-visible,.pdfpro input:focus-visible,.pdfpro select:focus-visible{outline:3px solid var(--blue);outline-offset:2px}
.ferr{display:none;background:var(--red-soft);color:#9B2C2C;border:1px solid #F3C2C2;border-radius:12px;padding:12px 14px;font-size:14.5px;font-weight:600;margin-top:14px}
.ferr.show{display:block}
.move{width:44px;height:44px;border-radius:50%;border:0;background:transparent;color:var(--muted);cursor:pointer;flex:none}
.move:hover:not(:disabled){background:#fff;color:var(--blue)}.move:disabled{opacity:.3;cursor:not-allowed}
.frow .acts{margin-left:auto;display:flex;align-items:center;flex:none}
.limitbar{display:none;background:var(--amber-soft);color:#7A5510;border:1px solid #F0D9A8;border-radius:12px;padding:12px 14px;font-size:14.5px;font-weight:600;margin-bottom:16px}
.limitbar.show{display:block}
.logo img{width:38px;height:38px;border-radius:11px;object-fit:cover}
#toast{position:fixed;left:50%;bottom:22px;transform:translate(-50%,80px);opacity:0;background:var(--navy);color:#fff;padding:13px 20px;border-radius:14px;font-size:14.5px;font-weight:600;max-width:min(92vw,480px);transition:.3s;z-index:9;box-shadow:var(--shadow)}
#toast.show{transform:translate(-50%,0);opacity:1}
@media(max-width:820px){.grid{grid-template-columns:repeat(3,1fr)}.plans{grid-template-columns:1fr;max-width:440px;margin:0 auto}.plan.feat{order:-1}.pdfpro-head nav a{display:none}}
@media(max-width:600px){.pdfpro h1{font-size:24px}.hero{padding-top:22px}.lead{font-size:15.5px}.grid{grid-template-columns:repeat(2,1fr);gap:11px}.card{padding:15px 13px}.card h3{font-size:15.5px}.card p{font-size:12.5px}.cta{padding:19px}.cta h2{font-size:18px}.cta-btns{width:100%}.cta-btns .btn{flex:1}.upload{padding:19px 16px}.expiry{text-align:left}.brand small{display:none}.pill .pname2{display:none}.btn-y{width:100%;margin-left:0}}

/* Sidebar icons: keep entrepreneur-panel colors (page CSS must not whiten them) */
.admin-body .admin-sidebar .admin-link .icon{box-sizing:content-box;fill:none;stroke:currentColor;color:rgba(255,255,255,.82)}
.admin-body .admin-sidebar .admin-link:hover .icon{color:#fff;background:rgba(255,255,255,.12)}
.admin-body .admin-sidebar .admin-link.is-active .icon{background:#fff;color:var(--a-rose-deep)}
.admin-body .admin-sidebar .admin-navgroup.is-current>.admin-group-toggle .icon{background:rgba(255,255,255,.14);color:#fff}
.admin-body .admin-sidebar .admin-sublink .icon-sub{fill:none;stroke:currentColor;color:inherit}
.admin-body .admin-sidebar .admin-sublink.is-active .icon-sub{color:var(--a-ink)}
.admin-body .admin-sidebar .icon-btn .icon{fill:none;stroke:currentColor}
</style>
<div class="pdfpro">
<?php if (!$shell): ?><header class="pdfpro-head"><div class="wrap hbar">
<a class="logo" href="<?= e(repdoc_url('/')) ?>" aria-label="Repdoc হোম"><img src="<?= e(repdoc_url('public/icon-192.webp')) ?>" alt="Repdoc লোগো" width="38" height="38"></a>
<div class="brand"><b>Rep<span>doc</span></b><small>ডকুমেন্ট টুলস ও টেমপ্লেট</small></div>
<nav><a href="<?= e(repdoc_url('/')) ?>">হোম</a><?php if($user): ?><a href="<?= e(repdoc_url('tools/dashboard.php')) ?>">ড্যাশবোর্ড</a><?php endif; ?><a class="cur" href="<?= e(repdoc_url('pdf-tools-pro/')) ?>">PDF টুলস</a><a href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন</a>
<?php if(!$user): ?><a class="btn btn-p" style="margin-left:8px" href="<?= e(repdoc_url('public/login/?next=%2Fpdf-tools-pro%2F')) ?>">লগইন</a>
<?php else: ?><span class="pill"><span class="avatar"><?= e(mb_substr($first,0,1)) ?></span><span class="pname2"><?= e($first) ?></span><span class="tag <?= $sub?'tag-pro':'tag-free' ?>"><?= $sub?'প্রো':'ফ্রি' ?></span></span><?php endif; ?>
</nav></div></header><?php endif; ?>
<main class="wrap">
<section class="hero">
<span class="eyebrow"><span class="material-icons" style="font-size:16px">star</span>শুধু সাবস্ক্রাইবারদের জন্য</span>
<h1>PDF Tools <span>Pro</span> — সব PDF কাজ এক জায়গায়</h1>
<p class="lead">মার্জ, স্প্লিট, কমপ্রেস, কনভার্ট, OCR — প্রতিদিনের PDF কাজগুলো ব্রাউজার থেকেই করুন। ফাইল আপলোড করুন, কাজ শেষ হলে ডাউনলোড করুন; আপনার ফাইল আমাদের সার্ভারে জমা থাকে না।</p>
<div class="facts">
<span class="fact"><span class="material-icons">download</span>সর্বোচ্চ ৫০ MB ফাইল</span>
<span class="fact"><span class="material-icons">schedule</span>ঘণ্টায় ৩০টি কাজ</span>
<span class="fact"><span class="material-icons">verified_user</span>কাজ শেষে ফাইল মুছে যায়</span>
<span class="fact"><span class="material-icons">document_scanner</span>বাংলা + ইংরেজি OCR</span>
</div></section>

<?php $grid = function(bool $open) use ($tools){ ?>
<div class="grid" id="toolGrid">
<?php foreach($tools as $i=>[$key,$title,$desc,$color,$bg,$icon,$accept,$multi,$hint]): ?>
<?php if($open): ?><button type="button" class="card tool-card" data-i="<?= $i ?>" data-search="<?= e($title.' '.$desc) ?>">
<?php else: ?><div class="card locked"><?php endif; ?>
<span class="ic" style="color:<?= $color ?>;background:<?= $bg ?>"><span class="material-icons"><?= $icon ?></span></span>
<h3><?= e($title) ?></h3><p><?= e($desc) ?></p>
<?php if(!$open): ?><span class="lockb"><span class="material-icons">lock</span></span><?php endif; ?>
<?= $open?'</button>':'</div>' ?>
<?php endforeach; ?></div>
<?php }; ?>

<section class="panel">
<?php if($state==='guest'): ?>
<div class="cta"><div class="cta-ic"><span class="material-icons" style="font-size:28px">lock</span></div>
<div><h2>টুলগুলো ব্যবহার করতে লগইন করুন</h2><p>PDF Tools Pro শুধু Repdoc সাবস্ক্রাইবারদের জন্য। লগইন করে সাবস্ক্রিপশন থাকলেই সব টুল খুলে যাবে।</p></div>
<div class="cta-btns"><a class="btn btn-w" href="<?= e(repdoc_url('public/login/?next=%2Fpdf-tools-pro%2F')) ?>">লগইন করুন</a><a class="btn btn-o" href="<?= e(repdoc_url('public/subscribe/')) ?>">প্ল্যান দেখুন</a></div></div>
<div class="shead"><h2>যেসব টুল পাবেন</h2><span>সাবস্ক্রিপশন নিলেই সবগুলো আনলক হয়ে যাবে</span></div>
<?php $grid(false); ?>

<?php elseif($state==='free'): ?>
<div class="cta"><div class="cta-ic"><span class="material-icons" style="font-size:28px">star</span></div>
<div><h2>আপনার সাবস্ক্রিপশন নেই</h2><p>স্বাগতম! PDF Tools Pro ব্যবহার করতে একটি প্ল্যান বেছে সাবস্ক্রাইব করুন — পেমেন্ট হলেই সঙ্গে সঙ্গে সব টুল খুলে যাবে।</p></div></div>
<div class="shead"><h2>প্ল্যান বেছে নিন</h2><span>সব প্ল্যানেই সব টুল, কোনো লুকানো খরচ নেই</span></div>
<div class="plans" id="plans">
<?php $plans=[['monthly','মাসিক','৳৪৯৯','১ মাস','','মাসিক প্ল্যান — ৳৪৯৯','১ মাসের জন্য সব টুল। পেমেন্টের পরপরই টুলগুলো চালু হয়ে যাবে।',0],
['half','৬ মাস','৳৮৯৯','৬ মাস','মাসে মাত্র ৳১৫০','৬ মাসের প্ল্যান — ৳৮৯৯','মাসে মাত্র ৳১৫০। পেমেন্টের পরপরই টুলগুলো চালু হয়ে যাবে।',0],
['yearly','১ বছর','৳১,২৯৯','১ বছর','মাসে মাত্র ৳১০৮ — সবচেয়ে সাশ্রয়ী','১ বছরের প্ল্যান — ৳১,২৯৯','মাসে মাত্র ৳১০৮ — সবচেয়ে সাশ্রয়ী। পেমেন্টের পরপরই টুলগুলো চালু হয়ে যাবে।',1]];
foreach($plans as [$k,$n,$amt,$per,$mon,$bt,$bs,$feat]): ?>
<button type="button" class="plan <?= $feat?'feat sel':'' ?>" data-plan="<?= $k ?>" data-bt="<?= e($bt) ?>" data-bs="<?= e($bs) ?>">
<?php if($feat): ?><span class="pop">সবচেয়ে জনপ্রিয়</span><?php endif; ?>
<span class="pname"><?= $n ?></span><span><span class="price"><?= $amt ?></span> <span class="per">/ <?= $per ?></span></span>
<span class="monthly"><?= $mon ?></span>
<ul class="feats"><li><span class="material-icons">check_circle</span>সব ১১টি PDF টুল</li><li><span class="material-icons">check_circle</span>সর্বোচ্চ ৫০ MB ফাইল</li><li><span class="material-icons">check_circle</span>ঘণ্টায় ৩০টি কাজ</li><li><span class="material-icons">check_circle</span>বাংলা + ইংরেজি OCR</li><?php if($feat): ?><li><span class="material-icons">check_circle</span>নতুন টুল এলে সবার আগে</li><?php endif; ?></ul>
<span class="pick">এই প্ল্যানটি নিন</span></button>
<?php endforeach; ?></div>
<div class="subbar"><div><b id="subTitle">১ বছরের প্ল্যান — ৳১,২৯৯</b><span id="subSub">মাসে মাত্র ৳১০৮ — সবচেয়ে সাশ্রয়ী। পেমেন্টের পরপরই টুলগুলো চালু হয়ে যাবে।</span></div>
<a class="btn btn-y" id="subBtn" href="<?= e(repdoc_url('public/payment/?plan=yearly')) ?>">সাবস্ক্রাইব করুন</a></div>
<p class="paynote"><span class="material-icons">verified_user</span>বিকাশে পেমেন্ট করা যাবে। মেয়াদ শেষ হলে নিজে থেকে টাকা কাটবে না — আবার নিতে চাইলে নিজে রিনিউ করবেন।</p>
<div class="shead" style="margin-top:30px"><h2>সাবস্ক্রাইব করলে যেসব টুল পাবেন</h2></div>
<?php $grid(false); ?>

<?php else: ?>
<div class="sub-bar">
<div class="who"><span class="avatar"><?= e(mb_substr($first,0,1)) ?></span><span><b>স্বাগতম, <?= e($first) ?></b><small>সাবস্ক্রিপশন সক্রিয় আছে</small></span></div>
<div class="usage"><div class="usage-top"><span>এই ঘণ্টার ব্যবহার</span><span><b id="usageNum"><?= $bn($usage) ?></b><?= $admin ? 'টি কাজ (অ্যাডমিন — আনলিমিটেড)' : ' / ৩০টি কাজ' ?></span></div>
<div class="track"><div class="fill" id="usageFill" style="width:<?= min(100,round($usage/30*100)) ?>%"></div></div></div>
<?php if($until): ?><div class="expiry"><b>মেয়াদ বাকি <?= $bn($daysLeft) ?> দিন</b><small>শেষ হবে <?= $bn(date('d',strtotime($until))) ?> <?= e(['','জানুয়ারি','ফেব্রুয়ারি','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টেম্বর','অক্টোবর','নভেম্বর','ডিসেম্বর'][(int)date('n',strtotime($until))]) ?> <?= $bn(date('Y',strtotime($until))) ?></small></div><?php endif; ?>
</div>
<div class="limitbar" id="limitBar" role="alert">এই ঘণ্টার ৩০টি কাজ শেষ — কিছুক্ষণ পরে আবার চেষ্টা করুন।</div>
<label class="search"><span class="material-icons">search</span><input id="toolSearch" type="search" placeholder="টুল খুঁজুন — যেমন: মার্জ, OCR, পাসওয়ার্ড"></label>
<?php $grid(true); ?>
<div class="noresult" id="noResult">এই নামে কোনো টুল পাওয়া যায়নি। অন্য শব্দ দিয়ে খুঁজে দেখুন।</div>

<div class="upload" id="uploadPanel">
<div class="up-head"><span class="ic" id="upIc"><span class="material-icons" id="upIcon"></span></span>
<span><h3 id="upTitle"></h3><p id="upDesc"></p></span>
<button type="button" class="close" id="upClose" aria-label="বন্ধ করুন">×</button></div>
<div id="upBody">
<button type="button" class="drop" id="drop">
<span class="drop-ic"><span class="material-icons" style="font-size:30px">upload_file</span></span>
<b>ফাইল এখানে টেনে ছাড়ুন, অথবা ট্যাপ করে বেছে নিন</b>
<span id="dropHint"></span>
<span class="facts"><span class="fact">সর্বোচ্চ ৫০ MB</span><span class="fact" id="dropCount"></span></span>
</button>
<input type="file" id="fileInput" hidden>
<div id="fileList"></div>
<div class="opts" id="opts"></div>
<div class="ferr" id="formErr" role="alert"></div>
<div class="actions"><button type="button" class="btn btn-p" id="runBtn" disabled>কাজ শুরু করুন</button></div>
<p class="privacy"><span class="material-icons">verified_user</span>আপনার ফাইল শুধু এই কাজের জন্যই ব্যবহার হবে। কাজ শেষ হলে সার্ভার থেকে ফাইলটি মুছে ফেলা হয়।</p>
</div>
<div id="upState" style="display:none"></div>
</div>
<?php endif; ?>
</section>
</main>
<?php if (!$shell): ?><footer class="pdfpro-foot"><div class="wrap">
<div class="foot"><div><b>Rep<span>doc</span></b><p>বাংলাদেশের অফিস ও কম্পিউটার দোকানের জন্য ডকুমেন্ট টেমপ্লেট, ফরম ও PDF টুলস — সহজ বাংলায়।</p></div>
<div><h4>টুলস</h4><a href="<?= e(repdoc_url('pdf-tools-pro/')) ?>">PDF Tools Pro</a><a href="<?= e(repdoc_url('pdf-tools/')) ?>">ফ্রি PDF টুলস</a><a href="<?= e(repdoc_url('showcase/')) ?>">টেমপ্লেট</a></div>
<div><h4>সাহায্য</h4><a href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন প্ল্যান</a><a href="mailto:support@repdoc.xyz">যোগাযোগ</a><a href="<?= e(repdoc_url('privacy/')) ?>">গোপনীয়তা নীতি</a></div></div>
<div class="fbot"><span>© ২০২৬ <b>Repdoc</b> — সর্বস্বত্ব সংরক্ষিত</span><span>সর্বশেষ হালনাগাদ: <b>১৩ ডিসেম্বর ২০২৬</b></span></div>
</div></footer><?php endif; ?>
<div id="toast" role="status" aria-live="polite"></div>
<script>
const TOOLS=<?= json_encode(array_map(fn($t)=>['key'=>$t[0],'title'=>$t[1],'desc'=>$t[2],'color'=>$t[3],'bg'=>$t[4],'icon'=>$t[5],'accept'=>$t[6],'multi'=>(bool)$t[7],'hint'=>$t[8]],$tools),JSON_UNESCAPED_UNICODE) ?>;
let csrf=<?= json_encode($user?csrf_token():'') ?>, usage=<?= (int)$usage ?>, unlimited=<?= $admin?'true':'false' ?>;
const bn=n=>String(n).replace(/\d/g,d=>'০১২৩৪৫৬৭৮৯'[d]);
const toast=m=>{const t=document.getElementById('toast');t.textContent=m;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),3400)};
// plans
document.querySelectorAll('.plan').forEach(p=>p.onclick=()=>{document.querySelectorAll('.plan').forEach(x=>x.classList.remove('sel'));p.classList.add('sel');
document.getElementById('subTitle').textContent=p.dataset.bt;document.getElementById('subSub').textContent=p.dataset.bs;
document.getElementById('subBtn').href='<?= e(repdoc_url('public/payment/?plan=')) ?>'+p.dataset.plan;});
// search
const search=document.getElementById('toolSearch');
if(search)search.oninput=()=>{let q=search.value.trim(),any=false;
document.querySelectorAll('.tool-card').forEach(c=>{let show=!q||c.dataset.search.includes(q);c.style.display=show?'':'none';if(show)any=true});
document.getElementById('noResult').style.display=any?'none':'block';};
// upload
let cur=null,files=[];
const panel=document.getElementById('uploadPanel'),fi=document.getElementById('fileInput'),runBtn=document.getElementById('runBtn');
function optsHtml(k){
 if(k==='password')return `<div class="seg" id="pwSeg"><button type="button" class="sel" data-v="password">পাসওয়ার্ড দিন</button><button type="button" data-v="unlock">পাসওয়ার্ড খুলুন</button></div><label>পাসওয়ার্ড<input type="password" id="optPassword" placeholder="পাসওয়ার্ড লিখুন"></label>`;
 if(k==='watermark')return `<label>ওয়াটারমার্ক লেখা<input type="text" id="optWatermark" placeholder="ওয়াটারমার্ক লেখা লিখুন"></label>`;
 if(k==='rotate')return `<label>কত ডিগ্রি ঘোরাবেন<select id="optAngle"><option value="90">৯০°</option><option value="180">১৮০°</option><option value="270">২৭০°</option></select></label>`;
 if(k==='ocr')return `<label>ভাষা<select id="optLang"><option value="ben+eng">বাংলা + English</option><option value="ben">বাংলা</option><option value="eng">English</option></select></label>`;
 if(k==='split')return `<label>পেজ রেঞ্জ (খালি রাখলে সব পেজ)<input type="text" id="optPages" placeholder="যেমন: 1-3,5"></label>`;
 if(k==='compress')return `<label>কমপ্রেসের মাত্রা<select id="optLevel"><option value="1">হালকা (মান ভালো)</option><option value="3" selected>মাঝারি</option><option value="5">বেশি (সাইজ সবচেয়ে কম)</option></select></label>`;
 if(k==='pdf-img')return `<label>ছবির ফরম্যাট<select id="optFmt"><option value="png">PNG</option><option value="jpg">JPG</option></select></label><label>রেজোলিউশন (DPI)<select id="optDpi"><option value="72">৭২ (ছোট)</option><option value="150" selected>১৫০ (মাঝারি)</option><option value="300">৩০০ (পরিষ্কার)</option></select></label>`;
 if(k==='page-numbers')return `<label>নম্বরের অবস্থান<select id="optPos"><option value="6" selected>নিচে মাঝখানে</option><option value="4">নিচে বামে</option><option value="5">নিচে ডানে</option><option value="1">উপরে বামে</option><option value="2">উপরে মাঝখানে</option><option value="3">উপরে ডানে</option></select></label>`;
 return '';}
document.querySelectorAll('.tool-card').forEach(c=>c.onclick=()=>{
 document.querySelectorAll('.tool-card').forEach(x=>x.classList.remove('sel'));c.classList.add('sel');
 cur=TOOLS[+c.dataset.i];files=[];renderFiles();
 document.getElementById('upTitle').textContent=cur.title;document.getElementById('upDesc').textContent=cur.desc;
 const ic=document.getElementById('upIc');ic.style.color=cur.color;ic.style.background=cur.bg;
 document.getElementById('upIcon').textContent=cur.icon;
 document.getElementById('dropHint').textContent=cur.hint+' · সর্বোচ্চ ৫০ MB';
 document.getElementById('dropCount').textContent=cur.multi?'একাধিক ফাইল':'একটি ফাইল';
 fi.accept=cur.accept;fi.multiple=cur.multi;
 document.getElementById('opts').innerHTML=optsHtml(cur.key);
 document.querySelectorAll('#pwSeg button').forEach(b=>b.onclick=()=>{document.querySelectorAll('#pwSeg button').forEach(x=>x.classList.remove('sel'));b.classList.add('sel')});
 document.getElementById('upBody').style.display='';document.getElementById('upState').style.display='none';
 panel.style.display='block';panel.scrollIntoView({behavior:'smooth',block:'start'});});
const closeBtn=document.getElementById('upClose');
if(closeBtn)closeBtn.onclick=()=>{panel.style.display='none';document.querySelectorAll('.tool-card').forEach(x=>x.classList.remove('sel'))};
function fmtSize(b){return b>1048576?(b/1048576).toFixed(1)+' MB':Math.max(1,Math.round(b/1024))+' KB'}
function renderFiles(){
 const list=document.getElementById('fileList');if(!list)return;
 const multi=cur&&cur.multi;
 list.innerHTML=files.map((f,i)=>`<div class="frow"><span class="fic"><span class="material-icons">description</span></span><span><b>${multi?bn(i+1)+'. ':''}${f.name.replace(/</g,'&lt;')}</b><small>${fmtSize(f.size)}</small></span><span class="acts">${multi?`<button type="button" class="move" data-m="-1" data-i="${i}" ${i===0?'disabled':''} aria-label="উপরে নিন"><span class="material-icons">arrow_upward</span></button><button type="button" class="move" data-m="1" data-i="${i}" ${i===files.length-1?'disabled':''} aria-label="নিচে নিন"><span class="material-icons">arrow_downward</span></button>`:''}<button type="button" class="trash" data-i="${i}" aria-label="মুছুন"><span class="material-icons">delete</span></button></span></div>`).join('');
 list.querySelectorAll('.trash').forEach(b=>b.onclick=()=>{files.splice(+b.dataset.i,1);renderFiles()});
 list.querySelectorAll('.move').forEach(b=>b.onclick=()=>{const i=+b.dataset.i,j=i+ +b.dataset.m;[files[i],files[j]]=[files[j],files[i]];renderFiles()});
 runBtn.disabled=!files.length||(!unlimited&&usage>=30);
 const lb=document.getElementById('limitBar');if(lb)lb.classList.toggle('show',!unlimited&&usage>=30);
 runBtn.textContent=files.length&&cur?cur.title+' শুরু করুন':'কাজ শুরু করুন';}
function showErr(m){const e=document.getElementById('formErr');if(e){e.textContent=m;e.classList.add('show')}toast(m)}
function clearErr(){const e=document.getElementById('formErr');if(e)e.classList.remove('show')}
function addFiles(fl){clearErr();
 for(const f of fl){if(f.size>50*1024*1024){showErr(`ফাইলটি ৫০ MB-এর চেয়ে বড় (${fmtSize(f.size)})। ছোট ফাইল দিন, অথবা আগে কমপ্রেস করে নিন।`);continue}
  if(cur.multi)files.push(f);else files=[f];}
 renderFiles();}
const drop=document.getElementById('drop');
if(drop){drop.onclick=()=>fi.click();fi.onchange=()=>{addFiles(fi.files);fi.value=''};
['dragover','dragenter'].forEach(ev=>drop.addEventListener(ev,e=>{e.preventDefault();drop.classList.add('drag')}));
['dragleave','drop'].forEach(ev=>drop.addEventListener(ev,e=>{e.preventDefault();drop.classList.remove('drag')}));
drop.addEventListener('drop',e=>addFiles(e.dataTransfer.files));}
if(runBtn)runBtn.onclick=async()=>{clearErr();
 let tool=cur.key;
 if(tool==='password')tool=document.querySelector('#pwSeg .sel').dataset.v;
 const fd=new FormData();
 files.forEach(f=>fd.append('fileInput',f));
 const pw=document.getElementById('optPassword');if(pw){if(!pw.value){showErr('পাসওয়ার্ড লিখুন');pw.focus();return}fd.append('password',pw.value)}
 const wm=document.getElementById('optWatermark');if(wm){if(!wm.value.trim()){showErr('ওয়াটারমার্ক লেখা লিখুন');wm.focus();return}fd.append('watermarkText',wm.value.trim())}
 const an=document.getElementById('optAngle');if(an)fd.append('angle',an.value);
 const lg=document.getElementById('optLang');if(lg)fd.append('languages',lg.value);
 const pg=document.getElementById('optPages');if(pg&&pg.value.trim())fd.append('pageNumbers',pg.value.trim());
 const lv=document.getElementById('optLevel');if(lv)fd.append('optimizeLevel',lv.value);
 const fm=document.getElementById('optFmt');if(fm)fd.append('imageFormat',fm.value);
 const dp=document.getElementById('optDpi');if(dp)fd.append('dpi',dp.value);
 const ps=document.getElementById('optPos');if(ps)fd.append('position',ps.value);
 const body=document.getElementById('upBody'),st=document.getElementById('upState');
 body.style.display='none';st.style.display='';
 const t0=Date.now();
 st.innerHTML=`<div class="center" role="status" aria-live="polite"><div class="spinner" aria-hidden="true"></div><b style="font-size:17px;color:var(--navy)">কাজ চলছে…</b><p style="color:var(--muted);font-size:14.5px">সার্ভারে প্রসেস হচ্ছে — বড় ফাইলে একটু সময় লাগতে পারে। পেজ বন্ধ করবেন না।</p><b id="elapsed" style="color:var(--blue)">০ সেকেন্ড</b></div>`;
 const timer=setInterval(()=>{const e=document.getElementById('elapsed');if(e)e.textContent=bn(Math.floor((Date.now()-t0)/1000))+' সেকেন্ড';},1000);
 try{
  let r=await fetch('api.php?tool='+tool,{method:'POST',headers:{'X-CSRF-Token':csrf},body:fd});
  if(r.headers.get('X-CSRF-Token'))csrf=r.headers.get('X-CSRF-Token');
  if(!r.ok){const d=await r.json().catch(()=>({}));throw new Error(d.error||'কাজ করা যায়নি — আবার চেষ্টা করুন')}
  const blob=await r.blob();
  const fname=(r.headers.get('Content-Disposition')||'').match(/filename="([^"]+)"/)?.[1]||'output.pdf';
  clearInterval(timer);usage++;
  const un=document.getElementById('usageNum');if(un)un.textContent=bn(usage);
  const uf=document.getElementById('usageFill');if(uf)uf.style.width=Math.min(100,usage/30*100)+'%';
  st.innerHTML=`<div class="center"><div class="done-ic"><span class="material-icons" style="font-size:32px">check</span></div><b style="font-size:18px;color:var(--navy)">কাজ শেষ হয়েছে</b><p style="color:var(--muted);font-size:14.5px">${fname} তৈরি — ${unlimited?'অ্যাডমিন — আনলিমিটেড ব্যবহার।':`এই ঘণ্টায় ${bn(usage)}/৩০টি কাজ ব্যবহার হয়েছে।`}</p><div class="actions" style="justify-content:center"><button type="button" class="btn btn-green" id="dlBtn"><span class="material-icons">download</span>ডাউনলোড করুন</button><button type="button" class="btn btn-g" id="againBtn">আরেকটি ফাইল</button></div></div>`;
  const url=URL.createObjectURL(blob);
  const doDl=()=>{const a=document.createElement('a');a.href=url;a.download=fname;a.click()};
  document.getElementById('dlBtn').onclick=doDl;doDl();renderFiles();
  document.getElementById('againBtn').onclick=()=>{files=[];renderFiles();st.style.display='none';body.style.display=''};
 }catch(err){clearInterval(timer);st.style.display='none';body.style.display='';showErr(err.message)}
};
</script></div><?php if ($shell) { udc_page_end(); } else { echo "</body></html>"; } ?>
