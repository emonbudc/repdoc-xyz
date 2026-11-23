<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/my_union_docs.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

function doc_api_out(array $payload, int $status = 200): never
{
    http_response_code($status);
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    echo $json !== false ? $json : '{"ok":false,"error":"Could not encode the response."}';
    exit;
}

function doc_api_body(): array
{
    $body = $_POST;
    $type = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
    if (str_contains($type, 'application/json')) {
        $raw = file_get_contents('php://input');
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded)) $body = array_merge($body, $decoded);
    }
    return $body;
}

$user = current_user();
if (!$user || ($user['role'] ?? '') !== 'admin') {
    doc_api_out(['ok' => false, 'error' => 'Admin access required.'], 403);
}

$body = doc_api_body();
$mode = (string) ($_GET['mode'] ?? $body['mode'] ?? '');
$meta = repdoc_doc_meta($mode);
if (!$meta) {
    doc_api_out(['ok' => false, 'error' => 'Unknown document type.'], 400);
}

$action = (string) ($_GET['action'] ?? $body['action'] ?? '');
if ($action === '') {
    doc_api_out(['ok' => false, 'error' => 'Missing action.'], 400);
}

$readActions = ['list', 'get', 'templates', 'export', 'draft-get'];
if (!in_array($action, $readActions, true) && !csrf_verify_request()) {
    doc_api_out(['ok' => false, 'error' => 'Invalid or expired CSRF token.'], 403);
}

$userId = (int) ($_SESSION['repdoc_user_id'] ?? ($user['id'] ?? 0));

if ($action === 'list') {
    $data = repdoc_doc_read_records($mode);
    $records = $data['records'];
    repdoc_doc_sort_records($records);
    $public = array_map(static fn(array $record): array => repdoc_doc_public_record($record), $records);
    $public = repdoc_doc_search_records($public, (string) ($_GET['q'] ?? ''));
    $status = (string) ($_GET['status'] ?? 'all');
    if ($status === 'active') {
        $public = array_values(array_filter($public, static fn(array $record): bool => empty($record['cancelled'])));
    } elseif ($status === 'cancelled') {
        $public = array_values(array_filter($public, static fn(array $record): bool => !empty($record['cancelled'])));
    }
    doc_api_out(['ok' => true, 'records' => $public, 'count' => count($public)]);
}

if ($action === 'get') {
    $uid = strtolower(trim((string) ($_GET['uid'] ?? '')));
    if (!repdoc_doc_valid_uid($uid)) {
        doc_api_out(['ok' => false, 'error' => 'Invalid document id.'], 400);
    }
    $data = repdoc_doc_read_records($mode);
    $index = repdoc_doc_find_record($data['records'], $uid);
    if ($index === null) {
        doc_api_out(['ok' => false, 'error' => 'Document not found.'], 404);
    }
    $record = repdoc_doc_public_record($data['records'][$index], true);
    $record['html'] = repdoc_doc_sanitize_html($record['html']);
    doc_api_out(['ok' => true, 'record' => $record]);
}

