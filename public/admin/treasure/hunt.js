'use strict';
const el=s=>document.querySelector(s), f=el('form'), fields=f.elements, statusLine=el('#status');
let current,busy=false,filled=false;
function mode(){
 const test=fields.practice.checked;
 el('fieldset').hidden=el('fieldset').disabled=test;
 fields.token.value='';fields.verified.checked=false;
}
fields.practice.onchange=mode;
function render(data){
 current=data.history[0];
 const open=current&&['active','paused'].includes(current.status);
 f.hidden=!!open;
 if(!filled){
  for(const key of ['first','second','badge']){
   const select=fields[key];
   if(key!=='badge')select.add(new Option('Any',''));
   for(const [value,name] of Object.entries(key==='badge'?data.badges:data.chips))select.add(new Option(name,value));
  }
  const d=data.defaults;
  for(const key of ['badge','amount','taps','tier','forms','level'])fields[key].value=d[key];
  fields.first.value=d.chips[0];fields.second.value=d.chips[1];filled=true;
 }
 const summary=h=>(h.practice?'Rehearsal':'Live prize')+' · '+h.title+' · '+h.amount+' sats · '+h.status;
 el('#current').textContent=current?summary(current):'No hunts yet';
 el('#rules').textContent=current?[current.clue,data.badges[current.badge]+' × '+current.taps,'Tier ≥ '+current.tier,'Forms ≥ '+current.forms,'Level '+(current.level||'any'),...current.chips.map(k=>data.chips[k])].filter(Boolean).join(' · '):'';
 el('#actions').replaceChildren();
 if(open){
  for(const cmd of [current.status==='active'?'paused':'active','retired']){
   const btn=document.createElement('button');
   btn.textContent={active:'Activate',paused:'Pause',retired:'Retire'}[cmd];
   btn.onclick=()=>{
    if(cmd==='retired'&&!confirm('Permanently close this hunt? If funded, reclaim the unawarded prize using your backup after closure.'))return;
    if(cmd==='active'&&!current.practice&&!confirm('Open for everyone? The first matching player receives the token.'))return;
    send({cmd});
   };
   el('#actions').append(btn);
  }
 }
 el('#past').replaceChildren(...data.history.map(h=>{
  const p=document.createElement('p');p.textContent=summary(h)+' · '+new Date(h.wonAt||h.created).toLocaleString()+(h.winner?' · Winner ID '+h.winner:'');return p;
 }));
 el('main').hidden=false;
}
async function send(body={}){
 if(busy)return;busy=true;statusLine.textContent='Checking…';
 try{
  const s=await(await fetch('/api/?action=session',{cache:'no-store'})).json();
  const r=await fetch('/api/?action=treasure-admin',{method:'POST',cache:'no-store',headers:{'Content-Type':'application/json','X-BB-Client':'163','X-CSRF-Token':s.csrf},body:JSON.stringify({...body,id:current?.id||'',epoch:current?.epoch})});
  const data=await r.json();
  if(!data.ok)throw Error(data.error||'Access denied.');
  render(data);statusLine.textContent='';if(body.cmd)window.scrollTo(0,0);
 }catch(e){statusLine.textContent=e.message+' Refresh to verify the current state.'}
 finally{busy=false}
}
el('#reload').onclick=()=>send();
f.onsubmit=e=>{
 e.preventDefault();
 const b=Object.fromEntries(new FormData(f));
 for(const k of ['amount','taps','tier','forms','level'])b[k]=Number(b[k]);
 b.chips=[b.first,b.second].filter(Boolean);b.practice=fields.practice.checked;b.verified=fields.verified.checked;
 fields.token.value='';fields.verified.checked=false;
 send({...b,cmd:'create'});
};
window.addEventListener('pagehide',()=>{fields.token.value='';el('main').hidden=true});
window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()});
send();
