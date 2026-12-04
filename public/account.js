const base = document.body.dataset.base;
const province = document.querySelector('#province');
const ville = document.querySelector('#ville');
const refresh = document.querySelector('#refresh-cities');
let cityRequest;
if (province && ville) {
  refresh.hidden = true;
  province.addEventListener('change', async () => {
    cityRequest?.abort();
    const controller = new AbortController(); cityRequest = controller;
    const status = document.querySelector('#city-status');
    ville.replaceChildren(new Option('Choisir une ville', ''));
    ville.disabled = true;
    status.textContent = '';
    if (!province.value) { ville.disabled = false; return; }
    status.textContent = 'Chargement…';
    try {
      const response = await fetch(base + '/api/cities', {method:'POST', body:new URLSearchParams({province_id:province.value}), signal:controller.signal});
      if (!response.ok) throw new Error('API');
      const rows = await response.json();
      if (!Array.isArray(rows)) throw new Error('Format');
      rows.forEach(c => ville.add(new Option(c.name, c.id)));
      status.textContent = rows.length ? '' : 'Aucune ville disponible.';
      refresh.hidden = true;
    } catch (err) { if(err.name !== 'AbortError') {status.textContent='Impossible de charger les villes. Utilise le bouton pour réessayer.'; refresh.hidden=false;} }
    finally { if(cityRequest===controller) ville.disabled=false; }
  });
}
document.querySelectorAll('[data-toggle]').forEach(button => {
  button.hidden=false;
  button.addEventListener('click',()=>{const field=document.getElementById(button.dataset.toggle);field.type=field.type==='password'?'text':'password';button.textContent=field.type==='password'?'Afficher le mot de passe':'Masquer le mot de passe';});
});
const form=document.querySelector('#register');
if(form){
  const password=form.elements.password, confirmation=form.elements.confirmation, status=document.querySelector('#password-status');
  let timer, request;
  const match=()=>confirmation.setCustomValidity(confirmation.value && confirmation.value!==password.value?'Les mots de passe ne correspondent pas.':'');
  confirmation.addEventListener('input',match);
  password.addEventListener('input',()=>{match(); clearTimeout(timer); request?.abort(); status.textContent='8 caractères minimum, 72 octets maximum.'; timer=setTimeout(async()=>{const controller=new AbortController();request=controller;try {const r=await fetch(base+'/api/account/password/validate',{method:'POST',body:new URLSearchParams({password:password.value,jeton:form.elements.jeton.value}),signal:controller.signal});if(!r.ok)throw new Error();const data=await r.json();status.textContent=data.valid?'Mot de passe conforme.':'Mot de passe : vérifie la longueur minimale et maximale.';}catch(err){if(err.name!=='AbortError')status.textContent='Validation en direct indisponible. Le serveur vérifiera à la soumission.';}},300);});
}
