// Exercise the published scanner function without a DOM or network.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const crypto=require('node:crypto').webcrypto;
const src=fs.readFileSync(__dirname+'/../public/play/dive260.js','utf8');
const fn=src.slice(src.indexOf('async function fingerprint('),src.indexOf('async function dive('));
const scan=vm.runInNewContext('('+fn+')',{crypto,TextEncoder});
(async()=>{
 const file=new Blob(['sample']);
 const code=await scan(file,'first');
 assert.match(code,/^dive1-[a-f0-9]{32}$/);
 assert.equal(code,await scan(new Blob(['sample']),'first'));
 assert.notEqual(code,await scan(file,'second'));
 let bytes=0;
 const size=10**10;
 await scan({size,slice(a,b){assert(a>=0&&b<=size);bytes+=b-a;return new Blob([new Uint8Array(b-a)])}},'first');
 assert.equal(bytes,3*65536);
 console.log('PASS deterministic account-specific codes and bounded file reads');
})().catch(e=>{console.error(e);process.exitCode=1});
