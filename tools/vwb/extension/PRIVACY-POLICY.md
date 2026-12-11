# Privacy Policy — Repdoc VWB সহায়ক (Chrome Extension) — DRAFT

> **DRAFT — not yet published.** This text will become the extension's
> privacy policy page (URL to be decided at publishing time, e.g.
> `https://repdoc.xyz/vwb-extension-privacy/`). It must be published
> before the Chrome Web Store submission. Last updated: 2026-12-12.

**সারসংক্ষেপ (বাংলা):** এই এক্সটেনশন আপনার কোনো তথ্য নিজের সার্ভারে
পাঠায় না, সংরক্ষণ করে না, বিক্রি করে না। আবেদনের তথ্য শুধু আপনার
ব্রাউজারের অস্থায়ী মেমোরিতে থাকে যতক্ষণ ফরম পূরণ চলছে; ব্রাউজার
বন্ধ করলে বা কাজ শেষ হলে তা মুছে যায়। OTP ও ক্যাপচা আপনি নিজে দেন —
এক্সটেনশন সেগুলো ছোঁয় না।

## 1. What this extension does

“Repdoc VWB সহায়ক” helps a Repdoc operator fill the Government of
Bangladesh VWB (Vulnerable Women Benefit) application form
(`dwavwb.gov.bd`) from a draft the operator already saved in their
Repdoc account (`tools.repdoc.xyz`). The operator reviews the filled
form, types the applicant's OTP and any captcha themselves, and clicks
the government's own submit button.

## 2. Data the extension handles

- **Application data** (name, NID number, date of birth, address,
  payment details) — read from the operator's Repdoc account
  (same-origin, logged-in session) and held only in
  `chrome.storage.session` (in-memory browser storage) while the
  government form is being filled. It is deleted when the fill
  completes, when the operator cancels, when the tab closes, or when
  the browser restarts — whichever comes first. It is never written
  to `chrome.storage.local` or `chrome.storage.sync`.
- **Government application number** — after a successful government
  submission, the operator confirms the number shown on the
  government print view. The extension forwards that number to the
  Repdoc page so Repdoc can mark the application as submitted and
  deduct the ৳5 fee. The number is stored in the operator's Repdoc
  account as part of their own application record.
- **The extension never handles:** the applicant's OTP, the captcha
  token, passwords, or any NID photo. Those are typed or solved by
  the human operator/applicant on the government page. The extension
  never reads them.

## 3. Data the extension does NOT collect

- No personal data is sent to the extension developer, to Repdoc, or
  to any third party by the extension itself. (The government form
  submission goes from the user's own browser to the government
  server, as it would without the extension.)
- No analytics, no tracking, no advertising identifiers, no cookies
  set by the extension.
- No data is sold, shared, or used for advertising.

## 4. Permissions

The extension requests exactly one permission: **`storage`**
(used only for the in-memory `chrome.storage.session` described
above). It requests no access to browsing history, tabs, clipboard,
camera, microphone, or any other data.

## 5. Data retention

Application data in `chrome.storage.session` is erased automatically
as described in §2. Repdoc account records (applications, submission
status, fee log) are kept under the Repdoc account's own terms and
Repdoc's privacy policy at `https://repdoc.xyz/privacy/`.

## 6. Contact

Questions about this policy: `support@repdoc.xyz`.
Operator of the extension: Repdoc (https://repdoc.xyz/), Bogura,
Bangladesh.
