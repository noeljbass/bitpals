'use strict';
window.ByteWallet=(()=>{
 const el=id=>document.getElementById(id),open=el('byte-open'),box=el('byte-wallet');
 const coin='<svg viewBox="0 0 18 18" aria-hidden="true" shape-rendering="crispEdges"><path fill="#472543" d="M5 0h8v1h2v2h2v2h1v8h-1v2h-2v2h-2v1H5v-1H3v-2H1v-2H0V5h1V3h2V1h2Z"/><path fill="#ee892b" d="M5 1h8v1h2v2h1v2h1v6h-1v2h-2v2h-2v1H6v-1H4v-2H2v-2H1V6h1V4h1V2h2Z"/><path fill="#ffcf46" d="M5 1h8v1h2v3h1v6h-2v2h-2v2H5v-1H3v-2H2V5h1V3h2Z"/><path fill="#fff7a4" d="M5 2h7v1H6v1H4v3H3V4h1V3h1Z"/><path fill="#893525" fill-rule="evenodd" d="M6 5h5v1h1v2h-1v1h2v3h-1v1H6Zm2 2v1h2V7Zm0 3v1h3v-1Z"/></svg>';
 open.innerHTML=coin+'<span></span>';el('byte-art').innerHTML=coin;
 const label=open.querySelector('span');
 let owner=null,latest=null,serial=0;
 function format(raw){
  const n=String(raw),unit=Math.min(6,Math.floor((n.length-1)/3)),i=n.length-3*unit;
  const d=n.slice(i,i+2).replace(/0+$/,'');
  return n.slice(0,i)+(d?'.'+d:'')+' '+['B','KB','MB','GB','TB','PB','EB'][unit];
 }
 function paint(){
  const n=latest?.bytes;
  label.textContent=n==null?'Bytes':format(n);
  el('byte-amount').textContent=n==null?'—':format(n);
  el('byte-exact').textContent=n?.length>3?n.replace(/\B(?=(\d{3})+(?!\d))/g,',')+' B':'';
 }
 function refresh(){
  const id=cloudVerified()?cloud.ownerId:null;
  if(id!==owner){owner=id;latest=null;serial++;if(box.open)box.close();el('byte-log').replaceChildren()}
  const w=id&&cloud.access?.ownerId===id?cloud.access.wallet:null;
  if(w&&(!latest||w.version>latest.version))latest=w;
  paint();
 }
 function status(){
  const pending=cloud.journal?.filter(e=>e.type==='scan').length;
  el('byte-status').textContent=pending?'Scans waiting to sync: '+pending+'. New codes earn Bytes after sync.':'';
 }
 function list(rows){
  const host=el('byte-log');host.replaceChildren();
  if(!rows.length)host.textContent='Scan a new code to earn your first Bytes.';
  for(const r of rows){
   const line=document.createElement('div'),name=document.createElement('span'),date=document.createElement('small'),amount=document.createElement('b');
   name.textContent=r.kind==='treasure'?'Treasure hunt':r.kind==='upgrade'?'Unlocked · '+r.item:r.kind==='trade-in'?'Trade received':r.kind==='trade-out'?'Trade sent':r.kind==='admin-grant'?'Admin gift':r.kind==='sale'?'Sold · '+r.item:r.kind==='purchase'?'Bought · '+r.item:r.kind==='cup'?'Daily Cup winner':r.kind==='legendary'?'Legendary victory':r.count===1?'Code scan':r.count+' code scans';
   date.textContent=new Date(r.at).toLocaleString(undefined,{month:'short',day:'numeric',hour:'numeric',minute:'2-digit'});
   amount.textContent=(['purchase','trade-out','upgrade'].includes(r.kind)?'−':'+')+String(r.amount).replace(/^-/,'').replace(/\B(?=(\d{3})+(?!\d))/g,',')+' B';name.append(date);line.append(name,amount);host.append(line);
  }
 }
 async function load(){
  const who=owner,turn=++serial;
  if(!who){el('byte-status').textContent='Sign in to earn Bytes.';return}
  status();el('byte-log').textContent='Loading…';
  try{
   if(!navigator.onLine)throw Error();
   const {wallet}=await cloudAPI('wallet');
   if(!box.open||turn!==serial||who!==cloud.ownerId||wallet.ownerId!==who)return;
   if(latest&&wallet.version<latest.version){el('byte-log').textContent='Balance updated. Reopen to refresh.';return}
   latest=wallet;paint();list(wallet.history);status();
  }catch{
   if(turn===serial)el('byte-log').textContent='Showing last synced balance. Reconnect to see earnings.';
  }
 }
 open.onclick=()=>{refresh();box.showModal();load()};
 el('byte-close').onclick=()=>box.close();
 box.addEventListener('close',()=>{serial++;el('byte-log').replaceChildren()});
 refresh();return {refresh,format,reward(id,w){if(id===owner&&id===cloud.ownerId&&w&&(!latest||w.version>latest.version)){latest=w;paint()}}};
})();
