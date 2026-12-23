<?php
const EVENTS=['Entrada','Início do intervalo','Fim do intervalo','Saída'];
function companyTime($utc,$zone){
    return (new DateTimeImmutable($utc,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($zone));
}
function toUtc($value,$zone){
    $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,new DateTimeZone($zone));
    check($date && $date->format('Y-m-d\TH:i')===$value && $date->getTimestamp()<=time(),'Informe data e hora local válidas, até agora.');
    return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}
// Uma sequência por data local. Segundos são descartados antes da subtração.
function dayResult($events,$expected,$pause){
    $types=array_column($events,'event_type');
    $t=array_map(fn($e)=>intdiv(strtotime($e['moment']),60),$events);
    $pending=$events ? (array_map('intval',$types)!==[0,1,2,3] || ($pause && $t[2]-$t[1]!==$pause)) : $expected>0;
    $worked=$events&&!$pending?$t[1]-$t[0]+$t[3]-$t[2]:0;
    return ['expected'=>$expected,'worked'=>$worked,'extra'=>max(0,$worked-$expected),'pending'=>(int)$pending];
}
function estimate($minutes,$rate,$bonus){
    return $rate===null?null:intdiv($minutes*$rate*(100+$bonus)+3000,6000);
}
// Sprint 18 · C04: datas de tela em dd/mm/aaaa. CSV, impressão e snapshots mantêm o formato anterior.
function dmy($ymd){
    return is_string($ymd)&&preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D',$ymd,$m)?"$m[3]/$m[2]/$m[1]":(string)$ymd;
}
// Registro gravado em UTC exibido no horário local da empresa, com o fuso explícito.
function localStamp($utc,$zone,$withZone=true){
    return companyTime($utc,$zone)->format('d/m/Y H:i').($withZone?' ('.$zone.')':'');
}
function validMonth($m){
    return is_string($m)&&preg_match('/^20\d\d-(0[1-9]|1[012])$/D',$m);
}
