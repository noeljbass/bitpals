'use strict';
const NewsInbox150=(()=>{
 let items=[],uid='',running=null,limit=12,mounted=null;const owner=()=>typeof cloud!=='undefined'&&cloud.mode==='verified'?cloud.ownerId||'':'';
 const key=s=>'bitpals-news150:'+uid+':'+s,read=(k,f)=>{try{return JSON.parse(localStorage.getItem(k))??f;}catch{return f;}},pending=()=>read(key('pending'),[]);
 let shownFor='',popup=null;
 function hint272(list){
  const hint=list.find(n=>n.itemType==='huntHint');
  if(!hint||!uid||owner()!==uid){popup?.close();return}
  if(hint.read||shownFor===uid||pending().includes(hint.id)||document.hidden||cloud.booting||
     document.querySelector('dialog[open]')||typeof PocketGuide==='undefined'||PocketGuide.blocksPremium||
     (typeof battle!=='undefined'&&battle&&!battle.done)||(typeof evolutionBusy!=='undefined'&&evolutionBusy))return;
  const d=document.createElement('dialog');
  d.id='hint272';d.setAttribute('aria-labelledby','hint272-title');
  d.innerHTML='<div class="prize-scene" aria-hidden="true"><canvas width="468" height="228"></canvas></div><h2 id="hint272-title">A clue just dropped!</h2><p>Can you find the hidden 21,000 sats?</p><a href="https://primal.net/e/nevent1qqs9c4d5980yvjrj4meq53fuxjzg0gv9vyycx38j65pkftffn886lesagsk9f" target="_blank" rel="noopener noreferrer">Read the hint on Nostr ↗</a><button type="button">Keep playing</button>';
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
  const account=uid;
  d.querySelector('button').onclick=()=>d.close();
  d.onclose=()=>{d.remove();if(popup===d)popup=null};
  document.body.append(d);d.showModal();popup=d;shownFor=uid;
  setTimeout(()=>{if(account===owner()&&account===uid)mark([hint.id])},0);
 }


 function paint(){const current=owner();if(current!==uid){popup?.close();uid=current;items=uid?read(key('items'),[]):[];}const queued=new Set(uid?pending():[]),visible=items.filter(n=>!n.read&&!queued.has(n.id)),unread=visible.length;const b=document.querySelector('#open-news');if(b){let badge=b.querySelector('.news-unread150');if(!badge){badge=document.createElement('span');badge.className='news-unread150';b.append(badge);}badge.hidden=!unread;badge.textContent=unread>99?'99+':String(unread);b.setAttribute('aria-label','News'+(unread?', '+unread+' unread notifications':''));}
 if(!mounted?.isConnected)return;
 const inboxTab=document.querySelector('#news-dialog [data-inbox]');
 if(inboxTab)inboxTab.textContent='Inbox'+(unread?' ('+unread+')':'');
 mounted.replaceChildren();const heading=document.createElement('h3');heading.textContent='Notifications';mounted.append(heading);if(!uid){const p=document.createElement('p');p.textContent='Sign in to see your notifications.';mounted.append(p);return;}if(!unread){const p=document.createElement('p');p.textContent='No new notifications.';mounted.append(p);return;}const list=document.createElement('ul');for(const n of visible.slice(0,limit)){const li=document.createElement('li');li.className='is-unread';const delivery=n.kind==='delivery';const a=document.createElement(delivery?'button':'a');if(delivery){a.type='button';a.style.cssText='width:100%;margin:0;text-align:left;background:transparent;border:none;box-shadow:none;color:inherit'}else a.href=n.url+(n.url.includes('?')?'&':'?')+'notice='+encodeURIComponent(n.id);a.className='news-result150';const title=document.createElement('b');title.textContent=n.title;const text=document.createElement('span');text.textContent=n.text;const when=document.createElement('small');when.textContent=new Date(n.at).toLocaleString(undefined,{month:'short',day:'numeric',hour:'numeric',minute:'2-digit'});if(delivery)when.textContent+=' · Mark read';a.append(title,text,when);a.onclick=()=>mark([n.id]);li.append(a);list.append(li);}mounted.append(list);if(unread){const all=document.createElement('button');all.type='button';all.className='secondary';all.textContent='Mark all read';all.onclick=()=>mark(visible.map(n=>n.id));mounted.append(all);}if(limit<unread){const more=document.createElement('button');more.type='button';more.className='secondary';more.textContent='Show older';more.onclick=()=>{limit+=12;paint();};mounted.append(more);}}
 function mark(ids){if(!uid||owner()!==uid)return;localStorage.setItem(key('pending'),JSON.stringify([...new Set([...pending(),...ids])]));paint();refresh().catch(()=>{});}
 async function refresh(){paint();if(!uid||running||!navigator.onLine||typeof cloudAPI!=='function')return;const requestOwner=uid;running=true;try{const latest=await cloudAPI('news-inbox');if(owner()!==requestOwner||uid!==requestOwner||latest.ownerId!==requestOwner)return;const valid=new Set(latest.items.map(n=>n.id));localStorage.setItem(key('pending'),JSON.stringify(pending().filter(id=>valid.has(id))));const sent=pending().slice(0,100);const j=sent.length?await cloudAPI('news-read',{ids:sent}):latest;if(owner()!==requestOwner||uid!==requestOwner||j.ownerId!==requestOwner)return;if(sent.length)localStorage.setItem(key('pending'),JSON.stringify(pending().filter(id=>!sent.includes(id))));hint272(j.items);const arrived=j.items.filter(n=>n.itemType!=='huntHint'&&!n.read&&n.kind==='delivery'&&!items.some(old=>old.id===n.id));
 items=j.items.filter(n=>!n.read);localStorage.setItem(key('items'),JSON.stringify(items));paint();
 if(arrived.some(n=>n.itemType==='pack')&&typeof Wearables!=='undefined')Wearables.load(true);
 if(arrived.length&&!document.hidden&&typeof toast==='function'&&!document.querySelector('dialog[open]'))toast(arrived.length===1?arrived[0].title:arrived.length+(arrived.some(n=>n.gift||n.itemType==='treasure')?' new notifications. Check News.':' purchases delivered. Check News.'));}catch{}finally{running=false;}}
 function mount(dialog){mounted=dialog.querySelector('#news-inbox150');if(!mounted){mounted=document.createElement('section');mounted.id='news-inbox150';dialog.querySelector('.news-heading').after(mounted);}limit=12;paint();refresh();}
 setInterval(refresh,30000);addEventListener('online',refresh);addEventListener('bitpals-account-ready',refresh);addEventListener('bitpals-session-ready',()=>setTimeout(refresh,100));addEventListener('focus',refresh);addEventListener('storage',e=>{if(e.key?.startsWith('bitpals-news150:')){if(uid)items=read(key('items'),[]);paint();}});document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh();});document.addEventListener('DOMContentLoaded',()=>{paint();setTimeout(refresh,1500);});return {mount,refresh};
})();
