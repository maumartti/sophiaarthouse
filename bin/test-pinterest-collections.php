<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require_once dirname(__DIR__).'/app/pinterest-collections.php';
function pc_test(bool $condition,string $message): void {if(!$condition)throw new RuntimeException($message);}
$s=pc_settings(['topic'=>'Ocean animals','category'=>'Animals','count'=>20,'grid'=>6,'quality'=>'medium','style'=>'balanced','type'=>'coloring']);
pc_test(pc_grid(4)===[2,2]&&pc_grid(6)===[2,3]&&pc_grid(9)===[3,3],'Grid dimensions');
pc_test((int)ceil($s['count']/$s['grid'])===4,'Partial grid request count');
try {pc_settings(array_replace($s,['grid'=>8]));throw new RuntimeException('Invalid grid accepted');}catch(DomainException $e){}
$plan=['title'=>'20 Ocean Animal Coloring Pages','excerpt'=>'Printable ocean animals.','seo_title'=>'Ocean Animal Coloring Pages','seo_description'=>'Print 20 ocean animal coloring pages.','intro'=>'Choose a page and color it.','closing'=>'Print at fit to page.','drawings'=>[],'pins'=>[]];
for($i=0;$i<20;$i++)$plan['drawings'][]=['title'=>'Ocean animal '.($i+1),'alt'=>'Ocean animal '.($i+1),'subcategory'=>'Ocean animal','visual'=>'A black line ocean animal','paragraph'=>'Try different colors.'];
for($i=0;$i<5;$i++)$plan['pins'][]=['title'=>'20 Ocean Coloring Pages','description'=>'Print the full collection.','headline'=>'20 Ocean Coloring Pages'];
$valid=pc_validate_plan($plan,$s);
pc_test(count($valid['drawings'])===20&&count($valid['pins'])===5,'Plan counts');
pc_test(count(pc_categories())===13,'Available category groups');
pc_test($valid['drawings'][0]['category']==='Animals','Manual category remains compatible with old plans');
$auto=pc_settings(array_replace($s,['category'=>'auto']));
$categorized=$plan;
foreach($categorized['drawings'] as $i=>&$drawing)$drawing['category']=$i===1?'Plants':'Animals';
unset($drawing);
$automatic=pc_validate_plan($categorized,$auto);
pc_test($automatic['drawings'][0]['category']==='Animals'&&$automatic['drawings'][1]['category']==='Plants','Automatic category per drawing');
pc_test(pc_validate_plan($categorized,$s)['drawings'][1]['category']==='Animals','Explicit category overrides AI');
$custom=pc_settings(array_replace($s,['category'=>'__custom__','custom_category'=>'Architecture']));
pc_test($custom['category']==='Architecture','Custom category is preserved');
try{pc_validate_plan($plan,$auto);throw new RuntimeException('Missing automatic category accepted');}catch(DomainException $e){}

$bad=$plan;array_pop($bad['drawings']);
try{pc_validate_plan($bad,$s);throw new RuntimeException('Incomplete plan accepted');}catch(DomainException $e){}
$drawings=[];foreach($valid['drawings'] as $i=>$d){$d['path']='/uploads/blog/'.str_pad((string)$i,32,'0',STR_PAD_LEFT).'.jpg';$drawings[]=$d;}
$body=pc_article_content(['plan'=>$valid,'drawings'=>$drawings]);
pc_test(count(blog_content_images($body))===20,'Article includes all drawings');
foreach(blog_content_images($body) as $d)pc_test($d['download'],'Every drawing has a download');
echo "Collection tests passed (no API requests).\n";
