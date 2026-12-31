<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require_once dirname(__DIR__).'/app/pinterest-tutorials.php';
function pt_test(bool $ok,string $message): void {if(!$ok)throw new RuntimeException($message);}
$s=pt_settings(['topic'=>'Dibujar un pingüino','category'=>'auto','count'=>6,'quality'=>'high','style'=>'pencil','primary'=>'auto','cta'=>'1','border'=>'1']);
pt_test($s['cta']&&$s['border']&&$s['count']===6,'Settings');
foreach([4,6,8,10,15,20] as $count){[$c,$r,$w,$h]=pt_grid($count);pt_test($c*$r===$count&&$w>0&&$h>0,'Grid '.$count);}
try{pt_settings(array_replace($s,['count'=>9]));throw new RuntimeException('Invalid count accepted');}catch(DomainException $e){}
$p=['title'=>'How to Draw a Penguin','headline'=>'How to Draw a Penguin','excerpt'=>'Learn to sketch a penguin.','seo_title'=>'How to Draw a Penguin','seo_description'=>'A pencil tutorial for beginners.','intro'=>'Start with light shapes.','closing'=>'Practice with another pose.','category'=>'Animals','subcategory'=>'Penguins','subject'=>'A standing penguin in three-quarter view','steps'=>[],'pins'=>[]];
for($i=0;$i<6;$i++)$p['steps'][]=['title'=>'Stage '.($i+1),'alt'=>'Penguin illustration stage '.($i+1),'visual'=>'Add the next feature','paragraph'=>'Draw lightly and compare proportions.'];
for($i=0;$i<3;$i++)$p['pins'][]=['title'=>'How to Draw a Penguin','description'=>'Explore the complete drawing tutorial.'];
$plan=pt_validate_plan($p,$s);pt_test(count($plan['steps'])===6&&count($plan['pins'])===3,'Plan counts');
pt_test($plan['category']==='Animals','Automatic category');
pt_test(pt_validate_plan($p,array_replace($s,['category'=>'Education']))['category']==='Education','Explicit category');
try{pt_validate_plan(array_replace($p,['headline'=>'Penguin in 6 Easy Steps']),$s);throw new RuntimeException('A numbered cover title was accepted');}catch(DomainException $e){}
try{pt_validate_plan(array_replace($p,['steps'=>array_slice($p['steps'],0,5)]),$s);throw new RuntimeException('Incomplete plan accepted');}catch(DomainException $e){}
$steps=[];foreach($plan['steps'] as $i=>$step){$step['path']='/uploads/blog/'.str_pad((string)$i,32,'0',STR_PAD_LEFT).'.jpg';$steps[]=$step;}
$sheet='/uploads/blog/'.str_repeat('a',32).'.jpg';$preview='/uploads/blog/'.str_repeat('b',32).'.jpg';
$job=['settings'=>$s,'plan'=>$plan,'artwork'=>['steps'=>$steps,'sheet'=>$sheet]];
$body=pt_content($job,$preview);$images=blog_content_images($body);
pt_test(count($images)===8&&isset($images[$sheet],$images[$preview]),'Article includes each step, complete reference and alternate covers');
$newSteps=$steps;
foreach($newSteps as $i=>&$step)$step['path']='/uploads/blog/'.str_pad((string)($i+100),32,'0',STR_PAD_LEFT).'.jpg';
unset($step);
$repaired=pt_replace_crop_links($body,$steps,$newSteps);
$repairedImages=blog_content_images($repaired);
pt_test(count($repairedImages)===8&&isset($repairedImages[$sheet],$repairedImages[$preview]),'Repair retains original sheet and cover preview');
foreach($newSteps as $i=>$step)pt_test(isset($repairedImages[$step['path']])&&!isset($repairedImages[$steps[$i]['path']])&&$repairedImages[$step['path']]['alt']===$images[$steps[$i]['path']]['alt'],'Replace only drawing path and keep alt text');
pt_test(pt_replace_crop_links($repaired,$newSteps,$steps)===$body,'Repair preserves article text exactly');
$pending=$job;$pending['artwork']['steps']=[];$pending['artwork']['crop_error']='Review divisions';
pt_test(pt_work_stage($pending)==='crop'&&!pt_crops_ready($pending),'Incomplete crops stop cover generation');

