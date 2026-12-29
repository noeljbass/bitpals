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
 return {mount};
})();
