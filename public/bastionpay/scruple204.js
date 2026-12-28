'use strict';
(async()=>{
 const main=document.querySelector('main'),msg=document.querySelector('#message');
 const add=(parent,tag,text='')=>{const e=document.createElement(tag);e.textContent=text;parent.append(e);return e};
 const fail=()=>msg.textContent='Unable to update. Check your connection and reopen the store before paying.';
 const button=(p,t,fn)=>{const b=add(p,'button',t);b.onclick=async()=>{b.disabled=true;try{await fn()}catch{fail()}finally{b.disabled=false}}};
 try{
  const session=await (await fetch('/api/?action=session',{cache:'no-store'})).json();
  if(!session.user){msg.textContent='Sign in through the playground first.';return}
  async function api(op,params={}){
   const r=await fetch('/api/scruple204.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':session.csrf},body:JSON.stringify({op,owner:session.user.id,...params})});
   const j=await r.json();if(!r.ok||!j.ok)throw Error();msg.textContent='';return j.admin||j.result;
  }
  async function admin(params={}){
   const data=await api('admin',params);main.replaceChildren();
   add(main,'h2','Bastion Pay · Scruple');
   button(main,'Test connection',()=>admin({action:'test'}));
   button(main,data.active?'Pause checkout':'Enable checkout',()=>admin({action:data.active?'off':'on'}));
   const reviews=data.review.filter(i=>i.state==='overpaid'&&!i.fulfilled);
   if(reviews.length)add(main,'h2','Review overpayments');
   for(const i of reviews){
    const card=add(main,'article');
    add(card,'strong',i.sku==='grainlet'?'Grainlet':i.sku==='xsl-pack'?'Scruple Pack':Wearables.catalog.find(c=>c.id===i.sku)?.name||i.sku);
    add(card,'small','Order '+i.order_id);
    add(card,'p',i.received+' grains received · '+i.expected+' expected');
    add(card,'small',i.confirmed+' confirmed · '+i.depth+' / '+i.required_depth+' confirmations');
    const decide=(decision,question)=>async()=>{
     if(!confirm(question+' No funds will be moved. This decision is final.'))return;
     try{
      await admin({action:'resolve',decision,id:i.id,order_id:i.order_id,received:Number(i.received)});
      msg.textContent=decision==='unrelated'?'Closed as unrelated. No item granted.':'Approved and delivered.';
     }catch{
      msg.textContent='Could not verify the decision. Reload and check the order before trying again.';
     }
    };
    button(card,'Unrelated transfer',decide('unrelated','Close order '+i.order_id+' without granting an item?'));
    if(+i.confirmed===+i.received&&+i.depth>=+i.required_depth)
     button(card,'Approve fulfillment',decide('approve','Accept '+i.received+' grains for order '+i.order_id+' and grant the item without refunding the excess?'));
    else add(card,'small','Approval requires full confirmation. Refresh to check again.');
   }
   const settings=add(main,'section'),fields={};
   for(const [k,v] of Object.entries(data.editable)){const l=add(settings,'label',k);fields[k]=add(l,'input');fields[k].value=v}
   button(settings,'Save',()=>admin({action:'settings',values:Object.fromEntries(Object.entries(fields).map(([k,e])=>[k,e.value]))}));
   const t=add(main,'textarea');t.placeholder='Public receiving addresses only, one per line';t.autocomplete='off';
   button(main,'Import addresses',()=>{if(!/^(xsl1[pz][a-z0-9]{58}\s*)+$/.test(t.value.trim())){msg.textContent='Use public XSL addresses only.';return}return admin({action:'import',lines:t.value})});
   add(main,'pre',JSON.stringify(data,null,2));
  }
  if(location.hash==='#admin')return await admin();
  let timer,tick;
  function invoice(i){
   clearTimeout(timer);clearInterval(tick);main.replaceChildren();
   const box=add(main,'article');add(box,'strong',i.sku==='grainlet'?'Grainlet':i.sku==='xsl-pack'?'Scruple Pack':Wearables.catalog.find(c=>c.id===i.sku).name);
   add(box,'p',i.state==='unrelated'?'Closed · unrelated transfer':i.state==='manual_review'?'Contact support for payment review':i.fulfilled?'Your item has been delivered':({pending:'Awaiting payment',detected:'Payment detected',confirming:'Waiting for network confirmations',paid:'Payment confirmed'})[i.state]||i.state.replaceAll('_',' '));
   add(box,'small',i.depth+' / '+i.required_depth+' confirmations · '+i.received+' grains detected');
   add(box,'p',i.amount+' XSL · '+i.expected+' grains');
   if(['pending','detected','confirming'].includes(i.state))add(box,'small','Your item unlocks automatically after '+i.required_depth+' network confirmations.');
   const deadline=Date.now()+1000*i.remaining;
   if(i.state==='pending'&&i.remaining>0&&i.enabled){
    const clock=add(box,'strong'),pay=add(box,'div');pay.id='payment';
    const update=()=>{const s=Math.max(0,Math.ceil((deadline-Date.now())/1000));clock.textContent=s?'Expires in '+Math.floor(s/60)+':'+String(s%60).padStart(2,'0'):'Expired. Do not send.';pay.hidden=!s};
    tick=setInterval(update,1000);update();
    add(pay,'small','Send once only. Do not resend while awaiting detection.');
    add(pay,'p',i.address);
    for(const [name,val] of [['address',i.address],['amount',i.amount]])button(pay,'Copy '+name,async()=>{await navigator.clipboard.writeText(val);msg.textContent='Copied '+name});
    const link=add(pay,'a','Open wallet');link.href=i.uri;link.className='open';
    try{pay.append(new ZXingBrowser.BrowserQRCodeSvgWriter().write(i.uri,280,280))}catch{add(pay,'small','Copy the address and amount into your wallet.')}
   }else if(!i.fulfilled)add(box,'small','Do not send additional funds. Contact support for partial, late or excess payments.');
   add(box,'small','Order '+i.order_id);
   if(!i.fulfilled&&['pending','confirming','detected','partially_paid'].includes(i.state)){
    const poll=async()=>{try{invoice(await api('status',{id:i.id}))}catch{document.querySelector('#payment')?.remove();fail();timer=setTimeout(poll,30000)}};
    timer=setTimeout(poll,15000);
   }
   add(main,'a','Back to items').href=location.pathname+location.search;
  }
  const shop=await api('shop');
  for(const item of shop){
   if(item.sku!==(location.search==='?pet=grainlet'?'grainlet':'xsl-pack')&&['grainlet','xsl-pack'].includes(item.sku))continue;
   const c=Wearables.catalog.find(c=>c.id===item.sku),box=add(main,'article');
   if(item.sku==='grainlet'){
    add(box,'strong','Grainlet');add(box,'small','Level 1 · Permanent partner. Open your playground and sync after confirmation. If full, make one space first.');
   }else if(item.sku==='xsl-pack'){
    add(box,'strong','Scruple Pack');
    for(const piece of Wearables.catalog.filter(x=>x.pack==='xsl')){
     const row=add(box,'div');row.style.cssText='display:flex;align-items:center;gap:12px';
     const icon=add(row,'img');icon.src=piece.src;icon.alt='';icon.style.cssText='width:42px;height:42px;margin:0';
     add(row,'span',piece.name);
    }
    add(box,'small',item.label);
   }else{
   const img=add(box,'img');img.src=c.src;img.alt='';
   add(box,'strong',c.name);add(box,'small',item.label);}
   if(!item.legacy)add(box,'p',item.amount+' XSL · '+item.price+' grains');
   if(item.id)button(box,item.owned?'Owned · Receipt':'View order',async()=>invoice(await api('status',{id:item.id})));
   else if(item.enabled){
    const key=Array.from(crypto.getRandomValues(new Uint8Array(16)),n=>n.toString(16).padStart(2,'0')).join('');
    button(box,['grainlet','xsl-pack'].includes(item.sku)?'Create on-chain invoice':'Pay with Scruple',async()=>invoice(await api('create',{order_id:key,sku:item.sku})));
   }else add(box,'small','Checkout paused');
  }
 }catch{fail()}
})();