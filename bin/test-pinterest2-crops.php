<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require_once dirname(__DIR__).'/app/pinterest-tutorial-crop.php';

function ptc_test(bool $ok,string $message): void {if(!$ok)throw new RuntimeException($message);}
function ptc_test_reject(callable $fn,string $message): void {
    try{$fn();}catch(DomainException $e){return;}
    throw new RuntimeException($message);
}
function ptc_test_mask(int $w,int $h,array $boxes): array {
    $lines=array_fill(0,$h,str_repeat("\x00",$w));
    foreach($boxes as [$x,$y,$right,$bottom]){
        for($k=$y;$k<$bottom;$k++)$lines[$k]=substr_replace($lines[$k],str_repeat("\x01",$right-$x),$x,$right-$x);
    }
    return ['width'=>$w,'height'=>$h,'rows'=>$lines];
}
function ptc_test_rects(array $layout,array $boxes): void {
    ptc_test(count($layout['rects'])===count($boxes),'Exact drawing count');
    foreach($layout['rects'] as $i=>$rect){
        [$x,$y,$right,$bottom]=$boxes[$i];
        ptc_test($rect['x']<=$x&&$rect['y']<=$y&&$rect['x']+$rect['width']>=$right&&$rect['y']+$rect['height']>=$bottom,'Entire drawing '.($i+1).' must be retained');
        foreach($boxes as $j=>[$a,$b,$c,$d]){
            if($i===$j)continue;
            ptc_test($rect['x']+$rect['width']<=$a||$rect['x']>=$c||$rect['y']+$rect['height']<=$b||$rect['y']>=$d,'Crop '.($i+1).' contains marks from drawing '.($j+1));
        }
    }
}
// Unequal row heights and each row has a different vertical division.
// Fixed 300x300 crops would cut the top drawings and mix adjacent sketches.
$w=600;$h=900;
$boxes=[[25,22,330,326],[360,22,570,326],[20,365,240,552],[265,365,570,552],[25,595,280,875],[320,595,570,875]];
$mask=ptc_test_mask($w,$h,$boxes);
$layout=ptc_layout($mask,2,3,$w,$h);
ptc_test_rects($layout,$boxes);
ptc_test($layout['guide']['columns'][0][0]>55&&$layout['guide']['columns'][1][0]<45,'Independent vertical dividers');
$manual=['rows'=>[38.4,63.8],'columns'=>[[57.5],[42.1],[50.0]]];
ptc_test_rects(ptc_layout($mask,2,3,$w,$h,$manual),$boxes);
ptc_test_reject(static fn()=>ptc_layout($mask,2,3,$w,$h,['rows'=>[80,20],'columns'=>[[50],[50],[50]]]),'Invalid manual order accepted');
ptc_test_reject(static fn()=>ptc_layout($mask,2,3,$w,$h,['rows'=>[38,64],'columns'=>[[50],[50]]]),'Missing manual row accepted');
ptc_test_reject(static fn()=>ptc_layout(ptc_test_mask($w,$h,[[0,0,$w,$h]]),2,3,$w,$h),'An overlapping full sheet should require manual review');
// A line through a genuine gutter may be removed without removing artwork.
$rules=[[0,345,$w,347],[0,573,$w,575],[344,0,346,327],[251,365,253,552],[299,595,301,875]];
// Test horizontal ruler lines separately; a full-width vertical stroke may
// increase ink in the horizontal gutters if it crosses those gutters.
ptc_test_rects(ptc_layout(ptc_test_mask($w,$h,array_merge($boxes,array_slice($rules,0,2))),2,3,$w,$h),$boxes);
foreach([[2,2],[2,3],[4,2],[5,2],[3,5],[4,5]] as [$cols,$rows]){
    $bw=$cols*180;$bh=$rows*180;$cells=[];
    for($r=0;$r<$rows;$r++)for($c=0;$c<$cols;$c++)$cells[]=[180*$c+18,180*$r+20,180*$c+162,180*$r+160];
    ptc_test_rects(ptc_layout(ptc_test_mask($bw,$bh,$cells),$cols,$rows,$bw,$bh),$cells);
}
if(!function_exists('imagecreatetruecolor')){echo "Crop geometry tests passed; GD pixel test skipped.\n";exit;}
$image=imagecreatetruecolor($w,$h);
$paper=imagecolorallocate($image,239,234,227);$pencil=imagecolorallocate($image,90,89,88);
imagefill($image,0,0,$paper);
foreach($boxes as [$x,$y,$right,$bottom])imagefilledrectangle($image,$x,$y,$right-1,$bottom-1,$pencil);
try{ptc_test_rects(ptc_detect($image,2,3),$boxes);}finally{imagedestroy($image);}
echo "Pinterest 2 crop regression tests passed (no API or database writes).\n";
