<?php
declare(strict_types=1);

// Optional enhancements belong to the saved collection settings; old jobs
// without these keys retain their original cover designs.
function pc_cover_extra_settings(array $input): array {
    $mode=$input['cover_mix']??'balanced';
    $cta=$input['cover_cta_text']??'auto';
    $sticker=$input['cover_sticker_text']??'auto';
    if(!in_array($mode,['balanced','all'],true)||
       !in_array($cta,['auto','download','all_pages','print'],true)||
       !in_array($sticker,['auto','print','free','pages'],true))
        throw new DomainException('Invalid cover enhancement settings.');
    $flag=static fn(string $key):bool=>in_array($input[$key]??false,[true,1,'1'],true);
    return ['cover_mix'=>$mode,'cover_cta'=>$flag('cover_cta'),'cover_colored'=>$flag('cover_colored'),
        'cover_sticker'=>$flag('cover_sticker'),'cover_cta_text'=>$cta,'cover_sticker_text'=>$sticker];
}

function pc_cover_extra_choices(array $settings,array $covers=[]): array {
    $s=pc_cover_extra_settings($settings);
    $out=array_fill(0,5,['cta'=>false,'colored'=>false,'sticker'=>false,'cta_text'=>null,'sticker_text'=>null]);
    $slots=[0,1,2,3,4];
    // Aesthetic Ink deliberately stays monochrome and unembellished.
    $slots=array_values(array_filter($slots,static fn($i)=>!pc_cover_monochrome($covers[$i]['template_id']??'')));
    shuffle($slots);
    // A varied set reserves two CTA designs, one colored example, one sticker
    // and one classic cover. Disabled treatments leave additional classics.
    $groups=['cta'=>array_slice($slots,0,2),'colored'=>[$slots[2]],'sticker'=>[$slots[3]]];
    foreach($groups as $key=>$indices){
        if(!$s['cover_'.$key])continue;
        if($s['cover_mix']==='all')$indices=$slots;
        foreach($indices as $index)$out[$index][$key]=true;
    }
    foreach(['cta'=>['download','all_pages','print'],'sticker'=>['print','free','pages']] as $key=>$values){
        shuffle($values);$i=0;$selected=$s['cover_'.$key.'_text'];
        foreach($out as &$choice)if($choice[$key])$choice[$key.'_text']=$selected==='auto'?$values[$i++%count($values)]:$selected;
        unset($choice);
    }
    return $out;
}

function pc_cover_cta_label(string $key,int $count): string {
    return match($key){
        'download'=>'Free download',
        'all_pages'=>'Get all '.$count.' free pages',
        'print'=>'Download & print',
        default=>throw new DomainException('Invalid download label.')
    };
}
function pc_cover_sticker_lines(string $key,int $count): array {
    return match($key){
        'print'=>['PRINT','AT HOME'],
        'free'=>['100%','FREE'],
        'pages'=>[$count.' PRINTABLE','PAGES'],
        default=>throw new DomainException('Invalid sticker label.')
    };
}

