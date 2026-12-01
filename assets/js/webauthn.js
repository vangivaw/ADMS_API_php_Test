'use strict';
const passkeyCsrf=document.querySelector('meta[name="csrf-token"]').content;
async function passkeyRequest(action, data={}) {
 const response=await fetch('../api/webauthn.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':passkeyCsrf},body:JSON.stringify({action,...data})});
 const result=await response.json();
 if(!response.ok) throw new Error(result.error||'Request failed');
 return result;
}
function bytes(value){const base=value.replace(/-/g,'+').replace(/_/g,'/');return Uint8Array.from(atob(base.padEnd(Math.ceil(base.length/4)*4,'=')),c=>c.charCodeAt(0));}
function encoded(value){return btoa(String.fromCharCode(...new Uint8Array(value))).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');}
function optionsForBrowser(options,registration){
 options.challenge=bytes(options.challenge);
 if(registration) options.user.id=bytes(options.user.id);
 for(const key of ['allowCredentials','excludeCredentials']) if(options[key]) options[key]=options[key].map(c=>({...c,id:bytes(c.id)}));
 for(const key of Object.keys(options)) if(options[key]===null) delete options[key];
 if(options.authenticatorSelection) for(const key of Object.keys(options.authenticatorSelection)) if(options.authenticatorSelection[key]===null) delete options.authenticatorSelection[key];
 return options;
}
function credentialJSON(c){
 const response={clientDataJSON:encoded(c.response.clientDataJSON)};
 for(const k of ['attestationObject','authenticatorData','signature','userHandle']) if(c.response[k]!=null) response[k]=encoded(c.response[k]);
 if(c.response.getTransports) response.transports=c.response.getTransports();
 return {id:c.id,rawId:encoded(c.rawId),type:c.type,response,clientExtensionResults:c.getClientExtensionResults()};
}
async function runPasskey(button,fn){button.disabled=true;try{await fn();}catch(e){alert(e.message);}finally{button.disabled=false;}}
document.querySelector('#passkey-login')?.addEventListener('click',e=>runPasskey(e.currentTarget,async()=>{
 const username=document.querySelector('[name=username]').value.trim(); if(!username) throw new Error('Masukkan username.');
 const {options}=await passkeyRequest('auth-options',{username});
 const credential=await navigator.credentials.get({publicKey:optionsForBrowser(options,false)});
 await passkeyRequest('auth-verify',{credential:credentialJSON(credential)});location.href='../employee/index.php';
}));
document.querySelector('#passkey-register')?.addEventListener('click',e=>runPasskey(e.currentTarget,async()=>{
 const password=document.querySelector('#passkey-password').value;
 const name=document.querySelector('#passkey-name').value;
 const {options}=await passkeyRequest('register-options',{password});
 const credential=await navigator.credentials.create({publicKey:optionsForBrowser(options,true)});
 await passkeyRequest('register-verify',{credential:credentialJSON(credential),name});location.reload();
}));
document.querySelectorAll('[data-revoke]').forEach(button=>button.addEventListener('click',()=>runPasskey(button,async()=>{
 if(!confirm('Cabut passkey ini?'))return;
 await passkeyRequest('revoke',{id:button.dataset.revoke,password:document.querySelector('#passkey-password').value});location.reload();
})));
