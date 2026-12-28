<?php
require_once __DIR__.'/../api/bootstrap.php';
require_once __DIR__.'/../api/visit236.php';
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
function closed236(){
    http_response_code(404);
    exit('This habitat is no longer shared. <a href="/">Meet BitPals</a>');
}
try{
    $token=$_GET['id']??'';
    if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token))closed236();
    $action='';
    if($_SERVER['REQUEST_METHOD']==='POST'){
        $action=$_SERVER['HTTP_X_HABITAT']??'';
        if(($_SERVER['HTTP_ORIGIN']??'')!==rtrim(bb_config()['origin'],'/')||!in_array($action,['feed0','feed1','feed2','pet'],true))bb_error('Invalid visit.',403);
        bb_rate('visitor236',$_SERVER['REMOTE_ADDR']??'',90,60);
    }elseif(!in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true))bb_error('Invalid visit.',405);
    $db=bb_db();$key='visit236:'.substr($token,0,32);
    if($action)$db->beginTransaction();
    $r=visit_read($key,(bool)$action);
    if(!$r||!hash_equals($r[2],substr($token,32))||!($p=visit_profile($r[0],$r[1]))||bb41_deleted($r[0]))closed236();
    $state=visit_tick($r,$action,time(),(int)$p['energy']);
    if($action){
        if($state['accepted'])$db->prepare('UPDATE bb9_meta SET value=? WHERE name=?')->execute([json_encode($r),$key]);
        $db->commit();
        header('Content-Type: application/json');exit(json_encode($state));
    }
    $q=$db->prepare('SELECT code FROM bb115_codes WHERE user_id=?');$q->execute([$r[0]]);
    if(!($ref=$q->fetchColumn()))closed236();
    $title=bb_monster($p['species'])['names'][$p['evolutionSeen']];
    $selected=bb83_pack($r[0])['selected'];
    $scene=array_column(bb83_catalog(),null,'id')[$selected]??null;
    $q=$db->prepare('SELECT equipped_json FROM bb84_wearables WHERE user_id=?');$q->execute([$r[0]]);
    $gear=json_decode($q->fetchColumn()?:'{}',true);
    $view=[$p['species'],$p['evolutionSeen'],$p['color'],$p['hat']??'none',$gear[$r[1]]??'',$scene,$state];
    $encoded=htmlspecialchars(json_encode($view,JSON_THROW_ON_ERROR),ENT_QUOTES,'UTF-8');
}catch(Throwable $e){http_response_code(503);exit('This BitPal is resting. Please try again soon.');}
?>

