'use strict';
// A separate account-scoped outbox keeps playbook changes independent of pet saves.
const BallPlaySync147=(()=>{
 let running=null,timer=0,lastConfig={},revision=-1,lastAt=0,uiDirty=false;
 const prefix=()=> 'bitpals-playbook-op147:'+ballUser.id+':';
 const read=(key,fallback)=>{try{return JSON.parse(localStorage.getItem(key))??fallback;}catch{return fallback;}};
 const pending=()=>Object.keys(localStorage).filter(k=>k.startsWith(prefix())).map(k=>({key:k,op:read(k,null)})).filter(x=>x.op).sort((a,b)=>a.op.at-b.op.at||a.op.id.localeCompare(b.op.id));
 function enqueue(op){op={...op,id:crypto.randomUUID(),at:lastAt=Math.max(Date.now(),lastAt+1,...pending().map(x=>x.op.at+1))};localStorage.setItem(prefix()+op.id,JSON.stringify(op));schedule();}
 function schedule(){clearTimeout(timer);timer=setTimeout(()=>sync().catch(()=>{}),600);}
 function apply(doc,op){if(!doc.config||Array.isArray(doc.config))doc.config={};doc.library??=[];doc.deleted??=[];if(op.type==='config'||op.type==='config-import'&&!doc.config[op.role])doc.config[op.role]=op.value;
 if(op.type==='delete'){doc.library=doc.library.filter(x=>x.id!==op.playId);doc.deleted.push(op.playId);}
 if(op.type==='put'||op.type==='import'&&!doc.deleted.includes(op.value.id)&&!doc.library.some(x=>x.id===op.value.id)){doc.library=doc.library.filter(x=>x.id!==op.value.id);doc.library.unshift(op.value);}return doc;}
 function accept(result){if(result.revision<revision)return;revision=result.revision;const before=localStorage.getItem(ballPlayKey())+localStorage.getItem(ballLibraryKey137()),doc=structuredClone(result.document);if(Array.isArray(doc.config))doc.config={};for(const {op} of pending())apply(doc,op);localStorage.setItem(ballPlayKey(),JSON.stringify(doc.config));localStorage.setItem(ballLibraryKey137(),JSON.stringify(doc.library));lastConfig=structuredClone(doc.config);uiDirty||=before!==localStorage.getItem(ballPlayKey())+localStorage.getItem(ballLibraryKey137());}
 async function sync(){if(!ballUser)return;if(running)return running;running=(async()=>{try{let batch=pending().slice(0,50),j;if(batch.length){j=await ballAPI('bitball-playbook',{ops:batch.map(x=>x.op)});for(const x of batch)localStorage.removeItem(x.key);}else j=await ballAPI('bitball-playbook');accept(j);status();if(pending().length)schedule();return j;}catch(e){status(true);throw e;}finally{running=null;}})();return running;}
 function status(failed=false){const n=document.querySelector('#ball-playbook-sync');if(n)n.textContent=pending().length?'Saved on this device · Sync pending':failed?'Playbook unavailable · Retry when connected':'Saved to your account';}
 function config(value,changedRole){for(const role of changedRole?[changedRole]:['offense','defense'])if(value[role]&&JSON.stringify(value[role])!==JSON.stringify(lastConfig[role])){enqueue({type:'config',role,value:structuredClone(value[role])});lastConfig[role]=structuredClone(value[role]);}status();}
 function library(before,after){for(const p of before)if(!after.some(x=>x.id===p.id))enqueue({type:'delete',playId:p.id});for(const p of after)if(!before.some(x=>JSON.stringify(x)===JSON.stringify(p)))enqueue({type:'put',value:p});status();}
 async function init(){revision=-1;lastConfig={};const marker='bitpals-playbook-import147:'+ballUser.id;if(!localStorage.getItem(marker)){let config=read(ballPlayKey(),{}),legacy=read('bitpals-bitball-play-v1:'+ballUser.id,null);if(!config.offense&&legacy)config.offense=legacy;for(const role of ['offense','defense']){const c=config[role];if(c&&ballPlayValid(c.steps,role)){c.custom=ballPlayValid(c.custom,role)?c.custom:structuredClone(c.steps);enqueue({type:'config-import',role,value:c});}}for(const p of ballLibrary137())enqueue({type:'import',value:p});localStorage.setItem(marker,'1');}lastConfig=read(ballPlayKey(),{});try{await sync();}catch{} }
 function refreshUI(){if(uiDirty&&!ballMatch&&document.querySelector('#ball-playbook-builder')&&!document.activeElement?.closest('#ball-playbook-builder')){ballPlayBind();uiDirty=false;}}
 addEventListener('online',()=>{if(ballUser)sync().catch(()=>{});});
 addEventListener('focus',()=>{if(ballUser)sync().then(()=>{refreshUI();}).catch(()=>{});});
 setInterval(()=>{if(ballUser&&!document.hidden)sync().then(()=>{refreshUI();}).catch(()=>{});},30000);
 return {init,sync,config,library,status};
})();
