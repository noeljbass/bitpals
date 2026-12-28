(()=>{'use strict';let account=null,csrf='',lastInput=performance.now(),lastTick=performance.now(),seconds=0,sending=false,checking=false;
const settings=document.querySelector('#settings'),link=document.querySelector('#admin-dashboard');
if(link)link.onclick=()=>location.assign('/admin/');
async function request(url,options){const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),8000);try{return await fetch(url,{...options,signal:controller.signal});}finally{clearTimeout(timer);}}
function showAdmin(allowed){if(link)link.hidden=!allowed;}
async function session(){if(checking)return;checking=true;try{const r=await request('/api/?action=session',{credentials:'same-origin',cache:'no-store',headers:{'X-BB-Client':'163'}});if(!r.ok)return;const j=await r.json();if(account!==j.user?.id)seconds=0;account=j.user?.id||null;csrf=j.csrf||'';showAdmin(j.admin===true);}catch{}finally{checking=false;}}
settings?.addEventListener('click',()=>{showAdmin(false);session();});
for(const event of ['pointerdown','keydown','touchstart'])window.addEventListener(event,()=>{lastInput=performance.now();},{passive:true});
function health(){
 if(typeof cloud==='undefined'||cloud.booting||cloud.ownerId!==account)return {};
 const n=cloud.journal.length;
 const status=cloud.storageFailure?'storage':cloudExternal?'tab':cloud.conflict?'conflict':cloud.errorCode==='rate_limit'?'limited':cloud.errorCode==='client_save_validation'?'version':cloud.syncing?'syncing':n||cloud.request?'pending':'clear';
 return {'X-BB-Health':'185,'+status+','+n+','+Math.min(525600,Math.max(0,Math.floor((Date.now()-(cloud.journal[0]?.at||Date.now()))/60000)))};
}
async function flush(){if(sending||seconds===0&&performance.now()-lastInput>=90000)return;const sample=Math.min(45,seconds);seconds=0;if(!account||!csrf||!navigator.onLine)return;sending=true;try{const r=await request('/api/?action=activity-heartbeat',{method:'POST',credentials:'same-origin',cache:'no-store',keepalive:true,headers:{...health(),'Content-Type':'application/json','X-CSRF-Token':csrf,'X-BB-Client':'163'},body:JSON.stringify({seconds:sample,ownerId:account})});if(!r.ok){account=null;showAdmin(false);await session();}}catch{}finally{sending=false;}}
setInterval(()=>{const now=performance.now(),dt=(now-lastTick)/1000;lastTick=now;if(account&&!document.hidden&&now-lastInput<90000&&dt>0&&dt<=10)seconds+=dt;},5000);
setInterval(()=>{if(!document.hidden){if(account)flush();else session();}},30000);
document.addEventListener('visibilitychange',()=>{if(document.hidden)flush();else{lastTick=performance.now();lastInput=lastTick;}});window.addEventListener('pagehide',flush);window.addEventListener('pageshow',()=>{lastTick=performance.now();session();});session().then(()=>{if(account)flush();});
})();
