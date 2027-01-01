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

pc_test(count(pc_cover_templates())===9,'Nine cover templates');
pc_test(count(pc_cover_palettes())===28,'Twenty general palettes and eight pink-violet palettes');
$history=[];
for($post=0;$post<50;$post++){
    $selected=pc_cover_choose($history);
    $styles=array_column($selected,'template_id');
    pc_test(count($styles)===5&&count(array_unique($styles))===5,'Five distinct styles');
    pc_test(count(array_unique(array_column($selected,'palette_id')))===5,'Different palettes per post');
    foreach($history as $old){
        pc_test($selected[0]['template_id']!==$old[0]['template_id'],'First style never repeats the three recent first covers');
        foreach($selected as $choice)foreach($old as $prior)if(!pc_cover_monochrome($choice['template_id']))pc_test($choice!==$prior,'No exact color template/palette pair repeats');
    }
    if($history)pc_test(count(array_intersect($styles,array_column($history[0],'template_id')))===1,'Maximum variation from previous five covers');
    $art=pc_cover_art_choices($selected,20);
    foreach($art as $i=>$indices){
        pc_test(count($indices)===pc_cover_templates()[$selected[$i]['template_id']]['art'],'Correct art count');
        pc_test(count(array_unique($indices))===count($indices),'No duplicate art inside one cover');
    }
    array_unshift($history,$selected);$history=array_slice($history,0,3);
}
pc_test(pc_cover_palette_group(['notes'=>'Pink & violet covers only; use automatic cover templates.'])==='pink-violet','Legacy notes opt into the requested palette');
pc_test(pc_cover_palette_group(['notes'=>'Pink flowers to color'])==='auto','Do not detect unrelated requests as a palette restriction');
$pinkHistory=[];
for($post=0;$post<30;$post++){
    $selected=pc_cover_choose($pinkHistory,'auto','pink-violet');
    pc_test(count(array_unique(array_column($selected,'template_id')))===5,'Five different color templates');
    pc_test(count(array_unique(array_column($selected,'palette_id')))===5,'Five different pink and violet palettes');
    foreach($selected as $choice)pc_test(!pc_cover_monochrome($choice['template_id'])&&in_array($choice['palette_id'],pc_cover_pink_violet_palettes(),true),'Only pink and violet palettes');
    foreach($pinkHistory as $prior)pc_test($selected[0]['template_id']!==$prior[0]['template_id'],'Pink presets retain primary rotation');
    array_unshift($pinkHistory,$selected);$pinkHistory=array_slice($pinkHistory,0,3);
}
pc_test(pc_cover_subject('20 Free Ocean & Nature Coloring Pages','Ocean animals',20)==='Ocean & Nature','Extract cover subject');
pc_test(pc_cover_subject('20 Free Aesthetic Ocean & Nature Coloring Pages','Ocean animals',20,true)==='Ocean & Nature','Avoid duplicate Aesthetic heading');
pc_test($s['cover_primary']==='auto','Legacy or unchecked primary defaults to automatic');
pc_test(pc_settings(array_replace($s,['cover_primary'=>'aesthetic-ink']))['cover_primary']==='aesthetic-ink','Save manual primary in collection settings');
try{pc_settings(array_replace($s,['cover_primary'=>'bogus']));throw new RuntimeException('Invalid primary accepted');}catch(DomainException $e){}
try{pc_settings(array_replace($s,['cover_primary'=>['aesthetic-ink']]));throw new RuntimeException('Invalid primary array accepted');}catch(DomainException $e){}
foreach(array_keys(pc_cover_templates()) as $primary){
    // Manual selection must override even a prior use of that first cover.
    $old=pc_cover_choose([],$primary);
    $chosen=pc_cover_choose([$old],$primary);
    pc_test($chosen[0]['template_id']===$primary,'Manual primary is respected: '.$primary);
    pc_test(count(array_unique(array_column($chosen,'template_id')))===5,'Manual primary still creates five different designs');
    pc_test(count(array_intersect(array_column($chosen,'template_id'),array_column($old,'template_id')))===1,'Manual primary still maximizes variation for remaining four');
    foreach($chosen as $choice){
        $palette=pc_cover_palette_for($choice['template_id'],$choice['palette_id']);
        if(pc_cover_monochrome($choice['template_id']))pc_test($choice['palette_id']==='monochrome'&&$palette['BG']==='#FFFFFF'&&$palette['INK']==='#161616','Aesthetic monochrome palette is fixed');
    }
}
foreach(pc_cover_templates() as $id=>$layout){
    $file=dirname(__DIR__).'/content/cover-templates/'.$id.'.svg';
    pc_test(is_file($file),'Template exists: '.$id);
    $svg=(string)file_get_contents($file);
    pc_test(str_contains($svg,'{{COUNT}}')&&str_contains($svg,'{{SUBJECT}}'),'Dynamic title placeholders');
    for($i=1;$i<=$layout['art'];$i++)pc_test(str_contains($svg,'{{ART'.$i.'}}'),'Actual drawing placeholder');
}
echo "Cover variety tests passed (no API requests).\n";