// Each CTA replaces the original label in its own template's reserved area.
// Top, middle and bottom placements are intentionally different.
function pc_cover_extra_slots(): array {
    return [
        'ocean-pop'=>[868,86,1],
        'sunset-burst'=>[380,86,3],
        'midnight-tide'=>[1317,98,3],
        'lavender-scrapbook'=>[1175,90,3],
        'sunbeam-arch'=>[389,87,2],
        'comic-ticket'=>[880,90,1],
        'paper-spotlight'=>[1349,89,3],
        'groovy-ribbon'=>[1284,91,3],
    ];
}
function pc_cover_cta_svg(string $label,int $x,int $y,int $width,int $height): string {
    $font='/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
    $size=min(45,(int)floor($height*.48));
    while($size>20&&pc_cover_measure($label,$size,$font)>$width-104)$size--;
    $textWidth=(int)ceil(pc_cover_measure($label,$size,$font));
    $center=$x+$width/2;$textX=$center-24;
    $arrowX=$textX+$textWidth/2+30;
    $middle=$y+$height/2;
    $top=$middle-17;$bottom=$middle+17;
    return '<rect x="'.$x.'" y="'.$y.'" width="'.$width.'" height="'.$height.'" rx="'.(int)round($height*.35).'" fill="#E60023"/>'
        .'<text x="'.$textX.'" y="'.($middle+$size*.35).'" font-family="Inter, Liberation Sans, DejaVu Sans, sans-serif" font-size="'.$size.'" font-weight="500" text-anchor="middle" fill="#FFFFFF">'.pc_cover_xml($label).'</text>'
        .'<path d="M'.$arrowX.' '.$top.' V'.$bottom.' M'.($arrowX-13).' '.($bottom-13).' L'.$arrowX.' '.$bottom.' L'.($arrowX+13).' '.($bottom-13).'" fill="none" stroke="#FFFFFF" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>';
}
function pc_cover_sticker_svg(array $lines,array $palette,int $x,int $y,int $width,int $height,bool $compact): string {
    $cx=$x+$width/2;$cy=$y+$height/2;
    $svg='<g transform="rotate(-2 '.$cx.' '.$cy.')">'
        .'<rect x="'.($x+3).'" y="'.($y+5).'" width="'.$width.'" height="'.$height.'" rx="22" fill="'.$palette['DARK'].'" opacity=".27"/>'
        .'<rect x="'.$x.'" y="'.$y.'" width="'.$width.'" height="'.$height.'" rx="22" fill="'.$palette['BRIGHT'].'" stroke="'.$palette['DARK'].'" stroke-width="4"/>'
        .'<rect x="'.($x+7).'" y="'.($y+7).'" width="'.($width-14).'" height="'.($height-14).'" rx="16" fill="none" stroke="'.$palette['DARK'].'" stroke-width="1.5" stroke-dasharray="6 5"/>';
    $labels=$compact?$lines:[implode(' ',$lines)];
    $size=$compact?26:34;
    $font='/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
    while($size>18&&max(array_map(static fn($s)=>pc_cover_measure($s,$size,$font),$labels))>$width-30)$size--;
    foreach($labels as $i=>$label){
        $baseline=$cy+$size*.35+($compact?($i-.5)*$size*1.08:0);
        $svg.='<text x="'.$cx.'" y="'.$baseline.'" font-family="DejaVu Sans" font-size="'.$size.'" font-weight="700" text-anchor="middle" fill="'.$palette['DARK'].'">'.pc_cover_xml($label).'</text>';
    }
    return $svg.'</g>';
}
function pc_cover_extra_svg(string $svg,string $style,array $extras,array $palette,int $count): string {
    if(pc_cover_monochrome($style)||(empty($extras['cta'])&&empty($extras['sticker'])))return $svg;
    [$y,$height]=pc_cover_extra_slots()[$style];
    $both=!empty($extras['cta'])&&!empty($extras['sticker']);
    $markup='';
    if(!empty($extras['cta'])){
        $markup.=pc_cover_cta_svg(pc_cover_cta_label($extras['cta_text'],$count),$both?116:205,$y,$both?520:590,$height);
    }
    if(!empty($extras['sticker'])){
        $markup.=pc_cover_sticker_svg(pc_cover_sticker_lines($extras['sticker_text'],$count),$palette,$both?652:280,$y+4,$both?232:440,$height-8,$both);
    }
    $svg=preg_replace_callback('~<g id="pc-cover-cta">.*?</g>~s',static fn()=>'<g id="pc-cover-cta">'.$markup.'</g>',$svg,1,$replaced);
    if($replaced!==1||!is_string($svg))throw new DomainException('Cover enhancement slot is missing.');
    if(!empty($extras['cta'])){
        // Same red as the approved rounded download treatment.
        $svg=str_replace('</svg>','<rect x="8" y="8" width="984" height="1484" fill="none" stroke="#E60023" stroke-width="16"/></svg>',$svg);
    }
    return $svg;
}

