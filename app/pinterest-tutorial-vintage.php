<?php
declare(strict_types=1);

// Normalize the entire new graphite contact sheet to our pale neutral paper.
// Estimate the source paper from the outside edge and retain the original
// luminance detail, shading and grain. No API call or stored source is changed.
function ptv_neutralize_sheet($sheet): void {
    $w=imagesx($sheet);$h=imagesy($sheet);
    if($w<1||$h<1||$w*$h>4000000)throw new DomainException('Invalid drawing sheet dimensions.');
    if(!imageistruecolor($sheet)&&!imagepalettetotruecolor($sheet))throw new DomainException('Could not prepare drawing sheet.');
    $luma=static function(int $rgb): int {
        return (54*(($rgb>>16)&255)+183*(($rgb>>8)&255)+19*($rgb&255))>>8;
    };
    $samples=[];$dx=max(1,intdiv($w,45));$dy=max(1,intdiv($h,45));
    for($y=0;$y<$h;$y+=$dy)for($x=0;$x<$w;$x+=$dx)
        if($x<$w*.04||$x>$w*.96||$y<$h*.04||$y>$h*.96)$samples[]=$luma(imagecolorat($sheet,$x,$y));
    sort($samples);$paper=max(195,$samples[(int)floor((count($samples)-1)*.65)]??239);
    $lut=[];
    for($i=0;$i<=255;$i++){
        $t=$i/$paper;
        $r=min(255,(int)round(239*$t));$g=min(255,(int)round(234*$t));$b=min(255,(int)round(227*$t));
        $lut[$i]=($r<<16)|($g<<8)|$b;
    }
    for($y=0;$y<$h;$y++)for($x=0;$x<$w;$x++)imagesetpixel($sheet,$x,$y,$lut[$luma(imagecolorat($sheet,$x,$y))]);
}

