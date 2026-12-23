<?php header('Content-Type: text/css; charset=utf-8'); header('X-Robots-Tag: noindex'); header('Cache-Control: public, max-age=3600'); ?>
:root{--navy:#08224b;--navy2:#10479f;--blue:#075be0;--ink:#102a50;--muted:#475c7c;--line:#dae3f2;--bg:#f1f5fb;--ok:#0d7a4f;--okbg:#ddf5ea;--bad:#9a3b00;--badbg:#ffedc8}
*{box-sizing:border-box}
html{-webkit-text-size-adjust:100%}
body{margin:0;background:var(--bg);color:var(--ink);font:1rem/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main,nav,.foot p{max-width:1080px;margin:auto;padding:1rem}
a{color:var(--blue);font-weight:700}
a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,summary:focus-visible{outline:3px solid #ffb703;outline-offset:2px}
.skip{position:absolute;left:-999px}.skip:focus{left:1rem;top:1rem;background:white;padding:.5rem;z-index:2}
h1,h2,h3{line-height:1.2;letter-spacing:-.02em;margin:.2em 0 .5em}
h1{font-size:clamp(1.6rem,4vw,2.3rem)}h2{font-size:1.35rem}h3{font-size:1.1rem}
.top{background:var(--navy);color:white}
.top nav{display:flex;gap:1rem;justify-content:space-between;align-items:center;flex-wrap:wrap}
.top a{color:white;text-decoration:none}.brand{font-size:1.1rem}
.links{display:flex;gap:1rem;flex-wrap:wrap}.links a{font-weight:600;opacity:.92}.links a:hover{opacity:1;text-decoration:underline}
section,details{background:white;border-radius:16px;padding:clamp(1rem,3vw,1.75rem);margin:1rem 0;overflow-wrap:anywhere;box-shadow:0 5px 24px #102a500d}
section details{box-shadow:none;border:1px solid var(--line);padding:.75rem 1rem;margin:.75rem 0}
summary{color:var(--blue);font-weight:700;cursor:pointer}
details[open]>summary{margin-bottom:.5rem}
.narrow{max-width:480px;margin:1.5rem auto}
.hero{background:linear-gradient(115deg,var(--navy),var(--navy2));color:white;padding:clamp(1.5rem,6vw,4rem)}
.hero h1{font-size:clamp(2rem,6vw,4rem);line-height:1.05;letter-spacing:-.045em;margin:.3em 0}
.lead{font-size:1.15rem;max-width:40em;opacity:.95}
.eyebrow{text-transform:uppercase;letter-spacing:.1em;font-size:.78rem;font-weight:700;margin:0;opacity:.8}
.actions{display:flex;gap:.75rem;flex-wrap:wrap}
.grid{display:flex;gap:1rem;flex-wrap:wrap;align-items:stretch}.grid>section{flex:1 1 320px;min-width:0;margin:0}
.ticks{padding-left:1.2rem}.ticks li,.steps li{margin:.4rem 0}
.muted{color:var(--muted);font-size:.93rem}
form{margin:.75rem 0}
form.stack{display:grid;gap:.85rem}
form.inline{display:flex;flex-wrap:wrap;gap:.75rem;align-items:end}
form.inline label{flex:1 1 180px}form.inline label:has(.short){flex:0 1 110px}
label{display:block;font-weight:600;font-size:.93rem}
input,select{display:block;width:100%;margin-top:.25rem;font:inherit;padding:.6rem .7rem;border:1px solid #879bb7;border-radius:8px;background:white;color:inherit;min-height:44px}
button,.btn{display:inline-block;font:inherit;font-weight:700;background:var(--blue);color:white;border:2px solid var(--blue);border-radius:10px;padding:.65rem 1.1rem;cursor:pointer;text-decoration:none;min-height:44px}
button:hover,.btn:hover{filter:brightness(1.08)}
.ghost{background:white;color:var(--blue)}
.hero .btn{background:white;color:var(--navy);border-color:white}.hero .btn.ghost{background:transparent;color:white}
.row{display:flex;gap:.75rem;flex-wrap:wrap;align-items:center}.row form{margin:.25rem 0}
.head{display:flex;gap:1rem;justify-content:space-between;align-items:flex-start;flex-wrap:wrap}.head h1,.head h3{margin:0}
.warn,.secret,.notice,.done{padding:.85rem 1rem;border-radius:10px;overflow-wrap:anywhere}
.warn{background:var(--badbg);color:#6a3800}
.done{background:var(--okbg);color:var(--ok);font-weight:600}
.secret{background:#e5f0ff;border:2px dashed var(--blue);color:var(--navy);font-family:ui-monospace,Menlo,Consolas,monospace;font-size:1.02rem}
.notice{background:#eef3fb;color:var(--muted);font-size:.9rem}
.result{display:grid;gap:.2rem;background:#e5f0ff;border-radius:12px;padding:1rem;margin:1rem 0}.result strong{font-size:1.8rem;color:var(--navy)}
.badge{display:inline-block;padding:.1rem .55rem;border-radius:99px;font-size:.82rem;font-weight:700}
.badge.ok{background:var(--okbg);color:var(--ok)}.badge.bad{background:var(--badbg);color:var(--bad)}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.75rem;margin:1rem 0}
.stat{border:1px solid var(--line);border-radius:12px;padding:.75rem 1rem;display:grid}
.stat span{color:var(--muted);font-size:.85rem}.stat strong{font-size:1.45rem}.stat small{color:var(--muted)}
.estimate{background:#f6f9ff;border-left:4px solid var(--blue);padding:.75rem 1rem;border-radius:8px}
.estimate p{margin:.25rem 0;font-size:.93rem}
table{width:100%;border-collapse:collapse;font-size:.93rem}
th,td{text-align:left;padding:.5rem;border-bottom:1px solid var(--line);vertical-align:top}
th{font-size:.82rem;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
td.num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
tr.pending td{background:#fff8ea}
.scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}.scroll table{min-width:640px}.badge,td:first-child{white-space:nowrap}
.months{display:flex;gap:1rem;flex-wrap:wrap;font-size:.93rem}
.versions{font-size:.93rem}
.punch .clock{display:grid;justify-items:center;gap:.1rem;background:var(--navy);color:white;border-radius:14px;padding:1rem;text-align:center}
.punch .clock strong{font-size:3rem;line-height:1;font-variant-numeric:tabular-nums}
.punch .clock span{font-size:.88rem;opacity:.85}
.punches{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.75rem}
.punches form{margin:0}.punches button{width:100%;min-height:64px;font-size:1.05rem}
.today{padding-left:1.4rem}.today li{margin:.25rem 0}
.company{border-left:4px solid var(--navy2)}
.foot{color:var(--muted);font-size:.85rem;border-top:1px solid var(--line);margin-top:2rem}
.foot a{color:var(--blue)}
/* Sprint 07: landing, cadastro livre e primeiros passos */
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.top .nav-cta{background:white;color:var(--navy);padding:.15rem .7rem;border-radius:8px;opacity:1}
.hero a:not(.btn){color:white}
.hero-grid{display:grid;gap:1.5rem;align-items:center}
@media (min-width:860px){.hero-grid{grid-template-columns:1.35fr 1fr}}
.hero .cta{font-size:1.15rem;padding:.85rem 1.5rem;box-shadow:0 6px 20px #0003}
.alt{display:flex;gap:.75rem;flex-wrap:wrap;margin:.75rem 0}
.btn small{display:block;font-size:.8rem;font-weight:500;opacity:.9}
.hint{font-size:.95rem;margin:.5rem 0 0}
.preview{margin:0;border:2px dashed #ffffff8c;border-radius:16px;padding:1rem;background:repeating-linear-gradient(135deg,#ffffff12 0 12px,#ffffff06 12px 24px)}
.preview figcaption{font-size:.88rem;margin-bottom:.6rem}
.tag{display:inline-block;text-transform:uppercase;letter-spacing:.08em;font-size:.72rem;font-weight:800;padding:.1rem .5rem;border-radius:6px;background:#ffb703;color:#2b1d00;margin-right:.35rem}
.mock{background:#ffffffe6;color:var(--ink);border-radius:12px;padding:.75rem 1rem;filter:grayscale(.35)}
.mock-title{margin:0 0 .4rem;font-weight:700;font-size:.9rem;color:var(--muted)}
.mock ul{list-style:none;margin:0;padding:0;display:grid;gap:.4rem}
.mock li{display:grid;grid-template-columns:1fr auto auto;gap:.6rem;align-items:center;font-size:.9rem;border-top:1px solid var(--line);padding-top:.4rem}
.mock em{font-style:normal;font-size:.78rem;font-weight:700;padding:.05rem .45rem;border-radius:99px}
.mock em.ok{background:var(--okbg);color:var(--ok)}.mock em.pend{background:var(--badbg);color:var(--bad)}
.mock span{color:var(--muted)}
.steps3{list-style:none;padding:0;margin:0;display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))}
.steps3 li{border:1px solid var(--line);border-radius:14px;padding:1rem}
.steps3 h3{margin:.5rem 0 .25rem}.steps3 p{margin:0;color:var(--muted);font-size:.95rem}
.n{display:inline-grid;place-items:center;width:2.2rem;height:2.2rem;border-radius:50%;background:var(--blue);color:white;font-weight:800}
fieldset.choices{border:1px solid var(--line);border-radius:10px;padding:.5rem .85rem .75rem;margin:0;display:flex;flex-wrap:wrap;gap:.25rem 1.25rem;align-items:center}
.choices legend{font-weight:600;font-size:.93rem;padding:0 .25rem}
.choices .opt{display:flex;align-items:center;gap:.45rem;min-height:44px;font-size:1rem}
input[type=radio]{display:inline-block;width:1.25rem;height:1.25rem;min-height:0;margin:0;accent-color:var(--blue)}
.choices .other{flex:1 1 100%;font-weight:500}
.result .total{font-size:clamp(2rem,7vw,2.6rem);line-height:1.1}
.breakdown{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.5rem;margin:.5rem 0}
.breakdown div{background:white;border-radius:8px;padding:.5rem .7rem}
.breakdown dt{font-size:.8rem;color:var(--muted)}.breakdown dd{margin:0;font-weight:700}
.example{border:2px dashed #9fb3d1;border-radius:12px;padding:.75rem 1rem;color:var(--muted);margin:1rem 0;background:repeating-linear-gradient(135deg,#f6f9ff 0 10px,white 10px 20px)}
.example p{margin:.35rem 0 0}.example b{color:var(--ink)}
.aegix{border-top:1px solid var(--line);padding-top:.6rem;font-size:.9rem;color:var(--muted)}
.info{background:#eef3fb;border-left:4px solid var(--blue);padding:.85rem 1rem;border-radius:10px;color:var(--ink)}
.info ul{margin:.35rem 0 0;padding-left:1.2rem}.info li{margin:.2rem 0}
.code{font-family:ui-monospace,Menlo,Consolas,monospace;font-weight:700;letter-spacing:.06em;background:#e5f0ff;color:var(--navy);padding:.05rem .4rem;border-radius:6px;-webkit-user-select:all;user-select:all}
.codebox{display:grid;gap:.3rem;background:var(--navy);color:white;border-radius:14px;padding:1rem 1.25rem;margin:.5rem 0 1rem}
.codebox>span:first-child{font-size:.88rem;opacity:.9}
.codebox .code{font-size:clamp(1.7rem,7vw,2.5rem);background:transparent;color:white;padding:0;justify-self:start}
.codebox small{opacity:.9}
.welcome{border-left:4px solid var(--blue)}
.checklist{list-style:none;padding:0;margin:0;display:grid;gap:.6rem}
.checklist li{display:flex;gap:.75rem;align-items:flex-start;border:1px solid var(--line);border-radius:12px;padding:.75rem}
.checklist .mark{flex:none;width:1.9rem;height:1.9rem;border-radius:50%;display:grid;place-items:center;border:2px solid var(--blue);color:var(--blue);font-weight:800}
.checklist li.done .mark{background:var(--ok);border-color:var(--ok);color:white}
.people{list-style:none;padding:0;margin:.5rem 0 1rem;display:grid;gap:.6rem}
.people>li{border:1px solid var(--line);border-radius:12px;padding:.75rem 1rem}
.people .who{display:flex;flex-wrap:wrap;gap:.25rem .75rem;align-items:center;justify-content:space-between}
.people .acts{margin:.35rem 0}
.people details{margin:.4rem 0 0;padding:.5rem .75rem}
@media (max-width:600px){main{padding:.6rem}.links{gap:.75rem;font-size:.92rem}.hide-sm{display:none}.alt .btn{flex:1 1 140px}.hero .cta{display:block;text-align:center}}
@media print{.scroll table{min-width:0}.top,.skip,form,details,.row,.btn,.months,.screen-only,.foot{display:none!important}body,section{background:white;box-shadow:none}section{padding:0}.scroll{overflow:visible}tr.pending td{background:none}.stat{break-inside:avoid}}

/* Sprint 08 — ação rápida no celular, códigos lembrados sob escolha explícita. */
.equipe-acesso .punch-entry,.punch-primary button{min-height:54px;width:100%;font-size:1.13rem}
.punch-primary{max-width:31rem;margin:.5rem 0 1rem}
.punch h1{margin-bottom:.3rem}.punch-next{margin:.4rem 0 .6rem}.punch-other summary{cursor:pointer}
.remember-choice{display:flex;gap:.65rem;align-items:center;min-height:44px}
.remember-choice input{display:inline-block;width:1.25rem;height:1.25rem;min-height:0;margin:0;accent-color:var(--blue)}
.equipe-codigos{margin:0}.equipe-codigos label{margin-top:.55rem}.remember-clear{margin:.6rem 0}

.punch-ident{font-size:.95rem;margin:.4rem 0 .65rem}.punch-ident span{color:#455a78}
.team-copy[hidden]{display:none}.team-share p:first-child{margin-top:0}.team-share output:empty,.team-share [data-team-status]:empty{display:none}

[data-salary-open][hidden],[data-salary-fallback][hidden]{display:none}
[data-salary-dialog]{max-width:min(36rem,calc(100vw - 2rem));max-height:calc(100dvh - 2rem);overflow:auto;border:1px solid #b5c7e2;border-radius:16px;padding:1.25rem;color:#102342}
[data-salary-dialog]::backdrop{background:#091831aa}
.salary-card{border:1px solid #c4d6ef;border-radius:12px;padding:1rem}.salary-lines div{display:flex;justify-content:space-between;gap:.75rem;padding:.45rem 0;border-bottom:1px solid #d0dded}.salary-lines dd{margin:0;font-weight:700;text-align:right;white-space:nowrap}.salary-total{background:#e9f1ff;padding:.55rem!important}

/* Sprint 09 — polimento visual (PARECER_CODEX_UX). Somente apresentação. */
/* 1. Cabeçalho compacto fora da home; links e “sair/acesso” continuam visíveis. */
.pg-app .top nav{padding:.375rem 1rem;gap:.25rem 1rem;flex-wrap:wrap}
.pg-app .top .brand{display:inline-flex;align-items:center;min-height:44px;font-size:1rem}
.pg-app .links{gap:.25rem 1.1rem;font-size:.9rem}
.pg-app .links a{display:inline-flex;align-items:center;min-height:44px;font-weight:500;opacity:.88}
.pg-app .links a:hover,.pg-app .links a:focus-visible{opacity:1}
.pg-app .top .nav-cta{background:transparent;color:white;padding:0;border-radius:0;opacity:.88}
.pg-app main{padding-top:.75rem}
.pg-app main>section:first-child{margin-top:0}
/* Ponto: identificação, horário e marcação mais próximos; botão principal 54 px mantido. */
.punch h1{margin:0 0 .2rem}
.punch-ident{margin:.2rem 0 .45rem}.punch-ident span{color:#3f5474}
.punch-next{margin:.3rem 0 .45rem}
.punch .clock{padding:.7rem 1rem}
.punch-primary{margin:.35rem 0 .75rem}
.equipe-acesso .punch-entry,.punch-primary button{min-height:54px}

/* 2. Primeiros passos mais compacto. */
.welcome h2,.welcome h3{margin-bottom:.35rem}
.codebox{padding:.7rem 1rem;margin:.35rem 0 .75rem;gap:.15rem}
.codebox .code{font-size:clamp(1.5rem,6vw,1.75rem);line-height:1.15}
.checklist{gap:.4rem}
.checklist li{padding:.5rem .7rem;gap:.6rem;align-items:center}
.checklist .mark{width:1.6rem;height:1.6rem;font-size:.85rem}
.checklist li.done{background:#f2faf6;color:var(--ink);font-weight:400;border-color:#cfe9dc}
.checklist li.done .mark{background:var(--ok);border-color:var(--ok);color:white}
.checklist li p{margin:.1rem 0 0}

/* Filtros: faixa neutra em grade, rótulos alinhados. */
form.month-filter{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.6rem .75rem;align-items:end;background:#f5f8fd;border:1px solid var(--line);border-radius:12px;padding:.75rem}
form.month-filter label{min-width:0;align-self:end}
form.month-filter button,form.month-filter .btn{width:100%;align-self:end}
@media (max-width:600px){form.month-filter{grid-template-columns:repeat(2,minmax(0,1fr));padding:.6rem;gap:.5rem}form.month-filter label{font-size:.88rem}}
@media (max-width:330px){form.month-filter{grid-template-columns:1fr}}

/* Pendências: seminegrito + marcador âmbar com forma (não depende só da cor). */
tr.pending td{font-weight:600}
tr.pending td:first-child{box-shadow:inset 4px 0 0 #c77700}
.badge.bad{border:1px solid #e0a23a}
.badge.bad::before{content:"";display:inline-block;width:.55em;height:.55em;margin-right:.35em;background:#c77700;clip-path:polygon(50% 0,100% 100%,0 100%);vertical-align:.05em}

/* Números tabulares em painéis e tabelas. */
.stat strong,td.num,.result strong{font-variant-numeric:tabular-nums}

/* 3. Demonstrativo: tempo | remuneração | total estimado. */
.salary-card{padding:1rem 1.1rem}
.salary-lines{margin:0}
.salary-lines div{align-items:baseline;padding:.5rem 0}
.salary-lines dt{flex:1 1 auto;min-width:0;color:var(--ink)}
.salary-lines dd{font-variant-numeric:tabular-nums;text-align:right;white-space:nowrap;flex:none}
/* Divisor + 16 px entre as linhas de horas (1–2) e as de valores (3+). */
.salary-lines div:nth-child(2){border-bottom:2px solid #b9cbe6}
.salary-lines div:nth-child(3){margin-top:16px}
.salary-lines .salary-total{margin-top:.6rem;border-bottom:0;border-radius:10px;background:#e9f1ff;padding:.7rem .8rem!important;align-items:center}
.salary-total dt{font-weight:700;color:var(--navy)}
.salary-total dd{font-size:1.375rem;line-height:1.2;color:var(--navy)}
@media (max-width:600px){[data-salary-dialog]{padding:1rem;max-width:calc(100vw - 1.25rem)}.salary-card{padding:.8rem}.salary-lines div{padding:.4rem 0}.salary-lines dt{font-size:.93rem}}

/* Celular: cabeçalho em até duas faixas de 44 px. */
@media (max-width:600px){
.pg-app .top nav{padding:.25rem .5rem;gap:0 .75rem}
.pg-app .links{gap:0 .75rem;font-size:.85rem}
.punch .clock strong{font-size:2.5rem}
}
@media print{.checklist li.done{background:none}tr.pending td:first-child{box-shadow:none}.salary-total{background:none!important}}

/* Atalhos do aplicativo e documento administrativo, sem misturar com aquisição da landing. */
#ponto,#jornada-mensal,#equipe,#demonstrativo{scroll-margin-top:.6rem}
.document-actions{display:flex;flex-wrap:wrap;align-items:center;gap:.15rem .85rem;color:var(--muted);margin:0 0 .6rem!important;font-size:.88rem}
.document-actions a{display:inline-flex;align-items:center;min-height:44px}
.pg-doc main{max-width:52rem}
@media(max-width:600px){.pg-doc .salary-card .warn{padding:.55rem .65rem;font-size:.9rem}.pg-doc .salary-lines .salary-total dd{font-size:1.24rem}}

/* Sprint 10 — o mês da equipe primeiro, com valores financeiros fora desta área. */
.team-glance{background:linear-gradient(140deg,#edf4ff,#fafcfe);border:1px solid #c8d9f0;padding:1rem 1.1rem}
.team-glance .head{margin:0 0 .45rem;align-items:flex-end}
.team-glance h2,.team-glance .eyebrow,.team-glance .head .muted{margin:.15rem 0}
.team-glance-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:.5rem}
.team-glance-grid .stat{min-width:0;padding:.65rem .75rem}
.team-glance-actions,.team-person-actions,.team-filters{display:flex;gap:.45rem;flex-wrap:wrap}
.team-month-list{display:grid;gap:.55rem;margin:.65rem 0}
.team-month-list .team-person{margin:0;padding:.45rem .7rem}
.team-person summary{display:grid;grid-template-columns:minmax(0,1fr) auto auto;align-items:center;min-height:44px;gap:.45rem;cursor:pointer}
.team-person summary::-webkit-details-marker{display:none}.team-person summary::marker{content:""}
.team-name{overflow-wrap:anywhere}.team-name::before{content:"›";display:inline-block;margin-right:.4rem;color:var(--blue)}
.team-person[open] .team-name::before{transform:rotate(90deg)}
.team-person.has-pending{border-left:4px solid #b96d00}
.team-row-metric{color:var(--muted);font-variant-numeric:tabular-nums;font-size:.88rem}
.team-person-detail p{margin:.4rem 0}
.team-filters a{display:inline-flex;align-items:center;min-height:44px;padding:0 .7rem;border-radius:9px;background:#f2f6fd}
.team-filters a[aria-current]{font-weight:700;border:1px solid var(--blue)}
#resumo-equipe,#equipe-mensal,#corrigir-marcacoes,tr[id^="dia-"]{scroll-margin-top:.75rem}
tr[id^="dia-"]:target td{outline:1px solid #a76b00;outline-offset:-1px}
@media(max-width:600px){
 .team-glance{padding:.75rem}.team-glance-grid .stat{padding:.45rem}.team-glance-grid .stat strong{font-size:clamp(1rem,5vw,1.42rem)}.team-glance-grid .stat span,.team-glance-grid .stat small{font-size:.7rem}
 .team-person summary{grid-template-columns:minmax(0,1fr) auto}.team-person summary>.team-row-metric{grid-row:2;text-indent:.9rem}
 .team-glance-actions .btn{padding-inline:.6rem;font-size:.85rem}
}
@media(max-width:340px){.team-glance-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}

/* Sprint 11 */
.pg-app .narrow{padding:1rem;margin:0 auto;line-height:1.35}
.narrow h1{font-size:1.65rem;margin:0}
.narrow p{margin:.45rem 0;font-size:.94rem}
.narrow form.stack{gap:.45rem}
.narrow input:not([type=checkbox]){padding:.45rem .65rem;margin-top:.12rem}
.narrow a,.pin-panel summary,.narrow summary{display:inline-flex;align-items:center;min-height:44px}
.narrow .equipe-codigos{padding:0 .6rem}
.equipe-acesso input[type=password]{font-size:1.2rem;border:2px solid var(--blue)}
.forgot{font-weight:700}
.pin-panel{padding:0 .8rem;margin:.25rem 0;border:1px solid var(--blue)}
.pin-panel summary{color:var(--blue);font-weight:700}
.pin-panel form{margin-bottom:.6rem}
.hero{padding:clamp(1rem,3vw,2rem);background:linear-gradient(125deg,#071f42,#114f9e)}
.hero h1{font-size:clamp(1.9rem,4vw,3rem);margin:.2em 0}
.hero .lead,.hero .actions,.hero .alt{margin:.55rem 0}
.hero .alt{align-items:center}
.hero .secondary small{display:block}
.hero .hint a{display:inline-flex;align-items:center;min-height:44px;font-weight:700;text-underline-offset:4px}
#calculadora{border-top:5px solid var(--blue);scroll-margin-top:.5rem}
#calculadora meter{width:9rem;max-width:100%;height:1.4rem;vertical-align:middle}
#calculadora fieldset,#calculadora label{min-width:0}
#calculadora .example{margin:.5rem 0;padding:.6rem}
@media(min-width:900px){
 #calculadora form{grid-template-columns:1fr 1fr 2fr;align-items:start}
 #calculadora button{grid-column:1/-1}
 .ticks{display:grid;grid-template-columns:1fr 1fr;gap:.5rem 2rem}
}
@media(max-width:600px){
 .top nav{padding:.35rem .6rem;gap:0}
 .top .links{gap:0 .65rem;font-size:.85rem}
 .top .links a{display:inline-flex;align-items:center;min-height:44px}
 .hero .cta{padding:.7rem .4rem;font-size:1rem}
 .hero .lead{font-size:1rem}
 .hero-grid{gap:.6rem}
 .narrow .remember-choice{font-size:.9rem}
}
@media(min-width:760px) and (max-height:800px){
 .narrow:has(input[name=confirm]){max-width:680px}
 .narrow form:has(input[name=confirm]){grid-template-columns:1fr 1fr;align-items:end}
 .narrow form:has(input[name=confirm]) label:first-of-type,
 .narrow form:has(input[name=confirm]) button{grid-column:1/-1}
}
@media(max-width:420px){
 .pg-app .links,.pg-home .links{gap:0 .55rem;font-size:.8rem}
 .hero .preview{padding:.6rem}
 .mock{padding:.6rem}
 .mock li{font-size:.8rem;gap:.35rem}
}

.sheet {overflow-wrap:anywhere;font-variant-numeric:tabular-nums}
.sheet tr:last-child td {font-weight:bold}
@media print {
 @page {size:A4 portrait;margin:10mm}
 body.pg-doc, .pg-doc main, .pg-doc section.print {margin:0;padding:0;max-width:none;border:none;color:black}
 .pg-doc section.print:has(.sheet) {font:9pt/1.2 Arial,sans-serif}
 .sheet h1 {font:700 14pt/1.1 Arial,sans-serif;margin:0}
 .sheet p,.print:has(.sheet) .eyebrow {margin:1.5mm 0;color:black;font-size:9pt}
 .sheet table {font:8.5pt/1.2 Arial,sans-serif}
 .sheet th,.sheet td {padding:1.25mm .65mm;color:black;border-bottom:.2mm solid #aaa;white-space:nowrap}
 .sheet td:nth-child(3) {white-space:normal;overflow-wrap:anywhere}
 .sheet tr {break-inside:avoid}
}

/* Rodada de design (2026-12): documentos e cartaz com acabamento de papel, na tela e na impressão */
.sheet-head{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding-bottom:.55rem;margin-bottom:1rem;border-bottom:3px solid #102957;font:700 .7rem/1.2 ui-monospace,monospace;letter-spacing:.12em;text-transform:uppercase;color:#102957;position:relative}
.sheet-head:after{content:"";position:absolute;left:0;right:0;bottom:-7px;height:3px;background:linear-gradient(90deg,#ffbf69 34%,#ff927f 34% 67%,#55cdbb 67%)}
.sheet-brand{display:inline-flex;align-items:center;gap:.5rem;letter-spacing:.04em;text-transform:none;font:700 .95rem system-ui,sans-serif}
.sheet-mark{width:16px;height:16px;flex:0 0 auto}
.sheet h1,.print.salary-card h1{font:normal 1.9rem/1.1 Georgia,serif;letter-spacing:-.02em;margin:.2rem 0}
.sheet-meta{color:#4a5a73;margin:.2rem 0 .8rem}
.sheet-sum{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:.5rem;margin:.8rem 0 1rem}
.sheet-sum div{border:1px solid #d3dae6;border-top:4px solid #102957;border-radius:6px;padding:.45rem .6rem}
.sheet-sum div.is-pending{border-top-color:#e57537;background:#fff6ea}
.sheet-sum dt{font:700 .62rem/1.3 ui-monospace,monospace;text-transform:uppercase;letter-spacing:.08em;color:#5a6780}
.sheet-sum dd{margin:.1rem 0 0;font:normal 1.25rem Georgia,serif;font-variant-numeric:tabular-nums}
.sheet thead th{background:#102957;color:#fff;border:0}
.sheet tbody tr:nth-child(even) td{background:#f4f6fa}
.sheet tr.is-pending td{background:#fff1dc!important}
.sheet tbody tr:last-child>*{border-top:2px solid #102957;background:#e8edf7}
.sheet-sign{display:grid;grid-template-columns:1fr 1fr;gap:3rem;margin-top:2.5rem}
.sheet-sign p{border-top:1px solid #333;padding-top:.35rem;text-align:center;font-size:.8rem;color:#333}
.sheet-foot{margin-top:1rem;padding-top:.5rem;border-top:1px solid #d3dae6;font-size:.72rem;color:#6b778c}
.print.salary-card .salary-lines div{border-bottom:1px dotted #9aa6ba}
.print.salary-card .salary-total{background:#102957!important;color:#fff;border-radius:6px}
.print.salary-card .salary-total :is(dt,dd){color:#fff}
@media screen{
 .pg-doc{background:#e9edf3}
 .pg-doc section.print{max-width:210mm;margin:1rem auto;padding:14mm 13mm;background:#fff;border-radius:4px;box-shadow:0 18px 40px #08224b26}
 .pg-doc .document-actions{max-width:210mm;margin:1rem auto 0!important}
 .document-actions button{min-height:40px;padding:.4rem 1rem}
}
/* Cartaz da equipe (QR code) */
.cartaz{background:none!important;box-shadow:none!important;padding:0!important}
.cartaz .document-actions{max-width:190mm;margin:0 auto .75rem!important;color:#d4def4}
.cartaz .document-actions a{color:#ffcf84}
.cartaz-folha{max-width:190mm;margin:0 auto;text-align:center;background:#fff;color:#102245;border-radius:12px;padding:12mm 12mm 9mm;border-top:7mm solid #102957;position:relative;box-shadow:0 18px 40px #020b2240}
.cartaz-folha:before{content:"";position:absolute;left:0;right:0;top:0;height:2.2mm;background:linear-gradient(90deg,#ffbf69 34%,#ff927f 34% 67%,#55cdbb 67%)}
.cartaz-kicker{font:700 .85rem ui-monospace,monospace;letter-spacing:.16em;text-transform:uppercase;color:#214fce}
.cartaz-folha h1{font:normal clamp(2.6rem,7vw,4.4rem)/1 Georgia,serif;letter-spacing:-.04em;margin:.35rem 0;color:#102245}
.cartaz-loja{font:700 1.3rem system-ui,sans-serif;margin:0 0 .5rem}
.cartaz-folha .qr{display:block;width:min(105mm,80vw);height:auto;aspect-ratio:1;margin:5mm auto;border:1px solid #d9e1ef;border-radius:10px}
.cartaz-folha ol{text-align:left;max-width:120mm;margin:0 auto;padding-left:1.4rem;font-size:1.1rem;line-height:1.7}
.cartaz-url{font:.85rem ui-monospace,monospace;color:#5a6780;overflow-wrap:anywhere;margin:5mm 0 1mm}
.cartaz-marca{font:700 .75rem ui-monospace,monospace;letter-spacing:.14em;text-transform:uppercase;color:#214fce;margin:0}
@media print{
 *{-webkit-print-color-adjust:exact;print-color-adjust:exact}
 .sheet-head{font-size:7pt}.sheet-brand{font-size:9pt}
 .sheet h1{font:normal 18pt/1.1 Georgia,serif}
 .sheet-sum{gap:2mm;margin:3mm 0}.sheet-sum div{padding:1.5mm 2mm}.sheet-sum dd{font-size:12pt}
 .sheet thead th{font-size:7pt;text-transform:uppercase;letter-spacing:.04em;color:#fff}
 .sheet-sign{margin-top:12mm;gap:15mm}.sheet-sign p{font-size:8pt}
 .sheet-foot{font-size:6.5pt}
 .print.salary-card{padding:0;border:0}
 .cartaz-folha{box-shadow:none;border-radius:0;max-width:none;padding:10mm 8mm 6mm}
 .cartaz-folha h1{font-size:46pt}.cartaz-loja{font-size:17pt}
 .cartaz-folha .qr{width:110mm}
 .cartaz-folha ol{font-size:13pt}
}

/* Demonstrativo do prestador: divisor depois das três linhas de horas */
.salary-lines.is-prestador div:nth-child(2){border-bottom:1px solid #d0dded}
.salary-lines.is-prestador div:nth-child(3){margin-top:0;border-bottom:2px solid #b9cbe6}
.salary-lines.is-prestador div:nth-child(4){margin-top:16px}
.pay-mode-tag{font-size:.9rem}
