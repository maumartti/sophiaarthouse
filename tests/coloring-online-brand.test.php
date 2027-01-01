<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/coloring-online-brand.php';
function brand_check(bool $ok,string $message): void {
    if(!$ok){fwrite(STDERR,$message.PHP_EOL);exit(1);}
}
brand_check(pc_girly_travel(['settings'=>['topic'=>'30 Free Girly Travel Coloring Pages']]),'Girly travel collection not identified');
brand_check(!pc_girly_travel(['settings'=>['topic'=>'Travel vehicles']]),'Unrelated collection forced to pink');
$original=imagecreatetruecolor(1024,1536);
$white=imagecolorallocate($original,255,255,255);
$black=imagecolorallocate($original,0,0,0);
imagefill($original,0,0,$white);
imagefilledrectangle($original,200,1400,824,1490,$black);
foreach([false,true] as $cover){
    $result=pc_online_footer_image($original,$cover);
    brand_check(imagesx($result)===1024&&imagesy($result)===1536,'Output dimensions changed');
    $colorful=false;
    for($y=1460;$y<1536;$y++)for($x=0;$x<1024;$x+=2){
        $px=imagecolorat($result,$x,$y);$rgb=[($px>>16)&255,($px>>8)&255,$px&255];
        if(max($rgb)-min($rgb)>100){$colorful=true;break 2;}
    }
    brand_check($colorful,'Rainbow wheel missing from footer');
    imagedestroy($result);
}
imagedestroy($original);
echo "Online coloring footer checks passed.\n";
