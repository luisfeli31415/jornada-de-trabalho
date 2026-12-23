<?php
function shiftMap($from,$to,$id=null){
    global $cid;
    $map=[];
    $args=[$cid,$from,$to];
    if($id!==null) $args[]=$id;
    foreach(query("SELECT * FROM shifts WHERE cid=? AND (slot_key BETWEEN ? AND ? OR slot_key LIKE 'W%')".($id===null?'':' AND subject=?'),...$args) as $s)
        $map[$s['subject']][$s['slot_key']]=$s;
    return $map;
}
// S18 · C02: a data da loja ($store) fica abaixo das regras individuais da data e acima do padrão semanal.
function effectiveShift($date,$slots,$old,$plan,$pause,$store=[]){
    $n=date('N',strtotime($date));
    if(isset($slots[$date])) return $slots[$date]+['source'=>'Data'];
    if(isset($old[$date])) return ['minutes'=>$old[$date],'pause_min'=>$pause,'source'=>'Ajuste'];
    if(isset($store[$date])) return ['minutes'=>(int)$store[$date],'pause_min'=>$pause,'source'=>'Loja'];
    return isset($slots["W$n"])?$slots["W$n"]+['source'=>'Semanal']:
        ['minutes'=>$plan[$n-1],'pause_min'=>$pause,'source'=>'Empresa'];
}
function shiftDate($value){
    return is_string($value)&&preg_match('/^20\d\d-\d\d-\d\d$/D',$value)&&date('Y-m-d',strtotime($value)?:0)===$value;
}
function weekStart($date){
    return date('Y-m-d',strtotime('monday this week',strtotime($date)));
}
function writeShift($id,$key,$s){
    global $cid;
    query('INSERT INTO shifts VALUES(?,?,?,?,?,?,?)',$cid,$id,$key,$s['starts']??null,$s['ends']??null,$s['minutes'],$s['pause_min']);
}
function oldDays($id,$from,$to){
    global $cid;
    return query('SELECT day_key,minutes FROM schedules WHERE cid=? AND subject=? AND day_key BETWEEN ? AND ?',$cid,$id,$from,$to)->fetchAll(PDO::FETCH_KEY_PAIR);
}
function shiftAction($id,$action){
    global $cid,$company,$returnTo;
    $date=field('date');
    check(shiftDate($date));
    $week=weekStart($date);
    $returnTo="?week=$week#escala";
    if($action==='copy_week'){
        $from=date('Y-m-d',strtotime("$week -7 days"));
        $to=date('Y-m-d',strtotime("$week +6 days"));
        check(shiftDate($from)&&shiftDate($to));
        $slots=shiftMap($from,$to,$id)[$id]??[];
        $old=oldDays($id,$from,$to);
        // S18 · C02: a folga da loja é da data, não do padrão. Não é copiada como regra individual
        // e o destino que já é data da loja é pulado, para a cópia não anular o fechamento da loja.
        $store=storeDays($from,$to);
        $count=0;
        for($i=0;$i<7;$i++){
            $key=date('Y-m-d',strtotime("$week +$i days"));
            if(isset($slots[$key])||isset($old[$key])||isset($store[$key])) continue;
            $src=date('Y-m-d',strtotime("$from +$i days"));
            writeShift($id,$key,effectiveShift($src,$slots,$old,explode(',',$company['plan']),$company['pause_min']));
            $count++;
        }
        if($count) audit($action,$id);
        return "$count de 7 dias copiados. Datas já ajustadas e datas da loja foram preservadas.";
    }
    $scope=field('scope');
    $mode=field('mode');
    check(in_array($scope,['weekly','date'],true)&&in_array($mode,['work','off','clear'],true));
    $key=$scope==='weekly'?'W'.date('N',strtotime($date)):$date;
    $s=['minutes'=>0,'pause_min'=>$company['pause_min']];
    if($mode==='work'){
        $time=function($key){
            $v=field($key);
            check(preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$v),'Informe início e fim em HH:MM.');
            return $v;
        };
        $a=$time('starts');
        $b=$time('ends');
        $pause=number('pause',720);
        $min=(strtotime("2000-01-01 $b")-strtotime("2000-01-01 $a"))/60-$pause;
        check($min>0,'O fim deve ser no mesmo dia, após o início e a pausa.');
        $s=['starts'=>$a,'ends'=>$b,'minutes'=>$min,'pause_min'=>$pause];
    }
    query('DELETE FROM shifts WHERE cid=? AND subject=? AND slot_key=?',$cid,$id,$key);
    if($mode!=='clear') writeShift($id,$key,$s);
    audit('shift',$id);
    return 'Escala atualizada.';
}
function shiftView(){
    global $cid,$uid,$company,$role;
    $admin=$role==='admin';
    $date=$_GET['week']??'';
    $week=weekStart(shiftDate($date)?$date:companyTime('now',$company['zone'])->format('Y-m-d'));
    $day=fn($i)=>date('Y-m-d',strtotime("$week $i days"));
    if(!isset($_GET['week'])){
        if(!$admin) return;
        echo '<p><a class="btn ghost" href="?week='.$week.'#escala">'.($admin?'Escala semanal':'Minha escala').' →</a></p>';
        return;
    }
    $slots=shiftMap($week,$day(6),$admin?null:$uid);
    $adjustments=[];
    if($admin){
        foreach(query('SELECT subject,day_key,minutes FROM schedules WHERE cid=? AND day_key BETWEEN ? AND ?',$cid,$week,$day(6)) as $row)
            $adjustments[$row['subject']][$row['day_key']]=$row['minutes'];
    }else $adjustments[$uid]=oldDays($uid,$week,$day(6));
    $store=storeDays($week,$day(6));
    $people=$admin?query("SELECT id,nickname,login FROM accounts WHERE cid=? AND kind='staff' ORDER BY nickname,id",$cid)->fetchAll():[member($uid)];
    if($admin){
        // S18 · C03: quem está fora do vínculo na semana inteira sai da grade ativa.
        $gaps=staffGaps();
        $people=array_filter($people,function($p)use($gaps,$day){
            for($i=0;$i<7;$i++) if(!inGap($day($i),$gaps[$p['id']]??[])) return true;
            return false;
        });
    }
    echo '<details id="escala" open><summary>'.($admin?'Escala semanal':'Minha escala').'</summary>';
    echo '<nav class="months week-nav"><strong>Semana de '.(int)substr($week,8).' '.monthShort(substr($week,0,7)).'</strong><a href="?week='.$day(-7).'#escala">← Anterior</a><a href="?week='.$day(7).'#escala">Próxima →</a></nav>';
    echo '<form method="get" action="#escala" class="inline">';
    input('week','Ir para a semana de',$week,'type="date" required');
    submit('Consultar');
    echo '<p>Após a duração ou o horário, veja os minutos de pausa. Deslize a tabela para ver todos os dias.</p>';
    echo '<details class="advice"><summary>Regras da escala · Saiba mais</summary><p>Prioridade por dia · Data › Ajuste mensal › Loja › Semanal › Empresa. Pausa 0 é flexível. Quatro batidas por jornada.</p></details>';
    if($admin) echo '<p>Selecione um dia para editar. O padrão semanal recalcula todos os meses em revisão. A cópia fixa a semana anterior por data e pula datas já ajustadas.</p>';
    echo '<div class="rota" tabindex="0"><table><thead><tr><th>Equipe</th>';
    foreach(['Seg','Ter','Qua','Qui','Sex','Sáb','Dom'] as $i=>$label) echo '<th>'.$label.' '.date('d/m',strtotime($day($i))).'</th>';
    echo '</tr></thead><tbody>';
    $edit=null;
    foreach($people as $p){
        $id=(int)$p['id'];
        $old=$adjustments[$id]??[];
        echo '<tr><th>'.h($p['nickname'].' · '.$p['login']);
        if($admin){
            form('copy_week',['id'=>$id,'date'=>$week]);
            submit('Copiar anterior','ghost');
        }
        echo '</th>';
        for($i=0;$i<7;$i++){
            $d=$day($i);
            $s=effectiveShift($d,$slots[$id]??[],$old,explode(',',$company['plan']),$company['pause_min'],$store);
            $text=!$s['minutes']?'Folga':(isset($s['starts'])?$s['starts'].'–'.$s['ends']:hm($s['minutes'])).' · '.$s['pause_min'].' min';
            echo '<td>'.($admin?'<a href="?week='.$week.'&amp;person='.$id.'&amp;day='.$d.'#turno">':'').h($text).'<small>'.$s['source'].'</small>'.($admin?'</a>':'').'</td>';
            if($admin&&($_GET['person']??'')==="$id"&&($_GET['day']??'')===$d) $edit=[$p,$d,$s];
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
    if($edit){
        [$p,$d,$s]=$edit;
        echo '<h3 id="turno">'.h($p['nickname'].' · '.dmy($d)).'</h3>';
        if($s['source']==='Loja') echo '<p class="muted">Data da loja para toda a equipe. Uma regra “Só nesta data” vale só para esta pessoa e prevalece.</p>';
        form('shift',['id'=>$p['id'],'date'=>$d],'inline');
        echo '<label>Aplicar<select name="scope"><option value="date">Só nesta data</option><option value="weekly">Toda semana neste dia</option></select></label>
        <label>Previsão<select name="mode"><option value="work">Turno no mesmo dia</option><option value="off">Folga</option><option value="clear">Remover regra selecionada</option></select></label>';
        input('starts','Início',$s['starts']??'','type="time"');
        input('ends','Fim',$s['ends']??'','type="time"');
        input('pause','Pausa (0–720 min)',$s['pause_min'],'inputmode="numeric"');
        echo '<small>'.h($p['nickname']).' · '.(int)substr($d,8).' de '.monthLabel(substr($d,0,7)).' · Confira se escolheu só esta data ou toda semana.</small>';
        submit('Salvar escala');
    }
    echo '</details>';
}
