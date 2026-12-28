'use strict';
if(location.hash)history.replaceState(null,'',location.pathname+location.search);
function form(mode='signup'){
 if(['forgot','verify-email','reset-password'].includes(mode))mode='recover';
 baseForm(mode);
}
async function dashboard(){await baseDashboard();}
