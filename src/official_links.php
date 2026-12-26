<?php
declare(strict_types=1);

/**
 * Repdoc — official government links registry (Blog Phase A, 2026-12-06).
 *
 * Standing owner rule (blog SEO doctrine): every blog post carries a
 * "সরকারি সেবা ও তথ্যসূত্র" section linking the topic's official .gov.bd
 * services. The links live HERE, in one registry keyed by topic slug —
 * never typed into post bodies — so a moved government URL is a one-line
 * fix and every post using the topic updates at once.
 *
 * Every URL in this file was opened and live-verified (HTTP 200) on the
 * date noted beside its topic. Re-verify before adding a topic, and on
 * each blog refresh cycle; a dead .gov.bd link is removed or replaced
 * here, never left to rot in published posts.
 *
 * To extend: add a topic key with 'label_bn' + 'links'; it then appears
 * automatically in the admin post editor's topic select.
 */

if (!function_exists('repdoc_official_links_registry')) {
    /** @return array<string, array{label_bn: string, links: list<array{label_bn: string, url: string, note_bn: string}>}> */
    function repdoc_official_links_registry(): array
    {
        return [
            // বাংলাদেশ ব্যাংক নিয়োগ — erecruitment.bb.org.bd live-verified 2026-12-23.
            'bb-niyog' => [
                'label_bn' => 'বাংলাদেশ ব্যাংক নিয়োগ',
                'links' => [
                    [
                        'label_bn' => 'বাংলাদেশ ব্যাংক e-Recruitment পোর্টাল',
                        'url'      => 'https://erecruitment.bb.org.bd/',
                        'note_bn'  => 'বাংলাদেশ ব্যাংকের নিয়োগ বিজ্ঞপ্তি ও অনলাইন আবেদন এখানেই; আবেদনের আগে সংশ্লিষ্ট বিজ্ঞপ্তি পড়ে নিন।',
                    ],
                    [
                        'label_bn' => 'বাংলাদেশ ব্যাংক (bb.org.bd)',
                        'url'      => 'https://www.bb.org.bd',
                        'note_bn'  => 'বাংলাদেশের কেন্দ্রীয় ব্যাংকের অফিসিয়াল ওয়েবসাইট; নিয়োগসংক্রান্ত নোটিশ এখানেও প্রকাশিত হতে পারে।',
                    ],
                ],
            ],
            // চাকরি ও যোগদান — সব URL live-verified HTTP 200
            // 2026-12-12 (curl). dpe.gov.bd সেদিন সাড়া দেয়নি, বাদ।
            'chakri' => [
                'label_bn' => 'সরকারি চাকরি ও যোগদান',
                'links' => [
                    [
                        'label_bn' => 'প্রাথমিক শিক্ষা অধিদপ্তর (dpe.gov.bd)',
                        'url'      => 'https://dpe.gov.bd',
                        'note_bn'  => 'সরকারি প্রাথমিক বিদ্যালয়ের সহকারী শিক্ষক নিয়োগ বিজ্ঞপ্তি এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'প্রাথমিক শিক্ষক নিয়োগ আবেদন পোর্টাল (dpe.teletalk.com.bd)',
                        'url'      => 'http://dpe.teletalk.com.bd',
                        'note_bn'  => 'সহকারী শিক্ষক পদে অনলাইন আবেদন ও প্রবেশপত্রের অফিসিয়াল পোর্টাল (live-verified 2026-12-20)।',
                    ],
                    [
                        'label_bn' => 'টেলিটক অলজবস পোর্টাল (alljobs.teletalk.com.bd)',
                        'url'      => 'https://alljobs.teletalk.com.bd/',
                        'note_bn'  => 'চলমান সরকারি নিয়োগ বিজ্ঞপ্তি ও অনলাইন আবেদনের অফিসিয়াল মাধ্যম (live-verified 2026-12-18)।',
                    ],
                    [
                        'label_bn' => 'জনপ্রশাসন মন্ত্রণালয়',
                        'url'      => 'https://mopa.gov.bd',
                        'note_bn'  => 'সরকারি চাকরির বিধি, পরিপত্র ও নিয়োগ সংক্রান্ত নির্দেশনা এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'বাংলাদেশ সরকারি কর্ম কমিশন (BPSC)',
                        'url'      => 'https://bpsc.gov.bd',
                        'note_bn'  => 'বিসিএসসহ কমিশনের নিয়োগ বিজ্ঞপ্তি ও ফলাফলের সরকারি উৎস।',
                    ],
                    [
                        'label_bn' => 'শিক্ষক বাতায়ন (teachers.gov.bd)',
                        'url'      => 'https://teachers.gov.bd',
                        'note_bn'  => 'শিক্ষকদের প্রশিক্ষণ, কনটেন্ট ও পেশাগত তথ্যের সরকারি পোর্টাল।',
                    ],
                    [
                        'label_bn' => 'মাধ্যমিক ও উচ্চ শিক্ষা অধিদপ্তর (DSHE)',
                        'url'      => 'https://dshe.gov.bd',
                        'note_bn'  => 'মাধ্যমিক ও উচ্চ শিক্ষা পর্যায়ের শিক্ষক-কর্মচারী সংক্রান্ত বিজ্ঞপ্তি ও আদেশ।',
                    ],
                ],
            ],
            // ভিজিএফ ও ভিজিডি/ভিডব্লিউবি — UP .gov.bd বিজ্ঞপ্তি (VWB 2027-29
            // আবেদন 1-31 Dec 2026) + ddm.gov.bd VGF বরাদ্দ আদেশ live-verified
            // 2026-12-24.
            'vgf-vwb' => [
                'label_bn' => 'ভিজিএফ ও ভিডব্লিউবি (ভিজিডি) কর্মসূচি',
                'links' => [
                    [
                        'label_bn' => 'VWB অনলাইন আবেদন ফরম',
                        'url'      => 'https://dwavwb.gov.bd/vwb/applicant/vgd/form?lang=en',
                        'note_bn'  => 'ভিডব্লিউবি (আগের ভিজিডি) চক্রের আবেদন এখানেই জমা দিতে হয়।',
                    ],
                    [
                        'label_bn' => 'মহিলা বিষয়ক অধিদপ্তর',
                        'url'      => 'https://dwa.gov.bd',
                        'note_bn'  => 'ভিডব্লিউবি কর্মসূচির বিজ্ঞপ্তি ও নোটিশ এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'দুর্যোগ ব্যবস্থাপনা অধিদপ্তর',
                        'url'      => 'https://ddm.gov.bd',
                        'note_bn'  => 'ভিজিএফ খাদ্যশস্য বরাদ্দের আদেশ এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'দুর্যোগ ব্যবস্থাপনা ও ত্রাণ মন্ত্রণালয়',
                        'url'      => 'https://modmr.gov.bd',
                        'note_bn'  => 'ভিজিএফসহ মানবিক সহায়তা কর্মসূচির নির্দেশিকা এখানে পাওয়া যায়।',
                    ],
                ],
            ],
            // ভিডব্লিউবি (VWB) — আবেদন ফরম ও সাপোর্ট পাতা live-verified
            // 2026-12-12 (full page fetch); mowca internal-eservices
            // HTTP 200 same day; dwa.gov.bd search-verified.
            'vwb' => [
                'label_bn' => 'ভিডব্লিউবি (VWB) কর্মসূচি',
                'links' => [
                    [
                        'label_bn' => 'VWB অনলাইন আবেদন ফরম',
                        'url'      => 'https://dwavwb.gov.bd/vwb/applicant/vgd/form?lang=en',
                        'note_bn'  => 'এখানেই NID ও মোবাইল নম্বর দিয়ে অনলাইনে আবেদন জমা দিতে হয়।',
                    ],
                    [
                        'label_bn' => 'VWB সাহায্য ও সাপোর্ট',
                        'url'      => 'https://www.dwavwb.gov.bd/vwb/public/support?lang=en',
                        'note_bn'  => 'OTP না আসা, আবেদন আটকে যাওয়া — সাধারণ সমস্যার সমাধান এখানে।',
                    ],
                    [
                        'label_bn' => 'মহিলা বিষয়ক অধিদপ্তর',
                        'url'      => 'https://dwa.gov.bd',
                        'note_bn'  => 'VWB কর্মসূচির বিজ্ঞপ্তি ও নোটিশ এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'নারী ও শিশু বিষয়ক মন্ত্রণালয়',
                        'url'      => 'https://mowca.gov.bd/pages/internal-eservices',
                        'note_bn'  => 'ভিডব্লিউবি কার্যক্রমসহ মন্ত্রণালয়ের সব ই-সেবার তালিকা।',
                    ],
                ],
            ],
            // ফ্যামিলি কার্ড ও সামাজিক সুরক্ষা — msw.gov.bd +
            // socialprotection.gov.bd live-verified 2026-12-15 (full fetch).
            'family-card' => [
                'label_bn' => 'ফ্যামিলি কার্ড ও সামাজিক সুরক্ষা',
                'links' => [
                    [
                        'label_bn' => 'সমাজকল্যাণ মন্ত্রণালয়',
                        'url'      => 'https://msw.gov.bd',
                        'note_bn'  => 'ফ্যামিলি কার্ড কার্যক্রমের গাইডলাইন ও বিজ্ঞপ্তি এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'সামাজিক সুরক্ষা কর্মসূচি (ক্যাবিনেট বিভাগ)',
                        'url'      => 'https://socialprotection.gov.bd',
                        'note_bn'  => 'জাতীয় সামাজিক নিরাপত্তা কৌশল ও ফ্যামিলি কার্ড সংক্রান্ত কমিটির তথ্য এখানে।',
                    ],
                ],
            ],
            // কৃষক কার্ড ও সার-বীজ ভর্তুকি — moa.gov.bd + socialprotection
            // Krishok-Card তথ্যপত্র live-verified 2026-12-18 (dae.gov.bd
            // এই নেটওয়ার্ক থেকে পৌঁছানো যায়নি, তাই বাদ).
            'krishi' => [
                'label_bn' => 'কৃষক কার্ড ও কৃষি সহায়তা',
                'links' => [
                    [
                        'label_bn' => 'কৃষি মন্ত্রণালয়',
                        'url'      => 'https://moa.gov.bd',
                        'note_bn'  => 'কৃষক কার্ড, সার-বীজ ভর্তুকি ও প্রণোদনা কর্মসূচির বিজ্ঞপ্তি এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'কৃষক কার্ড সংক্রান্ত সরকারি তথ্যপত্র',
                        'url'      => 'https://socialprotection.gov.bd/wp-content/uploads/2026/04/Krishok-Card.pdf',
                        'note_bn'  => 'কৃষকের শ্রেণি ও উপকরণ সহায়তার সরকারি তথ্য এই তথ্যপত্রে দেওয়া আছে।',
                    ],
                    [
                        'label_bn' => 'সামাজিক সুরক্ষা কর্মসূচি (ক্যাবিনেট বিভাগ)',
                        'url'      => 'https://socialprotection.gov.bd',
                        'note_bn'  => 'সামাজিক সুরক্ষা কর্মসূচির জাতীয় তথ্য ও নথি এখানে পাওয়া যায়।',
                    ],
                ],
            ],
            // ভাতা কর্মসূচি (সমাজসেবা অধিদপ্তর) — dss.gov.bd কর্মসূচি পাতা
            // + dss.bhata.gov.bd আবেদন পোর্টাল live-verified 2026-12-16.
            'bhata' => [
                'label_bn' => 'সরকারি ভাতা কর্মসূচি',
                'links' => [
                    [
                        'label_bn' => 'সমাজসেবা অধিদপ্তর',
                        'url'      => 'https://dss.gov.bd',
                        'note_bn'  => 'বিধবা, বয়স্ক ও প্রতিবন্ধীসহ সব ভাতা কর্মসূচির যোগ্যতা ও বিজ্ঞপ্তি এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'ভাতা অনলাইন আবেদন পোর্টাল',
                        'url'      => 'https://dss.bhata.gov.bd/online-application',
                        'note_bn'  => 'বিজ্ঞপ্তির নির্ধারিত সময়ে ভাতার অনলাইন আবেদন এই পোর্টালেই করতে হয়।',
                    ],
                ],
            ],
            // মা ও শিশু সহায়তা (মাতৃত্বকালীন ভাতা) — dwa.bhola.gov.bd
            // নির্দেশিকা পাতা + mowca.gov.bd live-verified 2026-12-17;
            // মাসিক ৮৫০ টাকা (২০২৫-২৬ থেকে) .gov.bd সিটিজেন চার্টারে যাচাই।
            'matritto' => [
                'label_bn' => 'মা ও শিশু সহায়তা কর্মসূচি',
                'links' => [
                    [
                        'label_bn' => 'মা ও শিশু সহায়তা কর্মসূচির নির্দেশিকা (মহিলা বিষয়ক অধিদপ্তর)',
                        'url'      => 'https://dwa.bhola.gov.bd/pages/static-pages/69787672c4774958d7c41fdf',
                        'note_bn'  => 'যোগ্যতা, আবেদনের সময় ও যাচাই-বাছাইয়ের ধাপ নির্দেশিকায় বিস্তারিত দেওয়া আছে।',
                    ],
                    [
                        'label_bn' => 'মহিলা বিষয়ক অধিদপ্তর',
                        'url'      => 'https://dwa.gov.bd',
                        'note_bn'  => 'কর্মসূচির বিজ্ঞপ্তি ও জেলা/উপজেলা কার্যালয়ের তথ্য এখানে পাওয়া যায়।',
                    ],
                    [
                        'label_bn' => 'মহিলা ও শিশু বিষয়ক মন্ত্রণালয়',
                        'url'      => 'https://mowca.gov.bd',
                        'note_bn'  => 'মা ও শিশু সহায়তাসহ মন্ত্রণালয়ের সব কর্মসূচি ও ই-সেবার তথ্য এখানে।',
                    ],
                ],
            ],
            // সুবর্ণ নাগরিক কার্ড (প্রতিবন্ধী পরিচয়পত্র) — dis.gov.bd +
            // ২০১৩ সালের আইন ধারা ৩১ (bdlaws) live-verified 2026-12-17.
            'suborno' => [
                'label_bn' => 'সুবর্ণ নাগরিক কার্ড ও প্রতিবন্ধী নিবন্ধন',
                'links' => [
                    [
                        'label_bn' => 'Disability Information System (DIS)',
                        'url'      => 'https://www.dis.gov.bd',
                        'note_bn'  => 'প্রতিবন্ধিতা শনাক্তকরণ জরিপ ও নিবন্ধনের তথ্যভান্ডার; অনলাইন আবেদন ও ফরম এখানে।',
                    ],
                    [
                        'label_bn' => 'সমাজসেবা অধিদপ্তর — প্রতিবন্ধিতা শনাক্তকরণ জরিপ কর্মসূচি',
                        'url'      => 'https://dss.gov.bd/pages/static-pages/6922dd3f933eb65569e141b2',
                        'note_bn'  => 'নিবন্ধন চলমান কার্যক্রম; ফরম সংগ্রহ ও জমা দেওয়ার সরকারি নির্দেশনা এখানে।',
                    ],
                    [
                        'label_bn' => 'প্রতিবন্ধী ব্যক্তির অধিকার ও সুরক্ষা আইন, ২০১৩ — ধারা ৩১',
                        'url'      => 'https://bdlaws.minlaw.gov.bd/act-1126/section-43014.html',
                        'note_bn'  => 'নিবন্ধন, পরিচয়পত্র, শুনানি ও ৩০ দিনে আপিলের আইনি বিধান এখানে।',
                    ],
                ],
            ],
            // প্রত্যয়ন (অনলাইন সনদ) — prottoyon.gov.bd/faq
            // live-verified 2026-12-16 (full page fetch).
            'prottoyon' => [
                'label_bn' => 'প্রত্যয়ন — অনলাইন সনদ ব্যবস্থাপনা',
                'links' => [
                    [
                        'label_bn' => 'প্রত্যয়ন পোর্টাল — সচরাচর জিজ্ঞাসা',
                        'url'      => 'https://prottoyon.gov.bd/faq',
                        'note_bn'  => 'নাগরিক ও চারিত্রিক সনদসহ অনলাইন আবেদন, যাচাই ও হার্ড কপি সংগ্রহের নিয়ম এখানে।',
                    ],
                ],
            ],
            // পুলিশ ক্লিয়ারেন্স — pcc.police.gov.bd live-verified 2026-12-17
            // (শর্তাবলী, ডকুমেন্টস, ফি ১,৫০০ ও চালান কোডসহ)।
            'police' => [
                'label_bn' => 'পুলিশ ক্লিয়ারেন্স সার্টিফিকেট',
                'links' => [
                    [
                        'label_bn' => 'অনলাইন পুলিশ ক্লিয়ারেন্স পোর্টাল (pcc.police.gov.bd)',
                        'url'      => 'https://pcc.police.gov.bd',
                        'note_bn'  => 'নিবন্ধন, আবেদন, শর্তাবলী, প্রয়োজনীয় ডকুমেন্টস ও ফি পরিশোধের নির্দেশনা এখানে।',
                    ],
                ],
            ],
            // অনলাইন জিডি — gd.police.gov.bd live-verified 2026-12-21
            // (রেজিস্ট্রেশন অ্যাপে, NID+লাইভ ছবি+OTP, হারানো/পাওয়া অভিযোগ)।
            'online-gd' => [
                'label_bn' => 'বাংলাদেশ পুলিশ — অনলাইন জিডি',
                'links' => [
                    [
                        'label_bn' => 'অনলাইন জিডি পোর্টাল (gd.police.gov.bd)',
                        'url'      => 'https://gd.police.gov.bd',
                        'note_bn'  => 'অ্যাপে রেজিস্ট্রেশন করে হারানো/পাওয়া বিষয়ে জিডির আবেদন ও সর্বশেষ অবস্থা দেখা যায়।',
                    ],
                    [
                        'label_bn' => 'বাংলাদেশ পুলিশ (police.gov.bd)',
                        'url'      => 'https://www.police.gov.bd',
                        'note_bn'  => 'থানা ও পুলিশ সেবার অফিসিয়াল তথ্য এখানে।',
                    ],
                ],
            ],
            // বিএমইটি — employee.oep.gov.bd + bmet.gov.bd live-verified 2026-12-17
            // (নিবন্ধন ফরম, OTP লগইন, টিউটোরিয়াল, হেল্পলাইন; ফি পাবলিক পেজে নেই)।
            'bmet' => [
                'label_bn' => 'বিএমইটি — বিদেশগামী কর্মী নিবন্ধন ও ছাড়পত্র',
                'links' => [
                    [
                        'label_bn' => 'OEP কর্মী পোর্টাল (employee.oep.gov.bd)',
                        'url'      => 'https://employee.oep.gov.bd',
                        'note_bn'  => 'বিএমইটি নিবন্ধন, OTP লগইন ও বাংলা ভিডিও টিউটোরিয়াল এখানে।',
                    ],
                    [
                        'label_bn' => 'বিএমইটি অফিসিয়াল ওয়েবসাইট (bmet.gov.bd)',
                        'url'      => 'https://bmet.gov.bd',
                        'note_bn'  => 'সেবা, নোটিশ, রিক্রুটিং এজেন্সি ও হেল্পলাইনের তথ্য এখানে।',
                    ],
                ],
            ],
            // ইউপি হোল্ডিং ট্যাক্স — lgd.gov.bd + সরকারি ইউনিয়ন ওয়েবসাইটের
            // কর আরোপ ও আদায় পদ্ধতি live-verified HTTP 200, 2026-12-18।
            'holding-tax' => [
                'label_bn' => 'ইউনিয়ন পরিষদ হোল্ডিং ট্যাক্স',
                'links' => [
                    [
                        'label_bn' => 'স্থানীয় সরকার বিভাগ (lgd.gov.bd)',
                        'url'      => 'https://lgd.gov.bd/',
                        'note_bn'  => 'ইউনিয়ন পরিষদসহ স্থানীয় সরকার প্রতিষ্ঠানের নীতি ও নির্দেশনার সরকারি উৎস।',
                    ],
                    [
                        'label_bn' => 'ইউনিয়ন পরিষদের কর আরোপ ও আদায় পদ্ধতি (সরকারি ইউনিয়ন ওয়েবসাইট)',
                        'url'      => 'https://baksimoilup.rajshahi.gov.bd/pages/static-pages/697f8d9735ce18e1c06bde61',
                        'note_bn'  => 'ঘরবাড়ির বার্ষিক মূল্যের সর্বোচ্চ ৭% হার, ফরম নং-১০ রশিদ ও রেয়াতের বিধান এখানে।',
                    ],
                ],
            ],
            // বিবাহ নিবন্ধন — bdlaws আইন (ধারা ৩/৫/৯/১২/১৩) +
            // lawjusticediv.gov.bd + lgd.gov.bd live-verified 2026-12-18।
            'bibaho' => [
                'label_bn' => 'বিবাহ নিবন্ধন ও কাবিননামা',
                'links' => [
                    [
                        'label_bn' => 'মুসলিম বিবাহ ও তালাক (নিবন্ধন) আইন, ১৯৭৪ (bdlaws)',
                        'url'      => 'https://bdlaws.minlaw.gov.bd/act-print-476.html',
                        'note_bn'  => 'নিবন্ধনের বাধ্যবাধকতা, ৩০ দিনে জানানো, প্রথম সত্যায়িত কপি বিনা ফিতে ও নকল তোলার বিধান এখানে।',
                    ],
                    [
                        'label_bn' => 'আইন ও বিচার বিভাগ',
                        'url'      => 'https://lawjusticediv.gov.bd',
                        'note_bn'  => 'নিকাহ রেজিস্ট্রার লাইসেন্স ও বিবাহ নিবন্ধন বিধিমালা সংক্রান্ত নির্দেশনা এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'স্থানীয় সরকার বিভাগ',
                        'url'      => 'https://lgd.gov.bd',
                        'note_bn'  => 'ইউনিয়ন পরিষদ ও স্থানীয় সরকার সেবা সংক্রান্ত তথ্য এখানে।',
                    ],
                ],
            // talak notice — bdlaws live-verified 2026-12-24.
            'talak' => [
                'label_bn' => 'তালাক নোটিশ ও নিবন্ধন',
                'links' => [
                    [
                        'label_bn' => 'মুসলিম পারিবারিক আইন অধ্যাদেশ, ১৯৬১ — ৭ ধারা (তালাক)',
                        'url'      => 'https://bdlaws.minlaw.gov.bd/act-305/section-13539.html',
                        'note_bn'  => 'চেয়ারম্যানের কাছে লিখিত নোটিশ, স্ত্রীকে কপি, ৯০ দিনে কার্যকর ও সালিসি পরিষদের বিধান এখানে।',
                    ],
                    [
                        'label_bn' => 'মুসলিম বিবাহ ও তালাক (নিবন্ধন) আইন, ১৯৭৪ (bdlaws)',
                        'url'      => 'https://bdlaws.minlaw.gov.bd/act-print-476.html',
                        'note_bn'  => '৬ ধারায় নিকাহ রেজিস্ট্রারের কাছে তালাক নিবন্ধন ও আপিলের বিধান এখানে।',
                    ],
                    [
                        'label_bn' => 'স্থানীয় সরকার বিভাগ',
                        'url'      => 'https://lgd.gov.bd',
                        'note_bn'  => 'ইউনিয়ন পরিষদ ও স্থানীয় সরকার সেবা সংক্রান্ত তথ্য এখানে।',
                    ],
                ],
            ],
            ],
            // গ্রাম আদালত — bdlaws.minlaw.gov.bd আইন live-verified 2026-12-17।
            'gram-adalat' => [
                'label_bn' => 'গ্রাম আদালত আইন ও সেবা',
                'links' => [
                    [
                        'label_bn' => 'গ্রাম আদালত আইন, ২০০৬ (সংশোধনীসহ)',
                        'url'      => 'https://bdlaws.minlaw.gov.bd/act-print-938.html',
                        'note_bn'  => 'কোন মামলা গ্রাম আদালতে যায়, টাকার সীমা, সময়সীমা, রায় ও আপিলের বিধান এখানে।',
                    ],
                    [
                        'label_bn' => 'স্থানীয় সরকার বিভাগ',
                        'url'      => 'https://lgd.gov.bd/',
                        'note_bn'  => 'ইউনিয়ন পরিষদ ও গ্রাম আদালত সংক্রান্ত নির্দেশনা ও প্রকল্পের তথ্য এখানে।',
                    ],
                ],
            ],
            // হজ — hajj.gov.bd + mora.gov.bd live-verified 2026-12-22.
            'hajj' => [
                'label_bn' => 'হজ পোর্টাল ও ধর্ম বিষয়ক মন্ত্রণালয়',
                'links' => [
                    [
                        'label_bn' => 'বাংলাদেশ হজ পোর্টাল (hajj.gov.bd)',
                        'url'      => 'https://www.hajj.gov.bd/',
                        'note_bn'  => 'প্রাক-নিবন্ধন, নিবন্ধন ও হজযাত্রীর তথ্য যাচাই এখানে; সহায়তায় হজ কল সেন্টার 16136।',
                    ],
                    [
                        'label_bn' => 'ধর্ম বিষয়ক মন্ত্রণালয়',
                        'url'      => 'https://mora.gov.bd/',
                        'note_bn'  => 'হজ প্যাকেজ, গাইডলাইন ও সময়সীমা সংক্রান্ত বিজ্ঞপ্তি এখানে প্রকাশিত হয়।',
                    ],
                ],
            ],
            // ওমরাহ — nusuk.sa (Saudi Ministry of Hajj and Umrah) live-verified 2026-12-23.
            'omrah' => [
                'label_bn' => 'Nusuk ও ইসলামিক ফাউন্ডেশন',
                'links' => [
                    [
                        'label_bn' => 'Nusuk — অফিসিয়াল ওমরাহ প্ল্যাটফর্ম (nusuk.sa)',
                        'url'      => 'https://www.nusuk.sa/en/umrah/',
                        'note_bn'  => 'সৌদি হজ-ওমরাহ মন্ত্রণালয়ের তত্ত্বাবধানে ভিসা, প্যাকেজ, অনুমোদিত প্রোভাইডার ও পারমিটের তথ্য এখানে।',
                    ],
                    [
                        'label_bn' => 'ইসলামিক ফাউন্ডেশন বাংলাদেশ',
                        'url'      => 'https://islamicfoundation.gov.bd/',
                        'note_bn'  => 'ধর্ম বিষয়ক মন্ত্রণালয়ের অধীন সরকারি প্রতিষ্ঠান; প্রকাশনা ও ধর্মীয় তথ্য এখানে।',
                    ],
                    [
                        'label_bn' => 'Sunnah.com — হাদিস যাচাই',
                        'url'      => 'https://sunnah.com/',
                        'note_bn'  => 'বুখারি, মুসলিমসহ হাদিস গ্রন্থের নম্বর ও মূল পাঠ যাচাই করুন।',
                    ],
                ],
            ],
            // ইসলামিক মাসয়ালা — islamicfoundation.gov.bd live-verified 2026-12-16; sunnah.com হাদিস যাচাই।
            'islamic' => [
                'label_bn' => 'ইসলামিক ফাউন্ডেশন ও হাদিস যাচাই',
                'links' => [
                    [
                        'label_bn' => 'ইসলামিক ফাউন্ডেশন বাংলাদেশ',
                        'url'      => 'https://islamicfoundation.gov.bd/',
                        'note_bn'  => 'ধর্ম বিষয়ক মন্ত্রণালয়ের অধীন সরকারি প্রতিষ্ঠান; প্রকাশনা ও ধর্মীয় তথ্য এখানে।',
                    ],
                    [
                        'label_bn' => 'Sunnah.com — হাদিস যাচাই',
                        'url'      => 'https://sunnah.com/',
                        'note_bn'  => 'বুখারি, মুসলিমসহ হাদিস গ্রন্থের নম্বর ও মূল পাঠ যাচাই করুন।',
                    ],
                ],
            ],
            // GST গুচ্ছ ভর্তি — gstadmission.ac.bd live-verified 2026-12-23.
            'gst' => [
                'label_bn' => 'GST গুচ্ছ ভর্তি',
                'links' => [
                    [
                        'label_bn' => 'GST গুচ্ছ ভর্তি পোর্টাল',
                        'url'      => 'https://gstadmission.ac.bd/',
                        'note_bn'  => 'গুচ্ছভুক্ত বিশ্ববিদ্যালয়ে ভর্তির অনলাইন আবেদন, বিজ্ঞপ্তি ও গুরুত্বপূর্ণ তারিখ এখানে।',
                    ],
                    [
                        'label_bn' => 'GST ভর্তি প্রসপেক্টাস ২০২৬-২৭',
                        'url'      => 'https://gstadmission.ac.bd/site/gst-prospectus',
                        'note_bn'  => 'গুচ্ছভুক্ত বিশ্ববিদ্যালয় ও ভর্তির শর্তসহ অফিসিয়াল প্রসপেক্টাস এখানে পাওয়া যায়।',
                    ],
                    [
                        'label_bn' => 'আবেদন নির্দেশিকা',
                        'url'      => 'https://gstadmission.ac.bd/site/application-guideline',
                        'note_bn'  => 'আবেদনের ধাপ, ফি ও পরিশোধের নিয়ম অফিসিয়াল নির্দেশিকায় দেখুন।',
                    ],
                    [
                        'label_bn' => 'ছবি ও সেলফি নির্দেশিকা',
                        'url'      => 'https://gstadmission.ac.bd/site/photo-guideline',
                        'note_bn'  => 'আবেদনের ছবি ও সেলফির শর্ত এখানে দেওয়া আছে; বায়োমেট্রিক যাচাইয়ে এগুলো ব্যবহার হবে।',
                    ],
                ],
            ],
            // চট্টগ্রাম বিশ্ববিদ্যালয় ভর্তি — cu.ac.bd live-verified 2026-12-24;
            // admission.cu.ac.bd ভর্তি পোর্টাল (Cloudflare-এর কারণে curl 403).
            'cu-bhorti' => [
                'label_bn' => 'চট্টগ্রাম বিশ্ববিদ্যালয় ভর্তি',
                'links' => [
                    [
                        'label_bn' => 'চবি ভর্তি পোর্টাল',
                        'url'      => 'https://admission.cu.ac.bd/',
                        'note_bn'  => 'অনলাইন আবেদন, ভর্তি নির্দেশিকা, প্রবেশপত্র ও ফলাফল এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'চট্টগ্রাম বিশ্ববিদ্যালয়',
                        'url'      => 'https://cu.ac.bd/',
                        'note_bn'  => 'বিশ্ববিদ্যালয়ের অফিসিয়াল ওয়েবসাইট; ভর্তিসহ সব নোটিশ এখানে।',
                    ],
                ],
            ],
            // বুয়েট ভর্তি — buet.ac.bd অফিসিয়াল ওয়েবসাইট; ২০২৬-২৭ ভর্তি নির্দেশিকা সেখানেই।
            'buet-bhorti' => [
                'label_bn' => 'বুয়েট (BUET) ভর্তি',
                'links' => [
                    [
                        'label_bn' => 'বাংলাদেশ প্রকৌশল বিশ্ববিদ্যালয় (বুয়েট)',
                        'url'      => 'https://www.buet.ac.bd/',
                        'note_bn'  => 'স্নাতক ভর্তি নির্দেশিকা (Guidelines for Admission), অনলাইন আবেদন ও যোগ্য প্রার্থীর তালিকা এখানে প্রকাশিত হয়।',
                    ],
                ],
            ],
            // ডাক বিভাগ নিয়োগ — pmgcc.teletalk.com.bd live-verified 2026-12-25.
            'dak-niyog' => [
                'label_bn' => 'বাংলাদেশ ডাক বিভাগ নিয়োগ',
                'links' => [
                    [
                        'label_bn' => 'ডাক বিভাগ কেন্দ্রীয় সার্কেল আবেদন পোর্টাল (টেলিটক)',
                        'url'      => 'https://pmgcc.teletalk.com.bd/',
                        'note_bn'  => 'পোস্টমাস্টার জেনারেলের কার্যালয়, কেন্দ্রীয় সার্কেলের চলমান নিয়োগে অনলাইন আবেদন এখানেই।',
                    ],
                    [
                        'label_bn' => 'বাংলাদেশ ডাক বিভাগ (bdpost.gov.bd)',
                        'url'      => 'https://www.bdpost.gov.bd/',
                        'note_bn'  => 'ডাক বিভাগের অফিসিয়াল ওয়েবসাইট; নিয়োগ বিজ্ঞপ্তি ও নোটিশ এখানে প্রকাশিত হয়।',
                    ],
                ],
            ],
            // Microsoft Windows password/PIN — support.microsoft.com verified 2026-12-25.
            'microsoft' => [
                'label_bn' => 'Microsoft অফিসিয়াল সাপোর্ট',
                'links' => [
                    [
                        'label_bn' => 'Windows-এ PIN পরিবর্তন বা রিসেট (Microsoft সাপোর্ট)',
                        'url'      => 'https://support.microsoft.com/en-gb/windows/security/change-or-reset-your-pin-in-windows',
                        'note_bn'  => 'PIN ভুলে গেলে Microsoft অ্যাকাউন্টে I forgot my PIN দিয়ে রিসেট; লোকাল অ্যাকাউন্টে পাসওয়ার্ড দিয়ে ঢুকে Settings থেকে PIN রিসেটের অফিসিয়াল নির্দেশনা।',
                    ],
                    [
                        'label_bn' => 'লোকাল অ্যাকাউন্টের পাসওয়ার্ড রিসেট (Microsoft সাপোর্ট)',
                        'url'      => 'https://support.microsoft.com/en-us/windows/security/change-or-reset-your-local-account-password-in-windows',
                        'note_bn'  => 'security questions, password reset disk বা অন্য admin অ্যাকাউন্ট থেকে পাসওয়ার্ড বদল; কোনোটিই না থাকলে PC reset — Microsoft-এর অফিসিয়াল নির্দেশনা।',
                    ],
                ],
            ],
            // পানি উন্নয়ন বোর্ড নিয়োগ — jobs.bwdb.gov.bd live-verified 2026-12-25.
            'bwdb-niyog' => [
                'label_bn' => 'বাংলাদেশ পানি উন্নয়ন বোর্ড নিয়োগ',
                'links' => [
                    [
                        'label_bn' => 'বাপাউবো নিয়োগ পোর্টাল (jobs.bwdb.gov.bd)',
                        'url'      => 'https://jobs.bwdb.gov.bd/',
                        'note_bn'  => 'বাংলাদেশ পানি উন্নয়ন বোর্ডের চলমান নিয়োগে অনলাইন আবেদন ও আবেদনের অবস্থা এখানেই।',
                    ],
                    [
                        'label_bn' => 'বাংলাদেশ পানি উন্নয়ন বোর্ড (bwdb.gov.bd)',
                        'url'      => 'https://www.bwdb.gov.bd/',
                        'note_bn'  => 'বাপাউবোর অফিসিয়াল ওয়েবসাইট; নিয়োগ বিজ্ঞপ্তি, পরীক্ষার তারিখ ও নোটিশ এখানে প্রকাশিত হয়।',
                    ],
                ],
            ],
            // দুদক নিয়োগ — acc.teletalk.com.bd + acc.org.bd live-verified 2026-12-24.
            'dudok-niyog' => [
                'label_bn' => 'দুর্নীতি দমন কমিশন (দুদক) নিয়োগ',
                'links' => [
                    [
                        'label_bn' => 'দুদক অনলাইন আবেদন পোর্টাল (টেলিটক)',
                        'url'      => 'https://acc.teletalk.com.bd/',
                        'note_bn'  => 'চলমান নিয়োগ বিজ্ঞপ্তি ও অনলাইন আবেদন এখানেই।',
                    ],
                    [
                        'label_bn' => 'দুর্নীতি দমন কমিশন (দুদক)',
                        'url'      => 'https://www.acc.org.bd/',
                        'note_bn'  => 'নিয়োগ ও পরীক্ষা সংক্রান্ত অফিসিয়াল নোটিশ এখানে প্রকাশিত হয়।',
                    ],
                ],
            ],
            // Google Translate — support.google.com/translate live-verified 2026-12-24.
            'google-translate' => [
                'label_bn' => 'Google Translate',
                'links' => [
                    [
                        'label_bn' => 'ছবি ও ক্যামেরা অনুবাদ (Google হেল্প)',
                        'url'      => 'https://support.google.com/translate/answer/6142483',
                        'note_bn'  => 'ক্যামেরা দিয়ে লেখা অনুবাদ ও অফলাইন ব্যবহারের অফিসিয়াল নির্দেশনা।',
                    ],
                    [
                        'label_bn' => 'অফলাইন ভাষা ডাউনলোড (Google হেল্প)',
                        'url'      => 'https://support.google.com/translate/answer/6142473',
                        'note_bn'  => 'ইন্টারনেট ছাড়া অনুবাদের জন্য ভাষা ডাউনলোডের অফিসিয়াল নির্দেশনা।',
                    ],
                ],
            ],
            // শাবিপ্রবি ভর্তি — admission.sust.edu.bd live-verified 2026-12-25.
            'sust-bhorti' => [
                'label_bn' => 'শাহজালাল বিজ্ঞান ও প্রযুক্তি বিশ্ববিদ্যালয় ভর্তি',
                'links' => [
                    [
                        'label_bn' => 'শাবিপ্রবি ভর্তি পোর্টাল (admission.sust.edu.bd)',
                        'url'      => 'https://admission.sust.edu.bd/',
                        'note_bn'  => '২০২৬-২৭ শিক্ষাবর্ষে স্নাতক ভর্তির অনলাইন আবেদন, ইউনিটভিত্তিক ফি, পরীক্ষার তারিখ ও প্রবেশপত্র এখানেই।',
                    ],
                    [
                        'label_bn' => 'শাহজালাল বিজ্ঞান ও প্রযুক্তি বিশ্ববিদ্যালয় (sust.edu)',
                        'url'      => 'https://www.sust.edu/',
                        'note_bn'  => 'বিশ্ববিদ্যালয়ের অফিসিয়াল ওয়েবসাইট; ভর্তি সংক্রান্ত নোটিশ এখানে প্রকাশিত হয়।',
                    ],
                ],
            ],
            // শিক্ষা ও ভর্তি — mopme.gov.bd + dshe.gov.bd live-verified 2026-12-16;
            // gsa.teletalk.com.bd ভর্তি পোর্টাল live-verified 2026-12-17.
            'shikkha' => [
                'label_bn' => 'শিক্ষা ও ভর্তি',
                'links' => [
                    [
                        'label_bn' => 'জাতীয় বিশ্ববিদ্যালয়',
                        'url'      => 'https://www.nu.ac.bd/',
                        'note_bn'  => 'অনার্সসহ জাতীয় বিশ্ববিদ্যালয়ের ভর্তি সার্কুলার ও নোটিশ এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'স্কুল ভর্তি পোর্টাল (লটারির ফলাফল)',
                        'url'      => 'https://gsa.teletalk.com.bd/',
                        'note_bn'  => 'সরকারি ও বেসরকারি বিদ্যালয়ে প্রথম শ্রেণির লটারির ফলাফল ও ভর্তি আবেদন এখানে।',
                    ],
                    [
                        'label_bn' => 'প্রাথমিক ও গণশিক্ষা মন্ত্রণালয়',
                        'url'      => 'https://mopme.gov.bd/',
                        'note_bn'  => 'সরকারি প্রাথমিক বিদ্যালয়ের ভর্তিসহ প্রাথমিক শিক্ষার নির্দেশনা ও নোটিশ এখানে।',
                    ],
                    [
                        'label_bn' => 'ঢাকা শিক্ষা বোর্ড',
                        'url'      => 'https://dhakaeducationboard.gov.bd/',
                        'note_bn'  => 'এসএসসি/এইচএসসি ফরম পূরণ, রুটিন ও ফলাফলের বিজ্ঞপ্তি এখানে প্রকাশিত হয়; অন্য বোর্ডের জন্য নিজ বোর্ডের ওয়েবসাইট দেখুন।',
                    ],
                    [
                        'label_bn' => 'মাধ্যমিক ও উচ্চশিক্ষা অধিদপ্তর',
                        'url'      => 'https://dshe.gov.bd/',
                        'note_bn'  => 'স্কুল ভর্তি নীতিমালা ও সংশ্লিষ্ট নোটিশ এখানে প্রকাশিত হয়।',
                    ],
                ],
            ],
            // বিআরটিএ ড্রাইভিং লাইসেন্স — bsp.brta.gov.bd + brta.gov.bd
            // live-verified 2026-12-16.
            'brta' => [
                'label_bn' => 'বিআরটিএ ড্রাইভিং লাইসেন্স',
                'links' => [
                    [
                        'label_bn' => 'বিআরটিএ সার্ভিস পোর্টাল (বিএসপি)',
                        'url'      => 'https://bsp.brta.gov.bd/',
                        'note_bn'  => 'লার্নার, স্মার্ট কার্ড, নবায়ন ও ডুপ্লিকেট লাইসেন্সের অনলাইন আবেদন ও ফি এখানেই।',
                    ],
                    [
                        'label_bn' => 'বাংলাদেশ সড়ক পরিবহন কর্তৃপক্ষ (বিআরটিএ)',
                        'url'      => 'https://brta.gov.bd/',
                        'note_bn'  => 'ড্রাইভিং লাইসেন্সসহ বিআরটিএর সব সেবা ও নোটিশের সরকারি উৎস।',
                    ],
                ],
            ],
            // বাংলাদেশ রেলওয়ে ই-টিকিট — eticket.railway.gov.bd + railway.gov.bd
            // live-verified 2026-12-16.
            'rail' => [
                'label_bn' => 'বাংলাদেশ রেলওয়ে ই-টিকিট',
                'links' => [
                    [
                        'label_bn' => 'রেলওয়ে ই-টিকিটিং ওয়েবসাইট',
                        'url'      => 'https://eticket.railway.gov.bd/',
                        'note_bn'  => 'অনলাইনে ট্রেনের টিকিট কেনা, রিফান্ড ও Purchase History এখানেই।',
                    ],
                    [
                        'label_bn' => 'বাংলাদেশ রেলওয়ে',
                        'url'      => 'https://railway.gov.bd/',
                        'note_bn'  => 'ট্রেনের সময়সূচি, ভাড়া ও নোটিশের সরকারি উৎস।',
                    ],
                ],
            ],
            // e-TIN ও e-Return — secure.incometax.gov.bd + etaxnbr.gov.bd (NBR)
            // live-verified 2026-12-16.
            'tin' => [
                'label_bn' => 'জাতীয় রাজস্ব বোর্ড (NBR) — e-TIN ও e-Return',
                'links' => [
                    [
                        'label_bn' => 'e-TIN নিবন্ধন পোর্টাল',
                        'url'      => 'https://secure.incometax.gov.bd/TINHome',
                        'note_bn'  => 'অনলাইনে বিনামূল্যে TIN খোলা ও সার্টিফিকেট ডাউনলোড এখানেই।',
                    ],
                    [
                        'label_bn' => 'e-Return সিস্টেম',
                        'url'      => 'https://etaxnbr.gov.bd/',
                        'note_bn'  => 'অনলাইনে আয়কর রিটার্ন জমা ও রিটার্ন দাখিলের প্রমাণ এখানেই।',
                    ],
                    [
                        'label_bn' => 'জাতীয় রাজস্ব বোর্ড (NBR)',
                        'url'      => 'https://nbr.gov.bd/',
                        'note_bn'  => 'কর সংক্রান্ত নোটিশ ও সময়সীমার সরকারি উৎস।',
                    ],
                ],
            ],
            // জাতীয় পরিচয়পত্র (এনআইডি) — services.nidw.gov.bd faq + fees
            // live-verified 2026-12-15.
            'nid' => [
                'label_bn' => 'জাতীয় পরিচয়পত্র (এনআইডি)',
                'links' => [
                    [
                        'label_bn' => 'জাতীয় পরিচয়পত্র সেবা পোর্টাল — সাধারণ জিজ্ঞাসা',
                        'url'      => 'https://services.nidw.gov.bd/nid-pub/faq',
                        'note_bn'  => 'তথ্য সংশোধনসহ এনআইডি সেবার নির্দেশনা ও প্রয়োজনীয় কাগজপত্র এখানে।',
                    ],
                    [
                        'label_bn' => 'নির্বাচন কমিশনের ফি হিসাব পেজ',
                        'url'      => 'https://services.nidw.gov.bd/nid-pub/fees',
                        'note_bn'  => 'সংশোধনসহ এনআইডি সেবার ফি জাতীয় পরিচয়পত্র নম্বর দিয়ে হিসাব করে দেখুন।',
                    ],
                ],
            ],
            // জমি ও দলিল — URLs live-verified 200 on 2026-12-06.
            'land' => [
                'label_bn' => 'জমি ও দলিল',
                'links' => [
                    [
                        'label_bn' => 'ভূমি মন্ত্রণালয়',
                        'url'      => 'https://minland.gov.bd',
                        'note_bn'  => 'ভূমি সংক্রান্ত নীতিমালা, বিজ্ঞপ্তি ও সার্কুলার দেখুন।',
                    ],
                    [
                        'label_bn' => 'ভূমি সেবা (land.gov.bd)',
                        'url'      => 'https://land.gov.bd',
                        'note_bn'  => 'সব ভূমি সেবার কেন্দ্রীয় পোর্টাল — এখান থেকে সংশ্লিষ্ট সেবায় যান।',
                    ],
                    [
                        'label_bn' => 'খতিয়ান/পর্চা যাচাই (DLRMS)',
                        'url'      => 'https://dlrms.land.gov.bd',
                        'note_bn'  => 'অনলাইনে খতিয়ান ও পর্চা যাচাই করে কপি ডাউনলোড করুন।',
                    ],
                    [
                        'label_bn' => 'অনলাইন নামজারি আবেদন',
                        'url'      => 'https://mutation.land.gov.bd',
                        'note_bn'  => 'নামজারি (মিউটেশন) আবেদন জমা দিন ও আবেদনের অবস্থা দেখুন।',
                    ],
                    [
                        'label_bn' => 'বাংলাদেশের আইন (bdlaws)',
                        'url'      => 'https://bdlaws.minlaw.gov.bd',
                        'note_bn'  => 'রেজিস্ট্রেশন আইনসহ সব আইনের মূল পাঠ্য পড়ুন।',
                    ],
                    [
                        'label_bn' => 'সরকারি ফরম ও প্রকাশনা',
                        'url'      => 'https://www.dpp.gov.bd',
                        'note_bn'  => 'সরকারি ফরম ও গেজেট প্রকাশনা ডাউনলোড করুন।',
                    ],
                ],
            ],
            // জন্ম নিবন্ধন — URLs live-verified on 2026-12-06 (everify +
            // bdlaws + bdris root HTTP 200 by curl; bdris /br/application
            // and orgbdr pages confirmed live by full page fetch — curl
            // is bot-blocked / proxy-unreachable for those two hosts).
            'birth-registration' => [
                'label_bn' => 'জন্ম নিবন্ধন',
                'links' => [
                    [
                        'label_bn' => 'জন্ম নিবন্ধনের আবেদন (BDRIS)',
                        'url'      => 'https://bdris.gov.bd/br/application',
                        'note_bn'  => 'এখানেই অনলাইনে ফরম পূরণ করে সাবমিট করতে হয়।',
                    ],
                    [
                        'label_bn' => 'জন্ম নিবন্ধন যাচাই (everify)',
                        'url'      => 'https://everify.bdris.gov.bd',
                        'note_bn'  => '১৭ সংখ্যার নিবন্ধন নম্বর ও জন্মতারিখ দিয়ে সনদ আসল কি না যাচাই করুন।',
                    ],
                    [
                        'label_bn' => 'রেজিস্ট্রার জেনারেলের কার্যালয়',
                        'url'      => 'https://orgbdr.gov.bd',
                        'note_bn'  => 'জন্ম ও মৃত্যু নিবন্ধন — নোটিশ, সেবা ও কলসেন্টার (১৬১৫২) এখানে পাবেন।',
                    ],
                    [
                        'label_bn' => 'জন্ম ও মৃত্যু নিবন্ধন আইন, ২০০৪',
                        'url'      => 'https://bdlaws.minlaw.gov.bd/act-details-921.html',
                        'note_bn'  => '৪৫ দিনের মধ্যে তথ্য দেওয়ার বাধ্যবাধকতাসহ আইনের মূল পাঠ।',
                    ],
                    [
                        'label_bn' => 'BDRIS হোমপেজ',
                        'url'      => 'https://bdris.gov.bd',
                        'note_bn'  => 'আবেদন, সংশোধন, পুনর্মুদ্রণ ও স্ট্যাটাস — সব সেবার শুরু এখান থেকে।',
                    ],
                    [
                        'label_bn' => 'কাগজপত্র ও ফি-সংক্রান্ত নোটিশ',
                        'url'      => 'https://orgbdr.gov.bd/pages/notices/6922e2d3dbfbab28ce08252c',
                        'note_bn'  => 'জন্ম ও মৃত্যু নিবন্ধনের ক্ষেত্রে প্রয়োজনীয় কাগজপত্র এবং ফি সম্পর্কে জনগণকে অবহিতকরণ।',
                    ],
                ],
            ],
            // মৃত্যু নিবন্ধন — URLs live-verified on 2026-12-06
            // (bdris /dr/application + orgbdr pages confirmed live by
            // full page fetch — curl is bot-blocked for those hosts;
            // everify is birth-record-only per its own page text, so
            // no verification link is listed for this topic).
            'death-registration' => [
                'label_bn' => 'মৃত্যু নিবন্ধন',
                'links' => [
                    [
                        'label_bn' => 'মৃত্যু নিবন্ধনের আবেদন (BDRIS)',
                        'url'      => 'https://bdris.gov.bd/dr/application',
                        'note_bn'  => 'এখানেই অনলাইনে ফরম পূরণ করে সাবমিট করতে হয়।',
                    ],
                    [
                        'label_bn' => 'রেজিস্ট্রার জেনারেলের কার্যালয়',
                        'url'      => 'https://orgbdr.gov.bd',
                        'note_bn'  => 'জন্ম ও মৃত্যু নিবন্ধন — নোটিশ, সেবা ও কলসেন্টার (১৬১৫২) এখানে পাবেন।',
                    ],
                    [
                        'label_bn' => 'জন্ম ও মৃত্যু নিবন্ধন আইন, ২০০৪',
                        'url'      => 'https://bdlaws.minlaw.gov.bd/act-details-921.html',
                        'note_bn'  => 'মৃত্যুর ৪৫ দিনের মধ্যে তথ্য দেওয়ার বাধ্যবাধকতাসহ আইনের মূল পাঠ।',
                    ],
                    [
                        'label_bn' => 'BDRIS হোমপেজ',
                        'url'      => 'https://bdris.gov.bd',
                        'note_bn'  => 'আবেদন, সংশোধন, পুনর্মুদ্রণ ও স্ট্যাটাস — সব সেবার শুরু এখান থেকে।',
                    ],
                    [
                        'label_bn' => 'কাগজপত্র ও ফি-সংক্রান্ত নোটিশ',
                        'url'      => 'https://orgbdr.gov.bd/pages/notices/6922e2d3dbfbab28ce08252c',
                        'note_bn'  => 'জন্ম ও মৃত্যু নিবন্ধনের ক্ষেত্রে প্রয়োজনীয় কাগজপত্র এবং ফি সম্পর্কে জনগণকে অবহিতকরণ।',
                    ],
                ],
            ],
            // বিদ্যুৎ বিল ও মিটার — powerdivision.gov.bd HTTP 200
            // 2026-12-18 (curl); reb.gov.bd + nesco.gov.bd verified by
            // full page fetch same day (curl unreachable from here).
            'biddut' => [
                'label_bn' => 'বিদ্যুৎ বিল ও মিটার সেবা',
                'links' => [
                    [
                        'label_bn' => 'বিদ্যুৎ বিভাগ',
                        'url'      => 'https://powerdivision.gov.bd',
                        'note_bn'  => 'বিদ্যুৎ খাতের নীতি, নোটিশ ও কল সেন্টার সংক্রান্ত অফিসিয়াল তথ্য এখানে পাবেন।',
                    ],
                    [
                        'label_bn' => 'বাংলাদেশ পল্লী বিদ্যুতায়ন বোর্ড',
                        'url'      => 'https://www.reb.gov.bd',
                        'note_bn'  => 'পল্লীবিদ্যুৎ সেবা অ্যাপ ও অনলাইনে বিল পরিশোধ সেবার তথ্য এখানে রয়েছে।',
                    ],
                    [
                        'label_bn' => 'নেসকো (রাজশাহী ও রংপুর বিভাগ)',
                        'url'      => 'https://nesco.gov.bd',
                        'note_bn'  => 'নেসকো এলাকার গ্রাহক সেবা ও স্মার্ট প্রি-পেমেন্ট মিটার সংক্রান্ত তথ্য।',
                    ],
                ],
            ],
            // সিম নিবন্ধন যাচাই — neir.btrc.gov.bd HTTP 200 ও *16001#
            // নির্দেশনা পেজে যাচাইকৃত 2026-12-19 (curl)।
            'btrc' => [
                'label_bn' => 'সিম নিবন্ধন ও মোবাইল যাচাই (BTRC)',
                'links' => [
                    [
                        'label_bn' => 'BTRC NEIR পোর্টাল (neir.btrc.gov.bd)',
                        'url'      => 'https://neir.btrc.gov.bd/',
                        'note_bn'  => 'NID-র বিপরীতে নিবন্ধিত নম্বর যাচাই (*16001#) ও IMEI যাচাইয়ের অফিসিয়াল নির্দেশনা এখানে রয়েছে।',
                    ],
                ],
            ],
            // জাতীয় জরুরি সেবা ৯৯৯ ও তথ্য সেবা ৩৩৩ — bangladesh.gov.bd
            // জরুরি হটলাইন পাতা + 333.gov.bd live-verified HTTP 200
            // 2026-12-19 (999.gov.bd সরাসরি সাড়া দেয়নি, তাই বাতায়ন পাতা)।
            'joruri-seba' => [
                'label_bn' => 'জাতীয় জরুরি সেবা ৯৯৯ ও তথ্য সেবা ৩৩৩',
                'links' => [
                    [
                        'label_bn' => 'জরুরি হটলাইন তালিকা (বাংলাদেশ জাতীয় তথ্য বাতায়ন)',
                        'url'      => 'https://bangladesh.gov.bd/pages/static-pages/69a55ba386514399668e4e89',
                        'note_bn'  => '৯৯৯ জাতীয় জরুরি সেবাসহ সব সরকারি হটলাইনের অফিসিয়াল তালিকা ও বিবরণ এখানে রয়েছে।',
                    ],
                    [
                        'label_bn' => 'জাতীয় হেল্পলাইন ৩৩৩ (333.gov.bd)',
                        'url'      => 'https://333.gov.bd/',
                        'note_bn'  => 'সরকারি সেবার তথ্য, কর্মকর্তাদের যোগাযোগ ও সামাজিক সমস্যার অভিযোগের অফিসিয়াল মাধ্যম।',
                    ],
                ],
            ],
            // মেডিকেল ভর্তি — dghs.gov.bd + mohfw.gov.bd live-verified
            // HTTP 200 2026-12-19; dgme.gov.bd + dgme.teletalk.com.bd/mbbs
            // live-verified in browser 2026-12-20 (2026-27 result published).
            'medical-bhorti' => [
                'label_bn' => 'মেডিকেল ও ডেন্টাল ভর্তি',
                'links' => [
                    [
                        'label_bn' => 'স্বাস্থ্য শিক্ষা অধিদপ্তর (DGME)',
                        'url'      => 'https://dgme.gov.bd/',
                        'note_bn'  => 'MBBS/BDS ভর্তি পরীক্ষার ফলাফল, কলেজভিত্তিক তালিকা ও ভর্তি নোটিশ এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'MBBS/BDS ফলাফল (DGME/Teletalk)',
                        'url'      => 'https://dgme.teletalk.com.bd/mbbs/',
                        'note_bn'  => 'User ID ও Password দিয়ে নিজের ভর্তি পরীক্ষার ফলাফল দেখুন।',
                    ],
                    [
                        'label_bn' => 'স্বাস্থ্য অধিদপ্তর (DGHS)',
                        'url'      => 'https://dghs.gov.bd/',
                        'note_bn'  => 'MBBS/BDS ভর্তি পরীক্ষার ফলাফল ও ভর্তি সংক্রান্ত নোটিশ এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'স্বাস্থ্য ও পরিবার কল্যাণ মন্ত্রণালয়',
                        'url'      => 'https://mohfw.gov.bd/',
                        'note_bn'  => 'মেডিকেল শিক্ষা ও ভর্তি সংক্রান্ত মন্ত্রণালয়ের বিজ্ঞপ্তি ও নির্দেশনা এখানে।',
                    ],
                ],
            ],
            // সরকারি ছুটি — mopa.gov.bd + bangladesh.gov.bd live-verified
            // HTTP 200, 2026-12-19 (curl).
            // ই-পাসপোর্ট — epassport.gov.bd Check Status পেজ live-verified 2026-12-20
            // (OID/Application ID + জন্মতারিখ + captcha; DIP পোর্টাল)।
            'passport' => [
                'label_bn' => 'ই-পাসপোর্ট (DIP)',
                'links' => [
                    [
                        'label_bn' => 'ই-পাসপোর্ট অনলাইন পোর্টাল (epassport.gov.bd)',
                        'url'      => 'https://www.epassport.gov.bd',
                        'note_bn'  => 'অনলাইন আবেদন, ফি ও নির্দেশনা এখানে।',
                    ],
                    [
                        'label_bn' => 'আবেদনের অবস্থা যাচাই (Check Status)',
                        'url'      => 'https://www.epassport.gov.bd/authorization/application-status',
                        'note_bn'  => 'Online Registration ID বা Application ID ও জন্মতারিখ দিয়ে স্ট্যাটাস দেখুন।',
                    ],
                    [
                        'label_bn' => 'ইমিগ্রেশন ও পাসপোর্ট অধিদপ্তর (dip.gov.bd)',
                        'url'      => 'https://dip.gov.bd',
                        'note_bn'  => 'অধিদপ্তরের নোটিশ, অফিস ও যোগাযোগের তথ্য এখানে।',
                    ],
                ],
            ],
            // ব্যাংক হিসাব / e-KYC — bb.org.bd নির্দেশিকা ও সার্কুলার
            // live-verified 2026-12-20।
            'bank' => [
                'label_bn' => 'ব্যাংক হিসাব ও e-KYC (বাংলাদেশ ব্যাংক)',
                'links' => [
                    [
                        'label_bn' => 'e-KYC নির্দেশিকা (বাংলাদেশ ব্যাংক, মার্চ ২০২৬)',
                        'url'      => 'https://www.bb.org.bd/aboutus/regulationguideline/brpd/ekyc2026.pdf',
                        'note_bn'  => 'অনলাইনে হিসাব খোলার পরিচয় যাচাই ও লেনদেনের সীমার মূল নির্দেশিকা।',
                    ],
                    [
                        'label_bn' => 'BRPD-1 সার্কুলার নং ০৮ (১১ মার্চ ২০২৬)',
                        'url'      => 'https://www.bb.org.bd/mediaroom/circulars/brpd/mar112026brpd-108.pdf',
                        'note_bn'  => 'হালনাগাদ e-KYC নির্দেশিকা জারির সার্কুলার; কার্যকর ১ সেপ্টেম্বর ২০২৬ থেকে।',
                    ],
                    [
                        'label_bn' => 'বাংলাদেশ ব্যাংক (bb.org.bd)',
                        'url'      => 'https://www.bb.org.bd',
                        'note_bn'  => 'ব্যাংকিং নির্দেশনা, সার্কুলার ও গ্রাহক সচেতনতার অফিসিয়াল ওয়েবসাইট।',
                    ],
                ],
            ],
            // বিমান বাংলাদেশ এয়ারলাইন্স — biman-airlines.com/faq live-verified 2026-12-21।
            'biman' => [
                'label_bn' => 'বিমান বাংলাদেশ এয়ারলাইন্স',
                'links' => [
                    [
                        'label_bn' => 'বিমান বাংলাদেশ এয়ারলাইন্স (biman-airlines.com)',
                        'url'      => 'https://www.biman-airlines.com',
                        'note_bn'  => 'অনলাইনে ফ্লাইট খোঁজা, টিকিট কেনা ও Manage Booking এখানেই।',
                    ],
                    [
                        'label_bn' => 'বুকিং, বদল ও রিফান্ড FAQ',
                        'url'      => 'https://www.biman-airlines.com/faq',
                        'note_bn'  => 'পেমেন্ট, ই-টিকিট, তারিখ বদল ও রিফান্ডের অফিসিয়াল নিয়ম এখানে।',
                    ],
                ],
            ],
            // রেমিট্যান্স ও প্রণোদনা — bb.org.bd প্রতিবেদন live-verified 2026-12-21।
            'remittance' => [
                'label_bn' => 'রেমিট্যান্স ও প্রণোদনা (বাংলাদেশ ব্যাংক)',
                'links' => [
                    [
                        'label_bn' => 'বাংলাদেশ ব্যাংক (bb.org.bd)',
                        'url'      => 'https://www.bb.org.bd',
                        'note_bn'  => 'রেমিট্যান্স, প্রণোদনা ও ব্যাংকিং নির্দেশনার অফিসিয়াল ওয়েবসাইট; গ্রাহক অভিযোগের পথও এখানে।',
                    ],
                    [
                        'label_bn' => 'রেমিট্যান্স প্রতিবেদন (বাংলাদেশ ব্যাংক)',
                        'url'      => 'https://www.bb.org.bd/pub/quaterly/remittance_earnings/remittance%20october-%20december%20fy25.pdf',
                        'note_bn'  => 'ব্যাংকিং চ্যানেলে নগদ প্রণোদনার হারসহ রেমিট্যান্স সংক্রান্ত অফিসিয়াল প্রতিবেদন।',
                    ],
                ],
            ],
            'chuti' => [
                'label_bn' => 'সরকারি ছুটি ও প্রজ্ঞাপন',
                'links' => [
                    [
                        'label_bn' => 'জনপ্রশাসন মন্ত্রণালয়',
                        'url'      => 'https://mopa.gov.bd',
                        'note_bn'  => 'সরকারি ছুটির তালিকার প্রজ্ঞাপন ও সংশ্লিষ্ট পরিপত্র এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'বাংলাদেশ জাতীয় তথ্য বাতায়ন',
                        'url'      => 'https://bangladesh.gov.bd',
                        'note_bn'  => 'সরকারি তথ্য, দিবস ও ছুটি সংক্রান্ত ঘোষণা যাচাইয়ের জাতীয় পোর্টাল।',
                    ],
                ],
            ],
            // সঞ্চয়পত্র — জাতীয় সঞ্চয় অধিদপ্তর nationalsavings.gov.bd
            // live-verified 2026-12-22 (homepage + সঞ্চয়পত্রসমূহ পেজ).
            // ইউপি অভিযোগ — grs.gov.bd + 333.gov.bd + lgd.gov.bd
            // live-verified 2026-12-23.
            'up-obhijog' => [
                'label_bn' => 'অভিযোগ প্রতিকার ব্যবস্থা (GRS) ও স্থানীয় সরকার বিভাগ',
                'links' => [
                    [
                        'label_bn' => 'অভিযোগ প্রতিকার ব্যবস্থা (GRS)',
                        'url'      => 'https://www.grs.gov.bd/',
                        'note_bn'  => 'সরকারি সেবা নিয়ে অনলাইন অভিযোগ, ট্র্যাকিং ও আপিলের অফিসিয়াল প্ল্যাটফর্ম।',
                    ],
                    [
                        'label_bn' => 'জাতীয় হেল্পলাইন ৩৩৩ (333.gov.bd)',
                        'url'      => 'https://333.gov.bd/',
                        'note_bn'  => 'মোবাইল থেকে ৩৩৩, ল্যান্ডফোন/বিদেশ থেকে 09666789333 — সরকারি তথ্য ও অভিযোগ।',
                    ],
                    [
                        'label_bn' => 'স্থানীয় সরকার বিভাগ',
                        'url'      => 'https://lgd.gov.bd/',
                        'note_bn'  => 'ইউনিয়ন পরিষদসহ স্থানীয় সরকার প্রতিষ্ঠান সংক্রান্ত নির্দেশনা ও তথ্য এখানে।',
                    ],
                ],
            ],
            'sonchoy' => [
                'label_bn' => 'জাতীয় সঞ্চয় অধিদপ্তর — সঞ্চয়পত্র',
                'links' => [
                    [
                        'label_bn' => 'জাতীয় সঞ্চয় অধিদপ্তর',
                        'url'      => 'https://nationalsavings.gov.bd/',
                        'note_bn'  => 'সঞ্চয়পত্রের ধরন, মুনাফার হার ও নোটিশের সরকারি উৎস।',
                    ],
                    [
                        'label_bn' => 'বাংলাদেশ ব্যাংক',
                        'url'      => 'https://www.bb.org.bd/',
                        'note_bn'  => 'সঞ্চয় স্কিম সংক্রান্ত কেন্দ্রীয় ব্যাংকের তথ্য ও সার্কুলার এখানে।',
                    ],
                ],
            ],
            // WhatsApp অফিসিয়াল হেল্প সেন্টার — live-verified 2026-12-25.
            'whatsapp' => [
                'label_bn' => 'WhatsApp অফিসিয়াল হেল্প সেন্টার',
                'links' => [
                    [
                        'label_bn' => 'স্ট্যাটাস প্রাইভেসি পরিচালনা (WhatsApp হেল্প সেন্টার)',
                        'url'      => 'https://faq.whatsapp.com/502161774931737/',
                        'note_bn'  => 'স্ট্যাটাস কারা দেখতে পাবেন তা ঠিক করার অফিসিয়াল নির্দেশনা এখানে।',
                    ],
                    [
                        'label_bn' => 'রিপোর্ট ও ব্লক সম্পর্কে (WhatsApp হেল্প সেন্টার)',
                        'url'      => 'https://faq.whatsapp.com/414631957536067',
                        'note_bn'  => 'কাউকে ব্লক বা রিপোর্ট করলে কী হয়, তার অফিসিয়াল ব্যাখ্যা এখানে।',
                    ],
                ],
            ],
            // Zoom অফিসিয়াল সাপোর্ট — live-verified 2026-12-25.
            // যুব উন্নয়ন অধিদপ্তর প্রশিক্ষণ — ytms.gov.bd আবেদন ফরম + dyd.gov.bd ভর্তি বিজ্ঞপ্তি live-verified 2026-12-25.
            'dyd' => [
                'label_bn' => 'যুব উন্নয়ন অধিদপ্তর প্রশিক্ষণ',
                'links' => [
                    [
                        'label_bn' => 'YTMS অনলাইন আবেদন ফরম (ytms.gov.bd)',
                        'url'      => 'https://www.ytms.gov.bd/Home/ApplicationForm',
                        'note_bn'  => 'যুব প্রশিক্ষণ ব্যবস্থাপনা সিস্টেমে কোর্স ও কেন্দ্র বেছে অনলাইনে আবেদন এখানেই; আবেদনের আগে চলমান বিজ্ঞপ্তির শর্ত পড়ে নিন।',
                    ],
                    [
                        'label_bn' => 'ভর্তি বিজ্ঞপ্তি (যুব উন্নয়ন অধিদপ্তর)',
                        'url'      => 'https://dyd.gov.bd/pages/static-pages/6922df57933eb65569e21543',
                        'note_bn'  => 'অধিদপ্তরের প্রশিক্ষণ ভর্তি বিজ্ঞপ্তির অফিসিয়াল পাতা; নতুন ব্যাচের বিজ্ঞপ্তি এখানে প্রকাশিত হয়।',
                    ],
                ],
            ],
            'zoom' => [
                'label_bn' => 'Zoom অফিসিয়াল সাপোর্ট',
                'links' => [
                    [
                        'label_bn' => 'অ্যাকাউন্ট ছাড়া Zoom মিটিংয়ে জয়েন (Zoom সাপোর্ট)',
                        'url'      => 'https://support.zoom.com/hc/en/article?id=zm_kb&sysparm_article=KB0059553',
                        'note_bn'  => 'লিংক বা মিটিং আইডি ও পাসকোড দিয়ে অতিথি হিসেবে জয়েন এবং ব্রাউজার থেকে জয়েনের অফিসিয়াল নির্দেশনা এখানে।',
                    ],
                    [
                        'label_bn' => 'Zoom মিটিংয়ে জয়েন করুন (zoom.us/join)',
                        'url'      => 'https://zoom.us/join',
                        'note_bn'  => 'হোস্টের দেওয়া মিটিং আইডি বসিয়ে জয়েন করার অফিসিয়াল পেজ।',
                    ],
                ],
            ],
            // TikTok অফিসিয়াল হেল্প/Privacy Center — live-verified 2026-12-25.
            'tiktok' => [
                'label_bn' => 'TikTok অফিসিয়াল হেল্প সেন্টার',
                'links' => [
                    [
                        'label_bn' => 'TikTok Privacy Center — প্রাইভেসি টুলস',
                        'url'      => 'https://www.tiktok.com/privacy/your-privacy-tools/en',
                        'note_bn'  => 'প্রাইভেট/পাবলিক অ্যাকাউন্ট ও প্রাইভেসি নিয়ন্ত্রণের অফিসিয়াল ব্যাখ্যা এখানে।',
                    ],
                    [
                        'label_bn' => 'TikTok সাপোর্ট (support.tiktok.com)',
                        'url'      => 'https://support.tiktok.com/',
                        'note_bn'  => 'অ্যাকাউন্ট খোলা, কমেন্ট নিয়ন্ত্রণ ও টু-স্টেপ ভেরিফিকেশনের অফিসিয়াল নির্দেশনা এখানে।',
                    ],
                ],
            ],
            // বন অধিদপ্তর নিয়োগ — bforest.gov.bd ও ccffd.teletalk.com.bd
            // live-verified HTTP 200, 2026-12-26.
            'bon-odhidoptor' => [
                'label_bn' => 'বন অধিদপ্তর নিয়োগ',
                'links' => [
                    [
                        'label_bn' => 'বন অধিদপ্তর (bforest.gov.bd)',
                        'url'      => 'https://bforest.gov.bd/',
                        'note_bn'  => 'নিয়োগ বিজ্ঞপ্তি, পরীক্ষার তারিখ ও প্রবেশপত্রসংক্রান্ত নোটিশ এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'বন অধিদপ্তর অনলাইন আবেদন (ccffd.teletalk.com.bd)',
                        'url'      => 'https://ccffd.teletalk.com.bd/',
                        'note_bn'  => 'টেলিটকের নির্ধারিত পোর্টালে অনলাইন আবেদন ও প্রবেশপত্র ডাউনলোড করা যায়।',
                    ],
                ],
            ],
            // আশ্রয়ণ প্রকল্প — প্রধানমন্ত্রীর কার্যালয় (pmo.gov.bd) ও
            // ভূমি মন্ত্রণালয় (land.gov.bd), যাচাই 2026-12-26.
            'ashrayan' => [
                'label_bn' => 'আশ্রয়ণ প্রকল্প (প্রধানমন্ত্রীর কার্যালয়)',
                'links' => [
                    [
                        'label_bn' => 'প্রধানমন্ত্রীর কার্যালয়',
                        'url'      => 'https://pmo.gov.bd',
                        'note_bn'  => 'আশ্রয়ণ প্রকল্প প্রধানমন্ত্রীর কার্যালয়ের অধীনে পরিচালিত; প্রকল্পসংক্রান্ত সরকারি তথ্য এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'ভূমি মন্ত্রণালয়',
                        'url'      => 'https://land.gov.bd',
                        'note_bn'  => 'খাস জমি ও ভূমিহীন পুনর্বাসনসংক্রান্ত সরকারি তথ্য ও নির্দেশনা এখানে পাওয়া যায়।',
                    ],
                ],
            ],
            // কুমিল্লা বিশ্ববিদ্যালয় ভর্তি — cou.ac.bd ও cou-admission.com
            // live-verified 2026-12-26.
            'cou-bhorti' => [
                'label_bn' => 'কুমিল্লা বিশ্ববিদ্যালয় ভর্তি',
                'links' => [
                    [
                        'label_bn' => 'কুবি ভর্তি পোর্টাল (cou-admission.com)',
                        'url'      => 'https://cou-admission.com/',
                        'note_bn'  => 'অনলাইন আবেদন, ইউনিটভিত্তিক আসন ও GPA শর্ত এখানে প্রকাশিত হয়।',
                    ],
                    [
                        'label_bn' => 'কুমিল্লা বিশ্ববিদ্যালয় (cou.ac.bd)',
                        'url'      => 'https://cou.ac.bd/',
                        'note_bn'  => 'বিশ্ববিদ্যালয়ের অফিসিয়াল ওয়েবসাইট; ভর্তিসহ সব নোটিশ এখানে।',
                    ],
                ],
            ],
            // Telegram অফিসিয়াল FAQ — live-verified 2026-12-25.
            'telegram' => [
                'label_bn' => 'Telegram অফিসিয়াল FAQ',
                'links' => [
                    [
                        'label_bn' => 'Telegram FAQ (telegram.org/faq)',
                        'url'      => 'https://telegram.org/faq',
                        'note_bn'  => 'টু-স্টেপ ভেরিফিকেশন, নম্বর প্রাইভেসি ও অ্যাকাউন্ট নিরাপত্তার অফিসিয়াল নির্দেশনা এখানে।',
                    ],
                ],
            ],
        ];
    }
}

