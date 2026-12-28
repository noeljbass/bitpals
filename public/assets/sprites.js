function spriteSVG(species,stage,color='mint',pose='idle',hat='none'){color=partnerColor244(species,color);if(!['cinder','moss','echo'].includes(species))return extraSpriteSVG(species,stage,color,pose,hat);
return StarterArt210(species,stage,color,pose,hat);}

function petImage(p){if(typeof Wearables!=='undefined')Wearables.install();return 'data:image/svg+xml,'+encodeURIComponent(spriteSVG(p.species,p.stage??p.evolutionSeen,p.color,'idle',p.hat||'none',p.instanceId||p.petId||'',p.wearable||'',true).replace('<svg ','<svg xmlns="http://www.w3.org/2000/svg" '));}
