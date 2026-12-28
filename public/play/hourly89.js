'use strict';
const Hourly89=(()=>{const config={"anchor":1796652000000,"cycleHours":13,"events":[{"kind":"glam","offset":0,"title":"Glam hour"},{"kind":"swarm","offset":3,"title":"Swarm hour"},{"kind":"xp","offset":6,"title":"Double XP hour"},{"kind":"rare","offset":9,"title":"Rare Drop hour"}]};
 const day=new Intl.DateTimeFormat('en-US',{timeZone:'America/New_York',day:'numeric'});
 const hour=3600000,cycle=config.cycleHours*hour;
 let cachedHour,cached;
 function at(now=Date.now()){
  const bucket=Math.floor(now/hour);
  if(bucket===cachedHour)return cached;
  const base=config.anchor+Math.floor((now-config.anchor)/cycle)*cycle;
  let active=null;
  const next=[];
  // Include the following month when this week's final hour has passed.
  for(let i=0;i<64&&next.length<5;i++){
   for(const e of config.events){
    const startsAt=base+i*cycle+e.offset*hour;
    if(startsAt+hour<=now)continue;
    const d=Number(day.format(startsAt));
    if(d<8||d>14)continue;
    const event={...e,startsAt,endsAt:startsAt+hour,key:'hour-'+startsAt};
    if(startsAt<=now)active=event;
    else next.push(event);
    if(next.length===5)break;
   }
  }
  cachedHour=bucket;
  return cached={active,next};
 }
 return {at,config};
})();
