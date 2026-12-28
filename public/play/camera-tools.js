'use strict';
// Shared by discovery and invite scanners. Frames stay on the device.
const PocketCamera={
 capabilities(track){try{return track.getCapabilities?.()||{};}catch{return {};}},
 settings(track){try{return track.getSettings?.()||{};}catch{return {};}},
 preferred(facing){try{return localStorage.getItem('byte-buddy-camera-'+facing)||'';}catch{return '';}},
 remember(facing,device){try{if(device)localStorage.setItem('byte-buddy-camera-'+facing,device);else localStorage.removeItem('byte-buddy-camera-'+facing);}catch{}},
 captureTimeout:12000,previewTimeout:8000,_pending:null,
 standalone(){return navigator.standalone===true||window.matchMedia?.('(display-mode: standalone)').matches===true;},
 appleTouch(){return /iPhone|iPad|iPod/i.test(navigator.userAgent)||navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1;},
 stop(stream){try{stream?.getTracks().forEach(t=>{if(t.readyState!=='ended')t.stop();});}catch{}},
 live(stream){try{return !!stream?.getVideoTracks().some(t=>t.readyState!=='ended');}catch{return false;}},
 buttons(ids,busy){for(const id of ids){const b=document.getElementById(id);if(b)b.disabled=busy;}},
 detach(video){if(!video)return;this.stop(video.srcObject);try{video.pause();video.srcObject=null;video.removeAttribute('src');video.load();}catch{}},
 request(constraints,{signal,timeout=this.captureTimeout}={}){
  if(signal?.aborted)return Promise.reject(new DOMException('Camera start cancelled','AbortError'));
  const key=JSON.stringify(constraints);let node=this._pending;
  if(node&&!node.settled&&node.key!==key)return Promise.reject(new DOMException('An earlier camera request is still finishing','CameraBusyError'));
  if(!node||node.settled){node={key,waiters:new Set(),started:false,settled:false};this._pending=node;}
  const result=new Promise((resolve,reject)=>{const waiter={done:false,timer:null,finish:null};const abort=()=>waiter.finish(false,new DOMException('Camera start cancelled','AbortError'));waiter.finish=(ok,value)=>{if(waiter.done)return;waiter.done=true;clearTimeout(waiter.timer);signal?.removeEventListener('abort',abort);node.waiters.delete(waiter);ok?resolve(value):reject(value);};node.waiters.add(waiter);signal?.addEventListener('abort',abort,{once:true});waiter.timer=setTimeout(()=>{const e=new DOMException('Camera did not respond','CameraTimeoutError');e.phase='capture';waiter.finish(false,e);},timeout);});
  if(!node.started){node.started=true;const deliver=(ok,value)=>{node.settled=true;if(this._pending===node)this._pending=null;const waiters=[...node.waiters].filter(w=>!w.done),latest=waiters.pop();for(const w of waiters)w.finish(false,new DOMException('A newer camera start replaced this one','AbortError'));if(latest)latest.finish(ok,value);else if(ok)this.stop(value);};try{Promise.resolve(navigator.mediaDevices.getUserMedia(constraints)).then(s=>deliver(true,s),e=>deliver(false,e));}catch(e){deliver(false,e);}}
  return result;
 },
 async acquire(facing,device='',{signal}={}){
  const preferred=device||(this.appleTouch()?'':this.preferred(facing)),sizes=this.appleTouch()?[{width:{ideal:1280},height:{ideal:720}},{}]:[{width:{ideal:1920},height:{ideal:1080}},{width:{ideal:1280},height:{ideal:720}},{}];let last;
  for(const selected of preferred?[preferred,'']:[''])for(const size of sizes){if(signal?.aborted)throw new DOMException('Camera start cancelled','AbortError');const video={...size,...(selected?{deviceId:{exact:selected}}:{facingMode:{ideal:facing}})};try{const stream=await this.request({video,audio:false},{signal});if(signal?.aborted){this.stop(stream);throw new DOMException('Camera start cancelled','AbortError');}const track=stream.getVideoTracks()[0];if(!track||track.readyState==='ended'){this.stop(stream);throw new DOMException('Camera is unavailable','NotReadableError');}if(selected)this.remember(facing,this.settings(track).deviceId||selected);return stream;}catch(e){last=e;if(signal?.aborted||!['OverconstrainedError','NotFoundError','NotReadableError','AbortError'].includes(e.name))throw e;if(selected&&(e.name==='NotFoundError'||e.constraint==='deviceId')){if(this.preferred(facing)===selected)this.remember(facing,'');break;}}}
  throw last||new DOMException('No compatible camera found','NotFoundError');
 },
 async startVideo(video,stream,{signal,status=()=>{}}={}){
  if(signal?.aborted){this.stop(stream);throw new DOMException('Camera start cancelled','AbortError');}
  video.muted=true;video.defaultMuted=true;video.autoplay=true;video.playsInline=true;video.setAttribute('muted','');video.setAttribute('playsinline','');video.setAttribute('webkit-playsinline','');video.parentElement.classList.add('camera-preview-host');status('Starting camera preview…');
  return new Promise((resolve,reject)=>{let done=false,timer=null,poll=null,tap=null,manual=false;const track=stream.getVideoTracks()[0];const cleanup=()=>{clearTimeout(timer);clearInterval(poll);tap?.remove();signal?.removeEventListener('abort',abort);for(const event of ['loadedmetadata','loadeddata','canplay','playing'])video.removeEventListener(event,ready);video.removeEventListener('error',failed);track?.removeEventListener?.('ended',ended);};const finish=(ok,value)=>{if(done)return;done=true;cleanup();if(!ok){this.stop(stream);try{video.pause();if(video.srcObject===stream)video.srcObject=null;}catch{}}ok?resolve(stream):reject(value);};const abort=()=>finish(false,new DOMException('Camera start cancelled','AbortError'));const ended=()=>finish(false,new DOMException('Camera was stopped','NotReadableError'));const failed=()=>finish(false,new DOMException('Camera preview failed','NotReadableError'));const ready=()=>{if(done)return;if(track?.readyState==='ended'){ended();return;}if(video.readyState>=2&&video.videoWidth>0&&video.videoHeight>0&&!video.paused&&!track?.muted)finish(true,stream);};const showTap=()=>{if(done||tap)return;clearTimeout(timer);status('Camera access is allowed. Tap Start camera to activate the preview.');tap=document.createElement('button');tap.type='button';tap.className='camera-start-playback';tap.textContent='Start camera';tap.setAttribute('aria-label','Start camera preview');tap.onclick=()=>{manual=true;tap.remove();tap=null;status('Starting camera preview…');play();};video.parentElement.append(tap);};const expire=()=>{if(manual){const e=new DOMException('Camera preview did not start','CameraTimeoutError');e.phase='preview';finish(false,e);}else showTap();};const play=()=>{if(done)return;clearTimeout(timer);timer=setTimeout(expire,this.previewTimeout);try{const promise=video.play();Promise.resolve(promise).then(ready,e=>{if(done)return;if(e.name==='NotAllowedError'&&!manual)showTap();else{e.phase='preview';finish(false,e);}});}catch(e){if(e.name==='NotAllowedError'&&!manual)showTap();else finish(false,e);}ready();};
   signal?.addEventListener('abort',abort,{once:true});for(const event of ['loadedmetadata','loadeddata','canplay','playing'])video.addEventListener(event,ready);video.addEventListener('error',failed);track?.addEventListener?.('ended',ended,{once:true});poll=setInterval(ready,100);try{video.srcObject=stream;play();}catch(e){finish(false,e);}
  });
 },
 errorMessage(e){if(e.name==='CameraTimeoutError')return e.phase==='preview'?'Camera preview did not start. Close and reopen BitPals, or choose a photo.':'Camera did not respond. Close and reopen BitPals, or choose a photo.';if(e.name==='CameraBusyError')return 'An earlier camera request is still opening. Retry shortly, or choose a photo.';if(e.name==='NotAllowedError')return e.phase==='preview'?'Camera preview was blocked. Tap Retry, or choose a photo.':'Allow camera access in Safari settings, or choose a photo.';if(e.name==='NotFoundError')return 'No camera found. Choose a photo instead.';if(this.appleTouch()&&this.standalone()&&['NotReadableError','CameraTimeoutError'].includes(e.name))return 'Live camera unavailable in this iPhone app. Tap Take photo to scan a code, or use BitPals in Safari.';if(e.name==='NotReadableError')return 'Camera is busy or unavailable. Close other camera apps, then Retry or choose a photo.';return 'Camera could not start. Retry or choose a photo.';},
 attach(video,track,status,restart){
  let alive=true,chain=Promise.resolve(),desired={};const caps=this.capabilities(track),settings=this.settings(track);
  const panel=document.createElement('div');panel.className='camera-tools';video.parentElement.after(panel);
  const apply=options=>{chain=chain.catch(()=>{}).then(async()=>{if(!alive||track.readyState==='ended')return false;try{const next={...desired,...options};await track.applyConstraints({advanced:[next]});desired=next;return alive;}catch{return false;}});return chain;};
  function range(label,cap,value,change){const row=document.createElement('label');row.className='camera-range';const title=document.createElement('span'),input=document.createElement('input'),out=document.createElement('output');title.textContent=label;input.type='range';input.min=cap.min;input.max=cap.max;input.step=cap.step||Math.max(.01,(cap.max-cap.min)/100);input.value=value;input.setAttribute('aria-label',label);out.textContent=Number(value).toFixed(1);input.oninput=()=>{out.textContent=Number(input.value).toFixed(1);};input.onchange=()=>change(Number(input.value));row.append(title,input,out);panel.append(row);return input;}
  const bar=document.createElement('div');bar.className='camera-tool-buttons';panel.append(bar);
  const button=(text,fn)=>{const b=document.createElement('button');b.type='button';b.className='secondary';b.textContent=text;b.onclick=fn;bar.append(b);return b;};
  if(caps.torch){let lit=false;button('☀ Light',async e=>{const target=e.currentTarget,next=!lit;if(await apply({torch:next})){lit=next;target.textContent=lit?'☀ Light off':'☀ Light';}else status('Light unavailable on this camera.');});}
  if(caps.zoom?.max>caps.zoom?.min){const max=Math.max(caps.zoom.min,Math.min(caps.zoom.max,Math.max(4,settings.zoom||0)));if(max>caps.zoom.min)range('Zoom',{...caps.zoom,max},Math.min(settings.zoom||caps.zoom.min,max),async zoom=>{if(!await apply({zoom}))status('Zoom unavailable on this camera.');});}
  Promise.resolve().then(()=>navigator.mediaDevices.enumerateDevices?.()||[]).then(devices=>{if(!alive)return;const cameras=devices.filter(d=>d.kind==='videoinput'&&d.deviceId);if(cameras.length<2)return;const select=document.createElement('select');select.setAttribute('aria-label','Camera lens');for(const [i,c]of cameras.entries()){const o=document.createElement('option');o.value=c.deviceId;o.textContent=c.label||'Camera '+(i+1);select.append(o);}select.value=settings.deviceId||cameras[0].deviceId;select.onchange=()=>restart(select.value);panel.prepend(select);}).catch(()=>{});
  return {stop(){alive=false;panel.remove();}};
 }
};

// Use the native image-capture route without opening a second live camera stream.
window.addEventListener('load',()=>{
 if(!PocketCamera.appleTouch())return;
 for(const [buttonId,inputId]of [['scan-photo-button','scan-photo'],['invite-photo-button','invite-qr-photo'],['local-photo-button','local-photo']]){
  const photo=document.getElementById(buttonId),input=document.getElementById(inputId);if(!photo||!input)continue;
  let native=false;const take=document.createElement('button');take.type='button';take.className=photo.className;take.textContent='Take photo';take.dataset.nativeCamera='true';
  photo.addEventListener('click',()=>{if(native)input.setAttribute('capture','environment');else input.removeAttribute('capture');},true);
  take.onclick=()=>{native=true;try{photo.click();}finally{native=false;}};
  photo.before(take);
 }
});
