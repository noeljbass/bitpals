(()=>{'use strict';
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const bytes=n=>{const v=Number(n);if(!Number.isFinite(v))return '—';return (v/1e9>=1?(v/1e9).toFixed(2)+' GB':(v/1e6).toFixed(1)+' MB');};
const when=n=>new Intl.DateTimeFormat('en-US',{dateStyle:'medium',timeStyle:'short',timeZone:'America/New_York'}).format(n);
const severity=level=>level>=90?'Critical':level>=75?'Warning':level>=60?'Watch':'Below 60%';
const render=d=>{
 if(!d?.available)return '<section class="db-usage" aria-labelledby="db-usage-title"><h2 id="db-usage-title">Database storage</h2><p role="status">'+esc(d?.reason||'Usage is unavailable.')+'</p></section>';
 const level=Number(d.level),growth=d.growth||{},rate=growth.bytesPerDay,forecast=growth.daysToFull;
 const guidance=level>=90?'Make space or increase capacity soon.':level>=75?'Plan cleanup or additional capacity.':level>=60?'Watch the growth trend.':'Room available.';
 const trend=rate===null?'Collecting daily history':(rate>0?'+':'')+bytes(rate)+' / day';
 const forecastText=forecast===0?'At configured capacity':forecast!==null?(forecast>3650?'More than 10 years':forecast+' days at this rate'):rate===null?'Needs at least 24 hours of history':'No positive growth trend';
 const tables=(d.details?.tables||[]).map(r=>'<tr><td>'+esc(r.name)+'</td><td>'+esc(bytes(r.bytes))+'</td></tr>').join('');
 const alerts=(d.alerts||[]).map(a=>{const action=a.level===0?'Resolved — below 60%':a.level>a.previous_level?'Reached '+a.level+'%':'Reduced to '+a.level+'% band';return '<li><strong>'+esc(action)+'</strong><span>'+esc(when(a.created_at))+' · '+esc(bytes(a.used_bytes))+'</span></li>';}).join('');
 return '<section class="db-usage db-level-'+level+'" aria-labelledby="db-usage-title"><h2 id="db-usage-title">Database storage</h2><div class="db-banner" role="'+(level?'alert':'status')+'"><strong>'+esc(severity(level))+'</strong> '+esc(guidance)+'</div>'+
 (d.stale?'<p class="db-stale" role="status">Measurement is stale. Usage may have changed; refresh to retry.</p>':'')+
 '<div class="db-meter" role="progressbar" aria-label="Estimated database usage" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'+Math.min(100,Math.max(0,d.percent))+'" aria-valuetext="'+esc(d.percent+'% of '+bytes(d.capacityBytes))+'"><span style="width:'+Math.min(100,Math.max(0,d.percent))+'%"></span></div><div class="db-thresholds"><span>60% · Watch</span><span>75% · Warning</span><span>90% · Critical</span></div>'+
 '<div class="admin-grid"><div class="metric"><span>Estimated usage</span><strong>'+esc(d.percent)+'%</strong><small>'+esc(bytes(d.usedBytes))+' / '+esc(bytes(d.capacityBytes))+'</small></div><div class="metric"><span>Remaining capacity</span><strong>'+esc(bytes(Math.max(0,d.capacityBytes-d.usedBytes)))+'</strong><small>Whole shared database</small></div><div class="metric"><span>Recent growth</span><strong class="db-small-value">'+esc(trend)+'</strong><small>'+esc(growth.daysObserved?growth.daysObserved+' days observed':'Up to 7 days of samples')+'</small></div><div class="metric"><span>Estimated time to full</span><strong class="db-small-value">'+esc(forecastText)+'</strong><small>Trend estimate, not a deadline</small></div></div>'+
 '<p class="note">'+esc(d.details?.database||'Database')+' · Checked '+esc(when(d.sampledAt))+'. MySQL estimate includes data, indexes and reported unused allocation across BitPals and other tables. IONOS’s quota meter can differ. Configured capacity: '+esc(bytes(d.capacityBytes))+'.</p><p class="note">Sampled hourly by maintenance and when this dashboard opens (5-minute cache). Daily history: 90 days. Alerts appear here; no email or push notifications.</p>'+
 '<details data-admin-detail="db-tables"><summary>Largest tables</summary><p class="note">BitPals '+esc(bytes(d.details?.game))+' · Other tables '+esc(bytes(d.details?.other))+'</p><div class="table-scroll"><table><thead><tr><th>Table</th><th>Estimated allocation</th></tr></thead><tbody>'+tables+'</tbody></table></div></details>'+
 '<details data-admin-detail="db-history"><summary>Usage history</summary><div class="table-scroll"><table><thead><tr><th>Date</th><th>Estimated usage</th></tr></thead><tbody>'+(d.history||[]).map(r=>'<tr><td>'+esc(r.day)+'</td><td>'+esc(bytes(r.bytes))+'</td></tr>').join('')+'</tbody></table></div></details>'+
 (alerts?'<details data-admin-detail="db-alerts"><summary>Recent storage alerts</summary><ul class="db-alerts">'+alerts+'</ul></details>':'')+'</section>';
};
window.BitPalsStorage176={render};
})();
