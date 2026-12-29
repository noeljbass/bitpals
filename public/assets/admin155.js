(()=>{'use strict';const $=s=>document.querySelector(s),esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])),num=n=>Number(n).toLocaleString('en-US'),money=n=>new Intl.NumberFormat('en-US',{style:'currency',currency:'USD'}).format(n/100),date=n=>n?new Intl.DateTimeFormat('en-US',{dateStyle:'medium',timeStyle:'short',timeZone:'America/New_York'}).format(n):'Not recorded',card=(label,value,note='')=>'<div class="metric"><span>'+esc(label)+'</span><strong>'+esc(value)+'</strong>'+(note?'<small>'+esc(note)+'</small>':'')+'</div>';let busy=false;
function economy264(data){
 if(!data)return '';
 const balances=data.balances.map(BigInt).sort((a,b)=>a<b?-1:a>b?1:0),n=balances.length;
 const sum=a=>a.reduce((x,y)=>x+y,0n),total=sum(balances),mid=Math.floor(n/2);
 const median=n%2?balances[mid]:n?(balances[mid-1]+balances[mid])/2n:0n;
 const fmt=x=>x.toLocaleString('en-US'),money=x=>fmt(x)+' B';
 const leaders=sum(balances.slice(n-Math.ceil(n/10)));
 const stats={},days=[];
 for(let i=0;i<30;i++){
  const m=data.days[i]||{},value=k=>BigInt(m[k]?.[0]||0),issued=value('scan')+value('cup')+value('legendary')+value('treasure')+value('admin-grant');
  for(const [key,[amount,count]] of Object.entries(m)){
   const e=stats[key]??={amount:0n,count:0};e.amount+=BigInt(amount);e.count+=count;
  }
  if(Object.keys(m).length)days.push([i?i+'d ago':'Today',money(issued),money(value('admin-grant')),money(value('volume')),money(value('fees')),money(value('upgrade'))]);
 }
 const table=(cols,rows)=>'<div class="table-wrap"><table><thead><tr>'+cols.map(x=>'<th>'+esc(x)+'</th>').join('')+'</tr></thead><tbody>'+rows.map(row=>'<tr>'+row.map(v=>'<td>'+esc(v)+'</td>').join('')+'</tr>').join('')+'</tbody></table></div>';
 const sales=Object.entries(stats).filter(([k])=>k.includes(':')).sort(([,a],[,b])=>b.count-a.count).map(([k,v])=>[k.split(':')[0],k.split(':')[1],fmt(v.count),money(v.amount/BigInt(v.count))]);
 const today=data.days[0]||{},get=k=>BigInt(today[k]?.[0]||0);
 return '<details data-admin-detail="economy264"><summary>Byte economy</summary><p>Balances follow the player filter for the owner. Activity covers all accounts, including grants, since tracking began. Days use UTC.</p><div class="admin-grid">'+
 card('Circulation',money(total),fmt(n)+' accounts')+card('Median balance',money(median),'Whole Bytes')+card('Top 10% share',total?Number(leaders*1000n/total)/10+'%':'—','Largest '+Math.ceil(n/10)+' wallets')+
 card('Issued today',money(get('scan')+get('cup')+get('legendary')+get('treasure')+get('admin-grant')),'Scans, wins, treasure and gifts')+
 card('Market volume · 30 days',money(stats.volume?.amount||0n),fmt(stats.volume?.count||0)+' sales')+
 card('Fees removed · 30 days',money(stats.fees?.amount||0n),'Marketplace')+
 card('Upgrades · 30 days',money(stats.upgrade?.amount||0n),fmt(stats.upgrade?.count||0)+' unlocks')+
 '</div><h3>Active days · last 30</h3>'+ (days.length?table(['UTC','Issued','Of which gifts','Market sales','Fees burned','Upgrades burned'],days):'<p>No activity recorded yet.</p>')+
 '<h3>Monster sales by family and skin · last 30 days</h3>'+(sales.length?table(['Group','Name','Sold','Average price'],sales):'<p>No monster sales recorded yet.</p>')+'</details>';
}

