/**
 * Repdoc VWB সহায়ক — government field map (Phase 3, plan §7).
 *
 * Source: the saved LIVE government form
 * (~/workspace/vwb-analysis/web/vgd-form.html, 2026-12-03, 82 fields)
 * + VWB-VGD-FORM-ANALYSIS.md. Every selector / name / option value below
 * was read from that saved HTML — nothing is invented.
 *
 * `api` = the field name the Repdoc API returns (tools/vwb `get` action,
 * Repdoc-form naming). `govt` = how the field is found on dwavwb.gov.bd.
 * `kind` tells content-govt.js how to fill it.
 *
 * OPEN QUESTIONS (Phase 4 live test — see NOTES at the bottom):
 *   1. The success modal (#submitModal) contains NO application number.
 *      The number must come from the print view or the operator.
 *   2. `nidPhotoData` has no input on this form — it comes from the OTP
 *      session in the normal flow. The direct-apply flow has no OTP
 *      session; whether the server accepts a submission without it is
 *      unknown until the live test.
 *   3. Present-address geo lives in HIDDEN inputs; the visible "Back"
 *      selects mirror them. Whether the page's JS overwrites the hidden
 *      inputs from the visible selects is unverified.
 *   4. MFS provider / bank / branch selects start EMPTY and are filled
 *      by the page's own JS — the fill must wait for the options.
 */
