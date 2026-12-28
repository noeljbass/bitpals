'use strict';
if(location.pathname==='/'&&(matchMedia('(display-mode: standalone)').matches||navigator.standalone||new URLSearchParams(location.search).has('v')))location.replace('/play/');
const platform=/iPhone|iPad|iPod/.test(navigator.userAgent)?'ios':/Android/.test(navigator.userAgent)?'android':'desktop';document.querySelector('[data-platform="'+platform+'"]')?.classList.add('recommended');