function syncHealth(rows=[]){
 const alerts=rows.filter(x=>!['clear','syncing','pending'].includes(x.status)||x.minutes>=15);
 return '<h2>Sync health</h2><p>'+alerts.length+' to review · '+rows.length+' reporting. Last device report per player. Offline devices may be out of date.</p><details data-admin-detail="sync185"><summary>View device reports</summary><div class="table-wrap"><table><thead><tr><th>Player</th><th>Status</th><th>Pending</th><th>Oldest</th><th>Build</th><th>Reported</th></tr></thead><tbody>'+[...alerts,...rows.filter(x=>!alerts.includes(x))].map(x=>'<tr><td>'+esc(x.username)+'</td><td>'+esc(x.status)+'</td><td>'+num(x.pending)+'</td><td>'+num(x.minutes)+' min</td><td>'+num(x.build)+'</td><td>'+esc(date(x.at))+'</td></tr>').join('')+'</tbody></table></div></details>';
}
document.addEventListener('click',async event=>{
 const btn=event.target.closest('button[data-bug-player]');
 if(!btn||btn.disabled)return;
 const username=btn.dataset.bugPlayer;
 if(!confirm('Award permanent Bug Spotter Glasses to '+username+'?'))return;
 btn.disabled=true;
 try{
  const session=await (await fetch('/api/?action=session',{cache:'no-store'})).json();
  if(!session.admin||!session.csrf)throw Error('Sign in as the administrator.');
  const r=await fetch('/api/?action=admin-bug-spotter',{method:'POST',headers:{'Content-Type':'application/json','X-BB-Client':'163','X-CSRF-Token':session.csrf},body:JSON.stringify({username,joinedAt:Number(btn.dataset.joined)})});
  const j=await r.json();
  if(!r.ok||!j.ok)throw Error(j.error||'Award failed.');
  btn.textContent='Bug Spotter awarded';
  await load();
 }catch(e){btn.disabled=false;alert(e.message);}
});
let giftFoods=[];
document.addEventListener('click',event=>{
 const button=event.target.closest('[data-gift-player]');
 if(!button||document.querySelector('#gift259'))return;
 const username=button.dataset.giftPlayer,joinedAt=Number(button.dataset.joined);
 const dialog=document.createElement('dialog');
 dialog.id='gift259';dialog.setAttribute('aria-labelledby','giftTitle');
 dialog.innerHTML='<form><h2 id="giftTitle">Gift to '+esc(username)+'</h2><fieldset><label>Food<select name="food"><option value="">No food</option>'+giftFoods.map((name,i)=>'<option value="'+i+'">'+esc(name)+'</option>').join('')+'</select></label><label>Quantity<input name="qty" type="number" min="1" max="1000000" required disabled></label><label>Bytes<input name="bytes" inputmode="numeric" maxlength="19" pattern="[0-9]+" placeholder="0"></label></fieldset><p role="status"></p><footer><button type="button">Cancel</button><button type="submit">Review gift</button></footer></form>';
 document.body.append(dialog);
 const form=dialog.querySelector('form'),{food,qty,bytes}=form.elements,fields=form.querySelector('fieldset'),status=form.querySelector('p'),back=form.querySelector('button'),send=form.querySelector('[type=submit]');
 let pending=null,sending=false,summary='';
 const key='gift259:'+username+':'+joinedAt;
 const review=()=>{
  summary=[pending.quantity?num(pending.quantity)+' × '+giftFoods[pending.food]:'',pending.bytes==='0'?'':BigInt(pending.bytes).toLocaleString('en-US')+' Bytes'].filter(Boolean).join(' and ');
  fields.hidden=true;back.textContent='Edit';send.textContent='Send gift';status.textContent='Send '+summary+' to '+username+'?';
 };
 try{pending=JSON.parse(sessionStorage.getItem(key))}catch{}
 const retry=()=>{status.textContent='Delivery unconfirmed. Retry the same gift safely. '+summary;back.textContent='Close';send.textContent='Retry'};
 if(pending){review();retry()}
 food.onchange=()=>{qty.disabled=!food.value;qty.value=qty.disabled?'':qty.value||'1'};
 dialog.oncancel=e=>{if(sending)e.preventDefault()};
 dialog.onclose=()=>dialog.remove();
 back.onclick=()=>{if(back.textContent!=='Edit')return dialog.close();pending=null;fields.hidden=false;status.textContent='';back.textContent='Cancel';send.textContent='Review gift'};
 form.onsubmit=async e=>{
  e.preventDefault();if(sending||send.hidden)return;
  if(!pending){
   const amount=BigInt(bytes.value||0);
   if(!amount&&!food.value){status.textContent='Select food or enter Bytes.';return}
   if(amount>9223372036854775807n){status.textContent='Byte amount too large.';return}
   pending={username,joinedAt,food:food.value?Number(food.value):null,quantity:Number(qty.value),bytes:String(amount),requestId:Array.from(crypto.getRandomValues(new Uint8Array(12)),b=>b.toString(16).padStart(2,'0')).join('')};
   review();return;
  }
  sending=send.disabled=back.disabled=true;
  try{
   try{sessionStorage.setItem(key,JSON.stringify(pending))}catch{}
   const session=await (await fetch('/api/?action=session',{cache:'no-store'})).json();
   if(!session.admin||!session.csrf)throw Error();
   const r=await fetch('/api/?action=admin-grant',{method:'POST',headers:{'Content-Type':'application/json','X-BB-Client':'163','X-CSRF-Token':session.csrf},body:JSON.stringify(pending)});
   const j=await r.json();
   if(!j.ok&&r.status!==422)throw Error();
   try{sessionStorage.removeItem(key)}catch{}
   if(!j.ok){back.textContent='Edit';back.disabled=false;back.click();status.textContent=j.error||'Review the amounts.';return}
   status.textContent='Sent '+summary+' to '+username+'.';send.hidden=true;back.textContent='Done';
  }catch{retry()}finally{sending=send.disabled=back.disabled=false}
 };
 dialog.showModal();
});

