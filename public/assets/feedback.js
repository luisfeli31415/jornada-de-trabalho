'use strict';
// Caixa de feedback: com suporte a <dialog>, o formulário do rodapé abre num pop-up; sem suporte, fica o recolhível.
{
  const box=document.querySelector('[data-feedback-box]');
  const form=box&&box.querySelector('[data-feedback-form]');
  const probe=document.createElement('dialog');
  if(box&&form&&typeof probe.showModal==='function'){
    const d=document.createElement('dialog');
    d.className='salary-dialog feedback-dialog';d.setAttribute('aria-labelledby','fb-title');
    d.innerHTML='<div class="salary-dialog-head"><span class="folio">Fale com a Aegix</span><h2 id="fb-title">Sugestão ou problema</h2><p>Leva menos de um minuto. A gente lê todos os recados.</p></div>';
    d.appendChild(form);
    const close=document.createElement('form');close.method='dialog';close.className='dialog-close';
    close.innerHTML='<button class="ghost">Cancelar</button>';d.appendChild(close);
    document.body.appendChild(d);
    const open=document.createElement('button');open.type='button';open.className='feedback-open';open.textContent='Enviar sugestão ou problema';
    box.replaceWith(open);
    open.addEventListener('click',()=>{d.showModal();const t=form.querySelector('textarea');if(t)t.focus();});
    if(box.hasAttribute('data-feedback-again')) d.showModal();
    d.addEventListener('click',e=>{if(e.target===d)d.close();});
  }
  if(form) form.addEventListener('submit',()=>{const b=form.querySelector('button');if(b){b.disabled=true;b.textContent='Enviando…';}});
}
