<?php require __DIR__.'/bootstrap.php'; ?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0b0b0d"><title><?=h(APP_NAME)?></title>
<style>
*{box-sizing:border-box}body{margin:0;background:#0b0b0d;color:#f4f4f5;font:15px Inter,Segoe UI,Arial,sans-serif}
a{text-decoration:none;color:inherit}.top{height:76px;background:#0b0b0d;border-bottom:1px solid #26262b;display:flex;align-items:center;padding:0 24px;position:sticky;top:0;z-index:5}
.logo{display:flex;gap:11px;align-items:center;font-weight:800;font-size:21px}.logo-i{width:40px;height:40px;border-radius:12px;background:linear-gradient(145deg,#39a9ff,#1473d1);display:grid;place-items:center}
.search{margin-left:auto;margin-right:18px;max-width:480px;flex:1;background:#202024;border-radius:28px;padding:12px 18px;color:#aaa;border:1px solid #2a2a30;outline:0}
.user{width:42px;height:42px;border-radius:50%;background:#7d22c8;display:grid;place-items:center;font-weight:700}
.wrap{max-width:1220px;margin:auto;padding:28px 22px 100px}.chips{display:flex;gap:9px;overflow:auto;padding:4px 0 22px}.chip{background:#1a1a1f;border:1px solid #28282e;border-radius:22px;padding:11px 17px;white-space:nowrap;color:#c9c9cf}.chip.active{background:#0d75cf;color:#fff;border-color:#0d75cf}
.section{margin-top:8px}.section-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:15px}.section-head h2{font-size:25px;margin:0}.muted{color:#92929a}
.hero{background:linear-gradient(120deg,#121d2b,#17121f);border:1px solid #2b3340;border-radius:24px;min-height:190px;padding:28px;display:flex;align-items:center;overflow:hidden;margin-bottom:28px}.hero h1{font-size:38px;margin:0 0 8px}.hero p{color:#b6b7bd;max-width:600px;line-height:1.55;margin:0}.hero .badge{display:inline-block;background:#1577d1;padding:7px 11px;border-radius:999px;font-size:12px;margin-bottom:12px}
.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px}.card{background:#151519;border:1px solid #26262c;border-radius:18px;overflow:hidden;transition:.18s}.card:hover{transform:translateY(-3px);border-color:#3d3d45}.icon{height:185px;background:#111116;display:grid;place-items:center}.icon img{width:112px;height:112px;border-radius:27px;object-fit:cover}.placeholder{width:112px;height:112px;border-radius:27px;background:#252532;display:grid;place-items:center;font-size:42px}.body{padding:15px}.title{font-weight:750;font-size:16px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.market{color:#7e7e88;font-size:12px;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.meta{display:flex;gap:9px;color:#9999a1;font-size:12px;margin-top:10px}.open{display:block;background:#0e74ce;border-radius:10px;text-align:center;padding:10px;margin-top:13px}
.empty{padding:60px 20px;text-align:center;border:1px dashed #34343b;border-radius:18px;color:#8f8f98}
@media(max-width:900px){.grid{grid-template-columns:repeat(3,1fr)}}@media(max-width:650px){.top{padding:0 14px}.search{max-width:none;margin-left:15px}.logo span{display:none}.wrap{padding:20px 14px 80px}.hero{min-height:170px;padding:22px}.hero h1{font-size:29px}.grid{grid-template-columns:repeat(2,1fr);gap:12px}.icon{height:150px}.icon img,.placeholder{width:88px;height:88px;border-radius:22px}.section-head h2{font-size:21px}}
</style>
</head>
<body>
<header class="top">
<a class="logo" href="index.php"><span class="logo-i">A</span><span>APK Market</span></a>
<input id="search" class="search" placeholder="Поиск приложений..." oninput="render()">
<div class="user">A</div>
</header>
<main class="wrap">
<div class="hero"><div><div class="badge">APK Market</div><h1>Приложения для Android</h1><p>Открывайте новые приложения и игры. Каждая публикация проходит модерацию перед появлением в каталоге.</p></div></div>
<div class="chips" id="chips"></div>
<section class="section"><div class="section-head"><h2>Популярное</h2><span class="muted">Все приложения</span></div><div class="grid" id="grid"></div></section>
</main>
<script>
const cats=<?=json_encode(categories(),JSON_UNESCAPED_UNICODE)?>;
function esc(s){return String(s||'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));}
let cat='all';
function render(){
 const q=(document.getElementById('search').value||'').toLowerCase();
 document.getElementById('chips').innerHTML='<button class="chip '+(cat==='all'?'active':'')+'" onclick="cat=\"all\";render()">Все</button>'+
 Object.entries(cats).map(([k,v])=>`<button class="chip ${cat===k?'active':''}" onclick="cat='${k}';render()">${v}</button>`).join('');
 fetch('api.php?action=apps').then(r=>r.json()).then(data=>{
  let list=data.apps.filter(a=>(cat==='all'||a.category===cat)&&(!q||(a.title+' '+a.market_name+' '+a.description).toLowerCase().includes(q)));
  document.getElementById('grid').innerHTML=list.length?list.map(a=>`
  <article class="card"><div class="icon">${a.icon?`<img src="${a.icon}" alt="">`:'<div class="placeholder">📦</div>'}</div>
  <div class="body"><div class="title">${esc(a.title)}</div><div class="market">${esc(a.market_name)}</div>
  <div class="meta"><span>⬇ ${a.downloads}</span><span>✓ Проверено</span></div>
  <a class="open" href="app.php?id=${a.id}">Подробнее</a></div></article>`).join(''):'<div class="empty" style="grid-column:1/-1">Ничего не найдено.</div>';
 });
}
render();
</script>
</body></html>