let playerQuery='',playerFilter='',playerPage=0;
function playerList(rows){
 const box=$('#upgrade-list');
 box.innerHTML='<h2>Player upgrades</h2><div class="upgrade-search"><input type="search" placeholder="Search player or item" aria-label="Search player or item"><select aria-label="Filter upgrades">'+['All players','Premium','Free','Stripe','Bastion Pay','Bytes','Complimentary','Accessories','Monster','Test override'].map(x=>'<option>'+x+'</option>').join('')+'</select></div><p class="note">Access is the current plan. Upgrades show the item and provider. Dates are Eastern. An undated grant has no matched payment receipt.</p><div class="upgrade-rows"></div><div class="upgrade-pages"><button>Previous</button><span aria-live="polite"></span><button>Next</button></div>';
 const search=box.querySelector('input'),filter=box.querySelector('select'),[prev,next]=box.querySelectorAll('button');
 search.value=playerQuery;filter.value=playerFilter||'All players';
 function draw(){
  const q=playerQuery.trim().toLowerCase(),f=filter.value;
  const matches=rows.filter(x=>{
   const items=x.upgrades||[],plan=x.premium?'Premium':'Free';
   return (f==='All players'||plan===f||x.source===f||items.some(i=>i.type===f||i.provider.startsWith(f)))&&[x.username,plan,x.source,...items.flatMap(i=>[i.label,i.provider,i.type])].join(' ').toLowerCase().includes(q);
  });
  const size=15,n=matches.length;
  playerPage=Math.max(0,Math.min(playerPage,Math.ceil(n/size)-1));
  const start=playerPage*size;
  box.querySelector('.upgrade-rows').innerHTML=matches.slice(start,start+size).map(x=>{
   const items=x.upgrades||[];
   return '<article><div><strong>'+esc(x.username)+'</strong><div class="plan">'+(x.premium?'Premium':'Free')+(x.source==='Free'?'':' · '+esc(x.source))+'</div><small>Joined '+esc(date(x.joinedAt))+'<br>Last activity '+esc(date(x.lastSeen))+'</small><div><button type="button" data-gift-player="'+esc(x.username)+'" data-joined="'+Number(x.joinedAt)+'">Send gift</button> '+(x.bugSpotter?'<small>✓ Bug Spotter awarded</small>':'<button type="button" data-bug-player="'+esc(x.username)+'" data-joined="'+Number(x.joinedAt)+'">Award Bug Spotter</button>')+'</div></div><div>'+(items.map(i=>'<div class="upgrade-item"><b>'+esc(i.type==='Premium'?i.label:i.type+' · '+i.label)+'</b><small>'+esc(i.provider)+(i.at?' · '+esc(date(i.at)):i.provider==='Complimentary'?'':' · Grant only')+'</small></div>').join('')||'<small>No recorded upgrades</small>')+'</div></article>';
  }).join('');
  prev.disabled=!start;next.disabled=start+size>=n;
  box.querySelector('span').textContent=n?(start+1)+'–'+Math.min(start+size,n)+' of '+n:'No matches';
 }
 search.oninput=()=>{playerQuery=search.value;playerPage=0;draw()};
 filter.onchange=()=>{playerFilter=filter.value;playerPage=0;draw()};
 prev.onclick=()=>{playerPage--;draw()};next.onclick=()=>{playerPage++;draw()};draw();
}

