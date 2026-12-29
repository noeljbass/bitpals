'use strict';
const GROWTH={"major":[18,26,34],"minor":[10,14,18],"hpStep":60,"discipline":[95,98,100],"levelCap":100,"milestoneStart":30,"milestoneEvery":10,"majorStep":8,"minorStep":4,"foodBonusLimits":{"health":20,"attack":5,"defense":5}};
const COLOR_NAMES={original:'Original',...Object.fromEntries(Object.entries(Skins.names).map(([id,name])=>[id,name+' · uncommon'])),rainbow:'Rainbow gradient · legendary',mint:'LCD green',peach:'Amber',lavender:'Violet',blue:'Ice blue',gold:'Gold · rare',prism:'Prism · very rare'};
function migrateCollection(s){if(s.collectionVersion===2)return s;s.roster??=[];s.wild??=[];const base=fresh();for(const k of PET_FIELDS)if(s[k]===undefined)s[k]=structuredClone(base[k]);if(s.species){const active=Object.fromEntries(PET_FIELDS.filter(k=>k!=='instanceId').map(k=>[k,structuredClone(s[k])])),i=s.roster.findIndex(p=>p.species===s.species);if(i<0)s.roster.push(active);else s.roster[i]=active;}for(const p of s.roster){for(const k of PET_FIELDS)if(p[k]===undefined)p[k]=structuredClone(base[k]);p.instanceId=crypto.randomUUID().replaceAll('-','');if(p.species===s.species)s.instanceId=p.instanceId;}s.wild.forEach((w,i)=>{w.id='legacy-'+i;w.color=monsterById(w.species).color;w.hat='sprout';w.personality='Curious';});s.encounterClaims={};s.accessories={leaf:1,bow:1,star:1};s.collectionVersion=2;return s;}
function levelXP(level,version=50){const n=version>=50?Math.max(0,Math.min(100,level-1)):Math.max(0,level-1),old=5*n*n+45*n;return version>=50?old+Math.floor(746540*n*n*n*n/96059601):old;}
function growthLevel(xp,capped=false,version=50,offset=0){if(version>=50){let lo=1,hi=100;while(lo<hi){const mid=Math.floor((lo+hi+1)/2);if(xp+offset>=levelXP(mid,50))lo=mid;else hi=mid-1;}return lo;}let level=Math.max(1,1+Math.floor((Math.sqrt(2025+20*xp)-45)/10));while(level<100&&xp>=levelXP(level+1,49))level++;while(xp<levelXP(level,49))level--;return capped?Math.min(100,level):level;}
function pacingForXP(xp){const level=growthLevel(xp,true,49),old=levelXP(level,49),next=levelXP(level,50),virtual=level>=100?next+Math.max(0,xp-old):next+Math.floor((xp-old)*(levelXP(level+1,50)-next)/(levelXP(level+1,49)-old));return {legacyBase:xp,offset:virtual-xp};}
function upgradeXpPacing(s){s.xpPacing=pacingForXP(s.xp);for(const p of s.roster||[])p.xpPacing=pacingForXP(p.xp);}
function effectiveXP(p){return p.xp+(p.xpPacing?.offset||0);}
function modernGrowth(p,context){return (p?.progressionVersion??context?.progressionVersion??(typeof state==='undefined'?0:state.progressionVersion))===3;}
function expandedGrowth(p,context){return (p?.rulesVersion??context?.rulesVersion??(typeof state==='undefined'?12:state.rulesVersion))>=12;}
function petLevel(p,context){return modernGrowth(p,context)?growthLevel(p.xp,expandedGrowth(p,context),p.rulesVersion??context?.rulesVersion??(typeof state==='undefined'?50:state.rulesVersion),p.xpPacing?.offset||0):1+Math.floor(p.xp/50);}
function evolutionStage(level,rules=state.rulesVersion){return rules>=36?(level>=50?2:level>=25?1:0):(level>=20?2:level>=10?1:0);}
function guideForms(g){return Array.isArray(g?.forms)?g.forms:g?Array.from({length:g.stage+1},(_,i)=>i):[];}
function formDiscovered(species,stage,s=state){return guideForms(s.fieldGuide?.[species]).includes(stage)||(s.roster||[]).some(p=>p.species===species&&p.evolutionSeen===stage);}
function discoveredFormCount(s=state){return Object.values(s.fieldGuide||{}).reduce((n,g)=>n+guideForms(g).length,0);}
function ensureWildLevels(s){if(s.rulesVersion<36)return;for(const w of s.wild||[])if(w.level===undefined){w.level=1+(hash('wild-level:v1:'+s.instanceId+':'+(w.id||w.species))>>>16)%(s.rulesVersion>=45?Math.min(50,petLevel(s)):petLevel(s));w.stage=evolutionStage(w.level,s.rulesVersion);}}
function foodBonusLimits(p=state,context){const rules=p?.rulesVersion??context?.rulesVersion??(typeof state==='undefined'?34:state.rulesVersion);const expanded=rules>=34||(p?.foodBonuses?.attack||0)>2||(p?.foodBonuses?.defense||0)>2;return {health:20,attack:expanded?5:2,defense:expanded?5:2};}
function petCaps(p,context){if(!modernGrowth(p,context))return {health:160,attack:18,defense:10,discipline:95};const m=monsterById(p.species||'cinder'),stage=(p.rulesVersion??context?.rulesVersion??(typeof state==='undefined'?36:state.rulesVersion))>=36?Math.min(2,Math.floor(petLevel(p,context)/10)):Math.max(0,Math.min(2,p.evolutionSeen||0)),aggressive=m.tactic==='aggressive',extra=expandedGrowth(p,context)?Math.max(0,Math.floor(petLevel(p,context)/10)-2):0,bonus=expandedGrowth(p,context)?p.foodBonuses||{}:{};const limits=foodBonusLimits(p,context);if((p.rulesVersion??context?.rulesVersion??(typeof state==='undefined'?49:state.rulesVersion))>=49)return SpeciesRoles.caps(p,{health:m.hp*2+(stage+extra)*GROWTH.hpStep,attack:[15,21,27][stage]+extra*6,defense:[15,21,27][stage]+extra*6,discipline:GROWTH.discipline[stage]},p.rulesVersion??context?.rulesVersion??(typeof state==='undefined'?50:state.rulesVersion));const caps={health:m.hp*2+(stage+extra)*GROWTH.hpStep+Math.min(20,Math.max(0,bonus.health||0)),attack:(m.growth==='balanced'?[15,21,27][stage]:(aggressive?GROWTH.major:GROWTH.minor)[stage])+extra*(m.growth==='balanced'?6:aggressive?GROWTH.majorStep:GROWTH.minorStep)+Math.min(limits.attack,Math.max(0,bonus.attack||0)),defense:(m.growth==='balanced'?[15,21,27][stage]:(aggressive?GROWTH.minor:GROWTH.major)[stage])+extra*(m.growth==='balanced'?6:aggressive?GROWTH.minorStep:GROWTH.majorStep)+Math.min(limits.defense,Math.max(0,bonus.defense||0)),discipline:GROWTH.discipline[stage]};if(m.legendary&&(p.rulesVersion??context?.rulesVersion??(typeof state==='undefined'?25:state.rulesVersion))>=25)for(const[k,max]of Object.entries(limits)){const food=Math.min(max,Math.max(0,bonus[k]||0));caps[k]=Math.round((caps[k]-food)*1.08)+food;}return caps;}
function combatStats(p,context){const c=petCaps(p,context);return {hp:Math.min(p.hp,c.health),attack:Math.min(p.attack,c.attack),defense:Math.min(p.defense,c.defense),discipline:Math.min(p.discipline,c.discipline)};}
function statSoft(type,p=state){if(!modernGrowth(p))return BALANCE.soft[type];const cap=petCaps(p)[type];return type==='discipline'?cap-10:Math.floor(cap*(type==='health'?.875:.8));}
function migrateGrowth(s){if(s.progressionVersion===3)return s;const convert=p=>{const level=1+Math.floor(p.xp/50),part=p.xp%50;p.xp=levelXP(level,49)+Math.floor(part*(levelXP(level+1,49)-levelXP(level,49))/50);};convert(s);for(const p of s.roster||[]){if(p.species===s.species)p.xp=s.xp;else convert(p);}s.progressionVersion=3;s.rulesVersion=11;return s;}
function scaledOpponent(index,p=state){const round=n=>(p.rulesVersion??state.rulesVersion)>=36?Math.floor(n+.500000001):Math.round(n);const o=structuredClone(practiceOpponents[index]);if(!modernGrowth(p))return o;const offsets=[-2,0,1,0],level=Math.min(expandedGrowth(p)?100:Infinity,Math.max(1,petLevel(p)+offsets[index])),stage=evolutionStage(level,p.rulesVersion??state.rulesVersion),m=monsterById(o.species),c=petCaps({species:m.id,evolutionSeen:stage,progressionVersion:3,rulesVersion:(p.rulesVersion??state.rulesVersion)>=50?50:(p.rulesVersion??state.rulesVersion)>=49?49:(p.rulesVersion??state.rulesVersion)>=36?36:expandedGrowth(p)?12:11,xp:levelXP(level,p.rulesVersion??state.rulesVersion)}),aggressive=m.tactic==='aggressive',factor=[[.85,.8,.8],[1,1.05,.9],[1.08,.9,1.1],[.95,1,.9]][index];o.hp=Math.min(c.health,round((m.hp*.75+(level-1)*5.5)*factor[0]));o.atk=Math.min(c.attack,Math.max(1,round((m.atk*.8+(level-1)*(aggressive?.9:.45))*factor[1])));o.def=Math.min(c.defense,Math.max(1,round((m.def*.65+(level-1)*(aggressive?.35:.75))*factor[2])));o.discipline=Math.min(c.discipline,o.discipline+Math.floor((level-1)/2));if((p.rulesVersion??state.rulesVersion)>=49){o.hp=Math.min(c.health,round(c.health*Math.min(.96,.5+level*.0046)*factor[0]));o.atk=Math.min(c.attack,Math.max(1,round(c.attack*Math.min(.95,.4+level*.0055)*factor[1])));o.def=Math.min(c.defense,Math.max(1,round(c.defense*Math.min(.95,.4+level*.0055)*factor[2])));}o.stage=stage;o.level=level;o.hint+=' Scales with your level; stats are shown before the fight.';return o;}