if ($action === 'save') {
    $html = isset($body['html']) && is_string($body['html']) ? $body['html'] : '';
    if (trim($html) === '') {
        doc_api_out(['ok' => false, 'error' => 'Document is empty.'], 400);
    }
    if (strlen($html) > 900000) {
        doc_api_out(['ok' => false, 'error' => 'Document is too large.'], 413);
    }
    $html = repdoc_doc_sanitize_html($html);
    if ($html === '') {
        doc_api_out(['ok' => false, 'error' => 'Document has no usable content.'], 400);
    }

    $uid = strtolower(trim((string) ($body['uid'] ?? '')));
    if (!repdoc_doc_valid_uid($uid)) $uid = '';
    $type = isset($body['type']) && is_string($body['type']) ? repdoc_doc_clean_text($body['type'], 120) : '';
    $title = isset($body['title']) && is_string($body['title']) ? repdoc_doc_clean_text($body['title'], 120) : '';
    $saved = null;

    $result = repdoc_doc_mutate_records($mode, static function (array &$data) use (&$html, &$saved, $uid, $type, $title, $mode): array {
        $now = date('c');
        $index = $uid !== '' ? repdoc_doc_find_record($data['records'], $uid) : null;
        $hasRef = (bool) preg_match('/\bref-line\b/i', $html) && (bool) preg_match('/\bsr-no\b/i', $html);

        if ($index === null) {
            $year = (int) date('Y');
            $serial = $hasRef ? repdoc_doc_next_serial($data['records'], $year) : null;
            if ($serial !== null) $html = repdoc_doc_set_serial($html, $serial);
            $record = repdoc_doc_normalize_record([
                'uid'       => $uid,
                'year'      => $year,
                'serial'    => $serial,
                'type'      => $type,
                'title'     => $title,
                'html'      => $html,
                'created'   => $now,
                'updated'   => $now,
                'cancelled' => false,
                'history'   => [],
            ], $mode);
            if ($record === null) return ['ok' => false, 'error' => 'Could not create the document.'];
            $data['records'][] = $record;
            $saved = repdoc_doc_public_record($record, true);
            return ['ok' => true, 'changed' => true, 'record' => $saved];
        }

        $old = $data['records'][$index];
        $year = (int) ($old['year'] ?? date('Y'));
        $serial = $old['serial'];
        if ($serial === null && $hasRef) {
            $serial = repdoc_doc_next_serial($data['records'], $year);
        }
        if ($serial !== null) $html = repdoc_doc_set_serial($html, (int) $serial);

        $history = $old['history'] ?? [];
        if ((string) ($old['html'] ?? '') !== $html) {
            $history[] = ['t' => (string) ($old['updated'] ?? $now), 'html' => (string) ($old['html'] ?? '')];
            $history = array_slice($history, -20);
        }
        $record = repdoc_doc_normalize_record([
            'uid'       => $old['uid'],
            'year'      => $year,
            'serial'    => $serial,
            'type'      => $type !== '' ? $type : (string) ($old['type'] ?? ''),
            'title'     => $title !== '' ? $title : (string) ($old['title'] ?? ''),
            'html'      => $html,
            'created'   => (string) ($old['created'] ?? $now),
            'updated'   => $now,
            'cancelled' => !empty($old['cancelled']),
            'history'   => $history,
        ], $mode);
        if ($record === null) return ['ok' => false, 'error' => 'Could not update the document.'];
        $data['records'][$index] = $record;
        $saved = repdoc_doc_public_record($record, true);
        return ['ok' => true, 'changed' => true, 'record' => $saved];
    });

    if (empty($result['ok'])) doc_api_out($result, 422);
    doc_api_out($result);
}

if ($action === 'cancel') {
    $uid = strtolower(trim((string) ($body['uid'] ?? '')));
    if (!repdoc_doc_valid_uid($uid)) {
        doc_api_out(['ok' => false, 'error' => 'Invalid document id.'], 400);
    }
    $cancelled = !empty($body['cancelled']);
    $record = null;
    $result = repdoc_doc_mutate_records($mode, static function (array &$data) use ($uid, $cancelled, &$record): array {
        $index = repdoc_doc_find_record($data['records'], $uid);
        if ($index === null) return ['ok' => false, 'error' => 'Document not found.'];
        $data['records'][$index]['cancelled'] = $cancelled;
        $data['records'][$index]['updated'] = date('c');
        $record = repdoc_doc_public_record($data['records'][$index]);
        return ['ok' => true, 'changed' => true, 'record' => $record];
    });
    if (empty($result['ok'])) doc_api_out($result, 404);
    doc_api_out($result);
}

if ($action === 'delete') {
    $uid = strtolower(trim((string) ($body['uid'] ?? '')));
    if (!repdoc_doc_valid_uid($uid)) {
        doc_api_out(['ok' => false, 'error' => 'Invalid document id.'], 400);
    }
    $result = repdoc_doc_mutate_records($mode, static function (array &$data) use ($uid): array {
        $index = repdoc_doc_find_record($data['records'], $uid);
        if ($index === null) return ['ok' => false, 'error' => 'Document not found.'];
        array_splice($data['records'], $index, 1);
        return ['ok' => true, 'changed' => true, 'uid' => $uid];
    });
    if (empty($result['ok'])) doc_api_out($result, 404);
    doc_api_out($result);
}

