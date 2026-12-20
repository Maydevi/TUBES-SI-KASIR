<?php
require __DIR__.'/../src/lib.php';
$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';
$post = $_SERVER['REQUEST_METHOD']==='POST';
try {
switch ($path) {
  case '/style.css': header('Content-Type: text/css'); readfile(__DIR__.'/../src/style.css'); break;
  case '/health': header('Content-Type: application/json'); q('SELECT 1'); echo '{"status":"ok","db":"connected"}'; break;
  case '/': header('Location: '.(user_id()?'/kasir':'/login')); break;
  case '/login':
    $err='';
    if($post){
      $u=q('SELECT * FROM users WHERE username=?',[trim($_POST['username']??'')])->fetch();
      usleep(300000); // memperlambat tebak sandi
      if($u && password_verify($_POST['password']??'',$u['password_hash'])){ login_cookie($u['id']); header('Location: /kasir'); exit; }
      $err='<p class="err">Username atau kata sandi salah.</p>';
    }
    layout('Masuk','<div class="card" style="max-width:380px;margin:60px auto"><h1>🍛 Warung Pecel Pak Cepi</h1><p>Masuk untuk mengakses pencatatan.</p>'.$err.
      '<form method="post"><p><input name="username" placeholder="Username" required autofocus></p><p><input type="password" name="password" placeholder="Kata sandi" required></p><button class="btn">Masuk</button></form></div>',false); break;
  case '/logout': setcookie('auth','',time()-3600,'/'); header('Location: /login'); break;

  case '/kasir': // FR-01: catat transaksi
    require_login(); $msg='';
    if($post){
      check_csrf(); $items=[]; $total=0;
      foreach(($_POST['qty']??[]) as $mid=>$n){ $n=(int)$n; if($n<1) continue;
        $m=q('SELECT * FROM menu WHERE id=? AND aktif',[(int)$mid])->fetch(); if(!$m) continue;
        $items[]=[$m,$n]; $total+=$m['harga']*$n; }
      $metode=($_POST['metode']??'')==='QRIS'?'QRIS':'TUNAI';
      $bayar=$metode==='QRIS'?$total:(int)($_POST['bayar']??0);
      if(!$items) $msg='<p class="err">Pilih minimal satu menu.</p>';
      elseif($bayar<$total) $msg='<p class="err">Uang diterima kurang dari total ('.rp($total).').</p>';
      else {
        $pdo=db(); $pdo->beginTransaction();
        $id=q('INSERT INTO transaksi(waktu,tanggal,metode,total,bayar,kembalian,durasi_detik) VALUES(?,?,?,?,?,?,?) RETURNING id',
          [date('Y-m-d H:i:s'),date('Y-m-d'),$metode,$total,$bayar,$bayar-$total,min(3600,(int)($_POST['durasi']??0))])->fetchColumn();
        foreach($items as [$m,$n]) q('INSERT INTO transaksi_item(transaksi_id,menu_id,nama,harga,qty) VALUES(?,?,?,?,?)',[$id,$m['id'],$m['nama'],$m['harga'],$n]);
        $pdo->commit();
        $msg='<p class="ok">✅ Transaksi #'.$id.' tersimpan. Total '.rp($total).($metode=='TUNAI'?' · Kembalian <b>'.rp($bayar-$total).'</b>':' · dibayar QRIS').'</p>';
      }
    }
    $menu=q('SELECT * FROM menu WHERE aktif ORDER BY nama')->fetchAll();
    $r=q("SELECT COALESCE(SUM(total),0) t,COUNT(*) c,COALESCE(SUM(CASE WHEN metode='TUNAI' THEN total END),0) tn,COALESCE(SUM(CASE WHEN metode='QRIS' THEN total END),0) qr FROM transaksi WHERE tanggal=?",[date('Y-m-d')])->fetch();
    $b='<h1>Kasir</h1>'.$msg.'<div class="grid card"><div class="stat">Omzet hari ini<b>'.rp($r['t']).'</b></div><div class="stat">Tunai<b>'.rp($r['tn']).'</b></div><div class="stat">QRIS<b>'.rp($r['qr']).'</b></div><div class="stat">Transaksi<b>'.$r['c'].'</b></div></div>';
    $b.='<form method="post" class="card" id="f"><input type="hidden" name="csrf" value="'.csrf().'"><input type="hidden" name="durasi" id="durasi" value="0">';
    foreach($menu as $m) $b.='<div class="item"><div><b>'.h($m['nama']).'</b><br>'.rp($m['harga']).'</div><div class="qty"><button type="button" onclick="chg('.$m['id'].',-1)">−</button><span id="n'.$m['id'].'">0</span><button type="button" onclick="chg('.$m['id'].',1)">+</button><input type="hidden" name="qty['.$m['id'].']" id="q'.$m['id'].'" value="0" data-h="'.$m['harga'].'"></div></div>';
    $b.='<p class="total">Total: <span id="tot">Rp 0</span></p><div class="row"><div><label>Metode bayar</label><select name="metode" id="metode" onchange="upd()"><option>TUNAI</option><option>QRIS</option></select></div><div id="bw"><label>Uang diterima</label><input type="number" name="bayar" id="bayar" min="0" oninput="upd()"></div></div><p id="kem"></p><p class="noprint">⏱ Waktu transaksi: <b id="tm">0</b> detik (target ≤ 30 dtk)</p><button class="btn">Simpan Transaksi</button></form>';
    $b.='<script>let t0=null,tim;const H=x=>"Rp "+x.toLocaleString("id-ID");
function chg(i,d){const q=document.getElementById("q"+i);q.value=Math.max(0,+q.value+d);document.getElementById("n"+i).textContent=q.value;if(!t0){t0=Date.now();tim=setInterval(()=>document.getElementById("tm").textContent=Math.round((Date.now()-t0)/1000),500)}upd()}
function upd(){let t=0;document.querySelectorAll("input[name^=qty]").forEach(e=>t+=e.value*e.dataset.h);document.getElementById("tot").textContent=H(t);
const q=document.getElementById("metode").value=="QRIS";document.getElementById("bw").style.display=q?"none":"";const b=+document.getElementById("bayar").value;
document.getElementById("kem").innerHTML=q?"Tampilkan QRIS ke pelanggan.":(b>=t&&t>0?"Kembalian: <b>"+H(b-t)+"</b>":"")}
document.getElementById("f").addEventListener("submit",()=>document.getElementById("durasi").value=t0?Math.round((Date.now()-t0)/1000):0)</script>';
    layout('Kasir',$b); break;

  case '/pengeluaran': // FR-02: catat pengeluaran
    require_login(); $msg='';
    if($post){ check_csrf();
      if(!empty($_POST['hapus'])){ q('DELETE FROM pengeluaran WHERE id=?',[(int)$_POST['hapus']]); }
      else { $j=(int)($_POST['jumlah']??0); $k=trim($_POST['keterangan']??''); $tg=$_POST['tanggal']??date('Y-m-d');
        if($j>0 && $k!=='' && strtotime($tg)){ q('INSERT INTO pengeluaran(tanggal,keterangan,jumlah) VALUES(?,?,?)',[$tg,$k,$j]); $msg='<p class="ok">Pengeluaran tersimpan.</p>'; }
        else $msg='<p class="err">Isi keterangan dan jumlah (> 0) dengan benar.</p>'; } }
    $rows=q('SELECT * FROM pengeluaran ORDER BY tanggal DESC,id DESC LIMIT 30')->fetchAll();
    $b='<h1>Pengeluaran (belanja bahan)</h1>'.$msg.'<form method="post" class="card"><input type="hidden" name="csrf" value="'.csrf().'"><div class="row"><div><label>Tanggal</label><input type="date" name="tanggal" value="'.date('Y-m-d').'" required></div><div><label>Keterangan</label><input name="keterangan" placeholder="mis. Kacang tanah 1 karung" required></div><div><label>Jumlah (Rp)</label><input type="number" name="jumlah" min="1" required></div></div><p><button class="btn">Simpan Pengeluaran</button></p></form><div class="card"><table><tr><th>Tanggal</th><th>Keterangan</th><th class="r">Jumlah</th><th></th></tr>';
    foreach($rows as $r) $b.='<tr><td>'.h($r['tanggal']).'</td><td>'.h($r['keterangan']).'</td><td class="r">'.rp($r['jumlah']).'</td><td><form method="post"><input type="hidden" name="csrf" value="'.csrf().'"><button class="lnk" style="color:#a00" name="hapus" value="'.$r['id'].'" onclick="return confirm(\'Hapus?\')">hapus</button></form></td></tr>';
    layout('Pengeluaran',$b.'</table></div>'); break;

  case '/laporan': // FR-03: laporan + rekap kas harian
    require_login();
    $dari=$_GET['dari']??date('Y-m-01'); $smp=$_GET['sampai']??date('Y-m-d');
    $t=q("SELECT COALESCE(SUM(total),0) t,COUNT(*) c,COALESCE(SUM(CASE WHEN metode='TUNAI' THEN total END),0) tn,COALESCE(SUM(CASE WHEN metode='QRIS' THEN total END),0) qr,COALESCE(AVG(NULLIF(durasi_detik,0)),0) d FROM transaksi WHERE tanggal BETWEEN ? AND ?",[$dari,$smp])->fetch();
    $pg=(int)q('SELECT COALESCE(SUM(jumlah),0) FROM pengeluaran WHERE tanggal BETWEEN ? AND ?',[$dari,$smp])->fetchColumn();
    $hr=q("SELECT d.tgl,COALESCE(t.tn,0) tn,COALESCE(t.qr,0) qr,COALESCE(p.pg,0) pg FROM (SELECT tanggal tgl FROM transaksi UNION SELECT tanggal FROM pengeluaran) d
      LEFT JOIN (SELECT tanggal,SUM(CASE WHEN metode='TUNAI' THEN total END) tn,SUM(CASE WHEN metode='QRIS' THEN total END) qr FROM transaksi GROUP BY tanggal) t ON t.tanggal=d.tgl
      LEFT JOIN (SELECT tanggal,SUM(jumlah) pg FROM pengeluaran GROUP BY tanggal) p ON p.tanggal=d.tgl WHERE d.tgl BETWEEN ? AND ? ORDER BY d.tgl DESC",[$dari,$smp])->fetchAll();
    $top=q('SELECT i.nama,SUM(i.qty) n,SUM(i.qty*i.harga) s FROM transaksi_item i JOIN transaksi t ON t.id=i.transaksi_id WHERE t.tanggal BETWEEN ? AND ? GROUP BY i.nama ORDER BY n DESC LIMIT 5',[$dari,$smp])->fetchAll();
    $b='<h1>Laporan Keuangan</h1><form class="card noprint row" method="get"><div><label>Dari</label><input type="date" name="dari" value="'.h($dari).'"></div><div><label>Sampai</label><input type="date" name="sampai" value="'.h($smp).'"></div><div><label>&nbsp;</label><button class="btn">Tampilkan</button></div></form>';
    $b.='<div class="grid card"><div class="stat">Pendapatan<b>'.rp($t['t']).'</b></div><div class="stat">Tunai<b>'.rp($t['tn']).'</b></div><div class="stat">QRIS<b>'.rp($t['qr']).'</b></div><div class="stat">Pengeluaran<b>'.rp($pg).'</b></div><div class="stat">Laba bersih<b>'.rp($t['t']-$pg).'</b></div><div class="stat">Rata-rata waktu transaksi<b>'.round($t['d']).' dtk</b></div></div>';
    $b.='<div class="card"><h2>Rekap kas per hari</h2><table><tr><th>Tanggal</th><th class="r">Tunai</th><th class="r">QRIS</th><th class="r">Pengeluaran</th><th class="r">Laba</th></tr>';
    foreach($hr as $r) $b.='<tr><td>'.h($r['tgl']).'</td><td class="r">'.rp($r['tn']).'</td><td class="r">'.rp($r['qr']).'</td><td class="r">'.rp($r['pg']).'</td><td class="r"><b>'.rp($r['tn']+$r['qr']-$r['pg']).'</b></td></tr>';
    $b.='</table></div><div class="card"><h2>5 menu terlaris</h2><table>';
    foreach($top as $r) $b.='<tr><td>'.h($r['nama']).'</td><td class="r">'.$r['n'].' porsi</td><td class="r">'.rp($r['s']).'</td></tr>';
    layout('Laporan',$b.'</table></div><p class="noprint"><button class="btn" onclick="print()">🖨 Cetak laporan</button></p>'); break;

  case '/menu':
    require_login(); $msg='';
    if($post){ check_csrf();
      if(!empty($_POST['toggle'])) q('UPDATE menu SET aktif=NOT aktif WHERE id=?',[(int)$_POST['toggle']]);
      elseif(trim($_POST['nama']??'')!=='' && (int)($_POST['harga']??-1)>=0){ q('INSERT INTO menu(nama,harga) VALUES(?,?)',[trim($_POST['nama']),(int)$_POST['harga']]); $msg='<p class="ok">Menu ditambahkan.</p>'; }
      elseif(!empty($_POST['id'])) { q('UPDATE menu SET harga=? WHERE id=?',[(int)$_POST['hrg'],(int)$_POST['id']]); $msg='<p class="ok">Harga diperbarui.</p>'; } }
    $b='<h1>Daftar Menu & Harga</h1>'.$msg.'<form method="post" class="card row"><input type="hidden" name="csrf" value="'.csrf().'"><div><input name="nama" placeholder="Nama menu" required></div><div><input type="number" name="harga" placeholder="Harga" min="0" required></div><div><button class="btn">Tambah</button></div></form><div class="card"><table>';
    foreach(q('SELECT * FROM menu ORDER BY aktif DESC,nama')->fetchAll() as $m)
      $b.='<tr style="opacity:'.($m['aktif']?1:.45).'"><td>'.h($m['nama']).'</td><td><form method="post" class="row"><input type="hidden" name="csrf" value="'.csrf().'"><input type="hidden" name="id" value="'.$m['id'].'"><input type="number" name="hrg" value="'.$m['harga'].'" min="0"><button class="btn" style="width:auto">Ubah</button></form></td><td><form method="post"><input type="hidden" name="csrf" value="'.csrf().'"><button class="lnk" style="color:#a00" name="toggle" value="'.$m['id'].'">'.($m['aktif']?'nonaktifkan':'aktifkan').'</button></form></td></tr>';
    layout('Menu',$b.'</table></div>'); break;

  default: http_response_code(404); layout('404','<h1>Halaman tidak ditemukan</h1><p><a href="/">Kembali</a></p>',false);
}
} catch (Throwable $e) { http_response_code(500); error_log($e); layout('Error','<div class="card"><h1>Terjadi kesalahan</h1><p>Periksa koneksi database (DATABASE_URL) dan coba lagi.</p></div>',false); }
