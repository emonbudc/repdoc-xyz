# VWB আবেদন (Repdoc টুল)

VWB (Vulnerable Women Benefit, আগে VGD) 2027–2029 চক্রের আবেদন এক পাতায় —
সরকারি দুই পাতার (OTP পাতা + আবেদন ফরম) বদলে একটাই ফরম।

- **URL (Repdoc):** `tools/vwb/index.php` — Admin-only (TCB টুলের মতো guard)
- **থিম:** BDRIS নীল (`#0b57d0`), Anek Bangla (স্ক্রিন) + Hind Siliguri (প্রিন্ট) + Inter
- **ঠিকানা:** রাজশাহী > বগুড়া > সোনাতলা > বালুয়া আগে থেকে বসানো;
  ওয়ার্ড বাছলে বালুয়া ইউনিয়নের ২৭ গ্রামের ড্রপডাউন আসে
- **পেমেন্ট:** সবসময় মোবাইল ব্যাংকিং (ধরন লক করা)
- **বয়স:** ২০–৪৯ (সরকারি ফরমের নিয়ম)

## অবস্থা: লাইভ জমা (OTP যাচাই বাকি) + রিবিল্ড ফেজ ১

> **রিবিল্ড (branch `vwb-rebuild`, 2026-12-12) — ফেজ ১ সম্পূর্ণ:**
> ড্রাফট স্টোর + ফি API যোগ হয়েছে। `vwb_applications` টেবিল
> (`src/bootstrap.php` মাইগ্রেশন, স্কিমা `2026-12-12-2`; SQL ডকুমেন্টেশন
> `lib/vwb_applications.sql`), API `lib/vwb_applications.php`
> (meta/list/get/save/delete/check/submission/geo/branches/banks/grants/
> balance), গার্ড এখন admin **অথবা** admin-অনুমোদিত ব্যবহারকারী
> (`lib/vwb_access.php`, `users.vwb_access`)। ফি **৳৫, শুধুমাত্র সরকারি
> জমা নিশ্চিত হলে, একবারই** — submission এন্ডপয়েন্টে একটাই ট্রানজাকশনে
> কাটে (fee_deducted=0 গার্ড + ব্যালেন্স ≥৫ গার্ড + লেজার রো
> `ref='vwb_application:<id>'`)। ড্রাফট সেভ/এডিট/ব্যর্থ জমায় ফি কাটে না।
> NID ছবি, OTP, পাসওয়ার্ড কখনো সংরক্ষণ করা হয় না। পুরনো এক-পাতার ফরম
> (`index.php`) ও `vwb_api.php` ফ্লো অপরিবর্তিত — ফেজ ২-এ `list.php` /
> `view.php` যোগ হবে।

generateOtp + জমা — আসল সার্ভারে যায়। OTP যাচাইয়ের এন্ডপয়েন্ট এখনো
জানা যায়নি (স্টাব, দেখুন নিচে)।

### লাইভ ফ্লো

1. **ধাপ ১** — অপারেটর NID, জন্মতারিখ, নাম, মোবাইল, দোকান নম্বর
   বসিয়ে **OTP পাঠান** চাপেন। পাতা PayStation ক্যাপচা লোড করে
   রিভার্স প্রক্সি দিয়ে (`lib/captcha_relay.php` — লোডার নিজেই
   `window.CAPTCHA_BASE_URL` বদলের রাস্তা রেখেছে), তারপর
   `grecaptcha.execute('homepage')` দিয়ে টোকেন মিন্ট করে (১২ সেকেন্ড
   টাইমআউট; প্রতি ৯০ সেকেন্ডে নবায়ন)। টোকেন না মিললে বাংলায় ভুল
   দেখিয়ে থামে — টোকেন ছাড়া কোনো জমা হয় না। রিলে বডি হুবহু
   ফরওয়ার্ড করে, হোস্টনেম বদলায় না।
2. **`lib/vwb_api.php` → generateOtp** — প্রথমে `GET /vwb/external-user-otp`
   (সেশন তৈরি), তারপর নেটিভ পাতার মতো form-encoded `POST /vwb/generateOtp`
   (Origin/Referer সহ)। ফেরত OTP পাতার HTML লুকানো (redacted) কপি
   `~/workspace/vwb-analysis/analysis/vwb-otp-page-capture.html`-এ
   সংরক্ষিত হয় (VM-এ; লাইভ হোস্টে ব্রাউজার-ডাউনলোড বোতাম দিয়ে নিতে
   হয় — OTP প্যানেলে **OTP পাতার কপি ডাউনলোড করুন** বোতাম)।
