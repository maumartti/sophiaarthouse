<?php
declare(strict_types=1);

// Add a compact, readable footer outside the full original illustration.
const PC_ONLINE_FOOTER_VERSION=1;
const PC_ONLINE_FOOTER_TEXT='Color online at SophiaArtHouse.com';

function pc_girly_travel(array $job): bool {
    $topic=$job['settings']['topic']??'';
    return is_string($topic)&&preg_match('/\b(?:girly|girls?)\b/i',$topic)&&preg_match('/\btravel\b/i',$topic);
}

function pc_online_footer_image(GdImage $source,bool $cover=false): GdImage {
    $w=imagesx($source);$h=imagesy($source);
    if($w<300||$h<300)throw new DomainException('Coloring artwork is too small for the online-coloring footer.');
    $font='/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
    if(!is_readable($font))throw new DomainException('Install fonts-dejavu-core to add the online-coloring footer.');
    $band=max(48,(int)round($h*.053));
    $out=imagecreatetruecolor($w,$h);
    $white=imagecolorallocate($out,255,255,255);
    imagefill($out,0,0,$white);
    // Keep the entire original drawing, proportions and existing artistic margins.
    $artH=$h-$band;$artW=(int)round($w*$artH/$h);
    if($cover){
        // Covers remain full-width and at the Pinterest 2:3 ratio.
        imagecopyresampled($out,$source,0,0,0,0,$w,$artH,$w,$h);
    }else{
        imagecopyresampled($out,$source,intdiv($w-$artW,2),0,0,0,$artW,$artH,$w,$h);
    }
    $paper=imagecolorallocate($out,255,249,252);
    $rule=imagecolorallocate($out,237,218,226);
    $ink=imagecolorallocate($out,74,37,66);
    imagefilledrectangle($out,0,$artH,$w-1,$h-1,$cover?$paper:$white);
    imageline($out,0,$artH,$w-1,$artH,$rule);
    $size=max(12,(int)round($w*.027));
    $diameter=max(22,(int)round($band*.57));
    $gap=max(10,(int)round($diameter*.35));
    do {
        $box=imagettfbbox($size,0,$font,PC_ONLINE_FOOTER_TEXT);
        if(!$box){imagedestroy($out);throw new DomainException('Unable to measure the footer text.');}
        $textWidth=max($box[0],$box[2],$box[4],$box[6])-min($box[0],$box[2],$box[4],$box[6]);
        if($textWidth+$diameter+$gap<=$w*.91||$size<=10)break;
        $size--;
    }while(true);
    $left=(int)round(($w-$textWidth-$diameter-$gap)/2);
    $cy=$artH+intdiv($band,2);$cx=$left+intdiv($diameter,2);
    $colors=[[239,64,126],[255,148,64],[248,204,57],[84,185,132],[50,162,222],[145,91,207]];
    foreach($colors as $i=>$rgb){
        $color=imagecolorallocate($out,...$rgb);
        imagefilledarc($out,$cx,$cy,$diameter,$diameter,$i*60,($i+1)*60,$color,IMG_ARC_PIE);
    }
    imagefilledellipse($out,$cx,$cy,max(5,(int)round($diameter*.23)),max(5,(int)round($diameter*.23)),$white);
    $textX=$left+$diameter+$gap-min($box[0],$box[6]);
    $baseline=$cy-(int)round((min($box[5],$box[7])+max($box[1],$box[3]))/2);
    if(!imagettftext($out,$size,0,$textX,$baseline,$ink,$font,PC_ONLINE_FOOTER_TEXT)){
        imagedestroy($out);throw new DomainException('Unable to draw the online-coloring footer.');
    }
    return $out;
}

// Original legacy files are copied outside the public web root, allowing safe
// retries without adding a second footer if a prior operation was interrupted.
function pc_online_footer_existing(string $path,bool $cover=false): void {
    $file=pc_local_path($path);
    if(!is_file($file)||!is_readable($file))throw new DomainException('A coloring image is missing.');
    $private='/var/lib/sophiaarthouse/pinterest-ai/online-footer-originals';
    if(!is_dir($private)&&!mkdir($private,0750,true)&&!is_dir($private))throw new DomainException('Cannot create private original-image storage.');
    $backup=$private.'/'.basename($file);
    if(!is_file($backup)){
        $bytes=file_get_contents($file);
        if(!is_string($bytes)||$bytes==='')throw new DomainException('Could not read the original artwork.');
        pinterest_ai_atomic_write($private,basename($backup),$bytes,0640);
    }
    $original=@imagecreatefromjpeg($backup);
    if(!$original)throw new DomainException('Could not decode the original artwork.');
    try {
        $branded=pc_online_footer_image($original,$cover);
        try{
            ob_start();
            try{if(!imagejpeg($branded,null,96))throw new DomainException('Could not encode the branded artwork.');$bytes=ob_get_contents();}
            finally{ob_end_clean();}
            if(!is_string($bytes)||$bytes==='')throw new DomainException('Could not encode the branded artwork.');
            pinterest_ai_atomic_write(dirname($file),basename($file),$bytes,0644);
        }finally{imagedestroy($branded);}
    }finally{imagedestroy($original);}
}
