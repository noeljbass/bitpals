 'use strict';
const ChipRange=(()=>{
 let demo=null,timer=null,serial=0;
 function active(){return tab==='collection'&&collectionMode==='chips'&&chips[chipPage]?.id===demo?.id&&!!document.querySelector('#chip-range');}
 function setup(id){
  const chip=chips.find(c=>c.id===id);if(!chip)throw Error('Unknown chip');
  const stats=combatStats(state),level=petLevel(state),rules=Math.max(32,state.rulesVersion||51);
  const pet={name:state.name,species:state.species,stage:growthStage(),level,hp:stats.hp,max:stats.hp,atk:stats.attack,def:stats.defense,discipline:stats.discipline,strategy:'aggressive',chips:[id],x:1,y:0,shield:0,specialTurns:0,specialReadyAt:1000000,color:state.color,hat:state.hat,instanceId:state.instanceId,wearable:Wearables.forPet(state.instanceId)};
  const bot={name:'Bot',species:'moss',stage:0,level,hp:Math.max(stats.hp,stats.attack*6),max:Math.max(stats.hp,stats.attack*6),atk:Math.max(2,Math.round(stats.attack*.6)),def:Math.max(1,Math.floor(stats.defense*.75)),discipline:100,strategy:'defensive',guardRecovery:1,chips:[],x:3,y:0,shield:0,last:'attack',specialTurns:0,specialReadyAt:1000000};
  let context='Clear lane';
  if(chip.range===1){bot.x=2;context='Close range';}
  if(id==='shield'){bot.x=2;pet.strategy='defensive';context='Bot attack incoming';}
  if(chip.effect==='heal'||chip.effect==='drain'){pet.hp=Math.max(1,Math.floor(pet.max*.55));context='Starting with low HP';}
  if(chip.effect==='pierce'||chip.effect==='crack'){bot.shield=Math.max(20,Math.round(stats.attack*2));context='Bot starts shielded';}
  if(chip.effect==='arc'){pet.y=bot.y=1;context='Cover blocks a straight shot';}
  if(chip.effect==='blink'){pet.x=0;bot.x=4;context='Starts four tiles away';}
  if(chip.effect==='glide'){pet.x=0;context='Move toward the bot';}
  if(chip.effect==='focus'){pet.jamNext=1;context='Starting jammed';}
  if(chip.effect==='pull'){bot.x=4;context='Pull the bot closer';}
  if(chip.effect==='push')context='Push the bot back';
  if(chip.rareScan){
   bot.strategy='aggressive';
   switch(id){
    case 'virus': bot.hp=Math.floor(bot.max*.5);bot.chips=['patch'];context='Bot tries to heal';break;
    case 'anchor': bot.chips=['gust'];bot.x=4;context='Bot tries to push';break;
    case 'mirror': bot.chips=['spark'];bot.x=5;context='Reflect a ranged shot';break;
    case 'shellshock': bot.shield=20;bot.x=2;context='Bot has 20 shield';break;
    case 'ghost': pet.x=0;bot.x=2;context='Dodge a close hit';break;
    case 'surge': bot.specialReadyAt=1;context='Signature incoming';break;
    case 'web': bot.x=5;bot.chips=['blink'];context='Catch a teleport';break;
    case 'clock': bot.x=2;context='Stronger hit, lower defense';break;
    case 'cold': bot.focusNext=1;context='Bot has boosted focus';break;
    case 'cache': pet.hp=Math.max(4,Math.floor(pet.max*.19));bot.atk=1;pet.def=Math.max(30,pet.def);context='Survive at low HP';break;
   }
  }
  return {id,context,rules,initial:[pet,bot]};
 }
 function build(id){const s=setup(id),[a,o]=structuredClone(s.initial),first=ChipBattle.take(a,o,0,s.rules);if(!chips.find(c=>c.id===id).rareScan&&first.chip!==id)throw Error('Demo setup did not use selected chip');const stages=[{units:structuredClone([a,o]),event:first,actor:0}];if(o.hp>0){const reply=ChipBattle.take(o,a,0,s.rules);stages.push({units:structuredClone([a,o]),event:reply,actor:1});}if(chips.find(c=>c.id===id).rareScan&&!stages.some(v=>v.event.triggers?.includes(id)))throw Error('Counter did not activate: '+id);return {...s,stages};}
 function identity(id){const s=combatStats(state);return JSON.stringify([cloudVerified()?cloud.ownerId:'local',state.instanceId,id,petLevel(state),s,state.color,state.hat,Wearables.forPet(state.instanceId),state.rulesVersion]);}
 function mount(id){const key=identity(id);if(!demo||demo.key!==key){clearTimeout(timer);serial++;demo={...setup(id),key,phase:-1,running:false};}draw();}
 function words(event,actor){const parts=[];
 if(event.triggers?.length)return event.triggers.map(id=>({virus:'Healing halved',anchor:'Push blocked',mirror:'Damage reflected',shellshock:'Shield converted',ghost:'Hit dodged',surge:'Signature reduced',web:'Teleport stopped',clock:'Attack boosted',cold:'Focus cleared',cache:'HP restored'}[id])).join(' · ');if(event.damage)parts.push(event.damage+' damage');if(event.blocked)parts.push(event.blocked+' blocked');if(event.healed)parts.push('+'+event.healed+' HP');if(event.ward)parts.push('+'+event.ward+' shield');if(event.selfDamage)parts.push(event.selfDamage+' recoil');if(event.shifted)parts.push(event.effect==='pull'?'pulled closer':'pushed back');if(event.effect==='focus')parts.push('next action protected');if(event.effect==='jam')parts.push('bot focus reduced');if(event.effect==='blink')parts.push('teleport');if(actor===1&&event.focus<100)parts.push(event.focus+'% focus');if(!parts.length)parts.push(event.action==='move'?'moves one tile':event.action==='guard'?'guards':'basic response');return parts.join(' · ');}
 function draw(){
  if(!active())return;const root=document.querySelector('#chip-range'),stage=demo.phase>=0?demo.stages?.[demo.phase]:null,units=stage?.units||demo.initial,event=stage?.event,actor=stage?.actor;
  root.innerHTML='<div class="chip-range-heading"><b>Test range</b><span>LV '+units[0].level+'</span></div><div class="chip-range-hp">'+units.map((u,i)=>'<div><span><em class="chip-demo-name">'+esc(i?'Bot':u.name)+'</em><b>'+u.hp+'/'+u.max+'</b></span><div class="chip-range-bar"><i style="width:'+u.hp/u.max*100+'%"></i></div></div>').join('')+'</div><div class="chip-demo-board" role="img" aria-label="'+esc(demo.context+'; '+(stage?words(event,actor):'ready for a chip test'))+'">'+Array.from({length:18},(_,i)=>{const x=i%6,y=Math.floor(i/6),who=units.findIndex(u=>u.x===x&&u.y===y),u=units[who],wall=x===2&&y===1,hit=stage&&who===1-actor&&event.damage;return '<div class="chip-demo-tile '+(x>=3?'chip-demo-enemy ':'')+(wall?'chip-demo-wall ':'')+(hit?'chip-demo-hit':'')+'">'+(u?'<span class="chip-demo-pal '+(who===actor?'chip-demo-acting':'')+'">'+(who===0?spriteSVG(u.species,u.stage,u.color,'idle',u.hat,u.instanceId,u.wearable):hubPixelIcon('cpu'))+'</span>'+(u.shield?'<span class="chip-demo-shield" aria-label="'+u.shield+' shield">'+u.shield+'</span>':'')+(hit?'<b class="chip-demo-number">−'+event.damage+'</b>':''):wall?'▧':'')+'</div>';}).join('')+'</div><div class="chip-demo-result" aria-live="polite">'+(stage?'<span>'+esc(words(demo.stages[0].event,0))+'</span>'+(demo.stages.length===1?'<span>Bot defeated.</span>':demo.phase===1?'<span>Bot: '+esc(words(event,1))+'</span>':'<span>Bot response next…</span>'):'<span>'+esc(demo.context)+'</span>')+'</div><button type="button" class="secondary wide" id="try-chip" '+(demo.running?'disabled':'')+'>'+(demo.running?'Testing…':stage?'Try again':'Try chip')+'</button>';
  const button=root.querySelector('#try-chip');button.onclick=()=>{if(demo.phase>=0)reset();else run();};const actions=document.querySelector('#chip-actions');if(actions){actions.querySelector('#try-chip')?.remove();actions.prepend(button);}
 }
 function reset(){if(!active()||demo.running)return;clearTimeout(timer);serial++;const id=demo.id;demo={...setup(id),key:identity(id),phase:-1,running:false};draw();}
 function run(){if(!active()||demo.running)return;const round=build(demo.id),token=++serial;demo={...demo,...round,phase:0,running:true};draw();const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;timer=setTimeout(()=>{if(token!==serial)return;if(!active()){demo.running=false;return;}demo.phase=demo.stages.length-1;draw();timer=setTimeout(()=>{if(token!==serial)return;demo.running=false;draw();},reduced?50:650);},reduced?80:750);}
 function details(id){const c=chips.find(c=>c.id===id);if(!c)return;let dialog=document.querySelector('#chip-details');if(!dialog){dialog=document.createElement('dialog');dialog.id='chip-details';document.body.append(dialog);}dialog.setAttribute('aria-labelledby','chip-details-title');dialog.innerHTML='<div class="dialog-top"><h2 id="chip-details-title">'+esc(c.name)+'</h2><button type="button" class="icon-button" id="close-chip-details" aria-label="Close chip details">×</button></div><div class="chip-details-art" aria-hidden="true">'+chipSVG(c.id)+'</div>'+(c.rareScan?'<p>Once per battle · Premium scans or trade</p>':'')+'<p class="chip-details-copy">'+esc(ChipTuning.description(c,{level:petLevel(state),max:combatStats(state).hp},Math.max(32,state.rulesVersion||51)))+'</p><button type="button" class="primary wide" id="chip-details-done">Done</button>';dialog.querySelector('#close-chip-details').onclick=dialog.querySelector('#chip-details-done').onclick=()=>dialog.close();dialog.showModal();}
 return {mount,build,details,get busy(){return !!demo?.running&&active();},get snapshot(){return demo?structuredClone(demo):null;}};
})();