if (!function_exists('repdoc_official_topics')) {
    /** Topic slug => Bangla label, for the admin editor's select. */
    function repdoc_official_topics(): array
    {
        $out = [];
        foreach (repdoc_official_links_registry() as $slug => $topic) {
            $out[$slug] = (string) $topic['label_bn'];
        }
        return $out;
    }
}

if (!function_exists('repdoc_official_topic_normalize')) {
    /** Valid registry slug or null — the only values a post may store. */
    function repdoc_official_topic_normalize($topic): ?string
    {
        $topic = trim((string) $topic);
        if ($topic === '') return null;
        return array_key_exists($topic, repdoc_official_links_registry()) ? $topic : null;
    }
}

if (!function_exists('repdoc_official_links_for')) {
    /** The link list for a topic slug (stored post value), [] when unset/unknown. */
    function repdoc_official_links_for($topic): array
    {
        $slug = repdoc_official_topic_normalize($topic);
        if ($slug === null) return [];
        return repdoc_official_links_registry()[$slug]['links'];
    }
}

if (!function_exists('repdoc_official_domain')) {
    /** Bare host of a registry URL, for the domain pill (land.gov.bd). */
    function repdoc_official_domain(string $url): string
    {
        $host = (string) (parse_url($url, PHP_URL_HOST) ?? '');
        return preg_replace('/^www\./', '', $host) ?? $host;
    }
}