// Generate a cover-only coloring example from an existing original drawing.
// Flood-fill enclosed regions of a reduced line-art mask; never color the
// outside paper or modify the stored B&W originals. No network or AI calls.
function pc_cover_colored_preview(string $bytes,array $palette): ?string {
    $source=@imagecreatefromstring($bytes);
    if(!$source)return null;
    $scale=min(1,420/imagesx($source),630/imagesy($source));
    $w=max(1,(int)round(imagesx($source)*$scale));$h=max(1,(int)round(imagesy($source)*$scale));
    $im=imagecreatetruecolor($w,$h);$mask=imagecreatetruecolor($w,$h);
    try{
        imagefill($im,0,0,0xffffff);imagecopyresampled($im,$source,0,0,0,0,$w,$h,imagesx($source),imagesy($source));
        for($y=0;$y<$h;$y++)for($x=0;$x<$w;$x++){
            $rgb=imagecolorat($im,$x,$y);
            $gray=(int)((($rgb>>16)&255)*.299+(($rgb>>8)&255)*.587+($rgb&255)*.114);
            imagesetpixel($mask,$x,$y,$gray<200?0:0xffffff);
        }
        // Mark all paper connected to any outer edge, including odd crops.
        $outside=0xeeeeee;
        for($x=0;$x<$w;$x++){
            if(imagecolorat($mask,$x,0)===0xffffff)imagefill($mask,$x,0,$outside);
            if(imagecolorat($mask,$x,$h-1)===0xffffff)imagefill($mask,$x,$h-1,$outside);
        }
        for($y=0;$y<$h;$y++){
            if(imagecolorat($mask,0,$y)===0xffffff)imagefill($mask,0,$y,$outside);
            if(imagecolorat($mask,$w-1,$y)===0xffffff)imagefill($mask,$w-1,$y,$outside);
        }
        $id=0;
        for($y=0;$y<$h;$y++)for($x=0;$x<$w;$x++){
            if(imagecolorat($mask,$x,$y)===0xffffff)imagefill($mask,$x,$y,++$id);
        }
        if(!$id)return null;
        $areas=[];
        for($y=0;$y<$h;$y++)for($x=0;$x<$w;$x++){
            $region=imagecolorat($mask,$x,$y);
            if($region>0&&$region<=$id)$areas[$region]=($areas[$region]??0)+1;
        }
        $total=$w*$h;
        $areas=array_filter($areas,static fn($area)=>$area>=max(25,$total*.0005)&&$area<=$total*.42);
        if(!$areas)return null;
        arsort($areas);
        // Color a few prominent areas and leave most of the illustration white.
        $limit=min(7,max(1,(int)ceil(count($areas)*.45)));
        $colors=[$palette['BG2'],$palette['BRIGHT'],$palette['BG'],$palette['ACCENT']];
        $selected=[];$covered=0;
        foreach($areas as $region=>$area){
            if(count($selected)>=$limit)break;
            if($selected&&$covered+$area>$total*.23)continue;
            $hex=ltrim($colors[count($selected)%count($colors)],'#');
            $raw=hexdec($hex);
            // Lift dark accents into printable pastel tones.
            $selected[$region]=array_map(static fn($v)=>(int)round($v*.8+51),[($raw>>16)&255,($raw>>8)&255,$raw&255]);
            $covered+=$area;
        }
        if(!$selected)return null;
        // If the drawing consists of essentially one enclosed area, use a
        // gentle left-to-right partial fill rather than coloring it entirely.
        $partial=count($areas)===1;
        $minX=$w;$maxX=0;
        if($partial)for($y=0;$y<$h;$y++)for($x=0;$x<$w;$x++){
            if(isset($selected[imagecolorat($mask,$x,$y)])){$minX=min($minX,$x);$maxX=max($maxX,$x);}
        }
        for($y=0;$y<$h;$y++)for($x=0;$x<$w;$x++){
            $region=imagecolorat($mask,$x,$y);
            if(!isset($selected[$region]))continue;
            $strength=$partial?max(0,min(1,($minX+($maxX-$minX)*.65-$x)/max(1,($maxX-$minX)*.18))):1;
            $rgb=imagecolorat($im,$x,$y);$c=$selected[$region];
            $r=(int)round((($rgb>>16)&255)*(1-$strength*(1-$c[0]/255)));
            $g=(int)round((($rgb>>8)&255)*(1-$strength*(1-$c[1]/255)));
            $b=(int)round(($rgb&255)*(1-$strength*(1-$c[2]/255)));
            imagesetpixel($im,$x,$y,($r<<16)|($g<<8)|$b);
        }
        ob_start();
        try{if(!imagejpeg($im,null,92))return null;$result=ob_get_contents();}
        finally{ob_end_clean();}
        return is_string($result)&&$result!==''?$result:null;
    }finally{imagedestroy($source);imagedestroy($im);imagedestroy($mask);}
}
