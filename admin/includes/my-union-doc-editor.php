<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/my_union.php';

$mudMode = $mudMode ?? 'prottoyon';
$mudLabel = $mudLabel ?? 'অফলাইন প্রত্যয়ন';
$mudSubtitle = $mudSubtitle ?? 'সনদ, প্রত্যয়ন ও প্রতিবেদন তৈরি করুন';
$mudIcon = $mudIcon ?? 'id';
$mudTemplatesLabel = $mudTemplatesLabel ?? 'টেমপ্লেট বেছে নিন…';

$profile = repdoc_union_profile();
$chairmanName = (string) ($profile['name'] ?? '');
$chairmanTitle = (string) ($profile['title'] ?? '');
if (!preg_match('/[\x{0980}-\x{09FF}]/u', $chairmanName)) $chairmanName = 'মোঃ আব্দুর রাজ্জাক';
if (!preg_match('/[\x{0980}-\x{09FF}]/u', $chairmanTitle)) $chairmanTitle = 'প্যানেল চেয়ারম্যান-১';

$config = [
    'mode' => $mudMode,
    'label' => $mudLabel,
    'api' => 'my-union-doc-api.php',
    'csrf' => csrf_token(),
    'chairman' => [$chairmanName, $chairmanTitle, '২নং বালুয়া ইউনিয়ন পরিষদ', 'সোনাতলা, বগুড়া।'],
    'templatesLabel' => $mudTemplatesLabel,
];
$configJson = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>

