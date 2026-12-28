// Data Diving. Only the derived scan code enters the normal discovery queue.
(() => {
 const dialog=document.createElement('dialog');
 dialog.id='data-dive';
 dialog.setAttribute('aria-labelledby','dive-title');
 dialog.innerHTML=`<div class="dialog-top"><h2 id="dive-title">Data Diving</h2><button class="icon-button" aria-label="Close Data Diving">×</button></div>
 <button class="secondary" id="dive-zone">
 <svg viewBox="0 0 24 20" width="84" height="70" aria-hidden="true" shape-rendering="crispEdges">
 <path fill="currentColor" d="M1 2h8v2h13v4h2v2h-1v4h-1v4H1z"/>
 <path fill="var(--ui-accent)" d="M2 3h6v2h13v3H4v4H3v4H2z"/>
 <path fill="var(--ui-panel)" d="M5 9h17v2h-1v4h-1v2H4v-4h1z"/>
 <path fill="currentColor" d="M9 11h2v2H9zm6 0h2v2h-2zm-4 3h4v1h-4z"/>
 <path fill="var(--ui-accent)" d="M16 0h1v1h1v1h-1v1h-1V2h-1V1h1z"/>
 </svg><strong>Choose a file</strong><span>or drop one here</span></button>
 <input type="file" hidden><p role="status" aria-live="polite"></p>
 <small>Files stay on your device. Only a scan code syncs with your game.</small>`;
 document.body.append(dialog);
 const input=dialog.querySelector('input'),zone=dialog.querySelector('#dive-zone'),status=dialog.querySelector('p');
 let epoch=0;
 const idle='One discovery per file each day.';
 function open(){
  if(dialog.open)return true;
  if(!document.querySelector('#open-dive')||document.querySelector('dialog[open]')||!cloudCanAct())return false;
  status.textContent=idle;zone.disabled=false;dialog.showModal();return true;
 }
 dialog.querySelector('.icon-button').onclick=()=>dialog.close();
 dialog.onclose=()=>{epoch++;input.value='';zone.disabled=false};
 zone.onclick=()=>input.click();
 input.onchange=()=>{const file=input.files[0];input.value='';if(file)dive(file)};
 document.addEventListener('click',e=>{if(e.target.closest('#open-dive'))open()});
 function dragging(e){return e.dataTransfer?.types.includes('Files')&&(dialog.open||document.querySelector('#open-dive'))}
 document.addEventListener('dragover',e=>{
  if(!dragging(e))return;
  e.preventDefault();
  if(!document.querySelector('dialog[open]')||dialog.open){
   e.dataTransfer.dropEffect='copy';
   document.body.classList.add('dive-hover');
  }
 });
 function reset(){document.body.classList.remove('dive-hover')}
 document.addEventListener('dragleave',e=>{if(!e.relatedTarget)reset()});
 document.addEventListener('drop',e=>{
  reset();if(!dragging(e))return;
  e.preventDefault();
  if(!open()||zone.disabled)return;
  const {files,items}=e.dataTransfer;
  if(files.length!==1||items?.[0]?.webkitGetAsEntry?.()?.isDirectory){status.textContent='Drop one file at a time.';return}
  dive(files[0]);
 });
 async function fingerprint(file,owner){
  const n=65536,size=file.size;
  const header=new TextEncoder().encode('BitPals dive 1:'+owner+':'+size+':');
  const samples=new Uint8Array(header.length+Math.min(size,n*3));samples.set(header);
  const offsets=size<=3*n?[0]:[0,Math.floor((size-n)/2),size-n];
  let pos=header.length;
  for(const offset of offsets){
   const length=offsets.length===1?size:n;
   const chunk=await file.slice(offset,offset+length).arrayBuffer();
   if(chunk.byteLength!==length)throw Error();
   samples.set(new Uint8Array(chunk),pos);pos+=length;
  }
  const digest=await crypto.subtle.digest('SHA-256',samples);
  return 'dive1-'+Array.from(new Uint8Array(digest,0,16),x=>x.toString(16).padStart(2,'0')).join('');
 }
 async function dive(file){
  if(zone.disabled)return;
  if(!file.size){status.textContent='Choose a file that isn’t empty.';return}
  const ticket=++epoch,owner=cloud.ownerId||'local';
  zone.disabled=true;status.textContent='Searching for BitPals…';
  try{
   const [code]=await Promise.all([fingerprint(file,owner),new Promise(resolve=>setTimeout(resolve,620))]);
   if(ticket!==epoch||!dialog.open)return;
   if(owner!==(cloud.ownerId||'local')){dialog.close();return}
   const day=Math.floor(Math.max(Date.now(),cloud.lastAt||0)/86400000);
   if(day<=state.scanDay){
    if(state.scans.includes(scanKey(code))){status.textContent='Already explored today. Try another file.';return}
    if(state.scans.length>=4096){status.textContent='Daily scan limit reached. Come back tomorrow.';return}
   }
   dialog.close();
   processDiscovery(code,open);
  }catch(error){
   if(!dialog.open)throw error;
   if(ticket===epoch)status.textContent='Couldn’t read this file. Try another one.';
  }finally{if(ticket===epoch)zone.disabled=false}
 }
})();