if ($action === 'templates') {
    doc_api_out(['ok' => true, 'templates' => (object) repdoc_doc_read_templates($mode)]);
}

if ($action === 'template-save') {
    $name = repdoc_doc_clean_template_name((string) ($body['name'] ?? ''));
    $html = isset($body['html']) && is_string($body['html']) ? $body['html'] : '';
    if ($name === '') doc_api_out(['ok' => false, 'error' => 'Template name is required.'], 400);
    if (strlen($html) > 300000) doc_api_out(['ok' => false, 'error' => 'Template is too large.'], 413);
    $html = repdoc_doc_sanitize_html($html);
    if ($html === '') doc_api_out(['ok' => false, 'error' => 'Template is empty.'], 400);

    $result = repdoc_doc_mutate_templates($mode, static function (array &$templates) use ($name, $html): array {
        $templates[$name] = $html;
        return ['ok' => true, 'changed' => true, 'name' => $name];
    });
    if (empty($result['ok'])) doc_api_out($result, 422);
    doc_api_out(['ok' => true, 'name' => $name, 'templates' => (object) ($result['templates'] ?? [])]);
}

if ($action === 'template-delete') {
    $name = repdoc_doc_clean_template_name((string) ($body['name'] ?? ''));
    if ($name === '') doc_api_out(['ok' => false, 'error' => 'Template name is required.'], 400);
    $result = repdoc_doc_mutate_templates($mode, static function (array &$templates) use ($name): array {
        if (!isset($templates[$name])) return ['ok' => false, 'error' => 'Template not found.'];
        unset($templates[$name]);
        return ['ok' => true, 'changed' => true, 'name' => $name];
    });
    if (empty($result['ok'])) doc_api_out($result, 404);
    doc_api_out(['ok' => true, 'name' => $name, 'templates' => (object) ($result['templates'] ?? [])]);
}

if ($action === 'import') {
    $incoming = $body['records'] ?? $body['data'] ?? null;
    if (!is_array($incoming)) {
        doc_api_out(['ok' => false, 'error' => 'No records were found in the imported file.'], 400);
    }
    $counts = ['add' => 0, 'upd' => 0, 'skipped' => 0];
    $result = repdoc_doc_mutate_records($mode, static function (array &$data) use ($incoming, $mode, &$counts): array {
        $counts = repdoc_doc_merge_records($data, $incoming, $mode);
        return ['ok' => true, 'changed' => ($counts['add'] + $counts['upd']) > 0, 'counts' => $counts];
    });
    if (empty($result['ok'])) doc_api_out($result, 422);
    doc_api_out($result);
}

if ($action === 'export') {
    $data = repdoc_doc_read_records($mode);
    $data['exported'] = date('c');
    doc_api_out(['ok' => true, 'data' => $data]);
}

if ($action === 'draft-get') {
    doc_api_out(['ok' => true, 'draft' => repdoc_doc_draft_get($mode, $userId)]);
}

if ($action === 'draft-save') {
    $html = isset($body['html']) && is_string($body['html']) ? $body['html'] : '';
    if (strlen($html) > 900000) doc_api_out(['ok' => false, 'error' => 'Draft is too large.'], 413);
    $html = repdoc_doc_sanitize_html($html);
    if ($html === '') doc_api_out(['ok' => false, 'error' => 'Draft is empty.'], 400);
    $cur = strtolower(trim((string) ($body['cur'] ?? '')));
    if (!repdoc_doc_valid_uid($cur)) $cur = null;
    if (!repdoc_doc_draft_save($mode, $userId, $html, $cur)) {
        doc_api_out(['ok' => false, 'error' => 'Could not save the draft.'], 422);
    }
    doc_api_out(['ok' => true, 'updated' => date('c')]);
}

if ($action === 'draft-clear') {
    repdoc_doc_draft_clear($mode, $userId);
    doc_api_out(['ok' => true]);
}

doc_api_out(['ok' => false, 'error' => 'Unknown action.'], 400);
