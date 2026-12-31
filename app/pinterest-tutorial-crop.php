<?php
declare(strict_types=1);

/**
 * Segment the illustration sheet using its actual pale-paper gutters, not
 * pixel-perfect grid positions promised by the image model.
 * No additional AI request and no new image-generation dependencies.
 */
function ptc_mask($sheet): array {
    $w=imagesx($sheet);$h=imagesy($sheet);
    if($w<1||$h<1||$w*$h>5242880)throw new DomainException('Invalid sheet dimensions.');
    $scale=min(1,960/max($w,$h));$mw=max(1,(int)round($w*$scale));$mh=max(1,(int)round($h*$scale));
    $thumb=imagecreatetruecolor($mw,$mh);
    if(!$thumb)throw new DomainException('Could not inspect the drawing sheet.');
    $luma=[];$hist=array_fill(0,256,0);
    try{
        if(!imagecopyresampled($thumb,$sheet,0,0,0,0,$mw,$mh,$w,$h))throw new DomainException('Could not inspect sheet pixels.');
        for($y=0;$y<$mh;$y++){
            $line='';
            for($x=0;$x<$mw;$x++){
                $rgb=imagecolorat($thumb,$x,$y);
                $v=(54*(($rgb>>16)&255)+183*(($rgb>>8)&255)+19*($rgb&255))>>8;
                $hist[$v]++;$line.=chr($v);
            }
            $luma[]=$line;
        }
    }finally{imagedestroy($thumb);}
    $sum=0;$paper=235;
    foreach($hist as $v=>$n){$sum+=$n;if($sum>=$mw*$mh*.85){$paper=$v;break;}}
    // Pencil marks are darker than the local paper tone. Do not mistake pale
    // paper grain for the outlines of a second drawing.
    $threshold=max(145,min(229,$paper-17));$lut='';
    for($v=0;$v<256;$v++)$lut.=($v<=$threshold?"\x01":"\x00");
    $mask=[];$from='';for($v=0;$v<256;$v++)$from.=chr($v);
    foreach($luma as $line)$mask[]=strtr($line,$from,$lut);
    return ['width'=>$mw,'height'=>$mh,'rows'=>$mask];
}
function ptc_row_profile(array $mask): array {
    $out=[];foreach($mask['rows'] as $row)$out[]=substr_count($row,"\x01")/$mask['width'];
    return $out;
}
function ptc_column_profile(array $mask,int $top,int $bottom): array {
    $out=array_fill(0,$mask['width'],0);
    for($y=$top;$y<$bottom;$y++){
        $row=$mask['rows'][$y];
        for($x=0;$x<$mask['width'];$x++)if($row[$x]==="\x01")$out[$x]++;
    }
    $height=max(1,$bottom-$top);
    return array_map(static fn($n)=>$n/$height,$out);
}
/**
 * The profile is the fraction of graphite pixels along each scan line.
 * Find a genuine quiet interval near each expected division, allowing the
 * AI to move boundaries by up to nearly forty percent of one panel.
 * A thin, nearly full-width ruler line between two quiet areas is permitted
 * and removed with the middle of its gutter.
 */
