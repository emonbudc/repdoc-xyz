/* ═══════════════════════════════════════════════════════════════
   Repdoc Hero Film — master timeline, world layout & copy
   One source of truth shared by the composition and the homepage
   embed (status pill, frame nav, progress bar).
   ═══════════════════════════════════════════════════════════════ */

export const FPS = 30;
export const DURATION = 570; // 19s seamless loop

export const DESKTOP = { width: 1280, height: 800 } as const;
export const MOBILE = { width: 900, height: 810 } as const;

export type Lang = 'bn' | 'en';
export type Variant = 'desktop' | 'mobile';
export type FilmProps = { lang: Lang; variant: Variant };

/** Chapter boundaries (frames). Index matches the 5 existing frame-nav pills. */
export const CHAPTERS = [0, 130, 190, 280, 380] as const;
/** Still frames used as a storyboard when the visitor prefers reduced motion. */
export const STORYBOARD = [72, 176, 268, 334, 520] as const;

export const chapterAt = (frame: number): number => {
  let idx = 0;
  for (let i = 0; i < CHAPTERS.length; i++) if (frame >= CHAPTERS[i]) idx = i;
  return idx;
};

/* ── Beat sheet (frames) ─────────────────────────────────────── */
export const T = {
  // 1 · Scan (two documents)
  introEnd: 18,
  cornersLock: 10,
  nidBeam: [24, 74] as const,
  nidOcr: [30, 40, 50, 60] as const,
  flash1: 74,
  swap: [82, 102] as const,
  bdrisBeam: [96, 118] as const,
  bdrisOcr: [100, 107, 114] as const,
  flash2: 120,
  // 2 · Draft transfer
  streams: [134, 176] as const,
  aiOpen: [164, 192] as const,
  // 3 · AI analysis + mismatch
  rows: [198, 212, 226, 240] as const,
  ring: [198, 252] as const,
  diffFocus: 250,
  // 4 · Compare, select, fill click
  optionsIn: [280, 302] as const,
  cursorIn: 298,
  pickClick: 326,
  fillClick: 368,
  // 5 · Autofill
  optionsOut: [380, 398] as const,
  fields: [400, 416, 432, 448, 464] as const,
  done: 482,
  // 6 · Resolve + loop
  sweep: [492, 532] as const,
  toast: [500, 556] as const,
  loopBloom: 548,
} as const;

/* ── World layout (virtual 1280×800 stage, z in px toward camera) ── */
export const L = {
  phone: { x: 78, y: 140, w: 272, h: 560, z: 120 },
  ocr: { x: 362, y: 112, w: 312, h: 486, z: 210 },
  browser: { x: 300, y: 84, w: 930, h: 630, z: 0 },
  ai: { x: 636, y: 150, w: 548, h: 470, z: 74 },
  options: { x: 636, y: 150, w: 548, h: 470, z: 96 },
} as const;

/* Cursor targets inside the options panel (panel-local → world). */
export const OPT = {
  pad: 24,
  cardTop: 92,
  cardH: 250,
  gap: 16,
  footH: 50,
} as const;
const cardW = (L.options.w - OPT.pad * 2 - OPT.gap) / 2;
export const OPT_CARD_W = cardW;
export const TARGET = {
  nidCard: { x: L.options.x + OPT.pad + cardW * 0.62, y: L.options.y + OPT.cardTop + OPT.cardH * 0.56 },
  fillBtn: {
    x: L.options.x + L.options.w - OPT.pad - 92,
    y: L.options.y + L.options.h - OPT.pad - OPT.footH / 2,
  },
} as const;