// Local-only artwork processing. Convert graphite on pale paper to an ink mask
// so the final study blends into the cover instead of sitting inside a white rectangle.
function ptv_ink_image($source,string $ink): array {
    $w=imagesx($source);$h=imagesy($source);
    if($w<1||$h<1||$w*$h>4000000)throw new DomainException('Invalid illustration size.');
    $luma=static function(int $rgb): int {
        return (int)round(.2126*(($rgb>>16)&255)+.7152*(($rgb>>8)&255)+.0722*($rgb&255));
    };
    // Estimate the paper from the outer margin; the generation prompt reserves this space.
    $samples=[];
    $dx=max(1,intdiv($w,35));$dy=max(1,intdiv($h,35));
    for($y=0;$y<$h;$y+=$dy)for($x=0;$x<$w;$x+=$dx){
        if($x<$w*.07||$x>$w*.93||$y<$h*.07||$y>$h*.93)$samples[]=$luma(imagecolorat($source,$x,$y));
    }
    sort($samples);$paper=max(195,$samples[(int)floor((count($samples)-1)*.65)]??245);
    $white=max(190,$paper-5);$minX=$w;$minY=$h;$maxX=-1;$maxY=-1;
    for($y=0;$y<$h;$y++)for($x=0;$x<$w;$x++){
        if($luma(imagecolorat($source,$x,$y))<$white-17){$minX=min($minX,$x);$minY=min($minY,$y);$maxX=max($maxX,$x);$maxY=max($maxY,$y);}
    }
    if($maxX<0||$maxY<0){$minX=0;$minY=0;$maxX=$w-1;$maxY=$h-1;}
    $pad=max(5,(int)round(min($w,$h)*.025));
    $minX=max(0,$minX-$pad);$minY=max(0,$minY-$pad);$maxX=min($w-1,$maxX+$pad);$maxY=min($h-1,$maxY+$pad);
    $cw=$maxX-$minX+1;$ch=$maxY-$minY+1;$out=imagecreatetruecolor($cw,$ch);
    if(!$out)throw new DomainException('Could not prepare pencil illustration.');
    try {
        imagealphablending($out,false);imagesavealpha($out,true);
        $r=hexdec(substr($ink,1,2));$g=hexdec(substr($ink,3,2));$b=hexdec(substr($ink,5,2));
        $colors=[];for($i=0;$i<=127;$i++)$colors[$i]=imagecolorallocatealpha($out,$r,$g,$b,$i);
        for($y=0;$y<$ch;$y++)for($x=0;$x<$cw;$x++){
            $value=$luma(imagecolorat($source,$minX+$x,$minY+$y));
            $strength=max(0,min(1,($white-$value)/max(1,$white-22)));
            // Preserve soft graphite transitions, removing only the pale sheet.
            $alpha=(int)round(127*(1-pow($strength,.9)));
            imagesetpixel($out,$x,$y,$colors[$alpha]);
        }
        ob_start();try{if(!imagepng($out,null,6))throw new DomainException('Could not encode the pencil mask.');$bytes=ob_get_contents();}finally{ob_end_clean();}
        if(!is_string($bytes)||$bytes==='')throw new DomainException('Empty pencil mask.');
        return ['uri'=>'data:image/png;base64,'.base64_encode($bytes),'w'=>$cw,'h'=>$ch];
    }finally{imagedestroy($out);}
}
function ptv_ink_uri(string $path,string $ink): array {
    $img=imagecreatefromjpeg(pc_local_path($path));
    if(!$img)throw new DomainException('A pencil illustration could not be opened.');
    try{return ptv_ink_image($img,$ink);}finally{imagedestroy($img);}
}
function ptv_image(array $art,int $x,int $y,int $w,int $h): string {
    return '<image x="'.$x.'" y="'.$y.'" width="'.$w.'" height="'.$h.'" preserveAspectRatio="xMidYMid meet" xlink:href="'.$art['uri'].'"/>';
}
function ptv_samples(int $n,int $count,bool $includeFinal=false): array {
    $end=$includeFinal?$n-1:$n-2;$count=min($count,$end+1);
    if($count<2)return [0];
    $out=[];for($i=0;$i<$count;$i++)$out[]=(int)round($i*$end/($count-1));
    return array_values(array_unique($out));
}
function ptv_title(string $headline,string $ink,bool $italic,int $top=102,int $height=260,int $maxSize=100,int $maxTitleWidth=850): string {
    $font='/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold'.($italic?'Italic':'').'.ttf';
    if(!is_readable($font))$font='/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold.ttf';
    $words=preg_split('/\s+/u',trim($headline),-1,PREG_SPLIT_NO_EMPTY)?:[$headline];
    $count=count($words);$options=[[$headline]];
    for($i=1;$i<$count;$i++){
        $a=implode(' ',array_slice($words,0,$i));
        $options[]=[$a,implode(' ',array_slice($words,$i))];
        for($j=$i+1;$j<$count;$j++)$options[]=[$a,implode(' ',array_slice($words,$i,$j-$i)),implode(' ',array_slice($words,$j))];
    }
    $best=[];$bestSize=0;$bestScore=-INF;
    foreach($options as $lines){
        $lineCount=count($lines);$maxWidth=max(array_map(static fn($line)=>pc_cover_measure($line,80,$font),$lines));
        $size=(int)min($maxSize,floor(80*$maxTitleWidth/max(1,$maxWidth)),floor($height/($lineCount*1.15)));
        $size=max(12,$size);
        // Prefer two balanced lines where possible, with larger readable letters.
        $score=$size-($lineCount===1?8:($lineCount===3?4:0));
        if($score>$bestScore){$best=$lines;$bestSize=$size;$bestScore=$score;}
    }
    $step=(int)round($bestSize*1.15);
    $start=$top+(int)round(($height-count($best)*$step)/2+$bestSize*.9);
    $out='';foreach($best as $i=>$line)$out.='<text x="500" y="'.($start+$i*$step).'" text-anchor="middle" font-family="DejaVu Serif" font-size="'.$bestSize.'" font-weight="700" font-style="'.($italic?'italic':'normal').'" fill="'.$ink.'">'.pc_cover_xml($line).'</text>';
    return $out;
}
function ptv_paper(string $paper,string $ink,string $accent,string $design): string {
    $svg=ptv_preview_paper($paper);
    $svg.='<rect x="18" y="18" width="964" height="1464" rx="23" fill="none" stroke="'.$accent.'" stroke-width="2" opacity=".63"/>';
    $svg.='<path d="M34 70 Q25 34 70 34 H930 Q975 34 966 70 V1430 Q975 1466 930 1466 H70 Q25 1466 34 1430Z" fill="none" stroke="'.$ink.'" opacity=".11" stroke-width="10"/>';
    // Keep it very subtle: printed paper texture, not visual noise over the drawing.
    for($i=0;$i<1600;$i++){
        $x=24+($i*1973%952);$y=24+($i*3449%1452);$r=.45+($i%5)*.19;
        $svg.='<circle cx="'.$x.'" cy="'.$y.'" r="'.$r.'" fill="'.$accent.'" opacity=".12"/>';
    }
    if($design==='anatomy-horizontal'||$design==='anatomy-vertical')$svg.='<rect x="31" y="31" width="938" height="1438" rx="12" stroke="'.$accent.'" stroke-width="2" fill="none" opacity=".58"/>';
    return $svg;
}
function ptv_sprig(int $x,int $y,int $rotate,string $accent,float $scale=1): string {
    $s='<g transform="translate('.$x.' '.$y.') rotate('.$rotate.') scale('.$scale.')" stroke="'.$accent.'" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M0 96 Q40 58 60 0"/>';
    foreach([[9,82,-37],[24,66,37],[35,49,-32],[46,29,31],[54,12,-20]] as [$lx,$ly,$angle]){
        $s.='<path transform="translate('.$lx.' '.$ly.') rotate('.$angle.')" d="M0 0 Q-24 -6 -16 -34 Q9 -27 0 0Z"/>';
    }
    return $s.'</g>';
}
function ptv_rule(int $y,string $accent): string {
    return '<path d="M112 '.$y.' Q500 '.($y+7).' 888 '.$y.'" fill="none" stroke="'.$accent.'" stroke-width="3" opacity=".75"/>';
}
function ptv_grid(array $art,array $indices,int $x,int $y,int $w,int $h,string $accent,bool $tape=true): string {
    $cols=2;$rows=(int)ceil(count($indices)/$cols);$pad=15;$cw=($w-2*$pad)/$cols;$ch=($h-2*$pad)/$rows;
    $svg='<rect x="'.($x+8).'" y="'.($y+10).'" width="'.$w.'" height="'.$h.'" rx="5" fill="#5c554d" opacity=".12"/><rect x="'.$x.'" y="'.$y.'" width="'.$w.'" height="'.$h.'" rx="5" fill="#f4f0e9" stroke="'.$accent.'" stroke-opacity=".5" stroke-width="2"/>'.ptv_sheet_paper($x,$y,$w,$h,$accent);
    if($tape)$svg.='<path d="M'.($x+$w*.32).' '.($y-10).' l'.($w*.38).' -13 3 34 -'.($w*.38).' 13Z" fill="'.$accent.'" opacity=".55"/>';
    foreach($indices as $i=>$idx){
        $left=(int)round($x+$pad+($i%$cols)*$cw);$top=(int)round($y+$pad+intdiv($i,$cols)*$ch);
        $svg.=ptv_image($art[$idx],$left+8,$top+8,(int)$cw-16,(int)$ch-16);
    }
    $svg.='<path d="M'.($x+$w/2).' '.($y+$pad).' V'.($y+$h-$pad).'" stroke="'.$accent.'" stroke-width="1.4" opacity=".48"/>';
    for($i=1;$i<$rows;$i++)$svg.='<path d="M'.($x+$pad).' '.($y+$pad+$i*$ch).' H'.($x+$w-$pad).'" stroke="'.$accent.'" stroke-width="1.4" opacity=".48"/>';
    return $svg;
}
function ptv_cta(array $s,string $ink,string $accent): string {
    $svg='';
    if($s['cta']??false){
        $label=match($s['cta_text']??'tutorial'){'learn'=>'Learn to draw','guide'=>'See the full guide',default=>'View Full Tutorial'};
        $svg.='<rect x="93" y="1301" width="814" height="106" rx="53" fill="#e60023"/><text x="465" y="1368" text-anchor="middle" font-family="DejaVu Sans" font-weight="700" font-size="48" fill="#ffffff">'.pc_cover_xml($label).'</text>'.pt_arrow(770,1354,839,1354,'#ffffff');
    }else $svg.=ptv_rule(1355,$accent);
    $svg.='<text x="500" y="1455" text-anchor="middle" font-family="DejaVu Serif" font-size="25" letter-spacing="4" fill="'.$ink.'">SOPHIAARTHOUSE.COM</text>';
    if($s['border']??false)$svg.='<rect x="6" y="6" width="988" height="1488" rx="23" stroke="#e60023" stroke-width="12" fill="none"/>';
    return $svg;
}
function ptv_cover_svg(array $job,string $design,string $paper,string $ink,string $accent,?callable $loader=null): string {
    $steps=$job['artwork']['steps'];$n=count($steps);$last=$n-1;
    if($n<4)throw new DomainException('At least four drawing panels are needed.');
    if($design==='vintage-preview')return ptv_preview_cover_svg($job,$paper,$ink,$accent,$loader);
    $samples=ptv_samples($n,$design==='vintage-animal'?6:($design==='anatomy-collage'?4:3),$design==='vintage-animal');
    $loader=$loader??'ptv_ink_uri';
    $art=[];foreach(array_unique(array_merge($samples,[$last])) as $idx)$art[$idx]=$loader($steps[$idx]['path'],$ink);
    $svg='<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="1000" height="1500" viewBox="0 0 1000 1500">'.ptv_paper($paper,$ink,$accent,$design);
    $svg.='<text x="500" y="83" font-family="DejaVu Serif" font-size="25" font-style="italic" text-anchor="middle" fill="'.$ink.'">Sophia Art House</text>';
    if($design==='anatomy-collage'){
        // Irregular torn-paper title strip; the content, not the template, supplies the typography.
        $svg.='<path d="M48 112 L94 99 148 109 205 101 263 109 338 99 401 111 469 99 530 109 600 101 675 111 742 99 802 106 865 99 953 113 L945 345 895 359 831 346 769 357 700 346 636 359 572 348 510 359 446 349 381 358 317 348 255 356 193 347 128 358 51 347Z" fill="#f4f0e9" fill-opacity=".48" stroke="'.$accent.'" stroke-opacity=".38" stroke-width="3"/>';
        $svg.=ptv_title($job['plan']['headline'],$ink,true,110,239);
        $svg.=ptv_grid($art,$samples,55,405,460,585,$accent);
        $svg.=ptv_sprig(866,388,26,$accent,1.35);
        $svg.=ptv_image($art[$last],245,615,705,666);
    }elseif($design==='anatomy-horizontal'){
        $svg.=ptv_title($job['plan']['headline'],$ink,false);
        $svg.=ptv_rule(367,$accent).ptv_sprig(474,346,57,$accent,.6);
        $svg.=ptv_image($art[$last],66,392,868,564);
        $svg.=ptv_rule(976,$accent);
        foreach($samples as $i=>$idx)$svg.=ptv_image($art[$idx],56+$i*306,1010,276,259);
        $svg.=pt_arrow(318,1139,356,1139,$accent).pt_arrow(624,1139,662,1139,$accent);
    }elseif($design==='anatomy-vertical'){
        $svg.=ptv_title($job['plan']['headline'],$ink,true).ptv_rule(369,$accent);
        $svg.='<path d="M331 425 V1255" stroke="'.$accent.'" stroke-width="1.5" opacity=".55"/>';
        foreach($samples as $i=>$idx){
            $svg.=ptv_image($art[$idx],49,420+$i*280,266,252);
            if($i<count($samples)-1)$svg.='<path d="M82 '.(684+$i*280).' H292" stroke="'.$accent.'" opacity=".38" fill="none"/>';
        }
        $svg.=ptv_image($art[$last],352,398,602,875).ptv_sprig(914,371,85,$accent,.64);
    }else{
        $svg.=ptv_title($job['plan']['headline'],$ink,true,100,205);
        $stepLabel='in '.$n.(in_array($job['settings']['style']??'pencil',['pencil','simple'],true)?' Easy Steps':' Steps');
        $svg.='<text x="500" y="350" text-anchor="middle" font-family="DejaVu Serif" font-style="italic" font-size="49" font-weight="700" fill="'.$ink.'">'.pc_cover_xml($stepLabel).'</text>'.ptv_rule(369,$accent);
        $svg.=ptv_sprig(53,285,-21,$accent,.78).ptv_sprig(904,367,47,$accent,.84);
        $svg.=ptv_grid($art,$samples,55,465,465,690,$accent);
        $svg.=ptv_image($art[$last],459,401,496,879);
        $svg.=ptv_sprig(917,1269,115,$accent,.66);
    }
    return $svg.ptv_cta($job['settings'],$ink,$accent).'</svg>';
}

