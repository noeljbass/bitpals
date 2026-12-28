'use strict';
const BattleBalance32=(()=>{
 const config={"healBase":20,"healPercent":0.1,"glideBase":10,"glideCap":12,"aggArmor":0,"ram":0.5,"cadence":1,"ramBase":4,"ramGrowth":8,"counterAttack":0.075,"strike":0,"sigWardBase":3,"sigWardStep":1,"blinkWard":8};
 const ram=a=>a.strategy==='aggressive'?Math.min(config.ramBase+Math.round(config.ramGrowth*(Math.min(100,Math.max(1,Math.floor(a.level||1)))-1)/99),Math.round(Math.max(0,a.def-a.atk)*config.ram)):0;
 const counter=a=>Math.min(8,Math.max(1,Math.round(a.def*.2)))+Math.round(Math.max(0,a.atk-a.def)*config.counterAttack);
 const armor=(a,def=a.def)=>Math.max(0,def-a.atk)*(a.strategy==='aggressive'?config.aggArmor:1.3);
 const heal=a=>Math.min(Math.round(config.healBase*Math.pow(ChipTuning.scale(a),ChipTuning.config.healExponent)),Math.max(8,Math.round((a.max||a.hp)*config.healPercent)));
 const glide=a=>Math.min(config.glideCap,ChipTuning.ward(a,config.glideBase));
 return {config,ram,counter,armor,heal,glide};
})();

const Elements32={signature(p){const s=Elements.signature(p);if(!s)return null;const profiles={"strike":{"bonus":[7,10,13],"range":3},"arc":{"bonus":[5,8,11],"range":3},"ward":{"bonus":[2,4,6],"range":3},"drain":{"bonus":[3,5,7],"range":3},"pierce":{"bonus":[2,4,6],"range":3},"push":{"bonus":[4,6,8],"range":3},"focus":{"bonus":[4,7,10],"range":3},"jam":{"bonus":[2,4,6],"range":3}};return {...s,bonus:profiles[s.effect].bonus[s.stage],range:profiles[s.effect].range};}};
