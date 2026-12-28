'use strict';
const el=s=>document.querySelector(s), f=el('form'), fields=f.elements, statusLine=el('#status');
let current,busy=false,filled=false;
let choices;
function numberSteps(){
 const list=el('#steps');
 el('#add').disabled=list.children.length>=12;
 Array.from(list.children).forEach((row,i)=>{
  row.children[0].setAttribute('aria-label','Action '+(i+1));
  row.children[1].setAttribute('aria-label','Target '+(i+1));
  row.children[2].textContent=(i+1)+'. ↑';
  row.children[2].disabled=i===0;
  row.children[3].disabled=!row.nextElementSibling;
  row.children[4].disabled=list.children.length===1;
 });
}
function addStep(){
 const row=document.createElement('div'),kind=document.createElement('select'),target=document.createElement('select');
 kind.required=target.required=true;
 kind.add(new Option('Choose action',''));
 for(const [k,[name]] of Object.entries(choices))kind.add(new Option(name,k));
 kind.onchange=()=>{
  target.replaceChildren();
  for(const [v,name] of Object.entries(choices[kind.value]?.[1]||{}))target.add(new Option(name,v));
 };
 row.append(kind,target);
 const list=el('#steps');
 for(const [text,fn] of [['Up',()=>list.insertBefore(row,row.previousElementSibling)],['↓',()=>list.insertBefore(row.nextElementSibling,row)],['Remove',()=>row.remove()]]){
  const btn=document.createElement('button');btn.type='button';btn.textContent=text;
  btn.setAttribute('aria-label',text==='↓'?'Move down':text);
  btn.onclick=()=>{fn();numberSteps()};row.append(btn);
 }
 list.append(row);numberSteps();
}
el('#add').onclick=addStep;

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
  choices=data.choices;addStep();filled=true;


 }
 const summary=h=>(h.practice?'Rehearsal':'Live prize')+' · '+h.title+' · '+h.amount+' sats · '+h.status;
 el('#current').textContent=current?summary(current):'No hunts yet';
 el('#rules').textContent=current?[current.clue,...(current.steps||[]).map(({kind,value},i)=>(i+1)+'. '+choices[kind][0]+' / '+choices[kind][1][value]),'Finish',data.badges[current.badge]+' × '+current.taps,'Tier ≥ '+current.tier,'Forms ≥ '+current.forms,'Level '+(current.level||'any'),...current.chips.map(k=>data.chips[k])].filter(Boolean).join(' · '):'';
 el('#actions').replaceChildren();
 if(open){
  for(const cmd of [current.status==='active'?'paused':'active','retired']){
   const btn=document.createElement('button');
   btn.textContent={active:'Activate',paused:'Pause',retired:'Retire'}[cmd];
   btn.onclick=()=>{
    if(cmd==='paused'&&!confirm('Pause this hunt? Reopening starts every player at step one.'))return;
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
  if(body.cmd==='create'){f.reset();mode();el('#steps').replaceChildren();addStep()}
  render(data);statusLine.textContent='';if(body.cmd)window.scrollTo(0,0);
 }catch(e){statusLine.textContent=e.message+' Refresh to verify the current state.'}
 finally{busy=false}
}
el('#reload').onclick=()=>send();
f.onsubmit=e=>{
 e.preventDefault();
 const b=Object.fromEntries(new FormData(f));
 for(const k of ['amount','taps','tier','forms','level'])b[k]=Number(b[k]);
 b.steps=Array.from(el('#steps').children,row=>({kind:row.firstElementChild.value,value:row.children[1].value}));
 b.chips=[b.first,b.second].filter(Boolean);b.practice=fields.practice.checked;b.verified=fields.verified.checked;
 fields.token.value='';fields.verified.checked=false;
 send({...b,cmd:'create'});
};
window.addEventListener('pagehide',()=>{fields.token.value='';el('main').hidden=true});
window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()});
send();
