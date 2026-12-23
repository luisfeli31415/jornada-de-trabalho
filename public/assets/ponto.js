'use strict';
// Link de primeiro acesso: o PIN temporário vem no fragmento (#pin=), que não vai ao servidor.
// Preenche o campo e tira o PIN do endereço e do histórico.
{
  const m=location.hash.match(/^#pin=(\d{4,8})$/);
  if(m){
    history.replaceState(null,'',location.pathname+location.search);
    const pin=document.querySelector('.equipe-acesso input[name=password]');
    if(pin&&!pin.value){
      pin.value=m[1];
      const note=document.createElement('p');note.className='done pin-filled';note.setAttribute('role','status');
      note.textContent='Primeiro acesso: seus códigos e o PIN temporário já estão preenchidos. Toque em “Entrar e bater ponto”.';
      const form=pin.closest('form');form.parentNode.insertBefore(note,form);
      const go=form.querySelector('.punch-entry');if(go)go.focus();
    }
  }
}
// Link da empresa no celular: "lembrar códigos" já vem marcado (a pessoa pode desmarcar).
const remember=document.querySelector('[data-remember-default]');
if(remember&&window.matchMedia&&matchMedia('(pointer:coarse)').matches) remember.checked=true;
// Atalho na tela inicial: botão no Android (quando o navegador oferece) e instrução no iPhone.
const box=document.querySelector('[data-install]');
if(box){
  const btn=box.querySelector('[data-install-btn]'),ios=box.querySelector('[data-install-ios]');
  const standalone=(window.matchMedia&&matchMedia('(display-mode: standalone)').matches)||navigator.standalone;
  let deferred=null;
  if(!standalone){
    addEventListener('beforeinstallprompt',e=>{e.preventDefault();deferred=e;box.hidden=false;btn.hidden=false;});
    if(/iPhone|iPad|iPod/.test(navigator.userAgent)){box.hidden=false;ios.hidden=false;}
  }
  btn.addEventListener('click',async()=>{if(!deferred)return;deferred.prompt();await deferred.userChoice;deferred=null;box.hidden=true;});
}