// The preview template shows a fixed two-by-two selection of real tutorial
// stages while advertising the actual count, never a hard-coded number.
function ptv_paper_texture_uri(): string {
    static $uri=null;
    if($uri!==null)return $uri;
    $path=dirname(__DIR__).'/dist/assets/tutorial-vintage-paper.jpg';
    $bytes=@file_get_contents($path);
    if(!is_string($bytes)||$bytes==='')throw new DomainException('The vintage paper texture is missing. Update the project files.');
    return $uri='data:image/jpeg;base64,'.base64_encode($bytes);
}
function ptv_paper_texture(int $x,int $y,int $w,int $h,float $opacity=.88): string {
    // One embedded image definition per SVG keeps repeated paper panels lightweight.
    return '<use xlink:href="#pt-paper-texture" transform="translate('.$x.' '.$y.') scale('.($w/1000).' '.($h/1500).')" opacity="'.$opacity.'"/>';
}
function ptv_preview_paper(string $paper): string {
    return '<defs><image id="pt-paper-texture" width="1000" height="1500" preserveAspectRatio="none" xlink:href="'.ptv_paper_texture_uri().'"/></defs>'
        .'<rect width="1000" height="1500" fill="'.$paper.'"/>'.ptv_paper_texture(0,0,1000,1500);
}
function ptv_sheet_paper(int $x,int $y,int $w,int $h,string $accent='#aaa196'): string {
    return '<rect x="'.$x.'" y="'.$y.'" width="'.$w.'" height="'.$h.'" fill="#f3efe8"/>'
        .ptv_paper_texture($x,$y,$w,$h,.76)
        .'<rect x="'.$x.'" y="'.$y.'" width="'.$w.'" height="'.$h.'" fill="none" stroke="'.$accent.'" stroke-opacity=".7" stroke-width="2"/>';
}
function ptv_preview_torn_path(): string {
    $outline='M35 846';
    // Small, deterministic irregularities in the torn edges, without affecting text.
    for($x=48;$x<966;$x+=13)$outline.=' L'.$x.' '.(835+(($x*37)%14)+(($x*19)%7));
    $outline.=' L967 851';
    for($y=870;$y<1476;$y+=15)$outline.=' L'.(963-(($y*17)%11)).' '.$y;
    $outline.=' L960 1482';
    for($x=946;$x>34;$x-=13)$outline.=' L'.$x.' '.(1479-(($x*31)%14));
    $outline.=' L31 1473';
    for($y=1458;$y>846;$y-=15)$outline.=' L'.(32+(($y*17)%11)).' '.$y;
    return $outline.' Z';
}
function ptv_preview_botanical(int $x,int $y,int $rotate,string $ink,string $accent): string {
    $svg='<g transform="translate('.$x.' '.$y.') rotate('.$rotate.')" stroke="'.$ink.'" stroke-width="1.5" stroke-opacity=".76" fill="none"><path d="M9 263 Q24 196 58 128 Q81 72 85 0 M45 158 Q13 121 0 69 M61 122 Q103 96 113 52"/>';
    foreach([[17,229,-48],[30,196,44],[45,164,-48],[58,132,45],[71,98,-35],[80,63,35],[85,29,-22],[19,111,-49],[100,78,39]] as [$lx,$ly,$angle]){
        $svg.='<g transform="translate('.$lx.' '.$ly.') rotate('.$angle.')"><path d="M0 0 Q-28 -12 -11 -44 Q20 -35 0 0Z" fill="'.$accent.'" fill-opacity=".25"/><path d="M0 0 Q-2 -16 -11 -44 M-4 -14 L-16 -28 M-7 -25 L4 -32" stroke-width="1"/></g>';
    }
    return $svg.'</g>';
}
function ptv_preview_cover_svg(array $job,string $paper,string $ink,string $accent,?callable $loader=null): string {
    $steps=$job['artwork']['steps'];$count=count($steps);
    if($count<4)throw new DomainException('At least four drawing panels are needed.');
    $loader=$loader??'ptv_ink_uri';
    $sample=ptv_samples($count,4,true);
    $svg='<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="1000" height="1500" viewBox="0 0 1000 1500">'.ptv_preview_paper($paper);
    // Four wide, identically sized windows; use ink masks, not white image cards.
    foreach($sample as $i=>$idx){
        $x=28+($i%2)*478;$y=45+intdiv($i,2)*387;
        $svg.='<rect x="'.$x.'" y="'.$y.'" width="466" height="377" stroke="'.$ink.'" stroke-opacity=".77" stroke-width="2.5" fill="none"/>';
        $svg.=ptv_image($loader($steps[$idx]['path'],$ink),$x+14,$y+12,438,353);
    }
    $outline=ptv_preview_torn_path();
    $svg.='<path d="'.$outline.'" transform="translate(0 5)" fill="#61574d" opacity=".14"/><path d="'.$outline.'" fill="#f4f0e9" fill-opacity=".56" stroke="#faf8f3" stroke-opacity=".8" stroke-width="2"/>';
    $svg.=ptv_preview_botanical(12,875,-9,$ink,$accent).ptv_preview_botanical(985,1280,171,$ink,$accent);
    // Make the subject headline the largest element and keep the promise beneath it.
    $svg.=ptv_title($job['plan']['headline'],$ink,true,865,264,126,850);
    $svg.='<path d="M300 1154 H446 M554 1154 H700" stroke="'.$ink.'" stroke-width="2.5" fill="none" opacity=".72"/>';
    $label=$count.(in_array($job['settings']['style']??'pencil',['pencil','simple'],true)?' Easy Steps':' Steps');
    $svg.='<text x="500" y="1245" text-anchor="middle" font-family="DejaVu Serif" font-size="75" font-weight="700" fill="'.$ink.'">'.pc_cover_xml($label).'</text>';
    return $svg.ptv_preview_footer($job['settings'],$ink,$accent).'</svg>';
}
function ptv_preview_footer(array $settings,string $ink,string $accent): string {
    $svg='';
    if($settings['cta']??false){
        $label=match($settings['cta_text']??'tutorial'){'learn'=>'Learn to draw','guide'=>'See the full guide',default=>'View Full Tutorial'};
        $svg='<rect x="162" y="1294" width="676" height="103" rx="52" fill="#e60023"/><text x="477" y="1361" text-anchor="middle" font-family="DejaVu Sans" font-weight="700" font-size="42" fill="#ffffff">'.pc_cover_xml($label).'</text>'.pt_arrow(746,1346,789,1346,'#ffffff');
    }else{
        $svg='<path d="M345 1340 Q500 1346 655 1340" fill="none" stroke="'.$accent.'" opacity=".7" stroke-width="2"/>';
    }
    $svg.='<text x="500" y="1451" text-anchor="middle" font-family="DejaVu Serif" font-size="27" letter-spacing="3" fill="'.$ink.'">SOPHIAARTHOUSE.COM</text>';
    if($settings['border']??false)$svg.='<rect x="6" y="6" width="988" height="1488" rx="23" stroke="#e60023" stroke-width="12" fill="none"/>';
    return $svg;
}
