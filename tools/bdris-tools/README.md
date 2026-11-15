# BDRIS Tools — Birth, Death & Correction Registration Forms

A standalone PHP suite for birth registration applications on the BDRIS portal, a local death registration form, a birth correction application form, and a saved-application report page.

## Features

- Bengali single-page form with a live Bengali/English name preview
- Birth-place address chain preconfigured for Balua Union (Rajshahi → Bogura → Sonatola → Balua)
- Ward 1–9 and village/area selectors; fixed address fields are submitted automatically
- Parent UBRN/DOB fields and verify buttons shown only when the child's DOB is 01/01/2013 or later
- Attachment type detection by date of birth and file upload
- OTP send and verify flow
- Local success page with the full application summary and print/PDF action
- `death.php`: local death registration form with death details, death place, residence address, applicant details, validation, and a generated `DR-...` reference
- `correction.php`: birth registration correction form with current record details, correction type and corrected values, reason, applicant details, and a generated `CR-...` reference
- Dedicated `saved.php` report page for all stored applications (birth, death, correction), filterable by today, custom date range, last 7 days, or last 30 days
- Per-application detail view with type-aware sections and print/PDF action from the report
- No database; state and cookies are stored in a per-session cache directory

## Screenshots

### Child details

![Child details](screenshots/child-details.png)

### Birth-place address: ward and village/area

![Ward and village area selectors](screenshots/address-voter.png)

### Parent information (child DOB 01/01/2013 or later)

![Parent UBRN and DOB visible](screenshots/parents-2013-plus.png)

### Parent information (child DOB before 01/01/2013)

![Parent UBRN and DOB hidden](screenshots/parents-before-2013.png)

## Requirements

- PHP 8.1 or newer
- PHP extensions: `curl`, `mbstring`, `json`, `session`
- A writable cache directory

## Setup

1. Copy `form.php`, `death.php`, `correction.php` and `saved.php` to a web-accessible directory.
2. Create the cache directory next to `form.php`:

   ```sh
   mkdir -p cache/ff
   chmod 700 cache cache/ff
   ```

3. Serve `form.php` directly with PHP-FPM, Apache, Nginx, or the PHP built-in server:

   ```sh
   php -S 127.0.0.1:8099
   ```

4. Open `http://127.0.0.1:8099/form.php`.

The defaults at the top of `form.php` can be changed:

```php
define('FF_UP', 'https://bdris.gov.bd');
define('FF_TTL', 1500);
define('FF_CACHE', __DIR__ . '/cache/');
```

## Deploying record data

`find/data/all_records.json` is generated on the server and is not tracked in Git. The record data ships as `find/data/parts/all_records_part_*.json`, each part under 10 MB so InfinityFree accepts the upload.

After deploying, sign in as an administrator and open `tools/bdris-tools/merge.php`, then click **মার্জ করুন**. The page validates every part and writes `find/data/all_records.json` atomically. `find/data/.htaccess` denies direct web access to both the parts and the merged file.

## Usage

1. Fill in the child's details. The parent UBRN/DOB fields appear only for a child born on or after 01/01/2013.
2. Select a ward (1–9), then choose a village/area.
3. Complete the parent names.
4. Upload the required attachments.
5. Send and verify the mobile OTP.
6. Submit the application.
7. Save or print the local acknowledgement page.
8. Open `saved.php` from the homepage to view stored applications and generate reports for today, a custom date range, the last 7 days, or the last 30 days.

## Death application

1. Open `death.php` from the homepage or the saved-applications page.
2. Enter the deceased's birth registration number and date of birth, solve the BDRIS captcha, and search the live birth record.
3. Enter the death date, cause, death place, and the residence address at the time of death (or tick the same-address option). The office is fixed to Balua Union Parishad, Sonatola, Bogura.
4. Upload at least one image attachment (JPG/PNG, max 2 MB each) and select the attachment type.
5. Enter the applicant's birth registration number and date of birth, or use the applicant search. The applicant name must match the English name on the birth record; relation `OTHERS` works with a valid applicant record.
6. Click `বিআরআইএস যাচাই` to validate against BDRIS, then `OTP পাঠান` and enter the OTP sent to the applicant's phone.
7. After OTP verification, `death.php` submits the application to `bdris.gov.bd/dr/application`. The success acknowledgement stays on the same URL with a success alert and the BDRIS application number; `death.php` extracts the number and the submission deadline and stores them in `cache/apps/` with `kind` set to `death`.

The live flow uses the BDRIS session, CSRF token and captcha. Uploading an attachment rotates the CSRF token; `death.php` reuses the token from the upload response so the original captcha answer remains valid. A real phone number is required to receive the OTP. BDRIS limits OTP sends to five per mobile number; use a fresh number if the cap is reached. Because the success page does not redirect, the application number and deadline are parsed from the acknowledgement HTML rather than from the final URL.

## Correction application

1. Open `correction.php` from the homepage, the death form, or the saved-applications page.
2. Enter the birth registration number and the current record details (name, birth date, gender, parents).
3. Select the correction type and fill the corrected values that apply (name, birth date, parents, gender), then describe the correction and the reason.
4. Enter the applicant's details, relation, phone, email and attachment notes.
5. Accept the declaration and submit. A local reference like `CR-20261114-165107-491` is generated and the record is stored in the same `cache/apps/` store with `kind` set to `correction`.

Correction applications are stored locally only; `correction.php` does not submit to `bdris.gov.bd`.

## Single-word names

BDRIS splits the child's name into first and last parts. For a one-word name, leave the first-name field empty and put the full name in the last-name field. The form joins the parts with a space, so the submitted full name stays exactly the one word.

For a multi-word name, put everything except the last word in the first-name field and the last word in the last-name field. Example: `মোছাঃ সুরাইয়া আকতার` → first part `মোছাঃ সুরাইয়া`, last part `আকতার`.

Father and mother names are entered as a single full name in each language.

## Notes

- The form is preconfigured for Balua Union; the division, district, upazila, union and post office fields are fixed and submitted automatically.
- Ward numbers and voter-area names are stored in `form.php`.
- Every successful submission is stored under `cache/apps/` as `<reference>.json` with the full acknowledgement details. Birth records use the BDRIS application number as the key; death records use a generated `DR-YYYYMMDD-HHMMSS-NNN` reference and correction records use `CR-YYYYMMDD-HHMMSS-NNN`. `cache/apps/index.json` keeps a summary of all stored applications, including `kind` (`birth`, `death` or `correction`), submission time, name, date of birth or death, cause of death, correction type, requested corrected name and date, phone, email and office.
- `saved.php` shows a type badge, uses the death date and cause for death records, the correction type for correction records, and renders type-specific detail sections.
- The cache directory stores session state and upstream cookies. Keep it outside the public web root or deny direct HTTP access to it.
- Serve the form over HTTPS in production.
- This project is not affiliated with BDRIS.
