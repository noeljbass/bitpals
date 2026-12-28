'use strict';
// Unranked local battles never write to playground saves or the sync journal.
const LocalBattle=(()=>{
 const RULES=32,VERSION=2,MAX_CODE=4096,hash=s=>{let h=2166136261;for(const c of s)h=Math.imul(h^c.charCodeAt(0),16777619);return h>>>0;},hex=s=>hash(s).toString(16).padStart(8,'0'),digest=s=>hex('a:'+s)+hex('b:'+s),nonce=()=>crypto.randomUUID().replaceAll('-','').slice(0,16),fail=message=>{throw Error(message);};
 const integer=(n,min,max)=>Number.isSafeInteger(n)&&n>=min&&n<=max;
 function validateProfile(p){
  if(!Array.isArray(p)||![12,13].includes(p.length))fail('This pet code is incomplete.');
  const [species,stage,level,hp,atk,def,focus,strategy,chips,color,hat,username]=p;if(p.length===13&&!['','cup-crown','index-wizard','champion-cap','referral-shades','santa-hat-2026','cup-crown+referral-shades','index-wizard+referral-shades','champion-cap+referral-shades','santa-hat-2026+referral-shades'].includes(p[12])&&!Wearables.catalog.some(c=>c.slot!=='eyes'&&p[12]===c.id+'+bug-spotter')&&p[12]!=='bug-spotter')fail('Unsupported wearable.');
  if(!MONSTERS.some(m=>m.id===species)||!integer(stage,0,2)||!integer(level,1,100)||!integer(hp,1,2000)||!integer(atk,1,300)||!integer(def,0,300)||!integer(focus,0,100)||!integer(strategy,0,1)||!Array.isArray(chips)||chips.length>2||new Set(chips).size!==chips.length||chips.some(id=>!CHIP_CATALOG.some(c=>c.id===id))||!Skins.valid(color)||!['none','sprout','bow','star'].includes(hat)||typeof username!=='string'||!/^[A-Za-z0-9_.-]{1,24}$/.test(username))fail('This pet code contains unsupported details.');
  const caps=petCaps({species,evolutionSeen:stage,xp:levelXP(level,36),progressionVersion:3,rulesVersion:36,foodBonuses:{health:20,attack:5,defense:5}});
  const modern=petCaps({species,evolutionSeen:stage,xp:levelXP(level,49),progressionVersion:3,rulesVersion:49,statFloor:{health:0,attack:0,defense:0},foodBonuses:{health:20,attack:5,defense:5}});for(const k of ['health','attack','defense'])caps[k]=Math.max(caps[k],modern[k]);if(hp>caps.health||atk>caps.attack||def>caps.defense||focus>caps.discipline)fail('This pet code is outside the supported stat limits.');
  return structuredClone(p);
 }
 function profile(s,username='Friend'){if(typeof CupLocks!=='undefined'&&CupLocks.held(s.instanceId))fail('This partner is defending the Cup. Choose another partner.');
  if(!s||!MONSTERS.some(m=>m.id===s.species))fail('Open the playground and choose your buddy first.');
  if((s.rulesVersion||0)<RULES)fail('Update and sync your playground before making a local battle code.');
  const c=combatStats(s,s),safe=n=>Math.floor(n),name=typeof username==='string'&&/^[A-Za-z0-9_.-]{1,24}$/.test(username)?username:'Friend';
  return validateProfile([s.species,s.evolutionSeen||0,petLevel(s,s),safe(c.hp),safe(c.attack),safe(c.defense),safe(c.discipline),s.strategy==='aggressive'?1:0,[...(s.equipped||[])].filter(id=>(s.chips||[]).includes(id)),s.color,s.hat||'none',name,typeof Wearables!=='undefined'?Wearables.forPet(s.instanceId):'']);
 }
 function player(p){p=validateProfile(p);return {species:p[0],stage:p[1],level:p[2],hp:p[3],atk:p[4],def:p[5],discipline:p[6],strategy:p[7]?'aggressive':'defensive',chips:[...p[8]],color:p[9],hat:p[10],wearable:p[12]||'',username:p[11],userId:p[11],name:MONSTERS.find(m=>m.id===p[0]).names[p[1]],rules:RULES};}
 const validNonce=n=>typeof n==='string'&&/^[a-f0-9]{16}$/.test(n);
 function validate(packet){
  if(!Array.isArray(packet)||packet[0]!=='BPL'||![1,VERSION].includes(packet[1])||packet[2]!==RULES)fail('Update both phones to the same Local Battle version.');
  if(packet[3]==='i'&&packet.length===6&&validNonce(packet[4]))return ['BPL',packet[1],RULES,'i',packet[4],validateProfile(packet[5])];
  if(packet[3]==='r'&&packet.length===8&&validNonce(packet[4])&&validNonce(packet[5])&&validNonce(packet[6])&&packet[4]!==packet[6])return ['BPL',packet[1],RULES,'r',packet[4],packet[5],packet[6],validateProfile(packet[7])];
  fail('Scan a Bit Pals Local Battle invitation or reply.');
 }
 function offer(p,id=nonce()){return validate(['BPL',VERSION,RULES,'i',id,p]);}
 function reply(invite,p,id=nonce()){invite=validate(invite);if(invite[3]!=='i')fail('Start by scanning an invitation.');return validate(['BPL',invite[1],RULES,'r',invite[4],digest(JSON.stringify(invite)),id,invite[1]===1?p.slice(0,12):p]);}
 function encode(packet,origin=location.origin){const text=JSON.stringify(validate(packet));return origin+'/local/#battle='+btoa(text).replaceAll('+','-').replaceAll('/','_').replace(/=+$/,'');}
 function decode(raw){
  if(typeof raw!=='string'||raw.length>MAX_CODE)fail('This is not a Local Battle code.');let url;try{url=new URL(raw);}catch{fail('Scan the QR from the Local Battle screen.');}
  if(!PocketNet.inviteOrigin(url.origin)||!['/local/','/local'].includes(url.pathname)||url.username||url.password||url.search)fail('This QR is for a different page. Open Local Battle on both phones.');
  const params=new URLSearchParams(url.hash.slice(1)),code=params.get('battle');if([...params.keys()].length!==1||!code||!/^[A-Za-z0-9_-]+$/.test(code))fail('The battle QR is incomplete.');
  try{return validate(JSON.parse(atob(code.replaceAll('-','+').replaceAll('_','/'))));}catch(e){if(e instanceof SyntaxError||e.name==='InvalidCharacterError')fail('The battle QR could not be read.');throw e;}
 }
 function match(invite,response){
  invite=validate(invite);response=validate(response);if(invite[3]!=='i'||response[3]!=='r'||invite[4]!==response[4]||response[5]!==digest(JSON.stringify(invite)))fail('This reply belongs to another invitation. Show your current QR and try again.');
  const players=[player(invite[5]),player(response[7])],seed='local54:'+invite[4]+':'+response[6]+':'+digest(JSON.stringify([invite[5].slice(0,12),response[7].slice(0,12)])),first=hash(seed+':first')%2,units=players.map((p,i)=>({...structuredClone(p),max:p.hp,x:i?5:0,y:1,shield:0}));let actor=first,rng=hash(seed),outcome=null;const trace=[];
  for(let turn=1;turn<=BattleOutcome.ACTION_LIMIT;turn++){const target=1-actor;rng=(Math.imul(rng,1664525)+1013904223)>>>0;const meta=ChipBattle.take(units[actor],units[target],rng/4294967296,RULES);trace.push({turn,actor,...meta,units:units.map(u=>({x:u.x,y:u.y,hp:u.hp,shield:u.shield,focusNext:u.focusNext||0,jamNext:u.jamNext||0}))});outcome=BattleOutcome.resolve(units,turn);if(outcome)break;actor=target;}
  return {engine:RULES,local:true,round:'Local friendly',seed,first,players,trace,traceSchema:3,turns:trace.length,finalHP:units.map(p=>p.hp),...outcome};
 }
 return {RULES,profile,player,offer,reply,encode,decode,match,validate,digest};
})();
