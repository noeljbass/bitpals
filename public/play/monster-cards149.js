'use strict';
const MonsterCards149=(()=>{
 let dialog=null,generation=0,file=null,url='',capturedOwner='',petId='',info=null,withStats=false;
 const assets=new Map(),owner=()=>typeof cloud!=='undefined'&&cloud.mode==='verified'?cloud.ownerId||'':'';
 const image=src=>new Promise((resolve,reject)=>{const img=new Image();img.onload=()=>resolve(img);img.onerror=()=>reject(Error('Could not load card artwork. Connect and try again.'));img.src=src;});
 const dataURL=blob=>new Promise((resolve,reject)=>{const r=new FileReader();r.onload=()=>resolve(r.result);r.onerror=reject;r.readAsDataURL(blob);});
 async function asset(src){if(!assets.has(src))assets.set(src,image(src).catch(e=>{assets.delete(src);throw e;}));return assets.get(src);}
 async function sprite(p,pose="idle"){let source=spriteSVG(p.species,p.evolutionSeen,p.color,pose,p.hat,p.instanceId,Wearables.forPet(p.instanceId));if(!/^<svg[^>]*\sxmlns=/.test(source))source=source.replace('<svg ','<svg xmlns="http://www.w3.org/2000/svg" ');const doc=new DOMParser().parseFromString(source,'image/svg+xml');if(doc.querySelector('parsererror'))throw Error('This monster graphic could not be prepared.');for(const el of doc.querySelectorAll('image')){const src=el.getAttribute('href');if(src&&!src.startsWith('data:')){const r=await fetch(src);if(!r.ok)throw Error('Connect once to load this accessory.');el.setAttribute('href',await dataURL(await r.blob()));}}const style=doc.createElementNS('http://www.w3.org/2000/svg','style');style.textContent='*{animation:none!important}.gold-glint126,.prism-glint127{opacity:.8!important}';doc.documentElement.setAttribute('width',312);doc.documentElement.setAttribute('height',312);doc.documentElement.append(style);return image('data:image/svg+xml;charset=utf-8,'+encodeURIComponent(new XMLSerializer().serializeToString(doc)));}
 function text(ctx,value,x,y,size=36,color='#f7efd5',align='center',max=940){ctx.textAlign=align;ctx.textBaseline='middle';ctx.fillStyle=color;do{ctx.font='bold '+size+'px monospace';if(ctx.measureText(value).width<=max)break;size--;}while(size>18);ctx.fillText(value,x,y);}
 function classic(ctx,x,y,w,h){ctx.fillStyle='#b8d39b';ctx.fillRect(x,y,w,h);ctx.fillStyle='#d9e6b4';for(const [a,b] of [[.12,.16],[.7,.22],[.4,.09]]){ctx.fillRect(x+w*a,y+h*b,w*.17,h*.04);ctx.fillRect(x+w*(a+.03),y+h*(b-.03),w*.11,h*.04);}ctx.fillStyle='#89b66e';ctx.fillRect(x,y+h*.76,w,h*.24);ctx.fillStyle='#6f9c5b';for(let i=0;i<38;i++){const px=x+((i*73)%w),py=y+h*.8+((i*31)%(h*.18));ctx.fillRect(px,py,6,12);ctx.fillRect(px-6,py+6,18,5);}ctx.fillStyle='#a5c57f';ctx.fillRect(x+w*.29,y+h*.87,w*.42,h*.06);}
 function qrSVG(link){const svg=new ZXingBrowser.BrowserQRCodeSvgWriter().write(link,400,400),bg=document.createElementNS('http://www.w3.org/2000/svg','rect');bg.setAttribute('width','400');bg.setAttribute('height','400');bg.setAttribute('fill','#fff');svg.insertBefore(bg,svg.firstChild);svg.setAttribute('viewBox','0 0 400 400');svg.setAttribute('xmlns','http://www.w3.org/2000/svg');return 'data:image/svg+xml;charset=utf-8,'+encodeURIComponent(new XMLSerializer().serializeToString(svg));}
 async function render(p,scene,meta,stats){const c=document.createElement('canvas');c.width=1080;c.height=1560;const ctx=c.getContext('2d');ctx.imageSmoothingEnabled=false;const titles=meta.champions?.[p.instanceId]||{},cup=titles.cupWins>0,ball=titles.bitballWins>0;const gradient=ctx.createLinearGradient(0,0,940,1560);
 gradient.addColorStop(0,'#382276');gradient.addColorStop(.42,'#172044');gradient.addColorStop(.77,'#162742');gradient.addColorStop(1,'#07545d');
 ctx.fillStyle=gradient;ctx.fillRect(0,0,1080,1560);
 for(const [x,y,size] of [[98,96,8],[160,189,5],[952,123,9],[886,234,5],[105,242,4],[940,866,6],[135,913,8],[993,1446,5],[524,1175,6]]){
  ctx.fillStyle='#88f5df';ctx.fillRect(x-size*2,y,size*5,size);ctx.fillRect(x,y-size*2,size,size*5);ctx.fillStyle='#fff';ctx.fillRect(x,y,size,size);
 }
 let border='#8bcab5';if(cup&&ball){border=ctx.createLinearGradient(0,0,1080,1440);border.addColorStop(0,'#ffe17b');border.addColorStop(.5,'#f4bd60');border.addColorStop(1,'#62e4e7');}else if(cup)border='#f5ce65';else if(ball)border='#65e1e6';ctx.strokeStyle=border;ctx.lineWidth=18;ctx.strokeRect(17,17,1046,1526);ctx.strokeStyle='#a69bdb';ctx.lineWidth=4;ctx.strokeRect(36,36,1008,1488);
 const [logo,pet,qr]=await Promise.all([asset('/assets/bitpals-logo-v57.png'),sprite(p),image(qrSVG(meta.url))]);ctx.drawImage(logo,255,48,570,190);const label=cup&&ball?'CUP + LEGACY CHAMPION':cup?'CUP CHAMPION'+(titles.cupWins>1?' ×'+titles.cupWins:''):ball?'LEGACY CHAMPION'+(titles.bitballWins>1?' ×'+titles.bitballWins:''):'MEET MY BITPAL';text(ctx,label,540,267,30,cup?'#ffe17b':ball?'#73edf0':'#b8d9c8');
 const [x,y,w,h]=[58,308,964,512];if(scene){const bg=await asset(scene.src+'?v=84');ctx.drawImage(bg,...scene.crop,x,y,w,h);}else classic(ctx,x,y,w,h);ctx.strokeStyle=border;ctx.lineWidth=6;ctx.strokeRect(x,y,w,h);ctx.fillStyle='#10282d35';ctx.beginPath();ctx.ellipse(540,760,188,24,0,0,Math.PI*2);ctx.fill();ctx.drawImage(pet,316,342,448,448);
 const name=monsterById(p.species).names[p.evolutionSeen],element=Elements.signature({species:p.species,stage:p.evolutionSeen})?.element||'';text(ctx,name,540,872,52);text(ctx,'LEVEL '+petLevel(p,state)+'  ·  '+element.toUpperCase(),540,930,29,'#a9d6c5');
 if(stats){const s=combatStats(p,state);[['HP',s.hp],['ATK',s.attack],['DEF',s.defense],['FOCUS',s.discipline+'%']].forEach(([label,value],i)=>{const left=64+i*240;ctx.fillStyle='#1c3b3f';ctx.fillRect(left,974,228,108);text(ctx,String(value),left+114,1010,38);text(ctx,label,left+114,1055,23,'#a9d6c5');});}else{ctx.fillStyle='#74bdb3';for(const xx of [475,530,585]){ctx.fillRect(xx,1005,20,20);ctx.fillRect(xx+5,1000,10,30);}text(ctx,Skins.label(p.color).replace(/ · .*/,''),540,1060,26,'#a9d6c5');}
 ctx.fillStyle='#10162e';ctx.fillRect(56,1100,968,400);
 ctx.fillStyle='#fff';ctx.fillRect(64,1100,400,400);ctx.drawImage(qr,64,1100,400,400);
 text(ctx,'SCAN TO JOIN',746,1210,52,'#8ffce4');
 text(ctx,'Find your first',746,1297,38);
 text(ctx,'BitPal',746,1344,38);
 text(ctx,'bitpals.net',746,1440,34,'#c7b6ff');return c;}
 function ready(){return owner()===capturedOwner&&!!state.roster.find(p=>p.instanceId===petId);}
 function note(s){dialog.querySelector('[role="status"]').textContent=s;}
 function clear(){file=null;if(url)URL.revokeObjectURL(url);url='';}
 async function draw(){const stamp=++generation,p=state.roster.find(p=>p.instanceId===petId);clear();dialog.querySelector('img').hidden=true;dialog.querySelectorAll('[data-export]').forEach(b=>b.disabled=true);if(!p||!ready())return note('Open a card from your current collection.');note('Making your card…');try{const snapshot=structuredClone(p),c=await render(snapshot,HabitatScenes.selected(),info,withStats),blob=await new Promise((resolve,reject)=>c.toBlob(b=>b?resolve(b):reject(Error('Could not prepare the image.')),'image/png'));if(stamp!==generation||!dialog.open||!ready())return;file=new File([blob],'bitpals-'+snapshot.species+'-card.png',{type:'image/png'});url=URL.createObjectURL(blob);const preview=dialog.querySelector('img');preview.alt=monsterById(snapshot.species).names[snapshot.evolutionSeen]+' BitPal card with referral QR code';preview.src=url;preview.hidden=false;dialog.querySelectorAll('[data-export]').forEach(b=>b.disabled=false);note('');}catch(e){if(stamp===generation)note(e.message||'Could not make this card. Please try again.');}}
 function download(){if(!file||!ready())return note('Reopen this card from your current account.');const a=document.createElement('a');a.href=url;a.download=file.name;document.body.append(a);a.click();a.remove();note('Image saved. You can share it from your photos or files.');}
 async function share(){if(!file||!ready())return note('Reopen this card from your current account.');if(!navigator.share||navigator.canShare&&!navigator.canShare({files:[file]})){download();return;}try{await navigator.share({files:[file],title:'Meet my BitPal',text:'Meet my BitPal! #bitpals'});note('');}catch(e){if(e.name!=='AbortError')note('Use Save image, then share it from your photos or files.');}}
 async function open(id,card=false){if(dialog?.open)dialog.close();petId=id;capturedOwner=owner();info=null;if(!card&&capturedOwner&&ready())return habitat();if(!dialog){dialog=document.createElement('dialog');dialog.id='monster-card-dialog';dialog.setAttribute('aria-labelledby','monster-card-title');document.body.append(dialog);dialog.addEventListener('close',()=>{generation++;clear();});}dialog.innerHTML='<div class="dialog-top"><h2 id="monster-card-title">Share card</h2><button class="icon-button" aria-label="Close card">×</button></div><button class="primary wide" data-habitat disabled>Share habitat &amp; GIF</button><div class="monster-card-preview"><img alt="Your shareable BitPal card" hidden></div><label class="monster-card-stats"><input type="checkbox"> Show stats</label><div class="monster-card-actions"><button class="primary" data-export disabled>Share</button><button class="secondary" data-export disabled>Save image</button></div><p role="status" aria-live="polite">Loading your referral…</p>';dialog.querySelector('.icon-button').onclick=()=>dialog.close();dialog.querySelectorAll('[data-export]')[0].onclick=share;dialog.querySelectorAll('[data-export]')[1].onclick=download;withStats=localStorage.getItem('bitpals-card-stats149:'+capturedOwner)==='1';dialog.querySelector('input').checked=withStats;dialog.querySelector('input').onchange=e=>{withStats=e.target.checked;localStorage.setItem('bitpals-card-stats149:'+capturedOwner,withStats?'1':'0');if(info)draw();};dialog.showModal();const stamp=++generation;if(!capturedOwner){note('Sign in to add your referral QR code.');const a=document.createElement('a');a.href='/account/?mode=login';a.className='secondary wide';a.textContent='Sign in';dialog.append(a);return;}try{const key='bitpals-card-info149:'+capturedOwner;let result;try{if(!navigator.onLine)throw Error('offline');result=(await cloudAPI('share-card-info')).info;localStorage.setItem(key,JSON.stringify(result));}catch(e){try{result=JSON.parse(localStorage.getItem(key)||'null');}catch{}if(!result)throw Error('Connect once to load your referral QR code.');}if(stamp!==generation||!dialog.open||!ready())return;if(result.ownerId!==capturedOwner||!result.url)throw Error('Sign in again to load your referral.');info=result;const visit=dialog.querySelector('[data-habitat]');visit.disabled=false;visit.onclick=()=>{dialog.close();habitat()};await draw();}catch(e){if(stamp===generation)note(e.message||'Could not prepare this card.');}}
function frame236(i,art,c){
let g=c.getContext('2d');g.imageSmoothingEnabled=false;
const box=(x,y,w,h,color)=>{g.fillStyle=color;g.fillRect(Math.round(x),Math.round(y),w,h)},ink='#101634',white='#fffbea',gold='#ffcf3f';
g.drawImage(art.BEACH,0,0,342,228,0,0,720,480);
g.imageSmoothingEnabled=true;g.drawImage(art.LOGO,2,7,292,97);g.imageSmoothingEnabled=false;
let phase=i/60*Math.PI*2,x=472+Math.round(24*Math.sin(phase)),jump=Math.round(50*Math.max(0,Math.sin((i-35)*Math.PI/11))*(i>=35&&i<=46)),y=292-jump+Math.round(5*Math.cos(phase*3));
box(x-91,409,182,12,'#89432862');box(x-74,404,148,5,'#89432862');box(x-74,421,148,4,'#89432862');
g.drawImage(i>=30&&i<37?art.EAT:art.IDLE,x-156,y-156,312,312);
function panel(x,y,w,h,r,col){box(x+r,y,w-2*r,h,col);box(x,y+r,w,h-2*r,col);box(x+r/2,y+r/2,w-r,h-r,col)}
let t=131+Math.round(Math.sin(phase*2)*6);
panel(32,t+8,264,192,20,ink);panel(32,t,264,192,20,ink);panel(39,t+7,250,178,16,white);
for(let j=0;j<4;j++)box(285+j*10,t+106+j*8,24,48-j*8,ink);for(let j=0;j<4;j++)box(280+j*10,t+113+j*8,22,34-j*8,white)
const letters={F:'11111/10000/11110/10000/10000',E:'11111/10000/11110/10000/11111',D:'11110/10001/10001/10001/11110',M:'10001/11011/10101/10001/10001','!':'1/1/1/0/1'};
function title(text,x,y,s,col){
for(let [dx,dy,color]of [[0,5,ink],[0,0,col]]){let a=x;for(let ch of text){let rows=letters[ch].split('/');rows.forEach((r,v)=>[...r].forEach((v1,u)=>{if(v1==='1')box(a+u*s+dx,y+v*s+dy,s,s,color)}));a+=(rows[0].length+1)*s}}
}
title('FEED',61,t+29,9,ink);title('ME!',77,t+95,13,'#f44851');
let f=Math.min(1,Math.max(0,(i-16)/15)),w=Math.round(92*(1-f*.65));
if(i<31||i>49){let a=i>49?(i-49)/10:1;g.globalAlpha=a;g.drawImage(art.FOODA,Math.round(385+(x-385)*f-w/2),Math.round(90+220*f-78*Math.sin(f*Math.PI)+6*Math.sin(phase*3)-w/2),w,w);g.globalAlpha=1}
function sprite(rows,x,y,size,col){for(let outline of [true,false])rows.forEach((r,v)=>[...r].forEach((p,u)=>{if(p==='1'){let d=outline?3:0;box(x+size*u-d,y+size*v-d,size+2*d,size+2*d,outline?ink:col)}}))}
for(let [j,[u,v]]of [[300,45],[634,150],[604,350],[352,380],[109,371]].entries()){let z=(i+j*12)%30;sprite(['00100','00100','11111','00100','00100'],u,v,z<9?6:3,z<9?white:gold)}
if(i>=31&&i<=50){for(let j=0;j<3;j++)sprite(['0110110','1111111','1111111','0111110','0011100','0001000'],375+j*86,146-(i-31)*4-(j===1?34:0),j===1?8:5,'#ff3868')}
return c
}


async function habitat(){
 const id=petId,who=capturedOwner,p=structuredClone(state.roster.find(o=>o.instanceId===id));
 if(!p||!ready())return;
 const d=document.createElement('dialog');
 d.style.cssText='width:min(440px,95vw);max-height:94dvh;overflow:auto;padding:14px;background:var(--ui-panel,#edf2db);color:var(--ui-ink,#253a32);border:2px solid;border-radius:12px';
 d.innerHTML='<div class="dialog-top"><h2>Share BitPal</h2><button class="icon-button" aria-label="Close">×</button></div><div class="monster-card-preview"><img hidden alt="Feed my BitPal"></div><p role="status">Preparing GIF…</p><p>Anyone with the link can feed your BitPal and use your referral.</p><button class="primary wide" disabled>Publish habitat</button><section hidden><a target="_blank" rel="noopener" style="color:inherit;display:block;margin:10px 0">Visit habitat ↗</a><div class="monster-card-actions"><button class="primary" style="grid-column:1/-1" disabled>Copy post</button><button class="secondary">Copy link</button><button class="secondary" disabled>Save GIF</button><button class="secondary" style="grid-column:1/-1">Stop sharing</button></div></section><p aria-live="polite"></p>';
 const cardBtn=document.createElement('button');cardBtn.className='secondary wide';cardBtn.textContent='Image card & QR code';cardBtn.onclick=()=>{d.close();open(id,true)};
 d.append(cardBtn);document.body.append(d);d.showModal();
 const [close,publish,send,copy,save,stop]=d.querySelectorAll('button'),msg=d.querySelector('p[aria-live]'),status=d.querySelector('[role=status]'),preview=d.querySelector('img'),link=d.querySelector('a');
 const section=send.closest('section'),extra=document.createElement('details');
 extra.innerHTML='<summary style="cursor:pointer;padding:12px 0">More options</summary>';
 extra.append(link,copy.parentNode);
 section.prepend(send);send.classList.add('wide');
 section.append(extra);
 d.querySelector('p[role=status]').style.fontSize='13px';
 msg.style.fontSize='13px';
 msg.style.overflowWrap='anywhere';
 const valid=()=>d.open&&who===owner()&&petId===id&&ready();
 let media,src;
 close.onclick=()=>d.close();d.onclose=()=>{if(src)URL.revokeObjectURL(src);d.remove()};
 async function manage(op){
   if(!valid())return d.close();
   d.querySelector('textarea')?.remove();publish.disabled=stop.disabled=true;msg.textContent='Connecting…';
   try{
     const data=await cloudAPI('habitat-share',{op,petId:id});
     if(!valid())return d.close();
     publish.hidden=!!data.url;publish.style.display=data.url?'none':'';
     d.querySelector('section').hidden=!data.url;
     link.href=data.url;extra.open=false;status.nextElementSibling.hidden=!!data.url;
     msg.textContent=data.url?data.feeds+' snacks shared · '+data.pats+' pets':op==='stop'?'Link disabled. A new share will use a different link.':'';
     publish.disabled=stop.disabled=false;
   }catch(e){msg.textContent=e.message;publish.disabled=stop.disabled=false}
 }
 publish.onclick=()=>manage('publish');stop.onclick=()=>{if(confirm('Disable this public habitat link?'))manage('stop')};
 copy.onclick=async()=>{if(!valid())return d.close();try{await navigator.clipboard.writeText(link.href);msg.textContent='Link copied. Paste it beside your GIF.'}catch{prompt('Copy your link',link.href)}};
 save.onclick=()=>{if(!valid())return d.close();const a=document.createElement('a');a.download=media.name;a.href=src;a.click();msg.textContent='Copy the link to include with your GIF.'};
 send.onclick=async()=>{
   if(!valid())return d.close();
   const habitatURL=link.href,token=new URL(habitatURL).searchParams.get('id');
   const gifURL=new URL('/pet/feed-'+token+'.gif',habitatURL).href;
   const name=monsterById(p.species).names[p.evolutionSeen];
   const post='🍪 Feed my BitPal, '+name+'!\n\n'+gifURL+'\n\nStop by for snacks and pets, or get your own BitPal 👇\n'+habitatURL+'\n\n#bitpals';
   send.disabled=stop.disabled=true;
   d.querySelector('textarea')?.remove();
   msg.textContent='Preparing your post…';
   try{
     const upload=(async()=>{
       const gif=(await dataURL(media)).split(',')[1];
       if(!valid())throw Error();
       await cloudAPI('habitat-gif',{petId:id,token,gif});
       if(!valid())throw Error();
       return new Blob([post],{type:'text/plain'});
     })();
     // Start clipboard access in the click gesture, including on iOS.
     let copied=false;
     try{
       if(window.ClipboardItem&&navigator.clipboard?.write){
         await navigator.clipboard.write([new ClipboardItem({'text/plain':upload})]);
         copied=true;
       }
     }catch{}
     await upload;
     if(!valid())return;
     if(!copied){
       try{await navigator.clipboard.writeText(post);copied=true}catch{}
     }
     if(copied)msg.textContent='Post copied! Paste it into Nostr or another app.';
     else{
       msg.textContent='Select and copy your post below.';
       const area=document.createElement('textarea');area.readOnly=true;area.rows=7;
       area.style.width='100%';area.value=post;area.setAttribute('aria-label','Post with GIF and habitat links');
       d.append(area);area.focus();area.select();
     }
   }catch(e){msg.textContent=e.message||'Unable to share. Please try again.'}
   finally{send.disabled=stop.disabled=false}
 };
 manage('status');
 try{
   const {GIFEncoder,quantize,applyPalette}=await import('/play/gifenc236.js');
   const BEACH=document.createElement('canvas');BEACH.width=468;BEACH.height=228;
   const g=BEACH.getContext('2d'),scene=HabitatScenes.selected();
   if(scene)g.drawImage(await asset(scene.src+'?v=84'),...scene.crop,0,0,468,228);else classic(g,0,0,468,228);
   const food=new DOMParser().parseFromString(foodSVG(0),'image/svg+xml').documentElement;
   food.setAttribute('xmlns','http://www.w3.org/2000/svg');food.setAttribute('width',144);food.setAttribute('height',144);
   const art={BEACH,LOGO:await asset('/assets/bitpals-logo-v57.png'),IDLE:await sprite(p),EAT:await sprite(p,'eat'),FOODA:await image('data:image/svg+xml;charset=utf-8,'+encodeURIComponent(new XMLSerializer().serializeToString(food)))};
   const gif=GIFEncoder(),canvas=document.createElement('canvas');canvas.width=720;canvas.height=480;
   let palette;
   for(let i=0;i<60;i+=2){
     if(!valid())return;
     const rgba=frame236(i,art,canvas).getContext('2d').getImageData(0,0,720,480).data;
     if(!palette){palette=quantize(rgba,255).concat([[255,56,104]]);while(palette.length<256)palette.push(palette[0]);}
     gif.writeFrame(applyPalette(rgba,palette),720,480,{palette:i?undefined:palette,repeat:0,delay:120});
     if(i%6===0)await new Promise(resolve=>setTimeout(resolve,0));
   }
   gif.finish();media=new File([gif.bytes()],'feed-'+p.species+'.gif',{type:'image/gif'});
   src=URL.createObjectURL(media);preview.src=src;preview.hidden=false;save.disabled=send.disabled=false;
   status.textContent='Message + GIF + habitat link · #bitpals';
 }catch(e){status.textContent='GIF unavailable. Reconnect and reopen to try again.'}
}

 return {open};
})();
