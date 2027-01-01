<?php
declare(strict_types=1);
require_once __DIR__.'/pinterest-cover-extras.php';
require_once __DIR__.'/coloring-online-brand.php';

// SVG compositions use only local drawings and a curated, high-contrast palette.
function pc_cover_templates(): array {
    return [
        'ocean-pop'=>['name'=>'Ocean Pop','art'=>4,'subject_y'=>745,'subject_size'=>58,'subject_color'=>'INK','serif'=>false],
        'sunset-burst'=>['name'=>'Sunset Burst','art'=>3,'subject_y'=>245,'subject_size'=>62,'subject_color'=>'INK','serif'=>false],
        'midnight-tide'=>['name'=>'Midnight Tide','art'=>3,'subject_y'=>240,'subject_size'=>65,'subject_color'=>'LIGHT','serif'=>true],
        'lavender-scrapbook'=>['name'=>'Lavender Scrapbook','art'=>3,'subject_y'=>1049,'subject_size'=>60,'subject_color'=>'INK','serif'=>false],
        'sunbeam-arch'=>['name'=>'Sunbeam Arch','art'=>3,'subject_y'=>263,'subject_size'=>62,'subject_color'=>'INK','serif'=>false],
        'comic-ticket'=>['name'=>'Comic Ticket','art'=>4,'subject_y'=>752,'subject_size'=>58,'subject_color'=>'INK','serif'=>false],
        'paper-spotlight'=>['name'=>'Paper Spotlight','art'=>3,'subject_y'=>251,'subject_size'=>62,'subject_color'=>'LIGHT','serif'=>false],
        'groovy-ribbon'=>['name'=>'Groovy Ribbon','art'=>3,'subject_y'=>1146,'subject_size'=>60,'subject_color'=>'LIGHT','serif'=>false],
        'aesthetic-ink'=>['name'=>'Aesthetic Ink · Black & White','art'=>3,'subject_y'=>705,'subject_size'=>83,'subject_color'=>'INK','serif'=>false],
    ];
}

