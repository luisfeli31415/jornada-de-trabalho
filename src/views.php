<?php
require_once __DIR__.'/qr.php';
function form($action,$fields=[],$class=''){
    echo '<form method="post"'.($class?' class="'.$class.'"':'').'>';
    foreach(['action'=>$action,'csrf'=>$_SESSION['csrf']]+$fields as $key=>$value)
        echo '<input type="hidden" name="'.h($key).'" value="'.h($value).'">';
}
function input($key,$label,$value='',$attrs='required'){
    echo '<label>'.h($label).'<input name="'.$key.'" value="'.h($value).'" '.$attrs.'></label>';
}
function submit($text,$class=''){echo '<button'.($class?' class="'.$class.'"':'').'>'.h($text).'</button></form>';}
function companyFields($c=[]){
    input('name','Nome da empresa',$c['name']??'','required maxlength="100"');
    input('contact','Contato empresarial (opcional)',$c['contact']??'','maxlength="100" autocomplete="off"');
}
const ROLES=['master'=>'Conta master','admin'=>'Administrador','staff'=>'Colaborador'];

$mode=is_string($_GET['acesso']??null)?$_GET['acesso']:'';
$targetRole=['gestor'=>'admin','master'=>'master','equipe'=>'staff','cadastro'=>null,'pin'=>null];
$switching=$me && array_key_exists($mode,$targetRole) && $targetRole[$mode]!==$role;
layout(!$me&&$mode==='equipe'?'Bater ponto':(!$me&&$mode==='gestor'?'Entrar e gerir equipe':(!$me&&$mode==='cadastro'?'Cadastrar empresa':(isset($_GET['cartaz'])&&$role==='admin'?'Cartaz da equipe':($role==='staff'?'Bater ponto':($role==='admin'&&isset($_GET['id'])?'Mês do colaborador':'Painel'))))));
// Segredos emitidos aparecem só nesta resposta (ver public/app/index.php).
if($notice) echo '<p class="'.(!empty($issued)&&empty($issuedKit)?'secret':(http_response_code()>=400?'warn':'done')).'" role="'.(http_response_code()>=400?'alert':'status').'">'.h($notice).'</p>';
if($notice&&!empty($issued)&&!empty($issuedKit)&&http_response_code()<400&&$role==='admin') accessKit($issuedKit);
// Sprint 07: modo por query na mesma rota /app/ (equipe, cadastro ou painel), sem nova rota física.
if($switching){
    $destination=['gestor'=>'Entrar e gerir equipe','equipe'=>'Bater ponto','cadastro'=>'Cadastrar outra empresa','pin'=>'Pedir novo PIN','master'=>'Acesso master'][$mode];
    echo '<section class="narrow"><h1>'.$destination.'</h1><p>Você já está conectado como '.ROLES[$role].'.</p><a class="btn" href="'.h($base).'app/">Voltar ao meu painel</a>';
    if($mode==='cadastro'&&!signupOpen()) echo '<p>Cadastro fechado.</p>';
    else{
        echo '<p>Confirmar encerra o acesso atual neste navegador.</p>';
        form('switch_access',['target'=>$mode]);
        submit($mode==='cadastro'?'Sair e cadastrar outra empresa':'Trocar acesso','ghost');
    }
    echo '</section>';
}elseif(!$me){
    if($mode==='cadastro') signupView();
    elseif($mode==='pin'&&pinOpen()){
        [$code,$login]=teamCodes();
        echo '<section class="narrow"><h1>Pedir novo PIN</h1><p>Só para o PIN da equipe. O administrador precisa confirmar sua identidade. A senha do gestor não muda.</p>';
        form('pin_request',[],'stack');
        input('code','Código da empresa',$code,'required maxlength="16" autocomplete="off"');
        input('login','Seu código de colaborador',$login,'required inputmode="numeric" maxlength="32" autocomplete="off"');
        submit('Pedir novo PIN');
        echo '<a href="?acesso=equipe">Voltar para bater ponto</a></section>';
    }
    else loginView($mode==='equipe',$mode==='master');
}elseif($role==='admin'&&empty($me['temporary'])&&isset($_GET['cartaz'])){
    posterView();
}else{
    if($role==='staff'&&!$me['temporary']) punchPanel();
    $heading=$role==='staff'&&!$me['temporary']?'h2':'h1';
    echo '<div class="head"><div><p class="eyebrow">'.ROLES[$role].'</p><'.$heading.'>'.h($company['name']??'Empresas').'</'.$heading.'><p class="muted">'.h($me['nickname']).($company?' · empresa <span class="code">'.h($company['code']).'</span>':'').'</p></div>';
    if($role!=='staff'||$me['temporary']){form('logout');submit('Sair','ghost');}
    echo '</div>';
    if($role==='staff'&&isset($_COOKIE[teamCodesName()])){
        form('forget_codes',[],'remember-clear');submit('Sair e esquecer os códigos neste aparelho','ghost');
    }

    if($me['temporary']){
        echo '<section class="narrow"><h2>Troca obrigatória</h2><p>Este é o primeiro acesso ou o acesso foi redefinido. Escolha '.($role==='staff'?'um PIN pessoal':'uma senha pessoal').' para continuar.</p>';
    }else{
        if($role==='master') masterView();
        else{
            if($role==='admin'&&(int)($_GET['id']??0)>0){
                // Mês de uma pessoa em tela própria: só o acompanhamento, com volta ao painel.
                echo '<p class="back-panel"><a class="btn ghost" href="?month='.h(dashboardMonth()).'#equipe">← Voltar ao painel</a></p>';
                reports();
            }else{
                if($role==='admin'){closeBar();pinPanel();notesPanel();teamGlance(dashboardMonth());onboarding();salarySettings();adminTeam();}
                journeyView();
            }
            if($role==='admin') aegixCard();
        }
        echo '<details><summary>Alterar '.($role==='staff'?'meu PIN':'minha senha').'</summary>';
    }
    form('change',[],'stack');
    $label=match($role){'staff'=>'Novo PIN · pelo menos 6 números, sem sequência ou repetição','master'=>'Nova senha · 12 a 72 bytes com maiúscula, minúscula, número e símbolo',default=>'Nova senha · pelo menos 10 caracteres'};
    input('password',$label,'','required type="password" autocomplete="new-password"'.($role==='staff'?' inputmode="numeric" minlength="6" maxlength="12"':($role==='admin'?' minlength="10" maxlength="72"':'')));
    submit($role==='staff'?'Salvar novo PIN':'Salvar nova senha');
    echo $me['temporary']?'</section>':'</details>';
}
footer();