function ptc_axis_gaps(array $profile,int $parts,string $axis): array {
    $length=count($profile);
    if($parts<2)throw new DomainException('Invalid crop grid.');
    $cell=$length/$parts;
    if($cell<16)throw new DomainException('Invalid crop grid.');
    // Permit a little grain or faint ruler residue without treating a
    // visibly occupied region as a gutter.
    $quiet=array_map(static fn($v)=>$v<=.022,$profile);
    $maxRule=max(1,(int)round($cell*.025));
    for($i=0;$i<$length;){
        if($profile[$i]<.65){$i++;continue;}
        $start=$i;
        while($i<$length&&$profile[$i]>=.65)$i++;
        if($i-$start<=$maxRule&&$start>0&&$i<$length&&$quiet[$start-1]&&$quiet[$i]){
            for($j=$start;$j<$i;$j++)$quiet[$j]=true;
        }
    }
    $all=[];$minGap=max(2,(int)ceil($cell*.016));
    for($i=0;$i<$length;){
        if(!$quiet[$i]){$i++;continue;}
        $start=$i;while($i<$length&&$quiet[$i])$i++;
        if($i-$start>=$minGap&&$start>0&&$i<$length)$all[]=[$start,$i];
    }
    $chosen=[];$previous=0;
    for($k=1;$k<$parts;$k++){
        $expected=$k*$cell;$lo=max(1,(int)floor($expected-$cell*.39));$hi=min($length-1,(int)ceil($expected+$cell*.39));
        $best=null;$bestScore=INF;
        foreach($all as [$a,$b]){
            $left=max($a,$lo);$right=min($b,$hi);
            if($right-$left<$minGap)continue;
            // Prefer a long quiet interval, then a cut close to its expected position.
            $cut=(int)round(($left+$right)/2);
            $ruleStart=null;$ruleEnd=null;
            for($j=$left;$j<$right;$j++)if($profile[$j]>=.65){$ruleStart??=$j;$ruleEnd=$j+1;}
            if($ruleStart!==null)$cut=(int)round(($ruleStart+$ruleEnd)/2);
            if($cut-$previous<$cell*.45||$length-$cut<($parts-$k-1)*$cell*.45+$cell*.45)continue;
            $score=abs($cut-$expected)/$cell-1.15*min(.24,($right-$left)/$cell);
            if($score<$bestScore){
                $trim=max(1,min((int)floor(($right-$left)/4),(int)round($cell*.035)));
                $before=max($left,$cut-$trim);$after=min($right,$cut+$trim);
                if($ruleStart!==null){$before=min($before,$ruleStart);$after=max($after,$ruleEnd);}
                $best=['cut'=>$cut,'before'=>$before,'after'=>$after];$bestScore=$score;
            }
        }
        if($best===null)throw new DomainException('No clear paper gap at '.$axis.' division '.$k.'. Adjust the crop lines manually; the original sheet is preserved.');
        $chosen[]=$best;$previous=$best['cut'];
    }
    return $chosen;
}
function ptc_intervals(array $gaps,int $length): array {
    $out=[];$start=0;
    foreach($gaps as $gap){
        if($gap['before']<=$start||$gap['after']>=$length)throw new DomainException('Crop divisions overlap.');
        $out[]=[$start,$gap['before']];$start=$gap['after'];
    }
    $out[]=[$start,$length];return $out;
}
function ptc_guide_axis(mixed $values,int $parts,int $length): array {
    if(!is_array($values)||!array_is_list($values)||count($values)!==$parts-1)throw new DomainException('Enter every crop division.');
    $gaps=[];$last=0;$min=max(2,(int)floor($length/$parts*.35));
    foreach($values as $value){
        if(!is_int($value)&&!is_float($value))throw new DomainException('Crop divisions must be numeric percentages.');
        if(!is_finite((float)$value)||$value<=0||$value>=100)throw new DomainException('Each crop division must be between 0 and 100 percent.');
        $cut=(int)round($length*$value/100);
        if($cut-$last<$min||$length-$cut<$min)throw new DomainException('Crop divisions must be ordered and leave space for every drawing.');
        $gaps[]=['cut'=>$cut,'before'=>$cut,'after'=>$cut];$last=$cut;
    }
    return $gaps;
}
function ptc_percentages(array $gaps,int $length): array {
    return array_map(static fn($g)=>round(100*$g['cut']/$length,3),$gaps);
}
function ptc_layout(array $mask,int $cols,int $rows,int $width,int $height,?array $manual=null): array {
    $mw=$mask['width'];$mh=$mask['height'];
    $ygaps=$manual===null?ptc_axis_gaps(ptc_row_profile($mask),$rows,'row'):ptc_guide_axis($manual['rows']??null,$rows,$mh);
    if($manual!==null&&(!is_array($manual['columns']??null)||!array_is_list($manual['columns'])||count($manual['columns'])!==$rows))
        throw new DomainException('Enter the column divisions for every row.');
    $guide=['rows'=>ptc_percentages($ygaps,$mh),'columns'=>[]];$rects=[];
    foreach(ptc_intervals($ygaps,$mh) as $r=>[$top,$bottom]){
        $xgaps=$manual===null?ptc_axis_gaps(ptc_column_profile($mask,$top,$bottom),$cols,'column in row '.($r+1)):ptc_guide_axis($manual['columns'][$r],$cols,$mw);
        $guide['columns'][]=ptc_percentages($xgaps,$mw);
        foreach(ptc_intervals($xgaps,$mw) as [$left,$right]){
            // Reject empty cells before writing any files. This catches a sheet
            // with a missing panel or a division through an unoccupied area.
            $ink=0;
            for($y=$top;$y<$bottom;$y++)$ink+=substr_count(substr($mask['rows'][$y],$left,$right-$left),"\x01");
            if($ink<max(6,(int)ceil(($right-$left)*($bottom-$top)*.00035)))
                throw new DomainException('Paper cell '.(count($rects)+1).' is nearly empty. Review its crop divisions; the original sheet is preserved.');
            $x0=(int)round($left*$width/$mw);$x1=(int)round($right*$width/$mw);
            $y0=(int)round($top*$height/$mh);$y1=(int)round($bottom*$height/$mh);
            $rects[]=['x'=>$x0,'y'=>$y0,'width'=>$x1-$x0,'height'=>$y1-$y0];
        }
    }
    if(count($rects)!==$cols*$rows)throw new DomainException('Unexpected crop count.');
    return ['rects'=>$rects,'guide'=>$guide];
}
function ptc_detect($sheet,int $cols,int $rows,?array $manual=null): array {
    return ptc_layout(ptc_mask($sheet),$cols,$rows,imagesx($sheet),imagesy($sheet),$manual);
}
function ptc_default_guide(int $cols,int $rows): array {
    $xs=[];$ys=[];
    for($i=1;$i<$cols;$i++)$xs[]=round(100*$i/$cols,3);
    for($i=1;$i<$rows;$i++)$ys[]=round(100*$i/$rows,3);
    return ['rows'=>$ys,'columns'=>array_fill(0,$rows,$xs)];
}
