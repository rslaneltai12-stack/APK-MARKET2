<?php
require __DIR__.'/bootstrap.php';
$msg='';$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  check_csrf();
  $title=trim($_POST['title']??'');$market=trim($_POST['market_name']??'');$desc=trim($_POST['description']??'');$cat=$_POST['category']??'other';
  $apk=$_FILES['apk']??null;$icon=$_FILES['icon']??null;$screenshots=$_FILES['screenshots']??null;
  if(mb_strlen($title)<3||mb_strlen($market)<2||mb_strlen($desc)<10)$err='Заполните название, название в APK Market и нормальное описание.';
  elseif(!isset($apk['error'])||$apk['error']!==UPLOAD_ERR_OK)$err='Загрузите APK-файл.';
  elseif($apk['size']>MAX_APK_SIZE)$err='APK слишком большой. Максимум 2000 МБ.';
  elseif(strtolower(pathinfo($apk['name'],PATHINFO_EXTENSION))!=='apk')$err='Разрешена только загрузка .apk';
  elseif(!$icon||$icon['error']!==UPLOAD_ERR_OK)$err='Загрузите иконку приложения.';
  elseif($icon['size']>MAX_ICON_SIZE)$err='Иконка слишком большая. Максимум 10 МБ.';
  elseif(!$screenshots || empty(array_filter($screenshots['name'] ?? [])))$err='Добавьте минимум 1 скриншот приложения.';
  elseif(count(array_filter($screenshots['name']))>MAX_SCREENSHOTS)$err='Можно добавить максимум 5 скриншотов.';
  else{
    $shotFiles=[];
    $shotCount=count($screenshots['name']);
    for($i=0;$i<$shotCount;$i++){
      if($screenshots['error'][$i]!==UPLOAD_ERR_OK){$err='Один из скриншотов не удалось загрузить.';break;}
      if($screenshots['size'][$i]>MAX_SCREENSHOT_SIZE){$err='Каждый скриншот должен быть не больше 5 МБ.';break;}
      $ext=strtolower(pathinfo($screenshots['name'][$i],PATHINFO_EXTENSION));
      if(!in_array($ext,['jpg','jpeg','png','webp'],true)){$err='Скриншоты должны быть JPG, PNG или WEBP.';break;}
      $shotFiles[]=[$screenshots['tmp_name'][$i],bin2hex(random_bytes(12)).'.'.$ext,$screenshots['name'][$i]];
    }
    if($err===''){
    $apkName=bin2hex(random_bytes(12)).'.apk';$iconName=bin2hex(random_bytes(12)).'.'.strtolower(pathinfo($icon['name'],PATHINFO_EXTENSION));
    move_uploaded_file($apk['tmp_name'],APK_DIR.$apkName);move_uploaded_file($icon['tmp_name'],ICON_DIR.$iconName);
    foreach($shotFiles as $sf){move_uploaded_file($sf[0],SCREENSHOT_DIR.$sf[1]);}
    $sha=hash_file('sha256',APK_DIR.$apkName);
    db()->prepare("INSERT INTO apps(title,market_name,description,category,icon,apk_file,apk_original,apk_size,sha256,status) VALUES(?,?,?,?,?,?,?,?,?,'pending')")
      ->execute([$title,$market,$desc,$cat,$iconName,$apkName,$apk['name'],$apk['size'],$sha]);
    $newId=(int)db()->lastInsertId();
    db()->exec("CREATE TABLE IF NOT EXISTS app_screenshots (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      app_id INTEGER NOT NULL,
      filename TEXT NOT NULL,
      original_name TEXT NOT NULL,
      FOREIGN KEY(app_id) REFERENCES apps(id) ON DELETE CASCADE
    )");
    $ins=db()->prepare("INSERT INTO app_screenshots(app_id,filename,original_name) VALUES(?,?,?)");
    foreach($shotFiles as $sf){$ins->execute([$newId,$sf[1],$sf[2]]);}
    $msg='Заявка успешно отправлена на модерацию. Модератор проверит APK и скриншоты.';
    }
  }
}
?>
<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Публикация — APK Market</title>
<style>
body{margin:0;background:#0b0b0d;color:#f4f4f5;font:15px Inter,Segoe UI,Arial}.wrap{max-width:720px;margin:auto;padding:35px 18px}.box{background:#151519;border:1px solid #29292f;border-radius:22px;padding:27px}h1{margin-top:0}.muted{color:#9999a2;line-height:1.55}.field{margin-top:18px}label{display:block;font-size:13px;font-weight:700;margin-bottom:7px}input,textarea,select{width:100%;box-sizing:border-box;background:#0f0f13;border:1px solid #303039;color:#fff;padding:12px;border-radius:10px}textarea{min-height:120px;resize:vertical}.btn{margin-top:20px;width:100%;padding:13px;border:0;border-radius:10px;background:#0e75cf;color:#fff;font-weight:700}.msg{margin:15px 0;padding:12px;border-radius:10px;background:#10251a;color:#76dc9b}.err{margin:15px 0;padding:12px;border-radius:10px;background:#301518;color:#ff9a9f}.back{color:#91bff0;display:inline-block;margin-bottom:20px}.hint{font-size:12px;color:#777984;margin-top:6px}
</style></head><body><div class="wrap"><a class="back" href="index.php">← APK Market</a><div class="box"><h1>Опубликовать приложение</h1><p class="muted">Загрузите сам APK и иконку. Ссылка на внешний APK больше не нужна. После отправки файл попадёт в очередь модерации.</p>
<?php if($msg):?><div class="msg"><?=h($msg)?></div><?php endif;?><?php if($err):?><div class="err"><?=h($err)?></div><?php endif;?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h(csrf())?>">
<div class="field"><label>Название приложения *</label><input name="title" maxlength="60" required placeholder="Например,MIRGAE Role-Play"></div>
<div class="field"><label>Название в APK Market *</label><input name="market_name" maxlength="60" required placeholder="Название, которое увидят пользователи"></div>
<div class="field"><label>Описание *</label><textarea name="description" maxlength="2000" required placeholder="Расскажите о приложении"></textarea></div>
<div class="field"><label>Категория</label><select name="category"><?php foreach(categories() as $k=>$v):?><option value="<?=$k?>"><?=h($v)?></option><?php endforeach;?></select></div>
<div class="field"><label>Иконка приложения *</label><input type="file" name="icon" accept="image/png,image/jpeg,image/webp" required><div class="hint">PNG/JPG/WEBP, до 2 МБ.</div></div>
<div class="field"><label>Скриншоты приложения * <span style="color:#8f8f98;font-weight:400">(от 1 до 5)</span></label><input type="file" name="screenshots[]" accept="image/png,image/jpeg,image/webp" multiple required><div class="hint">Можно добавить минимум 1 и максимум 5 скриншотов. JPG/PNG/WEBP, до 5 МБ каждый.</div><div id="shotCount" class="hint"></div></div>
<div class="field"><label>APK-файл *</label><input type="file" name="apk" accept=".apk,application/vnd.android.package-archive" required><div class="hint">Сам APK, до 150 МБ. Файл сохраняется на сервере и проверяется перед публикацией.</div></div>
<button class="btn">Отправить на модерацию</button></form>
<script>
const shotInput=document.querySelector('input[name="screenshots[]"]');
const shotCount=document.getElementById('shotCount');
shotInput.addEventListener('change',()=>{
 const n=shotInput.files.length;
 shotCount.textContent=n?`Выбрано скриншотов: ${n}/5`:'';
 shotCount.style.color=(n>=1&&n<=5)?'#8f8f98':'#ff9a9f';
});
document.querySelector('form').addEventListener('submit',e=>{
 if(shotInput.files.length<1||shotInput.files.length>5){e.preventDefault();alert('Добавьте от 1 до 5 скриншотов.');}
});
</script></div></div></body></html>