/* ── Copy (bn / en) ──────────────────────────────────────────── */
export const COPY = {
  bn: {
    chapters: [
      ['০১', 'ডকুমেন্ট স্ক্যান', 'ক্যামেরায় NID ও জন্ম সনদ · AI OCR'],
      ['০২', 'খসড়া প্রেরণ', 'আহরিত তথ্য নিরাপদে ওয়েব অ্যাপে'],
      ['০৩', 'অমিল শনাক্ত', 'AI বিশ্লেষণে বানানের পার্থক্য'],
      ['০৪', 'নির্বাচন ও ফিল', 'সঠিক উৎস বাছাই · এক ক্লিকে ফিল'],
      ['০৫', 'সম্পন্ন', 'যাচাইকৃত ফর্ম জমার জন্য প্রস্তুত'],
    ],
    scan: 'স্ক্যান',
    aiOcr: 'AI OCR',
    captured: 'ক্যাপচার ✓',
    sent: 'পাঠানো ✓',
    ocrTitle: 'OCR এক্সট্রাকশন',
    ocrLive: 'লাইভ',
    nidGroup: 'জাতীয় পরিচয়পত্র',
    bdrisGroup: 'জন্ম নিবন্ধন সনদ',
    fieldName: 'নাম',
    fieldNameEn: 'Name',
    fieldFather: 'পিতা',
    fieldDob: 'জন্ম তারিখ',
    fieldAddr: 'ঠিকানা',
    formTitle: 'আবেদন ফর্ম',
    scanning: 'স্ক্যানিং...',
    draftIn: 'খসড়া প্রাপ্ত',
    filling: 'ফিল হচ্ছে...',
    ready: 'প্রস্তুত ✓',
    formLabels: ['নাম (বাংলা)', 'Name (EN)', 'জন্মতারিখ', 'পিতার নাম', 'ঠিকানা'],
    sync: 'Android সিঙ্ক',
    del24: '২৪ঘ. ডিলিট',
    aiTitle: 'AI বিশ্লেষণ',
    aiSub: 'NID ↔ জন্ম সনদ · ৪টি ফিল্ড তুলনা',
    colNid: 'NID',
    colBdris: 'জন্ম সনদ',
    match: 'মিল',
    mismatch: 'অমিল',
    analysing: 'বিশ্লেষণ চলছে',
    found2: '২টি অমিল পাওয়া গেছে',
    diffFlag: 'অমিল শনাক্ত',
    confidence: 'নির্ভরতা',
    pickTitle: 'সঠিকটি বাছুন',
    pickSub: 'কোন উৎসের বানান ফর্মে যাবে?',
    suggested: 'প্রস্তাবিত',
    differs: 'ভিন্ন',
    selected: 'নির্বাচিত',
    note: 'AI পরামর্শ: NID অনুযায়ী',
    fillBtn: 'ফিল করুন →',
    toastA: '৫/৫ ফিল্ড যাচাইকৃত',
    toastB: 'অমিল সমাধান · জমার জন্য প্রস্তুত',
    ext: 'Repdoc এক্সটেনশন',
  },
  en: {
    chapters: [
      ['01', 'Document scan', 'NID & birth certificate · AI OCR'],
      ['02', 'Draft transfer', 'Extracted data synced to the web app'],
      ['03', 'Mismatch detected', 'AI flags spelling differences'],
      ['04', 'Pick & fill', 'Choose the source · one-click fill'],
      ['05', 'Done', 'Verified form, ready to submit'],
    ],
    scan: 'Scan',
    aiOcr: 'AI OCR',
    captured: 'Captured ✓',
    sent: 'Sent ✓',
    ocrTitle: 'OCR extraction',
    ocrLive: 'Live',
    nidGroup: 'National ID card',
    bdrisGroup: 'Birth registration',
    fieldName: 'Name (BN)',
    fieldNameEn: 'Name',
    fieldFather: 'Father',
    fieldDob: 'Date of birth',
    fieldAddr: 'Address',
    formTitle: 'Application form',
    scanning: 'Scanning...',
    draftIn: 'Draft received',
    filling: 'Filling...',
    ready: 'Ready ✓',
    formLabels: ['Name (BN)', 'Name (EN)', 'Date of birth', "Father's name", 'Address'],
    sync: 'Android sync',
    del24: '24h delete',
    aiTitle: 'AI Analysis',
    aiSub: 'NID ↔ Birth cert · 4 fields compared',
    colNid: 'NID',
    colBdris: 'Birth cert',
    match: 'Match',
    mismatch: 'Mismatch',
    analysing: 'Analysing',
    found2: '2 mismatches found',
    diffFlag: 'Mismatch flagged',
    confidence: 'Confidence',
    pickTitle: 'Choose the correct one',
    pickSub: 'Which spelling goes into the form?',
    suggested: 'Suggested',
    differs: 'Differs',
    selected: 'Selected',
    note: 'AI tip: follow the NID',
    fillBtn: 'Auto-Fill →',
    toastA: '5/5 fields verified',
    toastB: 'Mismatch resolved · ready to submit',
    ext: 'Repdoc extension',
  },
} as const;

export type Copy = (typeof COPY)['bn'] | (typeof COPY)['en'];

/* ── Sample record (fictional) ───────────────────────────────── */
export const DATA = {
  nid: {
    nameBn: ['রা', 'শে', 'দ ইসলাম'] as const, // middle grapheme is the diff
    nameEn: ['Ra', 'sh', 'ed Islam'] as const,
    father: 'করিম উদ্দিন',
    dob: '12-04-1998',
    no: '872 451 3906',
  },
  bdris: {
    nameBn: ['রা', 'সে', 'দ ইসলাম'] as const,
    nameEn: ['Ra', 's', 'ed Islam'] as const,
    father: 'করিম উদ্দিন',
    dob: '12-04-1998',
    addr: 'বালুয়া, সোনাতলা, বগুড়া',
  },
  form: ['মোঃ রাশেদ ইসলাম', 'Md Rashed Islam', '12-04-1998', 'মোঃ করিম উদ্দিন', 'বালুয়া, সোনাতলা, বগুড়া'],
} as const;

const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
export const num = (n: number | string, lang: Lang): string =>
  lang === 'bn' ? String(n).replace(/[0-9]/g, (d) => BN_DIGITS[Number(d)]) : String(n);

/* ── Brand palette (mirrors src/assets/v4/css/tokens-v4.css) ── */
export const C = {
  bg: '#f2f6fc',
  ink: '#0f172a',
  body: '#334155',
  muted: '#52637a',
  faint: '#64748b',
  line: '#dbe5f4',
  line2: '#e9f0fa',
  primary: '#0a66ff',
  primaryDark: '#004ecc',
  cyan: '#0284c7',
  sky: '#38bdf8',
  tint: 'rgba(10,102,255,0.10)',
  tint2: '#e8f1ff',
  success: '#047857',
  successIcon: '#16a34a',
  successBg: 'rgba(22,163,74,0.10)',
  warning: '#9a4406',
  warningBg: 'rgba(245,158,11,0.14)',
  amber: '#f59e0b',
  danger: '#b42318',
  dangerBg: 'rgba(220,38,38,0.09)',
  red: '#dc2626',
} as const;

export const FONT =
  'var(--rd-font, -apple-system, BlinkMacSystemFont, "SF Pro Display", "Kohinoor Bangla", "Hind Siliguri", "Anek Bangla", "Noto Sans Bengali", "Inter", "Segoe UI", system-ui, sans-serif)';
export const MONO = 'var(--rd-mono, ui-monospace, "SF Mono", "JetBrains Mono", Menlo, monospace)';
