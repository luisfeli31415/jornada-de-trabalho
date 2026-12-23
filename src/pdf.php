<?php
// A4 em pontos. Courier padrão, 9 pt × 0,6 = 5,4 pt por coluna.
// Somente texto em strings hexadecimais, sem interpretar comandos ou URLs.
function monthPdf(array $r,string $label): string {
    $rows=[];
    $add=function($text) use (&$rows){
        $bytes=iconv('UTF-8','Windows-1252//TRANSLIT',str_replace('−','-',$text));
        foreach(str_split($bytes,96) as $part) $rows[]=$part;
    };
    $rules=$r['rules'];
    $add($r['name']);
    $add($rules['name'].' | '.$rules['zone'].' | até '.$r['until']);
    $add('Dia  Situação    Batidas locais                                   Prev.  Real.   Dif.  Extra');
    $add(str_repeat('-',94));
    $values=fn($d)=>sprintf('%7s%7s%7s%7s',hm($d['expected']),hm($d['worked']),hm($d['worked']-$d['expected']),hm($d['extra']));
    ksort($r['days']);
    foreach($r['days'] as $date=>$day){
        $marks=[];
        foreach($day['events'] as $event){
            $marks[]='EIVS'[$event['event_type']].substr($event['local'],11).($event['reason']?'*':'');
        }
        $status=$day['pending']?'Pendente':($day['expected']?'OK':($marks?'Folga +':'Folga'));
        foreach(array_chunk($marks,4) ?: [[]] as $i=>$group){
            $add(sprintf('%-5s%-12s%-48s',substr($date,8),$i?'continua':$status,implode(' ',$group)).($i?'':$values($day)));
        }
    }
    $add(str_repeat('-',94));
    $add(str_pad('Total | '.$r['sum']['pending'].' pendentes',65).$values($r['sum']));
    $add('E Entrada | I Início da pausa | V Volta | S Saída | * ajuste | Folga + com batidas');
    $add('Estimativa de extras: '.money($r['amount']).' | adicional de '.$rules['bonus'].'%');
    $add('Pendências excluídas do registrado. Uso privado, sem valor de registro oficial.');

    $pages=array_chunk($rows,46);
    $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',2=>'',
        3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>'];
    $kids=[];
    foreach($pages as $i=>$page){
        $id=4+2*$i;
        $kids[]="$id 0 R";
        $heading='Jornada | '.$r['month'].' | '.iconv('UTF-8','Windows-1252',$label).' | '.($i+1).'/'.count($pages);
        $stream="BT /F 13 Tf 36 798 Td <".bin2hex($heading)."> Tj /F 9 Tf 16 TL\n";
        foreach($page as $line) $stream.="T* <".bin2hex($line)."> Tj\n";
        $stream.="ET\n";
        $objects[$id]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F 3 0 R >> >> /Contents '.($id+1).' 0 R >>';
        $objects[$id+1]='<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';
    }
    $objects[2]='<< /Type /Pages /Count '.count($pages).' /Kids ['.implode(' ',$kids).'] >>';
    $pdf="%PDF-1.4\n";
    $size=count($objects)+1;
    $xref="xref\n0 $size\n0000000000 65535 f \n";
    foreach($objects as $id=>$object){
        $xref.=sprintf("%010d 00000 n \n",strlen($pdf));
        $pdf.="$id 0 obj\n$object\nendobj\n";
    }
    return $pdf.$xref."trailer\n<< /Size $size /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
}
