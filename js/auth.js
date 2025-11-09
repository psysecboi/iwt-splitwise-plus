console.log('auth.js loaded');
async function showMsg(elem,txt,ok=true){elem.textContent=txt;elem.style.color= ok? 'green':'#b71c1c';setTimeout(()=>elem.textContent='',3000)}
document.addEventListener('DOMContentLoaded',()=>{
  const sf = document.getElementById('signup-form');
  if(sf){
    sf.addEventListener('submit',async e=>{
      e.preventDefault();
      const fd = new FormData(sf);
      const res = await fetch('backend/signup.php',{method:'POST',body:fd});
      const j = await res.json();
      showMsg(document.getElementById('signup-msg'), j.message || (j.error?j.error:'Signed up'), !j.error);
      if(!j.error) setTimeout(()=>location.href='login.html',900);
    })
  }

  const lf = document.getElementById('login-form');
  if(lf){
    lf.addEventListener('submit',async e=>{
      e.preventDefault();
      const fd = new FormData(lf);
      const res = await fetch('backend/login.php',{method:'POST',body:fd});
      const j = await res.json();
      showMsg(document.getElementById('login-msg'), j.message || (j.error?j.error:''), !j.error);
      if(!j.error) setTimeout(()=>location.href='dashboard.php',800);
    })
  }
});
