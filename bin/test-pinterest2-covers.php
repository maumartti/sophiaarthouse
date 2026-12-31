<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/pinterest-tutorials.php';
function ptv_check(bool $ok,string $label): void {
    if(!$ok)throw new RuntimeException('Failed: '.$label);
}
ptv_check(count(pt_designs())===9,'nine templates');
$paperAsset=imagecreatefromjpeg(dirname(__DIR__).'/dist/assets/tutorial-vintage-paper.jpg');
ptv_check($paperAsset!==false,'shared paper asset opens');
$sum=[0,0,0];$samples=0;
for($y=150;$y<1350;$y+=100)for($x=100;$x<900;$x+=100){
    $pixel=imagecolorat($paperAsset,$x,$y);$sum[0]+=($pixel>>16)&255;$sum[1]+=($pixel>>8)&255;$sum[2]+=$pixel&255;$samples++;
}
imagedestroy($paperAsset);
ptv_check(($sum[0]-$sum[2])/$samples<20&&$sum[2]/$samples>215,'light neutral ivory, not yellow');
$warm=imagecreatetruecolor(100,100);
imagefill($warm,0,0,imagecolorallocate($warm,251,225,169));
imagefilledellipse($warm,50,50,30,30,imagecolorallocate($warm,50,40,30));
ptv_neutralize_sheet($warm);
$corner=imagecolorat($warm,0,0);$darkPixel=imagecolorat($warm,50,50);
ptv_check((($corner>>16)&255)===239&&($corner&255)===227,'warm source paper normalized');
ptv_check((($darkPixel>>16)&255)<80,'graphite shading preserved');
imagedestroy($warm);


$animal=['category'=>'Animals','headline'=>'How to Draw a Penguin','title'=>'How to Draw a Penguin'];
$head=['category'=>'People & Activities','headline'=>'How to Draw a Head','title'=>'How to Draw a Head'];
$full=['category'=>'People & Activities','headline'=>'How to Draw a Full Body','title'=>'Full body drawing'];
$animalAuto=pt_select_designs('auto',$animal);
ptv_check($animalAuto[0]==='vintage-animal'&&in_array('vintage-preview',$animalAuto,true),'animal default and new preview');
ptv_check(pt_select_designs('auto',$animal,['vintage-animal'])[0]==='vintage-preview','animal main cover rotation');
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
// The new animal crop removes the accidental frame and avoids enlarging blank margins.
$framed=imagecreatetruecolor(300,400);
imagefill($framed,0,0,imagecolorallocate($framed,239,234,227));
$line=imagecolorallocate($framed,184,181,177);
imagerectangle($framed,25,30,275,370,$line);
imageellipse($framed,150,200,100,120,$line);
$cropped=ptv_ink_image($framed,'#34312d',true);imagedestroy($framed);
ptv_check($cropped['w']<135&&$cropped['h']<155&&$cropped['w']>90&&$cropped['h']>105,'animal tightly crops the sketch instead of its frame');
ptv_check(is_readable(pc_cover_font_path('Lora-BoldItalic')),'bundled animal headline font');
$job=['settings'=>['cta'=>true,'cta_text'=>'tutorial','border'=>true],
    'plan'=>['headline'=>'How to Draw a Head'],
    'artwork'=>['steps'=>array_fill(0,6,['path'=>'fixture'])]];
foreach(array_diff(array_keys(pt_designs()),['vintage-preview','multi-formas']) as $design){
    $svg=pt_cover_svg($job,$design,'#efeae2','#34312d','#a49989',static fn($path,$color)=>$ink);
    ptv_check(stripos($svg,'View Full Tutorial')!==false&&str_contains($svg,'SOPHIAARTHOUSE.COM'),'CTA and branding '.$design);
    ptv_check(substr_count($svg,'data:image/jpeg;base64,')===1&&str_contains($svg,'#pt-paper-texture'),'single shared paper texture '.$design);
    $render=pc_cover_rasterize($svg,$design==='vintage-animal');
    try{ptv_check(imagesx($render)===1000&&imagesy($render)===1500,'render size '.$design);}
    finally{imagedestroy($render);}
    echo "OK: ".$design."\n";
}
// Four samples, but actual total steps; the button can be removed independently.
// The animal layout features exactly six real stages, plus the large finish.
$job['plan']['headline']='Draw a Hen in Profile';
$job['artwork']['steps']=array_map(static fn($i)=>['path'=>'fixture-'.$i],range(0,9));
$loaded=[];
$svg=ptv_cover_svg($job,'vintage-animal','#efeae2','#34312d','#a49989',static function($path,$color)use($ink,&$loaded){$loaded[]=$path;return $ink;});
ptv_check($loaded===['fixture-0','fixture-2','fixture-4','fixture-5','fixture-7','fixture-9'],'six real animal stages sampled');
ptv_check(substr_count($svg,'data:image/png;base64,')===7,'six stages plus final artwork');
ptv_check(str_contains($svg,'How to Draw')&&str_contains($svg,'a Hen in Profile')&&str_contains($svg,'in 10 Easy Steps')&&str_contains($svg,'font-family="Lora"'),'large animal title and true count');
ptv_check(str_contains($svg,'animal-paper-clip')&&!str_contains($svg,'>Sophia Art House<'),'torn card, no small header');
$job['settings']['cta']=false;$job['settings']['border']=false;
$svg=ptv_cover_svg($job,'vintage-animal','#efeae2','#34312d','#a49989',static fn($path,$color)=>$ink);
ptv_check(!str_contains($svg,'View Full Tutorial')&&!str_contains($svg,'#e60023'),'animal CTA optional');
$job['settings']['cta']=true;$job['settings']['border']=true;
$job['plan']['headline']='How to Draw an Otter';
$job['artwork']['steps']=array_map(static fn($i)=>['path'=>'fixture-'.$i],range(0,9));
$loaded=[];
$svg=ptv_cover_svg($job,'vintage-preview','#efeae2','#34312d','#a49989',static function($path,$color)use($ink,&$loaded){$loaded[]=$path;return $ink;});
ptv_check($loaded===['fixture-0','fixture-3','fixture-6','fixture-9'],'exactly four real sampled stages');
ptv_check(str_contains($svg,'10 Easy Steps')&&str_contains($svg,'View Full Tutorial'),'actual count and enabled CTA');
$render=pc_cover_rasterize($svg);
try{ptv_check(imagesx($render)===1000&&imagesy($render)===1500,'render preview size');}finally{imagedestroy($render);}
$job['settings']['cta']=false;$job['settings']['border']=false;
$svg=ptv_cover_svg($job,'vintage-preview','#efeae2','#34312d','#a49989',static fn($path,$color)=>$ink);
ptv_check(!str_contains($svg,'View Full Tutorial')&&!str_contains($svg,'#e60023')&&str_contains($svg,'10 Easy Steps'),'optional CTA removed');
echo "OK: vintage-preview (with and without CTA)\n";
echo "Pinterest 2 cover tests passed.\n";
