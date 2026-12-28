'use strict';
const BattleBalance=(()=>{
 const config={"healBase":20,"healPercent":0.1,"glideBase":10,"glideCap":12,"aggArmor":0,"ram":0.5,"cadence":1,"ramBase":4,"ramGrowth":8,"counterAttack":0.075,"strike":0};
 const ram=a=>a.strategy==='aggressive'?Math.min(config.ramBase+Math.round(config.ramGrowth*(Math.min(100,Math.max(1,Math.floor(a.level||1)))-1)/99),Math.round(Math.max(0,a.def-a.atk)*config.ram)):0;
 const counter=a=>Math.min(8,Math.max(1,Math.round(a.def*.2)))+Math.round(Math.max(0,a.atk-a.def)*config.counterAttack);
 const armor=(a,def=a.def)=>Math.max(0,def-a.atk)*(a.strategy==='aggressive'?config.aggArmor:1.3);
 const heal=a=>Math.min(Math.round(config.healBase*Math.pow(ChipTuning.scale(a),ChipTuning.config.healExponent)),Math.max(8,Math.round((a.max||a.hp)*config.healPercent)));
 const glide=a=>Math.min(config.glideCap,ChipTuning.ward(a,config.glideBase));
 return {config,ram,counter,armor,heal,glide};
})();