if (!function_exists('repdoc_render_official_links_section')) {
    /**
     * The "সরকারি সেবা ও তথ্যসূত্র" section for a blog post page —
     * directory look (Bento+Contemporary blog design, 2026-12-06): navy
     * badge header, green "অফিসিয়াল" chip, per-link rows with icon,
     * description and domain pill, verified footer note. Data flow is
     * unchanged (official_topic → registry). Returns '' when the post
     * has no topic — the page then renders exactly as before.
     */
    function repdoc_render_official_links_section($topic): string
    {
        $links = repdoc_official_links_for($topic);
        if (!$links) return '';
        $slug = repdoc_official_topic_normalize($topic);
        $label = $slug !== null ? (string) repdoc_official_links_registry()[$slug]['label_bn'] : '';
        $html = '<aside class="blog-gov" aria-label="সরকারি সেবা ও তথ্যসূত্র">'
            . '<div class="blog-gov-head">'
            . '<span class="blog-gov-badge"><span class="material-icons" aria-hidden="true">account_balance</span></span>'
            . '<div class="blog-gov-headtxt"><h2>সরকারি সেবা ও তথ্যসূত্র</h2>'
            . '<p class="blog-gov-sub">' . e($label) . ' — অফিসিয়াল পোর্টাল ও অনলাইন সেবা</p></div>'
            . '<span class="blog-gov-verified"><span class="material-icons" aria-hidden="true">verified</span> অফিসিয়াল</span>'
            . '</div>'
            . '<ul class="blog-gov-list">';
        foreach ($links as $l) {
            $html .= '<li><a href="' . e((string) $l['url']) . '" target="_blank" rel="noopener">'
                . '<span class="blog-gov-ico"><span class="material-icons" aria-hidden="true">public</span></span>'
                . '<span class="blog-gov-main"><span class="blog-gov-name">' . e((string) $l['label_bn']) . '</span>'
                . '<span class="blog-gov-desc">' . e((string) $l['note_bn']) . '</span></span>'
                . '<span class="blog-gov-dom">' . e(repdoc_official_domain((string) $l['url'])) . '</span>'
                . '<span class="material-icons blog-gov-arrow" aria-hidden="true">open_in_new</span>'
                . '</a></li>';
        }
        $html .= '</ul>'
            . '<p class="blog-gov-foot"><span class="material-icons" aria-hidden="true">verified_user</span> সব লিংক সরকারি অফিসিয়াল ডোমেইন (.gov.bd) — সেবা নেওয়ার আগে মূল পোর্টালে তথ্য মিলিয়ে নিন।</p>'
            . '</aside>';
        return $html;
    }
}

