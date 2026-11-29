<?php
require __DIR__.'/bootstrap.php';
$id=(int)($_GET['id']??0);
$s=db()->prepare("SELECT * FROM apps WHERE id=? AND status='published'");$s->execute([$id]);$a=$s->fetch(PDO::FETCH_ASSOC);
if(!$a){http_response_code(404);exit('Приложение не найдено');}
db()->exec("CREATE TABLE IF NOT EXISTS app_screenshots (
 id INTEGER PRIMARY KEY AUTOINCREMENT,
 app_id INTEGER NOT NULL,
 filename TEXT NOT NULL,
 original_name TEXT NOT NULL,
 FOREIGN KEY(app_id) REFERENCES apps(id) ON DELETE CASCADE
)");
$ss=db()->prepare("SELECT * FROM app_screenshots WHERE app_id=? ORDER BY id ASC");$ss->execute([$id]);$screens=$ss->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($a['market_name'])?> — APK Market</title>
<style>
body{margin:0;background:#0b0b0d;color:#f5f5f5;font:15px Inter,Segoe UI,Arial}.wrap{max-width:900px;margin:0 auto;padding:30px 18px}.back{color:#91bff0}.box{margin-top:22px;background:#151519;border:1px solid #29292f;border-radius:24px;padding:28px}.head{display:flex;gap:22px;align-items:flex-start}.icon{width:125px;height:125px;border-radius:28px;object-fit:cover;background:#202028}.name{font-size:31px;font-weight:800}.market{color:#8c8c96;margin-top:5px}.desc{color:#b8b8c0;line-height:1.7;margin-top:22px}.download{display:inline-block;margin-top:23px;background:#0e75cf;color:#fff;padding:13px 20px;border-radius:11px;font-weight:700}.info{display:flex;gap:18px;color:#96969e;margin-top:18px;font-size:13px}@media(max-width:600px){.head{flex-direction:column}.icon{width:100px;height:100px}.name{font-size:25px}}
</style></head><body><div class="wrap"><a class="back" href="index.php">← Назад в APK Market</a><div class="box"><div class="head">
<img class="icon" src="storage/icons/<?=h($a['icon'])?>" alt=""><div><div class="name"><?=h($a['title'])?></div><div class="market">APK Market: <?=h($a['market_name'])?></div>
<div class="info"><span>✓ Проверено</span><span>⬇ <?=h((string)$a['downloads'])?> загрузок</span><span><?=h(categories()[$a['category']]??'Другое')?></span></div></div></div>
<div class="desc"><?=nl2br(h($a['description']))?></div>
<?php if($screens):?><div style="margin-top:22px"><b>Скриншоты</b><div style="display:flex;gap:10px;overflow:auto;margin-top:10px"><?php foreach($screens as $sc):?><img src="storage/screenshots/<?=h($sc['filename'])?>" alt="" style="width:220px;height:132px;object-fit:cover;border-radius:12px"><?php endforeach;?></div></div><?php endif;?>
<a class="download" href="download.php?id=<?=$a['id']?>">📥 Скачать APK</a></div></div></body></html>
