'use strict';
const SaveDB=(()=>{
 const account='byte-buddy-account-v9',keys=[account,'byte-buddy-save-v1','byte-buddy-save-v1-v7-backup','byte-buddy-local-collection'];
 let db,loaded=false,writing=0,failed=false,conflict=false;
 const cache=new Map(),disk=new Map();
 const channel=typeof BroadcastChannel==='function'?new BroadcastChannel('bitpals-saves186'):null;
 function transaction(mode,fn){return new Promise((resolve,reject)=>{
  const t=db.transaction('saves',mode),s=t.objectStore('saves');
  t.oncomplete=()=>resolve();t.onabort=()=>reject(t.error||Error('Save changed in another tab'));
  try{fn(s,t);}catch(e){t.abort();reject(e);}
 });}
 async function read(){const rows=new Map();await transaction('readonly',s=>{for(const k of keys){const r=s.get(k);r.onsuccess=()=>rows.set(k,r.result??null);}});return rows;}
 function warn(message){const el=document.getElementById('save-status')||document.getElementById('account-message');if(el){el.hidden=false;el.textContent=message;}if(typeof toast==='function')toast(message);}
 async function start(){
  db=await new Promise((resolve,reject)=>{const r=indexedDB.open('bitpals-saves',1);r.onupgradeneeded=()=>r.result.createObjectStore('saves');r.onsuccess=()=>resolve(r.result);r.onerror=()=>reject(r.error);});
  db.onversionchange=()=>db.close();
  const legacy=new Map();
  for(const k of keys){const v=localStorage.getItem(k);if(v!==null)legacy.set(k,v);}
  if(legacy.size)await transaction('readwrite',s=>{for(const [k,v] of legacy){const r=s.get(k);r.onsuccess=()=>{if(r.result===undefined)s.put(v,k);};}});
  const data=await read();
  for(const [k,v] of legacy){
   if(data.get(k)!==v||(localStorage.getItem(k)!==null&&localStorage.getItem(k)!==v))throw Error('A different legacy save was found. Both copies are preserved.');
  }
  for(const [k,v] of legacy)if(localStorage.getItem(k)===v)localStorage.removeItem(k);
  for(const [k,v] of data){disk.set(k,v);cache.set(k,v);}
  loaded=true;
 }
 const ready=start().catch(e=>{failed=true;const show=()=>{const box=document.createElement('p');box.setAttribute('role','alert');box.textContent='Cannot open device saves. Close other Bit Pals tabs and reload. Keep site data intact. '+e.message;document.body.prepend(box);};if(document.body)show();else document.addEventListener('DOMContentLoaded',show);throw e;});
 let tail=ready;
 function getItem(k){if(!loaded)throw Error('Opening saves');return cache.get(k)??null;}
 function setItem(k,v){
  if(!loaded||!keys.includes(k)||conflict)throw Error('Device save unavailable');
  if(cache.get(k)===v&&!failed)return;
  cache.set(k,v);writing++;
  tail=tail.then(async()=>{
   if(conflict)return;
   await transaction('readwrite',(s,t)=>{const r=s.get(k);r.onsuccess=()=>{
    if((r.result??null)!==disk.get(k)){conflict=true;t.abort();return;}
    try{if(v===null)s.delete(k);else s.put(v,k);}catch{t.abort();}
   };});
   disk.set(k,v);failed=[...cache].some(([key,value])=>disk.get(key)!==value)&&writing===1;
   channel?.postMessage(k);
  }).catch(()=>{failed=true;if(typeof cloud!=='undefined'){cloud.storageFailure=true;if(conflict)cloudExternal=true;cloudBadge();}warn(conflict?'Another tab saved progress. Keep this tab open and export recovery.':'Device write failed. Keep this tab open and retry saving.');}).finally(()=>{writing--;});
 }
 async function flush(){await ready;let p;do{p=tail;await p;}while(p!==tail);if(failed||conflict||[...cache].some(([k,v])=>disk.get(k)!==v))throw Error('Device save is still pending. Keep this tab open.');}
 async function refresh(){await ready;if(writing||failed)return;const rows=await read();if(writing||failed)return;
  for(const [k,v] of rows)if(v!==disk.get(k)){disk.set(k,v);cache.set(k,v);window.dispatchEvent(new StorageEvent('storage',{key:k,newValue:v}));}
 }
 if(channel)channel.onmessage=()=>refresh().catch(()=>{failed=true;});
 window.addEventListener('pageshow',e=>{if(e.persisted)refresh();});
 window.addEventListener('focus',()=>refresh());
 window.addEventListener('beforeunload',e=>{if(writing||failed){e.preventDefault();e.returnValue='';}});
 return {ready,getItem,setItem,removeItem:k=>setItem(k,null),flush,refresh,get busy(){return !loaded||!!writing||failed||conflict;}};
})();
