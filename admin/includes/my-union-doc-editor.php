<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/my_union.php';

$mudMode = $mudMode ?? 'prottoyon';
$mudLabel = $mudLabel ?? 'Offline Prottoyon';
$mudSubtitle = $mudSubtitle ?? 'সনদ, প্রত্যয়ন ও প্রতিবেদন তৈরি করুন';
$mudIcon = $mudIcon ?? 'id';
$mudTemplatesLabel = $mudTemplatesLabel ?? 'Templates';

$profile = repdoc_union_profile();
$chairmanName = (string) ($profile['name'] ?? '');
$chairmanTitle = (string) ($profile['title'] ?? '');
if (!preg_match('/[\x{0980}-\x{09FF}]/u', $chairmanName)) $chairmanName = 'মো: আব্দুর রাজ্জাক';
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
            <h1>My Union – <?= e($mudLabel) ?></h1>
            <p><?= e($mudSubtitle) ?></p>
        </div>
        <nav class="muf-crumb-pill" aria-label="Breadcrumb">
            <a href="index.php" aria-label="Dashboard"><?= muf_icon('home') ?></a>
            <span class="muf-sep"><?= muf_icon('chevron') ?></span>
            <a href="my-union-chairman.php">My Union</a>
            <span class="muf-sep"><?= muf_icon('chevron') ?></span>
            <span class="muf-now"><?= e($mudLabel) ?></span>
        </nav>
    </div>

    <div class="mud-shell" id="mudShell" data-mode="<?= e($mudMode) ?>">
        <div class="mud-office">
            <div class="mud-titlebar">
                <div class="mud-qat">
                    <span class="mud-wordmark" aria-hidden="true">W</span>
                    <button type="button" class="mud-qat-btn" id="mudQatSave" title="Save (Ctrl+S)">Save</button>
                </div>
                <span class="mud-doc-title"><?= e($mudLabel) ?> - Word</span>
                <div class="mud-window-actions" aria-hidden="true"><span>—</span><span>□</span><span>×</span></div>
            </div>

            <div class="mud-ribbon-tabs" role="tablist" aria-label="Ribbon tabs">
                <button type="button" class="mud-rtab" data-mud-tab="file" role="tab" aria-selected="false">File</button>
                <button type="button" class="mud-rtab is-active" data-mud-tab="home" role="tab" aria-selected="true">Home</button>
                <button type="button" class="mud-rtab" data-mud-tab="insert" role="tab" aria-selected="false">Insert</button>
                <button type="button" class="mud-rtab" data-mud-tab="layout" role="tab" aria-selected="false">Page Layout</button>
                <span class="mud-rtab-spacer"></span>
                <span class="mud-ribbon-title"><?= e($mudLabel) ?></span>
            </div>

            <div class="mud-toolbar" role="toolbar" aria-label="Editing tools">
                <div class="mud-rpanel" data-mud-panel="file" hidden>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <button type="button" class="mud-rbtn mud-rbtn-primary" id="mudSave" title="Save (Ctrl+S)">Save</button>
                            <button type="button" class="mud-rbtn" id="mudList" title="Saved records and JSON backup">Records</button>
                            <button type="button" class="mud-rbtn" id="mudNew">New</button>
                        </div>
                        <div class="mud-rgroup-label">File</div>
                    </div>
                </div>

                <div class="mud-rpanel is-active" data-mud-panel="home">
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <button type="button" class="mud-rbtn" data-mud-cmd="undo" title="Undo">↶</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="redo" title="Redo">↷</button>
                        </div>
                        <div class="mud-rgroup-label">Undo</div>
                    </div>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <select id="mudFontSize" class="mud-rselect" title="Font size"></select>
                            <button type="button" class="mud-rbtn" data-mud-cmd="bold" title="Bold"><b>B</b></button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="italic" title="Italic"><i>I</i></button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="underline" title="Underline"><u>U</u></button>
                        </div>
                        <div class="mud-rgroup-label">Font</div>
                    </div>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <button type="button" class="mud-rbtn" data-mud-cmd="justifyLeft" title="Align left">Left</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="justifyCenter" title="Align center">Center</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="justifyRight" title="Align right">Right</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="justifyFull" title="Justify">Justify</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="insertUnorderedList" title="Bullet list">• List</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="insertOrderedList" title="Numbered list">1. List</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="outdent" title="Outdent">⇤</button>
                            <button type="button" class="mud-rbtn" data-mud-cmd="indent" title="Indent">⇥</button>
                        </div>
                        <div class="mud-rgroup-label">Paragraph</div>
                    </div>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <div class="mud-rsearch">
                                <input type="text" id="mudSearch" inputmode="numeric" placeholder="স্মারক নং" title="Search by serial">
                                <button type="button" class="mud-rbtn" id="mudSearchGo" title="Search">Find</button>
                            </div>
                        </div>
                        <div class="mud-rgroup-label">Editing</div>
                    </div>
                </div>

                <div class="mud-rpanel" data-mud-panel="insert" hidden>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <button type="button" class="mud-rbtn" id="mudSignature" title="Insert signature">Signature</button>
                        </div>
                        <div class="mud-rgroup-label">Text</div>
                    </div>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <select id="mudTemplate" class="mud-rselect" title="Insert a template"></select>
                            <button type="button" class="mud-rbtn" id="mudTemplateSave" title="Save current text as a template">Save template</button>
                        </div>
                        <div class="mud-rgroup-label">Templates</div>
                    </div>
                    <?php if ($mudMode === 'reports'): ?>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <button type="button" class="mud-rbtn mud-rbtn-primary" id="mudRegrepOpen" title="ডাটা পেস্ট করে মাসিক জন্ম-মৃত্যু পরিসংখ্যান অটো তৈরি করুন">অটো মাসিক রিপোর্ট</button>
                        </div>
                        <div class="mud-rgroup-label">Auto Report</div>
                    </div>
                    <?php endif; ?>
                    <div class="mud-rgroup mud-rgroup-wide">
                        <div class="mud-rgroup-body">
                            <label>Rows <input type="number" id="mudRows" min="1" max="30" value="3"></label>
                            <label>Cols <input type="number" id="mudCols" min="1" max="10" value="3"></label>
                            <button type="button" class="mud-rbtn" id="mudTableInsert">Insert table</button>
                            <button type="button" class="mud-rbtn" id="mudRowAdd">+ Row</button>
                            <button type="button" class="mud-rbtn" id="mudRowDel">− Row</button>
                            <button type="button" class="mud-rbtn" id="mudColAdd">+ Col</button>
                            <button type="button" class="mud-rbtn" id="mudColDel">− Col</button>
                            <button type="button" class="mud-rbtn" id="mudBorders" title="Toggle table borders">Borders</button>
                            <button type="button" class="mud-rbtn mud-rbtn-danger" id="mudTableDel">Delete table</button>
                        </div>
                        <div class="mud-rgroup-label">Table</div>
                    </div>
                </div>

                <div class="mud-rpanel" data-mud-panel="layout" hidden>
                    <div class="mud-rgroup">
                        <div class="mud-rgroup-body">
                            <span class="mud-rnote">A4</span>
                            <button type="button" class="mud-rbtn is-on" id="mudLetterhead" aria-pressed="true" title="Show or hide the official letterhead">Hide letterhead</button>
                            <button type="button" class="mud-rbtn" id="mudPrint">Print</button>
                            <button type="button" class="mud-rbtn" id="mudDownload">Save .html</button>
                            <?php if ($mudMode === 'prottoyon'): ?>
                            <label class="mud-lh-toggle" title="ছাপানো লেটারহেড প্যাডে প্রিন্টের জন্য লেটারহেড, রুল, ওয়াটারমার্ক ও ফুটার লুকানো থাকবে; লেখার জায়গা একই থাকবে">
                                <input type="checkbox" id="mudLhHide">
                                <span>লেটারহেড লুকান (প্যাডে প্রিন্টের জন্য)</span>
                            </label>
                            <?php endif; ?>
                        </div>
                        <div class="mud-rgroup-label">Page Setup</div>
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
            <span class="mud-pagecount" id="mudPages">1 page</span>
            <span class="mud-status" id="mudStatus" aria-live="polite"></span>
            <span class="mud-zoom">100%</span>
        </div>

        <?php if ($mudMode === 'reports'): ?>
        <div class="mud-modal" id="mudRegrepModal" hidden>
            <div class="mud-modal-box mud-rr-box" role="dialog" aria-modal="true" aria-labelledby="mudRegrepTitle">
                <div class="mud-modal-head">
                    <span id="mudRegrepTitle">জন্ম ও মৃত্যু নিবন্ধন পরিসংখ্যান — অটো রিপোর্ট</span>
                    <button type="button" class="mud-modal-close" id="mudRegrepClose" aria-label="Close">✕</button>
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
                            <label><input type="checkbox" value="REGISTERED" checked> REGISTERED</label>
                            <label><input type="checkbox" value="APPLIED"> APPLIED</label>
                            <label><input type="checkbox" value="REJECTED"> REJECTED</label>
                        </span>
                    </div>
                    <p class="mud-rr-hint">তারিখ ফাঁকা রাখলে ডাটার সব তারিখ ধরা হবে। বয়স হিসাব হয় নিবন্ধনের তারিখ (২য় কলাম) ও জন্মতারিখ (৩য় কলাম) থেকে। লিঙ্গ নাম থেকে অনুমান করা হয়; বোঝা না গেলে নিচে বেছে দেওয়ার তালিকা আসবে।</p>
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
                    <span id="mudModalTitle">সংরক্ষিত সনদ ও চিঠি</span>
                    <button type="button" class="mud-modal-close" id="mudModalClose" aria-label="Close">✕</button>
                </div>
                <div class="mud-modal-info" id="mudModalInfo"></div>
                <div class="mud-modal-acts" id="mudModalActs"></div>
                <input type="text" class="mud-modal-filter" id="mudFilter" placeholder="ফিল্টার (নম্বর / নাম / বিষয়)">
                <div class="mud-modal-list" id="mudListBox"></div>
                <input type="file" id="mudImportFile" accept=".json,application/json" hidden>
            </div>
        </div>
        <div class="mud-modal" id="mudSerialPrompt" hidden>
            <div class="mud-modal-box mud-modal-box-sm" role="dialog" aria-modal="true" aria-labelledby="mudSerialPromptTitle">
                <div class="mud-modal-head">
                    <span id="mudSerialPromptTitle">স্মারক নম্বর</span>
                    <button type="button" class="mud-modal-close" id="mudSerialPromptClose" aria-label="Close">✕</button>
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