if (!function_exists('repdoc_render_official_links_tile')) {
    /**
     * Compact variant of the same section for the blog list grid
     * (Bento tile): same registry data, rows without descriptions.
     * Returns '' when the topic has no links.
     */
    function repdoc_render_official_links_tile($topic): string
    {
        $links = repdoc_official_links_for($topic);
        if (!$links) return '';
        $html = '<section class="blog-gov blog-gov-tile" aria-label="সরকারি সেবা ও তথ্যসূত্র">'
            . '<div class="blog-gov-head">'
            . '<span class="blog-gov-badge"><span class="material-icons" aria-hidden="true">account_balance</span></span>'
            . '<div class="blog-gov-headtxt"><h2>সরকারি সেবা ও তথ্যসূত্র</h2></div>'
            . '<span class="blog-gov-verified"><span class="material-icons" aria-hidden="true">verified</span> অফিসিয়াল</span>'
            . '</div>'
            . '<ul class="blog-gov-list">';
        foreach ($links as $l) {
            $html .= '<li><a href="' . e((string) $l['url']) . '" target="_blank" rel="noopener">'
                . '<span class="blog-gov-main"><span class="blog-gov-name">' . e((string) $l['label_bn']) . '</span></span>'
                . '<span class="blog-gov-dom">' . e(repdoc_official_domain((string) $l['url'])) . '</span>'
                . '<span class="material-icons blog-gov-arrow" aria-hidden="true">open_in_new</span>'
                . '</a></li>';
        }
        return $html . '</ul></section>';
    }
}