// Older offline copies can still carry a palette name. Keep the signed save and queue untouched.
function originalPartners244(s){
 if(!s||s.rulesVersion<51)return;
 const fixed=['satbit','veilkit','grainlet'];
 if(fixed.includes(s.species))s.color='original';
 for(const p of s.roster||[])if(fixed.includes(p.species))p.color='original';
 for(const id of fixed){
  const g=s.fieldGuide?.[id];if(!g)continue;
  g.colors=['original'];g.variants=guideForms(g).map(stage=>stage+':original');
  const total={};
  for(const [variant,count] of Object.entries(g.caught||{})){
   const key=variant.split(':')[0]+':original';
   total[key]=(total[key]||0)+count;
  }
  g.caught=total;
 }
}

function syncGuide(s){originalPartners244(s);s.fieldGuide??={};if(s.rulesVersion>=36)for(const g of Object.values(s.fieldGuide)){g.forms=guideForms(g);g.variants??=[];g.caught=Object.assign({},g.caught||{});}for(const p of s.roster){const entry=s.fieldGuide[p.species]??=(s.rulesVersion>=36?{stage:0,colors:[],forms:[],variants:[],caught:{}}:{stage:0,colors:[]});entry.stage=Math.max(entry.stage,p.evolutionSeen);if(s.rulesVersion>=36){if(!entry.forms.includes(p.evolutionSeen)){entry.forms.push(p.evolutionSeen);entry.forms.sort((a,b)=>a-b);}const variant=p.evolutionSeen+':'+p.color;if(!entry.variants.includes(variant))entry.variants.push(variant);}if(!entry.colors.includes(p.color))entry.colors.push(p.color);}}
function recordCatch(s,p){if(s.rulesVersion<36)return;syncGuide(s);const key=p.evolutionSeen+':'+p.color,g=s.fieldGuide[p.species];g.caught[key]=(g.caught[key]||0)+1;}