<div class="muf-page">
    <div class="muf-head">
        <div class="muf-head-icon"><?= muf_icon($mudIcon) ?></div>
        <div class="muf-head-text">
            <h1>আমার ইউনিয়ন – <?= e($mudLabel) ?></h1>
            <p><?= e($mudSubtitle) ?></p>
        </div>
        <nav class="muf-crumb-pill" aria-label="ব্রেডক্রাম্ব">
            <a href="index.php" aria-label="ড্যাশবোর্ড"><?= muf_icon('home') ?></a>
            <span class="muf-sep"><?= muf_icon('chevron') ?></span>
            <a href="my-union.php">আমার ইউনিয়ন</a>
            <span class="muf-sep"><?= muf_icon('chevron') ?></span>
            <span class="muf-now"><?= e($mudLabel) ?></span>
        </nav>
    </div>

    <div class="mud-shell" id="mudShell" data-mode="<?= e($mudMode) ?>">
        <div class="mud-office">
            <div class="mud-titlebar">
                <div class="mud-qat">
                    <span class="mud-wordmark" aria-hidden="true">W</span>
                    <button type="button" class="mud-qat-btn" id="mudQatSave" title="সেভ করুন (Ctrl+S)">সেভ</button>
                </div>
                <span class="mud-doc-title"><?= e($mudLabel) ?></span>
                <div class="mud-window-actions" aria-hidden="true"><span>—</span><span>□</span><span>×</span></div>
            </div>

            <div class="mud-ribbon-tabs" role="tablist" aria-label="এডিটর ট্যাব">
                <button type="button" class="mud-rtab" data-mud-tab="file" role="tab" aria-selected="false">ফাইল</button>
                <button type="button" class="mud-rtab is-active" data-mud-tab="home" role="tab" aria-selected="true">হোম</button>
                <button type="button" class="mud-rtab" data-mud-tab="insert" role="tab" aria-selected="false">যোগ করুন</button>
                <button type="button" class="mud-rtab" data-mud-tab="layout" role="tab" aria-selected="false">পেজ সেটআপ</button>
                <span class="mud-rtab-spacer"></span>
                <span class="mud-ribbon-title"><?= e($mudLabel) ?></span>
            </div>

            <div class="mud-toolbar" role="toolbar" aria-label="সম্পাদনার টুল">
                <div class="mud-rpanel" data-mud-panel="file" hidden>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <button type="button" class="mud-rbtn mud-rbtn-primary" id="mudSave" title="সেভ করুন (Ctrl+S)">সেভ</button>
                            <button type="button" class="mud-rbtn" id="mudList" title="সংরক্ষিত রেকর্ড ও JSON ব্যাকআপ">রেকর্ড</button>
                            <button type="button" class="mud-rbtn" id="mudNew">নতুন</button>
                        </div>
                        <div class="mud-rgroup-label">ফাইল</div>
                    </div>
                </div>

                <div class="mud-rpanel is-active" data-mud-panel="home">
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <button type="button" class="mud-rbtn" data-mud-cmd="undo" title="আগের অবস্থায় ফিরুন" aria-label="আগের অবস্থায় ফিরুন">↶</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="redo" title="আবার করুন" aria-label="আবার করুন">↷</button>
                        </div>
                        <div class="mud-rgroup-label">ফিরুন</div>
                    </div>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <label class="mud-sr-only" for="mudFontSize">ফন্টের আকার</label><select id="mudFontSize" class="mud-rselect" title="ফন্টের আকার"></select>
                            <button type="button" class="mud-rbtn" data-mud-cmd="bold" title="মোটা (Bold)" aria-label="মোটা"><b>B</b></button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="italic" title="বাঁকা (Italic)" aria-label="বাঁকা"><i>I</i></button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="underline" title="নিচে দাগ (Underline)" aria-label="নিচে দাগ"><u>U</u></button>
                        </div>
                        <div class="mud-rgroup-label">ফন্ট</div>
                    </div>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <button type="button" class="mud-rbtn" data-mud-cmd="justifyLeft" title="বামে সাজান">বাম</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="justifyCenter" title="মাঝে সাজান">মাঝ</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="justifyRight" title="ডানে সাজান">ডান</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="justifyFull" title="দুই পাশ সমান করুন">জাস্টিফাই</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="insertUnorderedList" title="বুলেট তালিকা">• তালিকা</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="insertOrderedList" title="নম্বর তালিকা">১. তালিকা</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="outdent" title="ইনডেন্ট কমান" aria-label="ইনডেন্ট কমান">⇤</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="indent" title="ইনডেন্ট বাড়ান" aria-label="ইনডেন্ট বাড়ান">⇥</button>
                        </div>
                        <div class="mud-rgroup-label">অনুচ্ছেদ</div>
                    </div>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <div class="mud-rsearch">
                                <label class="mud-sr-only" for="mudSearch">স্মারক নং দিয়ে খুঁজুন</label><input type="text" id="mudSearch" inputmode="numeric" placeholder="স্মারক নং" title="স্মারক নং দিয়ে খুঁজুন">
                                <button type="button" class="mud-rbtn" id="mudSearchGo" title="খুঁজুন">খুঁজুন</button>
                            </div>
                        </div>
                        <div class="mud-rgroup-label">সম্পাদনা</div>
                    </div>
                </div>

                <div class="mud-rpanel" data-mud-panel="insert" hidden>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <button type="button" class="mud-rbtn" id="mudSignature" title="স্বাক্ষরের ব্লক বসান">স্বাক্ষর</button>
                        </div>
                        <div class="mud-rgroup-label">লেখা</div>
                    </div>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <label class="mud-sr-only" for="mudTemplate">টেমপ্লেট বসান</label><select id="mudTemplate" class="mud-rselect" title="টেমপ্লেট বসান"></select>
                            <button type="button" class="mud-rbtn" id="mudTemplateSave" title="বর্তমান লেখা টেমপ্লেট হিসেবে সেভ করুন">টেমপ্লেট সেভ</button>
                            <button type="button" class="mud-rbtn" id="mudTemplateRename" title="বেছে নেওয়া টেমপ্লেটের নাম বদলান">নাম বদল</button>
                        </div>
                        <div class="mud-rgroup-label">টেমপ্লেট</div>
                    </div>
                    <?php if ($mudMode === 'reports'): ?>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <button type="button" class="mud-rbtn mud-rbtn-primary" id="mudRegrepOpen" title="ডাটা পেস্ট করে মাসিক জন্ম-মৃত্যু পরিসংখ্যান অটো তৈরি করুন">অটো মাসিক রিপোর্ট</button>
                        </div>
                        <div class="mud-rgroup-label">অটো রিপোর্ট</div>
                    </div>
                    <?php endif; ?>
                    <div class="mud-rgroup mud-rgroup-wide">
                        <div class="mud-rgroup-body">
                            <label for="mudRows">সারি <input type="number" id="mudRows" min="1" max="30" value="3"></label>
                            <label for="mudCols">কলাম <input type="number" id="mudCols" min="1" max="10" value="3"></label>
                            <button type="button" class="mud-rbtn" id="mudTableInsert">টেবিল বসান</button>
                            <button type="button" class="mud-rbtn" id="mudRowAdd">+ সারি</button>
                            <button type="button" class="mud-rbtn" id="mudRowDel">− সারি</button>
                            <button type="button" class="mud-rbtn" id="mudColAdd">+ কলাম</button>
                            <button type="button" class="mud-rbtn" id="mudColDel">− কলাম</button>
                            <button type="button" class="mud-rbtn" id="mudBorders" title="টেবিলের বর্ডার চালু/বন্ধ করুন">বর্ডার</button>
                            <button type="button" class="mud-rbtn mud-rbtn-danger" id="mudTableDel">টেবিল মুছুন</button>
                        </div>
                        <div class="mud-rgroup-label">টেবিল</div>
                    </div>
                </div>

                <div class="mud-rpanel" data-mud-panel="layout" hidden>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <span class="mud-rnote">A4</span>
                            <button type="button" class="mud-rbtn is-on" id="mudLetterhead" aria-pressed="true" title="সরকারি লেটারহেড দেখান বা লুকান">লেটারহেড লুকান</button>
                            <button type="button" class="mud-rbtn" id="mudPrint">প্রিন্ট</button>
                            <button type="button" class="mud-rbtn" id="mudDownload">HTML সেভ</button>
                            <?php if ($mudMode === 'prottoyon'): ?>
                            <label class="mud-lh-toggle" title="ছাপানো লেটারহেড প্যাডে প্রিন্টের জন্য লেটারহেড, রুল, ওয়াটারমার্ক ও ফুটার লুকানো থাকবে; লেখার জায়গা একই থাকবে">
                                <input type="checkbox" id="mudLhHide">
                                <span>লেটারহেড লুকান (প্যাডে প্রিন্টের জন্য)</span>
                            </label>
                            <?php endif; ?>
                        </div>
                        <div class="mud-rgroup-label">পেজ সেটআপ</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mud-desk">
            <div class="mud-ruler" aria-hidden="true"></div>
            <div class="mud-page" id="mudPage">
                <div class="mud-watermark" aria-hidden="true"></div>
                <header class="mud-letterhead">
                    <div class="mud-gov">
                        <p class="mud-bismillah">বিসমিল্লাহির রাহমানির রাহিম</p>
                        <p class="mud-republic">গণপ্রজাতন্ত্রী বাংলাদেশ সরকার</p>
                        <p class="mud-division">স্থানীয় সরকার বিভাগ</p>
                    </div>
                    <div class="mud-masthead">
                        <div class="mud-logo" role="img" aria-label="সরকারি লোগো"></div>
                        <h1 class="mud-union-name">২ নং বালুয়া ইউনিয়ন পরিষদ</h1>
                    </div>
                    <div class="mud-details">
                        <div class="mud-officer">
                            <p class="mud-name"><?= e($chairmanName) ?></p>
                            <p class="mud-post mud-post-role"><?= e($chairmanTitle) ?></p>
                            <p class="mud-post">২নং বালুয়া ইউনিয়ন পরিষদ</p>
                            <p class="mud-post">সোনাতলা, বগুড়া।</p>
                        </div>
                        <p class="mud-address">ডাকঘরঃ বালুয়াহাট, উপজেলা <span class="mud-colon">:</span> সোনাতলা, জেলা <span class="mud-colon">:</span> বগুড়া।</p>
                    </div>
                </header>
                <div class="mud-rule-wrap"><hr class="mud-rule"></div>
                <section class="mud-body" id="mudBody" contenteditable="true" aria-label="চিঠির বিষয়বস্তু"></section>
                <footer class="mud-footer" aria-hidden="true"></footer>
            </div>
        </div>

        <div class="mud-statusbar">
            <span class="mud-pagecount" id="mudPages">১ পেজ</span>
            <span class="mud-status" id="mudStatus" aria-live="polite"></span>
            <span class="mud-zoom">100%</span>
        </div>

        <?php if ($mudMode === 'reports'): ?>
        <div class="mud-modal" id="mudRegrepModal" hidden>
            <div class="mud-modal-box mud-rr-box" role="dialog" aria-modal="true" aria-labelledby="mudRegrepTitle">
                <div class="mud-modal-head">
                    <span id="mudRegrepTitle">জন্ম ও মৃত্যু নিবন্ধন পরিসংখ্যান — অটো রিপোর্ট</span>
                    <button type="button" class="mud-modal-close" id="mudRegrepClose" aria-label="বন্ধ করুন">✕</button>
                </div>
                <div class="mud-rr-body">
                    <label class="mud-rr-label" for="mudRrBirth">জন্ম নিবন্ধনের ডাটা</label>
                    <textarea id="mudRrBirth" class="mud-rr-text" placeholder="এখানে জন্ম নিবন্ধনের ডাটা পেস্ট করুন"></textarea>
                    <label class="mud-rr-label" for="mudRrDeath">মৃত্যু নিবন্ধনের ডাটা (ঐচ্ছিক)</label>
                    <textarea id="mudRrDeath" class="mud-rr-text" placeholder="এখানে মৃত্যু নিবন্ধনের ডাটা পেস্ট করুন"></textarea>
                    <div class="mud-rr-row">
                        <label class="mud-rr-field">শুরুর তারিখ <input type="date" id="mudRrFrom"></label>
                        <label class="mud-rr-field">শেষ তারিখ <input type="date" id="mudRrTo"></label>
                        <span class="mud-rr-sts" id="mudRrSts">
                            <label><input type="checkbox" value="REGISTERED" checked> নিবন্ধিত</label>
                            <label><input type="checkbox" value="APPLIED"> আবেদন করা</label>
                            <label><input type="checkbox" value="REJECTED"> বাতিল/প্রত্যাখ্যাত</label>
                        </span>
                    </div>
                    <p class="mud-rr-hint">তারিখ ফাঁকা রাখলে ডাটার সব তারিখ ধরা হবে। বয়স হিসাব হয় নিবন্ধনের তারিখ (২য় কলাম) ও জন্মতারিখ (৩য় কলাম) থেকে। লিঙ্গ নাম থেকে অনুমান করা হয়; বোঝা না গেলে নিচে বেছে দেওয়ার তালিকা আসবে। জন্মতারিখ নিবন্ধনের তারিখের পরে থাকলে সেই রেকর্ড ছকে বসবে না, সতর্কতায় নাম দেখাবে।</p>
                    <div class="mud-rr-unk" id="mudRrUnkBox" hidden>
                        <p class="mud-rr-unk-title">লিঙ্গ নির্ধারণ হয়নি (<span id="mudRrUnkN">০</span>টি) — বেছে নিন</p>
                        <div id="mudRrUnk"></div>
                    </div>
                    <p class="mud-rr-summary" id="mudRrSummary" aria-live="polite"></p>
                </div>
                <div class="mud-modal-acts">
                    <button type="button" class="mud-rbtn mud-rbtn-primary" id="mudRrGo">রিপোর্ট তৈরি করুন</button>
                    <button type="button" class="mud-rbtn" id="mudRrInsert" disabled>এডিটরে বসান</button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="mud-modal" id="mudModal" hidden>
            <div class="mud-modal-box" role="dialog" aria-modal="true" aria-labelledby="mudModalTitle">
                <div class="mud-modal-head">
                    <span id="mudModalTitle"><?= e($mudMode === 'reports' ? 'সংরক্ষিত রিপোর্ট ও চিঠি' : 'সংরক্ষিত সনদ ও চিঠি') ?></span>
                    <button type="button" class="mud-modal-close" id="mudModalClose" aria-label="বন্ধ করুন">✕</button>
                </div>
                <div class="mud-modal-info" id="mudModalInfo"></div>
                <div class="mud-modal-acts" id="mudModalActs"></div>
                <label class="mud-sr-only" for="mudFilter">রেকর্ড ফিল্টার</label><input type="text" class="mud-modal-filter" id="mudFilter" placeholder="ফিল্টার (নম্বর / নাম / বিষয়)">
                <div class="mud-modal-list" id="mudListBox"></div>
                <input type="file" id="mudImportFile" accept=".json,application/json" hidden>
            </div>
        </div>
        <div class="mud-modal" id="mudSerialPrompt" hidden>
            <div class="mud-modal-box mud-modal-box-sm" role="dialog" aria-modal="true" aria-labelledby="mudSerialPromptTitle">
                <div class="mud-modal-head">
                    <span id="mudSerialPromptTitle">স্মারক নম্বর</span>
                    <button type="button" class="mud-modal-close" id="mudSerialPromptClose" aria-label="বন্ধ করুন">✕</button>
                </div>
                <div class="mud-prompt-body">
                    <div class="mud-prompt-icon" aria-hidden="true">i</div>
                    <div class="mud-prompt-text" id="mudSerialPromptText">এই নথিতে নতুন স্মারক নম্বর যোগ করবেন, নাকি বাদ দেবেন?</div>
                </div>
                <div class="mud-prompt-acts">
                    <button type="button" class="mud-rbtn mud-rbtn-primary" id="mudSerialPromptAdd">স্মারক যোগ করুন</button>
                    <button type="button" class="mud-rbtn" id="mudSerialPromptSkip">বাদ দিন</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="mudConfig"><?= $configJson ?></script>