function pc_cover_palettes(): array {
    // BG, BG2, PAPER, INK, ACCENT, BRIGHT, DARK, LIGHT
    $rows=[
        'lagoon'=>['#ACEFE3','#49BDB2','#FFF8DE','#123F4A','#14636A','#F7DB83','#112F41','#FFFFFF'],
        'coral'=>['#FFBC86','#F47D76','#FFE6B4','#502A43','#A32D40','#FFD585','#5A2937','#FFFFFF'],
        'night'=>['#9ED5CC','#4A9BA2','#F5DFAF','#123B46','#216879','#F2D18A','#102D42','#F9F5EC'],
        'lilac'=>['#E4C8EE','#BD9BE0','#FFF1CC','#432C65','#703579','#F7C8D6','#432C65','#FFFFFF'],
        'sage'=>['#D6E7CB','#9EC298','#FFF9E7','#264838','#315B43','#FAD9A3','#203C30','#FFFFFF'],
        'bubblegum'=>['#FBC8DF','#EB6BAB','#FFF6F4','#74143D','#A81253','#FFC4DE','#591338','#FFFFFF'],
        'petal-pink'=>['#FDE1EF','#F1A1C7','#FFF7FB','#722451','#A8296B','#FFD0E7','#581943','#FFFFFF'],
        'candy-pink'=>['#FFCEE5','#F476B9','#FFF4F9','#7F174F','#B72276','#FFBDE1','#68133F','#FFFFFF'],
        'orchid-pink'=>['#F9CAE9','#E68CCC','#FFF6FD','#6C265D','#A3338E','#F7C0E5','#521C47','#FFFFFF'],
        'lilac-dream'=>['#E8D6FA','#C3A1EC','#FCF7FF','#4F2C75','#7845B1','#F1CBFA','#382052','#FFFFFF'],
        'lavender-blush'=>['#E1D1FA','#B59AE7','#FFF7FD','#503074','#7347A6','#F7CDEA','#39205D','#FFFFFF'],
        'violet-pop'=>['#DAC0FA','#A781D9','#FCF4FF','#4C236F','#7743AC','#EBC4FA','#351953','#FFFFFF'],
        'berry-violet'=>['#EDCEF6','#D295E4','#FFF5FE','#59205F','#9235A1','#F7C9EE','#42164C','#FFFFFF'],
        'raspberry'=>['#F2B7CE','#DE819F','#FFF0E6','#51233F','#92244F','#FFD5DC','#491D38','#FFFFFF'],
        'lemon'=>['#F9E7A2','#E7C76B','#FFF9DF','#373C27','#576329','#F5E78B','#313D22','#FFFFFF'],
        'glacier'=>['#D5EAF5','#9EC4E1','#F6FAFD','#233D61','#315E8A','#D8E8FC','#203653','#FFFFFF'],
        'peach'=>['#FFD5B6','#EDA88C','#FFF3D8','#62372B','#8D492F','#FFD596','#4C2A22','#FFFFFF'],
        'rose'=>['#F6D2DC','#E6A6BA','#FFF5E8','#572B42','#8F355B','#F9D4B9','#4D243D','#FFFFFF'],
        'denim'=>['#B6D2E6','#7BA6CB','#EEF6FF','#263B54','#365B89','#F9E2A0','#223D5D','#FFFFFF'],
        'forest'=>['#C1DDC0','#82B693','#F9F2D7','#264837','#315D42','#DCEDB5','#1C382C','#FFFFFF'],
        'mint'=>['#C3F1DB','#81C9AA','#FFF8EC','#1F4A45','#28645A','#F6D5A0','#153B37','#FFFFFF'],
        'plum'=>['#DCC5EA','#B18ECC','#FBF0E2','#482F5A','#68417D','#F7D0AE','#362343','#FFFFFF'],
        'amber'=>['#FFD9A1','#F6B866','#FFF6D6','#58392B','#874529','#FBE2A2','#4F2F25','#FFFFFF'],
        'aqua'=>['#B5E7F3','#71C7DA','#F1FAF6','#1C4454','#236278','#FCE0AB','#193B50','#FFFFFF'],
        'terracotta'=>['#EFC7B6','#D99B86','#FFF4E5','#563528','#894632','#F7D0AD','#492D26','#FFFFFF'],
        'slate'=>['#D2DDE3','#9DB2C2','#FBF7E8','#303D4B','#445E70','#E6D8AE','#293B4C','#FFFFFF'],
        'cherry'=>['#F8BEC1','#EA91A0','#FFF2DC','#512737','#9D2B48','#F9CAD4','#491D2C','#FFFFFF'],
        'olive'=>['#E0E5B3','#B7CB8C','#FFF8DB','#3B4627','#53662E','#F5D6A0','#303D22','#FFFFFF'],
    ];
    $keys=['BG','BG2','PAPER','INK','ACCENT','BRIGHT','DARK','LIGHT'];
    $out=[];foreach($rows as $id=>$colors)$out[$id]=array_combine($keys,$colors);
    return $out;
}

function pc_cover_primary(mixed $value): string {
    if(!is_string($value)||($value!=='auto'&&!array_key_exists($value,pc_cover_templates())))
        throw new DomainException('Invalid primary cover design.');
    return $value;
}
function pc_cover_pink_violet_palettes(): array {
    return ['bubblegum','petal-pink','candy-pink','orchid-pink','lilac-dream','lavender-blush','violet-pop','berry-violet'];
}
// Old jobs can opt in using the explicit phrase already saved in Extra instructions.
function pc_cover_palette_group(array $settings): string {
    $group=$settings['cover_palette_group']??'auto';
    if(!in_array($group,['auto','pink-violet'],true))throw new DomainException('Invalid cover color palette.');
    if($group==='pink-violet'||preg_match('/\bpink\s*(?:&|and)\s*violet\s+covers\s+only\b/i',(string)($settings['notes']??'')))return 'pink-violet';
    return 'auto';
}
function pc_cover_monochrome(string $style): bool {return $style==='aesthetic-ink';}
function pc_cover_palette_for(string $style,string $paletteId): array {
    if(pc_cover_monochrome($style)){
        if($paletteId!=='monochrome')throw new DomainException('Invalid monochrome cover palette.');
        return ['BG'=>'#FFFFFF','BG2'=>'#FFFFFF','PAPER'=>'#FFFFFF','INK'=>'#161616',
            'ACCENT'=>'#161616','BRIGHT'=>'#FFFFFF','DARK'=>'#161616','LIGHT'=>'#FFFFFF'];
    }
    $palettes=pc_cover_palettes();
    if(!isset($palettes[$paletteId]))throw new DomainException('Invalid cover palette.');
    return $palettes[$paletteId];
}