<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Feed <?=htmlspecialchars($title)?> • BitPals</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100svh;display:grid;place-items:center;background:radial-gradient(ellipse at top,#2c6683,transparent 76%),repeating-linear-gradient(135deg,#0b203b 0 12px,#0e2643 12px 24px);font: bold 16px 'Trebuchet MS',Arial,sans-serif;color:#112342}button{font:inherit;cursor:pointer;color:inherit;touch-action:manipulation;-webkit-tap-highlight-color:transparent}button:focus-visible{outline:4px solid #db4082}main{width:min(96%,470px);margin:12px auto;text-align:center;container-type:inline-size}.brand{width:52%;display:block;margin:0 auto 12px;filter:drop-shadow(0 4px #101c37)}article{border:4px solid #081731;border-radius:26px;overflow:hidden;background:#fff8de;box-shadow:0 8px #081731,0 16px 40px #05112566}header{display:flex;align-items:center;justify-content:space-between;padding:3% 5%;background:#fffcef;border-bottom:3px solid #112342}h1{font-size:6.4cqw;margin:0;letter-spacing:-.05em}header span{font: bold 3.35cqw monospace;letter-spacing:.03em}header i{color:#e54571;font-size:5cqw;font-style:normal;vertical-align:middle}.scene{position:relative;overflow:hidden;aspect-ratio:1.52;background:linear-gradient(#c7ebaf 76%,#89b66e 76%);border-bottom:3px solid #112342}.pet{position:absolute;bottom:0;left:26%;width:48%;padding:0;border:0;background:none;animation:bob 2.4s steps(4) infinite}.pet svg{display:block;width:100%;image-rendering:pixelated}.shade{position:absolute;width:30%;height:6%;background:#93402f55;left:35%;border-radius:50%;bottom:7%}.pet.play{animation:jump .46s steps(6) 2}.snack{position:absolute;left:67%;top:12%;background:#fffdf1;width:17%;aspect-ratio:1;border-radius:42%;border:3px solid;display:grid;place-items:center;animation:bob 1.7s steps(5) infinite}.snack:after{content:'';position:absolute;bottom:-22%;left:0;width:13%;height:13%;border:2px solid;background:#fffdf1}.snack svg{width:68%;image-rendering:pixelated}.snack span{font-size:10cqw;color:#ee355e}.location{position:absolute;left:3%;top:5%;font:bold 3cqw monospace;padding:1.4% 2.6%;border-radius:12px;background:#122240e6;color:#fff}.heart{position:absolute;animation:rise 1s both;pointer-events:none;color:#ff3467;font-size:8cqw;text-shadow:2px 2px #511839,-1px -1px white}output{display:block;font-size:4.4cqw;margin:4% 0 1%}.tip{font-size:3.45cqw;color:#525870;margin:0 0 3%}.tray{display:flex;gap:2.6%;margin:0 4% 5%}.tray button{flex:1;position:relative;border:2.5px solid;border-radius:14px;background:#ffe1a0;box-shadow:0 4px #12213c,inset 0 -5px #0001;font-size:3.3cqw;padding:2.4% 0 3%;transition:transform .12s}.tray button:nth-child(2){background:#e2ccff}.tray button:last-child{background:#ffb889}.tray svg{display:block;width:48%;margin:auto auto 2%;image-rendering:pixelated}.tray b{position:absolute;top:4%;right:5%;font: bold 3.2cqw monospace}.tray button:disabled{filter:grayscale(1)}.tray button:not(:disabled):active,#adopt:active{transform:translateY(3px);box-shadow:none}footer{padding:4% 4% 3.7%;border-top:2px dashed #cfc19d}#adopt{display:flex;width:100%;align-items:center;justify-content:center;gap:5%;font-size:5.1cqw;letter-spacing:-.03em;border:3px solid;border-radius:14px;background:#51ebbb;box-shadow:0 4px #112342,inset 0 -5px #0092784a;padding:3.2%}footer small{display:block;margin-top:3.6%;font-size:3.2cqw;color:#505575}#adopt.pop{animation:pop .65s 2}dialog{max-width:min(90%,370px);background:#fff8de;border:4px solid #112342;border-radius:18px;text-align:center;color:inherit}dialog::backdrop{background:#071636ad}dialog button{border:2px solid;background:#51ebbb;padding:10px 18px;border-radius:9px}dialog p{line-height:1.5;font-weight:400}@keyframes jump{50%{transform:translateY(-17%)}}@keyframes bob{50%{transform:translateY(-3%)}}@keyframes rise{to{transform:translateY(-90px);opacity:0}}@keyframes pop{50%{transform:scale(1.035);background:#91ffc6}}@media(max-height:750px){main{max-width:max(310px,56svh);margin:6px auto}.brand{width:43%;margin-bottom:6px}}@media(prefers-reduced-motion:reduce){*{animation:none!important}}
.pet svg,.tray svg,.snack svg{height:auto;aspect-ratio:1}</style>
<main data-view="<?=$encoded?>"><img class="brand" src="/assets/bitpals-logo-v57.png" alt="BitPals"><article>
<header><h1><?=htmlspecialchars($title)?></h1><span><i>♥</i> <strong>0</strong> snacks shared</span></header>
<div class="scene"><canvas width="468" height="228" style="position:absolute;width:100%;height:100%;left:0;object-fit:cover;image-rendering:pixelated"></canvas><span class="location"><?=htmlspecialchars($scene['name']??'Pocket Meadow')?></span><div class="shade"></div>
<button class="pet" aria-label="Pet <?=htmlspecialchars($title)?>"></button><div class="snack"></div></div>
<output aria-live="polite">Feed <?=htmlspecialchars($title)?> a snack!</output><p class="tip">Snacks give +5 energy up to 100 and refill every 30s. Tap to pet!</p>
<div class="tray"><button><b>×3</b>Crunch Byte</button><button><b>×3</b>Jelly Bit</button><button><b>×3</b>Sunny Nibble</button></div>
<footer><a id="adopt" style="text-decoration:none;color:inherit" href="/account/?mode=signup&amp;ref=<?=rawurlencode($ref)?>">Get your own BitPal <span>➜</span></a><small>Referral bonus · Start with 3 Rainbow Cotton Candy</small></footer>
</article></main>
<script src="/play/hourly89.js?v=195"></script><script src="/play/skins.js?v=238"></script><script src="/play/content.js?v=240"></script><script src="/play/families132.js?v=244"></script><script src="/assets/sprites.js?v=244"></script><script src="/play/wearables.js?v=230"></script><script>
document.addEventListener('DOMContentLoaded',()=>{
 const q=s=>document.querySelector(s),pet=q('.pet'),bubble=q('.snack'),feed=[...document.querySelectorAll('.tray button')];
 const [species,stage,color,hat,extra,scene,initial]=JSON.parse(q('main').dataset.view);
 const title=q('h1').textContent, names=feed.map(b=>b.lastChild.textContent);
 const pose=mode=>pet.innerHTML=spriteSVG(species,stage,color,mode,hat,'',extra);
 pose('idle');
 if(scene){
   const bg=new Image();
   bg.onload=()=>q('canvas').getContext('2d').drawImage(bg,...scene.crop,0,0,468,228);
   bg.src=scene.src+'?v=84';
 }
 feed.forEach((b,i)=>b.insertAdjacentHTML('afterbegin',foodSVG(i)));
 let until=[],timer,busy=false;
 function update(data){
   q('strong').textContent=data.feeds;
   until=data.seconds.map(t=>Date.now()+t*1000);
   refresh();
 }
 function refresh(){
   feed.forEach((b,i)=>{
     const remaining=Math.max(0,Math.ceil((until[i]-Date.now())/1000)),count=3-Math.ceil(remaining/30);
     b.disabled=count===0;b.querySelector('b').textContent=count?'×'+count:(remaining-60)+'s';
   });
   if(!timer){
     const want=feed.find(b=>!b.disabled);
     if(bubble.dataset.want!==want?.textContent){bubble.dataset.want=want?.textContent||'';if(want)bubble.innerHTML=want.querySelector('svg').outerHTML;else bubble.innerHTML='<span>♥</span>'}
   }
 }
 update(initial);setInterval(refresh,500);
 function react(i,gain){
   clearTimeout(timer);pet.classList.remove('play');void pet.offsetWidth;pet.classList.add('play');
   pose(i===undefined?'idle':'eat');bubble.innerHTML='<span>♥</span>';delete bubble.dataset.want;
   q('output').textContent=i===undefined?title+' likes you!':title+(gain?' gets +'+gain+' energy on sync!':' loved the '+names[i]+'! Energy full.');
   for(let j=0;j<5;j++){let h=document.createElement('span');h.className='heart';h.textContent='♥';h.style.cssText='left:'+(26+j*11)+'%;top:'+(40+Math.random()*22)+'%;animation-delay:'+j*.08+'s';q('.scene').append(h);setTimeout(()=>h.remove(),1600)}
   timer=setTimeout(()=>{timer=null;pose('idle');refresh();q('output').textContent='Feed '+title+' a snack!'},2300);
   q('#adopt').classList.add('pop');
 }
 async function visit(i){
   if(busy)return;busy=true;
   try{
     const r=await fetch(location.pathname+location.search,{method:'POST',credentials:'omit',referrerPolicy:'same-origin',headers:{'X-Habitat':i===undefined?'pet':'feed'+i}});
     if(!r.ok)throw Error(r.status===404?'This habitat is closed.':'Please try again in a moment.');
     const data=await r.json();update(data);
     if(data.accepted)react(i,data.energyGain);else if(i!==undefined)q('output').textContent='That snack is refilling!';
   }catch(e){q('output').textContent=e.name==='Error'?e.message:'Check your connection and try again.'}
   finally{busy=false}
 }
 pet.onclick=()=>visit();feed.forEach((b,i)=>b.onclick=()=>visit(i));
});

</script></html>