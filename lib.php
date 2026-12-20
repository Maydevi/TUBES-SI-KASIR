<?php
date_default_timezone_set('Asia/Jakarta');
function secret(){ return getenv('APP_SECRET') ?: 'dev-secret-ganti'; }
function db(): PDO {
  static $p; if($p) return $p;
  $u = parse_url(getenv('DATABASE_URL')); $h = $u['host'];
  $dsn = "pgsql:host=$h;port=".($u['port']??5432).";dbname=".ltrim($u['path'],'/').";sslmode=require";
  if (strpos($h,'neon.tech')!==false) $dsn .= ";options='endpoint=".str_replace('-pooler','',explode('.',$h)[0])."'";
  return $p = new PDO($dsn, urldecode($u['user']), urldecode($u['pass']),
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
}
function q($sql,$a=[]){ $s=db()->prepare($sql); $s->execute($a); return $s; }
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rp($n){ return 'Rp '.number_format((int)$n,0,',','.'); }
// --- Auth: cookie bertanda tangan HMAC (serverless = tanpa session file) ---
function sign($d){ return hash_hmac('sha256',$d,secret()); }
function login_cookie($uid){ $d=$uid.'|'.(time()+3600*8); setcookie('auth',base64_encode($d).'.'.sign($d),['expires'=>time()+3600*8,'path'=>'/','httponly'=>true,'secure'=>true,'samesite'=>'Lax']); }
function user_id(){
  if(empty($_COOKIE['auth'])) return null;
  [$b,$sg] = array_pad(explode('.',$_COOKIE['auth'],2),2,''); $d=base64_decode($b);
  if(!hash_equals(sign($d),$sg)) return null;
  [$uid,$exp]=explode('|',$d); return $exp>time()?(int)$uid:null;
}
function require_login(){ if(!user_id()){ header('Location: /login'); exit; } }
function csrf(){ return sign('csrf'.($_COOKIE['auth']??'')); }
function check_csrf(){ if(!hash_equals(csrf(),$_POST['csrf']??'')){ http_response_code(403); exit('Token tidak valid'); } }
function layout($title,$body,$nav=true){
  $links=['/kasir'=>'Kasir','/pengeluaran'=>'Pengeluaran','/laporan'=>'Laporan','/menu'=>'Menu'];
  $path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
  echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.h($title).' - Warung Pecel Pak Cepi</title><link rel="stylesheet" href="/style.css"></head><body>';
  if($nav){ echo '<header><b>🍛 Warung Pecel Pak Cepi</b><nav>';
    foreach($links as $u=>$l) echo '<a href="'.$u.'"'.($path==$u?' class="on"':'').'>'.$l.'</a>';
    echo '<form method="post" action="/logout" style="display:inline"><input type="hidden" name="csrf" value="'.csrf().'"><button class="lnk">Keluar</button></form></nav></header>'; }
  echo '<main>'.$body.'</main></body></html>';
}