function ensureFoodBonuses(s){s.foodBonuses??={health:0,attack:0,defense:0};for(const p of s.roster||[])p.foodBonuses??={health:0,attack:0,defense:0};if(expandedGrowth(s))while(s.food.length<(s.rulesVersion>=51?12:s.rulesVersion>=48?11:9))s.food.push(0);return s;}
// Match bb276_draw and bb276_food in the verified replay.
function draw276(seed){
 let x=hash(seed);
 for(let i=0;i<2;i++)x=Math.imul((x>>>16)^x,73244475)>>>0;
 return ((x>>>16)^x)>>>0;
}
function food276(s,code,stream,seq,bonus){
 const day=s.scanDay,count=s.foodLuck276?.[0]===day?s.foodLuck276[1]:0;
 const seed=stream+':'+day+':'+seq,denominator=200<<Math.min(4,count);
 if(draw276('food:'+seed)%denominator>=(bonus?2:1))return hash(code)%5;
 const pool=[6,6,7,7,8,8,5,5,5,5,5,5,5,5,9,9,10];
 if(s.premiumAccess)pool.push(11,11,11,11);
 s.foodLuck276=[day,Math.min(4,count+1)];
 return pool[draw276('treat:'+seed)%pool.length];
}

function scanFood(code,at=Date.now(),seq=cloudSeq()-1){if(state.rulesVersion>=51)return food276(state,code,cloudVerified()?cloud.stream:crypto.randomUUID(),seq,Hourly89.at(at).active?.kind==='rare');if(!expandedGrowth(state))return hash(code)%5;const h=hash('rare-food:'+code)>>>16,roll=h%400;let food=roll<3?6+roll:roll<7?5:state.rulesVersion>=48&&roll<9?roll+2:hash(code)%5;if(state.rulesVersion>=51){if(food===10&&Math.floor(h/400)%2===1)food=hash(code)%5;if(PocketPremium.has()&&(roll===9||roll===10))food=11;}if(state.rulesVersion>=32&&food<5&&(state.rulesVersion>=40?Hourly89.at(at).active?.kind==='rare':DailyHunt.weekday(at)==='Fri')){const h=hash('rare-food-day:'+DailyHunt.day(at)+':'+code)>>>16,extra=h%400;if(extra<3)food=6+(hash('rare-food-kind:'+DailyHunt.day(at)+':'+code)>>>16)%3;else if(state.rulesVersion>=48&&extra<5){if(state.rulesVersion<51||extra!==4||Math.floor(h/400)%2===0)food=extra+6;}else if(state.rulesVersion>=51&&PocketPremium.has()&&(extra===5||extra===6))food=11;}return food;}
function foodBonusFull(f,p=state){return !!f.boost&&(p.foodBonuses?.[f.boost]||0)>=foodBonusLimits(p)[f.boost];}
function applyFoodBonus(f){if(!f.boost)return;const k=f.boost,old=state.foodBonuses[k]||0,gain=Math.min(f.amount,foodBonusLimits()[k]-old);state.foodBonuses[k]=old+gain;state[k==='health'?'hp':k]+=gain;}
function growthMilestoneHint(){if(!expandedGrowth(state))return 'Sync to unlock level-100 growth.';const level=petLevel(state),next=level<10?10:level<20?20:(Math.floor(level/10)+1)*10;if(level>=100)return 'LEVEL 100 · All growth limits unlocked. Keep training to fill them!';return 'Next stat limits at level '+next+' · '+Math.max(0,levelXP(next,state.rulesVersion)-effectiveXP(state))+' XP away.';}