/** $history contains arrays of ordered pin metadata, newest post first. */
function pc_cover_choose(array $history,string $primary='auto',string $group='auto'): array {
    $primary=pc_cover_primary($primary);
    $pink=$group==='pink-violet';
    if(!in_array($group,['auto','pink-violet'],true))throw new DomainException('Invalid cover color palette.');
    if($pink&&pc_cover_monochrome($primary))throw new DomainException('Choose a color layout with the pink and violet palette.');
    $templates=array_keys(pc_cover_templates());
    if($pink)$templates=array_values(array_filter($templates,static fn($id)=>!pc_cover_monochrome($id)));
    $palettes=$pink?pc_cover_pink_violet_palettes():array_values(array_diff(array_keys(pc_cover_palettes()),pc_cover_pink_violet_palettes()));
    $history=array_slice($history,0,3);
    $excludedFirst=[];$seenPairs=[];$previous=[];$penalty=array_fill_keys($templates,0);
    foreach($history as $age=>$pins){
        if(!is_array($pins))continue;
        foreach(array_values($pins) as $index=>$pin){
            if(!is_array($pin))continue;
            $style=$pin['template_id']??null;$palette=$pin['palette_id']??null;
            if(!is_string($style)||!in_array($style,$templates,true))continue;
            if($index===0)$excludedFirst[$style]=true;
            if($age===0)$previous[$style]=true;
            $penalty[$style]+=3-$age;
            if(is_string($palette)&&in_array($palette,$palettes,true))$seenPairs[$style.'|'.$palette]=true;
        }
    }
    $weighted=static function(array $options)use($penalty):string {
        $weights=[];$total=0;
        foreach($options as $style){$weight=max(1,15-2*$penalty[$style]);$weights[$style]=$weight;$total+=$weight;}
        if($total<1)throw new DomainException('No eligible cover styles.');
        $pick=random_int(1,$total);
        foreach($weights as $style=>$weight){$pick-=$weight;if($pick<=0)return $style;}
        throw new RuntimeException('Cover selection failed.');
    };
    $chosen=[];$usedPalettes=[];$remaining=$templates;
    for($i=0;$i<5;$i++){
        $options=$i===0?array_values(array_filter($remaining,static fn($s)=>!isset($excludedFirst[$s]))):$remaining;
        // A manually selected primary style overrides the recent-first rule.
        // Remaining styles still prioritize unused layouts from the last post.
        // Five of nine layouts implies at least one overlap.
        $fresh=array_values(array_filter($options,static fn($s)=>!isset($previous[$s])));
        if($fresh)$options=$fresh;
        $style=$i===0&&$primary!=='auto'?$primary:$weighted($options);
        $remaining=array_values(array_diff($remaining,[$style]));
        if(pc_cover_monochrome($style)){
            // This design deliberately has one fixed B&W palette.
            $palette='monochrome';
        }else{
            $available=array_values(array_filter($palettes,static fn($p)=>!isset($seenPairs[$style.'|'.$p])));
            $distinct=array_values(array_filter($available,static fn($p)=>!isset($usedPalettes[$p])));
            if($distinct)$available=$distinct;
            if(!$available)throw new DomainException('No eligible cover palettes.');
            $palette=$available[random_int(0,count($available)-1)];
        }
        $usedPalettes[$palette]=true;
        $chosen[]=['template_id'=>$style,'palette_id'=>$palette];
    }
    return $chosen;
}

