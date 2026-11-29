<?php
require __DIR__.'/bootstrap.php';
if (($_GET['action'] ?? '') === 'apps') {
    $rows=db()->query("SELECT id,title,market_name,description,category,icon,downloads FROM apps WHERE status='published' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows as &$r){$r['icon']='storage/icons/'.$r['icon'];}
    json_out(['apps'=>$rows]);
}
json_out(['ok'=>false,'error'=>'Unknown action']);