// Optional enhancements must never change the legacy no-enhancement behavior.
$classic=pc_cover_extra_choices([]);
pc_test(count($classic)===5,'Five classic choices for legacy settings');
foreach($classic as $extra)pc_test(!$extra['cta']&&!$extra['colored']&&!$extra['sticker'],'Legacy collection unchanged');
$enhanced=pc_cover_extra_settings(['cover_cta'=>'1','cover_colored'=>'1','cover_sticker'=>'1','cover_mix'=>'balanced']);
for($iteration=0;$iteration<25;$iteration++){
    $mix=pc_cover_extra_choices($enhanced);
    pc_test(count(array_filter(array_column($mix,'cta')))===2,'Two CTA variants');
    pc_test(count(array_filter(array_column($mix,'colored')))===1,'One colored variant');
    pc_test(count(array_filter(array_column($mix,'sticker')))===1,'One sticker variant');
    pc_test(count(array_filter($mix,static fn($x)=>!$x['cta']&&!$x['colored']&&!$x['sticker']))===1,'One classic variant');
    pc_test(count(array_unique(array_filter(array_column($mix,'cta_text'))))===2,'Auto CTA wording varies');
}
$all=pc_cover_extra_choices(array_replace($enhanced,['cover_mix'=>'all','cover_cta_text'=>'all_pages','cover_sticker_text'=>'pages']));
foreach($all as $extra)pc_test($extra['cta']&&$extra['colored']&&$extra['sticker']&&$extra['cta_text']==='all_pages'&&$extra['sticker_text']==='pages','All enabled features and manual copy');
$only=pc_cover_extra_choices(['cover_sticker'=>'1','cover_mix'=>'balanced']);
pc_test(count(array_filter(array_column($only,'sticker')))===1&&!array_filter(array_column($only,'cta'))&&!array_filter(array_column($only,'colored')),'Disabled features are not rendered');
try{pc_cover_extra_settings(['cover_cta_text'=>'invalid']);throw new RuntimeException('Invalid enhancement accepted');}catch(DomainException $e){}
pc_test(pc_cover_cta_label('all_pages',7)==='Get all 7 free pages','Button uses actual count');
pc_test(pc_cover_sticker_lines('pages',7)===['7 PRINTABLE','PAGES'],'Sticker uses actual count');
foreach(pc_cover_templates() as $id=>$template){
    $svg=(string)file_get_contents(dirname(__DIR__).'/content/cover-templates/'.$id.'.svg');
    if(pc_cover_monochrome($id)){
        pc_test(str_contains($svg,'>Aesthetic</text>')&&str_contains($svg,'>COLORING</text>')&&str_contains($svg,'>PAGES</text>'),'English aesthetic copy');
        pc_test(!str_contains($svg,'>FREE</text>')&&str_contains($svg,'font-family="Nunito"')&&str_contains($svg,'font-family="Caveat"'),'Rounded lettering without free label');
        pc_test(substr_count($svg,'{{COUNT}}')===2,'Black silhouette below white number fill');
        pc_test(is_readable(pc_cover_font_config())&&is_readable(pc_cover_font_path('Nunito-Bold'))&&is_readable(pc_cover_font_path('Caveat-Bold')),'Bundled cover fonts and config');
        if(function_exists('imagettfbbox')){
            $subject=pc_cover_rounded_subject_svg('For kids');
            pc_test(substr_count($subject,'>FOR KIDS</text>')===2&&str_contains($subject,'font-family="Nunito"'),'Rounded outlined subject uses two paint layers');
            pc_test(str_contains(pc_cover_rounded_subject_svg('Cats & Dogs'),'CATS &amp; DOGS'),'Rounded subject XML escapes special characters');
        }
        pc_test(pc_cover_extra_svg($svg,$id,$all[0],pc_cover_palette_for($id,'monochrome'),20)===$svg,'Never add color treatments to Aesthetic Ink');
        continue;
    }
    $palette=pc_cover_palettes()['lagoon'];
    pc_test(pc_cover_extra_svg($svg,$id,$classic[0],$palette,20)===$svg,'Original design preserved: '.$id);
    $new=pc_cover_extra_svg($svg,$id,$all[0],$palette,20);
    pc_test(str_contains($new,'Get all 20 free pages')&&str_contains($new,'20 PRINTABLE'),'Both enhancements: '.$id);
    pc_test(substr_count($new,'#E60023')===2,'Matching red CTA and frame: '.$id);
    pc_test(substr_count($new,'id="pc-cover-cta"')===1,'One replaced slot: '.$id);
    $stickerOnly=pc_cover_extra_svg($svg,$id,['sticker'=>true,'sticker_text'=>'free'],$palette,20);
    pc_test(!str_contains($stickerOnly,'#E60023')&&str_contains($stickerOnly,'100% FREE'),'Sticker-only variation: '.$id);
}
$monoCovers=pc_cover_choose([],'aesthetic-ink');
foreach(['balanced','all'] as $mode){
    $mix=pc_cover_extra_choices(array_replace($enhanced,['cover_mix'=>$mode]),$monoCovers);
    pc_test(!$mix[0]['cta']&&!$mix[0]['colored']&&!$mix[0]['sticker'],'Monochrome primary stays classic in '.$mode.' mode');
    if($mode==='balanced'){
        pc_test(count(array_filter(array_column($mix,'cta')))===2,'Balanced mode preserves both CTA covers');
        pc_test(count(array_filter(array_column($mix,'colored')))===1,'Balanced mode preserves colored preview');
        pc_test(count(array_filter(array_column($mix,'sticker')))===1,'Balanced mode preserves sticker');
    }else foreach(array_slice($mix,1) as $extra)pc_test($extra['cta']&&$extra['colored']&&$extra['sticker'],'All other covers receive selected enhancements');
}
if(function_exists('imagecreatetruecolor')){
    $sample=imagecreatetruecolor(240,360);
    imagefill($sample,0,0,0xffffff);
    imagesetthickness($sample,4);
    imagerectangle($sample,40,40,110,145,0);
    imagerectangle($sample,130,60,200,165,0);
    imagerectangle($sample,60,200,170,290,0);
    ob_start();imagepng($sample);$bytes=ob_get_clean();imagedestroy($sample);
    $preview=pc_cover_colored_preview($bytes,pc_cover_palettes()['lagoon']);
    pc_test(is_string($preview)&&$preview!=='','Closed shapes get a color preview');
    $colored=imagecreatefromstring($preview);
    pc_test((imagecolorat($colored,3,3)&0xffffff)>0xf8f8f8,'Outer paper remains white');
    $changed=0;
    foreach([[65,80],[150,85],[100,240]] as [$x,$y]){
        $rgb=imagecolorat($colored,$x,$y);$channels=[($rgb>>16)&255,($rgb>>8)&255,$rgb&255];
        if(max($channels)-min($channels)>12)$changed++;
    }
    pc_test($changed>0&&$changed<3,'Some but not every region is colored');
    imagedestroy($colored);
    $blank=imagecreatetruecolor(100,150);imagefill($blank,0,0,0xffffff);
    ob_start();imagepng($blank);$bytes=ob_get_clean();imagedestroy($blank);
    pc_test(pc_cover_colored_preview($bytes,pc_cover_palettes()['lagoon'])===null,'No false color on blank paper');
}
echo "Cover enhancement tests passed (no API requests).\n";
