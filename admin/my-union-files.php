<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/my_union.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        repdoc_union_done('error', 'সেশন শেষ হয়ে গেছে — পেজ রিফ্রেশ করে আবার চেষ্টা করুন।', 'my-union-files.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    $rel = repdoc_union_normalize_path((string) ($_POST['path'] ?? ''));

    $filesRoot = repdoc_union_files_root();
    if (!is_dir($filesRoot) && !@mkdir($filesRoot, 0755, true)) {
        repdoc_union_done('error', 'স্টোরেজ ফোল্ডারে লেখা যাচ্ছে না।', 'my-union-files.php');
    }

    $currentDir = repdoc_union_resolve_path($rel);
    if ($currentDir === null || !is_dir($currentDir)) {
        $rel = '';
        $currentDir = repdoc_union_resolve_path('');
    }

    $back = 'my-union-files.php' . ($rel !== '' ? '?path=' . rawurlencode($rel) : '');

    if ($action === 'upload-files') {
        $result = repdoc_union_store_uploads($_FILES['files'] ?? [], $currentDir);
        $summary = repdoc_union_upload_result($result);
        repdoc_union_done($summary['type'], $summary['message'], $back);
    }

    if ($action === 'add-program') {
        $added = repdoc_union_program_add((string) ($_POST['program'] ?? ''));
        if (!$added['ok']) {
            repdoc_union_done('error', (string) ($added['error'] ?? 'প্রোগ্রাম যোগ করা যায়নি।'), 'my-union-files.php', 'program');
        }

        $type = 'ok';
        $message = 'প্রোগ্রাম যোগ হয়েছে: ' . $added['name'];
        $files = $_FILES['files'] ?? null;
        if (is_array($files) && isset($files['name'])) {
            $first = is_array($files['name']) ? (string) ($files['name'][0] ?? '') : (string) $files['name'];
            if ($first !== '') {
                $dir = repdoc_union_program_dir((string) $added['id']);
                if ($dir !== null) {
                    $summary = repdoc_union_upload_result(repdoc_union_store_uploads($files, $dir));
                    $message .= ' · ' . $summary['message'];
                    $type = $summary['type'] === 'error' ? 'warn' : $summary['type'];
                }
            }
        }
        repdoc_union_done($type, $message, 'my-union-files.php?program=' . rawurlencode((string) $added['id']));
    }

    if ($action === 'upload-program-files') {
        $id = (string) ($_POST['program_id'] ?? '');
        $dir = repdoc_union_program_dir($id);
        if ($dir === null) {
            repdoc_union_done('error', 'প্রোগ্রামটি পাওয়া যায়নি।', 'my-union-files.php');
        }
        $summary = repdoc_union_upload_result(repdoc_union_store_uploads($_FILES['files'] ?? [], $dir));
        repdoc_union_done($summary['type'], $summary['message'], 'my-union-files.php?program=' . rawurlencode($id));
    }

    if ($action === 'delete-program-file') {
        $id = (string) ($_POST['program_id'] ?? '');
        $dir = repdoc_union_program_dir($id);
        $file = repdoc_union_normalize_path((string) ($_POST['file'] ?? ''));
        if ($dir === null || $file === '' || str_contains($file, '/')) {
            repdoc_union_done('error', 'ফাইলটি পাওয়া যায়নি।', 'my-union-files.php');
        }
        $abs = realpath($dir . DIRECTORY_SEPARATOR . $file);
        if ($abs === false || !is_file($abs) || !str_starts_with($abs, $dir . DIRECTORY_SEPARATOR)) {
            repdoc_union_done('error', 'ফাইলটি পাওয়া যায়নি।', 'my-union-files.php');
        }
        if (!@unlink($abs)) {
            repdoc_union_done('error', 'ফাইলটি মুছে ফেলা যায়নি।', 'my-union-files.php');
        }
        repdoc_union_done('ok', 'ফাইল মুছে ফেলা হয়েছে: ' . basename($abs), 'my-union-files.php?program=' . rawurlencode($id));
    }

    if ($action === 'delete-program') {
        $id = (string) ($_POST['program_id'] ?? '');
        $programs = repdoc_union_programs();
        $name = '';
        foreach ($programs as $program) {
            if ($program['id'] === $id) {
                $name = $program['name'];
                break;
            }
        }
        if ($name === '' || !repdoc_union_program_remove($id)) {
            repdoc_union_done('error', 'প্রোগ্রামটি পাওয়া যায়নি।', 'my-union-files.php');
        }
        repdoc_union_done('ok', 'প্রোগ্রাম মুছে ফেলা হয়েছে: ' . $name, 'my-union-files.php');
    }

    if ($action === 'mkdir') {
        $name = repdoc_union_safe_name((string) ($_POST['folder'] ?? ''));
        if ($name === '') {
            repdoc_union_done('error', 'এই ফোল্ডারের নাম ব্যবহার করা যাচ্ছে না — অন্য নাম দিন।', $back, 'folder');
        }
        $target = $currentDir . '/' . $name;
        if (file_exists($target)) {
            repdoc_union_done('error', 'এই নামে একটি ফাইল বা ফোল্ডার আগেই আছে।', $back, 'folder');
        }
        if (!@mkdir($target, 0755)) {
            repdoc_union_done('error', 'ফোল্ডার তৈরি করা যায়নি।', $back, 'folder');
        }
        repdoc_union_done('ok', 'ফোল্ডার তৈরি হয়েছে: ' . $name, $back);
    }

    if ($action === 'delete') {
        $targetRel = repdoc_union_normalize_path((string) ($_POST['target'] ?? ''));
        $target = repdoc_union_resolve_path($targetRel);
        if ($targetRel === '' || $target === null || $target === repdoc_union_files_root()) {
            repdoc_union_done('error', 'মুছে ফেলার মতো কিছু পাওয়া যায়নি।', $back);
        }
        $wasDir = is_dir($target);
        $name = basename($target);
        if (!repdoc_union_delete_tree($target)) {
            repdoc_union_done('error', 'মুছে ফেলা যায়নি: ' . $name, $back);
        }
        $parent = strpos($targetRel, '/') !== false ? substr($targetRel, 0, strrpos($targetRel, '/')) : '';
        $parentUrl = 'my-union-files.php' . ($parent !== '' ? '?path=' . rawurlencode($parent) : '');
        repdoc_union_done('ok', ($wasDir ? 'ফোল্ডার মুছে ফেলা হয়েছে: ' : 'ফাইল মুছে ফেলা হয়েছে: ') . $name, $parentUrl);
    }

    if ($action === 'delete-many') {
        $targets = $_POST['targets'] ?? [];
        if (!is_array($targets)) $targets = [];
        $doneCount = 0;
        $failed = 0;
        foreach ($targets as $item) {
            $targetRel = repdoc_union_normalize_path((string) $item);
            $target = repdoc_union_resolve_path($targetRel);
            if ($targetRel === '' || $target === null || $target === repdoc_union_files_root() || !file_exists($target)) {
                $failed++;
                continue;
            }
            if (repdoc_union_delete_tree($target)) {
                $doneCount++;
            } else {
                $failed++;
            }
        }
        $message = repdoc_union_bn_digits((string) $doneCount) . 'টি আইটেম মুছে ফেলা হয়েছে';
        if ($failed > 0) $message .= ' · ' . repdoc_union_bn_digits((string) $failed) . 'টি ব্যর্থ';
        repdoc_union_done($failed > 0 ? 'warn' : 'ok', $message, $back);
    }

    if ($action === 'move') {
        $targetRel = repdoc_union_normalize_path((string) ($_POST['target'] ?? ''));
        $destRaw = (string) ($_POST['dest'] ?? '');
        $destRel = $destRaw === '__root__' ? '' : repdoc_union_normalize_path($destRaw);
        $source = repdoc_union_resolve_path($targetRel);
        $destDir = repdoc_union_resolve_path($destRel);
        if ($targetRel === '' || $source === null || !file_exists($source) || $source === repdoc_union_files_root()) {
            repdoc_union_done('error', 'আইটেমটি পাওয়া যায়নি।', $back);
        }
        if ($destDir === null || !is_dir($destDir)) {
            repdoc_union_done('error', 'গন্তব্য ফোল্ডার পাওয়া যায়নি।', $back, 'dest');
        }
        $sourceReal = realpath($source);
        $destReal = realpath($destDir);
        if ($sourceReal === false || $destReal === false) {
            repdoc_union_done('error', 'পথ খুঁজে পাওয়া যায়নি।', $back);
        }
        if (is_dir($sourceReal) && ($destReal === $sourceReal || str_starts_with($destReal . DIRECTORY_SEPARATOR, $sourceReal . DIRECTORY_SEPARATOR))) {
            repdoc_union_done('error', 'ফোল্ডারকে তার নিজের ভেতরে সরানো যাবে না।', $back, 'dest');
        }
        $targetAbs = $destDir . DIRECTORY_SEPARATOR . basename($source);
        if (file_exists($targetAbs)) {
            repdoc_union_done('error', 'গন্তব্যে “' . basename($source) . '” নামে একটি আইটেম আগেই আছে।', $back, 'dest');
        }
        if (!@rename($source, $targetAbs)) {
            repdoc_union_done('error', 'সরানো যায়নি: ' . basename($source), $back);
        }
        repdoc_union_done('ok', 'সরানো হয়েছে: ' . basename($source), $back);
    }

    redirect('my-union-files.php');
}

