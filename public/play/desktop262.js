(()=>{
'use strict';
const mq=matchMedia('(min-width:1080px) and (min-height:660px) and (pointer:fine)');
const el=s=>document.querySelector(s),device=el('.device'),panel=el('#panel');
const icons=['M2 9h2V7h2V5h2V3h4v2h2v2h2v2h2v2h-2v7h-5v-5H9v5H4v-7H2z','M1 8h2V5h3v10H3v-3H1zM7 9h6v2H7zM14 5h3v3h2v4h-2v3h-3z','M3 5h14v2h2v9h-4v-2H5v2H1V7h2zM5 8v1H4v2h1v1h2v-1h1V9H7V8zM13 10v2h2v-2zM15 7v2h2V7z','M2 3h7v6H2zM11 3h7v6h-7zM2 11h7v6H2zM11 11h7v6h-7z','M3 3h14v3h2v4H1V6h2zM3 11h14v7H3zM6 12v4h5v-4z','M2 5h11V2l6 5-6 4V8H2zM18 13H7v-3l-6 4 6 5v-3h11z','M2 4h3V2h2v2h6V2h2v2h3v14H2zM4 8v8h12V8zM6 10h3v3H6z','M2 8h4v9H2zM8 3h4v14H8zM14 11h4v6h-4z','M2 3h7v14H2zM11 3h7v14h-7z','M1 4h7v2h10v11H1zM3 8v7h13V8z','M2 2h6v2H4v4H2zm10 0h6v6h-2V4h-4zM2 12h2v4h4v2H2zm14 0h2v6h-6v-2h4zM5 9h10v2H5z'];
const icon=i=>'<svg aria-hidden="true" viewBox="0 0 20 20" width="20" height="20" fill="currentColor" fill-rule="evenodd"><path d="'+icons[i]+'"/></svg>';
const go=t=>el('.lcd nav [data-tab="'+t+'"]').click();
let recent=[],owner='',timer,frame;
const rail=document.createElement('aside'),info=document.createElement('aside'),brand=document.createElement('img'),share=document.createElement('div');
rail.id='desk-menu';info.id='desk-info';brand.id='desk-logo';brand.alt='BitPals';share.id='desk-scene';
const hills=document.createElement('div');
hills.id='desk-hills';
hills.setAttribute('aria-hidden','true');
hills.innerHTML=`<svg width="100%" height="100%" viewBox="0 0 200 90" preserveAspectRatio="none" shape-rendering="crispEdges">
<g fill="var(--ui-panel)" opacity=".7"><path d="M30 21h5v-4h9v3h6v3H30zM126 14h7v-4h12v3h5v4h-24zM74 30h4v-3h8v3h3v2H74z"/></g>
<g fill="var(--ui-line)" opacity=".45"><path d="M0 48h15v-5h9v-4h8v-5h11v5h9v5h8v5h9v5h12v4h40v-4h12v-5h7v-5h9v-6h9v-5h9v4h9v6h9v6h15v41H0Z"/></g>
<path fill="var(--ui-muted)" opacity=".55" d="M0 52h24v3h18v3h10v4h35v2h31v-3h19v-4h17v-4h12v-3h34v40H0Z"/>
<path fill="var(--ui-soft)" d="M0 68h23v2h14v2h24v-2h59v-2h32v-3h48v25H0Z"/>
<g fill="var(--ui-accent)" opacity=".64">${[4,17,29,158,178,190].map((x,i)=>'<path transform="translate('+x+' '+[32,42,49,46,31,38][i]+')" d="M8 0h3v4h2v4h2v4h-2v3h3v3h2v4h-3v3h3v3h1v4h-8v5H8v-5H0v-4h2v-3h3v-3H2v-4h2v-3h2v-3H4V8h2V4h2Z"/>').join('')}</g>
<path fill="var(--ui-line)" d="M9 84h6v1H9zM44 76h8v1h-8zM55 83h4v1h-4zM143 80h7v1h-7zM175 86h8v1h-8zM82 76h36v2H82z"/>
</svg>`;
const account=document.createElement('span');account.id='desk-account';
const menu=['Playground','Train','Play','Collection','Marketplace','Trade','Events','Leaderboards','Wiki'];
const links={5:'/trade/',7:'/leaderboards/'};
rail.innerHTML=menu.map((name,i)=>([4,8].includes(i)?'<hr>':'')+(links[i]?'<a href="'+links[i]+'">':'<button data-desk="'+i+'">')+icon(i)+name+(links[i]?'</a>':'</button>')).join('');
share.innerHTML='<button data-desk="habitat"></button><button data-desk="share">Share ↗</button>';
const stats=(name,val)=>'<div class="desk-row"><span>'+name+'</span><b>'+val+'</b></div>';
function update(){
 if(!mq.matches||typeof state==='undefined'||!state?.species)return;
 // Fit the visible artwork, including sprites with transparent padding.
 for(const svg of panel.querySelectorAll('.codex-tile>span>svg:not([data-guide-box])')){
  const {x,y,width,height}=svg.getBBox();
  const side=Math.max(width,height);
  if(!side)continue;
  svg.dataset.guideBox=svg.getAttribute('viewBox');
  svg.setAttribute('viewBox',[x+width/2-side*.56,y+height/2-side*.56,side*1.12,side*1.12].join(' '));
 }
 const s=state,uid=cloud.ownerId||'local';
 if(owner!==uid){recent=[];owner=uid}
 account.textContent=cloud.user?.username||'Local game';
 const id=s.instanceId;
 recent=[id,...recent.filter(x=>x!==id)].slice(0,5);
 const level=petLevel(s),actual=combatStats(s),modern=modernGrowth(s);
 const progress=modern?effectiveXP(s)-levelXP(level,s.rulesVersion):s.xp%50;
 const cost=modern?levelXP(level+1,s.rulesVersion)-levelXP(level,s.rulesVersion):50;
 const pct=level>=100?100:Math.max(0,Math.min(100,Math.floor(progress*100/cost)));
 const h=MonthlyHunt191.current(),day=Number(new Intl.DateTimeFormat('en-US',{day:'numeric',timeZone:'America/New_York'}).format(Date.now()));
 const event=h.active?'Monster Hunt':h.legendary?'Legendary battle':day<=7?'Champion Cup':day<=14?'Bonus Week':'News & events';
 const chipsHtml=s.equipped.map(key=>'<button class="desk-chip" data-desk="chips" data-chip-key="'+esc(key)+'">'+chipSVG(key)+'<span>'+esc(chips.find(c=>c.id===key)?.name||key)+'</span></button>').join('');
 const details='<section><div class="desk-row"><strong>'+esc(s.name)+'</strong><button data-desk="stats">LV '+level+' ›</button></div><small>'+esc(stageName())+' · '+esc(el('#pet-subtitle').textContent.split('LV '+level).pop().trim()||s.color)+'</small>'+
 stats('Energy',s.energy+' / 100')+'<progress value="'+s.energy+'" max="100"></progress>'+stats('Level progress',pct+'%')+'<progress value="'+pct+'" max="100"></progress><hr>'+
 stats('Health',actual.hp)+stats('Attack',actual.attack)+stats('Defense',actual.defense)+stats('Discipline',actual.discipline+'%')+stats('Mood',s.mood+'%')+'</section>'+
 '<section><div class="desk-row"><strong>Battle chips</strong><button data-desk="chips">Edit</button></div>'+chipsHtml+(s.equipped.length<2?'<button data-desk="chips">+ Equip chip</button>':'')+'</section>'+
 '<section class="desk-event"><strong>'+event+'</strong><button data-desk="'+(h.active?'hunt':6)+'">'+(h.active?esc(huntLabel191()):'View events')+' →</button></section>';
 if(info._content!==details){info.innerHTML=details;info._content=details}
 rail.querySelectorAll('button').forEach(b=>b.setAttribute('aria-current',['feed','train','battle','collection'][b.dataset.desk]===tab?'page':'false'));
 if(tab!=='feed'||!el('#open-dive'))return;
 const title=HabitatScenes.selected()?.name||'Playground';
 if(share.firstChild.textContent!==title)share.firstChild.textContent=title;
 if(!el('#desk-bag')){
  const zone=el('#open-dive');
  zone.innerHTML=icon(9)+'<span>Data Diving<small>Drop a file here or click to choose</small></span>';
  zone.setAttribute('aria-label','Data Diving');
  const bag=document.createElement('div');bag.id='desk-bag';
  bag.innerHTML='<div class="desk-row"><strong>Snack bag</strong><button data-desk="more">'+(foodPage<6?'More food →':'← First six')+'</button></div><div class="desk-foods">'+foods.map((f,i)=>Math.floor(i/6)===Math.floor(foodPage/6)?'<button title="'+esc(f.name)+'" aria-label="'+esc(f.name)+' × '+(s.food[i]||0)+'" data-snack="'+i+'" aria-pressed="'+(foodPage===i)+'">'+foodSVG(i)+'<b>×'+(s.food[i]||0)+'</b></button>':'').join('')+'</div>';
  const quick=document.createElement('div');quick.id='desk-quick';
  const list=[...new Set([...recent.map(x=>s.roster.find(p=>p.instanceId===x)),...s.roster].filter(Boolean))].slice(0,5);
  quick.innerHTML='<b>Switch buddy</b>'+list.map(p=>'<button title="'+esc(p.name)+'" aria-label="'+esc(p.name)+'" aria-pressed="'+(p.instanceId===id)+'" data-buddy="'+esc(p.instanceId)+'">'+spriteSVG(p.species,p.evolutionSeen||0,p.color,'idle',p.hat,p.instanceId)+'</button>').join('')+'<button data-desk="pets">View collection →</button>';
  panel.append(bag,quick);
 }
}
function schedule(){if(mq.matches&&!frame)frame=requestAnimationFrame(()=>{frame=0;update()})}
function click(e){
 const b=e.target.closest('[data-desk],[data-snack],[data-buddy]');if(!b)return;
 if(b.dataset.snack!==undefined){foodPage=Number(b.dataset.snack);renderFeed();return}
 if(b.dataset.buddy){switchPet(b.dataset.buddy);return}
 const k=b.dataset.desk;
 if(k==='more'){foodPage=foodPage<6?6:0;renderFeed();return}
 if(k==='share')return MonsterCards149.open(state.instanceId,true);
 if(k==='habitat')return HabitatScenes.open();
 if(k==='pets')return showPartners(false);
 if(k==='stats')return go('stats');
 if(k==='8')return BitPalsWiki.open();
 if(k==='6')return el('#open-news').click();
 if(k==='hunt'){if(activeDrill||battle&&!battle.done)return toast('Finish your activity first.');return openHunt191()}
 if(k==='4'){if(activeDrill||battle&&!battle.done){toast('Finish your activity first.');return}go('battle');el('#panel [data-market-open]')?.click();return}
 if(k==='chips'){
  go('collection');
  if(tab==='collection'){
   collectionMode='chips';
   chipPage=Math.max(0,chips.findIndex(c=>c.id===(b.dataset.chipKey||state.equipped[0])));
   renderCollection();
  }
  return;
 }
 go(['feed','train','battle','collection'][k]);
}
const obs=new MutationObserver(schedule);
function layout(){
 obs.disconnect();clearInterval(timer);
 device.removeEventListener('click',click);
 if(mq.matches){
  brand.src='/assets/bitpals-logo-v57.png';device.append(rail,info);el('.device-header').prepend(brand);el('#habitat').append(hills,share);el('.device-header').append(account);
  device.addEventListener('click',click);
  for(const node of [panel,el('#pet-name'),el('#pixel-sprite')])obs.observe(node,{childList:true});
  window.addEventListener('bitpals-chip-change',schedule);timer=setInterval(schedule,60000);schedule();
 }else{
  for(const svg of panel.querySelectorAll('[data-guide-box]')){
   svg.setAttribute('viewBox',svg.dataset.guideBox);delete svg.dataset.guideBox;
  }
  window.removeEventListener('bitpals-chip-change',schedule);
  for(const node of [rail,info,brand,share,hills,account,el('#desk-bag'),el('#desk-quick')])node?.remove();
  if(el('#open-dive'))el('#open-dive').textContent='Data Diving';
 }
}
mq.addEventListener('change',layout);
if(mq.matches)layout();
})();
