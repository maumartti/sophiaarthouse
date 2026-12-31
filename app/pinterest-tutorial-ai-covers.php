<?php
declare(strict_types=1);

// The reference is the already saved tutorial sheet. No external images are fetched.
function pta_cover_mode(mixed $mode): string {
    if(!is_string($mode)||!in_array($mode,['local','ai'],true))throw new DomainException('Choose local or AI covers.');
    return $mode;
}
function pta_cover_quality(mixed $quality): string {
    if(!is_string($quality)||!in_array($quality,['low','medium','high'],true))throw new DomainException('Choose a valid cover quality.');
    return $quality;
}
function pta_title(array $job): string {
    $title=trim($job['plan']['headline']);
    if(pt_design_family($job['plan'])==='animal'&&preg_match('/^Draw\s+(.+)$/i',$title,$m))$title='How to Draw '.$m[1];
    return $title;
}
function pta_cover_prompt(array $job,string $design,array $settings): string {
    $n=count($job['artwork']['steps']);$family=pt_design_family($job['plan']);
    $six=min(6,$n);$four=min(4,$n);$small=max(1,min(8,($n>10?6:$n)-1));
    $headline=pta_title($job);
    $ideas=pt_is_ideas($settings);
    $countText=!$ideas&&$family==='animal'?'in '.$n.(in_array($settings['style']??'pencil',['simple','pencil'],true)?' Easy Steps':' Steps'):'';
    $layout=match($design){
        'multi-formas'=>"MULTI FORMAS composition: an extra-large refined, finished graphite drawing centered immediately below the large headline, occupying roughly the upper 45 percent of the full pin. In the lower half arrange up to {$small} smaller studies from the source sheet in two or three loose, asymmetric groups, with genuinely different scales and proportions. Most must be UNFINISHED work-in-progress: light visible geometric guides, free pencil searching strokes, partial contours, incomplete features, erased-looking construction and only selective hatching. Show a clear range of early, middle and near-finished stages; the big hero alone is fully polished. Use detail crops or different viewpoints only when supported by the supplied article drawings. No boxes, grids, frames, cards, panels, tape or arrows; each drawing sits organically on the same pale paper with breathing room. More like an artist's working sketchbook than a gallery of polished illustrations. Make even the small studies clear at phone size.", 
        'vintage-animal'=>"Use the iconic vintage animal tutorial composition: top 30% large elegant three-line italic serif heading; the left half is a softly torn ivory sketchbook page secured with one short muted sage tape, showing {$six} large clear progressive pencil studies in two columns, in order, with only fine grid separators. The right half shows one very large, detailed finished graphite drawing from the final cell, free of any box or frame. Make the final drawing and small stages fill the available space. For a naturally wide subject, adapt the card and main image proportions so the finished drawing can span most of the width without covering the six-stage reference.",
        'vintage-preview'=>"Four large equally sized pencil illustrations in a tight two by two grid across the upper two thirds; choose representative stages from the provided sheet, first to last. Each sketch occupies most of its cell. Below the grid, put the bold elegant title on a torn cream strip with generous safe margins. Show {$four} previews, not the complete lesson.",
        'anatomy-vertical'=>"Large heading above the art. A column of three progressively developed construction studies on the left and one large, precisely rendered finished subject on the right; subtle pencil guidelines, generous scale, no excess blank cards.",
        'anatomy-horizontal'=>"Large heading, a wide finished illustrated study in the middle, then three distinct progressive technical construction sketches along a horizontal strip. Make every drawing legible at mobile size.",
        'anatomy-collage'=>"Vintage anatomical sketchbook collage: a refined headline, four progressively developed studies on a modest torn sheet, with the detailed final study much larger, positioned beside it. Muted paper and fine graphite construction lines.",
        'domino'=>"A flowing progressive domino arrangement from simplest shapes through intermediate contours to one prominent finished graphite study, with restrained hand-drawn arrows only between images.",
        'sketchbook'=>"Two or three small torn study sheets with big readable preliminary drawings and one dominant finished sketch on the same antique paper, artfully arranged with a small piece of muted tape, subtle shadows, no wasted margins.",
        'contrast'=>"A clean before-and-after pencil lesson, with a useful preliminary construction sketch and a substantially larger realistic finished study, side by side or staggered to suit the naturally shaped subject.",
        default=>throw new DomainException('Unknown AI cover style.')
    };
    if($ideas&&$design!=='multi-formas'){
        // The established layouts can advertise independent ideas without falsely implying a sequence.
        $layout=str_replace(['progressive pencil studies','progressive technical construction sketches','progressively developed','progressive domino arrangement from simplest shapes through intermediate contours','representative stages from the provided sheet, first to last','preliminary construction sketch'],['varied pencil studies','different technical construction studies','varied','domino arrangement of varied independent studies','representative ideas from the supplied sheet','rough construction study'],$layout);
        $layout.=" Treat the small drawings as distinct studies from the collection, not sequential steps. Do not add arrows implying a progression. Show a varied preview and one representative highly finished study; the original sheet determines the actual subjects and viewpoints.";
    }
    $words='Typeset exactly this English heading, without quotation marks: "'.$headline.'".';
    $words.=$countText!==''?' Typeset exactly this subtitle: "'.$countText.'".':' Do not add a step-count subtitle or any extra copy.';
    $referenceNote=$n>10&&$ideas?'The supplied reference contains six actual representative drawing ideas from the complete '.$n.'-idea collection; the last is the most finished. Do not invent the omitted ideas.':($n>10?'The supplied reference sheet contains six real representative stages from the complete '.$n.'-step tutorial; they are in chronological order, including the actual first and final drawings. Use those existing stages as previews, not '.$n.' separate miniatures.':'');
    $footer=($settings['cta']??false)
        ?'Reserve the bottom 15 percent as uninterrupted, blank ivory paper; the website will add its own red button and domain there.'
        :'Reserve the bottom 7 percent as uninterrupted blank ivory paper for the domain.';
    if($ideas){
        return "Design ONE original, high-impact portrait Pinterest cover (2:3) for Sophia Art House, using the attached actual tutorial sheet of independent drawing ideas as the reference. The drawings are different views, details, rough exercises or poses of the same theme. Use the last cell as the finished hero. Do not invent new subjects, poses or extra ideas outside this reference. {$referenceNote} {$layout} Subject: ".$job['plan']['subject'].". {$words} Set strong large elegant dark charcoal editorial serif lettering (not a sans serif), readable on mobile, never cropped. Pale neutral ivory paper approximately #EFEAE2; subtle real paper fibers, no yellow or sepia. Graphite pencil, visible natural rough strokes and selected hatching. No other letters, numbers, UI, website, button, border or signatures; site adds the footer locally. {$footer} Show only a selection, not the complete collection.";
    }
    return "Design ONE original, high-impact portrait Pinterest cover (2:3) for Sophia Art House, using the attached actual tutorial sheet as the reference for the subject, pose, construction stages and final drawing. Recompose the artwork into a refined editorial vintage pencil tutorial. Do not invent additional subjects, poses, wrong stages, anatomy or change the drawing technique. The original sheet is arranged in left-to-right, top-to-bottom progression; use the last cell for the final study. {$referenceNote} {$layout} Subject: ".$job['plan']['subject'].". {$words} Correct spelling and natural English, large elegant dark charcoal bookish serif lettering (bold italic for vintage layouts, bold upright editorial serif for Multi Formas), with carefully measured line breaks, never cropped or touching the edges; leave at least 6 percent horizontal safe margin. Warm-neutral, very light ivory paper, approximately #EFEAE2, with subtle realistic aged fiber texture, not yellow, orange or sepia, soft torn paper edges and restrained botanical pencil sprigs only if they do not distract. Deep neutral graphite lines, expressive pencil hatching, stronger readable early construction lines, sophisticated hand-sketched appearance. Repeat neither the brand nor the title. No other letters, numbers, watermarks, signatures, UI, printed website, red button, or red border: these are applied locally. {$footer} Let drawings occupy the available area, not tiny floating sketches inside enormous blank boxes. Clean, professional mobile-first pin composition that showcases the artwork and makes the complete tutorial enticing.";
}
function pta_cover_payload(array $job,string $design,array $settings): array {
    return ['model'=>PINTEREST_AI_MODEL,'prompt'=>pta_cover_prompt($job,$design,$settings),'n'=>1,
        'size'=>'1024x1536','quality'=>pta_cover_quality($settings['cover_quality']??'medium'),'output_format'=>'jpeg','output_compression'=>88];
}
function pta_center_text($im,string $label,int $x,int $baseline,int $size,int $maxWidth,string $font,int $color): void {
    while($size>12&&pc_cover_measure($label,$size,$font)>$maxWidth)$size--;
    $box=imagettfbbox($size*.75,0,$font,$label);
    if(!$box)throw new DomainException('Could not measure cover footer.');
    $left=min($box[0],$box[2],$box[4],$box[6]);$right=max($box[0],$box[2],$box[4],$box[6]);
    if(imagettftext($im,$size*.75,0,(int)round($x-($left+$right)/2),$baseline,$color,$font,$label)===false)
        throw new DomainException('Could not draw cover footer.');
}
// Keep literal CTA/brand text and border crisp and consistent, even if AI typography differs.
function pta_finish_image($source,array $settings){
    $im=imagecreatetruecolor(1000,1500);
    if(!$im)throw new DomainException('Could not resize AI cover.');
    try{
        if(!imagecopyresampled($im,$source,0,0,0,0,1000,1500,imagesx($source),imagesy($source)))throw new DomainException('Could not resize AI cover.');
        $ink=imagecolorallocate($im,52,49,45);$red=imagecolorallocate($im,230,0,35);$white=imagecolorallocate($im,255,255,255);
        if($settings['cta']??false){
            $label=match($settings['cta_text']??'tutorial'){'learn'=>'Learn to draw','guide'=>'See the full guide',default=>'View Full Tutorial'};
            imagefilledrectangle($im,143,1300,857,1400,$red);
            imagefilledellipse($im,143,1350,101,101,$red);imagefilledellipse($im,857,1350,101,101,$red);
            pta_center_text($im,$label,465,1367,53,620,pc_font(),$white);
            imagesetthickness($im,5);imageline($im,764,1350,838,1350,$white);imageline($im,816,1328,838,1350,$white);imageline($im,838,1350,816,1372,$white);
            imagesetthickness($im,1);
        }
        pta_center_text($im,'SOPHIAARTHOUSE.COM',500,1454,30,850,pc_font(),$ink);
        if($settings['border']??false){imagesetthickness($im,10);imagerectangle($im,5,5,994,1494,$red);imagesetthickness($im,1);}
        return $im;
    }catch(Throwable $e){imagedestroy($im);throw $e;}
}
function pta_save_cover(string $bytes,array $job,array $batch,int $index): string {
    $source=imagecreatefromstring($bytes);if(!$source)throw new DomainException('Could not decode AI cover.');
    try{$im=pta_finish_image($source,$batch['settings']);}finally{imagedestroy($source);}
    try{
        $name=substr(hash('sha256','ai-cover:'.$job['id'].':'.$batch['token'].':'.$index),0,32).'.jpg';
        ob_start();try{if(!imagejpeg($im,null,88))throw new DomainException('Could not encode AI cover.');$jpeg=ob_get_contents();}finally{ob_end_clean();}
        if(!is_string($jpeg)||$jpeg==='')throw new DomainException('Empty AI cover.');
        pinterest_ai_atomic_write(config()['public_upload_dir'],$name,$jpeg,0644);
        return '/uploads/blog/'.$name;
    }finally{imagedestroy($im);}
}
function pta_start_batch(array $job,string $primary,bool $cta,string $quality): array {
    if($job['post_id']||!pt_crops_ready($job))throw new DomainException('Finish separating the drawing sheet first.');
    if(!in_array($primary,array_merge(['auto'],array_keys(pt_designs())),true))throw new DomainException('Choose a valid cover design.');
    if(!empty($job['manifest']['cover_batch']))throw new DomainException('An AI cover batch is already in progress. Continue it or switch to local covers.');
    $settings=$job['settings'];$settings['primary']=$primary;$settings['cta']=$cta;
    $settings['cover_mode']='ai';$settings['cover_quality']=pta_cover_quality($quality);
    // Animals default to the penguin-style illustrated cover; manual choices remain honored.
    if($primary==='auto'&&pt_is_ideas($settings))$primary='multi-formas';
    $order=pt_default_order($primary==='auto'&&pt_design_family($job['plan'])==='animal'?'vintage-animal':$primary,$job['id'],$job['plan']);
    $batch=['token'=>bin2hex(random_bytes(8)),'revision'=>$job['artwork']['revision'],'settings'=>$settings,'designs'=>$order,'pins'=>[]];
    $job['manifest']['cover_batch']=$batch;
    q('UPDATE pinterest_tutorials SET manifest_json=? WHERE id=?',[pc_json($job['manifest']),$job['id']]);
    return $job;
}
// Longer tutorials retain every original step in the article. The cover model
// only needs six real representative stages, reducing image input size.
function pta_compact_reference(array $job,string $dir): ?string {
    $steps=$job['artwork']['steps'];$n=count($steps);
    if($n<=10)return null;
    $indices=ptv_samples($n,6,true);
    $canvas=imagecreatetruecolor(1024,1536);
    if(!$canvas)throw new DomainException('Could not prepare the cover reference.');
    $path=null;
    try{
        imagefill($canvas,0,0,imagecolorallocate($canvas,239,234,227));
        foreach($indices as $i=>$idx){
            $source=@imagecreatefromjpeg(pc_local_path($steps[$idx]['path']));
            if(!$source)throw new DomainException('A reference drawing is missing.');
            try{
                $w=imagesx($source);$h=imagesy($source);$scale=min(512/$w,512/$h);
                $dw=(int)round($w*$scale);$dh=(int)round($h*$scale);
                $x=($i%2)*512+intdiv(512-$dw,2);$y=intdiv($i,2)*512+intdiv(512-$dh,2);
                if(!imagecopyresampled($canvas,$source,$x,$y,0,0,$dw,$dh,$w,$h))throw new DomainException('Could not prepare reference drawing.');
            }finally{imagedestroy($source);}
        }
        $path=tempnam($dir,'.tutorial-cover-ref-');
        if($path===false||!imagejpeg($canvas,$path,88))throw new DomainException('Could not save cover reference.');
        return $path;
    }catch(Throwable $e){
        if(is_string($path)&&is_file($path))@unlink($path);
        throw $e;
    }finally{imagedestroy($canvas);}
}
// One billable request per HTTP action: progress survives browser refreshes and timeouts.
function pta_generate_next(array $job,int $expected): void {
    if($job['post_id']||!pt_crops_ready($job))throw new DomainException('Finish separating the drawing sheet first.');
    if(empty($job['manifest']['cover_batch'])){
        if($expected!==0||($job['settings']['cover_mode']??'local')!=='ai')throw new DomainException('Reload the saved cover progress.');
        $job=pta_start_batch($job,$job['settings']['primary']??'auto',(bool)($job['settings']['cta']??false),$job['settings']['cover_quality']??'medium');
    }
    $batch=$job['manifest']['cover_batch'];$index=count($batch['pins']);
    if($index!==$expected||$index>=3||$batch['revision']!==$job['artwork']['revision'])throw new DomainException('The cover progress changed. Load the tutorial again.');
    $design=$batch['designs'][$index];$reference=pc_local_path($job['artwork']['sheet']);
    if(!is_readable($reference)||!is_file($reference))throw new DomainException('The original drawing sheet is missing.');
    $ai=pinterest_ai_settings();if(!$ai)throw new DomainException('Configure the image API.');
    $payload=pta_cover_payload($job,$design,$batch['settings']);
    // If the image was saved but the database update failed, recover it without paying again.
    $saved='/uploads/blog/'.substr(hash('sha256','ai-cover:'.$job['id'].':'.$batch['token'].':'.$index),0,32).'.jpg';
    $info=is_file(pc_local_path($saved))?@getimagesize(pc_local_path($saved)):false;
    if(!$info||$info[0]!==1000||$info[1]!==1500||($info['mime']??'')!=='image/jpeg'){
        $compact=pta_compact_reference($job,$ai['dir']);
        try{
            pinterest_ai_record_attempt();
            $bytes=pinterest_ai_request($ai,$payload,$compact??$reference);
            $saved=pta_save_cover($bytes,$job,$batch,$index);
        }finally{if($compact!==null&&is_file($compact))@unlink($compact);}
    }
    $batch['pins'][]=$job['plan']['pins'][$index]+['image'=>$saved,'id'=>'tutorial-'.$design,'template_id'=>$design,
        'template_name'=>pt_designs()[$design].' · AI','cover_mode'=>'ai','alt'=>$job['plan']['headline'].' — illustrated Pinterest preview'];
    if(count($batch['pins'])===3){
        // Keep previous usable covers until the entire new set succeeds.
        $manifest=$job['manifest'];unset($manifest['cover_batch']);$manifest['pinterest_covers']=$batch['pins'];
        q('UPDATE pinterest_tutorials SET settings_json=?,manifest_json=? WHERE id=?',[pc_json($batch['settings']),pc_json($manifest),$job['id']]);
    }else{
        $job['manifest']['cover_batch']=$batch;
        q('UPDATE pinterest_tutorials SET manifest_json=? WHERE id=?',[pc_json($job['manifest']),$job['id']]);
    }
}
