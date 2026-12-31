<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/pinterest-tutorials.php';
function ptv_check(bool $ok,string $label): void {
    if(!$ok)throw new RuntimeException('Failed: '.$label);
}
ptv_check(count(pt_designs())===7,'seven templates');
$animal=['category'=>'Animals','headline'=>'How to Draw a Penguin','title'=>'How to Draw a Penguin'];
$head=['category'=>'People & Activities','headline'=>'How to Draw a Head','title'=>'How to Draw a Head'];
$full=['category'=>'People & Activities','headline'=>'How to Draw a Full Body','title'=>'Full body drawing'];
ptv_check(pt_select_designs('auto',$animal)[0]==='vintage-animal','animal default');
$anatomy=pt_select_designs('auto',$head,['anatomy-vertical']);
ptv_check(count($anatomy)===3&&count(array_unique($anatomy))===3&&$anatomy[0]!=='anatomy-vertical','anatomy rotates');
ptv_check(pt_design_family($full)==='general','full body is not a part');
foreach(array_keys(pt_designs()) as $design){
    $selected=pt_select_designs($design,$animal);
    ptv_check(count($selected)===3&&count(array_unique($selected))===3&&$selected[0]===$design,'manual style '.$design);
}
ptv_check(ptv_samples(6,6,true)===[0,1,2,3,4,5],'animal six cells');
ptv_check(ptv_samples(10,3,false)===[0,4,8],'anatomy sample');
$fixture=imagecreatetruecolor(300,400);
imagefill($fixture,0,0,imagecolorallocate($fixture,248,245,239));
$dark=imagecolorallocate($fixture,50,47,43);
imagefilledellipse($fixture,150,210,160,260,$dark);imagefilledellipse($fixture,150,98,98,98,$dark);
$ink=ptv_ink_image($fixture,'#33281b');imagedestroy($fixture);
$png=imagecreatefromstring(base64_decode(substr($ink['uri'],strlen('data:image/png;base64,')),true));
ptv_check($png!==false,'transparent mask encoded');
ptv_check(((imagecolorat($png,0,0)>>24)&127)===127,'paper removed');
ptv_check(((imagecolorat($png,(int)($ink['w']/2),(int)($ink['h']/2))>>24)&127)<40,'graphite retained');
imagedestroy($png);
$job=['settings'=>['cta'=>true,'cta_text'=>'tutorial','border'=>true],
    'plan'=>['headline'=>'How to Draw a Head'],
    'artwork'=>['steps'=>array_fill(0,6,['path'=>'fixture'])]];
foreach(['vintage-animal','anatomy-vertical','anatomy-horizontal','anatomy-collage'] as $design){
    $svg=ptv_cover_svg($job,$design,'#f4e8d4','#33281b','#a58a62',static fn($path,$color)=>$ink);
    ptv_check(str_contains($svg,'View Full Tutorial')&&str_contains($svg,'SOPHIAARTHOUSE.COM'),'CTA and branding '.$design);
    $render=pc_cover_rasterize($svg);
    try{ptv_check(imagesx($render)===1000&&imagesy($render)===1500,'render size '.$design);}
    finally{imagedestroy($render);}
    echo "OK: ".$design."\n";
}
echo "Pinterest 2 cover tests passed.\n";
