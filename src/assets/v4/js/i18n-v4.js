/* ═══════════════════════════════════════════════════════════════
   Repdoc v4.2 — Instant Bilingual Switcher (বাং | EN)
   - Default language: Bangla ('bn')
   - Persists choice in localStorage ('repdoc_lang')
   - Dispatches 'repdoc:langchange' event for GSAP hero stage sync
   - Never alters form field names, values, CSRF tokens, or routes
   ═══════════════════════════════════════════════════════════════ */
(function () {
  const STORAGE_KEY = 'repdoc_lang';

  // Exact-match trimmed text dictionary (Bangla -> English).
  // Elements record their original Bangla text on first visit so switching
  // EN -> BN always restores the exact original PHP-rendered string.
  const BN_TO_EN = {
    // Common nav, topbar & dock
    'হোম': 'Home',
    'হোমপেজ': 'Home',
    'লগইন': 'Login',
    'ড্যাশবোর্ড': 'Dashboard',
    'আবেদন': 'Apply',
    'রিসেট': 'Reset',
    'সহায়তা': 'Support',
    'আবেদন করুন →': 'Apply Now →',
    'অপারেটর আবেদন': 'Operator Apply',
    'অপারেটর আবেদন করুন': 'Apply as Operator',
    'অ্যাকাউন্টে লগইন': 'Sign In',
    'ড্যাশবোর্ডে যান': 'Open Dashboard',
    'WhatsApp সহায়তা': 'WhatsApp Support',
    'মূল কন্টেন্টে যান': 'Skip to content',

    // Sidebar
    'AI বিশ্লেষণ ও এজেন্টিক ফর্ম পূরণ': 'AI Analysis & Agentic Form Filling',
    'বগুড়া, বাংলাদেশ': 'Bogura, Bangladesh',
    '২০৩ জন সক্রিয় ব্যবহারকারী': '203 Active Users',
    'সংস্করণ ৪.০': 'Version 4.0',
    '৭০টি সেবা': '70 Services',
    '৪টি মাধ্যম': '4 Platforms',
    'এক নজরে': 'Overview',
    'কর্মপ্রবাহ': 'Workflow',
    '৭০টি সেবা ': '70 Services ',
    'ফ্রি টুলস ও টেমপ্লেট': 'Free Tools & Templates',
    'সাবস্ক্রিপশন মূল্য': 'Pricing',
    'স্বচ্ছতা ও নীতি': 'Transparency & Policy',
    'সাধারণ জিজ্ঞাসা': 'FAQ',

    // Topbar
    'আসসালামু আলাইকুম — Repdoc v4.0': 'Assalamu Alaikum — Repdoc v4.0',
    'নিরাপদ অপারেটর লগইন': 'Secure Operator Login',
    'একক ডিভাইস সুরক্ষা · ঐচ্ছিক 2FA · নো PIN/OTP': 'Single-device lock · Optional 2FA · No PIN/OTP',
    'নতুন অপারেটর আবেদন': 'New Operator Application',
    'কেবল ইমেইলের মাধ্যমে নিবন্ধন · যাচাইয়ের পর সক্রিয়': 'Email-only registration · Active after approval',
    'পাসওয়ার্ড রিসেট': 'Password Reset',
    '৬০ মিনিট মেয়াদি নিরাপদ ইমেইল লিংক': 'Secure 60-minute email reset link',

    // Hero
    'AI ফর্ম অটোমেশন': 'AI Form Automation',
    'স্ক্যান, অমিল শনাক্ত ও এক ক্লিকে ফর্ম প্রস্তুত — এক সাবস্ক্রিপশনে ৪টি মাধ্যমে।':
      'Scan documents, flag spelling mismatches, and autofill forms in one click — 4 platforms, 1 subscription.',
    '২৪ ঘণ্টায় ডিলিট': '24h Auto-Delete',
    'সরকারি পোর্টাল নয়': 'Not a Govt Portal',
    'নো PIN/OTP': 'No PIN/OTP',
    'ফর্ম প্রস্তুত ✓': 'Ready ✓',
    'প্রস্তুত ✓': 'Ready ✓',
    'আবেদন ফর্ম': 'Application Form',
    'অমিল': 'Mismatch',
    'প্রস্তাবিত': 'Suggested',
    'ভিন্ন': 'Diff',
    'সঠিকটি বাছুন': 'Pick the right one',
    'ফিল করুন →': 'Auto-Fill →',
    'স্ক্যান': 'Scan',
    'স্ক্যানিং...': 'Scanning...',
    'Android সিঙ্ক': 'Android Sync',
    '২৪ঘ. ডিলিট': '24h Delete',
    'খসড়া': 'Draft',
    'খসড়া ↗': 'Draft ↗',
    'নাম': 'Name',
    'তারিখ': 'Date',
    '১. স্ক্যান': '1. Scan',
    '২. খসড়া': '2. Draft',
    '৩. অমিল': '3. Diff',
    '৪. ফিল': '4. Fill',
    '৫. সম্পন্ন': '5. Done',

    // Stats
    '২০৩': '203',
    'সক্রিয় ব্যবহারকারী': 'Active Users',
    '৭০টি': '70+',
    'পাবলিক আবেদন সেবা': 'Public Form Services',
    '৪টি': '4',
    'সমন্বিত মাধ্যম': 'Unified Platforms',
    '২৪ ঘণ্টা': '24 Hours',
    'ড্রাফট অটো-ডিলিট': 'Draft Auto-Delete',

    // Search
    'খুঁজুন': 'Search',

    // Workflow
    '৫টি ধাপে নির্ভুল ফর্ম প্রস্তুত': 'Accurate Form Prep in 5 Steps',
    'ডকুমেন্ট': 'Documents',
    'আপলোড বা সরাসরি তথ্য প্রদান।': 'Upload scans or enter details.',
    'AI বিশ্লেষণ': 'AI Analysis',
    'তথ্য আহরণ ও বানান সামঞ্জস্য।': 'Extract fields & match spelling.',
    'ফর্ম পূরণ': 'Form Fill',
    'এজেন্টিক অটোমেশনে ফিল।': 'Autofill via agentic workflow.',
    'পর্যালোচনা': 'Review',
    'জমার আগে আপনার নিশ্চিতকরণ।': 'Verify before submitting.',
    'অফিসিয়াল জমা': 'Official Submit',
    'সংশ্লিষ্ট পোর্টালে চূড়ান্ত জমা।': 'Submit on the official portal.',

    // Ecosystem
    'এক সাবস্ক্রিপশনে ৪টি মাধ্যম': '4 Platforms, 1 Subscription',
    'সব ডিভাইসে একই কর্মপরিবেশ': 'One Seamless Workspace Everywhere',
    'ওয়েব অ্যাপ': 'Web App',
    'ড্যাশবোর্ড, ড্রাফট ও টেমপ্লেট লাইব্রেরি।': 'Dashboard, drafts & template library.',
    'ব্রাউজার এক্সটেনশন': 'Browser Extension',
    'পেজের ভেতরেই ফিল ও PDF।': 'In-page autofill & PDF export.',
    'Android অ্যাপ': 'Android App',
    'স্ক্যান, ড্রাফট ও QR লগইন।': 'Camera scan, drafts & QR login.',
    'AI অ্যাসিস্ট্যান্ট': 'AI Assistant',
    'অমিল সতর্কতা ও বাংলা-ইংরেজি সমন্বয়।': 'Mismatch alerts & BN/EN matching.',

    // Services directory
    'মোট ৭০টি পাবলিক সেবা': '70 Public Form Services',
    '৫টি বিভাগে যাচাইকৃত তালিকা': 'Verified List Across 5 Categories',
    'যাচাই: ৩০ ডিসেম্বর ২০২৬': 'Verified: 30 Dec 2026',
    'নাগরিক (২৫)': 'Citizen (25)',
    'শিক্ষা (১৬)': 'Education (16)',
    'সরকারি চাকরি (১৬)': 'Govt Jobs (16)',
    'বেসরকারি (৪)': 'Private (4)',
    'অন্যান্য (৯)': 'Other (9)',

    // Free tools
    'টেমপ্লেট ও ফ্রি টুলস': 'Templates & Free Tools',
    'সরাসরি ব্যবহারযোগ্য লাইব্রেরি': 'Ready-to-Use Library',
    'টেমপ্লেট শোকেস →': 'Template Showcase →',
    'Pdf Tools (১৫টি) →': 'PDF Tools (15) →',
    'মার্জ, স্প্লিট, কমপ্রেস — লগইন ছাড়াই।': 'Merge, split, compress — no login.',
    'লাইভ অস্থায়ী ইমেইল ইনবক্স।': 'Live temporary email inbox.',
    'Word / Excel ফাইল →': 'Word / Excel Files →',
    'Unicode ও Bijoy অফিস ফরম্যাট।': 'Unicode & Bijoy office formats.',
    'এডিটেবল গ্রাফিক্স টেমপ্লেট।': 'Editable print-ready designs.',
    'সনদ গাইড ও যাচাই →': 'Certificate Guides →',
    'ধাপে ধাপে বাংলা নির্দেশনা।': 'Step-by-step Bangla guides.',

    // Pricing
    'মূল্য কাঠামো': 'Pricing',
    'সব টুল একই সাবস্ক্রিপশনে': 'Every Tool in One Subscription',
    'মাসিক': 'Monthly',
    'নতুন ব্যবহারকারীর জন্য': 'For new operators',
    'ছয় মাস': '6 Months',
    'জনপ্রিয়': 'Popular',
    'নিয়মিত ব্যবহারকারীর জন্য': 'For regular operators',
    'বার্ষিক': 'Annual',
    'সর্বাধিক সাশ্রয়ী': 'Best value',
    '৪টি মাধ্যম ও AI অ্যাসিস্ট্যান্ট': '4 platforms & AI assistant',
    'টেমপ্লেট ও গ্রাফিক্স লাইব্রেরি': 'Templates & graphics library',
    '২৪/৭ বাংলা সহায়তা': '24/7 Bangla support',
    'সব ৪টি মাধ্যম ও লাইব্রেরি': 'All 4 platforms & library',
    'নতুন টুল অতিরিক্ত চার্জ ছাড়া': 'New tools at no extra cost',
    '২৪ ঘণ্টায় ড্রাফট ডিলিট': '24h draft auto-delete',
    'সর্বনিম্ন মাসিক গড় ব্যয়': 'Lowest monthly average',
    'সব আপডেট অন্তর্ভুক্ত': 'All future updates included',
    'AI ব্যবহারে নির্দেশনা': 'Guided AI onboarding',
    'সাবস্ক্রাইব করুন': 'Subscribe',
    'ছয় মাসের প্ল্যান নিন': 'Choose 6 Months',
    'বার্ষিক প্ল্যান নিন': 'Choose Annual',

    // Transparency
    'Repdoc যা প্রদান করে': 'What Repdoc Provides',
    '২৪ ঘণ্টা পর ড্রাফট অটো-ডিলিট': 'Draft auto-deleted after 24 hours',
    'তথ্য বিক্রি বা বিপণনে ব্যবহার হয় না': 'No data sold or used for marketing',
    'Repdoc যা প্রদান করে না': 'What Repdoc Does Not Provide',
    'অননুমোদিত প্রবেশাধিকার দেয় না': 'No unauthorized access provided',
    'কখনো PIN বা OTP চায় না': 'Never asks for PIN or OTP',

    // Blog, FAQ, App, Support & Footer
    'ব্লগ থেকে': 'From the Blog',
    'সর্বশেষ গাইড ও আপডেট': 'Latest Guides & Updates',
    'সব পোস্ট →': 'All Posts →',
    'প্রয়োজনীয় উত্তর': 'Helpful Answers',
    'Repdoc Android অ্যাপ': 'Repdoc Android App',
    'ক্যামেরা স্ক্যান ও QR লগইন · মাত্র ২.৮ MB': 'Camera scan & QR login · Only 2.8 MB',
    'APK ডাউনলোড': 'Download APK',
    'বিস্তারিত': 'Details',
    'গুরুত্বপূর্ণ লিংক': 'Important Links',
    'টেমপ্লেট শোকেস': 'Template Showcase',
    'ব্লগ গাইড': 'Blog Guides',
    'গোপনীয়তা নীতি': 'Privacy Policy',
    'সেবার শর্তাবলি': 'Terms of Service',
    'ফেরত নীতি': 'Refund Policy',
    'যোগাযোগ ও অ্যাকাউন্ট': 'Contact & Account',
    'আমাদের সম্পর্কে': 'About Us',

    // Login page
    'একক লগইনে সব ৪টি মাধ্যম': 'One Login for All 4 Platforms',
    'ওয়েব অ্যাপ, ব্রাউজার এক্সটেনশন, Android অ্যাপ ও AI অ্যাসিস্ট্যান্ট — একই অনুমোদিত অ্যাকাউন্ট থেকে পরিচালনা করুন।':
      'Access the Web App, Browser Extension, Android App, and AI Assistant from one approved account.',
    'একক ডিভাইস লগইন ও অটো-লগআউট': 'Single-device login & auto-logout',
    'ঐচ্ছিক দ্বি-স্তর যাচাই (2FA)': 'Optional Two-Factor Auth (2FA)',
    '২৪ ঘণ্টায় ড্রাফট তথ্য অটো-ডিলিট': 'Draft data auto-deletes in 24h',
    'অ্যাকাউন্টে লগইন করুন': 'Sign in to your account',
    'অনুমোদিত ইমেইল ও পাসওয়ার্ড দিয়ে প্রবেশ করুন।': 'Use your approved email and password.',
    'ইমেইল ঠিকানা': 'Email Address',
    'পাসওয়ার্ড': 'Password',
    'পাসওয়ার্ড ভুলে গেছেন?': 'Forgot password?',
    'লগইন করুন →': 'Sign In →',
    'অথবা': 'or',
    'Google দিয়ে লগইন করুন': 'Sign in with Google',
    'Google কেবল পূর্বে অনুমোদিত অ্যাকাউন্টের জন্য।': 'Google login is only for pre-approved accounts.',
    'ইমেইলে আবেদন করুন →': 'Apply via email →',
    'অনুমোদনের অপেক্ষায়': 'Waiting for Approval',
    'অনুরোধ বাতিল করুন': 'Cancel Request',

    // Apply page
    'অপারেটর অ্যাকাউন্টের আবেদন': 'Operator Account Application',
    '১. ইমেইলে আবেদন': '1. Email Application',
    '২. যাচাই ও অনুমোদন': '2. Review & Approval',
    '৩. সাবস্ক্রিপশন ও সক্রিয়': '3. Subscribe & Activate',
    'পরিচয় ও প্রতিষ্ঠান': 'Identity & Organization',
    'আইডেন্টিটির ধরন, প্রতিষ্ঠানের তথ্য ও ডকুমেন্ট দিন।': 'Provide identity type, organization info, and verification photo.',
    'যোগাযোগ': 'Contact Details',
    'যাচাই ও অনুমোদনের জন্য যোগাযোগের তথ্য।': 'Your contact details for verification and approval.',
    'এলাকা ও প্রতিনিধি': 'Area & Representative',
    'কাজের এলাকা ও স্থানীয় জনপ্রতিনিধির তথ্য।': 'Your service area and local representative info.',
    'ছবি নির্বাচন করুন': 'Choose Photo',
    'JPG বা PNG · সর্বোচ্চ ২ MB': 'JPG or PNG · Max 2 MB',
    'আবেদন জমা দিন →': 'Submit Application →',
    'আবেদন পৌঁছেছে': 'Application Received',
    'হোমপেজে ফিরুন →': 'Back to Home →',

    // Forgot page
    'নিবন্ধিত ইমেইল দিন — আমরা নিরাপদ রিসেট লিংক পাঠাব।': 'Enter your registered email to receive a secure reset link.',
    'নিবন্ধিত ইমেইল ঠিকানা': 'Registered Email Address',
    'রিসেট লিংক পাঠান →': 'Send Reset Link →',
    'ইমেইল পাঠানো হয়েছে': 'Email Sent',
    'লগইনে ফিরুন →': 'Back to Login →',
    '← লগইন পেজে ফিরে যান': '← Back to Login',
  };

  // Partial HTML overrides for elements with inline highlight <span>
  const HTML_OVERRIDES = {
    heroTitle: {
      bn: 'নির্ভুল ফর্ম পূরণে <span>AI বিশ্লেষণ</span> ও অটোমেশন',
      en: 'Accurate Forms with <span>AI Analysis</span> & Automation',
    },
  };

  const PLACEHOLDERS = {
    searchInput: { bn: 'টুল, টেমপ্লেট বা সনদ গাইড খুঁজুন…', en: 'Search tools, templates, or guides…' },
    email: { bn: 'operator@example.com', en: 'operator@example.com' },
    chairman_name_bn: { bn: 'চেয়ারম্যানের নাম', en: 'Chairman name (Bangla)' },
    chairman_name_en: { bn: 'Name in English', en: 'Name in English' },
    captcha_answer: { bn: 'ছবির হিসাবের উত্তর লিখুন', en: 'Enter answer' },
  };

  const TITLES = {
    '/': {
      bn: 'Repdoc — নির্ভুল ফর্ম পূরণে AI বিশ্লেষণ ও এজেন্টিক অটোমেশন',
      en: 'Repdoc — AI Analysis & Agentic Form Automation',
    },
    '/public/login/': {
      bn: 'লগইন — Repdoc অ্যাকাউন্টে প্রবেশ করুন',
      en: 'Login — Sign in to Repdoc',
    },
    '/Entrepreneur/apply/': {
      bn: 'অপারেটর অ্যাকাউন্টের আবেদন — Repdoc',
      en: 'Operator Application — Repdoc',
    },
    '/public/forgot/': {
      bn: 'পাসওয়ার্ড রিসেট — Repdoc',
      en: 'Password Reset — Repdoc',
    },
  };

  const bnToEnDigits = s => s.replace(/[০-৯]/g, d => String('০১২৩৪৫৬৭৮৯'.indexOf(d)));
  function dynamicEn(core) {
    const m1 = core.match(/^([০-৯0-9]+\+|সব)\s+টেমপ্লেট$/);
    if (m1) return (m1[1] === 'সব' ? 'All' : bnToEnDigits(m1[1])) + ' Templates';
    const m2 = core.match(/^([০-৯0-9]+\+|সব)\s+Word, Excel, PDF ও PSD ফরম।$/);
    if (m2) return (m2[1] === 'সব' ? 'All' : bnToEnDigits(m2[1])) + ' Word, Excel, PDF & PSD forms.';
    return null;
  }

  // Capture original text nodes once so switching EN -> BN is lossless.
  const trackedNodes = [];
  const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
    acceptNode(node) {
      const parent = node.parentElement;
      if (!parent) return NodeFilter.FILTER_REJECT;
      const tag = parent.tagName;
      if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT' || tag === 'TEXTAREA') return NodeFilter.FILTER_REJECT;
      if (parent.closest('.rd-lang')) return NodeFilter.FILTER_REJECT;
      const raw = node.nodeValue.trim();
      if (!raw) return NodeFilter.FILTER_REJECT;
      if (BN_TO_EN[raw] || dynamicEn(raw)) return NodeFilter.FILTER_ACCEPT;
      return NodeFilter.FILTER_REJECT;
    },
  });
  let n;
  while ((n = walker.nextNode())) {
    const leading = n.nodeValue.match(/^\s*/)[0];
    const trailing = n.nodeValue.match(/\s*$/)[0];
    const core = n.nodeValue.trim();
    const en = BN_TO_EN[core] || dynamicEn(core);
    trackedNodes.push({ node: n, bn: leading + core + trailing, en: leading + en + trailing });
  }

  // Hero h1 special handling (preserves blue gradient <span>)
  const heroH1 = document.querySelector('.rd-hero h1');
  if (heroH1 && !HTML_OVERRIDES.heroTitle.bn) {
    HTML_OVERRIDES.heroTitle.bn = heroH1.innerHTML;
  }

  function applyLang(lang) {
    const safeLang = lang === 'en' ? 'en' : 'bn';
    window.REPDOC_LANG = safeLang;
    document.documentElement.setAttribute('lang', safeLang);
    document.documentElement.setAttribute('data-lang', safeLang);
    try { localStorage.setItem(STORAGE_KEY, safeLang); } catch (e) {}

    // Swap exact text nodes
    trackedNodes.forEach(item => {
      item.node.nodeValue = safeLang === 'en' ? item.en : item.bn;
    });

    // Hero h1 HTML
    if (heroH1) heroH1.innerHTML = HTML_OVERRIDES.heroTitle[safeLang];

    // Placeholders
    Object.keys(PLACEHOLDERS).forEach(id => {
      const el = document.getElementById(id);
      if (el) el.setAttribute('placeholder', PLACEHOLDERS[id][safeLang]);
    });

    // Page title
    const path = location.pathname;
    if (TITLES[path]) document.title = TITLES[path][safeLang];

    // Pricing period labels (/ ১ মাস -> / 1 mo, etc.)
    document.querySelectorAll('.rd-plan__price small').forEach(el => {
      if (!el.dataset.bn) el.dataset.bn = el.textContent;
      if (safeLang === 'en') {
        el.textContent = el.dataset.bn
          .replace('১ মাস', '1 mo')
          .replace('৬ মাস', '6 mos')
          .replace('১ বছর', '1 yr');
      } else {
        el.textContent = el.dataset.bn;
      }
    });

    // Pricing numbers in tabular English/Bangla
    document.querySelectorAll('.rd-plan__price').forEach(el => {
      const first = el.firstChild;
      if (!first || first.nodeType !== 3) return;
      if (!el.dataset.bnAmt) el.dataset.bnAmt = first.nodeValue;
      first.nodeValue = safeLang === 'en'
        ? el.dataset.bnAmt.replace('৳৪৯৯', '৳499').replace('৳৮৯৯', '৳899').replace('৳১২৯৯', '৳1,299')
        : el.dataset.bnAmt;
    });

    // Update all switcher pills across desktop topbar & mobile header
    document.querySelectorAll('.rd-lang button[data-set-lang]').forEach(btn => {
      const active = btn.getAttribute('data-set-lang') === safeLang;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });

    // Notify GSAP hero stage & other listeners
    window.dispatchEvent(new CustomEvent('repdoc:langchange', { detail: { lang: safeLang } }));
  }

  // Bind clicks on all switchers
  document.querySelectorAll('.rd-lang button[data-set-lang]').forEach(btn => {
    btn.addEventListener('click', () => applyLang(btn.getAttribute('data-set-lang')));
  });

  // Restore saved preference (defaults to 'bn')
  let initial = 'bn';
  try {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved === 'en' || saved === 'bn') initial = saved;
  } catch (e) {}
  applyLang(initial);
})();
