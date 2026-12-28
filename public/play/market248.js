'use strict';
(()=>{
 const d=document.createElement('dialog');
 d.id='market248';d.setAttribute('aria-label','Byte marketplace');
 document.body.append(d);
 const q=s=>d.querySelector(s),all=s=>d.querySelectorAll(s),money=n=>BigInt(n).toLocaleString('en-US')+' B';
 let kind='pets',chipStacks=[],spares={},stacks=[],mode='browse',owner,items=[],balance='0',busy=false,selected=null,page=0;
 // Compare to the same permanent capture log used in the Guide.
 function discovery(p){
  const g=state.fieldGuide?.[p.species],forms=guideForms(g);
  if(guideKnownSkins(p.species,p.stage).includes(p.color))return '';
  if(forms.includes(p.stage)||state.roster.some(o=>o.species===p.species&&o.evolutionSeen===p.stage))return 'New skin';
  return forms.length||state.roster.some(o=>o.species===p.species)?'New form':'New Pal';
 }
 function missingLabel(p){
  if(mode!=='browse'||p.mine)return '';
  const label=discovery(p);
  return label?'<span class="market-new257">'+label+'</span>':'';
 }
 const skin=p=>Skins.label(p.color).split(' · ')[0];
 const sprite=p=>spriteSVG(p.species,p.stage,p.color,'idle','none');
 function message(text){q('output').textContent=text}
 function ready(){
  return cloudVerified()&&cloud.ownerId===owner&&!cloud.authNeeded&&!cloud.conflict&&!cloudExternal&&!cloud.syncing&&!cloud.request&&!cloud.journal.length;
 }
 function inventory(){
  return state.roster.filter(p=>p.instanceId!==state.instanceId&&!isFavorite(p.instanceId)&&!monsterById(p.species).cryptoOnly&&!CupLocks.held(p.instanceId)&&!isResting(p)).map(p=>({
   ...p,id:p.instanceId,stage:p.evolutionSeen,form:monsterById(p.species).names[p.evolutionSeen],level:petLevel(p,state),element:ELEMENT_RULES.species[p.species]?.element||''
  }));
 }
 function reset(){
  page=0;selected=null;
  q('input').value='';all('select').forEach(x=>x.selectedIndex=0);
  q('[data-sort]').querySelector('[value=price]').disabled=mode==='sell';q('[data-budget]').hidden=mode!=='browse';
  q('[data-max]').value='';
  all('[data-tab]').forEach(b=>b.setAttribute('aria-pressed',String(mode===b.dataset.tab)));
  draw();
 }
 const stackName=p=>p.chip?chips.find(c=>c.id===p.chip).name:foods[p.food].name;
 const stackArt=p=>p.chip?chipSVG(p.chip):foodSVG(p.food);
 function stackDetail(p){
  selected=p;message('');q('.market-controls').hidden=true;q('.market-pages').hidden=true;
  const buy=mode==='browse',mine=mode==='mine',grid=q('.market-results'),premium=p.food===11&&!PocketPremium.has();
  grid.innerHTML='<section class="market-detail"><button data-back>← Back</button><div class="market-art">'+stackArt(p)+'</div><h3>'+esc(stackName(p))+'</h3><p>'+p.quantity+' '+(mine?'listed':'available')+(buy?' · '+money(p.price)+' each':'')+(buy&&p.chip?(state.chips.includes(p.chip)?' · Adds spares':' · First copy unlocks the chip. Extras become spares.'):'')+'</p>'+
   (mine?'':'<label>Quantity<input data-qty type="number" min="1" max="'+p.quantity+'" value="1" inputmode="numeric"></label>')+
   (buy?'':'<label>Bytes per '+(p.chip?'chip':'item')+'<input data-unit inputmode="numeric" maxlength="19" placeholder="Price" value="'+(mine?p.price:'')+'"></label>')+
   '<p data-total aria-live="polite"></p><button class="primary wide" data-go></button>'+
   (mine?'<button class="wide" data-withdraw>Withdraw remaining '+p.quantity+'</button>':buy?'':p.chip?'<p>Only spares are reserved. Your first copy stays equipped or ready to use.</p>':'<p>Listed items leave your bag until sold or withdrawn.</p>')+'</section>';
  grid.scrollTop=0;q('[data-back]').onclick=()=>{message('');draw()};
  const btn=q('[data-go]');
  function recalc(){
   const n=mine?p.quantity:Number(q('[data-qty]').value),price=buy?p.price:q('[data-unit]').value.trim();
   const valid=Number.isInteger(n)&&n>0&&n<=p.quantity&&/^[1-9]\d{0,18}$/.test(price);
   const total=valid?BigInt(n)*BigInt(price):0n,short=buy&&total>BigInt(balance);
   btn.disabled=!valid||total>9223372036854775807n||short||(buy&&premium);
   btn.textContent=buy?(premium?'Premium required':short?'Not enough Bytes':valid?'Buy '+n+' for '+money(total):'Buy'):mine?'Update price':'List for sale';
   q('[data-total]').textContent=!valid?'Enter a valid quantity and price.':total>9223372036854775807n?'Total too large':buy?'Total · '+money(total):money(total)+' total · 5% market fee';
   btn.onclick=()=>submit(buy?'buy':mine?'price':'list',price,n);
  }
  grid.querySelectorAll('input').forEach(el=>el.oninput=recalc);recalc();
  if(mine)q('[data-withdraw]').onclick=()=>submit('withdraw');
 }
 function drawStacks(){
  const term=q('input').value.trim().toLowerCase(),limit=q('[data-max]').value.trim();
  const isChip=kind==='chips',pool=isChip?chipStacks:stacks,key=isChip?'chip':'food';
  const stock=isChip?chips.map(c=>({chip:c.id,quantity:spares[c.id]})):foods.map((f,food)=>({food,quantity:state.food[food]}));
  const rows=(mode==='sell'?stock.filter(p=>p.quantity&&!pool.some(s=>s.mine&&s[key]===p[key])):pool.filter(p=>p.mine===(mode==='mine')))
   .filter(p=>stackName(p).toLowerCase().includes(term)&&(mode!=='browse'||!limit||(/^\d+$/.test(limit)&&BigInt(p.price)<=BigInt(limit))));
  if(q('[data-sort]').value==='price'&&mode!=='sell')rows.sort((a,b)=>Number(BigInt(a.price)-BigInt(b.price)));
  const size=12,visible=rows.slice(page*size,(page+1)*size),grid=q('.market-results');
  grid.innerHTML=visible.map((p,i)=>'<button data-food-item="'+i+'"><span class="market-art">'+stackArt(p)+'</span><b>'+esc(stackName(p))+'</b><small>'+(p.chip&&!state.chips.includes(p.chip)?'New · ':'')+'×'+p.quantity+'</small><strong>'+(mode==='sell'?'List':money(p.price)+' each')+'</strong></button>').join('');
  if(!visible.length)grid.textContent=isChip?(mode==='sell'?'Only spare chips can be listed. Check My listings for reserved copies.':'No matching chip listings.'):mode==='sell'?'No matching food. Check My listings for reserved items.':'No matching food listings.';
  all('[data-food-item]').forEach(b=>b.onclick=()=>stackDetail(visible[Number(b.dataset.foodItem)]));
  q('.market-pages').hidden=rows.length<=size;q('[data-prev]').disabled=!page;q('[data-next]').disabled=(page+1)*size>=rows.length;
  q('[data-count]').textContent=(page+1)+' / '+Math.ceil(rows.length/size);grid.scrollTop=0;
 }


 function draw(){
  selected=null;q('.market-controls').hidden=false;
  const stackMode=kind!=='pets',search=kind==='chips'?'Find a chip':'Find food';
  q('[data-element]').hidden=q('[data-skin]').hidden=stackMode;
  q('[data-sort] [value=level]').disabled=stackMode;
  q('input').placeholder=stackMode?search:'Find a partner';
  q('input').setAttribute('aria-label',stackMode?search:'Search species or skin');
  q('[data-max]').placeholder=stackMode?'Max B each':'Max B';
  all('[data-kind]').forEach(b=>b.setAttribute('aria-pressed',String(kind===b.dataset.kind)));
  q('[data-discovery]').hidden=stackMode||mode!=='browse';
  if(stackMode)return drawStacks();
  const filter=mode==='browse'?q('[data-discovery]').value:'';
  const term=q('input').value.trim().toLowerCase(),element=q('[data-element]').value,rarity=q('[data-skin]').value,order=q('[data-sort]').value;
  const limit=q('[data-max]').value.trim();
  const rows=(mode==='sell'?inventory():items.filter(p=>p.mine===(mode==='mine'))).filter(p=>{
    if(filter){const kind=discovery(p);if(!kind||(filter!=='all'&&filter!==kind))return false;}
    const m=monsterById(p.species);
    return (!element||p.element===element)&&(!rarity||Skins.rarity(p.color)===rarity)&&(!term||[m.names[0],p.form,skin(p),'lv '+p.level,p.name||''].join(' ').toLowerCase().includes(term))&&
     (mode!=='browse'||!limit||(/^\d+$/.test(limit)&&BigInt(p.price)<=BigInt(limit)));
  });
  if(order==='level')rows.sort((a,b)=>b.level-a.level);
  if(order==='price'&&mode!=='sell')rows.sort((a,b)=>Number(BigInt(a.price)-BigInt(b.price)));
  const size=12,visible=rows.slice(page*size,(page+1)*size);
  const grid=q('.market-results');
  grid.innerHTML=visible.map((p,i)=>'<button type="button" data-item="'+i+'"><span class="market-art">'+sprite(p)+'</span><b>'+esc(p.form)+'</b><small>Lv '+p.level+' · '+esc(skin(p))+'</small>'+missingLabel(p)+'<strong>'+(mode==='sell'?esc(p.name)+' #'+p.id.slice(-4):money(p.price))+'</strong></button>').join('');
  if(!visible.length)grid.textContent=mode==='sell'?'No matches. Choose an awake, unstarred partner you haven’t equipped. Listed, Cup and account-bound pets are protected.':mode==='mine'?'No matching listings.':'No matches yet. Try another search or list a partner.';
  all('[data-item]').forEach(b=>b.onclick=()=>detail(visible[Number(b.dataset.item)]));
  q('.market-pages').hidden=rows.length<=size;
  q('[data-prev]').disabled=!page;q('[data-next]').disabled=(page+1)*size>=rows.length;
  q('[data-count]').textContent=(page+1)+' / '+Math.ceil(rows.length/size);
  grid.scrollTop=0;
 }
 function detail(p){
  selected=p;message('');q('.market-controls').hidden=true;q('.market-pages').hidden=true;
  const buy=mode==='browse',mine=mode==='mine',grid=q('.market-results');
  grid.innerHTML='<section class="market-detail"><button data-back>← Back</button><div class="market-art">'+sprite(p)+'</div><h3>'+esc(p.form)+' · Lv '+p.level+'</h3>'+missingLabel(p)+'<p>'+esc(skin(p))+' · '+esc(p.element)+' · #'+p.id.slice(-4)+'</p><div class="market-stats">'+[['HP',p.hp],['ATK',p.attack],['DEF',p.defense],['DISC',p.discipline]].map(([k,v])=>'<div>'+k+'<b>'+v+'</b></div>').join('')+'</div>'+
   (buy?'<strong>'+money(p.price)+'</strong><p>Chips and wearables stay with the seller.</p><button class="primary wide" data-buy>Buy for '+money(p.price)+'</button>':
   '<label>Price in Bytes<input inputmode="numeric" autocomplete="off" maxlength="19" placeholder="1000" data-price></label><p data-net></p><p>Listed pets stay in your collection and cannot play or trade until withdrawn.</p><button class="primary wide" data-list>'+(mine?'Update price':'List for sale')+'</button>'+(mine?'<button class="wide" data-withdraw>Withdraw listing</button>':''))+'</section>';
  grid.scrollTop=0;q('[data-back]').onclick=()=>{message('');draw()};
  if(buy){
   const btn=q('[data-buy]');
   if(BigInt(balance)<BigInt(p.price)){btn.disabled=true;btn.textContent='Need '+money(BigInt(p.price)-BigInt(balance))+' more'}
   else if(!PocketPremium.has()&&(PocketPremium.rare.includes(p.species)||Skins.rarity(p.color)==='uncommon')){btn.disabled=true;btn.textContent='Premium required'}
   btn.onclick=()=>{if(confirm('Buy '+p.form+' for '+money(p.price)+'? This purchase is final.'))submit('buy')};
  }else{
   const price=q('[data-price]');
   price.value=mine?p.price:'';
   price.oninput=()=>{
    const valid=/^[1-9]\d{0,18}$/.test(price.value)&&BigInt(price.value)<=9223372036854775807n;
    q('[data-list]').disabled=!valid;
    const n=valid?BigInt(price.value):0n;
    q('[data-net]').textContent=valid?'5% fee: '+money(n/20n)+' · You get '+money(n-n/20n):'Enter whole Bytes. 1 KB = 1,000 B.';
   };
   price.oninput();q('[data-list]').onclick=()=>submit(mine?'price':'list',price.value);
   if(mine)q('[data-withdraw]').onclick=()=>submit('withdraw');
  }
 }
 async function browse(){
  const j=await cloudAPI('market');
  if(!ready()||j.ownerId!==owner)throw Error('Account changed. Close and sync before continuing.');
  items=j.cards;chipStacks=j.chipCards||[];spares=j.spares||{};stacks=j.foodCards||[];balance=j.wallet.bytes;
  q('.market-balance').textContent=money(balance);
  reset();
 }
 async function submit(op,price,quantity){
  if(!selected||busy)return;
  if(!ready())return message('Close the market and sync before continuing.');
  busy=true;d.setAttribute('aria-busy','true');message('Saving…');
  const target=selected;
  try{
   const j=await cloudAPI('market',{op,owner,id:target.id,quote:target.quote,price,chip:target.chip,food:target.food,quantity,revision:cloud.revision});
   if(!ready()||j.save.access.ownerId!==owner)throw Error('Refresh your save to see the latest result.');
   cloudInstall(j.save);await SaveDB.flush();cloudBadge();
   mode=op==='buy'?'browse':'mine';
   message(({list:'Listed for sale.',price:'Price updated.',withdraw:'Listing withdrawn.',buy:target.chip?quantity+' × '+stackName(target)+' received.':target.food!==undefined?quantity+' × '+foods[target.food].name+' added to your bag.':target.form+' joined your collection!'})[op]);
   try{await browse()}catch{q('.market-results').textContent='Reopen to see updated listings.'}
  }catch(err){message(err.message+' Refresh before retrying.')}
  finally{busy=false;d.removeAttribute('aria-busy')}
 }
 async function open(){
  if(busy||d.open)return;
  if(!cloudVerified()||!navigator.onLine)return toast('Sign in and go online to use the marketplace.');
  if(document.querySelector('#byte-wallet')?.open)document.querySelector('#byte-wallet').close();
  owner=cloud.ownerId;mode='browse';kind='pets';busy=true;
  try{
   if(cloud.syncing)await new Promise(resolve=>{let n=0;const t=setInterval(()=>{if(!cloud.syncing||++n>=50){clearInterval(t);resolve()}},100)});
   if(!ready()&&!cloud.syncing)await cloudSync(true);
   if(!ready()||cloudGameplayBusy())return toast('Finish syncing before opening the market.');
   d.innerHTML='<div class="market-head"><h2>Marketplace</h2><b class="market-balance"></b><button class="icon-button" aria-label="Close market" data-exit>×</button></div><div class="market-tabs"><button data-kind="pets">Partners</button><button data-kind="food">Food</button><button data-kind="chips">Chips</button></div><div class="market-tabs"><button data-tab="browse">Browse</button><button data-tab="sell">Sell</button><button data-tab="mine">My listings</button></div><output role="status">Loading…</output><div class="market-controls"><input type="search" aria-label="Search species or skin" placeholder="Find a partner"><label data-budget><input data-max maxlength="19" inputmode="numeric" placeholder="Max B" aria-label="Maximum Bytes"></label><select data-discovery aria-label="Guide discoveries"><option value="">All partners</option><option value="all">Undiscovered only</option><option>New Pal</option><option>New form</option><option>New skin</option></select><select data-element aria-label="Element"><option value="">Elements</option>'+['Fire','Water','Wood','Electric'].map(t=>'<option value="'+t.toLowerCase()+'">'+t+'</option>').join('')+'</select><select data-skin aria-label="Skin rarity"><option value="">Skins</option>'+[...new Set(Object.keys(COLOR_NAMES).map(c=>Skins.rarity(c)))].map(t=>'<option>'+esc(t)+'</option>').join('')+'</select><select data-sort aria-label="Sort"><option>Latest</option><option value="price">Cheapest</option><option value="level">Top level</option></select></div><div class="market-results"></div><div class="market-pages" hidden><button data-prev>←</button><span data-count></span><button data-next>→</button></div><button data-refresh>Refresh listings</button>';
   d.showModal();d.setAttribute('aria-busy','true');
   q('[data-exit]').onclick=()=>{if(!busy)d.close()};
   all('[data-kind]').forEach(b=>b.onclick=()=>{kind=b.dataset.kind;message('');reset()});
   all('[data-tab]').forEach(b=>b.onclick=()=>{mode=b.dataset.tab;message('');reset()});
   all('input,select').forEach(e=>e.oninput=()=>{page=0;draw()});
   q('[data-prev]').onclick=()=>{page--;draw()};q('[data-next]').onclick=()=>{page++;draw()};
   q('[data-refresh]').onclick=async()=>{if(busy)return;busy=true;d.setAttribute('aria-busy','true');try{await browse();message('')}catch(e){message(e.message)}finally{busy=false;d.removeAttribute('aria-busy')}};
   items=[];await browse();message('');
  }catch(e){if(d.open)message(e.message);else toast(e.message)}
  finally{busy=false;d.removeAttribute('aria-busy')}
 }
 d.addEventListener('click',e=>{if(busy)e.stopImmediatePropagation()},true);
 d.oncancel=e=>{if(busy)e.preventDefault()};
 d.onclose=()=>{items=[];selected=null;d.replaceChildren();if(cloudVerified())cloudSync(false)};
 document.addEventListener('click',e=>{if(e.target.closest('[data-market-open]'))open()});
})();
