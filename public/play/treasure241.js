'use strict';
const Treasure241=(()=>{
 let tail=Promise.resolve(), chain='', owner='', generation=0, current=null;
 const same=id=>cloudVerified()&&id===cloud.ownerId;
 function node(tag,text){const el=document.createElement(tag);el.textContent=text;return el}
 function show(data,win=null){
  const account=cloud.ownerId;
  if(!same(account))return;
  document.querySelector('#hunt-prize')?.close();
  const d=node('dialog','');d.id='hunt-prize';
  const close=node('button','Close');close.onclick=()=>d.close();
  d.append(node('div',win?.currency==='bytes'||data.wins[0]?.currency==='bytes'?'B':'₿'),node('h2',win?(win.practice?'Rehearsal solved!':'You found the treasure!'):'Treasure'));
  if(win?.practice)d.append(node('p','Practice complete. No prize was issued.'));
  for(const h of data.wins){
   if(h.currency==='bytes'){
    d.append(node('strong',h.title),node('p','+'+ByteWallet.format(h.amount)+' · '+h.amount.toLocaleString()+' Bytes credited to your wallet.'));
    continue;
   }
   const reveal=node('button','Reveal '+h.amount.toLocaleString()+' sats');
   d.append(node('p',h.title),reveal);
   reveal.onclick=async()=>{
    if(!same(account)||!confirm('Only reveal in private. Anyone who sees this token can spend it.'))return;
    reveal.disabled=true;
    try{
     const res=await cloudAPI('treasure-reveal',{id:h.id});
     if(!same(account)||!d.open)return;
     const box=node('textarea','');box.readOnly=true;box.value=res.token;box.setAttribute('aria-label','Cashu token');
     const copy=node('button','Copy token');
     copy.onclick=async()=>{
      try{await navigator.clipboard.writeText(box.value);copy.textContent='Copied'}catch{box.focus();box.select();copy.textContent='Select and copy'}
     };
     reveal.replaceWith(node('p','Receive this once in your Cashu wallet. Reopening shows the same token.'),box,copy);
    }catch{reveal.textContent='Retry reveal';reveal.disabled=false}
   };
  }
  d.append(close);document.body.append(d);
  d.onclose=()=>{d.replaceChildren();d.remove()};
  d.showModal();close.focus();
 }
 function paint(root,data){
  current=data;root.replaceChildren();
  if(data.wins.length){
   const btn=node('button',data.wins.length?'★ My treasure':'✦ Treasure');
   btn.onclick=()=>show(data);root.append(btn);
  }
 }
 async function mount(){
  const root=document.querySelector('#hunt-link');
  if(!root||!cloudVerified()||!navigator.onLine)return;
  const id=cloud.ownerId;
  if(owner!==id){owner=id;chain='';current=null;generation++}
  try{
   const data=await cloudAPI('treasure-discover');
   if(!root.isConnected||!same(id))return;
   paint(root,data);
   if(!data.live)return;
   for(const card of document.querySelectorAll('#panel [data-medal]')){
    card.tabIndex=0;card.setAttribute('role','button');
    card.onkeydown=e=>{if(['Enter',' '].includes(e.key)){e.preventDefault();if(!e.repeat)card.click()}};
    card.onclick=()=>{
     if(!same(id)||!current?.live||current.live.id!==data.live.id)return;
     card.firstElementChild.animate?.([{transform:'scale(.84)'},{transform:'scale(1)'}],150);
     const seq=generation;
     tail=tail.then(async()=>{
      if(seq!==generation||!same(id)||current?.live?.id!==data.live.id)return;
      const r=await cloudAPI('treasure-tap',{id:data.live.id,badge:card.dataset.medal,chain});
      if(!same(id))return;
      chain=r.chain||'';
      if(r.won){
       if(r.wallet)ByteWallet.reward(id,r.wallet);
       generation++;
       const next={live:null,wins:r.won.practice?data.wins:[r.won,...data.wins]};
       paint(document.querySelector('#hunt-link')||root,next);show(next,r.won);
      }
     }).catch(e=>{
      generation++;chain='';
      if(root.isConnected)root.textContent=e.status===429?'Wait a minute':'Reopen Medals';
     });
    };
   }
  }catch{/* Medals remain usable offline. */}
 }
 function clear(){document.querySelector('#hunt-prize')?.close();chain='';generation++}
 window.addEventListener('pagehide',clear);
 document.addEventListener('visibilitychange',()=>{if(document.hidden)clear()});
 let introOwner='',checking=false,waiting=0,popup=null;
 function canShow(){
  return !document.hidden&&!cloud.booting&&!document.querySelector('dialog[open]')&&
   typeof PocketGuide!=='undefined'&&!PocketGuide.blocksPremium&&
   !(typeof activeDrill!=='undefined'&&activeDrill)&&!(typeof battle!=='undefined'&&battle&&!battle.done)&&
   !(typeof evolutionBusy!=='undefined'&&evolutionBusy);
 }
 function later(){clearTimeout(waiting);waiting=setTimeout(intro,3500)}
 async function intro(){
  if(typeof cloudVerified!=='function'||!cloudVerified()||!navigator.onLine||document.hidden)return;
  const uid=cloud.ownerId;
  if(!uid||checking||uid===introOwner)return;
  if(!canShow()){later();return}
  checking=true;
  try{
   const result=await cloudAPI('treasure-intro',{owner:uid});
   if(!same(uid))return;
   if(!result.invite){introOwner=uid;return}
   if(!canShow()){later();return}
   showInvite();introOwner=uid;
   await cloudAPI('treasure-intro',{owner:uid,seen:result.invite});
  }catch{if(!introOwner)later()}finally{checking=false}
 }
 function showInvite(){
  const d=document.createElement('dialog');
  d.id='hunt277';d.setAttribute('aria-labelledby','hunt277-title');
  d.innerHTML='<div class="prize-scene" aria-hidden="true"><canvas width="468" height="228"></canvas></div><h2 id="hunt277-title">Treasure hunt is live!</h2><p>Find the secret sequence to earn <strong>400 KB</strong> (400,000 Bytes). Everyone can win once, even if someone else solves it first.</p><button type="button" id="hunt-help">How to play & hear the clues</button><button type="button" id="hunt-later">Keep playing</button>';
  const scene=d.firstElementChild,ctx=scene.firstElementChild.getContext('2d');
  const art=[
   '.....KKKKKKKKKKKKKKKK.....',
   '...KKYYYYYYYYYYYYYYYYKK...',
   '..KYWWYKKKKKKKKKKKKYWWYK..',
   '.KYWGYKRRRRRRRRRRRRKYGYWK.',
   '.KYGOKROOOOOOOOOOOORKOGYK.',
   'KYYGOKRBBBBBBBBBBBBRKOGYYK',
   'KOGGOKRBBBBBBBBBBBBRKOGGOK',
   'KOOOOOOOOOKKKKKKOOOOOOOOOK',
   'KYYYYYYYYKYWWWWYKYYYYYYYYK',
   'KKKKKKKKKYGKKKKGYKKKKKKKKK',
   'KYYGOKBBBYGK..KGYBBBKOGYYK',
   'KOGGOKBBBYOGKKGOYBBBKOGGOK',
   'KOGGOKRRRKOGGGGOKRRRKOGGOK',
   'KOGGOKBBBKKKKKKKKBBBKOGGOK',
   'KOGGOKBBBBBBBBBBBBBBKOGGOK',
   'KYYYYYYYYYYYYYYYYYYYYYYYYK',
   '.KOOOOOOOOOOOOOOOOOOOOOOK.',
   '..KKKKKKKKKKKKKKKKKKKKKK..'];
  const colors={K:'#30162c',Y:'#ffda4d',W:'#fffacb',G:'#ffac19',O:'#bd5a1a',R:'#a33b20',B:'#69233a'};
  const draw=()=>{
   ctx.fillStyle='#24193099';ctx.fillRect(149,194,170,12);
   for(const [y,row] of art.entries())for(const [x,c] of [...row].entries())if(colors[c]){
    ctx.fillStyle=colors[c];ctx.fillRect(156+6*x,92+6*y,6,6);
   }
  };
  draw();const image=new Image();image.onload=()=>{ctx.drawImage(image,8,7,468,228,0,0,468,228);draw()};
  image.src='/assets/habitats/chibi-approved-v82.png?v=84';
  for(let i=0;i<20;i++){
   const coin=document.createElement('i');coin.textContent='₿';
   coin.style.left=(2+i*37%92)+'%';coin.style.animationDelay=-(i*0.57)+'s';coin.style.animationDuration=(2+i%5*.35)+'s';
   scene.append(coin);
  }

  d.querySelector('#hunt-later').onclick=()=>d.close();
  d.querySelector('#hunt-help').onclick=()=>{d.close();BitPalsWiki.open('treasure')};
  d.onclose=()=>{d.remove();if(popup===d)popup=null};
  document.body.append(d);d.showModal();popup=d;
 }
 window.addEventListener('bitpals-account-ready',()=>{if(introOwner!==cloud.ownerId)popup?.close();later()});
 window.addEventListener('online',later);
 window.addEventListener('pageshow',later);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)later()});

 return {mount};
})();
