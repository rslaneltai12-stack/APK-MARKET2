<?php
require __DIR__.'/bootstrap.php';
if(isset($_GET['logout'])){session_destroy();header('Location: admin.php');exit;}
if(!admin() && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['login'])){
  if($_POST['login']===ADMIN_LOGIN && $_POST['password']===ADMIN_PASSWORD){$_SESSION['admin']=true;header('Location: admin.php');exit;}
  $loginErr='Неверный логин или пароль.';
}
if(!admin()):
?>
<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>APK Market — Admin</title>
<style>body{margin:0;background:#09090b;color:#fff;font:15px Arial}.box{max-width:380px;margin:15vh auto;background:#151519;border:1px solid #29292f;border-radius:18px;padding:25px}input{width:100%;box-sizing:border-box;margin:7px 0 14px;padding:12px;background:#0e0e12;border:1px solid #333;color:#fff;border-radius:9px}button{width:100%;padding:12px;background:#0e75cf;border:0;color:#fff;border-radius:9px;font-weight:700}.err{color:#ff9a9f;margin-bottom:12px}</style></head><body><div class="box"><h2>APK Market Admin</h2><p style="color:#999">Вход администратора</p><?php if(!empty($loginErr)):?><div class="err"><?=h($loginErr)?></div><?php endif;?><form method="post"><label>Логин</label><input name="login" required><label>Пароль</label><input type="password" name="password" required><button>Войти</button></form></div></body></html>
<?php exit; endif;
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])){
 check_csrf();$id=(int)$_POST['id'];$action=$_POST['action'];
 if($action==='publish') db()->prepare("UPDATE apps SET status='published' WHERE id=?")->execute([$id]);
 if($action==='reject') db()->prepare("UPDATE apps SET status='rejected' WHERE id=?")->execute([$id]);
 if($action==='delete'){
  $s=db()->prepare("SELECT icon,apk_file FROM apps WHERE id=?");$s->execute([$id]);$a=$s->fetch(PDO::FETCH_ASSOC);
  $ss=db()->prepare("SELECT filename FROM app_screenshots WHERE app_id=?");$ss->execute([$id]);foreach($ss->fetchAll(PDO::FETCH_ASSOC) as $sc){@unlink(SCREENSHOT_DIR.$sc['filename']);}
  if($a){@unlink(ICON_DIR.$a['icon']);@unlink(APK_DIR.$a['apk_file']);}
  db()->prepare("DELETE FROM apps WHERE id=?")->execute([$id]);
}
 if($action==='scan'){scan_app($id);}
 header('Location: admin.php');exit;
}
function scan_app(int $id): void {
 $s=db()->prepare("SELECT * FROM apps WHERE id=?");$s->execute([$id]);$a=$s->fetch(PDO::FETCH_ASSOC);if(!$a)return;
 $file=APK_DIR.$a['apk_file'];$score=0;$report=[];
 if(!is_file($file)){$report[]='Файл APK не найден.';$score=100;}
 else{
  $report[]='SHA-256: '.$a['sha256'];
  $report[]='Размер: '.number_format((int)$a['apk_size']/1048576,2,'.','').' MB';
  $zip=new ZipArchive();
  if($zip->open($file)===true){
    $report[]='ZIP/APK структура: OK';
    if($zip->locateName('AndroidManifest.xml')===false){$score+=50;$report[]='⚠ AndroidManifest.xml отсутствует.';}else $report[]='AndroidManifest.xml: найден';
    foreach(['classes.dex','classes2.dex','resources.arsc'] as $f){if($zip->locateName($f)!==false)$report[]=$f.': найден';}
    $susp=['lib/arm64-v8a/'=>'native ARM64 code','lib/armeabi-v7a/'=>'native ARM32 code','assets/'=>'assets'];
    foreach($susp as $p=>$label){for($i=0;$i<$zip->numFiles;$i++){ $n=$zip->getNameIndex($i);if(str_starts_with($n,$p)){$report[]=$label.': присутствует';break;}}
    }
    $zip->close();
  }else{$score+=100;$report[]='⚠ APK не открывается как ZIP-контейнер.';}
  $raw=@file_get_contents($file,false,null,0,5*1024*1024);
  foreach(['eval(','base64_decode','Runtime.getRuntime','DexClassLoader','/system/bin/sh','su -c'] as $needle){
    if($raw!==false && stripos($raw,$needle)!==false){$score+=15;$report[]='⚠ Найден подозрительный фрагмент: '.$needle;}
  }
 }
 $status=$score>=60?'danger':($score>=20?'warning':'clean');
 db()->prepare("UPDATE apps SET scan_status=?,scan_score=?,scan_report=? WHERE id=?")->execute([$status,min(100,$score),implode("\n",$report),$id]);
}
db()->exec("CREATE TABLE IF NOT EXISTS app_screenshots (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  app_id INTEGER NOT NULL,
  filename TEXT NOT NULL,
  original_name TEXT NOT NULL,
  FOREIGN KEY(app_id) REFERENCES apps(id) ON DELETE CASCADE
)");
$rows=db()->query("SELECT * FROM apps ORDER BY CASE status WHEN 'pending' THEN 0 ELSE 1 END,id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>APK Market — Admin</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#09090b;color:#f4f4f5;font:14px Inter,Segoe UI,Arial}.top{height:70px;border-bottom:1px solid #26262b;display:flex;align-items:center;justify-content:space-between;padding:0 25px}.wrap{max-width:1200px;margin:auto;padding:25px 18px}.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}.stat,.card{background:#151519;border:1px solid #29292f;border-radius:16px;padding:17px}.stat b{font-size:25px}.muted{color:#8f8f98}.list{margin-top:18px}.card{margin-bottom:13px}.head{display:flex;gap:14px;align-items:center}.icon{width:70px;height:70px;border-radius:18px;object-fit:cover;background:#22222a}.info{flex:1;min-width:0}.title{font-size:18px;font-weight:800}.market{color:#7e7e88;margin-top:3px}.desc{color:#a5a5ad;margin-top:7px}.actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:15px}.btn{display:inline-block;border:0;border-radius:9px;padding:9px 13px;background:#27272d;color:#fff;text-decoration:none;cursor:pointer}.blue{background:#0e75cf}.green{background:#16844a}.red{background:#b72d35}.yellow{background:#9a6900}.scan{margin-top:13px;background:#101014;border:1px solid #28282e;border-radius:11px;padding:12px;white-space:pre-wrap;color:#b9b9c1;font-size:12px}.badge{display:inline-block;padding:5px 8px;border-radius:999px;font-size:11px;background:#25252b}.clean{background:#123b25;color:#7ce2a1}.warning{background:#493b13;color:#f3ce75}.danger{background:#4a171b;color:#ff9ca2}@media(max-width:700px){.stats{grid-template-columns:repeat(2,1fr)}.head{align-items:flex-start}.icon{width:58px;height:58px}}
</style></head><body><header class="top"><b>APK <span style="color:#4da4ff">Market</span> · Admin</b><div><a class="btn" href="index.php">Каталог</a> <a class="btn red" href="?logout=1">Выйти</a></div></header><main class="wrap">
<div class="stats"><?php $all=count($rows);$pending=count(array_filter($rows,fn($x)=>$x['status']==='pending'));$pub=count(array_filter($rows,fn($x)=>$x['status']==='published'));$sc=count(array_filter($rows,fn($x)=>$x['scan_status']==='danger'));?><div class="stat"><span class="muted">Всего</span><br><b><?=$all?></b></div><div class="stat"><span class="muted">На модерации</span><br><b><?=$pending?></b></div><div class="stat"><span class="muted">Опубликовано</span><br><b><?=$pub?></b></div><div class="stat"><span class="muted">Опасные по эвристике</span><br><b><?=$sc?></b></div></div>
<div class="list">
<?php if(!$rows):?><div class="card muted">Заявок пока нет.</div><?php endif;?>
<?php foreach($rows as $a):
$ss=db()->prepare("SELECT * FROM app_screenshots WHERE app_id=? ORDER BY id ASC");$ss->execute([$a['id']]);$screens=$ss->fetchAll(PDO::FETCH_ASSOC);
?><div class="card"><div class="head"><img class="icon" src="storage/icons/<?=h($a['icon'])?>" alt=""><div class="info"><div class="title"><?=h($a['title'])?></div><div class="market">APK Market: <?=h($a['market_name'])?></div><div class="desc"><?=h($a['description'])?></div></div><span class="badge"><?=h($a['status'])?></span></div>
<div class="muted" style="margin-top:12px">APK: <?=h($a['apk_original'])?> · <?=number_format($a['apk_size']/1048576,2,'.','')?> MB · SHA-256: <?=h($a['sha256'])?></div>
<?php if($screens):?><div style="display:flex;gap:9px;overflow:auto;margin-top:14px;padding-bottom:3px"><?php foreach($screens as $sc):?><img src="storage/screenshots/<?=h($sc['filename'])?>" alt="" style="width:150px;height:90px;object-fit:cover;border-radius:10px;border:1px solid #303039"><?php endforeach;?></div><?php endif;?>
<?php if($a['scan_status']!=='not_scanned'):?><div class="scan"><b class="<?=h($a['scan_status'])?>"><?=h($a['scan_status'])?> · score <?=$a['scan_score']?>/100</b><br><?=h($a['scan_report'])?></div><?php endif;?>
<div class="actions">
<form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="id" value="<?=$a['id']?>"><button class="btn yellow" name="action" value="scan">🔎 Проверить APK</button>
<?php if($a['status']==='pending'):?><button class="btn green" name="action" value="publish">✓ Опубликовать</button><button class="btn red" name="action" value="reject">Отклонить</button><?php endif;?>
<button class="btn red" name="action" value="delete" onclick="return confirm('Удалить заявку и APK?')">Удалить</button></form></div></div><?php endforeach;?>
</div></main></body></html>