$path = repdoc_union_normalize_path((string) ($_GET['path'] ?? ''));
$currentDir = repdoc_union_resolve_path($path);
if ($currentDir === null || !is_dir($currentDir)) {
    $path = '';
    $currentDir = repdoc_union_resolve_path('');
}

$entries = [];
if ($currentDir !== null) {
    foreach ((array) @scandir($currentDir) as $item) {
        if ($item === '.' || $item === '..' || str_starts_with((string) $item, '.')) continue;
        $abs = $currentDir . DIRECTORY_SEPARATOR . $item;
        $entries[] = [
            'name'  => (string) $item,
            'dir'   => is_dir($abs),
            'size'  => is_file($abs) ? (int) filesize($abs) : 0,
            'mtime' => (int) @filemtime($abs),
        ];
    }
    usort($entries, static function (array $a, array $b): int {
        if ($a['dir'] !== $b['dir']) return $a['dir'] ? -1 : 1;
        return strcasecmp($a['name'], $b['name']);
    });
}

$programs = array_reverse(repdoc_union_programs());
foreach ($programs as &$program) {
    $program['files'] = repdoc_union_program_files((string) $program['id']);
}
unset($program);

$activeProgram = null;
$programId = repdoc_union_normalize_path((string) ($_GET['program'] ?? ''));
foreach ($programs as $program) {
    if ($program['id'] === $programId) {
        $activeProgram = $program;
        break;
    }
}