3. **ধাপ ১খ** — OTP এন্ট্রি UI খোলে; SMS-এ আসা ৪ সংখ্যার কোড বসিয়ে
   **OTP যাচাই** চাপলে `verifyOtp` ডাকা হয় — বর্তমানে **স্টাব**:
   HTTP 501 + বাংলা "এন্ডপয়েন্ট এখনো জানা যায়নি" ভুল। এন্ডপয়েন্ট
   অনুমান করা হয়নি; সংরক্ষিত OTP পাতা থেকে শিখে তবেই চালু হবে।
4. **ধাপ ২** — যাচাই সফল হলে (এন্ডপয়েন্ট শেখার পর) ধাপ ২ খুলবে;
   সার্ভারের `applicantInformation` দিয়ে প্রি-ফিল হবে বলে ধারণা।
5. **জমা** — বয়স গেট (২০–৪৯) → jQuery Validate → MFS যাচাই →
   `grecaptcha.execute('otp_verification')` → JSON
   `POST /vwb/applicant/vgd/form` (৭০ সেকেন্ড টাইমআউট)।
   `isError: false` হলে সাফল্য প্যানেল + `saveApp`-এ সংরক্ষণ
   (রেফারেন্স `VWB-YYYYMMDD-HHMMSS-NNN`) + সরকারি প্রিন্ট ভিউ
   (`GET /vwb/ExternalUserFormPrintAfterSubmit?nid=&captchaToken=`।

### প্রক্সি পদ্ধতি (BDRIS টুলের মতো)

`tools/bdris-tools/`-এর পদ্ধতি অনুসরণ করে — **কিন্তু relay.php নয়**:
relay.php শুধু ফটো রিলে (QR → ফোনে ছবি আপলোড), BDRIS আপস্ট্রিম প্রক্সি
নয়। আসল পদ্ধতি `src/bdris_client.php` (`bc_curl` ট্রান্সপোর্ট) +
form.php/correction.php-এর পাতা-ভেতর ক্লায়েন্ট:

- প্রতি ব্যবহারকারীর সেশন: `vwb_session` কুকি-টোকেন (guard-এর
  PHP সেশন থেকে আলাদা) → `sessions/jar_<টোকেন>.txt` (কুকি জার)
  + `sessions/state_<টোকেন>.json` (শুধু ফ্লো ফ্ল্যাগ: otp_sent,
  otp_sends, capture_saved, verified, submit_at/ref — **NID/মোবাইল/
  OTP কোড কখনো সংরক্ষণ করা হয় না**)। একই জার generateOtp →
  verify → submit জুড়ে টিকে থাকে (curl COOKIEJAR+COOKIEFILE)।
- পরিবহন: `src/bdris_client.php`-এর `bc_curl` পুনঃব্যবহার
  (`require_once`, শুধু পড়া — বাইরের কোনো ফাইল বদলানো হয়নি)।
  BDRIS-নির্দিষ্ট হেলপার (CSRF স্ক্র্যাপ, bdris Origin) নেওয়া হয়নি;
  VWB-সমতুল্য হেডার (`Origin: https://dwavwb.gov.bd` ইত্যাদি)
  `vwb_api.php`-তে লেখা।
- OTP পাতার ক্যাপচার: সংরক্ষণের আগে আবেদনকারীর মান
  (applicationNid, applicationNumber, shopNumber, applicantNameEn,
  applicationDob — কাঁচা, বাংলা-সংখ্যা ও URL-encoded রূপসহ) মুছে
  ফেলা হয়। ক্যাপচারে OTP কোড থাকে না (OTP আসার আগের পাতা) — তবু
  NID/মোবাইল কখনো লগ/ফাইলে লেখা হয় না।
- OTP পাঠানোয় হার-সীমা: প্রতি মোবাইলে ৫ বার / ঘণ্টা (BDRIS-এর
  ৫-বার ক্যাপের মতো)।
- জমার উত্তর: BDRIS-এর মতো ack-HTML নয়, JSON (`isError`/
  `errorMsg`); সাফল্যে `saveApp` সংরক্ষণ BDRIS-এর `cache/apps/`
  পদ্ধতির মতো (`apps/<ref>.json` + `index.json`, 0600, মালিক-স্ট্যাম্প)।

### পেমেন্ট (২০২৬-১২-০৩ সমাধান)

বিকাশ (id 1, ১১ সংখ্যা), রকেট (id 2, ১১/১২ সংখ্যা), নগদ (id 30,
১১ সংখ্যা) — ফরমে ড্রপডাউন ও সংখ্যার নিয়ম বসানো হয়েছে। লাইভে
সার্ভার `POST /vwb/validateMfsWallet` দিয়ে ওয়ালেট NID-র সঙ্গে
মিলিয়ে যাচাই করে — না মিললে জমা হবে না। প্রক্সি: `lib/vwb_api.php`।

## এখনো যাচাই হয়নি (ঝুঁকি)

- **PayStation `allowedHosts`** — লোডার কোডে অনুমোদিত হোস্ট
  `localhost, 127.0.0.1, dwavwb.gov.bd, dwamcbp.gov.bd,
  dwa-sp-training.net`; `repdoc.xyz` / `tools.repdoc.xyz` তালিকায়
  নেই। 2026-12-10 লাইভে `captcha_not_loaded` দেখা গেছে। রিভার্স
  প্রক্সি (`lib/captcha_relay.php`) বানানো হয়েছে — বডি হুবহু যায়,
  হোস্টনেম বদলানো হয় না। ক্যাপচা সার্ভার বডির hostname দেখে বাতিল
  করলে প্রক্সিতেও টোকেন আসবে না — তখন একমাত্র পথ অনুমোদিত তালিকায়
  ডোমেইন যোগ করা (খসড়া: `~/workspace/vwb-analysis/analysis/vwb-captcha-allowlist-request.md`)।
- **dwavwb.gov.bd-র 403** — কিছু হোস্ট থেকে curl-এ 403 আসে;
  FlyPanel হোস্ট থেকে সার্ভার অনুরোধ নেবে কি না, ডিপ্লয়ের আগে
  জানা যাবে না।
- **OTP verify এন্ডপয়েন্ট** — কোনো স্ট্যাটিক ফাইলে নেই; শুধু
  লাইভ OTP পাতায় দেখা যাবে। প্রথম আসল আবেদনকারীর generateOtp
  চালিয়ে ক্যাপচার করা কপি থেকে এন্ডপয়েন্ট বের করে `verifyOtp`
  চালু করতে হবে। resend/মেয়াদ নিয়মও তখন জানা যাবে (৪ মিনিটের
  দাবি সংবাদমাধ্যমের, অফিশিয়াল নয় — কোডে হার্ড-কোড করা হয়নি)।
- **`nidPhotoData`** — জমায় খালি পাঠানো হয়; আসল মান verify-র
  `applicantInformation` থেকে আসবে বলে ধারণা।
- **গ্রাম/পোস্টাল-কোড ফিল্ড-নাম** — জমার পেলোডে গ্রাম ও পোস্টাল
  কোডের ফিল্ড-নাম লাইভ ফরমের সঙ্গে মেলানো হয়নি; প্রথম জমায়
  যাচাই করতে হবে।

## ফাইল

- `index.php` — স্বয়ংসম্পূর্ণ ফরম (ভূগোল ডেটা এমবেড করা: ৬৪ জেলা /
  ৫০৬ উপজেলা / ৪৭৫১ ইউনিয়ন)
- `lib/guard.php` — Admin-only guard
- `lib/vwb_api.php` — ব্যাকএন্ড প্রক্সি (BDRIS-পদ্ধতি: bc_curl +
  প্রতি-ব্যবহারকারীর কুকি জার ও স্টেট)
- `.htaccess`, `sessions/.htaccess`, `apps/.htaccess` — স্টেট/
  সংরক্ষণ ডিরেক্টরি ও guard.php-র ওয়েব-অ্যাক্সেস বন্ধ

উৎস: `dwavwb.gov.bd/vwb` লাইভ সিস্টেমের অ্যানালাইসিস
(`~/workspace/vwb-analysis/analysis/` দেখুন — বিশেষ করে
`VWB-OTP-VERIFY-MAPPING.md`)।