async function load(){if(busy)return;busy=true;$('#refresh').disabled=true;$('#status').textContent='Loading…';try{const r=await fetch('/api/?action=admin-stats&includeOwner='+($('#include-owner').checked?'1':'0'),{credentials:'same-origin',cache:'no-store',headers:{'X-BB-Client':'163'}}),j=await r.json();if(!r.ok||!j.ok)throw Error(j.error||'Could not load dashboard.');const d=j.dashboard,m=d.metrics,openDetails=[...document.querySelectorAll('[data-admin-detail][open]')].map(x=>x.dataset.adminDetail);$('#dashboard').innerHTML=window.BitPalsStorage176.render(d.database)+syncHealth(d.syncHealth)+economy264(d.economy)+'<h2>Players</h2><div class="admin-grid">'+card('Registered players',num(m.players),d.excludeOwner?'Your account excluded':'Your account included')+card('New players · 7 days',num(m.new7))+card('New players · 30 days',num(m.new30))+card('Active today',num(m.activeToday))+card('Active · 7 days',num(m.active7))+card('Active · 30 days',num(m.active30))+card('Recently active',num(m.onlineNow),'Seen in the last 90 seconds')+'</div><h2>Premium & purchases</h2><div class="admin-grid">'+card('Premium access now',num(m.premium),'Includes complimentary access and test overrides')+card('Paying players',num(m.paidPlayers),'Unique accounts with a current upgrade and a matched payment')+card('Complimentary accounts',num(m.complimentary),'Includes beta grants')+card('Premium test overrides',num(m.testOverrides))+card('Stripe accounts',num(m.stripeAccounts),'Any current Stripe upgrade')+card('Bastion Pay accounts',num(m.bastionAccounts),'Includes undated grants')+card('Accessory pack owners',num(m.packAccounts))+card('Crypto monster owners',num(m.monsterAccounts))+'</div><h2>Stripe payments</h2><div class="admin-grid">'+card('Payments · 7 days',num(m.paid7),'Confirmed live payments')+card('Collected',money(m.grossCents),'All recorded live payments')+card('Refunded',money(m.refundedCents))+card('After refunds',money(m.netBeforeFeesCents),'Before Stripe fees, tax and dispute costs')+card('Checkout completion · 7 days',m.checkouts7?Math.round(100*m.completedCheckouts7/m.checkouts7)+'%':'—',m.completedCheckouts7+' / '+m.checkouts7+' checkouts started in the last 7 days')+'</div><h2>Engagement</h2><div class="admin-grid">'+card('Average active time · 7 days',num(m.averageMinutes7)+' min','Total per active player over the last 7 calendar days')+card('Average per active day',num(m.averageMinutesPerActiveDay7)+' min','Per player-day; idle and hidden time excluded')+card('Referral signups',num(m.referrals),'Registered through player referrals')+card('Owned partners',num(m.partners),'Current collections')+'</div><p class="note">Activity tracking began '+esc(date(d.trackingStartedAt))+'. Active counts and time cover connected, signed-in play on updated game pages. Offline time and older playtime are not measured. Activity pauses after 90 seconds without interaction; simultaneous tabs/devices do not add duplicate time. Dates use Eastern time. Daily detail is retained for 90 days.</p><h2>Last 14 days</h2><div class="table-scroll"><table><thead><tr><th>Date</th><th>New players</th><th>Active players</th><th>Active minutes</th></tr></thead><tbody>'+d.days.map(x=>'<tr><td>'+esc(x.day)+'</td><td>'+num(x.newPlayers)+'</td><td>'+num(x.active)+'</td><td>'+num(Math.round(x.seconds/60))+'</td></tr>').join('')+'</tbody></table></div><section id="upgrade-list"></section>';giftFoods=d.giftFoods||[];playerList(d.recentPlayers);for(const detail of document.querySelectorAll('[data-admin-detail]'))detail.open=openDetails.includes(detail.dataset.adminDetail);$('#dashboard').hidden=false;$('#status').textContent='Updated '+date(d.at)+' · Read-only';}catch(e){$('#dashboard').hidden=true;$('#dashboard').innerHTML='';$('#status').textContent=e.message;}finally{busy=false;$('#refresh').disabled=false;}}
$('#refresh').onclick=load;$('#include-owner').onchange=load;load();setInterval(()=>{if(!document.hidden)load();},300000);})();
