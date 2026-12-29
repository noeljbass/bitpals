'use strict';
// The playground and the standalone wiki use the same short cues.
window.HuntTones277=(()=>{
 let previewContext;
 function play(ctx,bus,up){
  const start=ctx.currentTime+.01;
  (up?[72,79]:[79,72]).forEach((note,i)=>{
   const t=start+i*.105,osc=ctx.createOscillator(),gain=ctx.createGain();
   osc.type='triangle';osc.frequency.value=440*Math.pow(2,(note-69)/12);
   gain.gain.setValueAtTime(0,t);gain.gain.linearRampToValueAtTime(.095,t+.008);
   gain.gain.exponentialRampToValueAtTime(.0001,t+.11);
   osc.connect(gain);gain.connect(bus);osc.start(t);osc.stop(t+.13);
   osc.onended=()=>{osc.disconnect();gain.disconnect()};
  });
 }
 async function preview(up){
  const Audio=window.AudioContext||window.webkitAudioContext;
  if(!previewContext||previewContext.state==='closed')previewContext=new Audio();
  const ctx=previewContext;
  if(ctx.state!=='running')await ctx.resume();
  const gain=ctx.createGain();gain.gain.value=.35;gain.connect(ctx.destination);
  play(ctx,gain,up);setTimeout(()=>gain.disconnect(),500);
 }
 return {play,preview};
})();
