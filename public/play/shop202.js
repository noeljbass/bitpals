'use strict';
const Shop202=(()=>{
 let dialog,frame,epoch=0,pack=0,selected,pet,uid,info;
 const node=s=>dialog.querySelector(s);
 const items=()=>pack===4?Wearables.catalog.filter(c=>c.pack==='xsl'):Wearables.packs.slice(pack*4,pack*4+4);
 const current=()=>dialog?.open&&uid===Wearables.owner()&&state.instanceId===pet;
 const owned=()=>items().every(i=>Wearables.read().owned.includes(i.id));
 const frames=['#ffdcce','#dcd9ff','#d9f5c9','#ffe8b5','#b3f1ee'];
 function stop(){epoch++;frame?.destroy();frame=null}
 function close(){stop();dialog.close()}
 function combo(){
  const keep=Wearables.forPet(pet).split('+').filter(id=>id&&
   (Wearables.catalog.find(c=>c.id===id)?.slot||'head')!==selected.slot);
  return (selected.slot==='eyes'?[...keep,selected.id]:[selected.id,...keep]).join('+');
 }
 function show(index=pack,pick=0){
  if(!current())return close();
  stop();pack=index;selected=items()[pick];
  dialog.innerHTML='<header><h2 id="shop-heading">Accessories</h2><button aria-label="Close" class="secondary">×</button></header>'+
   '<div class="pack-tabs">'+frames.map((color,i)=>'<button aria-pressed="'+(pack===i)+'" style="--pack:'+color+'">'+(i===4?'Scruple':Wearables.packs[i*4].group)+'</button>').join('')+'</div>'+
   '<div class="tryon"><div class="shop-pet"></div><strong></strong></div>'+
   '<div class="pack-tray">'+items().map(i=>'<button aria-pressed="false"><img src="'+i.src+'" alt=""><span>'+i.name+'</span></button>').join('')+'</div>'+
   '<p class="shop-note"></p><button class="primary shop-action"></button><div class="pack-coins"></div><small role="status"></small>';
  node('header button').onclick=close;
  dialog.querySelectorAll('.pack-tabs button').forEach((b,i)=>b.onclick=()=>show(i));
  dialog.querySelectorAll('.pack-tray button').forEach((b,i)=>b.onclick=()=>tryOn(i));
  dialog.style.setProperty('--stage',frames[pack]);
  tryOn(pick);
 }
 function tryOn(i){
  if(!current())return close();
  selected=items()[i];
  dialog.querySelectorAll('.pack-tray button').forEach((b,j)=>b.setAttribute('aria-pressed',String(i===j)));
  const have=owned(),wearing=Wearables.forPet(pet).split('+').includes(selected.id);
  node('.shop-pet').innerHTML=spriteSVG(state.species,growthStage(),state.color,'idle',state.hat,'',combo());
  node('.tryon strong').textContent=state.name+' · '+selected.name;
  node('.shop-note').textContent=have?'Owned · Available to all your BitPals':'All 4 items · All your BitPals';
  const btn=node('.shop-action');
  btn.textContent=have?(wearing?'Remove ':'Equip ')+selected.name:'Get '+selected.group+' · $1.99';
  node('.byte-choice')?.remove();
  const pending=!have&&info?.walletOrders?.[pack===4?'xsl-pack':selected.pack];
  if(pending&&!pending.resume){
   btn.disabled=true;btn.textContent='Payment in progress';btn.onclick=null;
   node('.pack-coins').replaceChildren();node('small').textContent=pending.text;return;
  }
  if(pack===4&&!have){
   btn.textContent=pending?'Resume Scruple':'Scruple · 150,000 grains';
   btn.disabled=!uid||!navigator.onLine||!info?.scruple;
   node('small').textContent=!uid?'Sign in to purchase.':!navigator.onLine?'Connect to purchase.':!info?.scruple?'Checking Scruple availability…':'On-chain only · 0.0015 XSL + network fee';
   btn.onclick=()=>{if(current())location.assign('/bastionpay/scruple.html')};
   return;
  }
  btn.disabled=!have&&(!uid||!info?.available||!navigator.onLine);
  node('small').textContent=have?'':!uid?'Sign in to purchase.':!navigator.onLine?'Connect to purchase.':!info?'Checking checkout…':!info.available?'Checkout unavailable. Try again later.':info.mode==='test'?'Test checkout · No charge':'One-time purchase · Ask a parent before buying.';
  const coins=node('.pack-coins');
  coins.replaceChildren();
  if(!have&&uid&&navigator.onLine&&info?.packRoutes){
   for(const [route,name] of [['lightning','Lightning'],['monero','Monero']]){
    if(!info.packRoutes[route]||(pending&&pending.route!==route))continue;
    const form=document.createElement('form');
    form.action='/bastionpay/'+route+'.php';form.method='post';form.target='_self';
    const button=document.createElement('button');button.className='secondary';
    button.innerHTML='<img alt="" src="/assets/'+(route==='lightning'?'bitcoin-lightning':'monero')+'.png"><span>'+name+'<b><span hidden> · </span>$1.00</b></span>';
    if(pending)button.textContent='Resume '+name;
    form.append(button);
    form.onsubmit=e=>{
     if(!current()||owned()||!cloudCSRF){e.preventDefault();node('small').textContent='Reconnect and reopen Accessories.';return;}
     form.querySelectorAll('input').forEach(n=>n.remove());
     for(const [key,value] of Object.entries({sku:selected.pack,account:uid,csrf:cloudCSRF})){
      const field=document.createElement('input');field.type='hidden';field.name=key;field.value=value;form.append(field);
     }
     BitPalsCheckout.openWallet(e,form,node('small'));
    };
    coins.append(form);
   }
   if(coins.childElementCount){
    btn.textContent='Card · $1.99';
    node('small').textContent='50% off · Ask a parent before buying.'+(info.packRoutes.monero?' Monero purchases unlock automatically after 2 confirmations.':'');
   }
  }
  if(!pending&&!have&&pack!==4&&uid&&info?.byteShop&&navigator.onLine){
   const sku=selected.pack;
   const button=BitPalsCheckout.byteChoice(info,uid,sku,selected.group+' pack',node('small'),async result=>{
    if(!current())return;
    info.byteShop.balance=result.wallet.bytes;
    await Wearables.load(true);
    if(current()&&node('.pack-tray')){tryOn(items().indexOf(selected));node('small').textContent='Pack unlocked! Choose an accessory to equip.'}
   });
   if(button)btn.after(button);
  }
  if(pending){btn.disabled=true;node('small').textContent=pending.text;}
  btn.onclick=()=>{
   if(!current())return close();
   if(!have)return buy();
   if(!owned())return show(pack,i);
   Wearables.choose(pet,wearing?Wearables.forPet(pet).split('+').filter(id=>id!==selected.id).join('+'):combo());
   tryOn(i);
   const box=document.querySelector('[data-wearable-pet]');
   const p=state.roster.find(v=>v.instanceId===box?.dataset.wearablePet);
   if(p&&box.closest('dialog')?.open)Wearables.story(p,box.closest('dialog'),false);
  };
 }
 async function buy(){
  const item=selected,sku=item.pack;
  stop();const ticket=epoch,alive=()=>ticket===epoch&&current();
  dialog.innerHTML='<header><button class="secondary" aria-label="Back">‹</button><h2 id="shop-heading">'+item.group+'</h2><button class="secondary" aria-label="Close">×</button></header><p class="shop-note">4 accessories · $1.99 USD · One-time</p><p role="status"></p><div class="shop-frame"></div>';
  node('header button').onclick=()=>show(pack,items().indexOf(item));
  node('header button:last-child').onclick=close;
  const status=node('[role=status]');
  status.textContent='Preparing secure checkout…';
  async function confirm(orderId){
   if(!alive())return;
   status.textContent='Confirming payment…';
   try{
    for(let i=0;i<20&&alive();i++){
     const result=await cloudAPI('billing-status',{orderId});
     if(!alive())return;
     if(result.product!==sku||['disputed','refunded'].includes(result.status))throw Error('Check the order with support.');
     if(result.status==='paid')return await unlock();
     await new Promise(resolve=>setTimeout(resolve,1500));
    }
    status.textContent='Still confirming. Reopen Accessories later to check ownership.';
   }catch{status.textContent='Could not confirm payment. Check Accessories before retrying.'}
  }
  async function unlock(){
   if(!alive())return;
   await Wearables.load(true);
   if(!alive())return;
   if(!owned()){status.textContent='Updating ownership. Reopen Accessories shortly.';return}
   show(pack,items().indexOf(item));node('small').textContent='Pack unlocked! Choose an accessory to equip.';
  }
  try{
   const result=(await cloudAPI('billing-create',{pack:sku})).checkout;
   if(!alive())return;
   if(result.alreadyPurchased)return await unlock();
   if(result.completed)return await confirm(result.orderId);
   await BitPalsCheckout.stripeJS();
   if(!alive())return;
   const stripe=Stripe(result.publishableKey);
   const checkout=await (stripe.createEmbeddedCheckoutPage||stripe.initEmbeddedCheckout).call(stripe,{
    fetchClientSecret:async()=>result.clientSecret,onComplete:()=>confirm(result.orderId)});
   if(!alive()){checkout.destroy();return}
   frame=checkout;frame.mount(node('.shop-frame'));status.textContent='Secure checkout with Stripe';
  }catch(e){if(alive())status.textContent=e.message||'Checkout unavailable. Please try again later.'}
 }
 async function open(tab=0){
  if(!dialog){
   dialog=document.createElement('dialog');dialog.id='pack-shop';dialog.setAttribute('aria-labelledby','shop-heading');
   document.body.append(dialog);dialog.addEventListener('close',stop);
  }
  if(dialog.open)return;
  uid=Wearables.owner();pet=state.instanceId;info=null;
  dialog.showModal();show(Number.isInteger(tab)?tab:pack);
  if(!uid||!navigator.onLine)return;
  try{const [j]=await Promise.all([cloudAPI('billing-info'),Wearables.load(true)]);info=j.billing}
  catch{info={available:false}}
  if(current()&&node('.pack-tray'))tryOn(items().indexOf(selected));
 }
 window.addEventListener('pageshow',async e=>{
  if(!e.persisted||!current()||!node('.pack-tray'))return;
  const account=uid;
  try{const j=await cloudAPI('billing-info');await Wearables.load(true);if(current()&&uid===account&&node('.pack-tray')){info=j.billing;tryOn(items().indexOf(selected))}}catch{}
 });
 document.addEventListener('DOMContentLoaded',()=>document.getElementById('open-shop202').addEventListener('click',open));
 async function resume(){
  if(!dialog?.open||!node('.pack-tray')||document.hidden||!current()||!navigator.onLine||!uid)return;
  await Wearables.load(true);
  if(current()&&node('.pack-tray'))tryOn(items().indexOf(selected));
 }
 document.addEventListener('visibilitychange',resume);
 window.addEventListener('focus',resume);
 window.addEventListener('load',()=>{
  const url=new URL(location.href),sku=url.searchParams.get('accessories');
  if(!sku)return;
  const i=Wearables.packs.findIndex(p=>p.pack===sku);
  if(i<0)return;
  url.searchParams.delete('accessories');history.replaceState(null,'',url);
  let tries=0;const wait=setInterval(()=>{
   if(++tries>100){clearInterval(wait);return}
   if(typeof cloud==='undefined'||cloud.booting||!Wearables.owner()||document.querySelector('dialog[open]'))return;
   clearInterval(wait);open(Math.floor(i/4));
  },200);
 });
 return {open};
})();

