<?php
header('Content-Type: application/json; charset=utf-8');
$q = trim((string)($_GET['q'] ?? ''));
if (strlen($q) < 2) { echo json_encode(['hits'=>[]]); exit; }
$ctx = stream_context_create(['http'=>['method'=>'GET','timeout'=>8,'header'=>"Authorization: Bearer 930cffdec743816e2532714af4cd188d78f2f6232a5217e0\r\n"]]);
$r = @file_get_contents('https://repdoc-search.bdix1.flynode.io/indexes/repdoc/search?q='.urlencode($q).'&limit=8', false, $ctx);
if (!$r) { echo json_encode(['hits'=>[],'error'=>'search unavailable']); exit; }
$d = json_decode($r, true);
$hits = array_map(fn($h)=>['title'=>$h['title']??'','description'=>$h['description']??'','url'=>$h['url']??'','category'=>$h['category']??''], $d['hits'] ?? []);
echo json_encode(['hits'=>$hits], JSON_UNESCAPED_UNICODE);
