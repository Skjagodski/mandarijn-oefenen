<?php
// Configuration and measurements stay outside the public web directory.
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
$configPath=dirname(__DIR__,2).'/private/mandarijn-meting-config.json';
$config=json_decode(@file_get_contents($configPath),true);
if(!$config){http_response_code(503);exit;}
date_default_timezone_set('Europe/Amsterdam');
$path=dirname(__DIR__,2).'/private/mandarijn-meting.json';
if($_SERVER['REQUEST_METHOD']==='POST'){
 header('Content-Type: application/json');
 if(($_SERVER['HTTP_ORIGIN']??'')!=='https://kostverlorenvaart.nl'){http_response_code(403);exit;}
 if((int)($_SERVER['CONTENT_LENGTH']??0)>1024){http_response_code(413);exit;}
 $input=json_decode(file_get_contents('php://input'),true);
 if(!is_array($input)||!in_array($input['event']??'',array('bezoek','ronde'),true)||!preg_match('/^[a-zA-Z0-9-]{16,64}$/',$input['session']??'')){http_response_code(400);exit;}
 $f=fopen($path,'c+');if(!$f||!flock($f,LOCK_EX)){http_response_code(503);exit;}
 $all=json_decode(stream_get_contents($f),true)?:array();$day=date('Y-m-d');
 $sid=hash_hmac('sha256',$day.'|session|'.$input['session'],$config['salt']);
 $ip=hash_hmac('sha256',$day.'|netwerk|'.($_SERVER['REMOTE_ADDR']??''),$config['salt']);
 if(!isset($all[$day]))$all[$day]=array('sessions'=>array(),'networks'=>array(),'rounds'=>0,'started'=>date(DATE_ATOM));
 $d=&$all[$day];$own=($input['own']??false)===true;
 $d['sessions'][$sid]=($d['sessions'][$sid]??false)||$own;
 $d['networks'][$ip]=true;
 if($input['event']==='ronde')$d['rounds']++;
 foreach(array_keys($all) as $key)if($key<date('Y-m-d',strtotime('-90 days')))unset($all[$key]);
 rewind($f);ftruncate($f,0);fwrite($f,json_encode($all));fflush($f);flock($f,LOCK_UN);fclose($f);echo '{"ok":true}';exit;
}
$token=$_GET['sleutel']??'';
if(!is_string($token)||!hash_equals($config['token_hash'],hash('sha256',$token))){http_response_code(404);exit;}
header('Content-Type: text/html; charset=utf-8');header('X-Robots-Tag: noindex, nofollow');
$f=@fopen($path,'r');$all=array();if($f){flock($f,LOCK_SH);$all=json_decode(stream_get_contents($f),true)?:array();flock($f,LOCK_UN);fclose($f);}krsort($all);
?>
<!doctype html><html lang="nl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Bezoekers — Mandarijn oefenen</title><style>body{font:18px/1.6 Georgia,serif;background:#f6f2e7;color:#203730;max-width:950px;margin:3rem auto;padding:1rem}table{border-collapse:collapse;width:100%;font:15px/1.6 system-ui}th,td{text-align:left;padding:.6rem;border-bottom:1px solid #ccc}button{padding:.8rem 1.2rem;border-radius:99px;background:#21483c;color:white;border:0;cursor:pointer}.scroll{overflow:auto}p{max-width:70ch}</style><h1>Bezoekers van Mandarijn oefenen</h1><p>Metingen vanaf 6 december 2026. Bezoeken worden per browsertab geteld; na 30 minuten zonder activiteit begint een nieuw bezoek. Verschillende apparaten op hetzelfde netwerk kunnen één netwerkadres delen. Offline gebruik wordt niet gemeten.</p><button id="own">Dit apparaat is van mij</button><p id="status"></p><div class="scroll"><table><thead><tr><th>Dag</th><th>Bezoeken</th><th>Eigen gemarkeerd</th><th>Overig / onbekend</th><th>Netwerken</th><th>Nieuwe rondes</th></tr></thead><tbody>
<?php foreach($all as $date=>$d):$own=count(array_filter($d['sessions']));?><tr><td><?=htmlspecialchars($date)?></td><td><?=count($d['sessions'])?></td><td><?=$own?></td><td><?=count($d['sessions'])-$own?></td><td><?=count($d['networks'])?></td><td><?=(int)$d['rounds']?></td></tr><?php endforeach; ?>
</tbody></table></div><p>‘Overig / onbekend’ kan ook jouw eigen gebruik bevatten zolang je dit apparaat niet hebt gemarkeerd. Alle bezoeken blijven meetellen. Gegevens worden 90 dagen bewaard. De netwerkcodes veranderen dagelijks; er worden geen namen, letterlijke IP-adressen, woorden, antwoorden of leerscores opgeslagen.</p><p><a href="./">Naar het oefenspel</a></p><script>const s=document.getElementById('status');try{if(localStorage.getItem('mandarijn-eigen-apparaat')==='ja')s.textContent='Dit apparaat is al als eigen apparaat gemarkeerd.';}catch{}document.getElementById('own').onclick=()=>{try{localStorage.setItem('mandarijn-eigen-apparaat','ja');s.textContent='Dit apparaat is gemarkeerd. Open het oefenspel opnieuw; vanaf dan zijn je bezoeken herkenbaar.';}catch{s.textContent='Opslaan is in deze browser niet beschikbaar.';}};</script></html>
