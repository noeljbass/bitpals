'use strict';
let bossData=null,bossCurrent=null,bossBusy=false,bossCreateRequest=null;
const bossLink=(id,invite)=>PocketNet.home+'/events/?raid='+id+'#invite='+invite;
function rememberBossInvite197(url){
 const id=url.searchParams.get('raid'),token=new URLSearchParams(url.hash.slice(1)).get('invite');
 if(/^[a-f0-9]{32}$/.test(id)&&/^[a-f0-9]{64}$/.test(token)){
  sessionStorage.setItem('boss-invite197:'+id,token);
  return true;
 }
 return false;
}
function bossInvite197(id){return sessionStorage.getItem('boss-invite197:'+id)||'';}
function bossStatus(r){return r.status==='completed'?'Ward cleared':r.status==='open'?(r.remaining===0?'Ward cleared':r.remaining+' / '+r.total+' ward left'):r.status==='expired'?'Expired':'Cancelled';}
function bossPendingKey(id){return 'byte-buddy-boss-attempt:'+arenaUser.id+':'+id;}
async function bossMutation(fn){if(bossBusy)return;bossBusy=true;document.querySelectorAll('#boss-hub button').forEach(b=>b.disabled=true);try{await fn();}catch(e){arenaMessage(e.message,true);}finally{bossBusy=false;const id=bossCurrent?.id;await loadBossHub(false);if(id)await openBossGroup(id,false);}}
async function loadBossHub(open=true){const host=document.querySelector('#boss-hub');if(!host||!arenaUser)return;try{bossData=await arenaAPI('boss-list');if(!hasPending()&&arenaSave.state.rulesVersion>=32){let collected=0;for(const room of bossData.rooms.filter(r=>r.eligible)){try{const j=await arenaAPI('boss-claim',{raidId:room.id,revision:arenaSave.revision});bossAcceptSave(j.save);if(j.claimed)collected++;}catch(e){arenaMessage(e.message,true);break;}}if(collected){bossData=await arenaAPI('boss-list');arenaMessage(collected+' legendary reward'+(collected===1?'':'s')+' collected.');}}
 const e=bossData.event,p=bossData.boss;host.innerHTML='<div class="boss-banner"><img src="'+petImage(p)+'" alt="'+ae(p.name)+'"><div><h2>'+ae(e.name)+'</h2><p>Level '+p.level+' · Reward: '+ae(monsterById(e.species).names[0])+'</p><p class="boss-lifetime">Defeated <b>'+bossData.lifetimeWins+'</b> time'+(bossData.lifetimeWins===1?'':'s')+'</p></div></div><div class="boss-actions"><button class="button" id="boss-create" '+(bossData.enabled?'':'style="display:none" ')+(!bossData.enabled||arenaPending()?'disabled':'')+'>Create group · 50 ⚡</button><button class="secondary" id="boss-refresh" aria-label="Refresh boss groups">↻</button></div><p class="boss-note">'+(bossData.enabled?'Invite only · 3 attacks each · Everyone earns a level-1 Bit Pal.':'Event closed. Earned rewards remain available.')+'</p><div class="boss-groups">'+bossData.rooms.map(r=>'<button class="room-card" data-boss-room="'+r.id+'"><span><b>'+bossStatus(r)+'</b><small>'+r.memberCount+'/'+e.capacity+' players'+(r.joined?' · Joined':'')+(r.eligible?' · Claim reward':'')+'</small></span><span>Open ↗</span></button>').join('')+'</div><div id="boss-detail"></div><details id="legend-history"><summary>My legendary fights</summary><p class="boss-note">Replays are kept for 30 days after a group ends.</p><div class="boss-groups"></div><div id="legend-history-player"></div></details>';
 bindLegendHistory(host.querySelector('#legend-history'));
 document.querySelector('#boss-create').onclick=()=>bossMutation(async()=>{const args=petArgs(32);bossCreateRequest??=crypto.randomUUID();const j=await arenaAPI('boss-create',{requestId:bossCreateRequest,...args});bossCreateRequest=null;bossAcceptSave(j.save);bossCurrent=j.room;history.replaceState(null,'','/events/?raid='+j.room.id);});document.querySelector('#boss-refresh').onclick=()=>loadBossHub();host.querySelectorAll('[data-boss-room]').forEach(b=>b.onclick=()=>openBossGroup(b.dataset.bossRoom));if(open){const id=new URLSearchParams(location.search).get('raid')||sessionStorage.getItem('byte-buddy-pending-raid');if(id&&/^[a-f0-9]{32}$/.test(id))await openBossGroup(id);}
 }catch(e){host.innerHTML='<p class="boss-note">'+ae(e.message)+'</p>';}}