function signupLink(){
    if(signupOpen()) echo '<p class="muted">Ainda não tem uma empresa cadastrada? <a href="?acesso=cadastro">Cadastrar minha empresa grátis</a>. Colaboradores não se cadastram.</p>';
}
function loginView($team,$master=false){
    global $base;
    if(!$team&&!$master) echo '<div class="cover"><div class="scene screen-only"><span class="folio">Área da empresa</span><p>Do primeiro turno<br>ao <em>fechamento.</em></p><img src="'.h($base).'assets/padaria.svg" alt=""></div>';
    [$code,$login,$remember]=$team?teamCodes():['','',false];
    // Link da empresa: mostra o nome para a pessoa reconhecer a loja e recolhe o código já preenchido.
    $known=$team&&$code!==''?one('SELECT name FROM companies WHERE code=? AND active=1',$code):null;
    echo '<section class="narrow login-panel'.($team?' equipe-acesso':'').'"><h1>'.($team?'Bater ponto':($master?'Acesso da conta master':'Entrar e gerir equipe')).'</h1>';
    if($known) echo '<p class="company-line">'.h($known['name']).'</p>';
    $password='';
    if($_SERVER['REQUEST_METHOD']==='GET' && !$master && !$remember &&
        !array_key_exists('empresa',$_GET) && in_array($_GET['acesso']??'', $team?['equipe']:['','gestor'],true) &&
        ($demo=demoLogin())){
        $code=$demo['code'];
        if($team) $login=$demo['user'];
        $password=$demo[$team?'staff_pin':'company_password'];
        echo '<small class="muted">Acesso de demonstração</small>';
    }
    if($team) echo $remember
        ? '<p class="muted">Seus códigos estão preenchidos. Digite só seu PIN para bater ponto.</p>'
        : '<p class="muted">'.($known?'Digite seu código de colaborador e seu PIN.':'Use seus códigos e PIN pessoal ou temporário.').'</p>';
    elseif(!$master) echo '<p class="muted">Use o acesso da empresa.</p>';
    form('login',$team?['team_access'=>'1']:['login_mode'=>$master?'master':'company'],'stack');
    if($remember) echo '<details class="equipe-codigos"><summary>Trocar os códigos preenchidos</summary>';
    elseif($known) echo '<details class="equipe-codigos"><summary>Outra empresa? Trocar o código <span class="code">'.h($code).'</span></summary>';
    if(!$master) input('code','Código da empresa',$code,'required maxlength="16" autocomplete="off" spellcheck="false" autocapitalize="characters"');
    if($known&&!$remember) echo '</details>';
    if($team||$master) input('login',$team?'Seu código de colaborador':'Usuário master',$login,$team?'required inputmode="numeric" autocomplete="username"'.($known&&!$remember&&$login===''?' autofocus':''):'required autocomplete="username"');
    if($remember) echo '</details>';
    input('password',$team?'PIN':'Senha',$password,'required type="password" autocomplete="current-password"'.($team?' inputmode="numeric"'.($remember||($known&&$login!=='')?' autofocus':''):''));
    if($team){
        echo '<button class="punch-entry">Entrar e bater ponto</button>';
        echo '<label class="remember-choice"><input type="checkbox" name="remember_codes" value="1"'.($known&&!$remember?' data-remember-default':'').'> <span class="team-wide">Lembrar estes códigos neste aparelho</span><span class="team-mobile" hidden>Lembrar códigos só em aparelho pessoal</span></label>';
        $safety='O PIN não é guardado. Em aparelho compartilhado, não marque e saia após usar.';
        echo '<small class="muted team-wide">'.$safety.' Sessão expira após 1 h sem uso.</small></form>';
        if(pinOpen()) echo '<a class="forgot" href="?acesso=pin'.($code?'&amp;empresa='.h($code):'').'">Esqueci meu PIN</a>';
        else echo '<p>Esqueceu o PIN? Fale com o administrador.</p>';
        if(isset($_COOKIE[teamCodesName()])){form('forget_codes',[],'remember-clear');submit('Esquecer os códigos neste aparelho','ghost');}
        if($known) installHint();
        echo '<script defer src="'.h(asset('ponto.js')).'"></script>';
    }else{
        submit('Entrar');
        if(!$master&&signupOpen()) echo '<p class="signup-first">Primeira vez aqui? <a href="?acesso=cadastro">Cadastrar minha empresa grátis</a> · leva 2 minutos.</p>';
    }
    echo '<details class="advice"><summary>Outros acessos</summary>';
    echo '<p class="muted">'.($team?'<a href="?acesso=gestor">Entrar e gerir equipe</a>':'<a href="?acesso=equipe">Bater ponto</a>').'</p>';
    if($team) signupLink();
    echo '</details>';
    echo '<details class="advice"><summary>Segurança · Saiba mais</summary>';
    if($team) echo '<p class="muted team-mobile" hidden>'.$safety.'</p>';
    echo '<p class="muted">Após 1 hora sem uso, a sessão é encerrada. Muitas tentativas bloqueiam o acesso por 15 minutos.</p></details></section>';
    if(!$team&&!$master) echo '</div>';
}
// Sprint 07: só nome comercial, senha e confirmação. Nada de e-mail, telefone, documento ou salário.
function signupView(){
    echo '<section class="narrow signup">'.freeTag().'<h1>Cadastrar minha empresa</h1>';
    if(!signupOpen()){
        echo '<p class="info" role="note">O cadastro aberto não está disponível neste ambiente.</p>';
        echo '<p class="muted">Já tem conta? <a href="?acesso=gestor">Entrar e gerir equipe</a> · <a href="?acesso=equipe">Bater ponto</a></p></section>';
        return;
    }
    // Após erro, só o nome comercial volta preenchido; senhas nunca são reexibidas.
    $name=($_POST['action']??'')==='signup'&&is_string($_POST['name']??null)&&mb_check_encoding($_POST['name'],'UTF-8')?mb_substr($_POST['name'],0,100):'';
    echo '<p class="signup-lead">Grátis, sem cartão e sem instalar nada. Em 2 minutos você entra no painel e já pode cadastrar a equipe.</p>';
    echo '<ul class="perks"><li>Equipe bate o ponto pelo celular</li><li>Pendências do mês em destaque</li><li>Resumo mensal em PDF e CSV</li></ul>';
    echo '<aside class="stub screen-only"><span class="folio">Primeiros passos</span><ol><li>Crie seu acesso</li><li>Guarde o código da empresa</li><li>Adicione sua equipe</li></ol></aside>';
    // Origem do cadastro (?ref= da página que trouxe o gestor), só para medir conversão.
    $ref=is_string($_REQUEST['ref']??null)&&preg_match('/^[a-z0-9-]{1,40}$/D',$_REQUEST['ref'])?$_REQUEST['ref']:'';
    form('signup',$ref!==''?['ref'=>$ref]:[],'stack');
    input('name','Nome comercial',$name,'required minlength="2" maxlength="100" autocomplete="organization"');
    input('password','Senha · pelo menos 10 caracteres','','required type="password" minlength="10" maxlength="72" autocomplete="new-password"');
    input('confirm','Confirme a senha','','required type="password" minlength="10" maxlength="72" autocomplete="new-password"');

    input('mobile','Celular com DDD (opcional)','','type="tel" inputmode="tel" maxlength="28" autocomplete="tel-national" placeholder="(11) 90000-0000"');
    echo '<p class="muted">Celular para recuperação futura. Sem envio agora.</p>';
    submit('Cadastrar minha empresa grátis →');
    echo '<p class="muted">Guarde o código da empresa, exibido logo após o cadastro, e sua senha: a recuperação de senha ainda não está ativa. Pedimos só o nome comercial; nada de CPF, documentos ou endereço da equipe.</p>';
    echo '<p class="muted">Já tem conta? <a href="?acesso=gestor">Entrar e gerir equipe</a> · <a href="?acesso=equipe">Bater ponto</a></p></section>';
}
function masterView(){
    echo '<section><h2>Nova empresa</h2><details class="advice"><summary>Use dados comerciais · Saiba mais</summary><p class="muted">Aviso de privacidade: informe só o nome comercial e, se quiser, um contato empresarial (e-mail ou telefone comercial). Esses dados ficam visíveis apenas para a conta master, servem para gestão do cadastro e não são verificados.</p></details>';
    form('create',[],'inline');companyFields();submit('Criar empresa');echo '</section>';
    $list=query("SELECT c.*,a.id AS admin_id,(SELECT COUNT(*) FROM accounts s WHERE s.cid=c.id AND s.kind='staff') AS staff
        FROM companies c JOIN accounts a ON a.cid=c.id AND a.kind='admin' ORDER BY c.id DESC")->fetchAll();
    echo '<h2>Empresas ('.count($list).')</h2>';
    if(!$list) echo '<p class="muted">Nenhuma empresa cadastrada.</p>';
    foreach($list as $c){
        echo '<section class="company"><div class="head"><div><h3>'.h($c['name']).'</h3><p class="muted">Código <b>'.h($c['code']).'</b> · '.(int)$c['staff'].' colaborador(es)'.($c['contact']!==''?' · '.h($c['contact']):'').'</p></div>'.badge($c['active'],'Ativa','Inativa').'</div>';
        $fields=['company'=>$c['id']];
        echo '<details><summary>Editar dados</summary>';form('edit',$fields,'inline');companyFields($c);submit('Salvar');echo '</details>';
        echo '<div class="row">';
        form('toggle',$fields);submit($c['active']?'Desativar empresa':'Ativar empresa','ghost');
        form('reset',$fields+['id'=>$c['admin_id']]);submit('Redefinir senha do admin','ghost');
        echo '</div></section>';
    }
}
// Sprint 07: primeiros passos derivados do estado da empresa (sem flag em sessão); some quando tudo estiver feito.
function onboarding(){
    global $company,$cid;
    $staff=(int)one("SELECT COUNT(*) AS n FROM accounts WHERE cid=? AND kind='staff'",$cid)['n'];
    $active=(int)one("SELECT COUNT(*) AS n FROM accounts WHERE cid=? AND kind='staff' AND temporary=0",$cid)['n'];
    $rules=(bool)one("SELECT id FROM audit WHERE cid=? AND action_name='rules' LIMIT 1",$cid);
    if($staff&&$active&&$rules) return;
    $step=function($done,$n,$title,$body){
        echo '<li class="'.($done?'done':'todo').'"><span class="mark" aria-hidden="true">'.($done?'✓':$n).'</span><div><b>'.$title.'</b>'.($done?' <span class="badge ok">Feito</span>':'').'<br><span class="muted">'.$body.'</span></div></li>';
    };
    $done=(int)$rules+(int)($staff>0)+(int)($active>0);
    echo '<section class="welcome" aria-labelledby="primeiros"><div class="welcome-head"><h2 id="primeiros">Primeiros passos</h2><span class="badge ok">'.$done.' de 3</span></div>';
    echo '<div class="progress" role="progressbar" aria-label="Primeiros passos concluídos" aria-valuemin="0" aria-valuemax="3" aria-valuenow="'.$done.'"><i class="p'.$done.'"></i></div>';
    echo '<div class="codebox"><span>Código da empresa · toque ou clique para selecionar e copiar</span><span class="code">'.h($company['code']).'</span>';
    echo '<small>Para entrar de novo, use este código e a senha escolhida. Guarde os dois em local seguro.</small></div>';
    echo '<ol class="checklist">';
    $step($rules,1,'Configure a jornada','<a href="?passo=jornada#regras">Defina as horas previstas por dia, intervalo, fuso e adicional</a>. O padrão é 8h00 de segunda a sexta.');
    $step($staff>0,2,'Cadastre o primeiro colaborador','<a href="#cadastrar">Informe apelido e um código numérico</a>. Em seguida abre o primeiro acesso, pronto para enviar.');
    $step($active>0,3,'Envie o primeiro acesso','Mande à pessoa, em conversa particular, o link com o código e o PIN temporário já preenchidos. Ela toca em <b>Entrar e bater ponto</b> e cria um PIN pessoal.');
    echo '</ol></section>';
}
// S18 · C05: instruções prontas para entregar, renderizadas só na resposta que emitiu o PIN.
// O texto e a cópia nunca incluem o PIN: ele continua só no aviso acima, para entrega em canal privado.
function accessKit($k){
    global $company;
    $code=$company['code'];$nick=$k['nickname'];$first=!empty($k['first']);
    $link=appUrl('app/?ponto='.rawurlencode($code).'&colaborador='.rawurlencode($k['login'])).'#pin='.$k['pin'];
    $msg="Oi, $nick! Este é o seu acesso para bater o ponto pelo celular:\n$link\n\n"
        ."Código da empresa: $code\nSeu código: {$k['login']}\nPIN temporário: {$k['pin']}\n\n"
        ."Abra o link e toque em \"Entrar e bater ponto\". No primeiro acesso você cria o seu PIN pessoal. Depois, salve o link ou adicione à tela inicial para usar todo dia.";
    echo '<button type="button" class="btn access-reopen" data-access-reopen hidden>Ver de novo o acesso de '.h($nick).'</button>';
    echo '<dialog class="salary-dialog access-dialog" data-access-dialog open aria-labelledby="acc-t"><div class="salary-dialog-head"><span class="folio">'.($first?'Primeiro acesso':'Novo PIN temporário').'</span>';
    echo '<h2 id="acc-t">Envie o acesso a '.h($nick).'</h2><p>'.($first?'Cadastro concluído.':'O PIN anterior deixou de funcionar.').' O PIN temporário aparece só agora: envie antes de fechar.</p></div>';
    echo '<dl class="access-data"><div><dt>Código da empresa</dt><dd class="code">'.h($code).'</dd></div><div><dt>Código de '.h($nick).'</dt><dd class="code">'.h($k['login']).'</dd></div><div class="access-pin"><dt>PIN temporário</dt><dd class="code">'.h($k['pin']).'</dd></div></dl>';
    echo '<ol class="access-steps">';
    echo '<li><b>Envie o primeiro acesso ao colaborador</b><span>Em conversa particular com '.h($nick).', não no grupo da equipe. O link já leva a empresa, o código e o PIN preenchidos.</span>';
    echo '<div class="access-actions"><a class="btn access-wa" data-access-wa href="https://wa.me/?text='.h(rawurlencode($msg)).'" target="_blank" rel="noopener noreferrer">Enviar pelo WhatsApp</a><button type="button" class="ghost" data-access-copy hidden>Copiar mensagem</button></div><p class="muted access-status" data-access-status role="status"></p></li>';
    echo '<li><b>'.h($nick).' abre o link</b><span>Tudo vem preenchido: é só tocar em <b>Entrar e bater ponto</b>.</span></li>';
    echo '<li><b>'.h($nick).' cria o PIN pessoal</b><span>No primeiro acesso, o PIN temporário é trocado por um que só a pessoa sabe. Na equipe, o selo muda para <b>PIN pessoal</b>.</span></li>';
    echo '</ol><details class="access-msg"><summary>Ver a mensagem que será enviada</summary><pre data-access-text>'.h($msg).'</pre></details>';
    echo '<form method="dialog" class="dialog-close access-done"><button>Pronto, já enviei</button></form>';
    echo '<p class="muted access-foot">Fechou sem enviar? Na equipe, use <b>Gerar novo PIN</b> para criar outro acesso.</p></dialog>';
}
// Sprint 07: equipe em cartões para celular. Apelido e PIN só no escopo da própria empresa (member()).
function adminTeam(){
    global $company,$cid,$base;
    $people=query("SELECT id,nickname,login,temporary,(SELECT alias_text FROM print_names WHERE cid=accounts.cid AND subject=accounts.id) AS print_name FROM accounts WHERE cid=? AND kind='staff' ORDER BY nickname,id",$cid)->fetchAll();
    // S18 · C03: quem já passou do último dia acompanhado vai para a lista recolhida "Encerrados".
    $today=companyTime('now',$company['zone'])->format('Y-m-d');
    $breaks=[];
    foreach(query('SELECT subject,ended,resumed FROM staff_breaks WHERE cid=? AND resumed IS NULL',$cid) as $b) $breaks[$b['subject']]=$b;
    $active=[];$ended=[];
    foreach($people as $p){
        if(isset($breaks[$p['id']])&&$breaks[$p['id']]['ended']<$today) $ended[]=$p;
        else $active[]=$p;
    }
    $card=function($p)use($breaks,$today){
        $id=(int)$p['id'];
        $open=$breaks[$id]??null;
        $gone=$open&&$open['ended']<$today;
        echo '<li id="pessoa-'.$id.'"><div class="who"><span class="monogram" aria-hidden="true">'.h(mb_strtoupper(mb_substr($p['nickname'],0,1))).'</span><span><b>'.h($p['nickname']).'</b> <span class="muted">código '.h($p['login']).'</span></span>'.($gone?badge(false,'','Encerrado em '.dmy($open['ended'])):badge(!$p['temporary'],'PIN pessoal','PIN temporário')).'</div>';
        echo '<div class="acts"><a href="?id='.$id.'&amp;month='.($gone?substr($open['ended'],0,7):dashboardMonth()).'#jornada-mensal">'.($gone?'Ver histórico':'Ver mês e corrigir').'</a></div>';
        echo '<details><summary>Editar apelido</summary>';
        form('rename',['id'=>$id],'inline');input('nickname','Novo apelido',$p['nickname'],'required maxlength="80"');input('print_name','Apelido de impressão (opcional)',$p['print_name']??'','maxlength="80"');submit('Salvar apelido');
        echo '</details>';
        if(!$gone){
            echo '<button type="button" class="salary-open pin-open" data-dialog-open="pin-'.$id.'" hidden>Gerar novo PIN</button>';
            echo '<dialog class="salary-dialog" data-dialog="pin-'.$id.'" aria-labelledby="pin-t-'.$id.'"><div class="salary-dialog-head"><span class="folio">Novo PIN temporário</span><h2 id="pin-t-'.$id.'">'.h($p['nickname']).'</h2><p>Use quando a pessoa esqueceu o PIN ou ainda não recebeu o primeiro acesso.</p></div>';
            echo '<ul class="pin-confirm"><li>O PIN atual de '.h($p['nickname']).' deixa de funcionar e a sessão aberta é encerrada.</li><li>Em seguida aparece o novo acesso, com link pronto para enviar.</li></ul>';
            form('reset',['id'=>$id]);submit('Gerar novo PIN');
            echo '<form method="dialog" class="dialog-close"><button class="ghost">Cancelar</button></form></dialog>';
            echo '<details data-dialog-fallback="pin-'.$id.'"><summary>Redefinir PIN</summary><p class="muted">O PIN atual deixa de funcionar e a sessão da pessoa é encerrada. Em seguida aparece o novo acesso, com link pronto para enviar.</p>';
            form('reset',['id'=>$id]);submit('Gerar novo PIN','ghost');
            echo '</details>';
        }
        if(!$gone) salaryPersonEntry($p);
        tenureForms($id,$open,$today);
        echo '</li>';
    };
    echo '<section id="equipe" aria-labelledby="equipe-titulo"><div class="poster"><div><span class="folio">Quadro de acessos</span><h2 id="equipe-titulo">Equipe ('.count($active).')</h2></div><a href="#cadastrar">+ Cadastrar colaborador</a><p>Código da empresa: <span class="code">'.h($company['code']).'</span></p></div>';
    $teamUrl=teamUrl($company['code']);
    echo '<div class="roster"><div><div class="team-share" role="group" aria-labelledby="convite-titulo"><span class="folio">Convite da equipe</span><h3 id="convite-titulo">Mande o link e a equipe já bate o ponto</h3>';
    echo '<ol class="share-steps"><li><b>Copie o link da loja</b><span class="muted">Abre direto a tela de bater ponto, já com a empresa.</span><div class="share-link"><a data-team-url href="'.h($teamUrl).'">'.h($teamUrl).'</a><button type="button" class="team-copy" data-team-copy hidden>Copiar link</button></div></li>';
    // Convite sem PIN: o gestor escolhe o contato no próprio WhatsApp; nada é enviado pelo servidor.
    echo '<li><b>Envie no grupo da equipe</b><a class="btn wa" data-team-wa data-code="'.h($company['code']).'" href="https://wa.me/" target="_blank" rel="noopener" hidden>Enviar pelo WhatsApp</a><span class="muted">Sem PIN. O código e o PIN de cada pessoa você entrega em particular.</span></li>';
    echo '<li><b>Ou deixe no balcão</b><div class="share-qr">'.qrSvg($teamUrl,'QR code do link da equipe').'<span><span class="muted">Quem apontar a câmera cai direto na tela de ponto.</span><a href="?cartaz=1">Imprimir cartaz com QR code</a></span></div></li></ol>';
    echo '<p data-team-status role="status" class="muted"></p></div><script defer src="'.h(asset('equipe.js')).'"></script>';
    if(!$active) echo '<p class="muted">'.($ended?'Nenhum colaborador ativo. ':'Ainda não há colaboradores. ').'Cadastre o primeiro logo abaixo.</p>';
    else{
        echo '<ul class="people">';
        foreach($active as $p) $card($p);
        echo '</ul>';
    }
    if($ended){
        echo '<details class="ended-staff"><summary>Encerrados ('.count($ended).')</summary><p class="muted">Marcações, versões fechadas e arquivos continuam disponíveis. O PIN não entra e os dias depois do último dia acompanhado não são apurados.</p><ul class="people">';
        foreach($ended as $p) $card($p);
        echo '</ul></details>';
    }
    echo '</div><div class="hire"><span class="folio">Novo acesso</span><h3 id="cadastrar">Cadastrar colaborador</h3><details class="advice"><summary>Evite dados pessoais · Saiba mais</summary><p class="muted">Use apenas apelido e um código numérico interno (zeros à esquerda são mantidos, ex.: 0007). Não informe CPF, documentos, endereço ou telefone. O PIN temporário aparece uma única vez: entregue em canal privado.</p></details>';
    form('hire',[],'inline');input('nickname','Apelido','','required maxlength="80"');input('login','Código numérico','','required inputmode="numeric" pattern="[0-9]+" maxlength="32"');input('print_name','Apelido de impressão (opcional)','','maxlength="80"');submit('Cadastrar colaborador');
    echo '</div></div></section>';
}

// Conversão: ferramentas irmãs da Aegix e indicação, no fim do painel do gestor.
function aegixCard(){
    global $base;
    echo '<section class="aegix-card screen-only" aria-labelledby="aegix-titulo">'.freeTag().'<h2 id="aegix-titulo">Mais ferramentas gratuitas para a sua loja</h2>';
    echo '<p class="muted">O '.PRODUCT.' é baseado no projeto original da <a href="'.AEGIX.'" rel="noopener" target="_blank">Aegix</a>, que cria ferramentas para farmácias e comércios de bairro.</p><ul class="aegix-tools">';
    echo '<li><b>Etiquetas Ads</b><span>Etiquetas de preço e ofertas prontas para imprimir ou postar no Status.</span><a href="'.AEGIX_ETIQUETAS.'" rel="noopener" target="_blank">Criar etiquetas grátis ↗</a></li>';
    echo '<li><b>Morvia</b><span>Rádio indoor com chamadas de ofertas e campanhas no som da loja.</span><a href="'.AEGIX_MORVIA.'" rel="noopener" target="_blank">Conhecer o Morvia ↗</a></li>';
    echo '<li><b>Indique o '.PRODUCT.'</b><span>Conhece outro comerciante que ainda fecha o mês na planilha? Mande o link.</span><a data-refer href="'.h($base).'" target="_blank" rel="noopener">Indicar pelo WhatsApp ↗</a></li>';
    echo '</ul></section>';
}

// Atalho para o fechamento: até o dia 10, o mês anterior; depois, o mês corrente.
function closeBar(){
    global $company;
    $now=companyTime('now',$company['zone']);
    $month=validMonth($_GET['month']??'')?$_GET['month']:((int)$now->format('j')<=10?date('Y-m',strtotime($now->format('Y-m-01').' -1 month')):$now->format('Y-m'));
    $o=teamRollup($month);
    if(!$o['rows']) return;
    $n=count($o['rows']);$closed=count(array_filter($o['rows'],fn($row)=>$row['closure']!==null));$pend=(int)$o['total']['pending'];
    [$label,$query]=$pend?['Revisar pendências','&amp;pendentes=1']:($closed<$n?['Fechar quem falta','&amp;sem_versao=1']:['Ver fechamento','']);
    echo '<section id="fechar-mes" class="close-bar screen-only" aria-labelledby="fechar-mes-titulo"><div><span class="folio">Fechamento do mês</span><h2 id="fechar-mes-titulo">Fechar '.h(monthLabel($month)).'</h2>';
    echo '<p>'.($pend?h(pendingDaysLabel($pend)).' para revisar':'Sem pendências').' · '.$closed.' de '.$n.' com versão fechada</p></div>';
    echo '<a class="btn" href="?month='.$month.$query.'#equipe-mensal">'.$label.' →</a></section>';
}
// Cartaz A4 com QR code do link da equipe, para deixar no balcão.
function posterView(){
    global $company,$base;
    $url=teamUrl($company['code']);
    echo '<section class="cartaz"><p class="screen-only document-actions"><a href="./#equipe">← Voltar ao painel</a><button type="button" data-print hidden>Imprimir cartaz</button><span>Folha A4 · retrato</span></p>';
    echo '<div class="cartaz-folha"><span class="cartaz-kicker">Ponto pelo celular</span><h1>Bater ponto</h1><p class="cartaz-loja">'.h($company['name']).'</p>';
    echo qrSvg($url,'QR code para bater ponto');
    echo '<ol><li>Aponte a câmera do celular para o código</li><li>Digite seu código de colaborador e seu PIN</li><li>Toque em <b>Entrar e bater ponto</b></li></ol>';
    echo '<p class="cartaz-url">'.h($url).'</p><p class="cartaz-marca">'.PRODUCT.' · edição comunitária</p></div></section>';
    echo '<script defer src="'.h(asset('equipe.js')).'"></script>';
}
// Botão para instalar o atalho (Android) ou instrução do iPhone; aparece só quando o navegador permite.
function installHint(){
    echo '<p class="install-hint" data-install hidden><button type="button" class="ghost" data-install-btn hidden>Adicionar atalho na tela inicial</button><span data-install-ios hidden>Dica: no iPhone, toque em Compartilhar e depois em <b>Adicionar à Tela de Início</b>.</span></p>';
}