foreach($images as $image)pt_test(!$image['download'],'Tutorial images do not use coloring page download buttons');
pt_test(str_contains(pt_image_prompt($job),'EXACTLY 2 equal-width columns and 3 equal-height rows'),'Ordered image prompt');
pt_test(count(pt_designs())===9,'Nine cover templates');
// Longer tutorials have a real 512x512 cell per stage, not fewer or smaller steps.
foreach([15=>[3,5,1536,2560],20=>[4,5,2048,2560]] as $count=>$expected){
    $longSettings=pt_settings(array_replace($s,['count'=>$count]));
    pt_test($longSettings['count']===$count,'Accept '.$count.' steps');
    [$cols,$rows,$w,$h]=pt_grid($count);
    pt_test([$cols,$rows,$w,$h]===$expected,'Large sheet '.$count);
    pt_test(pinterest_ai_output_dimensions($w.'x'.$h)===[$w,$h],'API dimensions '.$count);
    for($i=0;$i<$count;$i++){
        $bounds=pt_cell_bounds($count,$i);
        pt_test($bounds===['x'=>($i%$cols)*512,'y'=>intdiv($i,$cols)*512,'width'=>512,'height'=>512],'Cell '.$i.' of '.$count);
    }
    $longPlan=$p;$longPlan['steps']=[];
    for($i=0;$i<$count;$i++)$longPlan['steps'][]=array_replace($p['steps'][0],['title'=>'Stage '.($i+1),'alt'=>'Illustration stage '.($i+1)]);
    $longPlan=pt_validate_plan($longPlan,$longSettings);
    $longSteps=[];foreach($longPlan['steps'] as $i=>$step){$step['path']='/uploads/blog/'.str_pad((string)$i,32,'0',STR_PAD_LEFT).'.jpg';$longSteps[]=$step;}
    $longJob=['settings'=>$longSettings,'plan'=>$longPlan,'artwork'=>['steps'=>$longSteps,'sheet'=>$sheet]];
    $longImages=blog_content_images(pt_content($longJob,$preview));
    pt_test(count($longImages)===$count+2,'Every illustration appears in article '.$count);
    pt_test(str_contains(pt_image_prompt($longJob),'stage '.$count.':'),'Last real stage in prompt '.$count);
    $cover=pta_cover_payload($longJob,'vintage-animal',$longSettings);
    pt_test(str_contains($cover['prompt'],'in '.$count.' Easy Steps')&&str_contains($cover['prompt'],'six real representative stages')&&$cover['size']==='1024x1536','Compact reference, true step count and fixed cover dimensions '.$count);
    $samples=ptv_samples($count,6,true);
    pt_test(count($samples)===6&&$samples[0]===0&&$samples[5]===$count-1,'Six true previews '.$count);
}
$ideasSettings=pt_settings(['topic'=>'Rose ideas','category'=>'Plants','count'=>6,'quality'=>'high','style'=>'pencil','primary'=>'multi-formas','format'=>'ideas','cover_mode'=>'ai']);
$ideasPlan=array_replace($p,['headline'=>'6 Simple Rose Drawing Ideas','title'=>'6 Simple Rose Drawing Ideas','category'=>'Plants','subject'=>'Rose sketches']);
$ideasPlan=pt_validate_plan($ideasPlan,$ideasSettings);
$ideasJob=array_replace($job,['settings'=>$ideasSettings,'plan'=>$ideasPlan]);
pt_test(str_contains(pt_image_prompt($ideasJob),'Distinct variations and viewpoints')&&str_contains(pt_content($ideasJob,$preview),'### Idea 1:'),'Independent drawing ideas');
try{pt_validate_plan(array_replace($ideasPlan,['headline'=>'15 Simple Rose Drawing Ideas']),$ideasSettings);throw new RuntimeException('Incorrect idea count accepted');}catch(DomainException $e){}
if(function_exists('imagecreatetruecolor')){
    foreach([[1024,1536],[1536,1024],[1024,1024],[1536,2560],[2048,2560]] as [$w,$h]){
        $im=imagecreatetruecolor($w,$h);if($w===2048&&$h===2560){imagefill($im,0,0,imagecolorallocate($im,239,234,227));ptv_neutralize_sheet($im);}
        ob_start();imagejpeg($im);$bytes=ob_get_clean();imagedestroy($im);
        pt_test(pinterest_ai_decode(['data'=>[['b64_json'=>base64_encode($bytes)]]],$w,$h)===$bytes,'Image decode '.$w.'x'.$h);
    }
}
if(function_exists('imagettfbbox'))pt_test(str_contains(pt_title_svg('How to Draw a Penguin','#302d29'),'<text'),'SVG headline');
echo "Pinterest 2 tests passed (no API requests or database writes).\n";

