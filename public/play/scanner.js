'use strict';

let cameraEpoch=0,scannerControls=null,cameraFacing='environment',cameraDevice='',scanAccepted=false,cameraTools=null,cameraStarting=false,cameraAbort=null,cameraPhotoMode=false;

function scanStatus(message){const label=$('#scan-status');if(label)label.textContent=message;}

function stopScanner(){cameraEpoch++;cameraAbort?.abort();cameraAbort=null;cameraStarting=false;PocketCamera.buttons(['scan-retry','scan-flip'],false);clearTimeout(scanTimer);try{scannerControls?.stop();}catch{}scannerControls=null;cameraTools?.stop();cameraTools=null;PocketCamera.stop(stream);stream=null;PocketCamera.detach($('#scan-video'));}


function openScanner(){if(!cloudCanAct())return;scanAccepted=false;$('#scan-dialog').showModal();startPhoneCamera();}

async function startPhoneCamera(){if(cameraStarting)return;stopScanner();cameraStarting=true;cameraPhotoMode=false;cameraAbort=new AbortController();const signal=cameraAbort.signal,epoch=cameraEpoch,video=$('#scan-video');scanAccepted=false;PocketCamera.buttons(['scan-retry','scan-flip'],true);scanStatus('Opening camera…');try{if(!window.isSecureContext||!navigator.mediaDevices?.getUserMedia){scanStatus('Camera unavailable here. Choose a photo instead.');return;}const acquired=await PocketCamera.acquire(cameraFacing,cameraDevice,{signal});if(epoch!==cameraEpoch||!$('#scan-dialog').open||document.hidden){PocketCamera.stop(acquired);return;}stream=acquired;await PocketCamera.startVideo(video,stream,{signal,status:scanStatus});if(epoch!==cameraEpoch)return;cameraTools=PocketCamera.attach(video,stream.getVideoTracks()[0],scanStatus,id=>{cameraDevice=id;startPhoneCamera();});scanStatus('Keep the whole code visible. If blurry, move back or change the camera lens.');scannerControls=PocketScanner.watch(video,{current:()=>epoch===cameraEpoch&&!scanAccepted&&$('#scan-dialog').open&&!document.hidden,onCode:text=>{scanAccepted=true;stopScanner();processDiscovery(text);return true;}});}catch(error){if(epoch!==cameraEpoch)return;stopScanner();scanStatus(PocketCamera.errorMessage(error));}finally{if(epoch===cameraEpoch){cameraStarting=false;PocketCamera.buttons(['scan-retry','scan-flip'],false);}}}

async function scanPhoto(file){if(!file)return;stopScanner();const epoch=cameraEpoch;scanStatus('Reading your photo…');try{const current=()=>epoch===cameraEpoch&&$('#scan-dialog').open,texts=await PocketScanner.photo(file,{current});if(!current())return;if(!texts.length)throw Error('not found');scanAccepted=true;processDiscovery(texts[0]);}catch{if(epoch===cameraEpoch)scanStatus('No code found. Try a sharper photo with the whole code visible.');}finally{$('#scan-photo').value='';}}

function initializeScanner(){$('#close-scan').onclick=()=>{stopScanner();$('#scan-dialog').close();};$('#scan-dialog').addEventListener('close',()=>{if(!$('#scan-dialog').open)stopScanner();});$('#scan-retry').onclick=startPhoneCamera;$('#scan-flip').onclick=()=>{cameraDevice='';cameraFacing=cameraFacing==='environment'?'user':'environment';startPhoneCamera();};$('#scan-photo-button').onclick=()=>{cameraPhotoMode=true;stopScanner();scanStatus('Choose a photo, or tap Retry to use the camera.');$('#scan-photo').click();};$('#scan-photo').onchange=e=>scanPhoto(e.target.files[0]);}



// Compatibility helpers share the same implementation as invite scanners.
function discoveryReader(){return PocketScanner.reader();}
function scannerCanvas(image,variant=0,max=1920){return PocketScanner.canvas(image,variant,max);}
function scannerNative(){return PocketScanner.native();}
function scannerNativeText(result){return PocketScanner.text(result);}

function resumeDiscoveryCamera(){const d=document.querySelector('#scan-dialog');if(!document.hidden&&d?.open&&!PocketCamera.live(stream)&&!cameraStarting&&!cameraPhotoMode&&!scanAccepted)startPhoneCamera();}
document.addEventListener('visibilitychange',()=>{if(document.hidden){if(stream||!cameraStarting)stopScanner();}else resumeDiscoveryCamera();});window.addEventListener('pagehide',stopScanner);window.addEventListener('pageshow',e=>{if(e.persisted)resumeDiscoveryCamera();});
