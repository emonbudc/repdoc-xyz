<?php
header('Content-Type: application/json; charset=utf-8');
$q = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) { echo json_encode(['hits'=>[]]); exit; }
$ch = curl_init('https://repdoc-search.bdix1.flynode.io/indexes/repdoc/search');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true, CURLOPT_TIMEOUT=>8,
  CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer 930cffdec743816e2532714af4cd188d78f2f6232a5217e0'],
  CURLOPT_POSTFIELDS=>json_encode(['q'=>$q,'limit'=>8])]);
$r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
if ($code !== 200 || !$r) { http_response_code(502); echo json_encode(['hits'=>[],'error'=>'search unavailable']); exit; }
$d = json_decode($r, true);
$hits = array_map(fn($h)=>['title'=>$h['title']??'','description'=>$h['description']??'','url'=>$h['url']??'','category'=>$h['category']??''], $d['hits'] ?? []);
echo json_encode(['hits'=>$hits], JSON_UNESCAPED_UNICODE);