async function openCrypto208(start){
 const list=MONSTERS.filter(m=>m.cryptoOnly),uid=Wearables.owner();
 const d=document.createElement('dialog');d.id='crypto208';
 d.innerHTML='<div class="dialog-top"><h2>Crypto Collection</h2><button class="secondary" aria-label="Close">×</button></div><nav></nav><section></section><p>One permanent partner per family. Cannot be traded, released or fused.</p><div class="purchase"></div><small></small>';
 document.body.append(d);d.onclose=()=>d.remove();d.querySelector('button').onclick=()=>d.close();
 let billing=null,idx=Math.max(0,list.findIndex(m=>m.id===start));
 const routes=['lightning','monero','scruple'],coins=['Bitcoin','Monero','Scruple'];
 function draw(){
  const m=list[idx],route=routes[idx],owned=billing?.cryptoOwned?.includes(m.id),here=state.roster.some(p=>p.species===m.id);
  d.querySelector('section').innerHTML=m.names.map((name,i)=>'<div>'+spriteSVG(m.id,i,m.color,'idle','none','', '')+'<b>'+name+'</b><small>Lv '+[1,25,50][i]+'</small></div>').join('');
  d.querySelectorAll('nav button').forEach((b,i)=>b.setAttribute('aria-pressed',String(idx===i)));
  const slot=d.querySelector('.purchase');
  slot.replaceChildren();
  const hint=d.lastElementChild;
  if(here||owned){hint.textContent=here?'Owned · Find '+m.names[0]+' in Pets.':'Purchased · Make room and sync to receive your partner.';return}
  if(!uid||!navigator.onLine||billing===null){hint.textContent=!uid?'Sign in to purchase.':!navigator.onLine?'Connect to purchase.':'Checking availability…';return}
  const pending=billing.walletOrders?.[m.id];
  if(pending&&!pending.resume){const wait=document.createElement('button');wait.disabled=true;wait.textContent='Payment in progress';slot.append(wait);hint.textContent=pending.text;return}
  if(!billing.cryptoLive||!(idx===2?billing.scruple:billing.packRoutes?.[route])){hint.textContent='Checkout temporarily unavailable.';return}
  const form=document.createElement('form'),button=document.createElement('button');
  button.className='primary';button.textContent=m.names[0]+' · '+['$0.99 via Lightning','$0.99 via Monero','100,000 grains · XSL'][idx];
  if(pending)button.textContent='Resume '+coins[idx]+' checkout';
  form.action=idx===2?'/bastionpay/scruple.html':'/bastionpay/'+route+'.php';form.method=idx===2?'get':'post';form.target='_self';
  form.onsubmit=e=>{
   if(uid!==Wearables.owner()||!navigator.onLine||!cloudCSRF){e.preventDefault();hint.textContent='Reconnect and reopen the collection.';return}
   form.querySelectorAll('input').forEach(el=>el.remove());
   for(const [name,value] of Object.entries(m.id==='grainlet'?{pet:m.id}:{sku:m.id,account:uid,csrf:cloudCSRF})){
    const input=document.createElement('input');input.type='hidden';input.name=name;input.value=value;form.append(input);
   }
   if(idx!==2)BitPalsCheckout.openWallet(e,form,hint);
  };
  form.append(button);slot.append(form);
  hint.textContent='Receive level 1 after payment confirmation and sync. '+(idx===2?'Experimental · On-chain only. ':'')+'A full collection delays delivery.';
 }
 coins.forEach((name,i)=>{const b=document.createElement('button');b.textContent=name;b.className='secondary';b.onclick=()=>{idx=i;draw()};d.querySelector('nav').append(b)});
 d.showModal();draw();
 const refreshOrder=async e=>{if(e.persisted&&d.open&&uid===Wearables.owner()){try{billing=(await cloudAPI('billing-info')).billing;if(d.open&&uid===Wearables.owner())draw()}catch{}}};
 window.addEventListener('pageshow',refreshOrder);d.addEventListener('close',()=>window.removeEventListener('pageshow',refreshOrder),{once:true});
 if(uid&&navigator.onLine){try{billing=(await cloudAPI('billing-info')).billing}catch{billing={}}if(d.open&&uid===Wearables.owner())draw()}
}
document.addEventListener('DOMContentLoaded',()=>document.querySelector('#crypto-open208').onclick=()=>openCrypto208());
