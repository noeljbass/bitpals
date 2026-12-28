'use strict';
(()=>{
 const colors={cinder:'peach',moss:'mint',echo:'lavender',shell:'rainbow'};
 for(const node of document.querySelectorAll('[data-scene-pet]')){const id=node.dataset.scenePet;node.innerHTML=spriteSVG(id,0,colors[id],id==='moss'?'eat':'idle','none');}
 for(const node of document.querySelectorAll('[data-starter-pet]')){const id=node.dataset.starterPet;node.innerHTML=spriteSVG(id,0,colors[id]);}
 const snack=document.querySelector('#scene-snack');if(snack)snack.innerHTML=foodSVG(0);
 for(const node of document.querySelectorAll('[data-care-picture]')){
  const kind=node.dataset.carePicture;
  node.innerHTML=kind==='food'?foodSVG(0):kind==='heart'?'<svg viewBox="0 0 24 24" shape-rendering="crispEdges"><path d="M3 7h3V4h5v3h2V4h5v3h3v7h-3v3h-3v3H9v-3H6v-3H3Z" fill="#d999a7" stroke="#243c32" stroke-width="2"/></svg>':'<svg viewBox="0 0 24 24" shape-rendering="crispEdges"><path d="M10 2h4v5h6v4h-4v4h2v6h-4v-4h-4v4H6v-6h2v-4H4V7h6Z" fill="#e9c66e" stroke="#243c32" stroke-width="2"/></svg>';
 }
 const scene=document.querySelector('.habitat-showcase');if(!scene)return;
 // Runs on load; stop work in background tabs without adding a playback control.
 const visibility=()=>scene.classList.toggle('scene-paused',document.hidden);
 document.addEventListener('visibilitychange',visibility);visibility();
})();
