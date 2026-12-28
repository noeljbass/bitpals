'use strict';
// Recovery copies use IndexedDB; the active save remains atomically stored in localStorage.
const RecoveryStorage182=(()=>{
let opening;
function open(){if(!opening)opening=new Promise((resolve,reject)=>{const r=indexedDB.open('bitpals-recovery182',1);r.onupgradeneeded=()=>r.result.createObjectStore('copies',{keyPath:'id'}).createIndex('owner','owner');r.onsuccess=()=>{r.result.onversionchange=()=>{r.result.close();opening=null;};resolve(r.result);};r.onerror=()=>{opening=null;reject(r.error);};});return opening;}
async function transaction(mode,fn){const db=await open();return new Promise((resolve,reject)=>{const t=db.transaction('copies',mode),s=t.objectStore('copies');let result;try{result=fn(s);}catch(e){t.abort();reject(e);return;}t.oncomplete=()=>resolve(result?.result);t.onerror=t.onabort=()=>reject(t.error||new Error('Recovery archive unavailable'));});}
function parse(raw){const r=JSON.parse(raw);if(r.format!=='byte-buddy-device-recovery-v1'||typeof r.ownerId!=='string'||r.session?.ownerId!==r.ownerId||!Array.isArray(r.session?.journal)||!r.state)throw new Error('Invalid recovery copy');return r;}
async function store(key,raw,latest=false){const r=parse(raw);if(PocketAccountData.isDeleted(r.ownerId))return false;const bytes=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(raw)),hash=Array.from(new Uint8Array(bytes),n=>n.toString(16).padStart(2,'0')).join(''),id=key+':'+(latest?'latest':hash);await transaction('readwrite',s=>s.put({id,owner:r.ownerId,key,raw,savedAt:r.savedAt||0}));const check=await transaction('readonly',s=>s.get(id));if(check?.raw!==raw)throw new Error('Recovery archive verification failed');if(PocketAccountData.isDeleted(r.ownerId)){await clear(r.ownerId);return false;}return true;}
async function migrate(owner){let moved=0;if(!owner||PocketAccountData.isDeleted(owner))return moved;const prefix='byte-buddy-recovery:'+owner+':';for(const key of Object.keys(localStorage)){if(!key.startsWith(prefix))continue;const raw=localStorage.getItem(key);try{if(parse(raw).ownerId!==owner)continue;if(await store(key,raw)&&localStorage.getItem(key)===raw){localStorage.removeItem(key);moved++;}}catch{/* Retain the original on unavailable storage, invalid data, or interrupted copies. */}}return moved;}
async function archiveEntry(owner,key,raw){if(PocketAccountData.isDeleted(owner))return false;const bytes=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(raw)),hash=Array.from(new Uint8Array(bytes),n=>n.toString(16).padStart(2,'0')).join(''),id=key+':'+hash;await transaction('readwrite',s=>s.put({id,owner,key,raw,kind:'storage',savedAt:Date.now()}));const copy=await transaction('readonly',s=>s.get(id));if(copy?.raw!==raw)throw new Error('Storage archive verification failed');if(PocketAccountData.isDeleted(owner)){await clear(owner);return false;}return true;}
async function freeSpace(){let moved=0;const owners=new Set();for(const key of Object.keys(localStorage)){if(!key.startsWith('byte-buddy-recovery:'))continue;try{const r=parse(localStorage.getItem(key));if(key.startsWith('byte-buddy-recovery:'+r.ownerId+':'))owners.add(r.ownerId);}catch{}}for(const owner of owners)moved+=await migrate(owner);let active;try{active=JSON.parse((typeof SaveDB==='undefined'?localStorage:SaveDB).getItem('byte-buddy-account-v9')||'null');}catch{}if(active?.mode!=='verified'||!active.ownerId||!active.localState||PocketAccountData.isDeleted(active.ownerId))return moved;const ids=new Set((active.localState.roster||[]).map(p=>p.instanceId));if(active.localState.instanceId)ids.add(active.localState.instanceId);for(const key of ['byte-buddy-save-v1','byte-buddy-save-v1-v7-backup']){const raw=localStorage.getItem(key);if(!raw)continue;try{const s=JSON.parse(raw);if(!ids.has(s?.instanceId))continue;if(await archiveEntry(active.ownerId,key,raw)&&localStorage.getItem(key)===raw){localStorage.removeItem(key);moved++;}}catch{/* Never remove a copy that was not durably archived. */}}return moved;}
async function list(owner){if(PocketAccountData.isDeleted(owner))return [];return (await transaction('readonly',s=>s.index('owner').getAll(owner))).filter(x=>x.kind!=='active').sort((a,b)=>b.savedAt-a.savedAt);}
async function clear(owner){await transaction('readwrite',s=>{const r=s.index('owner').openCursor(IDBKeyRange.only(owner));r.onsuccess=()=>{const c=r.result;if(c){c.delete();c.continue();}};});}
// Keep a single active snapshot per owner. Compare the previous write token
// before restoring a failed write so another tab's newer work always wins.
let serial=Promise.resolve();
function snapshot(owner,text,previous,failed){
 const id='active185:'+owner;
 serial=serial.catch(()=>{}).then(async()=>{
  if(PocketAccountData.isDeleted(owner))return;
  const current=JSON.parse((typeof SaveDB==='undefined'?localStorage:SaveDB).getItem('byte-buddy-account-v9')||'null');
  const expected=failed?previous:JSON.parse(text).writeToken;
  if(!expected||current?.ownerId!==owner||current.writeToken!==expected)return;
  await transaction('readwrite',s=>s.put({id,owner,kind:'active',raw:text,previous,failed,savedAt:Date.now()}));
  if(PocketAccountData.isDeleted(owner))await clear(owner);
 });
 return serial;
}
async function resume(owner,raw){
 if(!owner||!raw||PocketAccountData.isDeleted(owner))return null;
 await serial.catch(()=>{});
 const row=await transaction('readonly',s=>s.get('active185:'+owner));
 if(!row?.failed||row.owner!==owner||!row.previous||JSON.parse(raw).writeToken!==row.previous)return null;
 const next=JSON.parse(row.raw);
 if(next.ownerId!==owner||next.mode!=='verified'||!Array.isArray(next.journal)||!next.localState||PocketAccountData.isDeleted(owner))return null;
 return next;
}
return {store,migrate,freeSpace,list,clear,snapshot,resume};
})();
