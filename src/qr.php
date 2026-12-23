<?php
// QR code (modo byte, correção M, versões 1 a 10) desenhado em SVG no servidor: sem biblioteca nem serviço externo.
function qrMatrix(string $text): array {
    $data=array_values(unpack('C*',$text)?:[]);
    $table=[1=>[10,[[1,16]]],2=>[16,[[1,28]]],3=>[26,[[1,44]]],4=>[18,[[2,32]]],5=>[24,[[2,43]]],
        6=>[16,[[4,27]]],7=>[18,[[4,31]]],8=>[22,[[2,38],[2,39]]],9=>[22,[[3,36],[2,37]]],10=>[26,[[4,43],[1,44]]]];
    $ver=0;
    foreach($table as $v=>[$ecn,$groups]){
        $cap=0; foreach($groups as [$b,$d]) $cap+=$b*$d;
        if(4+($v<10?8:16)+8*count($data)<=$cap*8){$ver=$v;break;}
    }
    if(!$ver) throw new DomainException('Link longo demais para o QR code.');
    [$ecn,$groups]=$table[$ver];
    $cap=0; foreach($groups as [$b,$d]) $cap+=$b*$d;
    // Bits: modo, tamanho, dados, terminador e preenchimento.
    $bits=[];
    $push=function($val,$len)use(&$bits){for($i=$len-1;$i>=0;$i--) $bits[]=($val>>$i)&1;};
    $push(4,4); $push(count($data),$ver<10?8:16);
    foreach($data as $byte) $push($byte,8);
    $push(0,min(4,$cap*8-count($bits)));
    while(count($bits)%8) $bits[]=0;
    $cw=[]; for($i=0;$i<count($bits);$i+=8){$x=0;for($j=0;$j<8;$j++) $x=($x<<1)|$bits[$i+$j];$cw[]=$x;}
    for($pad=0xEC;count($cw)<$cap;$pad^=0xEC^0x11) $cw[]=$pad;
    // Reed-Solomon em GF(256).
    $exp=array_fill(0,512,0);$log=array_fill(0,256,0);$x=1;
    for($i=0;$i<255;$i++){$exp[$i]=$x;$log[$x]=$i;$x<<=1;if($x&0x100)$x^=0x11D;}
    for($i=255;$i<512;$i++) $exp[$i]=$exp[$i-255];
    $mul=fn($a,$b)=>$a&&$b?$exp[$log[$a]+$log[$b]]:0;
    $gen=[1];
    for($i=0;$i<$ecn;$i++){
        $next=array_fill(0,count($gen)+1,0);
        foreach($gen as $j=>$g){$next[$j]^=$g;$next[$j+1]^=$mul($g,$exp[$i]);}
        $gen=$next;
    }
    $blocks=[];$ecs=[];$pos=0;
    foreach($groups as [$b,$d]) for($k=0;$k<$b;$k++){
        $block=array_slice($cw,$pos,$d);$pos+=$d;
        $rem=array_fill(0,$ecn,0);
        foreach($block as $byte){
            $f=$byte^$rem[0];array_shift($rem);$rem[]=0;
            for($j=0;$j<$ecn;$j++) $rem[$j]^=$mul($gen[$j+1],$f);
        }
        $blocks[]=$block;$ecs[]=$rem;
    }
    $final=[];
    $maxD=max(array_map('count',$blocks));
    for($i=0;$i<$maxD;$i++) foreach($blocks as $bl) if(isset($bl[$i])) $final[]=$bl[$i];
    for($i=0;$i<$ecn;$i++) foreach($ecs as $e) $final[]=$e[$i];
    // Matriz e padrões fixos.
    $n=17+4*$ver;
    $m=array_fill(0,$n,array_fill(0,$n,0));$fn=array_fill(0,$n,array_fill(0,$n,false));
    $set=function($r,$c,$dark)use(&$m,&$fn,$n){if($r>=0&&$c>=0&&$r<$n&&$c<$n){$m[$r][$c]=$dark?1:0;$fn[$r][$c]=true;}};
    foreach([[0,0],[$n-7,0],[0,$n-7]] as [$r0,$c0])
        for($dr=-1;$dr<=7;$dr++) for($dc=-1;$dc<=7;$dc++){
            $d=max(abs($dr-3),abs($dc-3));$set($r0+$dr,$c0+$dc,$d!==2&&$d!==4);
        }
    for($i=8;$i<$n-8;$i++){$set(6,$i,$i%2===0);$set($i,6,$i%2===0);}
    $align=[2=>[6,18],3=>[6,22],4=>[6,26],5=>[6,30],6=>[6,34],7=>[6,22,38],8=>[6,24,42],9=>[6,26,46],10=>[6,28,50]][$ver]??[];
    $last=count($align)-1;
    foreach($align as $i=>$r) foreach($align as $j=>$c){
        if(($i===0&&$j===0)||($i===0&&$j===$last)||($i===$last&&$j===0)) continue;
        for($dr=-2;$dr<=2;$dr++) for($dc=-2;$dc<=2;$dc++) $set($r+$dr,$c+$dc,max(abs($dr),abs($dc))!==1);
    }
    // Reserva das áreas de formato e de versão.
    for($i=0;$i<9;$i++){$set(8,$i,false);$set($i,8,false);}
    for($i=0;$i<8;$i++){$set(8,$n-1-$i,false);$set($n-1-$i,8,false);}
    if($ver>=7){
        $rem=$ver;for($i=0;$i<12;$i++) $rem=($rem<<1)^(($rem>>11)*0x1F25);
        $vb=($ver<<12)|($rem&0xFFF);
        for($i=0;$i<18;$i++){$bit=($vb>>$i)&1;$a=$n-11+$i%3;$b=intdiv($i,3);$set($b,$a,$bit);$set($a,$b,$bit);}
    }
    // Dados em zigue-zague.
    $stream=[];foreach($final as $byte) for($i=7;$i>=0;$i--) $stream[]=($byte>>$i)&1;
    $k=0;
    for($right=$n-1;$right>=1;$right-=2){
        if($right===6) $right=5;
        $up=(($right+1)&2)===0;
        for($v=0;$v<$n;$v++) for($j=0;$j<2;$j++){
            $c=$right-$j;$r=$up?$n-1-$v:$v;
            if(!$fn[$r][$c]){$m[$r][$c]=$stream[$k]??0;$k++;}
        }
    }
    $masks=[fn($r,$c)=>($r+$c)%2===0,fn($r,$c)=>$r%2===0,fn($r,$c)=>$c%3===0,fn($r,$c)=>($r+$c)%3===0,
        fn($r,$c)=>(intdiv($r,2)+intdiv($c,3))%2===0,fn($r,$c)=>($r*$c)%2+($r*$c)%3===0,
        fn($r,$c)=>((($r*$c)%2)+(($r*$c)%3))%2===0,fn($r,$c)=>((($r+$c)%2)+(($r*$c)%3))%2===0];
    $best=null;$bestScore=PHP_INT_MAX;
    foreach($masks as $mi=>$mask){
        $t=$m;
        for($r=0;$r<$n;$r++) for($c=0;$c<$n;$c++) if(!$fn[$r][$c]&&$mask($r,$c)) $t[$r][$c]^=1;
        $data=$mi; // nível M = 00, seguido da máscara
        $rem=$data;for($i=0;$i<10;$i++) $rem=($rem<<1)^(($rem>>9)*0x537);
        $fb=(($data<<10)|($rem&0x3FF))^0x5412;
        $bit=fn($i)=>($fb>>$i)&1;
        for($i=0;$i<6;$i++) $t[$i][8]=$bit($i);
        $t[7][8]=$bit(6);$t[8][8]=$bit(7);$t[8][7]=$bit(8);
        for($i=9;$i<15;$i++) $t[8][14-$i]=$bit($i);
        for($i=0;$i<8;$i++) $t[8][$n-1-$i]=$bit($i);
        for($i=8;$i<15;$i++) $t[$n-15+$i][8]=$bit($i);
        $t[$n-8][8]=1;
        $score=qrPenalty($t,$n);
        if($score<$bestScore){$bestScore=$score;$best=$t;}
    }
    return $best;
}
function qrPenalty(array $t,int $n): int {
    $p=0;$dark=0;
    for($pass=0;$pass<2;$pass++) for($a=0;$a<$n;$a++){
        $run=1;$line='';
        for($b=0;$b<$n;$b++){
            $v=$pass?$t[$b][$a]:$t[$a][$b];$line.=$v;
            if($b&&$v===($pass?$t[$b-1][$a]:$t[$a][$b-1])){$run++;if($run===5)$p+=3;elseif($run>5)$p++;}else $run=1;
        }
        $p+=40*(substr_count($line,'10111010000')+substr_count($line,'00001011101'));
    }
    for($r=0;$r<$n;$r++) for($c=0;$c<$n;$c++){
        $dark+=$t[$r][$c];
        if($r<$n-1&&$c<$n-1&&$t[$r][$c]===$t[$r+1][$c]&&$t[$r][$c]===$t[$r][$c+1]&&$t[$r][$c]===$t[$r+1][$c+1]) $p+=3;
    }
    return $p+10*(int)floor(abs($dark*100/($n*$n)-50)/5);
}
function qrSvg(string $text,string $label='QR code'): string {
    $m=qrMatrix($text);$n=count($m);$q=4;$d='';
    foreach($m as $r=>$row) foreach($row as $c=>$v) if($v) $d.='M'.($c+$q).' '.($r+$q).'h1v1h-1z';
    $s=$n+2*$q;
    return '<svg class="qr" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$s.' '.$s.'" role="img" aria-label="'.h($label).'" shape-rendering="crispEdges"><rect width="'.$s.'" height="'.$s.'" fill="#fff"/><path fill="#0b1a3a" d="'.$d.'"/></svg>';
}
