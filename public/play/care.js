'use strict';
const CARE_DAY=86400000,CARE_PET_COOLDOWN=300000;
function careFields(s){s.moodNextAt??=0;s.lastPetAt??=0;for(const p of s.roster||[]){p.moodNextAt??=0;p.lastPetAt??=0;}}
function careInit(s,at){careFields(s);if((s.rulesVersion||0)>=19&&s.moodNextAt===0)s.moodNextAt=at+CARE_DAY;}
function careSettle(p,at){if((p.moodNextAt||0)>0&&at>=p.moodNextAt){const days=1+Math.floor((at-p.moodNextAt)/CARE_DAY);p.mood=Math.max(Math.min(40,p.mood),p.mood-days*5);p.moodNextAt+=days*CARE_DAY;}}
function careGain(p,at,amount){p.mood=Math.min(100,p.mood+amount);p.moodNextAt=Math.max(p.moodNextAt||0,at+CARE_DAY);}
function careCanPet(s,at){return !(s.lastPetAt>0&&at<s.lastPetAt+CARE_PET_COOLDOWN);}
function carePet(s,at){if(!careCanPet(s,at))return false;s.lastPetAt=at;careGain(s,at,10);return true;}
function careActivate(s,at){if(s.rulesVersion>=19)s.moodNextAt=Math.max(s.moodNextAt||0,at+CARE_DAY);}
function careSettleRests(s,now){const daily=s.rulesVersion>=22?dailyScans(s,now):false;const before=JSON.stringify([s.mood,s.moodNextAt,s.lastPetAt,s.restUntil,s.energy,s.roster.map(p=>[p.mood,p.moodNextAt,p.lastPetAt,p.restUntil,p.energy])]);careInit(s,now);if(s.restUntil>0&&s.restUntil<=now){const wake=s.restUntil;careSettle(s,wake);s.restUntil=0;s.energy=Math.min(100,s.energy+30);careGain(s,wake,5);}for(const p of s.roster)if(p.instanceId!==s.instanceId&&p.restUntil>0&&p.restUntil<=now){const wake=p.restUntil;p.restUntil=0;p.energy=Math.min(100,p.energy+30);careGain(p,wake,5);}careSettle(s,now);return daily||before!==JSON.stringify([s.mood,s.moodNextAt,s.lastPetAt,s.restUntil,s.energy,s.roster.map(p=>[p.mood,p.moodNextAt,p.lastPetAt,p.restUntil,p.energy])]);}

function careValid(p){return ['moodNextAt','lastPetAt'].every(k=>p[k]==null||(Number.isSafeInteger(p[k])&&p[k]>=0));}