async function openBossGroup(id,scroll=true){clearInterval(replayTimer);replayTimer=null;try{if(!bossData){await loadBossHub(false);if(!bossData)throw Error('Reconnect to load the boss event.');}const j=await arenaAPI('boss-room&id='+encodeURIComponent(id)),r=bossCurrent=j.room,e=r.event||bossData.event,q=j.quota,host=document.querySelector('#boss-detail');if(!host)return null;if(r.joined||r.status!=='open')sessionStorage.removeItem('boss-invite197:'+id);if(r.status==='completed'&&r.claimed){host.innerHTML='';bossCurrent=null;sessionStorage.removeItem('byte-buddy-pending-raid');const url=new URL(location.href);if(url.searchParams.get('raid')===id){url.searchParams.delete('raid');history.replaceState(null,'',url.pathname+url.search);}return r;}if(r.status!=='open')sessionStorage.removeItem(bossPendingKey(id));sessionStorage.removeItem('byte-buddy-pending-raid');history.replaceState(null,'','/events/?raid='+id);const normal=document.querySelector('#room-detail');if(normal)normal.innerHTML='';const left=Math.max(0,q.limit-q.used),started=r.members.some(m=>m.attempts>0),eligible=r.eligible;host.innerHTML='<section class="boss-group"><p class="eyebrow">'+bossStatus(r).toUpperCase()+'</p><h3>'+ae(e.name)+'</h3><div class="boss-progress"><label>Shared ward <b>'+r.remaining+' / '+r.total+'</b></label><div role="progressbar" aria-label="Shared ward broken" aria-valuemin="0" aria-valuemax="'+r.total+'" aria-valuenow="'+(r.total-r.remaining)+'"><i style="width:'+((r.total-r.remaining)/r.total*100)+'%"></i></div><small>'+r.contributors+' contributor'+(r.contributors===1?'':'s')+' · Your damage: '+r.myDamage+'</small></div>'+((r.remaining===0&&r.status==='open')?'<p class="boss-note">Ward cleared. Claim your reward.</p>':'')+'<div class="boss-members">'+r.members.map(m=>'<div><b>'+ae(m.username)+'</b><small>'+m.damage+' damage · '+m.attempts+' attempts</small></div>').join('')+'</div><div class="boss-actions">'+(r.status==='open'?r.joined?'<button class="button" id="boss-attack" '+(j.enabled?'':'style="display:none" ')+(!left||!j.enabled?'disabled':'')+'>'+(sessionStorage.getItem(bossPendingKey(id))?'Retry saved attempt':'Attack')+'</button>':'<button class="button" id="boss-join" '+(j.enabled?'':'style="display:none" ')+(!j.enabled||r.memberCount>=e.capacity?'disabled':'')+'>Join · 50 ⚡</button>':'')+(eligible?'<button class="button" id="boss-claim">Claim reward</button>':'')+'<button class="secondary" id="boss-group-refresh">Refresh</button>'+(r.creatorId===arenaUser.id&&r.status==='open'&&r.canCancel?'<button class="secondary" id="boss-cancel">Abandon group</button>':'')+'</div><p class="boss-note">'+left+' / '+q.limit+' attacks left · Ends '+ae(new Date(r.expiresAt).toLocaleString())+'.</p>' +(r.claimed?'<a class="button" href="/play/?account=1">Open playground</a>':'')+(r.invite?'<details class="boss-invite" open><summary>Invite a friend</summary><p>Anyone with this QR or link can join.</p><div class="qr-invite-card"><div id="boss-invite-qr"></div><button class="secondary" id="save-boss-qr">Save / share QR</button></div><details><summary>Invite link</summary><input readonly value="'+bossLink(id,r.invite)+'" aria-label="Boss group invite link"><button class="secondary" id="boss-copy-link">Copy link</button></details></details>':'')+'<h4>Contributions</h4><div class="boss-contributions">'+(r.contributions.length?r.contributions.map(c=>'<button class="room-card" data-boss-replay="'+c.id+'"><span><b>'+ae(c.username)+' · '+c.damage+' damage</b><small>'+c.credited+' ward progress · '+ae(new Date(c.createdAt).toLocaleString())+'</small></span><span>Replay ↗</span></button>').join(''):'<p class="boss-note">The first brave contribution can happen whenever an ally is ready.</p>')+'</div><div id="boss-replay"></div></section>';
 bossLabels(host,e);document.querySelector('#boss-group-refresh').onclick=()=>openBossGroup(id);const bind=(selector,fn)=>{const el=document.querySelector(selector);if(el)el.onclick=()=>bossMutation(fn);};bind('#boss-join',async()=>{const j=await arenaAPI('boss-join',{raidId:id,invite:bossInvite197(id),...petArgs(15)});sessionStorage.removeItem('boss-invite197:'+id);bossAcceptSave(j.save);arenaMessage('Joined for 50 energy. Your three attacks are ready.');});bind('#boss-cancel',async()=>{if(!confirm('Abandon this group? Its progress will end and the entry energy is not refunded.'))return;await arenaAPI('boss-cancel',{raidId:id});arenaMessage('Group abandoned.');});bind('#boss-claim',async()=>{if(hasPending())throw Error('Sync your pending playground actions before claiming.');const result=await arenaAPI('boss-claim',{raidId:id,revision:arenaSave.revision});bossAcceptSave(result.save);arenaMessage(result.claimed?'Your legendary is home! Open the playground to meet it.':'You already collected this group’s reward.');});bind('#boss-attack',async()=>{const args=petArgs(15),key=bossPendingKey(id);let body;try{body=JSON.parse(sessionStorage.getItem(key)||'null');}catch{}body??={raidId:id,...args,requestId:crypto.randomUUID()};sessionStorage.setItem(key,JSON.stringify(body));try{const result=await arenaAPI('boss-attack',body);sessionStorage.removeItem(key);bossAcceptSave(result.save);bossCurrent=result.room;try{sessionStorage.setItem('byte-buddy-last-boss-replay',JSON.stringify(result.match));}catch{}await playBossFight(result);}catch(e){if(e.status>=400&&e.status<500)sessionStorage.removeItem(key);throw e;}});host.querySelectorAll('[data-boss-replay]').forEach(b=>b.onclick=async()=>{try{const j=await arenaAPI('boss-replay&id='+b.dataset.bossReplay);renderReplay(j.match,'#boss-replay');}catch(e){arenaMessage(e.message,true);}});if(r.invite){drawInviteQR(id,{target:'#boss-invite-qr',save:'#save-boss-qr',link:bossLink(id,r.invite)});document.querySelector('#boss-copy-link').onclick=async()=>{try{await navigator.clipboard.writeText(bossLink(id,r.invite));arenaMessage('Boss invite link copied.');}catch{document.querySelector('.boss-invite input').select();}};}if(scroll)host.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth',block:'start'});return r;}catch(e){arenaMessage(e.message,true);return null;}}

function bossAcceptSave(pack){if(!pack)return;arenaSave=pack;try{const key='byte-buddy-account-v9',c=JSON.parse(SaveDB.getItem(key)||'null');if(c?.ownerId!==arenaUser.id||c.journal?.length||c.request?.events?.length)return;Object.assign(c,{localState:pack.state,request:null,requestAction:null,writeToken:crypto.randomUUID(),revision:pack.revision,nextSeq:pack.nextSeq,stream:pack.stream,ticket:pack.ticket,certificate:pack.certificate,ownership:pack.ownership,updatedAt:pack.updatedAt,lastAt:Math.max(c.lastAt||0,pack.lastActionAt||0),conflict:false});SaveDB.setItem(key,JSON.stringify(c));}catch{}}

function bossLabels(host,event){const m=monsterById(event.species);host.innerHTML=host.innerHTML.replaceAll('Aetherion',m.names[2]).replaceAll('Lumenlet',m.names[0]);}

function playBossFight(result){
 const dialog=document.createElement('dialog');
 dialog.id='legend-duel';
 dialog.setAttribute('aria-label','Legendary battle');
 dialog.innerHTML='<div id="legend-round"></div><div id="legend-result" hidden><strong></strong><div></div><button class="button">Continue</button></div>';
 document.body.append(dialog);
 const recap=dialog.querySelector('#legend-result');
 dialog.oncancel=e=>{if(recap.hidden)e.preventDefault();};
 return new Promise((resolve,reject)=>{
   dialog.onclose=()=>{clearInterval(replayTimer);replayTimer=null;dialog.remove();resolve();};
   recap.querySelector('button').onclick=()=>dialog.close();
   try{
     dialog.showModal();
     renderReplay(result.match,'#legend-round',finished=>{
       recap.hidden=!finished;
       if(!finished)return;
       recap.querySelector('strong').textContent=result.room.status==='completed'?'Ward cleared!':'Ward still standing';
       recap.querySelector('div').textContent=result.damage+' damage / '+result.credited+' ward progress / +'+(result.xpGain||0)+' XP';
     });
   }catch(error){dialog.remove();reject(error);}
 });
}

function bindLegendHistory(panel){
 const list=panel.querySelector('.boss-groups');
 const player=panel.querySelector('#legend-history-player');
 let request=0;
 async function page(offset){
   const token=++request;
   list.textContent='Loading fights...';
   try{
     const data=await arenaAPI('boss-history&offset='+offset);
     if(token!==request||!panel.isConnected)return;
     list.innerHTML=data.items.map(item=>'<button class="room-card" data-fight="'+ae(item.id)+'"><span><b>'+ae(item.name)+' · '+item.damage+' damage</b><small>'+ae(new Date(item.time).toLocaleString())+' · '+item.credited+' ward</small></span><span>Replay</span></button>').join('')||'<p>No recent fights.</p>';
     for(const [label,next] of [['Newer',offset-8],['Older',data.more?offset+8:-1]]){
       if(next<0)continue;
       const button=document.createElement('button');
       button.className='secondary';button.textContent=label;
       button.onclick=()=>page(next);list.append(button);
     }
     list.querySelectorAll('[data-fight]').forEach(button=>button.onclick=async()=>{
       const ticket=++request;
       button.disabled=true;
       try{
         const data=await arenaAPI('boss-replay&id='+button.dataset.fight);
         if(ticket===request&&panel.isConnected&&panel.open)renderReplay(data.match,'#legend-history-player');
       }catch(e){arenaMessage(e.message,true);}
       finally{button.disabled=false;}
     });
   }catch(e){list.textContent=e.message;panel.ontoggle=toggle;}
 }
 function toggle(){
   if(panel.open){panel.ontoggle=null;page(0);}
 }
 panel.ontoggle=toggle;
 panel.addEventListener('toggle',()=>{
   if(!panel.open&&player.classList.contains('active-replay')){
     clearInterval(replayTimer);replayTimer=null;player.replaceChildren();player.classList.remove('active-replay');
   }
 });
}
