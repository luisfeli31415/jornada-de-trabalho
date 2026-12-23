<?php
require __DIR__.'/../src/base.php';
require __DIR__.'/../src/rules.php';
// Sprint 01: calculadora pública sem sessão e sem gravar nada. Mesma fórmula do painel, em centavos.
// Sprint 07: atalhos 50%/100% só escolhem o percentual; o cálculo continua em estimate().
$calc=null;
$calcError='';
$in=['min'=>'','valor'=>'','taxa'=>'50','taxa_outro'=>''];
if($_SERVER['REQUEST_METHOD']==='POST'){
    foreach($in as $k=>$v) $in[$k]=is_string($_POST[$k]??null)&&mb_check_encoding($_POST[$k],'UTF-8')?trim(mb_substr($_POST[$k],0,12)):'';
    // Percentual digitado em "Outro" prevalece; senão vale o atalho (ou um número enviado direto em taxa).
    $bonus=$in['taxa_outro']!==''?$in['taxa_outro']:$in['taxa'];
    $okMin=preg_match('/^\d{1,5}$/D',$in['min'])&&(int)$in['min']<=44640;
    $okRate=preg_match('/^(\d{1,5})(?:[.,](\d{1,2}))?$/D',$in['valor'],$m);
    $okBonus=preg_match('/^\d{1,3}$/D',$bonus)&&(int)$bonus<=200;
    if($okMin&&$okRate&&$okBonus){
        $cents=(int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');
        $calc=['min'=>(int)$in['min'],'cents'=>$cents,'bonus'=>(int)$bonus,'total'=>estimate((int)$in['min'],$cents,(int)$bonus)];
    }else{
        http_response_code(422);
        $calcError='Confira os valores: minutos de 0 a 44640, valor da hora até R$ 99.999,99 com até dois decimais e adicional de 0 a 200% (escolha 50%, 100% ou informe outro).';
    }
}
$choice=$in['taxa_outro']!==''?'outro':(in_array($in['taxa'],['50','100'],true)?$in['taxa']:'outro');
if($choice==='outro'&&$in['taxa_outro']===''&&preg_match('/^\d{1,3}$/D',$in['taxa'])) $in['taxa_outro']=$in['taxa'];
function brl($cents){return 'R$ '.number_format($cents/100,2,',','.');}
function radio($value,$label,$choice){
    echo '<label class="opt"><input type="radio" name="taxa" value="'.$value.'"'.($choice===$value?' checked':'').'> '.$label.'</label>';
}
$open=signupOpen();
layout('Controle de horas e calculadora de horas extras grátis',true);
?>
<section class="hero">
<div class="hero-grid">
<div>
<p class="eyebrow">Para pequenos comércios · grátis</p>
<h1>Feche o mês sem perder horas na planilha.</h1>
<p class="lead">A equipe registra os horários pelo celular. Você vê as pendências e exporta o resumo mensal.</p>
<?php if($open){ ?><p class="actions"><a class="btn cta" href="<?=$base?>app/?acesso=cadastro">Cadastrar minha empresa grátis</a></p><?php } ?>
<p class="alt">
<a class="btn ghost" href="<?=$base?>app/?acesso=equipe">Bater ponto<small>Sou colaborador</small></a>
<a class="secondary" href="<?=$base?>app/?acesso=gestor">Entrar e gerir equipe<small>Sou administrador</small></a>
</p>
<p class="hint"><a href="#calculadora">Calculadora de horas extras · sem conta ↓</a></p>
</div>
<figure class="preview" aria-labelledby="previa">
<figcaption id="previa"><span class="tag">Exemplo ilustrativo</span> Dados fictícios. Não é um resultado real.</figcaption>
<div class="mock">
<p class="mock-title">Equipe · mês de exemplo</p>
<ul>
<li><b>Ana · 0007</b><span>4 marcações</span><em class="ok">OK</em></li>
<li><b>Bruno · 0012</b><span>falta a saída</span><em class="pend">Pendente</em></li>
<li><b>Carla · 0031</b><span>+0h30 extra</span><em class="ok">OK</em></li>
</ul>
</div>
</figure>
</div>
</section>

<section class="flow" aria-labelledby="como">
<h2 id="como">Comece em 3 passos</h2>
<ol class="steps3">
<li><span class="n" aria-hidden="true">1</span><h3><?=$open?'Cadastre a empresa':'Empresa cadastrada'?></h3><p>Informe nome comercial e senha. Guarde o código gerado.</p></li>
<li><span class="n" aria-hidden="true">2</span><h3>Convide a equipe</h3><p>Entregue os códigos e o PIN temporário em privado.</p></li>
<li><span class="n" aria-hidden="true">3</span><h3>Acompanhe e feche o mês</h3><p>Confira pendências, corrija horários e exporte CSV ou PDF.</p></li>
</ol>
</section>

<section class="card" aria-labelledby="c1">
<h2 id="c1">Controle de horas gratuito</h2>
<ul class="ticks">
<li>Cada colaborador registra as quatro marcações do dia pelo celular, com a hora do servidor.</li>
<li>O administrador vê previsto, registrado, extras e pendências por pessoa, com as pendências primeiro.</li>
<li>Correções guardam a marcação original, o autor e o motivo. Nada é preenchido automaticamente.</li>
<li>Feriados e folgas por dia, fechamento mensal versionado, CSV e impressão em PDF sem custo.</li>
</ul>
<p><?php if($open){ ?><a href="<?=$base?>app/?acesso=cadastro">Cadastrar minha empresa grátis →</a><?php }else{ ?><a href="<?=$base?>app/?acesso=gestor">Entrar e gerir equipe →</a><?php } ?></p>
</section>
<section class="card" id="calculadora" aria-labelledby="c2">
<h2 id="c2">Calculadora gratuita de horas extras</h2>
<p class="muted">Sem conta e sem gravar nada. Preencha e veja o total com o detalhamento.</p>
<?php if($calcError){ ?><p class="warn" role="alert"><?=h($calcError)?></p><?php } ?>
<?php if($calc){ ?>
<div class="result" role="status"><span>Estimativa de horas extras</span><strong class="total"><?=brl($calc['total'])?></strong>
<label>Parcela da hora base no total teórico <meter min="0" max="<?=100+$calc['bonus']?>" value="100"></meter> <?=round(10000/(100+$calc['bonus']))?>%</label>
<dl class="breakdown">
<div><dt>Minutos extras</dt><dd><?=$calc['min']?> min (<?=hm($calc['min'])?>)</dd></div>
<div><dt>Valor da hora</dt><dd><?=brl($calc['cents'])?></dd></div>
<div><dt>Adicional</dt><dd><?=$calc['bonus']?>% · hora × <?=100+$calc['bonus']?>%</dd></div>
</dl>
<small><?=$calc['min']?> min × <?=brl($calc['cents'])?>/h × <?=100+$calc['bonus']?>% ÷ 60, arredondado uma vez ao centavo.</small></div>
<p class="aegix">Quer organizar mais áreas do negócio? <a href="https://grupoaegix.com/">Conheça a Aegix</a>.</p>
<?php }else{ ?>
<div class="example"><span class="tag">Exemplo · não é o seu cálculo</span><p>30 min × R$ 15,00/h × 150% = <b>R$ 11,25</b></p></div>
<?php } ?>
<form method="post" action="<?=$base?>#calculadora" class="stack">
<label>Minutos extras no período<input name="min" inputmode="numeric" pattern="[0-9]{1,5}" required value="<?=h($in['min'])?>" placeholder="Ex.: 30"></label>
<label>Valor da hora (R$)<input name="valor" inputmode="decimal" pattern="[0-9]{1,5}([.,][0-9]{1,2})?" required value="<?=h($in['valor'])?>" placeholder="Ex.: 15,00"></label>
<fieldset class="choices"><legend>Adicional sobre a hora</legend>
<?php radio('50','50%',$choice); radio('100','100%',$choice); radio('outro','Outro',$choice); ?>
<label class="other">Outro percentual, de 0 a 200 (se preenchido, prevalece)<input name="taxa_outro" inputmode="numeric" pattern="[0-9]{1,3}" value="<?=h($in['taxa_outro'])?>" placeholder="Ex.: 70"></label>
</fieldset>
<button>Calcular estimativa</button>
</form>
<p class="muted">Estimativa simples para conferência. Não considera adicional noturno, DSR, convenções coletivas nem outros direitos.</p>
</section>




<section aria-labelledby="faq">
<h2 id="faq">Perguntas frequentes</h2>
<details><summary>É gratuito?</summary><p>Sim. Registrar horários, acompanhar o mês e exportar o resumo não têm custo.</p></details>
<details><summary>Substitui o ponto oficial ou a folha de pagamento?</summary><p>Não. É uma ferramenta de acompanhamento para organizar a rotina. Não é registrador eletrônico de ponto, não gera holerite e não substitui documentos, sistemas ou obrigações trabalhistas.</p></details>
<?php if($open){ ?><details><summary>Como cadastro minha empresa?</summary><p>Em <a href="<?=$base?>app/?acesso=cadastro">Cadastrar minha empresa grátis</a>, informe o nome comercial e uma senha de pelo menos 10 caracteres. O código da empresa é gerado na hora. Você entra só com esse código e a sua senha.</p></details><?php } ?>
<details><summary>E se eu esquecer a senha?</summary><p>A recuperação de senha ainda não está disponível. Mesmo que você informe um celular, guarde o código da empresa e a senha em local seguro.</p></details>
<details><summary>Como o colaborador começa?</summary><p>O administrador informa o código da empresa, o código do colaborador e um PIN temporário. No primeiro acesso, em <a href="<?=$base?>app/?acesso=equipe">Bater ponto</a>, a pessoa troca o PIN por um pessoal de pelo menos 6 dígitos. Colaboradores não fazem cadastro.</p></details>
<details><summary>E se alguém esquecer de bater um horário?</summary><p>O dia aparece como pendente e não soma horas. O administrador pode incluir apenas o horário conhecido, informando o motivo. A marcação original nunca é apagada.</p></details>
<details><summary>Como a estimativa de horas extras é calculada?</summary><p>Somamos o excedente positivo de cada dia, sem compensar dias curtos, e multiplicamos por valor da hora × (100 + adicional) ÷ 6000, com um único arredondamento ao centavo. Dias pendentes ficam fora da soma e geram alerta.</p></details>
<details><summary>Quais dados são guardados?</summary><p>Nome da empresa, celular opcional para recuperação futura (ainda indisponível), apelido e código numérico de cada pessoa, marcações e, se o administrador quiser simular, o valor da hora. Os arquivos exportados contêm informações privadas: restrinja sua circulação.</p></details>
</section>
<p><a class="btn" href="https://grupoaegix.com/">Ver soluções da Aegix →</a></p>
<?php footer(); ?>
