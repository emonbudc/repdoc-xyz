<?php
$TOKEN='184cb76c7c4f87b518f8861e4470b1962e44a96972f9fb67';
if (!isset($_SERVER['HTTP_X_TOKEN']) || !hash_equals($TOKEN, $_SERVER['HTTP_X_TOKEN'])) { http_response_code(404); exit; }
$dir = __DIR__ . '/love/brn-search-v2';
$live = $dir . '/brn.db';
$new = $dir . '/brn.db.new';
$action = $_GET['a'] ?? '';
header('Content-Type: application/json');
function info($p){ if(!file_exists($p)) return null; $r=['size'=>filesize($p),'sha256'=>hash_file('sha256',$p)];
 try{$db=new PDO('sqlite:'.$p);$r['count']=(int)$db->query('SELECT COUNT(*) FROM records')->fetchColumn();
 $r['max_serial']=(int)$db->query("SELECT MAX(CAST(substr(ubrn,11) AS INTEGER)) FROM records")->fetchColumn();}catch(Exception $e){$r['err']=$e->getMessage();}
 return $r; }
if ($action==='status'){ echo json_encode(['live'=>info($live),'new'=>info($new)]); exit; }
if ($action==='chunk'){
  $off=(int)($_GET['off']??0);
  $data=file_get_contents('php://input');
  $f=fopen($new,'c+b'); fseek($f,$off); fwrite($f,$data); fclose($f);
  echo json_encode(['ok'=>true,'off'=>$off,'len'=>strlen($data),'size'=>filesize($new)]); exit; }
if ($action==='finalize'){
  $expect=$_GET['sha']??'';
  $actual=hash_file('sha256',$new);
  if(!hash_equals($expect,$actual)){ echo json_encode(['ok'=>false,'err'=>'sha mismatch','actual'=>$actual]); exit; }
  $bak=$live.'.bak-'.date('YmdHis');
  rename($live,$bak); rename($new,$live);
  echo json_encode(['ok'=>true,'bak'=>basename($bak),'live'=>info($live)]); exit; }
http_response_code(404);
