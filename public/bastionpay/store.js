const notice=document.querySelector('[data-version]');
document.querySelector('#print')?.addEventListener('click',()=>window.print());
if(notice){
 let attempts=0;
 async function poll(){
   try {
     const r=await fetch('?version=1',{cache:'no-store'});
     if(r.ok && await r.text()!==notice.dataset.version){location.reload();return;}
   }catch{}
   if(++attempts<90)setTimeout(poll,5000);
   else notice.textContent='Refresh to check for a signed payment notification.';
 }
 setTimeout(poll,4000);
}
window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()});