$folderOptions = ['' => 'ফাইল (মূল ফোল্ডার)'];
$filesRoot = repdoc_union_files_root();
if (is_dir($filesRoot)) {
    try {
        $dirIterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($filesRoot, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($dirIterator as $dirInfo) {
            if (!$dirInfo->isDir()) continue;
            $abs = str_replace('\\', '/', $dirInfo->getPathname());
            $relDir = ltrim(substr($abs, strlen(str_replace('\\', '/', $filesRoot))), '/');
            if ($relDir !== '') $folderOptions[$relDir] = $relDir;
        }
    } catch (Throwable $e) {
    }
}

$crumbNow = $activeProgram !== null ? $activeProgram['name'] : ($path !== '' ? basename($path) : 'প্রোগ্রামসমূহ');


admin_page_start('আমার ইউনিয়ন — ফাইলসমূহ', 'my-union-files.php');
admin_notice();
?>

<div class="admin-pill-tab" role="tablist" aria-label="আমার ইউনিয়ন">
    <a href="my-union.php" role="tab" aria-selected="false">ওভারভিউ</a>
    <a href="my-union.php?tab=staff" role="tab" aria-selected="false">স্টাফ</a>
    <a class="is-active" href="my-union-files.php" role="tab" aria-selected="true">ফাইলসমূহ</a>
</div>


<div class="muf-page" id="muFiles">
    <div class="muf-head">
        <div class="muf-head-icon"><?= muf_icon('folder') ?></div>
        <div class="muf-head-text">
            <h1>আমার ইউনিয়ন – ফাইলসমূহ</h1>
            <p>আপনার ইউনিয়নের সকল ফাইল এখানে পরিচালনা করুন</p>
        </div>
        <nav class="muf-crumb-pill" aria-label="ব্রেডক্রাম্ব">
            <a href="my-union-files.php" data-mu-nav aria-label="ফাইলের মূল পেজ"><?= muf_icon('home') ?></a>
            <?php if ($activeProgram !== null || $path !== ''): ?>
                <a href="my-union-files.php" data-mu-nav>প্রোগ্রামসমূহ</a>
                <span class="muf-sep"><?= muf_icon('chevron') ?></span>
                <span class="muf-now"><?= e($crumbNow) ?></span>
            <?php else: ?>
                <span class="muf-sep"><?= muf_icon('chevron') ?></span>
                <span class="muf-now">প্রোগ্রামসমূহ</span>
            <?php endif; ?>
        </nav>
    </div>

    <?php if ($activeProgram !== null): ?>
        <div class="muf-card">
            <div class="muf-detail-head">
                <span class="muf-tile muf-tile-cyan"><?= muf_icon('file') ?></span>
                <h2 class="muf-card-title"><?= e($activeProgram['name']) ?></h2>
                <div class="muf-detail-actions">
                    <a class="muf-btn muf-btn-outline" href="my-union-files.php" data-mu-nav>সব প্রোগ্রাম</a>
                    <form method="post" data-live action="my-union-files.php" data-confirm="“<?= e($activeProgram['name']) ?>” প্রোগ্রাম ও এর সব ফাইল মুছে ফেলবেন? এটি ফেরত আনা যাবে না।" data-confirm-danger>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete-program">
                        <input type="hidden" name="program_id" value="<?= e($activeProgram['id']) ?>">
                        <button type="submit" class="muf-btn muf-btn-danger"><?= muf_icon('trash') ?> প্রোগ্রাম মুছুন</button>
                    </form>
                </div>
            </div>

            <div class="muf-toolbar">
                <form method="post" data-live action="my-union-files.php" enctype="multipart/form-data" class="muf-upgroup">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="upload-program-files">
                    <input type="hidden" name="program_id" value="<?= e($activeProgram['id']) ?>">
                    <span class="muf-tool-label">ফাইল যোগ করুন — ছবি, PDF, Word/Excel/PowerPoint, zip বা txt — প্রতিটি সর্বোচ্চ ২০ MB</span>
                    <label class="muf-filepick">
                        <input class="muf-file-input" type="file" name="files[]" multiple required aria-label="আপলোডের ফাইল বাছুন" onchange="var n=this.parentNode.querySelector('.muf-filepick-name');if(n){n.textContent=this.files.length>1?this.files.length+'টি ফাইল':(this.files.length?this.files[0].name:'কোনো ফাইল বাছাই করা হয়নি');}">
                        <span class="muf-filepick-btn">ফাইল বাছুন</span>
                        <span class="muf-filepick-name">কোনো ফাইল বাছাই করা হয়নি</span>
                    </label>
                    <button type="submit" class="muf-btn muf-btn-primary"><?= muf_icon('cloud') ?> ফাইল আপলোড</button>
                </form>
            </div>

            <?php if ($activeProgram['files'] === []): ?>
                <div class="muf-empty">এই প্রোগ্রামে এখনো কোনো ফাইল নেই।</div>
            <?php else: ?>
                <div class="muf-table-wrap">
                    <table class="muf-table">
                        <thead><tr><th>ফাইল</th><th>আকার</th><th>পরিবর্তন</th><th><span class="muf-sr-only">অ্যাকশন</span></th></tr></thead>
                        <tbody>
                        <?php foreach ($activeProgram['files'] as $file): ?>
                            <tr>
                                <td>
                                    <span class="muf-name">
                                        <?= muf_icon('file', 'muf-svg is-file') ?><?= e($file['name']) ?>
                                    </span>
                                </td>
                                <td class="muf-size"><?= e(repdoc_union_human_size($file['size'])) ?></td>
                                <td class="muf-mod"><?= $file['mtime'] > 0 ? e(repdoc_union_bn_digits(date('d-m-Y H:i', $file['mtime']))) : '—' ?></td>
                                <td class="muf-actions-cell">
                                    <div class="muf-menu-wrap">
                                        <button type="button" class="muf-kebab" data-muf-menu aria-label="অ্যাকশন" aria-haspopup="true" aria-expanded="false"><?= muf_icon('dots') ?></button>
                                        <div class="muf-menu" hidden>
                                            <a class="muf-menu-item" href="my-union-file.php?kind=program&amp;id=<?= e(rawurlencode($activeProgram['id'])) ?>&amp;file=<?= e(rawurlencode($file['name'])) ?>"><?= muf_icon('download') ?> ডাউনলোড</a>
                                            <form method="post" data-live action="my-union-files.php" data-confirm="“<?= e($file['name']) ?>” ফাইলটি মুছে ফেলবেন? এটি ফেরত আনা যাবে না।" data-confirm-danger>
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete-program-file">
                                                <input type="hidden" name="program_id" value="<?= e($activeProgram['id']) ?>">
                                                <input type="hidden" name="file" value="<?= e($file['name']) ?>">
                                                <button type="submit" class="muf-menu-item is-danger"><?= muf_icon('trash') ?> মুছুন</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="muf-card">
            <div class="muf-tabs" role="tablist" aria-label="প্রোগ্রাম দেখার ধরন">
                <button type="button" class="muf-tab is-active" data-muf-tab="cards" role="tab" aria-selected="true"><?= muf_icon('grid') ?> কার্ড</button>
                <button type="button" class="muf-tab" data-muf-tab="list" role="tab" aria-selected="false"><?= muf_icon('list') ?> তালিকা</button>
            </div>

            <form class="muf-addform" id="mufAddForm" method="post" data-live action="my-union-files.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add-program">
                <div class="muf-field">
                    <label for="mufProgramName">প্রোগ্রামের নাম</label>
                    <input class="muf-input" id="mufProgramName" type="text" name="program" maxlength="120" placeholder="প্রোগ্রামের নাম লিখুন" required>
                </div>
                <div class="muf-field">
                    <span class="muf-tool-label" id="mufRelatedLabel">সংশ্লিষ্ট ফাইল — ছবি, PDF, Word/Excel/PowerPoint, zip বা txt — প্রতিটি সর্বোচ্চ ২০ MB</span>
                    <label class="muf-filepick">
                        <input class="muf-file-input" type="file" name="files[]" multiple aria-labelledby="mufRelatedLabel" onchange="var n=this.parentNode.querySelector('.muf-filepick-name');if(n){n.textContent=this.files.length>1?this.files.length+'টি ফাইল':(this.files.length?this.files[0].name:'কোনো ফাইল বাছাই করা হয়নি');}">
                        <span class="muf-filepick-btn">ফাইল বাছুন</span>
                        <span class="muf-filepick-name">কোনো ফাইল বাছাই করা হয়নি</span>
                    </label>
                </div>
                <button type="submit" class="muf-btn muf-btn-primary"><?= muf_icon('plus') ?> প্রোগ্রাম যোগ করুন</button>
            </form>
        </div>

        <div class="muf-card" id="mufProgCards">
            <div class="muf-card-head">
                <span class="muf-tile muf-tile-cyan"><?= muf_icon('file') ?></span>
                <h2 class="muf-card-title">প্রোগ্রামসমূহ <span>(<?= e(repdoc_union_bn_digits((string) count($programs))) ?>)</span></h2>
                <button type="button" class="muf-viewall" data-muf-tab-go="list">সব দেখুন <?= muf_icon('arrow') ?></button>
            </div>

            <?php if ($programs === []): ?>
                <div class="muf-empty">এখনো কোনো প্রোগ্রাম নেই — উপরে প্রথমটি যোগ করুন।</div>
            <?php else: ?>
                <?php foreach (array_slice($programs, 0, 3) as $program): ?>
                    <div class="muf-prog">
                        <span class="muf-prog-icon"><?= muf_icon('file') ?></span>
                        <div class="muf-prog-body">
                            <p class="muf-prog-name"><?= e($program['name']) ?></p>
                            <div class="muf-prog-meta">
                                <?= muf_icon('calendar') ?>
                                <?= e(repdoc_union_bn_digits((string) count($program['files']))) ?>টি ফাইল • তৈরি <?= (int) $program['created'] > 0 ? e(repdoc_union_bn_digits(date('d-m-Y', (int) $program['created']))) : '—' ?>
                            </div>
                        </div>
                        <div class="muf-prog-actions">
                            <a class="muf-open" href="my-union-files.php?program=<?= e(rawurlencode($program['id'])) ?>" data-mu-nav>খুলুন <?= muf_icon('external') ?></a>
                            <div class="muf-menu-wrap">
                                <button type="button" class="muf-kebab" data-muf-menu aria-label="অ্যাকশন" aria-haspopup="true" aria-expanded="false"><?= muf_icon('dots') ?></button>
                                <div class="muf-menu" hidden>
                                    <a class="muf-menu-item" href="my-union-files.php?program=<?= e(rawurlencode($program['id'])) ?>" data-mu-nav><?= muf_icon('external') ?> খুলুন</a>
                                    <form method="post" data-live action="my-union-files.php" data-confirm="“<?= e($program['name']) ?>” প্রোগ্রাম ও এর সব ফাইল মুছে ফেলবেন? এটি ফেরত আনা যাবে না।" data-confirm-danger>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete-program">
                                        <input type="hidden" name="program_id" value="<?= e($program['id']) ?>">
                                        <button type="submit" class="muf-menu-item is-danger"><?= muf_icon('trash') ?> প্রোগ্রাম মুছুন</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="muf-card" id="mufProgList" hidden>
            <div class="muf-card-head">
                <span class="muf-tile muf-tile-cyan"><?= muf_icon('file') ?></span>
                <h2 class="muf-card-title">সব প্রোগ্রাম <span>(<?= e(repdoc_union_bn_digits((string) count($programs))) ?>)</span></h2>
                <button type="button" class="muf-viewall" data-muf-tab-go="cards">কার্ড ভিউ <?= muf_icon('grid') ?></button>
            </div>
            <?php if ($programs === []): ?>
                <div class="muf-empty">এখনো কোনো প্রোগ্রাম নেই।</div>
            <?php else: ?>
                <div class="muf-table-wrap">
                    <table class="muf-table">
                        <thead><tr><th>প্রোগ্রাম</th><th>ফাইল</th><th>তৈরি</th><th><span class="muf-sr-only">অ্যাকশন</span></th></tr></thead>
                        <tbody>
                        <?php foreach ($programs as $program): ?>
                            <tr>
                                <td>
                                    <a class="muf-name" href="my-union-files.php?program=<?= e(rawurlencode($program['id'])) ?>" data-mu-nav>
                                        <?= muf_icon('file', 'muf-svg is-file') ?><?= e($program['name']) ?>
                                    </a>
                                </td>
                                <td class="muf-size"><?= e(repdoc_union_bn_digits((string) count($program['files']))) ?></td>
                                <td class="muf-mod"><?= (int) $program['created'] > 0 ? e(repdoc_union_bn_digits(date('d-m-Y', (int) $program['created']))) : '—' ?></td>
                                <td class="muf-actions-cell">
                                    <div class="muf-menu-wrap">
                                        <button type="button" class="muf-kebab" data-muf-menu aria-label="অ্যাকশন" aria-haspopup="true" aria-expanded="false"><?= muf_icon('dots') ?></button>
                                        <div class="muf-menu" hidden>
                                            <a class="muf-menu-item" href="my-union-files.php?program=<?= e(rawurlencode($program['id'])) ?>" data-mu-nav><?= muf_icon('external') ?> খুলুন</a>
                                            <form method="post" data-live action="my-union-files.php" data-confirm="“<?= e($program['name']) ?>” প্রোগ্রাম ও এর সব ফাইল মুছে ফেলবেন? এটি ফেরত আনা যাবে না।" data-confirm-danger>
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete-program">
                                                <input type="hidden" name="program_id" value="<?= e($program['id']) ?>">
                                                <button type="submit" class="muf-menu-item is-danger"><?= muf_icon('trash') ?> প্রোগ্রাম মুছুন</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="muf-card muf-files-card" id="mufFilesCard">
            <div class="muf-card-head">
                <span class="muf-tile muf-tile-purple"><?= muf_icon('folder') ?></span>
                <h2 class="muf-card-title">ফাইলসমূহ <span>(<?= e(repdoc_union_bn_digits((string) count($entries))) ?>টি)</span></h2>
                <button type="button" class="muf-newfolder" data-muf-newfolder><?= muf_icon('folder-plus') ?> নতুন ফোল্ডার</button>
            </div>

            <div class="muf-toolbar">
                <form method="post" data-live action="my-union-files.php" enctype="multipart/form-data" class="muf-upgroup">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="upload-files">
                    <input type="hidden" name="path" value="<?= e($path) ?>">
                    <span class="muf-tool-label">ফাইল আপলোড করুন — ছবি, PDF, Word/Excel/PowerPoint, zip বা txt — প্রতিটি সর্বোচ্চ ২০ MB</span>
                    <label class="muf-filepick">
                        <input class="muf-file-input" type="file" name="files[]" multiple required aria-label="আপলোডের ফাইল বাছুন" onchange="var n=this.parentNode.querySelector('.muf-filepick-name');if(n){n.textContent=this.files.length>1?this.files.length+'টি ফাইল':(this.files.length?this.files[0].name:'কোনো ফাইল বাছাই করা হয়নি');}">
                        <span class="muf-filepick-btn">ফাইল বাছুন</span>
                        <span class="muf-filepick-name">কোনো ফাইল বাছাই করা হয়নি</span>
                    </label>
                </form>

                <button type="submit" form="" class="muf-btn muf-btn-primary" data-muf-upload-trigger><?= muf_icon('cloud') ?> আপলোড</button>

                <label class="muf-sr-only" for="mufFolderName">নতুন ফোল্ডারের নাম</label><input class="muf-input" id="mufFolderName" type="text" name="folder" form="mufMkdirForm" maxlength="120" placeholder="ফোল্ডারের নাম লিখুন" required>
                <button type="submit" form="mufMkdirForm" class="muf-btn muf-btn-outline"><?= muf_icon('folder-plus') ?> ফোল্ডার তৈরি করুন</button>
            </div>

            <form id="mufMkdirForm" method="post" data-live action="my-union-files.php" hidden>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="mkdir">
                <input type="hidden" name="path" value="<?= e($path) ?>">
            </form>

            <?php if ($path !== ''): ?>
                <div class="muf-path">
                    <a href="my-union-files.php" data-mu-nav>ফাইলসমূহ</a>
                    <?php
                    $crumbRel = '';
                    foreach (explode('/', $path) as $crumbPart):
                        $crumbRel = $crumbRel === '' ? $crumbPart : $crumbRel . '/' . $crumbPart;
                    ?>
                        <span class="muf-sep">/</span>
                        <a href="my-union-files.php?path=<?= e(rawurlencode($crumbRel)) ?>" data-mu-nav><?= e($crumbPart) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="muf-bulk">
                <span><span data-muf-count>০</span>টি বাছাই করা</span>
                <button type="submit" form="mufBulkForm" class="muf-btn muf-btn-danger"><?= muf_icon('trash') ?> বাছাই করা মুছুন</button>
                <button type="button" class="muf-btn muf-btn-ghost" data-muf-cancel>বাতিল</button>
            </div>

            <?php if ($entries === []): ?>
                <div class="muf-empty">এখানে এখনো কোনো ফাইল বা ফোল্ডার নেই।</div>
            <?php else: ?>
                <div class="muf-table-wrap">
                    <table class="muf-table" id="mufFilesTable">
                        <thead>
                            <tr>
                                <th class="muf-check"></th>
                                <th><button type="button" class="muf-sort" data-muf-sort="name">নাম <span class="muf-arrow">↕</span></button></th>
                                <th><button type="button" class="muf-sort" data-muf-sort="type">ধরন <span class="muf-arrow">↕</span></button></th>
                                <th><button type="button" class="muf-sort" data-muf-sort="size">আকার <span class="muf-arrow">↕</span></button></th>
                                <th><button type="button" class="muf-sort" data-muf-sort="mtime">পরিবর্তন <span class="muf-arrow">↕</span></button></th>
                                <th><button type="button" class="muf-kebab" data-muf-selectall aria-label="একাধিক বাছাই করুন"><?= muf_icon('dots') ?></button></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($entries as $entry):
                            $entryRel = $path === '' ? $entry['name'] : $path . '/' . $entry['name'];
                            $entryType = $entry['dir'] ? 'folder' : strtolower((string) pathinfo($entry['name'], PATHINFO_EXTENSION));
                            $entryDownload = 'my-union-file.php?path=' . rawurlencode($entryRel);
                        ?>
                            <tr data-name="<?= e(mb_strtolower($entry['name'])) ?>" data-type="<?= e($entryType !== '' ? $entryType : 'file') ?>" data-size="<?= (int) $entry['size'] ?>" data-mtime="<?= (int) $entry['mtime'] ?>">
                                <td class="muf-check"><input class="muf-checkbox" type="checkbox" name="targets[]" value="<?= e($entryRel) ?>" form="mufBulkForm" aria-label="“<?= e($entry['name']) ?>” বাছাই করুন"></td>
                                <td>
                                    <?php if ($entry['dir']): ?>
                                        <a class="muf-name" href="my-union-files.php?path=<?= e(rawurlencode($entryRel)) ?>" data-mu-nav>
                                            <?= muf_icon('folder', 'muf-svg is-folder') ?><?= e($entry['name']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="muf-name"><?= muf_icon('file', 'muf-svg is-file') ?><?= e($entry['name']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="muf-type">
                                        <?php if ($entry['dir']): ?>
                                            <?= muf_icon('folder', 'muf-svg is-folder') ?> ফোল্ডার
                                        <?php else: ?>
                                            <?= muf_icon('file', 'muf-svg is-file') ?> <?= e(strtoupper((string) pathinfo($entry['name'], PATHINFO_EXTENSION)) ?: 'ফাইল') ?>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td class="muf-size"><?= $entry['dir'] ? '—' : e(repdoc_union_human_size($entry['size'])) ?></td>
                                <td class="muf-mod"><?= $entry['mtime'] > 0 ? e(repdoc_union_bn_digits(date('d-m-Y H:i', $entry['mtime']))) : '—' ?></td>
                                <td class="muf-actions-cell">
                                    <div class="muf-menu-wrap">
                                        <button type="button" class="muf-kebab" data-muf-menu aria-label="অ্যাকশন" aria-haspopup="true" aria-expanded="false"><?= muf_icon('dots') ?></button>
                                        <div class="muf-menu" hidden>
                                            <form method="post" data-live action="my-union-files.php" data-confirm="“<?= e($entry['name']) ?>” <?= $entry['dir'] ? 'ফোল্ডার ও ভেতরের সবকিছু' : 'ফাইলটি' ?> মুছে ফেলবেন? এটি ফেরত আনা যাবে না।" data-confirm-danger>
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="path" value="<?= e($path) ?>">
                                                <input type="hidden" name="target" value="<?= e($entryRel) ?>">
                                                <button type="submit" class="muf-menu-item is-danger"><?= muf_icon('trash') ?> মুছুন</button>
                                            </form>
                                            <button type="button" class="muf-menu-item" data-muf-move="<?= e($entryRel) ?>"><?= muf_icon('move') ?> ফোল্ডারে সরান</button>
                                            <?php if ($entry['dir']): ?>
                                                <span class="muf-menu-item is-disabled"><?= muf_icon('download') ?> ডাউনলোড</span>
                                            <?php else: ?>
                                                <a class="muf-menu-item" href="<?= e($entryDownload) ?>"><?= muf_icon('download') ?> ডাউনলোড</a>
                                            <?php endif; ?>
                                            <button type="button" class="muf-menu-item" data-muf-select="<?= e($entryRel) ?>"><?= muf_icon('check') ?> একাধিক বাছাই</button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <form id="mufBulkForm" method="post" data-live action="my-union-files.php" hidden data-confirm="বাছাই করা আইটেমগুলো মুছে ফেলবেন? এটি ফেরত আনা যাবে না।" data-confirm-danger>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete-many">
                <input type="hidden" name="path" value="<?= e($path) ?>">
            </form>
        </div>
    <?php endif; ?>

    <div class="muf-modal" id="mufMoveModal" hidden>
        <div class="muf-modal-backdrop" data-muf-close></div>
        <div class="muf-modal-card" role="dialog" aria-modal="true" aria-labelledby="mufMoveTitle">
            <h3 id="mufMoveTitle">ফোল্ডারে সরান</h3>
            <p>গন্তব্য বেছে নিন: <strong data-muf-move-name></strong></p>
            <form method="post" data-live action="my-union-files.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="move">
                <input type="hidden" name="path" value="<?= e($path) ?>">
                <input type="hidden" name="target" value="" data-muf-move-target>
                <label class="muf-field">
                    <span class="muf-tool-label">গন্তব্য ফোল্ডার</span>
                    <select class="muf-select" name="dest" required>
                        <?php foreach ($folderOptions as $relDir => $label): ?>
                            <option value="<?= $relDir === '' ? '__root__' : e($relDir) ?>"<?= $relDir === $path ? ' disabled' : '' ?>><?= e($label) ?><?= $relDir === $path ? ' (বর্তমান ফোল্ডার)' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="muf-modal-actions">
                    <button type="button" class="muf-btn muf-btn-ghost" data-muf-close>বাতিল</button>
                    <button type="submit" class="muf-btn muf-btn-primary">সরান</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var host = document.getElementById('muFiles');
    if (!host) return;
    var busy = false;

    function load(url, push) {
        if (busy) return;
        busy = true;
        host.classList.add('is-busy');
        host.setAttribute('aria-busy', 'true');
        fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
            .then(function (r) { return r.text(); })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var next = doc.getElementById('muFiles');
                if (!next) { location.href = url; return; }
                host.innerHTML = next.innerHTML;
                if (push) history.pushState({ mu: url }, '', url);
            })
            .catch(function () { location.href = url; })
            .finally(function () {
                busy = false;
                host.classList.remove('is-busy');
                host.removeAttribute('aria-busy');
            });
    }

    function closeMenus() {
        host.querySelectorAll('.muf-menu:not([hidden])').forEach(function (menu) { menu.hidden = true; });
        host.querySelectorAll('[data-muf-menu][aria-expanded="true"]').forEach(function (btn) {
            btn.setAttribute('aria-expanded', 'false');
        });
    }
    function bnDigits(n) {
        return String(n).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; });
    }

    function setTab(name) {
        host.querySelectorAll('[data-muf-tab]').forEach(function (tab) {
            var active = tab.getAttribute('data-muf-tab') === name;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        var add = host.querySelector('#mufAddForm');
        var cards = host.querySelector('#mufProgCards');
        var list = host.querySelector('#mufProgList');
        if (add) add.hidden = name !== 'cards';
        if (cards) cards.hidden = name !== 'cards';
        if (list) list.hidden = name !== 'list';
    }

    function updateCount() {
        var card = host.querySelector('#mufFilesCard');
        var counter = host.querySelector('[data-muf-count]');
        if (!card || !counter) return;
        var count = card.querySelectorAll('.muf-checkbox:checked').length;
        counter.textContent = bnDigits(count);
        var bulk = host.querySelector('#mufBulkForm');
        if (bulk) bulk.setAttribute('data-confirm', 'বাছাই করা ' + bnDigits(count) + 'টি আইটেম মুছে ফেলবেন? এটি ফেরত আনা যাবে না।');
    }

    function setSelecting(on) {
        var card = host.querySelector('#mufFilesCard');
        if (!card) return;
        card.classList.toggle('is-selecting', on);
        if (!on) card.querySelectorAll('.muf-checkbox').forEach(function (box) { box.checked = false; });
        updateCount();
    }

    function sortTable(key) {
        var table = host.querySelector('#mufFilesTable');
        if (!table) return;
        var header = table.querySelector('[data-muf-sort="' + key + '"]');
        if (!header) return;
        var dir = header.getAttribute('data-dir') === 'asc' ? -1 : 1;
        table.querySelectorAll('[data-muf-sort]').forEach(function (btn) {
            btn.removeAttribute('data-dir');
            btn.classList.remove('is-active');
            var arrow = btn.querySelector('.muf-arrow');
            if (arrow) arrow.textContent = '↕';
        });
        header.setAttribute('data-dir', dir === 1 ? 'asc' : 'desc');
        header.classList.add('is-active');
        var arrow = header.querySelector('.muf-arrow');
        if (arrow) arrow.textContent = dir === 1 ? '↑' : '↓';
        var rows = Array.prototype.slice.call(table.tBodies[0].rows);
        rows.sort(function (a, b) {
            var x = a.getAttribute('data-' + key) || '';
            var y = b.getAttribute('data-' + key) || '';
            if (key === 'size' || key === 'mtime') return dir * (parseFloat(x) - parseFloat(y));
            return dir * x.localeCompare(y);
        });
        rows.forEach(function (row) { table.tBodies[0].appendChild(row); });
    }

    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh && res.url) load(res.url, true);
    });

    host.addEventListener('click', function (ev) {
        if (ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;

        var navLink = ev.target.closest('a[data-mu-nav]');
        if (navLink) {
            ev.preventDefault();
            load(navLink.href, true);
            return;
        }

        var tab = ev.target.closest('[data-muf-tab]');
        if (tab) {
            setTab(tab.getAttribute('data-muf-tab'));
            return;
        }

        var tabGo = ev.target.closest('[data-muf-tab-go]');
        if (tabGo) {
            setTab(tabGo.getAttribute('data-muf-tab-go'));
            return;
        }

        var trigger = ev.target.closest('[data-muf-menu]');
        if (trigger) {
            ev.preventDefault();
            var wrap = trigger.closest('.muf-menu-wrap');
            var menu = wrap ? wrap.querySelector('.muf-menu') : null;
            var wasOpen = menu && !menu.hidden;
            closeMenus();
            if (menu && !wasOpen) {
                menu.hidden = false;
                var rect = trigger.getBoundingClientRect();
                var width = menu.offsetWidth;
                var height = menu.offsetHeight;
                var left = Math.min(Math.max(12, rect.right - width), window.innerWidth - width - 12);
                var top = rect.bottom + 8;
                if (top + height > window.innerHeight - 12) top = Math.max(12, rect.top - height - 8);
                menu.style.left = left + 'px';
                menu.style.top = top + 'px';
                trigger.setAttribute('aria-expanded', 'true');
                var firstItem = menu.querySelector('a[href], button:not([disabled])');
                if (firstItem) firstItem.focus();
            }
            return;
        }

        if (!ev.target.closest('.muf-menu')) closeMenus();

        var sortBtn = ev.target.closest('[data-muf-sort]');
        if (sortBtn) {
            sortTable(sortBtn.getAttribute('data-muf-sort'));
            return;
        }

        var selectAll = ev.target.closest('[data-muf-selectall]');
        if (selectAll) {
            var filesCard = host.querySelector('#mufFilesCard');
            if (!filesCard) return;
            var entering = !filesCard.classList.contains('is-selecting');
            setSelecting(entering);
            if (entering) {
                filesCard.querySelectorAll('.muf-checkbox').forEach(function (box) { box.checked = true; });
                updateCount();
            }
            closeMenus();
            return;
        }

        var selectOne = ev.target.closest('[data-muf-select]');
        if (selectOne) {
            var value = selectOne.getAttribute('data-muf-select');
            setSelecting(true);
            var box = Array.prototype.slice.call(host.querySelectorAll('.muf-checkbox')).filter(function (item) { return item.value === value; })[0];
            if (box) box.checked = true;
            updateCount();
            closeMenus();
            return;
        }

        var cancel = ev.target.closest('[data-muf-cancel]');
        if (cancel) {
            setSelecting(false);
            return;
        }

        var moveBtn = ev.target.closest('[data-muf-move]');
        if (moveBtn) {
            var modal = host.querySelector('#mufMoveModal');
            if (!modal) return;
            var moveTarget = modal.querySelector('[data-muf-move-target]');
            var moveName = modal.querySelector('[data-muf-move-name]');
            if (moveTarget) moveTarget.value = moveBtn.getAttribute('data-muf-move');
            if (moveName) moveName.textContent = moveBtn.getAttribute('data-muf-move');
            modal.hidden = false;
            modal.dataset.returnFocus = '1';
            closeMenus();
            var dest = modal.querySelector('select[name="dest"]');
            if (dest) dest.focus();
            return;
        }

        var closer = ev.target.closest('[data-muf-close]');
        if (closer) {
            var openModal = closer.closest('.muf-modal');
            if (openModal) openModal.hidden = true;
            return;
        }

        var newFolder = ev.target.closest('[data-muf-newfolder]');
        if (newFolder) {
            var folderInput = host.querySelector('#mufFolderName');
            if (folderInput) folderInput.focus();
            return;
        }

        var uploadTrigger = ev.target.closest('[data-muf-upload-trigger]');
        if (uploadTrigger) {
            var uploadForm = uploadTrigger.closest('.muf-toolbar').querySelector('form');
            if (uploadForm) {
                if (typeof uploadForm.requestSubmit === 'function') uploadForm.requestSubmit();
                else uploadForm.submit();
            }
            return;
        }
    });

    host.addEventListener('change', function (ev) {
        if (ev.target.matches('.muf-file-input')) {
            var pick = ev.target.closest('.muf-filepick');
            var name = pick ? pick.querySelector('.muf-filepick-name') : null;
            if (!name) return;
            var files = ev.target.files;
            if (!files || files.length === 0) {
                name.textContent = 'কোনো ফাইল বাছাই করা হয়নি';
            } else if (files.length === 1) {
                name.textContent = files[0].name;
            } else {
                name.textContent = String(files.length).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) + 'টি ফাইল বাছাই করা';
            }
            return;
        }
        if (ev.target.matches('.muf-checkbox')) updateCount();
    });

    document.addEventListener('keydown', function (ev) {
        var modal = host.querySelector('#mufMoveModal:not([hidden])');
        if (ev.key === 'Escape') {
            if (modal) { modal.hidden = true; return; }
            closeMenus();
            return;
        }
        if (ev.key === 'Tab' && modal) {
            var items = Array.prototype.slice.call(modal.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled])'));
            if (!items.length) return;
            var first = items[0], last = items[items.length - 1];
            if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); }
            else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); }
        }
    });

    window.addEventListener('popstate', function () {
        load(location.pathname + location.search, false);
    });

    document.addEventListener('click', function (ev) {
        if (!ev.target.closest('.muf-menu') && !ev.target.closest('[data-muf-menu]')) closeMenus();
    });

    window.addEventListener('resize', closeMenus);
    window.addEventListener('scroll', closeMenus, true);
})();
</script>

<?php
admin_page_end();
