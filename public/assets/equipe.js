'use strict';
const teamCopy=document.querySelector('[data-team-copy]');
const teamLink=document.querySelector('[data-team-url]');
const teamStatus=document.querySelector('[data-team-status]');
// O gestor vê o endereço completo que vai mandar.
if(teamLink) teamLink.textContent=teamLink.href;
if(teamCopy&&teamLink&&teamStatus&&navigator.clipboard){
  teamCopy.hidden=false;
  teamCopy.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(teamLink.href);
      teamStatus.textContent='Link copiado. Agora é só colar no grupo da equipe.';
      teamCopy.textContent='✓ Copiado';teamCopy.classList.add('is-done');
      setTimeout(()=>{teamCopy.textContent='Copiar link';teamCopy.classList.remove('is-done');},2500);
    }
    catch { teamStatus.textContent='Não deu para copiar. Toque e segure em “Link da equipe” e escolha Copiar link.'; }
  });
}

const kit=null;
if(kit){
  const kitUrl=kit.querySelector('[data-kit-url]');
  const kitText=kit.querySelector('[data-kit-text]');
  const kitCopy=kit.querySelector('[data-kit-copy]');
  const kitStatus=kit.querySelector('[data-kit-status]');
  if(kitUrl) kitUrl.textContent=kitUrl.href;
  if(kitCopy&&kitText&&navigator.clipboard){
    kitCopy.hidden=false;
    kitCopy.addEventListener('click', async () => {
      try { await navigator.clipboard.writeText(kitText.textContent); kitStatus.textContent='Instruções copiadas, sem o PIN.'; }
      catch { kitStatus.textContent='Não deu para copiar. Selecione o texto acima e copie.'; }
    });
  }
}

const salaryOpen=document.querySelector('[data-salary-open]');
const salaryDialog=document.querySelector('[data-salary-dialog]');
const salaryFallback=document.querySelector('[data-salary-fallback]');
if(salaryOpen&&salaryDialog&&typeof salaryDialog.showModal==='function'){
  salaryOpen.hidden=false;
  if(salaryFallback) salaryFallback.hidden=true;
  salaryOpen.addEventListener('click',()=>salaryDialog.showModal());
}

// Conversão: convite da equipe e indicação via wa.me, com link absoluto montado no navegador. Nunca inclui PIN.
const teamWa=document.querySelector('[data-team-wa]');
if(teamWa&&teamLink){
  const msg='Oi! A partir de agora o ponto (entrada, intervalo e saída) é batido pelo celular. Para bater o ponto, abra este link:\n'+teamLink.href+'\n\nSalve o link ou adicione à tela inicial para usar todo dia. Seu código de colaborador e o PIN temporário eu te passo em particular.';
  teamWa.href='https://wa.me/?text='+encodeURIComponent(msg);
  teamWa.hidden=false;
}
const refer=document.querySelector('[data-refer]');
if(refer){
  refer.href='https://wa.me/?text='+encodeURIComponent('Uso o Jornada de trabalho para controlar os horários da equipe pelo celular e fechar o mês sem planilha. É grátis, oferecido pela Aegix: '+refer.href);
}

// Impressão (cartaz, resumo e demonstrativo) e conferência das horas digitadas nas regras da empresa.
const printBtn=document.querySelector('[data-print]');
if(printBtn){printBtn.hidden=false;printBtn.addEventListener('click',()=>window.print());}
document.querySelectorAll('[data-minutes]').forEach(input=>{
  const out=input.parentElement.querySelector('output');
  const show=()=>{
    // Mesmo formato do servidor: 8:00, 8h, 8h30 ou número (até 24 = horas; acima = minutos).
    const v=input.value.trim().toLowerCase().replace(/\s/g,'');let ok=true,n=0,m;
    if((m=v.match(/^(\d{1,2})(?::|h)(\d{1,2})?(?:m|min)?$/))){n=+m[1]*60+(+(m[2]||0));ok=+(m[2]||0)<60;}
    else if(/^\d{1,4}$/.test(v)){n=+v<=24?+v*60:+v;}else ok=false;
    if(n>1440) ok=false;
    input.parentElement.classList.toggle('off',ok&&n===0);
    if(out) out.textContent=!ok?'—':(n===0?'Folga':Math.floor(n/60)+'h'+String(n%60).padStart(2,'0'));
  };
  input.addEventListener('input',show);show();
});

// Pop-up do salário base: abre sem sair da tela; sem suporte a <dialog>, fica o formulário recolhível/link.
document.querySelectorAll('[data-dialog-open]').forEach(btn=>{
  const key=btn.dataset.dialogOpen,d=document.querySelector('dialog[data-dialog="'+key+'"]');
  if(!d||typeof d.showModal!=='function') return;
  btn.hidden=false;
  document.querySelectorAll('[data-dialog-fallback="'+key+'"]').forEach(el=>el.hidden=true);
  btn.addEventListener('click',()=>{d.showModal();const f=d.querySelector('input[name=salary]');if(f)f.focus();});
});
document.querySelectorAll('dialog.salary-dialog:not(.access-dialog)').forEach(d=>d.addEventListener('click',e=>{if(e.target===d)d.close();}));

// Pop-up do acesso emitido: abre sozinho; não fecha por clique fora nem Esc, para o PIN não se perder.
const access=document.querySelector('[data-access-dialog]');
if(access){
  const reopen=document.querySelector('[data-access-reopen]');
  if(typeof access.showModal==='function'){
    access.close();access.showModal();
    access.addEventListener('cancel',e=>e.preventDefault());
    access.addEventListener('close',()=>{if(reopen){reopen.hidden=false;reopen.focus();}});
    if(reopen) reopen.addEventListener('click',()=>{reopen.hidden=true;access.showModal();});
  }
  const copy=access.querySelector('[data-access-copy]'),text=access.querySelector('[data-access-text]'),status=access.querySelector('[data-access-status]');
  const wa=access.querySelector('[data-access-wa]');
  if(wa) wa.addEventListener('click',()=>{status.textContent='Escolha a conversa de '+(access.querySelector('h2').textContent.replace('Envie o acesso a ',''))+' no WhatsApp e envie.';});
  if(copy&&text&&navigator.clipboard){
    copy.hidden=false;
    copy.addEventListener('click',async()=>{
      try{await navigator.clipboard.writeText(text.textContent);status.textContent='Mensagem copiada. Cole na conversa particular com a pessoa.';copy.textContent='✓ Copiada';}
      catch{status.textContent='Não deu para copiar. Abra “Ver a mensagem” e copie o texto.';}
    });
  }
}
