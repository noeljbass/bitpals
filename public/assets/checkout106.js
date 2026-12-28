 'use strict';
const BitPalsCheckout=(()=>{let stripePromise=null,checkout=null,csrf='',currentUser=null,lifecycle=0;
function alive(host,stamp){return stamp===lifecycle&&host.isConnected&&(!host.closest('dialog')||host.closest('dialog').open);}
async function api(action,body){if(typeof cloudAPI==='function')return cloudAPI(action,body);const {response,result}=await PocketNet.json('/api/?action='+encodeURIComponent(action),{method:body===undefined?'GET':'POST',credentials:'same-origin',cache:'no-store',headers:{'X-BB-Client':'163',...(body===undefined?{}:{'Content-Type':'application/json','X-CSRF-Token':csrf})},body:body===undefined?undefined:JSON.stringify(body)},25000);if(result.csrf)csrf=result.csrf;if(!response.ok||!result.ok)throw Object.assign(Error(result.error||'Payment request could not complete.'),{status:response.status});return result;}
function stripeJS(){if(window.Stripe)return Promise.resolve();if(!stripePromise)stripePromise=new Promise((resolve,reject)=>{const s=document.createElement('script');s.src='https://js.stripe.com/v3/';s.onload=resolve;s.onerror=()=>{stripePromise=null;s.remove();reject(Error('Unable to load the secure payment form. Check your connection and try again.'));};document.head.append(s);});return stripePromise;}

// Reserve using a same-origin request. Only navigate once a wallet checkout exists.
async function openWallet(event,form,status){
 event.preventDefault();
 if(!event.isTrusted||form.dataset.opening)return;
 const route=new URL(form.action).pathname.match(/^\/bastionpay\/(lightning|monero)\.php$/)?.[1];
 if(!route)return;
 form.dataset.opening='1';
 const button=form.querySelector('button');
 const body=new URLSearchParams(new FormData(form));
 button.disabled=true;
 try{
  for(let attempt=0;attempt<2;attempt++){
   status.textContent='Opening Bastion Pay…';
   const response=await fetch('/bastionpay/'+route+'.php',{method:'POST',credentials:'same-origin',cache:'no-store',redirect:'error',headers:{'X-BitPals-Wallet':'1'},body});
   const result=await response.json();
   if(!form.isConnected||form.closest('dialog:not([open])'))return;
   if(response.ok&&/^[a-f0-9]{64}$/.test(result.token)){
    if(body.get('sku')==='premium_once')window.addEventListener('pageshow',e=>{const host=form.closest('#premium-page,.premium-content');if(e.persisted&&host?.isConnected&&!host.closest('dialog:not([open])'))mount(host)},{once:true});
    location.assign('https://pay.bastiontech.org/'+route+'/'+result.token);
    return;
   }
   if(!attempt&&response.status===409&&/^[a-f0-9]{32}$/.test(result.card)){
    if(confirm('Close the unpaid card checkout for this item and switch to '+(route==='lightning'?'Lightning':'Monero')+'? The old card form will stop working.')){
     body.set('expireCard',result.card);continue;
    }
    status.textContent='Card checkout left open.';return;
   }
   status.textContent=result.error||'Reopen checkout to try again.';return;
  }
 }catch{status.textContent='Could not connect. Reopen checkout and try again.'}
 finally{delete form.dataset.opening;button.disabled=false}
}
function cleanup(){lifecycle++;if(checkout){checkout.destroy();checkout=null;}}
function el(tag,text,cls=''){const e=document.createElement(tag);e.textContent=text;e.className=cls;return e;}
function byteChoice(info,owner,sku,label,status,done){
 const price=info?.byteShop?.prices?.[sku];
 if(!price||!owner||info.byteShop.owner!==owner)return null;
 const balance=BigInt(info.byteShop.balance),cost=BigInt(price),fmt=n=>n.toLocaleString('en-US');
 const button=el('button','','secondary button byte-choice');
 button.type='button';button.dataset.byteSku=sku;
 button.style.cssText='display:block;width:100%;margin:8px 0;padding:10px;line-height:1.4;height:auto;white-space:normal;border-radius:8px';
 const short=price===1000000?'1 MB':'400 KB';
 button.disabled=balance<cost;
 button.textContent=button.disabled?short+' · '+fmt(cost-balance)+' Bytes to go':'Unlock with '+short;
 const detail=el('small',fmt(balance)+' Bytes available');
 detail.style.cssText='display:block;font-weight:normal;font-size:12px;color:inherit';
 button.append(detail);
 button.onclick=async()=>{
  if(button.disabled||!confirm('Unlock '+label+' on this account for '+fmt(cost)+' Bytes?\n\nBalance after purchase: '+fmt(balance-cost)+' Bytes. This purchase is permanent.'))return;
  button.disabled=true;button.textContent='Unlocking…';
  let result;
  try{result=await api('byte-unlock',{sku,owner,price})}
  catch(error){
   if(button.isConnected){button.textContent='Check and retry · '+short;button.disabled=false;status.textContent=error.message}
   return;
  }
  if(typeof cloud!=='undefined'&&cloud.ownerId===owner&&cloud.access?.ownerId===owner){
   cloud.access.wallet=result.wallet;window.ByteWallet?.refresh();
  }
  if(!button.isConnected)return;
  button.textContent='Unlocked ✓';
  try{await done(result)}catch{status.textContent='Unlocked. Reopen to refresh your account.'}
 };
 return button;
}

async function mount(host){cleanup();const stamp=lifecycle;host.replaceChildren();const top=el('div','','premium-heading');top.append(el('h2','BitPals Premium'));
host.append(top,el('p','One-time upgrade · No subscription','premium-price'));const list=el('ul','');for(const text of ['16 exclusive monster families · 48 forms (3 per family)','Find 10 rare counter chips through scans and Data Diving','Gradient, polka-dot and glass skins','Collectible habitats and playground color palettes'])list.append(el('li',text));host.append(list);if(typeof PremiumShowcase107!=='undefined'){const preview=el('details','','premium-preview');preview.open=host.id==='premium-page';const summary=el('summary','See Premium');const gallery=el('div');gallery.innerHTML=PremiumShowcase107;preview.append(summary,gallery);host.append(preview);}const status=el('p','Checking your account…','premium-message');status.setAttribute('role','status');host.append(status);if(!navigator.onLine){status.textContent='Connect to purchase Premium.';return;}let info;try{const s=await api('session');if(!alive(host,stamp))return;currentUser=s.user;csrf=s.csrf||csrf;if(!s.user){status.textContent='Sign in to choose the account receiving Premium.';const a=el('a','Sign in or create an account','button');a.href='/account/?mode=login&next=premium';host.append(a);return;}if(typeof cloud!=='undefined'&&cloud.mode==='verified'&&cloud.ownerId!==s.user.id){status.textContent='Sign in to the same account you are playing before purchasing.';return;}status.textContent='For account: '+s.user.username;info=(await api('billing-info')).billing;if(!alive(host,stamp))return;if(info.purchased||info.entitled){status.append(el('p','Premium active ✓'));host.append(playLink());return;}const choices=[],pending=info.walletOrders?.premium_once;
 if(pending)status.textContent=pending.text;
 if(pending&&!pending.resume){const wait=el('button','Payment in progress','button');wait.disabled=true;host.append(wait);return;}
{
 const group=el('div','','premium-bitcoin');
 const row=el('div','','premium-coins');
 const note=el('p','Ask a parent or guardian before buying.','coin-note');
 for(const [route,icon,label,price,enabled] of [
  ['lightning','bitcoin-lightning','Bitcoin Lightning','$2.50',info.lightning!==false],
  ['monero','monero','Monero','$2.50',info.monero===true]
 ]){
   if(pending&&pending.route!==route)continue;
   const form=el('form','');
   form.method='post';form.action='/bastionpay/'+route+'.php';
   form.target='_self';
   const nonce=Array.from(crypto.getRandomValues(new Uint8Array(16)),n=>n.toString(16).padStart(2,'0')).join('');
   for(const [name,value] of Object.entries({sku:'premium_once',nonce,csrf,account:currentUser.id})){
     const field=document.createElement('input');
     field.type='hidden';field.name=name;field.value=value;form.append(field);
   }
   const button=el('button','','premium-coin');
   button.type='submit';button.disabled=!enabled;
   button.setAttribute('aria-label','Pay with '+label+' · '+price+(enabled?'':' · unavailable'));
   const img=document.createElement('img');img.alt='';img.src='/assets/'+icon+'.png';img.width=76;img.height=76;
   button.append(img);
   form.append(button,el('strong',label),el('span',price));
   form.append(el('small',pending?'Resume checkout':enabled?'50% off':'Unavailable','coin-offer'));
   if(route==='lightning'){
     const estimate=el('small','Live rate at checkout');
     form.append(estimate);
     const update=async()=>{
       if(!alive(host,stamp))return;
       estimate.textContent='Live rate at checkout';
       try{
         const response=await fetch('/bastionpay/rate.php',{cache:'no-store',credentials:'omit',signal:AbortSignal.timeout(6000)});
         if(response.ok){
           const {sats}=await response.json();
           if(Number.isSafeInteger(sats)&&sats>0)estimate.textContent='About '+sats.toLocaleString('en-US')+' sats';
         }
       }catch{}
       if(alive(host,stamp))setTimeout(update,60000);
     };
     setTimeout(update,0);
   }
   if(route==='monero'&&enabled)form.append(el('small','Premium unlocks automatically after 2 confirmations.'));
   if(enabled)choices.push(button);
   form.onsubmit=event=>{
     if(!alive(host,stamp)||button.disabled||!enabled)return false;
     if(typeof cloud!=='undefined'&&cloud.mode==='verified'&&cloud.ownerId!==currentUser.id){
       status.textContent='Sign in to the same account you are playing before purchasing.';return false;
     }
     openWallet(event,form,status);
     return false;
   };
   row.append(form);
 }
 group.append(row,note);host.append(group);
}
if(!pending){
 const buyBytes=byteChoice(info,currentUser.id,'premium_once','Lifetime Premium',status,async()=>{
  if(!alive(host,stamp))return;
  cleanup();host.replaceChildren(el('h2','Premium unlocked ✓'),el('p','Lifetime access for '+currentUser.username),playLink());
  if(typeof cloudSync==='function')await cloudSync(true);
 });
 if(buyBytes){choices.push(buyBytes);host.insertBefore(buyBytes,host.querySelector('.premium-bitcoin'))}
}
if(pending)return;
if(!info.available){status.append(el('p','Cash checkout is temporarily unavailable. Please try again later.'));return;}if(info.mode==='test')status.append(el('p','TEST CHECKOUT · No real payment','premium-test-notice'));const button=el('button','Pay with cash · $4.99','button');button.type='button';button.style.width='100%';
host.insertBefore(button,host.querySelector('.premium-bitcoin'));button.onclick=async()=>{if(!alive(host,stamp))return;button.disabled=true;choices.forEach(b=>b.disabled=true);const preview=host.querySelector('.premium-preview');if(preview)preview.open=false;status.textContent='Preparing secure payment…';try{if(typeof cloudSync==='function'){if(activeDrill||(battle&&!battle.done)||evolutionBusy)throw Error('Finish your current activity first.');await cloudSync(true);if(!alive(host,stamp))return;if(cloud.journal.length||cloud.request||cloud.syncing||cloud.conflict||cloud.error)throw Error('Finish syncing your progress before purchasing.');}const result=(await api('billing-create',{})).checkout;if(!alive(host,stamp))return;if(result.alreadyPurchased){status.textContent='Premium purchased ✓';host.append(playLink());return;}button.remove();host.querySelector('.premium-bitcoin')?.remove();if(result.completed){await complete(host,status,result.orderId);return;}await stripeJS();if(!alive(host,stamp))return;const frame=el('div','','premium-payment');host.append(frame);const stripe=Stripe(result.publishableKey),create=stripe.createEmbeddedCheckoutPage?.bind(stripe)||stripe.initEmbeddedCheckout?.bind(stripe);if(!create)throw Error('Secure checkout needs a browser update.');const candidate=await create({fetchClientSecret:async()=>result.clientSecret,onComplete:()=>{if(alive(host,stamp))complete(host,status,result.orderId);}});if(!alive(host,stamp)){candidate.destroy();return;}checkout=candidate;checkout.mount(frame);status.textContent='Secure payment for '+currentUser.username+'. Card details are handled by Stripe.';}catch(e){if(!alive(host,stamp))return;status.textContent=e.message;button.disabled=false;choices.forEach(b=>b.disabled=false);if(!button.isConnected)host.append(button);}};}catch(e){if(alive(host,stamp))status.textContent=e.message;}}
function playLink(){if(typeof cloud!=='undefined'){const button=el('button','Back to playing','button');button.type='button';button.onclick=()=>document.querySelector('#purchase-dialog')?.close();return button;}const a=el('a','Open BitPals','button');a.href='/play/';return a;}
async function complete(host,status,orderId){if(!host.isConnected||host.closest('dialog')&&!host.closest('dialog').open)return;cleanup();const stamp=lifecycle;host.querySelector('.premium-payment')?.remove();status.textContent='Confirming your payment…';try{for(let i=0;i<20;i++){const r=await api('billing-status',{orderId});if(!alive(host,stamp))return;if(r.purchased){status.textContent='Payment confirmed. Premium is unlocked for '+currentUser.username+'.';if(typeof cloudSync==='function')await cloudSync(false);if(!alive(host,stamp))return;if(r.access?.test?.override?.premium===false)status.textContent='Payment confirmed. End Free test mode in Settings to use Premium.';host.append(playLink());return;}if(['refunded','disputed'].includes(r.status)){status.textContent='Premium access is suspended for this payment. Your collection is saved.';host.append(playLink());return;}await new Promise(resolve=>setTimeout(resolve,1500));}if(!alive(host,stamp))return;status.textContent='Your payment is still being confirmed. Your account will unlock automatically after Stripe confirms it.';}catch(e){if(!alive(host,stamp))return;status.textContent='If payment completed, your purchase is saved to your account. Sign in again or reopen BitPals to refresh access.';}const retry=el('button','Check payment again','secondary');retry.type='button';retry.onclick=()=>{retry.remove();complete(host,status,orderId);};host.append(retry,playLink());}
function open(){if(typeof activeDrill!=='undefined'&&(activeDrill||(battle&&!battle.done)||evolutionBusy)){if(typeof toast==='function')toast('Finish your activity first.');return;}let d=document.querySelector('#purchase-dialog');if(!d){d=document.createElement('dialog');d.id='purchase-dialog';d.className='premium-dialog';const close=el('button','×','premium-close');close.type='button';close.setAttribute('aria-label','Close Premium');close.onclick=()=>d.close();const host=el('div','','premium-content');d.append(close,host);d.addEventListener('close',cleanup);document.body.append(d);}d.showModal();mount(d.querySelector('.premium-content'));}
document.addEventListener('DOMContentLoaded',()=>{const page=document.querySelector('#premium-page');if(page)mount(page);document.querySelectorAll('[data-open-premium]').forEach(button=>button.addEventListener('click',open));});return {open,mount,stripeJS,openWallet,byteChoice};})();
