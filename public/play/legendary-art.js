/* Approved Draft01: 12 legendary lines, 36 forms on the ordinary 24px grid. */
function legendarySpriteSVG(id,stage,color='mint',pose='idle',hat='none'){
 const g=Array.from({length:24},()=>Array(24).fill(0)),s=Math.max(0,Math.min(2,stage));
 const b=(x,y,w,h,c=1)=>{for(let yy=y;yy<y+h;yy++)for(let xx=x;xx<x+w;xx++)if(g[yy]?.[xx]!==undefined)g[yy][xx]=c;},eye=(x,y)=>{if(pose==='rest')b(x,y+1,2,1,4);else{b(x,y,2,2,4);b(x,y,1,1,3);}},feet=()=>{b(6,20,4,2,2);b(14,20,4,2,2);};
 switch(id){
 case 'snowbyte': // Arctic fox; ice grows into the tail and shoulder fur.
  b(7,12-s,10,8+s);b(6,8-s,12,7);b(6,5-s,3,6,2);b(15,5-s,3,6,2);b(8,13-s,8,3,3);b(17,15,4,5,2);b(20,12,2,6,3);feet();eye(8,10-s);eye(14,10-s);
  if(s){b(3,14,4,5,3);b(17,12,3,4,3);b(19,8,3,4,2);b(4,4,2,5,3);}if(s===2){b(1,12,3,7,2);b(0,10,2,4,3);b(18,5,3,5,3);b(21,2,2,7,2);b(9,4,6,3,3);}break;
 case 'heartbyte': // Ribbon-eared rabbit; long ribbon ears become protective wings.
  b(7,12,10,8);b(7,8,10,7);b(6,3-s,3,8+s,2);b(15,3-s,3,8+s,2);b(8,16,8,3,3);b(4,17,3,4,2);b(17,17,3,4,2);feet();eye(8,11);eye(14,11);
  if(s){b(3,12,4,5,3);b(17,12,4,5,3);b(3,6,3,5,2);b(18,6,3,5,2);}if(s===2){b(0,7,3,8,2);b(21,7,3,8,2);b(1,5,3,3,3);b(20,5,3,3,3);b(10,6,4,2,3);}break;
 case 'springleaf': // Woodland stag; physical antlers and a leaf mane.
  b(6,12,12,6);b(9,6,8,9);b(7,5,3,4,2);b(16,5,3,4,2);b(6,18,3,4,2);b(15,18,3,4,2);b(3,12,4,3,3);b(10,13,6,4,3);eye(10,9);eye(14,9);
  if(s){b(7,1,2,6,2);b(17,1,2,6,2);b(4,2,5,2,3);b(17,2,5,2,3);b(7,10,3,6,3);}if(s===2){b(3,0,2,5,2);b(20,0,2,5,2);b(10,2,2,4,3);b(14,2,2,4,3);b(1,14,5,3,2);b(5,18,4,4);b(14,18,4,4);}break;
 case 'rainbyte': // Cloud axolotl; branching gills and a rain-fin tail.
  b(6,10,12,9);b(5,9,14,5);b(8,15,8,4,3);b(2,9,3,2,2);b(1,12,4,2,3);b(19,9,3,2,2);b(19,12,4,2,3);feet();eye(8,11);eye(14,11);
  if(s){b(3,5,3,4,2);b(18,5,3,4,2);b(10,6,4,3,3);b(17,17,5,3,2);}if(s===2){b(0,6,3,2,3);b(21,6,3,2,3);b(8,2,3,5,2);b(13,3,3,4,2);b(21,14,2,5,3);b(3,16,3,5,2);}break;
 case 'bloomstar': // Flower lion; a layered petal mane with a small seedling tail.
  b(8,14,8,6);b(6,8,12,9,2);b(8,9,8,7);b(8,14,8,2,3);feet();b(17,17,4,2);b(20,15,2,3,3);eye(9,11);eye(13,11);
  if(s){b(5,6,4,4,3);b(10,5,4,3,2);b(15,6,4,4,3);b(4,11,3,5,3);b(17,11,3,5,3);b(7,17,3,3,2);b(14,17,3,3,2);}if(s===2){b(3,5,3,4,2);b(18,5,3,4,2);b(1,10,3,6,2);b(20,10,3,6,2);b(8,1,3,4,3);b(13,1,3,4,3);b(19,19,3,2,3);}break;
 case 'sunbyte': // Sun owl; radiant feathers form the silhouette, never floating dots.
  b(7,11,10,9);b(6,6,12,9);b(5,5,4,5,2);b(15,5,4,5,2);b(10,12,4,3,3);b(8,16,8,3,3);feet();eye(8,9);eye(14,9);
  if(s){b(3,10,4,9,2);b(17,10,4,9,2);b(4,7,3,4,3);b(17,7,3,4,3);}if(s===2){b(0,5,3,12,2);b(21,5,3,12,2);b(1,3,3,4,3);b(20,3,3,4,3);b(9,2,2,4,3);b(13,2,2,4,3);b(10,20,4,3,2);}break;
 case 'tidebyte': // Reef turtle; coral branches grow from its shell.
  b(5,10,13,9,2);b(8,8,7,3,3);b(8,11,7,6);b(16,12,6,5);b(17,16,4,2,3);b(3,17,5,3);b(13,18,5,3);b(1,13,4,2,3);eye(18,13);
  if(s){b(7,5,2,6,3);b(13,4,2,6,3);b(5,5,3,2,2);b(14,5,3,2,2);}if(s===2){b(4,2,2,5,2);b(9,1,2,7,2);b(14,0,2,6,2);b(2,9,3,7,3);b(18,7,4,5,3);b(6,19,5,3,2);}break;
 case 'skybyte': // Kite dragon; folded wings open with each form.
  b(8,11,8,9);b(8,6,9,8);b(7,4,3,5,2);b(15,4,3,5,2);b(9,14,6,4,3);b(16,17,5,2,2);b(20,14,2,5,3);feet();eye(10,9);eye(14,9);
  if(s){b(3,9,4,7,2);b(17,9,4,7,2);b(2,7,3,4,3);b(19,7,3,4,3);}if(s===2){b(0,3,3,11,2);b(21,3,3,11,2);b(3,4,3,4,3);b(18,4,3,4,3);b(6,17,3,4,2);b(9,2,2,4,3);b(14,2,2,4,3);}break;
 case 'inkstar': // Ink cuttlefish; pen-nib tentacles and an open-book mantle.
  b(8,5,8,11);b(6,9,12,7);b(9,3,6,3,3);b(8,14,8,2,3);b(5,16,3,5,2);b(9,16,2,6);b(13,16,2,6);b(16,16,3,5,2);eye(8,10);eye(14,10);
  if(s){b(3,7,3,8,3);b(18,7,3,8,3);b(4,5,5,2,2);b(15,5,5,2,2);}if(s===2){b(0,11,3,8,2);b(21,11,3,8,2);b(2,3,7,3,3);b(15,3,7,3,3);b(11,0,2,6,2);b(2,20,6,2,3);b(16,20,6,2,3);}break;
 case 'moonbyte': // Crescent-eared bat wolf; dramatic folded shoulder wings.
  b(7,12,10,8);b(6,7,12,8);b(5,3,3,7,2);b(16,3,3,7,2);b(8,12,8,3,3);b(18,17,4,3,2);feet();eye(8,9);eye(14,9);
  if(s){b(3,10,3,8,2);b(18,10,3,8,2);b(2,7,3,5,3);b(19,7,3,5,3);b(10,4,4,3,3);}if(s===2){b(0,3,3,11,2);b(21,3,3,11,2);b(3,4,3,4,3);b(18,4,3,4,3);b(5,0,2,5,3);b(17,0,2,5,3);b(19,20,4,2,3);}break;
 case 'hearthbyte': // Ember pangolin; plated back and a curled hearth tail.
  b(5,11,13,8,2);b(7,8,9,5);b(15,11,7,6);b(7,12,3,5,3);b(11,11,3,5,3);b(4,17,5,4);b(13,18,5,3);b(1,13,4,5,2);eye(18,12);
  if(s){b(4,7,3,6,2);b(8,5,3,5,3);b(12,6,3,4,2);b(0,9,3,6,3);}if(s===2){b(3,3,3,5,3);b(8,1,3,6,2);b(12,3,3,5,3);b(17,6,4,5,2);b(1,18,4,3,3);b(5,20,6,2,2);}break;
 default: // Archive beetle guardian; a small shelled buddy becomes a strong armored keeper.
  b(7,10,10,10);b(8,6,8,7);b(5,10,3,9,2);b(16,10,3,9,2);b(10,13,4,6,3);b(11,14,1,5,2);feet();eye(9,8);eye(13,8);
  if(s){b(5,4,3,6,2);b(16,4,3,6,2);b(3,13,3,8,3);b(18,13,3,8,3);}if(s===2){b(2,8,3,12,2);b(19,8,3,12,2);b(1,6,4,4,3);b(19,6,4,4,3);b(7,1,3,4,3);b(14,1,3,4,3);b(10,3,4,3,2);b(8,20,8,2,3);}break;
 }
 if(pose==='eat'){const right=['tidebyte','hearthbyte'].includes(id);b(right?20:11,right?16:14,2,2,4);}
 if(hat==='star'){b(21,19,1,4,3);b(20,20,3,2,3);b(21,20,1,1,2);}else if(hat==='bow'){b(19,20,2,2,3);b(22,20,2,2,3);b(21,21,1,1,2);}else if(hat==='sprout'){b(21,21,1,3,2);b(22,20,2,2,3);}
 if(color==='prism')return Skins.prism(g);if(color==='gold')return Skins.gold(g);if(Skins.has(color))return Skins.svg(g,color);if(color==='rainbow')return pixelSVG(g,(shade,x,y)=>shade===3?'#172e27':rainbowPixelColor(x,y,shade));
 const palettes={mint:['#4c714b','#799352','#bdcc82','#172e27'],peach:['#a16b3c','#d49b4c','#efd397','#172e27'],lavender:['#766389','#a78fae','#ded1d8','#172e27'],blue:['#426e7c','#76a0a1','#c3dbca','#172e27'],gold:['#ab7c24','#e5c15e','#fff0ab','#172e27'],prism:['#557fa9','#bc86bd','#9fd8ba','#172e27']};return pixelSVG(g,palettes[color]||palettes.mint);
}