function pc_cover_history(int $excludePostId=0): array {
    // Existing legacy posts have no style metadata; their old rectangular
    // templates do not collide with the nine new styles.
    $rows=q("SELECT p.id,c.manifest_json FROM blog_posts p JOIN pinterest_collections c ON c.post_id=p.id
        WHERE p.status IN ('draft','published') AND p.id<>? ORDER BY p.id DESC LIMIT 3",[$excludePostId])->fetchAll();
    $history=[];
    foreach($rows as $r){
        $m=is_string($r['manifest_json']??null)?json_decode($r['manifest_json'],true):null;
        $history[]=is_array($m['pinterest_covers']??null)?array_values($m['pinterest_covers']):[];
    }
    return $history;
}

// Use real original art, choosing distinct drawings within each cover and
// prioritizing the least-used images across the five different covers.
function pc_cover_art_choices(array $choices,int $count): array {
    if($count<4)throw new DomainException('At least four drawings are needed for cover composition.');
    $counts=array_fill(0,$count,0);$out=[];$templates=pc_cover_templates();
    foreach($choices as $choice){
        $n=$templates[$choice['template_id']]['art'];$indices=range(0,$count-1);shuffle($indices);
        usort($indices,static fn($a,$b)=>$counts[$a]<=>$counts[$b]);
        $indices=array_slice($indices,0,$n);
        foreach($indices as $i)$counts[$i]++;
        $out[]=$indices;
    }
    return $out;
}
function pc_cover_subject(string $headline,string $title,int $count,bool $aesthetic=false): string {
    foreach([$headline,$title] as $s){
        $s=preg_replace('/\b'.preg_quote((string)$count,'/').'\b/u',' ',$s)??'';
        $s=preg_replace('/\b(?:free|printables?|print at home|downloadable|download|to print|colou?ring\s+(?:pages?|sheets?|designs?))\b/iu',' ',$s)??'';
        if($aesthetic)$s=preg_replace('/\baesthetic\b/iu',' ',$s)??'';
        $s=trim(preg_replace('/\s+/u',' ',$s)??''," \t\n\r\0\x0B-–—:|,.");
        if(mb_strlen($s)>=3)return mb_substr($s,0,64);
    }
    return 'Creative designs';
}
function pc_cover_xml(string $text): string {
    return htmlspecialchars($text,ENT_QUOTES|ENT_XML1|ENT_SUBSTITUTE,'UTF-8');
}
function pc_cover_measure(string $text,int $px,string $font): float {
    // GD uses point sizes; SVG uses CSS px. Keep an extra safety margin.
    $box=imagettfbbox($px*0.75,0,$font,$text);
    return $box?max($box[0],$box[2],$box[4],$box[6])-min($box[0],$box[2],$box[4],$box[6]):INF;
}
// The approved rounded lettering uses bundled OFL fonts. A scoped
// Fontconfig file makes them available to the SVG renderer without installing
// fonts globally on the hosting server.
function pc_cover_font_config(): string {
    return dirname(__DIR__).'/content/cover-templates/fonts.conf';
}
function pc_cover_font_path(string $font): string {
    return dirname(__DIR__).'/content/cover-templates/fonts/'.$font.'.ttf';
}
function pc_cover_rounded_subject_svg(string $subject): string {
    $font=pc_cover_font_path('Nunito-Bold');
    if(!is_readable($font))throw new DomainException('The bundled cover font is missing. Update the website files.');
    $subject=mb_strtoupper($subject);
    $width=790;$size=83;$lines=[$subject];
    // Use a large, single line whenever possible; longer subjects have two
    // smaller lines in the reserved strip above the illustration.
    while($size>48&&pc_cover_measure($subject,$size,$font)>$width)$size--;
    if(pc_cover_measure($subject,$size,$font)>$width){
        $words=preg_split('/\s+/u',$subject)?:[$subject];$best=INF;
        for($i=1;$i<count($words);$i++){
            $a=implode(' ',array_slice($words,0,$i));$b=implode(' ',array_slice($words,$i));
            $max=max(pc_cover_measure($a,38,$font),pc_cover_measure($b,38,$font));
            if($max<$best){$best=$max;$lines=[$a,$b];}
        }
        if(count($lines)>1)$size=38;
        while($size>13&&max(array_map(static fn($line)=>pc_cover_measure($line,$size,$font),$lines))>$width)$size--;
    }
    $svg='';$stroke=round(max(1.5,$size*(6.975/83)),3);
    foreach($lines as $i=>$line){
        $y=count($lines)>1?665+$i*40:705;
        $attributes=' x="500" y="'.$y.'" font-family="Nunito" font-size="'.$size.'" font-weight="700" text-anchor="middle"';
        $text=pc_cover_xml($line);
        // Black silhouette behind a clean white fill: no overlap strokes
        // appear within the rounded letters or their joins.
        $svg.='<g><text'.$attributes.' fill="#161616" stroke="#161616" stroke-width="'.$stroke.'" stroke-linejoin="round">'.$text.'</text>'
            .'<text'.$attributes.' fill="#FFFFFF">'.$text.'</text></g>';
    }
    return $svg;
}
function pc_cover_subject_svg(string $subject,array $template,array $palette): string {
    $serif=$template['serif'];
    $family=$serif?'DejaVu Serif':'DejaVu Sans';
    $font='/usr/share/fonts/truetype/dejavu/'.($serif?'DejaVuSerif-Bold.ttf':'DejaVuSans-Bold.ttf');
    $subject=$serif?$subject:mb_strtoupper($subject);
    $size=$template['subject_size'];$width=820;$lines=[$subject];
    if(pc_cover_measure($subject,45,$font)>$width){
        $words=preg_split('/\s+/u',$subject)?:[$subject];$best=INF;
        for($i=1;$i<count($words);$i++){
            $a=implode(' ',array_slice($words,0,$i));$b=implode(' ',array_slice($words,$i));
            $max=max(pc_cover_measure($a,45,$font),pc_cover_measure($b,45,$font));
            if($max<$best){$best=$max;$lines=[$a,$b];}
        }
        if(count($lines)>1)$size=45;
    }
    while($size>16&&max(array_map(static fn($line)=>pc_cover_measure($line,$size,$font),$lines))>$width)$size--;
    $step=(int)round($size*1.12);
    $y=$template['subject_y']-(count($lines)>1?intdiv($step,2):0);
    $svg='';
    foreach($lines as $i=>$line)$svg.='<text x="500" y="'.($y+$i*$step).'" font-family="'.$family.'" font-size="'.$size.'" font-weight="700" text-anchor="middle" fill="'.$palette[$template['subject_color']].'">'.pc_cover_xml($line).'</text>';
    return $svg;
}
function pc_cover_svg(array $choice,array $job,int $variant,array $art,?bool &$colored=null): string {
    $colored=false;
    $templates=pc_cover_templates();
    $style=$choice['template_id']??'';$paletteId=$choice['palette_id']??'';
    if(!is_string($style)||!is_string($paletteId)||!isset($templates[$style]))throw new DomainException('Invalid cover design.');
    $template=$templates[$style];$palette=pc_cover_palette_for($style,$paletteId);
    if(count($art)!==$template['art'])throw new DomainException('Invalid cover drawing selection.');
    $svg=file_get_contents(dirname(__DIR__).'/content/cover-templates/'.$style.'.svg');
    if(!is_string($svg))throw new DomainException('Cover template could not be loaded.');
    $pin=$job['plan']['pins'][$variant];$count=count($job['drawings']);
    $subject=pc_cover_subject($pin['headline'],$job['plan']['title'],$count,pc_cover_monochrome($style));
    if($variant===0&&$style==='ocean-pop'&&$paletteId==='bubblegum'&&pc_girly_travel($job))$subject='GIRLY TRAVEL';
    $vars=['{{COUNT}}'=>(string)$count,'{{SUBJECT}}'=>pc_cover_monochrome($style)?pc_cover_rounded_subject_svg($subject):pc_cover_subject_svg($subject,$template,$palette)];
    foreach($palette as $key=>$value)$vars['{{'.$key.'}}']=$value;
    foreach($art as $i=>$index){
        $drawing=$job['drawings'][$index]??null;
        if(!is_array($drawing))throw new DomainException('Cover drawing missing.');
        $bytes=file_get_contents(pc_local_path($drawing['path']));
        if(!is_string($bytes)||strlen($bytes)>8*1024*1024)throw new DomainException('Cover drawing is unavailable.');
        $vars['{{ART'.($i+1).'}}']='data:image/jpeg;base64,'.base64_encode($bytes);
    }
    $extras=pc_cover_monochrome($style)?[]:($choice['extras']??[]);
    if(!empty($extras['colored'])){
        // Prefer the main, most visible sheet. Try the other real drawings
        // if the artwork has no usable closed regions to color.
        $hero=pc_cover_extra_slots()[$style][2];
        $order=array_values(array_unique(array_merge([$hero],range(1,count($art)))));
        foreach($order as $n){
            $key='{{ART'.$n.'}}';
            $raw=base64_decode(substr($vars[$key],strlen('data:image/jpeg;base64,')),true);
            if($raw===false)continue;
            $preview=pc_cover_colored_preview($raw,$palette);
            if($preview!==null){
                $vars[$key]='data:image/jpeg;base64,'.base64_encode($preview);
                $colored=true;break;
            }
        }
    }
    $svg=pc_cover_extra_svg($svg,$style,$extras,$palette,$count);
    if(in_array($paletteId,pc_cover_pink_violet_palettes(),true))$svg=str_replace('#E60023',$palette['ACCENT'],$svg);
    $svg=strtr($svg,$vars);
    if(preg_match('/\{\{[A-Z0-9_]+\}\}/',$svg))throw new DomainException('Cover template is incomplete.');
    return $svg;
}
function pc_cover_renderer(): ?string {
    foreach(['/usr/bin/rsvg-convert','/usr/bin/inkscape'] as $bin)if(is_executable($bin))return $bin;
    return null;
}
function pc_cover_rasterize(string $svg,bool $rounded=false) {
    $renderer=pc_cover_renderer();
    if(!$renderer||!function_exists('proc_open'))throw new DomainException('Install librsvg2-bin and enable PHP proc_open for cover rendering.');
    $dir='/var/lib/sophiaarthouse/pinterest-ai';$temp=tempnam($dir,'.cover-');
    if($temp===false)throw new DomainException('Cannot create a temporary cover file.');
    $input=$temp.'.svg';$output=$temp.'.png';
    try{
        if(!rename($temp,$input)||file_put_contents($input,$svg,LOCK_EX)!==strlen($svg))throw new DomainException('Could not write the cover template.');
        $command=basename($renderer)==='rsvg-convert'?[$renderer,'--format=png','--width=1000','--height=1500','--output='.$output,$input]:[$renderer,'--export-type=png','--export-filename='.$output,$input];
        $environment=null;
        if($rounded){
            $fontConfig=pc_cover_font_config();
            if(!is_readable($fontConfig)||!is_readable(pc_cover_font_path('Nunito-Bold'))||!is_readable(pc_cover_font_path('Caveat-Bold')))
                throw new DomainException('The rounded cover fonts are missing. Update the website files.');
            $environment=getenv();
            $environment['FONTCONFIG_FILE']=$fontConfig;
            $environment['XDG_CACHE_HOME']=$dir;
        }
        $process=proc_open($command,[0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes,$dir,$environment);
        if(!is_resource($process)||proc_close($process)!==0||!is_file($output))throw new DomainException('Cover composition failed. Check librsvg2-bin and server storage.');
        $im=@imagecreatefrompng($output);
        if(!$im||imagesx($im)!==1000||imagesy($im)!==1500)throw new DomainException('The cover renderer returned an invalid image.');
        return $im;
    }finally{foreach([$temp,$input,$output] as $file)if(is_file($file))@unlink($file);}
}
function pc_cover(array $job,int $variant,array $choice,array $art): array {
    $pin=$job['plan']['pins'][$variant];$colored=false;
    $im=pc_cover_rasterize(pc_cover_svg($choice,$job,$variant,$art,$colored),pc_cover_monochrome($choice['template_id']));
    try{
        if(pc_cover_monochrome($choice['template_id'])&&!imagefilter($im,IMG_FILTER_GRAYSCALE))throw new DomainException('Could not render the monochrome cover.');
        $branded=pc_online_footer_image($im,true);
        try{$pin['image']=pc_save_jpeg($branded,$job['id'],'cover-'.$variant);}finally{imagedestroy($branded);}
    }finally{imagedestroy($im);}
    $pin['id']='cover-'.($variant+1);$pin['online_footer']=PC_ONLINE_FOOTER_VERSION;
    $pin['alt']=$pin['headline'].' — preview of the printable drawings';
    if($variant===0&&$choice['palette_id']==='bubblegum'&&pc_girly_travel($job))$pin['alt']=count($job['drawings']).' Free Girly Travel Coloring Pages — four printable drawing previews';
    $pin['template_id']=$choice['template_id'];$pin['palette_id']=$choice['palette_id'];
    if(($choice['palette_group']??'auto')==='pink-violet')$pin['cover_palette_group']='pink-violet';
    $pin['template_name']=pc_cover_templates()[$choice['template_id']]['name'];
    $extras=pc_cover_monochrome($choice['template_id'])?[]:($choice['extras']??[]);
    $pin['cover_extras']=[
        'cta'=>!empty($extras['cta']),
        'cta_text'=>!empty($extras['cta'])?pc_cover_cta_label($extras['cta_text'],count($job['drawings'])):null,
        'colored_requested'=>!empty($extras['colored']),
        'colored'=>$colored,
        'sticker'=>!empty($extras['sticker']),
        'sticker_text'=>!empty($extras['sticker'])?implode(' ',pc_cover_sticker_lines($extras['sticker_text'],count($job['drawings']))):null,
    ];
    if($colored)$pin['alt'].=' with a partially colored example';
    return $pin;
}