function scaledWild(species,p=state,signal=null){const round=n=>(p.rulesVersion??state.rulesVersion)>=36?Math.floor(n+.500000001):Math.round(n);const m=monsterById(species),level=p.rulesVersion>=36?(signal?.level??petLevel(p)):petLevel(p),stage=p.rulesVersion>=36?(signal?.stage??evolutionStage(level,p.rulesVersion)):evolutionStage(level,p.rulesVersion),c=petCaps({species,xp:levelXP(level,p.rulesVersion??state.rulesVersion),evolutionSeen:stage,progressionVersion:3,rulesVersion:p.rulesVersion>=50?50:p.rulesVersion>=49?49:p.rulesVersion>=36?36:16}),agg=m.tactic==='aggressive';const out={species,stage,level,hp:Math.min(c.health,round(m.hp*.9+(level-1)*5.5)),atk:Math.min(c.attack,Math.max(1,round(m.atk*.95+(level-1)*(agg?.9:.45)))),def:Math.min(c.defense,Math.max(1,round(m.def*.9+(level-1)*(agg?.35:.75)))),discipline:Math.min(c.discipline,75+Math.floor((level-1)*.6)),strategy:m.tactic,chips:level>=20?(agg?['dash','spark']:['glide','needle']):level>=10?['pulse','shield']:['pulse']};if(p.rulesVersion>=49){out.hp=round(c.health*Math.min(.96,.52+level*.0044));out.atk=Math.max(1,round(c.attack*Math.min(.95,.42+level*.0056)));out.def=Math.max(1,round(c.defense*Math.min(.95,.42+level*.0056)));}return out;}
