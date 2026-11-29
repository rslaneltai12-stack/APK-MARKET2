<?php
require __DIR__.'/bootstrap.php';
$id=(int)($_GET['id']??0);
$s=db()->prepare("SELECT * FROM apps WHERE id=? AND status='published'");$s->execute([$id]);$a=$s->fetch(PDO::FETCH_ASSOC);
if(!$a){http_response_code(404);exit('Not found');}
$file=APK_DIR.$a['apk_file'];
if(!is_file($file)){http_response_code(404);exit('APK file not found');}
db()->prepare("UPDATE apps SET downloads=downloads+1 WHERE id=?")->execute([$id]);
header('Content-Type: application/vnd.android.package-archive');
header('Content-Length: '.filesize($file));
header('Content-Disposition: attachment; filename="'.safe_name($a['apk_original']).'"');
readfile($file);
