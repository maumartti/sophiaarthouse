<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require_once dirname(__DIR__).'/app/pinterest-tutorials.php';
function ai_cover_check(bool $ok,string $message): void {if(!$ok)throw new RuntimeException('Failed: '.$message);}
$base=['topic'=>'Penguin','category'=>'Animals','count'=>10,'quality'=>'high','style'=>'pencil','primary'=>'vintage-animal','cta'=>'1','border'=>'1'];
$local=pt_settings($base);
ai_cover_check($local['cover_mode']==='local'&&$local['cover_quality']==='medium','legacy tutorials remain local');
$settings=pt_settings($base+['cover_mode'=>'ai','cover_quality'=>'low']);
ai_cover_check($settings['cover_mode']==='ai'&&$settings['cover_quality']==='low'&&$settings['quality']==='high','independent cover quality');
foreach([['cover_mode'=>'bad'],['cover_quality'=>'bad']] as $invalid){
    try{pt_settings(array_replace($base,$invalid));throw new RuntimeException('Invalid AI cover selection accepted');}catch(DomainException $e){}
}
$job=['settings'=>$settings,'plan'=>['headline'=>'Draw a Humpback Whale','category'=>'Animals','subject'=>'Humpback whale in profile'],
    'artwork'=>['steps'=>array_fill(0,10,['path'=>'fixture'])]];
foreach(array_keys(pt_designs()) as $design){
    $payload=pta_cover_payload($job,$design,$settings);
    ai_cover_check($payload['n']===1&&$payload['size']==='1024x1536'&&$payload['quality']==='low','one affordable portrait request '.$design);
    ai_cover_check(str_contains($payload['prompt'],'How to Draw a Humpback Whale')&&str_contains($payload['prompt'],'in 10 Easy Steps'),'real title and count '.$design);
    ai_cover_check(str_contains($payload['prompt'],'attached actual tutorial sheet')&&str_contains($payload['prompt'],'blank ivory paper'),'real source reference and footer '.$design);
}
$multi=pta_cover_prompt($job,'multi-formas',$settings);
ai_cover_check(str_contains($multi,'UNFINISHED work-in-progress')&&str_contains($multi,'asymmetric groups')&&str_contains($multi,'large headline'),'Multi Formas previews process');
try{pt_settings(array_replace($base,['primary'=>'multi-formas']));throw new RuntimeException('AI-only style accepted locally');}catch(DomainException $e){}
$multiSettings=pt_settings(array_replace($base,['primary'=>'multi-formas','cover_mode'=>'ai','format'=>'ideas']));
ai_cover_check(pt_is_ideas($multiSettings)&&$multiSettings['cover_mode']==='ai','AI collection format');
$ideaJob=$job;$ideaJob['plan']['headline']='10 Simple Whale Drawing Ideas';
$multiIdeas=pta_cover_prompt($ideaJob,'multi-formas',$multiSettings);
ai_cover_check(str_contains($multiIdeas,'10 Simple Whale Drawing Ideas')&&!str_contains($multiIdeas,'in 10 Easy Steps')&&str_contains($multiIdeas,'independent drawing ideas'),'No fake step count for idea collections');
$prompt=pta_cover_prompt($job,'vintage-animal',$settings);
ai_cover_check(str_contains($prompt,'6 large clear progressive pencil studies')&&!str_contains($prompt,'10 large clear progressive pencil studies'),'six previews with actual count');
$job['plan']=['headline'=>'How to Draw a Male Body','category'=>'People & Activities','subject'=>'Standing figure'];
$prompt=pta_cover_prompt($job,'anatomy-vertical',$settings);
ai_cover_check(!str_contains($prompt,'in 10 Easy Steps')&&str_contains($prompt,'Do not add a step-count'),'anatomy headline has no count');
if(function_exists('imagecreatetruecolor')&&function_exists('imagettftext')&&is_readable(pc_font())){
    $source=imagecreatetruecolor(1024,1536);imagefill($source,0,0,imagecolorallocate($source,239,234,227));
    $im=pta_finish_image($source,$settings);
    ai_cover_check(imagesx($im)===1000&&imagesy($im)===1500,'final Pinterest dimensions');
    $red=0xe60023;
    ai_cover_check((imagecolorat($im,200,1330)&0xffffff)===$red,'optional red button');
    ai_cover_check((imagecolorat($im,6,200)&0xffffff)===$red,'optional red border');
    imagedestroy($im);$im=pta_finish_image($source,array_replace($settings,['cta'=>false,'border'=>false]));
    ai_cover_check((imagecolorat($im,200,1330)&0xffffff)!==$red,'button removed');
    ai_cover_check((imagecolorat($im,6,200)&0xffffff)!==$red,'border removed');
    imagedestroy($im);imagedestroy($source);
}
echo "Pinterest 2 AI cover tests passed (no AI requests or database writes).\n";
