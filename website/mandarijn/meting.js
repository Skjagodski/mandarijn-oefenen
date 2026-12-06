(()=>{
 const endpoint=new URL('meting.php',location.href);let fallback;
 function session(){
  const now=Date.now();try{let s=JSON.parse(sessionStorage.getItem('mandarijn-bezoek')||'null');if(!s||now-s.at>1800000)s={id:crypto.randomUUID(),at:now};s.at=now;sessionStorage.setItem('mandarijn-bezoek',JSON.stringify(s));return s.id;}catch{return fallback??=crypto.randomUUID();}
 }
 function measure(event){
  if(!navigator.onLine)return;let own=false;try{own=localStorage.getItem('mandarijn-eigen-apparaat')==='ja';}catch{}
  fetch(endpoint,{method:'POST',cache:'no-store',credentials:'same-origin',keepalive:true,headers:{'Content-Type':'application/json'},body:JSON.stringify({event,session:session(),own})}).catch(()=>{});
 }
 measure('bezoek');document.getElementById('start').addEventListener('click',()=>measure('ronde'));
 document.getElementById('way').addEventListener('change',()=>measure('ronde'));
 document.getElementById('deck').addEventListener('change',()=>measure('ronde'));
})();
