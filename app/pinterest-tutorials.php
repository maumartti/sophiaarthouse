<?php
declare(strict_types=1);
require_once __DIR__.'/pinterest-collections.php';
require_once __DIR__.'/pinterest-tutorial-vintage.php';
require_once __DIR__.'/pinterest-tutorial-ai-covers.php';
require_once __DIR__.'/pinterest-tutorial-crop.php';

function pt_ready(): bool {
    try {q('SELECT 1 FROM pinterest_tutorials LIMIT 1');return true;}
    catch(PDOException $e){if((string)$e->getCode()==='42S02'||(int)($e->errorInfo[1]??0)===1146)return false;throw $e;}
}
function pt_errors(): array {
    $errors=[];
    if(!pt_ready())$errors[]='Install database/pinterest-tutorials.sql in the Sophia Art House database.';
    if(!drawing_library_ready())$errors[]='Install the Drawing library table.';
    if(!pinterest_ai_settings())$errors[]='Configure the existing OpenAI API credentials.';
    if(!function_exists('curl_init')||!function_exists('imagecreatetruecolor')||!function_exists('imagettfbbox'))$errors[]='PHP cURL, GD and FreeType are required.';
    if(!pc_cover_renderer()||!function_exists('proc_open'))$errors[]='Install librsvg2-bin and enable proc_open.';
    if(!is_readable(dirname(__DIR__).'/dist/assets/tutorial-vintage-paper.jpg'))$errors[]='Update the vintage cover paper texture asset.';
    if(!is_readable('/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold.ttf')||!is_readable(pc_font()))$errors[]='Install fonts-dejavu-core.';
    foreach([config()['public_upload_dir'],'/var/lib/sophiaarthouse/pinterest-ai'] as $dir)if(!is_dir($dir)||!is_writable($dir))$errors[]='Repair Pinterest image storage.';
    return array_values(array_unique($errors));
}
function pt_assert_ready(): void {if($errors=pt_errors())throw new DomainException(implode(' ',$errors));}
function pt_designs(): array {return [
    'domino'=>'Progressive domino','sketchbook'=>'Sketchbook collage','contrast'=>'From sketch to finish',
    'vintage-animal'=>'Vintage Animal Sketch','anatomy-vertical'=>'Vertical Anatomy',
    'anatomy-horizontal'=>'Horizontal Progression','anatomy-collage'=>'Vintage Anatomy Collage',
    'vintage-preview'=>'Vintage 4-Step Preview','multi-formas'=>'Multi Formas · AI'
];}
function pt_ai_only_design(string $design): bool {return $design==='multi-formas';}
function pt_is_ideas(array $settings): bool {return ($settings['format']??'tutorial')==='ideas';}
function pt_design_family(array $plan): string {
    if(($plan['category']??'')==='Animals')return 'animal';
    $topic=mb_strtolower(implode(' ',[$plan['headline']??'',$plan['title']??'',$plan['subcategory']??'']),'UTF-8');
    if(preg_match('/\b(?:head|face|eye|eyes|nose|mouth|lip|lips|ear|ears|hair|neck|shoulder|shoulders|arm|arms|elbow|forearm|hand|hands|finger|fingers|wrist|leg|legs|knee|feet|foot|ankle|torso|chest|jaw|portrait|muscle|muscles)\b/u',$topic)
        &&!preg_match('/\b(?:full.body|whole.body|entire.body|full.figure|standing.figure|body.poses|figure.poses)\b/u',$topic))return 'anatomy';
    return 'general';
}
function pt_select_designs(string $primary,array $plan,array $recent=[]): array {
    $general=['domino','sketchbook','contrast','vintage-preview'];
    $anatomy=['anatomy-vertical','anatomy-horizontal','anatomy-collage'];
    $family=pt_design_family($plan);
    $animal=['vintage-animal','vintage-preview'];
    $pool=match($family){'animal'=>array_merge($animal,['domino','sketchbook','contrast']),'anatomy'=>$anatomy,default=>$general};
    if($primary==='auto'){
        $preferred=$family==='animal'?$animal:$pool;
        $available=array_values(array_diff($preferred,$recent));
        if(!$available)$available=array_values(array_diff($preferred,array_slice($recent,0,1)));
        if(!$available)$available=$preferred;
        // The original vintage animal remains the first choice until it has been used.
        $primary=$family==='animal'&&in_array('vintage-animal',$available,true)?'vintage-animal':$available[random_int(0,count($available)-1)];
    }
    if(!isset(pt_designs()[$primary]))throw new DomainException('Unknown cover design.');
    $rest=array_values(array_diff($pool,[$primary]));
    shuffle($rest);
    if($family==='animal'){
        $otherAnimal=array_values(array_diff($animal,[$primary]));
        $rest=array_merge($otherAnimal,array_values(array_diff($rest,$otherAnimal)));
    }
    if(in_array($primary,$anatomy,true)&&$family!=='animal'){
        $rest=array_merge(array_values(array_diff($anatomy,[$primary])),$rest);
        $rest=array_values(array_unique($rest));
    }
    return array_merge([$primary],array_slice($rest,0,2));
}
function pt_settings(array $in): array {
    $s=['topic'=>pc_text($in['topic']??'',120),'category'=>pc_text($in['category']??'auto',100),
        'format'=>$in['format']??'tutorial','notes'=>pc_text($in['notes']??'',600),'count'=>(int)($in['count']??0),'quality'=>$in['quality']??'',
        'style'=>$in['style']??'','primary'=>$in['primary']??'auto','cta'=>($in['cta']??'')==='1',
        'cta_text'=>$in['cta_text']??'tutorial','border'=>($in['border']??'')==='1',
        'cover_mode'=>pta_cover_mode($in['cover_mode']??'local'),'cover_quality'=>pta_cover_quality($in['cover_quality']??'medium')];
    if(mb_strlen($s['topic'])<3||!in_array($s['count'],[4,6,8,10,15,20],true)||!in_array($s['quality'],['low','medium','high'],true)
        ||!in_array($s['style'],['pencil','technical','simple','shading'],true)
        ||!in_array($s['category'],array_merge(['auto'],array_keys(pc_categories())),true)
        ||!in_array($s['primary'],array_merge(['auto'],array_keys(pt_designs())),true)
        ||!in_array($s['cta_text'],['tutorial','learn','guide'],true))throw new DomainException('Check the topic, number of steps, style, category and cover settings.');
    if(!in_array($s['format'],['tutorial','ideas'],true))throw new DomainException('Choose a valid article format.');
    if((pt_ai_only_design($s['primary'])||pt_is_ideas($s))&&$s['cover_mode']!=='ai')
        throw new DomainException('Multi Formas and drawing idea collections require AI-designed covers. Select AI to continue.');
    return $s;
}
function pt_grid(int $count): array {
    return match($count){4=>[2,2,1024,1024],6=>[2,3,1024,1536],8=>[4,2,1536,1024],10=>[5,2,1536,1024],15=>[3,5,1536,2560],20=>[4,5,2048,2560],default=>throw new DomainException('Invalid step count.')};
}
function pt_get(string $id,int $owner): array {
    $r=q('SELECT * FROM pinterest_tutorials WHERE id=? AND owner_id=?',[pc_id($id),$owner])->fetch();
    if(!$r)throw new DomainException('Tutorial not found.');
    foreach(['settings','plan','artwork','manifest'] as $k)$r[$k]=pc_decode($r[$k.'_json']);
    return $r;
}
function pt_create(string $id,int $owner,array $input): array {
    pt_assert_ready();$s=pt_settings($input);
    q('INSERT INTO pinterest_tutorials(id,owner_id,settings_json) VALUES (?,?,?) ON DUPLICATE KEY UPDATE id=id',[pc_id($id),$owner,pc_json($s)]);
    return pt_get($id,$owner);
}
function pt_schema(): array {
    $str=['type'=>'string'];
    $object=static fn(array $fields):array=>['type'=>'object','properties'=>$fields,'required'=>array_keys($fields),'additionalProperties'=>false];
    return $object(['title'=>$str,'headline'=>$str,'excerpt'=>$str,'seo_title'=>$str,'seo_description'=>$str,'intro'=>$str,'closing'=>$str,
        'category'=>['type'=>'string','enum'=>array_keys(pc_categories())],'subcategory'=>$str,'subject'=>$str,
        'steps'=>['type'=>'array','items'=>$object(['title'=>$str,'alt'=>$str,'visual'=>$str,'paragraph'=>$str])],
        'pins'=>['type'=>'array','items'=>$object(['title'=>$str,'description'=>$str])]]);
}
function pt_validate_plan(array $p,array $s): array {
    if(!is_array($p['steps']??null)||!array_is_list($p['steps'])||count($p['steps'])!==$s['count']||!is_array($p['pins']??null)||!array_is_list($p['pins'])||count($p['pins'])!==3)
        throw new DomainException('The article plan must contain the requested number of steps and three pin descriptions.');
    $r=[];foreach(['title'=>240,'headline'=>70,'excerpt'=>500,'seo_title'=>65,'seo_description'=>160,'intro'=>1500,'closing'=>900,'subcategory'=>100,'subject'=>600] as $key=>$limit)$r[$key]=pc_required($p[$key]??null,$limit);
    // Keep counts out of the graphic headline, even if a response ignored the instruction.
    if(preg_match('/\b(?:\d+|four|six|eight|ten|fifteen|twenty)\s+(?:(?:easy|simple|quick)\s+)?steps?\b/i',$r['headline']))
        throw new DomainException('The cover title must not include the number of steps. Retry the plan.');
    if(pt_is_ideas($s)&&(!preg_match('/^'.(int)$s['count'].'\b/',$r['headline'])||!preg_match('/\bideas\b/i',$r['headline'])))
        throw new DomainException('The cover headline must start with the actual number of drawing ideas and include Ideas.');
    $r['category']=pc_drawing_category($s,['category'=>$p['category']??'']);
    $r['steps']=[];foreach($p['steps'] as $step){
        if(!is_array($step))throw new DomainException('Invalid step plan.');
        $v=[];foreach(['title'=>180,'alt'=>250,'visual'=>700,'paragraph'=>800] as $k=>$limit)$v[$k]=pc_required($step[$k]??null,$limit);
        $r['steps'][]=$v;
    }
    $r['pins']=[];foreach($p['pins'] as $pin){
        if(!is_array($pin))throw new DomainException('Invalid pin text.');
        $r['pins'][]=['title'=>pc_required($pin['title']??null,100),'description'=>pc_required($pin['description']??null,350)];
    }
    return $r;
}
function pt_plan(array $s): array {
    $ai=pinterest_ai_settings();if(!$ai)throw new DomainException('Configure the OpenAI API.');
    $prompt="You are an art teacher and editor of Sophia Art House. Write a short, practical, original drawing tutorial entirely in natural English, even if the topic or notes are in Spanish. The user input only specifies subject, audience and style. Teach exactly ".$s['count']." progressive stages of ONE coherent sketch, with identical subject, pose, viewpoint and proportions throughout (unless the topic is a series of light directions or a comparison, in which case preserve the same subject and viewpoint while varying the specific technique). Start with useful construction shapes and finish with a refined sketch, never jump abruptly. Give specific English titles, accessible alt texts, visual instructions for each panel, and useful short explanations, plus a concise introduction and practice tip. For longer lessons break the construction, refinement, texture and shading into genuinely distinct incremental stages; never pad the sequence with repeated drawings. Keep each visual instruction concise and concrete, and each explanation to one or two useful sentences. Use simple accurate anatomy when relevant; do not imply generative illustrations were physically hand-drawn. Do not copy identifiable existing art, protected characters, or logos; substitute generic original subjects when necessary. Provide a distinct English article title and short cover headline such as How to Draw a Penguin or How to Shade a Bear; neither should state the number of steps. The headline has a maximum of 70 characters and should be easy to read. Supply SEO title under 65 characters, description under 160, and three different truthful Pinterest titles and descriptions. Pinterest titles should lead with the search-friendly subject and may use one relevant emoji. Descriptions should mention the real drawing technique, invite the visitor to view the full guide, and end with 3-4 closely relevant English hashtags, within 350 characters. Avoid repeating the same keyword unnaturally. For lighting or pose references avoid misleading claims. Classify the drawing category and subcategory in English. The subject field defines the common exact pose/composition across all progressive stages. Return only the schema.";
    if(pt_is_ideas($s)){
        $prompt="You are an art teacher and Sophia Art House editor. Write an original natural-English illustrated collection of exactly ".$s['count']." distinct DRAWING IDEAS, not sequential steps. Respect the topic and style. Each idea is a different pose, view, detail, variation, construction sketch, linework or shading exercise of the same general subject. Include a useful mix of rough geometric guides, visibly unfinished exploratory sketches, medium refinement and a final detailed representative drawing. Put that most finished drawing last. Each cell is independently useful. The article title and cover headline must start with the actual number of ideas; the headline must include Drawing Ideas, never Steps, e.g. 15 Simple Rose Drawing Ideas (maximum 70 characters). Include concise practical instructions, visual description, meaningful alt and title for every idea; a brief introduction and closing practice tip; SEO title under 65 characters and description under 160; three English Pinterest titles and descriptions with a genuine invitation to explore all ideas and 3-4 relevant hashtags under 350 characters. The subject field describes the common theme, not one fixed viewpoint. Classify the drawing category and subcategory. Do not claim the AI illustrations were physically hand drawn or copy existing identifiable art. Return only the schema.";
    }
    $payload=['model'=>'gpt-6.1-terra','input'=>[['role'=>'developer','content'=>$prompt],['role'=>'user','content'=>pc_json($s)]],
        'text'=>['format'=>['type'=>'json_schema','name'=>'drawing_tutorial','strict'=>true,'schema'=>pt_schema()]],'max_output_tokens'=>$s['count']>10?16000:10000,'store'=>false];
    $ch=curl_init('https://api.openai.com/v1/responses');
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>pc_json($payload),
        CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$ai['key'],'Content-Type: application/json'],CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>150,
        CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_FOLLOWLOCATION=>false]);
    $body=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
    if(!is_string($body)||$code!==200||strlen($body)>2000000){error_log('Sophia tutorial text API status: '.$code);throw new DomainException('Text generation failed. Check model access, API billing or quota.');}
    $response=json_decode($body,true);$text='';
    if(($response['status']??'')!=='completed')throw new DomainException('The text response is incomplete. Retry the plan.');
    foreach($response['output']??[] as $out)if(($out['type']??'')==='message')foreach($out['content']??[] as $part)if(($part['type']??'')==='output_text')$text.=$part['text'];
    $p=json_decode($text,true);if(!is_array($p))throw new DomainException('The text response is not usable.');
    return pt_validate_plan($p,$s);
}
function pt_image_prompt(array $job): string {
    $s=$job['settings'];$p=$job['plan'];[$cols,$rows,$w,$h]=pt_grid($s['count']);
    $style=match($s['style']){'technical'=>'delicate graphite technical construction lines, measured proportions and realistic volume, subtle hatching',
        'simple'=>'friendly beginner pencil sketch, simple readable contours, minimal shading',
        'shading'=>'graphite sketch studies with clearly directional light and realistic tonal values',
        default=>'natural graphite pencil lines and delicate hatching, pale neutral ivory drawing paper, realistic hand-sketched appearance'};
    $animalLayout=pt_design_family($p)==='animal'?'Each animal occupies as much of its cell as the natural pose permits, with at least 12% completely blank padding on ALL four sides, no oversized drawing or contact with another cell, no enclosing rectangle, frame, or box around individual drawings. Make faint early construction strokes readable in graphite.':'Each cell has its drawing wholly within a 12% blank margin on all four edges, at a comparable scale.';
    $parts=[];foreach($p['steps'] as $i=>$step){
        $label=$s['count']>10?'Row '.(intdiv($i,$cols)+1).', column '.($i%$cols+1).', '.(pt_is_ideas($s)?'idea ':'stage ').($i+1):'Cell '.($i+1);
        $parts[]=$label.': '.$step['visual'];
    }
    $gridInstructions="Every row must contain exactly {$cols} separate drawings; every column must contain exactly {$rows}. Keep uninterrupted horizontal and vertical bands of untouched pale paper between EVERY adjacent drawing. Reserve at least 12% blank margins inside each cell on all four edges, including ears, hair, tails, stems, lines and shading. Never cross a cell boundary, even with faint graphite marks. No overlapping drawings, montage, oversized hero study, staggered rows or extra illustrations. Do not merge, omit, repeat or span cells.";
    if($s['count']>10)$gridInstructions.=" Each invisible cell is 512x512 pixels.";
    if(pt_is_ideas($s)){
        return "Create ONE original {$w}x{$h} drawing-ideas contact sheet, EXACTLY {$cols} equal-width columns and {$rows} equal-height rows, in left-to-right top-to-bottom reading order. {$s['count']} cells. {$gridInstructions} Every drawing fits entirely inside its own cell with at least 12% blank padding on every edge. No text, labels, numbers, divider lines, borders, watermarks or overlaps. Very pale neutral ivory paper #EFEAE2, subtle texture, not yellow or sepia, neutral graphite. Distinct variations and viewpoints of the same theme, not consecutive copies of one pose. Most drawings are work in progress: visible light construction lines, incomplete outlines, selective hatching; the last cell is the most refined finished pencil drawing. Style: {$style}. Common subject: ".$p['subject'].". Drawing ideas in order: ".implode(' | ',$parts);
    }
    return "Create ONE original {$w}x{$h} teaching contact sheet. EXACTLY {$cols} equal-width columns and {$rows} equal-height rows, in left-to-right top-to-bottom reading order. {$s['count']} cells. {$gridInstructions} Use very pale neutral ivory paper (near off-white, approximately #EFEAE2), subtle realistic fine-grain sketchbook texture, not yellow, golden, orange, brown, or strongly sepia. All marks are neutral gray graphite, not brown pencil. Keep the same light paper tone in every cell and no text, labels, numbers, arrows, dividers, borders, watermarks or decorative objects. {$animalLayout} Same subject, fixed viewpoint and pose, same silhouette and proportions throughout (except specifically requested technique variations). Each stage logically builds from the previous one, from the simplest forms to the finished drawing. No jumps, no duplicate stages, no overlapping cells. Style: {$style}. Common subject and pose: ".$p['subject'].". Stages: ".implode(' | ',$parts);
}
function pt_cell_bounds(int $count,int $index): array {
    [$cols,$rows,$w,$h]=pt_grid($count);
    if($index<0||$index>=$count)throw new DomainException('Invalid tutorial panel index.');
    $col=$index%$cols;$row=intdiv($index,$cols);
    $x0=intdiv($col*$w,$cols);$x1=intdiv(($col+1)*$w,$cols);
    $y0=intdiv($row*$h,$rows);$y1=intdiv(($row+1)*$h,$rows);
    return ['x'=>$x0,'y'=>$y0,'width'=>$x1-$x0,'height'=>$y1-$y0];
}
function pt_crops_ready(array $job): bool {
    $steps=$job['artwork']['steps']??[];
    return empty($job['artwork']['crop_error'])&&count($steps)===(int)$job['settings']['count']&&!in_array('',array_column($steps,'path'),true)
        &&count(array_column($steps,'path'))===count($steps);
}
function pt_work_stage(array $job): string {
    if(!$job['plan'])return 'plan';
    if(empty($job['artwork']['sheet']))return 'art';
    if(!pt_crops_ready($job))return 'crop';
    return !empty($job['manifest']['cover_batch'])||empty($job['manifest']['pinterest_covers'])?'covers':'ready';
}
function pt_split($sheet,array $job,string $revision,?array $manual=null): array {
    $s=$job['settings'];$p=$job['plan'];[$cols,$rows,$w,$h]=pt_grid($s['count']);
    if(imagesx($sheet)!==$w||imagesy($sheet)!==$h)throw new DomainException('Unexpected contact sheet dimensions.');
    if(count($p['steps'])!==$s['count'])throw new DomainException('The tutorial plan has an unexpected number of steps.');
    // Detect ALL usable boxes before creating or replacing any article images.
    $layout=ptc_detect($sheet,$cols,$rows,$manual);$drawings=[];
    foreach($p['steps'] as $i=>$step){
        $crop=imagecrop($sheet,$layout['rects'][$i]);
        if(!$crop)throw new DomainException('Could not crop a drawing.');
        try{$step['path']=pc_save_jpeg($crop,$job['id'],'tutorial-'.$revision.'-step-'.$i);}
        finally{imagedestroy($crop);}
        $step['crop_bounds']=$layout['rects'][$i];
        $step['category']=$p['category'];$step['subcategory']=$p['subcategory'];
        $step['style']=(pt_is_ideas($s)?'Drawing ideas · ':'Drawing tutorial · ').$s['style'];$drawings[]=$step;
    }
    return ['steps'=>$drawings,'crop_guide'=>$layout['guide'],'crop_revision'=>$revision];
}
function pt_generate_art(array $job): void {
    if($job['post_id']||!$job['plan'])throw new DomainException('Complete the plan before creating artwork.');
    $ai=pinterest_ai_settings();if(!$ai)throw new DomainException('Configure the image API.');
    [$cols,$rows,$w,$h]=pt_grid($job['settings']['count']);
    pinterest_ai_record_attempt();
    $bytes=pinterest_ai_request($ai,['model'=>PINTEREST_AI_MODEL,'prompt'=>pt_image_prompt($job),'n'=>1,'size'=>$w.'x'.$h,'quality'=>$job['settings']['quality'],'output_format'=>'jpeg','output_compression'=>$job['settings']['count']>10?90:96]);
    $sheet=imagecreatefromstring($bytes);if(!$sheet)throw new DomainException('The contact sheet could not be decoded.');
    $rev=bin2hex(random_bytes(8));
    try{
        ptv_neutralize_sheet($sheet);
        // Save the generated reference first, so an imperfect grid never forces
        // another paid generation. Existing usable artwork is kept on failure.
        $path=pc_save_jpeg($sheet,$job['id'],'tutorial-'.$rev.'-sheet');
        $art=['revision'=>$rev,'sheet'=>$path,'steps'=>[],'crop_guide'=>ptc_default_guide($cols,$rows)];
        try{$art=array_replace($art,pt_split($sheet,$job,$rev));}
        catch(DomainException $ex){
            if(pt_crops_ready($job))throw new DomainException('The new sheet could not be safely separated. Your previous artwork was kept. '.$ex->getMessage());
            $art['crop_error']=$ex->getMessage();
        }
    }finally{imagedestroy($sheet);}
    q('UPDATE pinterest_tutorials SET artwork_json=?,manifest_json=NULL WHERE id=?',[pc_json($art),$job['id']]);
}
// Replace only standalone image references, preserving custom alt text, body,
// cover, destination URL, and all other article metadata.
function pt_replace_crop_links(string $body,array $old,array $new): string {
    if(count($old)!==count($new)||!$old)throw new DomainException('The original article drawing list is incomplete.');
    $previous=array_column($old,'path');$current=array_column($new,'path');
    if(count($previous)!==count($old)||count($current)!==count($new)||count(array_unique($previous))!==count($old))
        throw new DomainException('Invalid original image paths.');
    $map=array_combine($previous,$current);$found=[];
    $lines=preg_split('/(\r\n|\r|\n)/',$body,-1,PREG_SPLIT_DELIM_CAPTURE);
    foreach($lines as &$line){
        $image=blog_inline_image($line);
        if($image!==null&&isset($map[$image['path']])){
            $oldPath=$image['path'];$found[$oldPath]=true;
            $line=str_replace(']('.$oldPath.')',']('.$map[$oldPath].')',$line);
        }
    }unset($line);
    if(count($found)!==count($previous))throw new DomainException('Some original drawings are no longer in the edited article. No article images were changed.');
    return implode('',$lines);
}
function pt_recrop(array $job,?array $manual=null): void {
    $art=$job['artwork'];if(empty($art['sheet'])||empty($job['plan']))throw new DomainException('No saved drawing sheet to recrop.');
    $path=pc_local_path($art['sheet']);$sheet=is_file($path)?@imagecreatefromjpeg($path):false;
    if(!$sheet)throw new DomainException('The original drawing sheet is missing or unreadable.');
    $revision=bin2hex(random_bytes(8));
    try{$result=pt_split($sheet,$job,$revision,$manual);}finally{imagedestroy($sheet);}
    $next=array_replace($art,$result);unset($next['crop_error']);
    // Keep the original sheet revision so an existing AI cover batch remains
    // usable. Only the extracted drawing files receive new unique paths.
    $db=db();$db->beginTransaction();
    try{
        if($job['post_id']){
            $post=q('SELECT id,content FROM blog_posts WHERE id=? FOR UPDATE',[$job['post_id']])->fetch();
            if(!$post)throw new DomainException('The linked article is missing.');
            $body=pt_replace_crop_links($post['content'],$art['steps']??[],$next['steps']);
            q('UPDATE blog_posts SET content=? WHERE id=?',[$body,$post['id']]);
            if(drawing_library_ready())foreach($next['steps'] as $step){
                $step['title']=$job['plan']['headline'].' – '.$step['title'];
                drawing_library_insert($step['path'],$step,true);
            }
        }
        q('UPDATE pinterest_tutorials SET artwork_json=? WHERE id=?',[pc_json($next),$job['id']]);
        $db->commit();
    }catch(Throwable $ex){if($db->inTransaction())$db->rollBack();throw $ex;}
}
function pt_title_svg(string $headline,string $color): string {
    $font='/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold.ttf';
    $words=preg_split('/\s+/u',$headline)?:[$headline];$lines=[$headline];$best=INF;
    if(count($words)>1){
        for($i=1;$i<count($words);$i++){
            $a=implode(' ',array_slice($words,0,$i));$b=implode(' ',array_slice($words,$i));
            $width=max(pc_cover_measure($a,64,$font),pc_cover_measure($b,64,$font));
            if($width<$best){$lines=[$a,$b];$best=$width;}
        }
    }
    $size=68;
    while($size>24&&max(array_map(static fn($line)=>pc_cover_measure($line,$size,$font),$lines))>860)$size--;
    $lineHeight=(int)round($size*1.13);$start=145-(count($lines)-1)*$lineHeight/2;
    $svg='';foreach($lines as $i=>$line)$svg.='<text x="500" y="'.(int)($start+$i*$lineHeight).'" text-anchor="middle" font-family="DejaVu Serif" font-weight="700" font-size="'.$size.'" fill="'.$color.'">'.pc_cover_xml($line).'</text>';
    return $svg;
}
function pt_card(array $art,int $x,int $y,int $w,int $h,int $angle=0): string {
    $cx=$x+$w/2;$cy=$y+$h/2;$pad=12;
    return '<g transform="rotate('.$angle.' '.$cx.' '.$cy.')"><rect x="'.($x+7).'" y="'.($y+10).'" width="'.$w.'" height="'.$h.'" fill="#5c554d" opacity=".13"/>'
        .ptv_sheet_paper($x,$y,$w,$h)
        .ptv_image($art,$x+$pad,$y+$pad,$w-2*$pad,$h-2*$pad).'</g>';
}
function pt_arrow(int $x,int $y,int $toX,int $toY,string $color): string {
    $a=atan2($toY-$y,$toX-$x);$len=16;$b1=[$toX-$len*cos($a-.55),$toY-$len*sin($a-.55)];$b2=[$toX-$len*cos($a+.55),$toY-$len*sin($a+.55)];
    return '<path d="M'.$x.' '.$y.' L'.$toX.' '.$toY.' M'.round($b1[0],1).' '.round($b1[1],1).' L'.$toX.' '.$toY.' L'.round($b2[0],1).' '.round($b2[1],1).'" stroke="'.$color.'" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>';
}
function pt_cover_svg(array $job,string $design,string $paper,string $ink,string $accent,?callable $loader=null): string {
    $s=$job['settings'];$steps=$job['artwork']['steps'];$n=count($steps);
    if(!isset(pt_designs()[$design])||$n<4)throw new DomainException('Invalid tutorial cover design.');
    if(pt_ai_only_design($design))throw new DomainException('Multi Formas requires AI-designed covers.');
    if(in_array($design,['vintage-animal','anatomy-vertical','anatomy-horizontal','anatomy-collage','vintage-preview'],true))
        return ptv_cover_svg($job,$design,$paper,$ink,$accent,$loader);
    $loader=$loader??'ptv_ink_uri';
    $uri=[];foreach(array_unique([0,1,(int)floor(($n-1)/2),$n-1]) as $i)$uri[$i]=$loader($steps[$i]['path'],$ink);
    $mid=(int)floor(($n-1)/2);$last=$n-1;
    $svg='<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="1000" height="1500" viewBox="0 0 1000 1500">'
        .ptv_paper($paper,$ink,$accent,$design)
        .'<path d="M70 248 Q500 257 930 248" stroke="'.$accent.'" stroke-opacity=".45" stroke-width="3" fill="none"/>';
    // A subtle, deterministic paper grain drawn from dots; does not consume an image generation.
    $grain='';for($i=0;$i<170;$i++){
        $x=35+($i*193%930);$y=30+($i*347%1430);$r=1+($i%3)*.35;
        $grain.='<circle cx="'.$x.'" cy="'.$y.'" r="'.$r.'" fill="'.$ink.'" opacity=".065"/>';
    }
    $svg.=$grain.pt_title_svg($job['plan']['headline'],$ink);
    if($design==='domino'){
        $svg.=pt_card($uri[0],64,304,242,330,-9)
            .pt_card($uri[1],120,485,270,366,-6)
            .pt_card($uri[$mid],186,710,295,405,-4)
            .pt_card($uri[$last],424,308,522,895,3)
            .pt_arrow(271,676,375,694,$accent).pt_arrow(349,1127,451,1118,$accent);
    }elseif($design==='sketchbook'){
        $svg.=pt_card($uri[0],83,294,272,340,-7)
            .pt_card($uri[1],347,282,284,358,2)
            .pt_card($uri[$mid],642,305,280,342,6)
            .pt_card($uri[$last],187,612,626,608,-2);
        $svg.='<path d="M170 285 l170 24 -4 35 -170 -24z M687 290 l161 -23 5 35 -161 23z" fill="'.$accent.'" opacity=".30"/>';
    }else{
        $svg.=pt_card($uri[0],66,375,303,570,-4)
            .pt_arrow(215,987,423,987,$accent)
            .pt_card($uri[$last],397,277,535,939,2)
            .'<text x="216" y="1058" font-family="DejaVu Sans" font-size="27" text-anchor="middle" fill="'.$ink.'">Construction</text>';
    }
    if($s['cta']){
        $label=match($s['cta_text']){'learn'=>'Learn to draw','guide'=>'See the full guide',default=>'View full tutorial'};
        $svg.='<rect x="93" y="1303" width="814" height="103" rx="51" fill="#e60023"/>'
            .'<text x="477" y="1369" font-family="DejaVu Sans" font-weight="700" font-size="43" text-anchor="middle" fill="#fff">'.pc_cover_xml($label).'</text>'
            .pt_arrow(770,1354,839,1354,'#ffffff');
    }else{
        $svg.='<path d="M310 1349 Q500 1367 690 1349" stroke="'.$accent.'" fill="none" stroke-width="3"/>';
    }
    $svg.='<text x="500" y="1454" text-anchor="middle" font-family="DejaVu Sans" font-size="25" letter-spacing="3" fill="'.$ink.'">SOPHIAARTHOUSE.COM</text>';
    if($s['border'])$svg.='<rect x="6" y="6" width="988" height="1488" rx="23" stroke="#e60023" stroke-width="12" fill="none"/>';
    return $svg.'</svg>';
}
function pt_default_order(string $primary,string $id,array $plan): array {
    $recent=q("SELECT JSON_UNQUOTE(JSON_EXTRACT(manifest_json,'$.pinterest_covers[0].template_id')) FROM pinterest_tutorials WHERE post_id IS NOT NULL AND id<>? ORDER BY created_at DESC LIMIT 3",[$id])->fetchAll(PDO::FETCH_COLUMN);
    return pt_select_designs($primary,$plan,$recent);
}
function pt_generate_covers(array $job,?string $primary=null,?bool $cta=null): void {
    if($job['post_id']||!pt_crops_ready($job))throw new DomainException('Finish separating the drawing sheet first.');
    $primary=$primary??$job['settings']['primary']??'auto';
    if(!in_array($primary,array_merge(['auto'],array_keys(pt_designs())),true))throw new DomainException('Choose a valid cover design.');
    if(pt_ai_only_design($primary)||pt_is_ideas($job['settings']))throw new DomainException('Multi Formas and drawing idea collections require AI-designed covers.');
    $job['settings']['primary']=$primary;$job['settings']['cover_mode']='local';
    if($cta!==null)$job['settings']['cta']=$cta;
    $colors=[['#efeae2','#34312d','#a49989'],['#efeae2','#302f2c','#93978b'],['#efeae2','#35322f','#a79b94'],['#efeae2','#302f2d','#aaa5a0']];
    shuffle($colors);$pins=[];$rev=$job['artwork']['revision'].'-'.bin2hex(random_bytes(4));
    foreach(pt_default_order($primary,$job['id'],$job['plan']) as $i=>$design){
        [$paper,$ink,$accent]=$colors[$i];
        $im=pc_cover_rasterize(pt_cover_svg($job,$design,$paper,$ink,$accent),$design==='vintage-animal');
        try{$path=pc_save_jpeg($im,$job['id'],'tutorial-'.$rev.'-cover-'.$design);}finally{imagedestroy($im);}
        $pins[]=$job['plan']['pins'][$i]+['image'=>$path,'id'=>'tutorial-'.$design,'template_id'=>$design,'template_name'=>pt_designs()[$design],
            'alt'=>$job['plan']['headline'].' — '.pt_designs()[$design].' with original progressive drawing previews'];
    }
    q('UPDATE pinterest_tutorials SET settings_json=?,manifest_json=? WHERE id=?',[pc_json($job['settings']),pc_json(['pinterest_covers'=>$pins]),$job['id']]);
}
function pt_previews(array $job,array $pins): string {
    $canvas=imagecreatetruecolor(1300,660);
    try{
        imagefill($canvas,0,0,imagecolorallocate($canvas,253,252,248));
        foreach([1,2] as $i){
            $im=imagecreatefromjpeg(pc_local_path($pins[$i]['image']));if(!$im)throw new DomainException('Alternate cover not available.');
            try{imagecopyresampled($canvas,$im,$i===1?230:670,30,0,0,400,600,imagesx($im),imagesy($im));}
            finally{imagedestroy($im);}
        }
        return pc_save_jpeg($canvas,$job['id'],'tutorial-'.$job['artwork']['revision'].'-previews-'.$pins[0]['template_id']);
    }finally{imagedestroy($canvas);}
}
function pt_image_line(string $path,string $alt): string {return '!['.str_replace(['[',']'],['(',')'],pc_text($alt,250)).']('.$path.')';}
function pt_content(array $job,string $previews): string {
    $p=$job['plan'];$ideas=pt_is_ideas($job['settings']??[]);
    $body=$p['intro']."\n\n## ".($ideas?'Drawing ideas to try':'Step-by-step drawing guide')."\n\n";
    foreach($job['artwork']['steps'] as $i=>$step){
        $body.='### '.($ideas?'Idea ':'Step ').($i+1).': '.$step['title']."\n\n".pt_image_line($step['path'],$step['alt'])."\n\n".$step['paragraph']."\n\n";
    }
    return $body."## Complete drawing reference\n\n".pt_image_line($job['artwork']['sheet'],'Complete illustrated reference for '.$p['headline'])."\n\n".$p['closing']."\n\n## Save this tutorial for later\n\n".pt_image_line($previews,'Two small alternate Pinterest cover designs.');
}
function pt_finish(array $job,string $primary,bool $reviewed): void {
    if($job['post_id'])return;
    if(!pt_crops_ready($job))throw new DomainException('Finish separating the drawing sheet first.');
    if(!empty($job['manifest']['cover_batch']))throw new DomainException('Finish or replace the pending AI covers first.');
    if(!$reviewed)throw new DomainException('Review the sheet and the individual steps before creating the draft.');
    $pins=$job['manifest']['pinterest_covers']??[];if(count($pins)!==3)throw new DomainException('Compose the three covers first.');
    if(!isset(pt_designs()[$primary]))throw new DomainException('Choose a primary cover.');
    $first=array_values(array_filter($pins,static fn($pin)=>$pin['template_id']===$primary));
    if(count($first)!==1)throw new DomainException('The chosen cover was not found.');
    $pins=array_merge($first,array_values(array_filter($pins,static fn($pin)=>$pin['template_id']!==$primary)));
    $preview=pt_previews($job,$pins);$p=$job['plan'];$slug=blog_slug(mb_substr($p['title'],0,150));
    if(q("SELECT 1 FROM blog_posts WHERE locale='en' AND slug=?",[$slug])->fetchColumn())$slug=rtrim(substr($slug,0,165),'-').'-'.substr($job['id'],0,8);
    $manifest=['slug'=>$slug,'pinterest_campaign'=>$slug,'pinterest_covers'=>$pins,'thumbnail_pair'=>$preview];
    $db=db();$db->beginTransaction();
    try{
        q("INSERT INTO blog_posts(author_id,category_id,locale,translation_key,slug,title,excerpt,content,cover_image,cover_alt,seo_title,seo_description,status) VALUES (?,?,'en',?,?,?,?,?,?,?,?,?,'draft')",
            [$job['owner_id'],freebies_category_id(),uuid4(),$slug,$p['title'],$p['excerpt'],pt_content($job,$preview),$pins[0]['image'],$pins[0]['alt'],$p['seo_title'],$p['seo_description']]);
        $postId=(int)$db->lastInsertId();
        foreach($job['artwork']['steps'] as $step){$step['title']=$p['headline'].' – '.$step['title'];drawing_library_insert($step['path'],$step,true);}
        drawing_library_insert($job['artwork']['sheet'],['title'=>$p['headline'].' – Complete drawing reference','alt'=>'Complete progressive drawing tutorial for '.$p['headline'],'category'=>$p['category'],'subcategory'=>$p['subcategory'],'style'=>(pt_is_ideas($job['settings'])?'Drawing ideas · ':'Drawing tutorial · ').$job['settings']['style']],true);
        q('UPDATE pinterest_tutorials SET post_id=?,manifest_json=? WHERE id=?',[$postId,pc_json($manifest),$job['id']]);$db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function pt_state(array $job): array {
    $post=pc_post($job);if($post)$post['url']=site_url(post_url($post));
    $batch=$job['manifest']['cover_batch']??null;
    [$cols,$rows]=pt_grid((int)$job['settings']['count']);
    return ['stage'=>pt_work_stage($job),'crop_grid'=>['columns'=>$cols,'rows'=>$rows,'guide'=>$job['artwork']['crop_guide']??ptc_default_guide($cols,$rows)],'id'=>$job['id'],'settings'=>$job['settings'],'planned'=>!empty($job['plan']),'plan'=>$job['plan'],'artwork'=>$job['artwork'],
        'covers'=>$job['manifest']['pinterest_covers']??[],'cover_batch'=>$batch?['done'=>count($batch['pins']),'settings'=>$batch['settings']]:null,'post'=>$post];
}
function pt_save(array $job,array $in,bool $publish): void {
    $post=pc_post($job);if(!$post||$post['status']!=='draft')throw new DomainException('Edit existing published posts in Blog posts.');
    $title=pc_required($in['title']??null,240);$excerpt=pc_required($in['excerpt']??null,500);
    $seo=pc_required($in['seo_title']??null,240);$description=pc_required($in['seo_description']??null,320);
    $body=$in['content']??null;if(!is_string($body)||trim($body)===''||strlen($body)>250000)throw new DomainException('Enter valid article content.');
    $images=blog_content_images($body);$manifest=$job['manifest'];
    foreach(array_merge(array_column($job['artwork']['steps'],'path'),[$job['artwork']['sheet'],$manifest['thumbnail_pair']]) as $path){
        if(!isset($images[$path])||!is_file(pc_local_path($path)))throw new DomainException('Keep all illustrated steps, the full reference and the small alternate covers in the article.');
    }
    $pins=$in['pins']??[];if(!is_array($pins)||count($pins)!==3)throw new DomainException('Enter all three pin titles and descriptions.');
    foreach($manifest['pinterest_covers'] as $i=>&$pin){
        $pin['title']=pc_required($pins[$i]['title']??null,100);$pin['description']=pc_required($pins[$i]['description']??null,350);
        if(!is_file(pc_local_path($pin['image'])))throw new DomainException('A promotional cover is missing.');
    }unset($pin);
    if($publish&&($in['reviewed']??'')!=='1')throw new DomainException('Confirm the article and images are ready for publication.');
    $db=db();$db->beginTransaction();
    try{
        $updated=q("UPDATE blog_posts SET title=?,excerpt=?,content=?,seo_title=?,seo_description=?,status=?,published_at=IF(?='published',UTC_TIMESTAMP(),published_at) WHERE id=? AND status='draft'",
            [$title,$excerpt,$body,$seo,$description,$publish?'published':'draft',$publish?'published':'draft',$post['id']]);
        if($publish&&$updated->rowCount()!==1)throw new DomainException('The article changed. Reload before publishing.');
        q('UPDATE pinterest_tutorials SET manifest_json=? WHERE id=?',[pc_json($manifest),$job['id']]);$db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}


