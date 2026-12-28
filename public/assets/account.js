'use strict';
let csrf='',user=null,savePack=null,busy=false;
const box=document.querySelector('#account-content'),message=document.querySelector('#account-message'),params=new URLSearchParams(location.search);
let referralCode='';try{const candidate=params.get('ref');if(candidate&&/^[a-f0-9]{24}$/.test(candidate)){referralCode=candidate;localStorage.setItem('bitpals-referral115',JSON.stringify({code:candidate,expiresAt:Date.now()+7*86400000}));}const saved=JSON.parse(localStorage.getItem('bitpals-referral115')||'null');if(saved?.expiresAt>Date.now()&&/^[a-f0-9]{24}$/.test(saved.code))referralCode=saved.code;}catch{}
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function notice(text,error=false){message.textContent=text;message.className='message'+(error?' error':'');}
async function api(action,data,retried=false){
 const {response:r,result:j}=await PocketNet.json('/api/?action='+action,{method:data===undefined?'GET':'POST',credentials:'same-origin',cache:'no-store',headers:data===undefined?{'X-BB-Client':'163'}:{'X-BB-Client':'163','Content-Type':'application/json','X-CSRF-Token':csrf},body:data===undefined?undefined:JSON.stringify(data)},data===undefined?5000:20000);
 if(j.csrf)csrf=j.csrf;
 if((!r.ok||!j.ok)&&j.code==='csrf'&&data!==undefined&&!retried){await api('session');return api(action,data,true);}
 if(!r.ok||!j.ok)throw Error(j.error||'Please try again.');return j;
}
function download(name,value,type='text/plain'){const u=URL.createObjectURL(new Blob([value],{type})),a=document.createElement('a');a.href=u;a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(u),1000);}
function accountDestination(fallback='/play/?account=1'){
 if(params.get('next')==='nostlet'&&/^[a-f0-9]{32}$/.test(params.get('gift')||''))return '/nostlet/?gift='+params.get('gift');
 if(params.get('next')==='bitball')return '/play/?hunt=1';
 if(params.get('next')==='premium')return '/premium/';
 if(params.get('next')==='manage')return '/account/manage/';
 if(params.get('next')==='trade'){const id=sessionStorage.getItem('byte-buddy-pending-trade');return '/trade/'+(id?'?trade='+encodeURIComponent(id):'');}
 if(params.get('next')==='arena'){const id=sessionStorage.getItem('byte-buddy-pending-invite');return '/events/'+(id?'?room='+encodeURIComponent(id):'');}
 if(params.get('next')==='play')return '/play/?account=1';return fallback;
}
function baseForm(mode='signup'){
 document.querySelector('.account-layout').classList.remove('signed-in');notice('');
 const signup=mode==='signup',recover=mode==='recover';
 box.innerHTML='<div class="account-tabs" aria-label="Account access"><button type="button" data-mode="signup" class="'+(signup?'active':'')+'" aria-pressed="'+signup+'">Create account</button><button type="button" data-mode="login" class="'+(!signup?'active':'')+'" aria-pressed="'+(!signup)+'">Sign in</button></div>'+
 '<h1>'+(signup?'Create account':recover?'Reset password':'Sign in')+'</h1>'+
 (recover?'<p class="form-help">Enter your username and recovery key. This signs out other devices.</p>':'')+
 '<form id="auth-form"><label>Username<input name="username" required minlength="3" maxlength="24" pattern="[A-Za-z0-9][A-Za-z0-9_.\\-]{2,23}" autocomplete="username" autocapitalize="none" spellcheck="false"></label>'+
 (signup?'<p class="field-help">3–24 letters, numbers, dots, dashes, or underscores. No spaces. Other players can see this name.</p>':'')+
 (recover?'<label>Recovery key<input name="recoveryKey" required autocomplete="off" spellcheck="false" autocapitalize="none"></label>':'')+
 '<label>'+(recover?'New password':'Password')+'<input type="password" name="password" required minlength="10" maxlength="72" autocomplete="'+(signup||recover?'new-password':'current-password')+'"></label>'+
 (signup||recover?'<p class="field-help">At least 10 characters.</p>':'')+
 (signup?'<fieldset class="starter-options"><legend>Choose your first friend</legend><div class="form-starters">'+[['cinder','Cinder'],['moss','Mossbit'],['echo','Echo']].map(([id,name])=>'<label><input type="radio" name="starter" value="'+id+'" '+((params.get('starter')||'cinder')===id?'checked':'')+' required><span><img src="/assets/'+id+'-0.svg" width="90" height="90" alt=""><b>'+name+'</b></span></label>').join('')+'</div></fieldset><label class="terms-check"><input type="checkbox" name="understand" required><span>I agree to the <a href="/terms/" target="_blank" rel="noopener">Terms of Service</a> and acknowledge the <a href="/privacy/" target="_blank" rel="noopener">Privacy notice</a>.</span></label>':'')+
 '<button class="primary" type="submit">'+(signup?'Create account':recover?'Reset password':'Sign in')+'</button></form>'+
 (recover?'<button class="form-link" id="recover-link" type="button">Back to sign in</button>':!signup?'<button class="form-link" id="recover-link" type="button">Forgot password?</button>':'');
 box.querySelectorAll('[data-mode]').forEach(b=>b.onclick=()=>form(b.dataset.mode));
 document.querySelector('#recover-link')?.addEventListener('click',()=>form(recover?'login':'recover'));
 document.querySelector('#auth-form').onsubmit=async e=>{
  e.preventDefault();if(busy)return;busy=true;const button=e.target.querySelector('[type=submit]');button.disabled=true;notice('');
  try{
   const data=Object.fromEntries(new FormData(e.target));delete data.understand;if(signup){data.termsVersion=(await api('signup-policy')).termsVersion;if(referralCode)data.referralCode=referralCode;}
   const j=await api(mode,data);if(j.user)user=j.user;
   if(signup&&j.user){referralCode='';try{localStorage.removeItem('bitpals-referral115');localStorage.setItem('bitpals-guide-new-account',j.user.id);}catch{}}
   if(j.recoveryKey){showRecovery(j.recoveryKey,j.user?.username||data.username,recover);if(signup&&j.referralReward)notice('Referral reward: +3 Rainbow Cotton Candy.');}
   else if(params.has('next'))location.href=accountDestination('/account/');else await dashboard();
  }catch(error){notice(error.message,true);}finally{busy=false;button.disabled=false;}
 };
}
function showRecovery(key,accountName=user?.username||'your account',reset=false){
 notice('');box.innerHTML='<h1>Save your recovery key</h1>'+(reset?'<p class="form-help">Password reset. This key replaces your old one.</p>':'')+
 '<p class="form-help">Keep this key private. You need it to reset your password; there is no email reset.</p><div class="recovery-key">'+esc(key)+'</div><div class="account-actions"><button class="secondary" id="download-key">Download key</button><button class="primary" id="continue-play">'+(params.get('next')==='premium'?'Continue to Premium':params.get('next')==='manage'?'Account options':params.get('next')==='trade'?'Continue to trade':params.get('next')==='arena'?'Continue to battle':'Open playground')+'</button></div>';
 document.querySelector('#download-key').onclick=()=>download('bitpals-recovery-key.txt','Bit Pals\nUsername: '+accountName+'\nRecovery key: '+key+'\nKeep this key private.\n');
 document.querySelector('#continue-play').onclick=()=>location.href=accountDestination();
}
async function baseDashboard(){
 document.querySelector('.account-layout').classList.add('signed-in');notice('');
 await SaveDB.ready;const j=await api('save');savePack=j.save;const s=savePack.state;let pending;
 try{pending=JSON.parse(SaveDB.getItem('byte-buddy-account-v9')||'null');}catch{}
 const unsaved=pending?.ownerId===user.id&&(pending.journal?.length||pending.request);
 box.innerHTML='<h1>My account</h1><p class="account-username">'+esc(user.username)+'</p><div class="pet-summary"><img src="'+petImage(s)+'" alt="Your active Bit Pal"><div><strong>'+esc(s.name)+'</strong><p>Level '+petLevel(s)+' · '+s.roster.length+' Bit Pal'+(s.roster.length===1?'':'s')+'</p></div></div>'+
 (unsaved?'<p class="save-notice">This device has unsynced progress.</p><button class="secondary" id="repair-device-storage">Repair device storage</button>':'<p class="saved-time">Saved online '+esc(new Date(savePack.updatedAt).toLocaleString())+'</p>')+
 '<div class="account-actions"><a class="button" href="/play/?account=1">Open playground</a><div class="account-shortcuts"><a href="/events/">Online battles</a><a href="/trade/">Trading</a></div></div>'+
 '<details id="grownup-account"><summary>Account options</summary><p class="form-help">Password recovery requires the key you saved at signup.</p><div class="account-option-links"><a href="/account/?mode=recover">Reset password</a><a href="/account/manage/">Account data &amp; deletion</a><a href="/#install">Add to home screen</a><a href="/support/">Support</a></div><button class="form-link" id="logout">Sign out</button></details>';
 const repair=document.querySelector('#repair-device-storage');if(repair)repair.onclick=async()=>{repair.disabled=true;try{const n=await RecoveryStorage182.freeSpace();notice(n?'Recovery copies preserved and save space freed. Opening playground…':'Opening the updated playground. Pending progress is kept.');location.href='/play/?account=1&storage-repair=183';}catch(e){notice('Storage repair could not finish. Your original copies are kept. '+e.message,true);repair.disabled=false;}};
 document.querySelector('#logout').onclick=async()=>{
  await SaveDB.refresh();let latest;try{latest=JSON.parse(SaveDB.getItem('byte-buddy-account-v9')||'null');}catch{}
  if(latest?.ownerId===user.id&&(latest.journal?.length||latest.request)){notice('Open the playground and save your pending progress before signing out.',true);return;}
  if(!confirm('Sign out on this device?'))return;
  try{await api('logout',{});user=null;form('login');notice('Signed out.');}catch(error){notice(error.message,true);}
 };
}
(async()=>{try{
 const j=await api('session');user=j.user;
 if(['verify-email','reset-password','forgot','recover'].includes(params.get('mode')))form(params.get('mode'));
 else if(user)await dashboard();else form(params.get('mode')==='login'?'login':'signup');
}catch(error){box.innerHTML='<h1>Connection needed</h1><p class="form-help">Connect to sign in or manage your account.</p><a class="button" href="/play/">Open playground</a>';notice(error.message,true);}})();
window.addEventListener('storage',()=>{if(user?.id&&PocketAccountData.isDeleted(user.id)){PocketAccountData.clear(user.id);location.replace('/account/?deleted=1');}});
window.addEventListener('pageshow',e=>{if(e.persisted&&user?.id&&PocketAccountData.isDeleted(user.id))location.reload();});
