// Botão Mostrar/Ocultar em todos os campos de senha e PIN.
document.querySelectorAll('input[type=password]').forEach(input=>{
  const btn=document.createElement('button');
  btn.type='button';btn.className='pw-toggle';btn.textContent='Mostrar';
  btn.setAttribute('aria-pressed','false');
  btn.setAttribute('aria-label',input.inputMode==='numeric'?'Mostrar PIN':'Mostrar senha');
  btn.addEventListener('click',()=>{
    const show=input.type==='password';
    input.type=show?'text':'password';
    btn.textContent=show?'Ocultar':'Mostrar';
    btn.setAttribute('aria-pressed',String(show));
    input.focus();
  });
  const wrap=document.createElement('span');wrap.className='pw-wrap';
  input.parentNode.insertBefore(wrap,input);wrap.appendChild(input);wrap.appendChild(btn);
});
