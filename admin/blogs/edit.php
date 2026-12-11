<?php
declare(strict_types=1);

/**
 * Repdoc Admin — Blog: post editor.
 * Self-hosted TinyMCE (src/assets/vendor/tinymce — no external CDN),
 * cover upload converted to WebP, autosave of the draft fields to
 * localStorage, and a live SEO preview. Scheduled posts are stored with
 * status 'scheduled' + a future published_at; the public queries only
 * expose 'published', and blog_promote_scheduled() flips due posts.
 */

require_once dirname(__DIR__) . '/includes/layout.php';
require_once dirname(__DIR__, 2) . '/src/blog.php';

blog_ensure_tables();
$db = repdoc_db();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$post = null;
if ($id > 0 && $db) {
    $st = $db->prepare('SELECT * FROM blog_posts WHERE id = ?');
    $st->execute([$id]);
    $post = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

$notice = '';
$noticeOk = true;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
        $notice = 'CSRF যাচাই ব্যর্থ — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
        $noticeOk = false;
    } else {
        $data = [
            'title'        => (string) ($_POST['title'] ?? ''),
            'slug'         => (string) ($_POST['slug'] ?? ''),
            'excerpt'      => (string) ($_POST['excerpt'] ?? ''),
            'content_html' => (string) ($_POST['content_html'] ?? ''),
            'cover_image'  => (string) ($_POST['cover_image'] ?? ($post['cover_image'] ?? '')),
            'cover_alt'    => (string) ($_POST['cover_alt'] ?? ''),
            'category_id'  => (int) ($_POST['category_id'] ?? 0),
            'status'       => (string) ($_POST['status'] ?? 'draft'),
            'featured'     => !empty($_POST['featured']),
            'meta_title'   => (string) ($_POST['meta_title'] ?? ''),
            'meta_desc'    => (string) ($_POST['meta_desc'] ?? ''),
            'related_tool_label' => (string) ($_POST['related_tool_label'] ?? ''),
            'related_tool_url'   => (string) ($_POST['related_tool_url'] ?? ''),
            'official_topic'     => (string) ($_POST['official_topic'] ?? ''),
            'tags'         => (string) ($_POST['tags'] ?? ''),
            'published_at' => '',
        ];
        if ($data['status'] === 'scheduled') {
            $when = trim((string) ($_POST['scheduled_at'] ?? ''));
            $data['published_at'] = $when !== '' ? str_replace('T', ' ', $when) . ':00' : '';
            if ($data['published_at'] === '' || strtotime($data['published_at']) === false) {
                $data['status'] = 'draft';
                $data['published_at'] = '';
                $notice = 'প্রকাশের সময় ঠিকমতো দেওয়া হয়নি — পোস্টটি খসড়া হিসেবে সংরক্ষিত হচ্ছে।';
                $noticeOk = false;
            }
        }
        if (!empty($_FILES['cover_file']) && ($_FILES['cover_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $path = blog_handle_cover_upload($_FILES['cover_file']);
            if ($path !== '') $data['cover_image'] = $path;
            else { $notice = 'কভার ছবি আপলোড করা যায়নি (JPG/PNG/WebP, সর্বোচ্চ 5 MB)। বাকি তথ্য সংরক্ষণের চেষ্টা চলছে।'; $noticeOk = false; }
        }
        if (trim($data['title']) === '') {
            $notice = 'পোস্টের শিরোনাম দিন।';
            $noticeOk = false;
            if (admin_live_request()) {
                admin_live_json(['ok' => false, 'message' => $notice, 'field' => 'title']);
            }
            $post = array_merge((array) $post, $data);
        } else {
        $savedId = blog_admin_save_post($data, $id);
        if ($savedId > 0) {
            /* Live (Ajax) finish for data-live forms: JSON + page refresh,
               following the admin/subscriptions.php precedent. The no-JS
               path keeps the existing redirect to the saved post. */
            if (admin_live_request()) {
                admin_live_json([
                    'ok'      => true,
                    'type'    => $noticeOk ? 'ok' : 'warn',
                    'message' => $noticeOk ? 'পোস্ট সংরক্ষিত হয়েছে।' : ('পোস্ট সংরক্ষিত হয়েছে, তবে: ' . $notice),
                    'refresh' => true,
                    'url'     => 'edit.php?id=' . $savedId . '&saved=1',
                ]);
            }
            header('Location: edit.php?id=' . $savedId . '&saved=1');
            exit;
        }
        if ($notice === '') { $notice = 'সংরক্ষণ করা যায়নি।'; $noticeOk = false; }
        $post = array_merge((array) $post, $data);
        $id = $savedId;
        }
    }
    if (admin_live_request()) {
        admin_live_json(['ok' => false, 'message' => $notice !== '' ? $notice : 'সংরক্ষণ করা যায়নি।']);
    }
}
if (isset($_GET['saved'])) { $notice = 'পোস্ট সংরক্ষিত হয়েছে।'; $noticeOk = true; }

if ($id > 0 && $db && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $st = $db->prepare('SELECT * FROM blog_posts WHERE id = ?');
    $st->execute([$id]);
    $post = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}
$postTags = '';
if ($post) {
    $names = array_map(fn($t) => (string) $t['name'], blog_post_tags((int) $post['id']));
    $postTags = implode(', ', $names);
}
$categories = blog_categories(false);
$v = fn(string $k) => e((string) ($post[$k] ?? ''));

admin_page_start($post ? 'ব্লগ — পোস্ট এডিট' : 'ব্লগ — নতুন পোস্ট', 'blogs/edit.php');
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">ব্লগ</p>
        <h1 class="admin-title"><?= $post ? 'পোস্ট এডিট' : 'নতুন পোস্ট' ?></h1>
        <p class="admin-sub">শিরোনাম, লেখা, কভার, ট্যাগ ও SEO — সব এক ফর্মে। কভার ছাড়া লেখার ভিতরে ছবি নয় (প্রচ্ছদই একমাত্র ছবি)।</p>
    </div>
    <a class="btn btn-secondary btn-sm" href="blogs/index.php"><span class="material-icons" aria-hidden="true">arrow_back</span> পোস্ট তালিকা</a>
</div>

<div class="panel">
    <div class="panel-head"><?= $post ? 'পোস্ট এডিট করুন' : 'নতুন পোস্ট লিখুন' ?></div>
    <div class="panel-body">
        <?php if ($notice !== ''): ?>
            <div class="alert <?= $noticeOk ? 'alert-success' : 'alert-error' ?>" role="status"><?= e($notice) ?></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" id="blog-edit-form" data-live>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) ($post['id'] ?? 0) ?>">
            <div class="dash-grid">
                <div class="dash-main">
                    <div class="field">
                        <label for="f-title">শিরোনাম</label>
                        <input type="text" name="title" id="f-title" value="<?= $v('title') ?>" required>
                    </div>
                    <div class="field">
                        <label for="f-content">মূল লেখা</label>
                        <textarea name="content_html" id="f-content" rows="22"><?= $v('content_html') ?></textarea>
                    </div>
                    <p class="adm-note">
                        <strong>গাইড পোস্টের মার্কআপ নিয়ম</strong> (HTML মোডে বসান): এক নজরে বক্স —
                        <code>&lt;div class="blog-atglance"&gt;&lt;div class="blog-atglance-head"&gt;এক নজরে …&lt;/div&gt;&lt;dl&gt;&lt;div&gt;&lt;dt&gt;নাম&lt;/dt&gt;&lt;dd&gt;মান&lt;/dd&gt;&lt;/div&gt;&lt;/dl&gt;&lt;/div&gt;</code>;
                        চেকলিস্ট — <code>&lt;ul class="blog-checklist"&gt;</code>;
                        ধাপ (HowTo স্কিমা আসে) — <code>&lt;div class="blog-howto"&gt;&lt;ol class="blog-steps"&gt;</code>;
                        ভুলের তালিকা — <code>&lt;ul class="blog-mistakes"&gt;</code>;
                        প্রশ্নোত্তর (FAQ স্কিমা আসে) — <code>&lt;div class="blog-faq"&gt;&lt;details open&gt;&lt;summary&gt;প্রশ্ন&lt;/summary&gt;&lt;p&gt;উত্তর&lt;/p&gt;&lt;/details&gt;&lt;/div&gt;</code>;
                        তালিকা (ItemList স্কিমা আসে) — <code>&lt;ul class="blog-itemlist"&gt;</code> (প্রতিটি আইটেমে <code>&lt;strong&gt;</code> দিয়ে নাম)।
                    </p>
                    <div class="field">
                        <label for="f-excerpt">সারাংশ (excerpt) — তালিকা ও মেটা ডেসক্রিপশনে যায়</label>
                        <textarea name="excerpt" id="f-excerpt" rows="3"><?= $v('excerpt') ?></textarea>
                    </div>
                    <fieldset class="adm-fieldset">
                        <legend>SEO</legend>
                        <div class="field"><label for="f-mtitle">Meta title (খালি রাখলে পোস্টের শিরোনাম)</label>
                        <input type="text" name="meta_title" id="f-mtitle" value="<?= $v('meta_title') ?>"></div>
                        <div class="field"><label for="f-mdesc">Meta description (খালি রাখলে সারাংশ)</label>
                        <textarea name="meta_desc" id="f-mdesc" rows="2"><?= $v('meta_desc') ?></textarea></div>
                        <div class="adm-note">
                            <small>Google প্রিভিউ</small>
                            <div id="seo-prev-title"></div>
                            <div><small>repdoc.xyz › blogs › <span id="seo-prev-slug"></span></small></div>
                            <div id="seo-prev-desc"></div>
                        </div>
                    </fieldset>
                    <fieldset class="adm-fieldset">
                        <legend>সংশ্লিষ্ট টুল কার্ড</legend>
                        <div class="field"><label for="f-tool-label">বাটনের লেখা (খালি রাখলে কার্ড দেখাবে না)</label>
                        <input type="text" name="related_tool_label" id="f-tool-label" value="<?= $v('related_tool_label') ?>" placeholder="যেমন: CV Maker খুলুন"></div>
                        <div class="field"><label for="f-tool-url">টুলের লিংক (সাইট-আপেক্ষিক পথ)</label>
                        <input type="text" name="related_tool_url" id="f-tool-url" value="<?= $v('related_tool_url') ?>" placeholder="যেমন: /genaretor/cvmaker/"></div>
                    </fieldset>
                    <fieldset class="adm-fieldset">
                        <legend>সরকারি সেবা ও তথ্যসূত্র সেকশন</legend>
                        <div class="field"><label for="f-topic">বিষয় (বেছে দিলে পোস্টের শেষে ওই বিষয়ের যাচাই করা সরকারি লিংকের সেকশন দেখাবে)</label>
                        <select name="official_topic" id="f-topic">
                            <option value="">কোনোটি নয়</option>
                            <?php foreach (repdoc_official_topics() as $tslug => $tlabel): ?>
                            <option value="<?= e($tslug) ?>"<?= ((string) ($post['official_topic'] ?? '') === $tslug) ? ' selected' : '' ?>><?= e($tlabel) ?> (<?= e($tslug) ?>)</option>
                            <?php endforeach; ?>
                        </select></div>
                    </fieldset>
                </div>
                <div class="dash-side">
                    <div class="field"><label for="f-status">স্ট্যাটাস</label>
                        <select name="status" id="f-status">
                            <?php foreach (['draft' => 'খসড়া', 'published' => 'প্রকাশিত', 'scheduled' => 'নির্ধারিত', 'archived' => 'আর্কাইভ'] as $sv => $sl): ?>
                            <option value="<?= $sv ?>"<?= (($post['status'] ?? 'draft') === $sv) ? ' selected' : '' ?>><?= $sl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field" id="sched-wrap" hidden><label for="f-sched">প্রকাশের সময় (নির্ধারিত)</label>
                        <input type="datetime-local" id="f-sched" name="scheduled_at" value="<?= e(str_replace(' ', 'T', substr((string) ($post['published_at'] ?? ''), 0, 16))) ?>">
                    </div>
                    <div class="field"><label for="f-slug">স্লাগ (ইংরেজি, ছোট)</label>
                        <input type="text" name="slug" id="f-slug" value="<?= $v('slug') ?>" placeholder="খালি রাখলে শিরোনাম থেকে তৈরি হবে">
                    </div>
                    <div class="field"><label for="f-category">ক্যাটাগরি</label>
                        <select name="category_id" id="f-category">
                            <option value="0">— বেছে নিন —</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"<?= ((int) ($post['category_id'] ?? 0) === (int) $c['id']) ? ' selected' : '' ?>><?= e((string) $c['name_bn']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field"><label for="f-tags">ট্যাগ (কমা দিয়ে)</label>
                        <input type="text" name="tags" id="f-tags" value="<?= e($postTags) ?>">
                    </div>
                    <div class="field"><label class="adm-switch-row"><span class="adm-switch"><input type="checkbox" name="featured" value="1"<?= !empty($post['featured']) ? ' checked' : '' ?>><span class="track"></span></span><span class="adm-switch-text"><strong>ফিচার্ড</strong> (ব্লগ হোমে বড় কার্ড)</span></label></div>
                    <fieldset class="adm-fieldset">
                        <legend>কভার ছবি</legend>
                        <?php if (!empty($post['cover_image'])): ?>
                            <img class="adm-cover-preview" src="../../<?= e((string) $post['cover_image']) ?>" alt="">
                        <?php endif; ?>
                        <input type="hidden" name="cover_image" value="<?= $v('cover_image') ?>">
                        <div class="field"><span class="adm-filepick"><input type="file" id="cover_file" name="cover_file" class="adm-file-input" accept="image/jpeg,image/png,image/webp,image/gif" onchange="var n=this.parentNode.querySelector('.adm-file-name');if(n){n.textContent=this.files.length?this.files[0].name:'ফাইল বাছা হয়নি';}"><label class="btn btn-secondary btn-sm" for="cover_file">কভার ছবি বাছুন</label><span class="adm-file-name">ফাইল বাছা হয়নি</span></span> <small>WebP-তে রূপান্তর হয়ে সেভ হবে (সর্বোচ্চ 1280px)</small></div>
                        <div class="field"><label for="f-cover-alt">Alt text (SEO — বাধ্যতামূলকভাবে অর্থবহ)</label>
                        <input type="text" name="cover_alt" id="f-cover-alt" value="<?= $v('cover_alt') ?>"></div>
                    </fieldset>
                    <div class="field"><button class="btn btn-primary" type="submit">সংরক্ষণ করুন</button></div>
                    <?php if ($post && $post['status'] === 'published'): ?>
                    <div class="field"><a class="btn btn-secondary" href="../../blogs/<?= e((string) $post['slug']) ?>/" target="_blank" rel="noopener">লাইভ পোস্ট দেখুন</a></div>
                    <?php endif; ?>
                    <p><a href="blogs/index.php">← পোস্ট তালিকায় ফিরুন</a></p>
                    <p id="autosave-note" class="hint"></p>
                </div>
            </div>
        </form>
    </div>
</div>

<script data-cfasync="false" src="../../src/assets/vendor/tinymce/tinymce.min.js"></script>
<script data-cfasync="false">
/* Round 6: self-contained editor bootstrap. The vendor tree is
   byte-identical to official tinymce@7.6.1 (repo AND live host), all
   admin CSS/JS is byte-identical live, and this exact page renders
   the full toolbar in a local headless-Chrome rig — yet the live
   editor kept arriving with NO toolbar (iframe + status bar only).
   So the bootstrap now defends itself in-page: clear any earlier
   instance on this textarea, run ONE literal init, and if the
   toolbar header is still missing right after init, rebuild the
   editor ONCE with a minimal fallback config (content preserved).
   Saving is untouched: the form posts the same content_html field,
   and the কলআউট/FAQ buttons insert exactly the same markup. */
if (window.tinymce) { try { tinymce.remove('#f-content'); } catch (e) {} }
tinymce.init({
  selector: '#f-content',
  license_key: 'gpl',
  base_url: '<?= e(repdoc_url('src/assets/vendor/tinymce')) ?>',
  suffix: '.min',
  promotion: false,
  branding: false,
  readonly: false,
  height: 500,
  menubar: false,
  plugins: 'lists link image table',
  toolbar: 'undo redo | blocks | bold italic underline strikethrough | alignleft aligncenter alignright | bullist numlist | link image table | removeformat | blogCallout blogFaq',
  block_formats: 'অনুচ্ছেদ=p; শিরোনাম ২=h2; শিরোনাম ৩=h3; শিরোনাম ৪=h4',
  content_style: 'body{font-family:"Anek Bangla",sans-serif;font-size:16px;line-height:1.7} .blog-callout{background:#EEF5FF;border-left:4px solid #1E4FE0;border-radius:8px;padding:10px 14px} .blog-callout-warn{background:#FFF6E8;border-color:#D97706}',
  valid_elements: '*[*]',
  setup: function (ed) {
    ed.ui.registry.addButton('blogCallout', {
      text: 'কলআউট', tooltip: 'টিপস/সতর্কতা কলআউট বক্স যোগ করুন',
      onAction: function () {
        var insert = function (warn) {
          ed.insertContent('<div class="blog-callout' + (warn ? ' blog-callout-warn' : '') + '"><strong>' + (warn ? 'সতর্কতা:' : 'টিপস:') + '</strong> এখানে লিখুন</div><p></p>');
          ed.focus();
        };
        if (window.repdocConfirm) {
          repdocConfirm('কোন ধরনের কলআউট যোগ করবেন?', { title: 'কলআউট বেছে নিন', okLabel: 'সতর্কতা (হলুদ)', cancelLabel: 'টিপস (নীল)' }).then(insert);
        } else { insert(false); }
      }
    });
    ed.ui.registry.addButton('blogFaq', {
      text: 'FAQ', tooltip: 'প্রশ্নোত্তর ব্লক যোগ করুন (FAQ schema-সহ)',
      onAction: function () {
        ed.insertContent('<h2>সাধারণ প্রশ্ন</h2><div class="blog-faq"><details><summary>প্রশ্ন লিখুন?</summary><p>উত্তর লিখুন।</p></details></div><p></p>');
      }
    });
    ed.on('init', function () {
      setTimeout(function () {
        var box = ed.getContainer();
        if (!box || box.querySelector('.tox-editor-header') || window.__blogEditorRetried) return;
        window.__blogEditorRetried = true;
        var html = ed.getContent();
        var bu = ed.settings.base_url;
        tinymce.remove(ed);
        tinymce.init({
          selector: '#f-content',
          license_key: 'gpl',
          base_url: bu,
          suffix: '.min',
          promotion: false,
          branding: false,
          readonly: false,
          height: 500,
          menubar: false,
          plugins: 'lists link',
          toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link | removeformat',
          valid_elements: '*[*]',
          setup: function (ed2) {
            ed2.on('init', function () { ed2.setContent(html); });
          }
        });
      }, 400);
    });
  }
});

/* scheduled field toggle */
var statusSel = document.getElementById('f-status'), schedWrap = document.getElementById('sched-wrap');
function syncSched(){ schedWrap.hidden = statusSel.value !== 'scheduled'; }
statusSel.addEventListener('change', syncSched); syncSched();

/* SEO live preview */
function seoPrev(){
  var t = document.getElementById('f-mtitle').value.trim() || document.getElementById('f-title').value.trim() || 'পোস্টের শিরোনাম';
  var d = document.getElementById('f-mdesc').value.trim() || document.getElementById('f-excerpt').value.trim() || 'সারাংশ এখানে দেখা যাবে…';
  document.getElementById('seo-prev-title').textContent = t;
  document.getElementById('seo-prev-desc').textContent = d;
  document.getElementById('seo-prev-slug').textContent = document.getElementById('f-slug').value.trim() || 'post-slug';
}
['f-title','f-mtitle','f-mdesc','f-excerpt','f-slug'].forEach(function(id){ document.getElementById(id).addEventListener('input', seoPrev); });
seoPrev();

/* autosave draft fields locally every 30s (new posts only) */
var postId = <?= (int) ($post['id'] ?? 0) ?>;
if (!postId) {
  var key = 'blog_draft_new';
  try {
    var saved = JSON.parse(localStorage.getItem(key) || 'null');
    if (saved && (saved.title || saved.content)) {
      /* Shell confirm is defined after this script — wait for DOM ready. */
      document.addEventListener('DOMContentLoaded', function () {
        var restore = function (yes) {
          if (!yes) return;
          document.getElementById('f-title').value = saved.title || '';
          document.getElementById('f-excerpt').value = saved.excerpt || '';
          var editor = window.tinymce ? tinymce.get('f-content') : null;
          if (editor) editor.setContent(saved.content || '');
          else document.getElementById('f-content').value = saved.content || '';
          seoPrev();
        };
        if (window.repdocConfirm) {
          repdocConfirm('আগের অসংরক্ষিত খসড়া পাওয়া গেছে — ফিরিয়ে আনবেন?', { okLabel: 'ফিরিয়ে আনুন', cancelLabel: 'না, নতুন করে লিখব' }).then(restore);
        }
      });
    }
  } catch (e) {}
  setInterval(function () {
    try {
      localStorage.setItem(key, JSON.stringify({
        title: document.getElementById('f-title').value,
        excerpt: document.getElementById('f-excerpt').value,
        content: window.tinymce ? tinymce.get('f-content').getContent() : ''
      }));
      document.getElementById('autosave-note').textContent = 'খসড়া এই ব্রাউজারে অটো-সেভ হয়েছে: ' + new Date().toLocaleTimeString();
    } catch (e) {}
  }, 30000);
  /* Clear the autosaved draft only after a confirmed save — a failed
     submit must not destroy the only copy. */
  document.addEventListener('repdoc:live-applied', function (ev) {
    if ((ev.detail || {}).ok) { try { localStorage.removeItem(key); } catch(e){} }
  });
}
</script>

<script>
/* Live save: the shell handler toasts, then the page reloads to the
   saved URL (same 1200ms timing as the shell's non-JSON fallback) so
   a new-post form gains its id and a second save cannot duplicate
   the post. Same pattern as admin/subscriptions.php. */
document.addEventListener('repdoc:live-applied', function (ev) {
    var res = ev.detail || {};
    if (res.refresh) setTimeout(function () { location.reload(); }, 1200);
});
</script>

<?php admin_page_end(); ?>