(function () {
    'use strict';

    window.VwbGovtFieldMap = {
        formUrl: 'https://dwavwb.gov.bd/vwb/applicant/vgd/form',
        formSelector: '#formApplicant',
        submitButtonSelector: '#btnSave',
        successModalSelector: '#submitModal',
        successText: 'আপনার তথ্য সংরক্ষণ প্রক্রিয়া সম্পন্ন হয়েছে',

        fields: [
            // Identity — all hidden on the govt form (OTP session normally
            // pre-fills them). The extension sets the hidden inputs; the
            // floating panel shows the masked NID so the operator can verify.
            { api: 'applicationNid', kind: 'nid-split', govt: '#tbIdentificationNumber', govt10: '#tbIdentificationNumber10', govt17: '#tbIdentificationNumber17', note: 'Full NID → identificationNumber; 10-digit → identificationNumber10, 17-digit → identificationNumber17. Split rule: verify in live test.' },
            { api: 'applicationDob', kind: 'hidden', govt: '#tbDob', note: 'yyyy-mm-dd.' },
            { api: 'applicantNameEn', kind: 'hidden', govt: '#tbApplicantNameEng' },
            { api: 'applicantNameBan', kind: 'text', govt: '#tbApplicantNameBan' },
            { api: 'fatherName', kind: 'text', govt: '#tbFatherName' },
            { api: 'motherName', kind: 'text', govt: '#tbMotherName' },
            { api: 'parentsName', kind: 'text', govt: '#tbParentsName', also: '#tbParentsNameHidden', note: 'Set the hidden mirror too; verify in live test.' },
            { api: 'guardianType', kind: 'radio', govt: 'guardianType', note: '1 = স্বামী, 2 = অভিভাবক (verified option values).' },
            { api: 'applicationNumber', kind: 'hidden-by-name', govt: 'mobileNumber', alsoName: 'shopMobileNo', note: 'Two hidden inputs share id tbMobileNumber — select by NAME, set both.' },
            { api: 'religion', kind: 'select', govt: '#ddReligion', note: 'Values 1–5 (verified).' },
            { api: 'maritalStatus', kind: 'select', govt: '#ddMaritalStatus', note: 'Values 1–5 (verified).' },

            // Present address — geo lives in HIDDEN inputs; the visible
            // "Back" selects mirror them (no name attribute).
            { api: 'divisionIdPresent', kind: 'hidden', govt: '#ddDivisionPresent' },
            { api: 'districtIdPresent', kind: 'hidden', govt: '#ddDistrictPresent', also: '#ddDistrictBackPresent', note: 'Also set the visible Back select when its options contain the value. Verify in live test whether page JS overwrites hidden from visible.' },
            { api: 'upazilaIdPresent', kind: 'hidden', govt: '#ddUpazilaPresent', also: '#ddUpazilaBackPresent' },
            { api: 'unionIdPresent', kind: 'hidden', govt: '#ddUnionPresent', also: '#ddUnionBackPresent' },
            { api: 'ddWardPresent', kind: 'select', govt: '#ddWardPresent', note: 'Govt name is wardIdPresent; values 1–9 (verified).' },
            { api: 'ddVillagePresent', kind: 'text', govt: '#tbVillagePresent', note: 'Govt name is villagePresent.' },
            { api: 'tbPresentPostalCode', kind: 'text', govt: '#tbPresentPostalCode', note: 'Govt name is presentPostalCode.' },
            { api: 'tbPresentAddress', kind: 'textarea', govt: '#tbPresentAddress', note: 'Govt name is presentAddress.' },
            { api: 'sameAsPresent', kind: 'checkbox', govt: '#sameAsPresent', note: 'No name attribute. Permanent fields are still set explicitly by the extension, so the copy behaviour does not matter.' },

            // Permanent address — visible cascading selects (set in order,
            // waiting for child options after each parent change).
            { api: 'divisionId', kind: 'cascade', govt: '#ddDivision', chain: ['#ddDivision', '#ddDistrict', '#ddUpazila', '#ddUnion'] },
            { api: 'districtId', kind: 'cascade-part', govt: '#ddDistrict' },
            { api: 'upazilaId', kind: 'cascade-part', govt: '#ddUpazila' },
            { api: 'unionId', kind: 'cascade-part', govt: '#ddUnion' },
            { api: 'ddWard', kind: 'select', govt: '#ddWard', also: '#ddWardInput', note: 'Govt name is wardId; values 1–9. Also set hidden #ddWardInput; verify.' },
            { api: 'ddVillage', kind: 'text', govt: '#tbVillage', note: 'Govt name is village.' },
            { api: 'tbPermanentPostalCode', kind: 'text', govt: '#tbPermanentPostalCode', note: 'Govt name is permanentPostalCode.' },
            { api: 'tbPermanentAddress', kind: 'textarea', govt: '#tbPermanentAddress', note: 'Govt name is permanentAddress.' },

            // Socio-economic.
            { api: 'familyMember', kind: 'select', govt: '#ddFamilymember', note: 'Values 1–15 (verified).' },
            { api: 'familyOccupation', kind: 'select', govt: '#ddFamilyOccuption', note: 'Values 1/2/12/3–11 (verified).' },
            { api: 'homeWallType', kind: 'select', govt: '#ddHomeWallType', note: 'Values 1/2/6/3/4/5/7 (verified).' },
            { api: 'landSize', kind: 'select', govt: '#ddLandSize', note: 'Values 1–3 (verified).' },

            // The 12 yes/no questions — radio values are '1' / '0' (verified).
            { api: 'isAnyGovsubsidy', kind: 'radio', govt: 'isAnyGovsubsidy' },
            { api: 'permanentIncome', kind: 'radio', govt: 'permanentIncome' },
            { api: 'hasToilet', kind: 'radio', govt: 'hasToilet' },
            { api: 'hasElectricityInVill', kind: 'radio', govt: 'hasElectricityInVill' },
            { api: 'hasElectricity', kind: 'radio', govt: 'hasElectricity' },
            { api: 'hasFan', kind: 'radio', govt: 'hasFan' },
            { api: 'hasTubewell', kind: 'radio', govt: 'hasTubewell' },
            { api: 'childGoToSchool', kind: 'radio', govt: 'childGoToSchool' },
            { api: 'hasUnmarriedGirl', kind: 'radio', govt: 'hasUnmarriedGirl' },
            { api: 'hasAbnormalChild', kind: 'radio', govt: 'hasAbnormalChild' },
            { api: 'hasAcidSurvivor', kind: 'radio', govt: 'hasAcidSurvivor' },
            { api: 'isMigrantWoman', kind: 'radio', govt: 'isMigrantWoman' },

            // Payment — provider/bank/branch selects start EMPTY and are
            // filled by the page's own JS; the fill waits for the options.
            { api: 'paymentTypeId', kind: 'select', govt: '#ddApplicantPaymentType', note: 'Values 1 = ব্যাংকিং, 2 = মোবাইল ব্যাংকিং (verified).' },
            { api: 'mobileBankingProviderId', kind: 'dynamic-select', govt: '#ddApplicantMbp', note: 'Starts empty; wait for the option (values 1 = বিকাশ, 2 = রকেট, 30 = নগদ).' },
            { api: 'bankId', kind: 'dynamic-select', govt: '#ddApplicantBank', note: 'Starts empty; wait for the option.' },
            { api: 'branchId', kind: 'dynamic-select', govt: '#ddApplicantBranch', note: 'Starts empty; depends on bank + district; wait for the option.' },
            { api: 'accountNo', kind: 'text', govt: '#accountNo' },
            { api: 'applicantAccountName', kind: 'text', govt: '#applicantAccountName', note: 'Govt field NAME is accountName (Repdoc name differs).' },

            // Consents.
            { api: 'guarantee', kind: 'checkbox', govt: '#guarantee' },
            { api: 'agreement', kind: 'checkbox', govt: '#agreement' },

            // No govt counterpart — Repdoc-side gate only (OTP-page consent).
            { api: 'declarationAccepted', kind: 'none', note: 'No such field on the govt form. Used only as the Repdoc completeness gate before direct-apply.' },
        ],

        doNotTouch: [
            { selector: '#age', reason: 'Computed from DOB by the page; never set by hand.' },
            { selector: '#currentDate', reason: 'Page-managed hidden field.' },
            { selector: '[name="applicationEntryType"]', reason: 'Page-managed hidden field.' },
            { selector: '#isAdmin', reason: 'Page-managed hidden field.' },
            { selector: '#recaptchaResponse', reason: 'Captcha token — the page mints and renews it. The extension never reads or writes it.' },
            { selector: '#btnSave', reason: 'Submit button — the OPERATOR clicks it (v1). The extension never clicks submit.' },
        ],

        notes: [
            'SUCCESS HAS NO APPLICATION NUMBER: the #submitModal shows only “অভিনন্দন!” + “আপনার তথ্য সংরক্ষণ প্রক্রিয়া সম্পন্ন হয়েছে।” + a print button. The govt_application_no must come from the print view (getApplicantInfoPdfView → /vwb/ExternalUserFormPrintAfterSubmit?nid=&captchaToken=) or the operator types it. v1 asks the operator to confirm it in the panel before the fee is deducted.',
            'NID PHOTO: the submit payload includes nidPhotoData from the OTP session; this form has no photo input. Whether the server accepts a direct-apply submission without it is a Phase 4 live-test question. The extension never fabricates a photo.',
            'PRESENT GEO: hidden inputs + visible Back selects. The fill sets both; the live test confirms which one the page trusts.',
            'DYNAMIC SELECTS: provider/bank/branch start empty. The fill waits up to 10s per select for the wanted option, then reports unfilled fields instead of guessing.',
        ],
    };
})();
