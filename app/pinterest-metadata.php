<?php
declare(strict_types=1);

// Build share metadata from existing editorial copy, without an API call or a database write.
function pinmeta_text(mixed $value): string {
    if(!is_string($value))return '';
    $value=preg_replace('/\[([^\]]+)\]\([^)]*\)/u','$1',$value)??$value;
    return trim(preg_replace('/\s+/u',' ',strip_tags(str_replace('**','',$value)))??'');
}
function pinmeta_limit(string $value,int $max): string {
    if(mb_strlen($value,'UTF-8')<=$max)return $value;
    $cut=mb_substr($value,0,$max-1,'UTF-8');
    $space=mb_strrpos($cut,' ',0,'UTF-8');
    if($space!==false&&$space>$max*.65)$cut=mb_substr($cut,0,$space,'UTF-8');
    return rtrim($cut," ,;:-").'…';
}
function pinmeta_base_title(array $post): string {
    $title=pinmeta_text($post['title']??$post['seo_title']??'Sophia Art House');
    $parts=preg_split('/\s*[|:]\s*/u',$title,2);
    return trim($parts[0]??$title)?:$title;
}
function pinmeta_kind(array $post): string {
    $text=mb_strtolower(pinmeta_text(($post['title']??'').' '.($post['excerpt']??'')),'UTF-8');
    if(preg_match('/\b(?:coloring|colouring)\b/u',$text))return 'coloring';
    if(preg_match('/\b(?:draw|drawing|sketch|sketching|shading|anatomy|pencil)\b/u',$text))return 'drawing';
    return 'art';
}
function pinmeta_tag(string $phrase): string {
    $ascii=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$phrase)?:$phrase;
    $words=preg_split('/[^a-z0-9]+/i',$ascii,-1,PREG_SPLIT_NO_EMPTY)?:[];
    if(!$words)return '';
    $tag=implode('',array_map(static fn($word)=>ucfirst(strtolower($word)),$words));
    if(strlen($tag)<3||strlen($tag)>48)return '';
    return '#'.$tag;
}
function pinmeta_tags(array $post,string $label,string $existing=''): array {
    $kind=pinmeta_kind($post);
    $base=pinmeta_base_title($post);$specific=preg_replace('/^\s*\d+\s+(?:free\s+)?/i','',$base)??$base;
    $topic=preg_replace('/^how to (?:draw|sketch|shade|paint)\s+(?:a |an |the )?/i','',$specific)??$specific;
    $topic=preg_replace('/\b(?:step.by.step|tutorial|guide|for beginners|for kids|to print|free printable)\b.*$/i','',$topic)??$topic;
    preg_match_all('/(?<![\pL\pN])#[\pL\pN_]{2,48}/u',$existing,$matches);
    $tags=[];$seen=[];
    $add=static function(string $tag)use(&$tags,&$seen):void{
        if($tag==='')return;
        $key=mb_strtolower($tag,'UTF-8');
        if(count($tags)<4&&!isset($seen[$key])){$seen[$key]=true;$tags[]=$tag;}
    };
    foreach($matches[0]??[] as $tag)$add($tag);
    $add(pinmeta_tag($specific));$add(pinmeta_tag($topic));
    $context=mb_strtolower($base.' '.$label.' '.pinmeta_text($post['excerpt']??''),'UTF-8');
    if($kind==='drawing'){
        if(preg_match('/\b(?:anime|manga)\b/',$context))$add('#AnimeDrawing');
        if(preg_match('/\b(?:anatomy|body|figure|muscles|proportions)\b/',$context))$add('#FigureDrawing');
        if(preg_match('/\b(?:shade|shading|shadow|lighting)\b/',$context))$add('#PencilShading');
        if(preg_match('/\b(?:pencil|graphite|sketch)\b/',$context))$add('#PencilDrawing');
        $add('#DrawingTutorial');$add('#DrawingIdeas');
    }elseif($kind==='coloring'){
        $add('#ColoringPages');
        if(preg_match('/\b(?:print|printable|printing)\b/',$context))$add('#PrintableColoringPages');
        if(preg_match('/\bfree\b/',$context))$add('#FreePrintables');
        $add('#ColoringIdeas');
    }else{
        if(str_contains($context,'botanical'))$add('#BotanicalArt');
        if(preg_match('/\b(?:wall art|interior|decor)\b/',$context))$add('#WallArt');
        $add('#ArtInspiration');$add('#ArtIdeas');
    }
    return $tags;
}
function pinmeta_useful_heading(string $heading): bool {
    return $heading!==''&&!preg_match('/^(?:step.by.step drawing guide|how to draw.+step by step|complete drawing reference|save this tutorial for later|free printable coloring pages|printing and coloring tips|pinterest covers)$/i',$heading);
}
// Support the common editor layouts: paragraph before an image, or after it (as in our drawing tutorials).
function pinmeta_inline_details(string $body): array {
    $lines=preg_split('/\r\n|\r|\n/',$body)?:[];$details=[];$heading='';$before='';
    foreach($lines as $i=>$line){
        $line=trim($line);
        if(preg_match('/^#{2,3}\s+(.+)$/',$line,$m)){$heading=pinmeta_text($m[1]);$before='';continue;}
        if($img=blog_inline_image($line)){
            $after='';
            for($j=$i+1;$j<count($lines);$j++){
                $next=trim($lines[$j]);
                if($next==='')continue;
                if(preg_match('/^#{2,3}\s+/',$next)||blog_inline_image($next))break;
                if(!preg_match('/^[-*]\s+/',$next))$after=pinmeta_text($next);
                break;
            }
            $details[$img['path']]=['alt'=>$img['alt'],'heading'=>$heading,'paragraph'=>$after?:$before];
            $before='';
        }elseif($line!==''&&!preg_match('/^[-*]\s+/',$line))$before=pinmeta_text($line);
    }
    return $details;
}
function pinmeta_format(array $post,array $details=[],array $preferred=[]): array {
    $kind=pinmeta_kind($post);$base=pinmeta_base_title($post);
    $alt=pinmeta_text($details['alt']??'');$heading=pinmeta_text($details['heading']??'');
    $paragraph=pinmeta_text($details['paragraph']??'');
    $customTitle=pinmeta_text($preferred['title']??'');
    $label=pinmeta_useful_heading($heading)?$heading:$alt;
    // The headline stays readable and the individual subject remains visible.
    $title=$customTitle?:$base;
    if(!$customTitle&&$label!==''&&mb_stripos($title,$label,0,'UTF-8')===false){
        $title=pinmeta_limit($title,60).' — '.pinmeta_limit($label,36);
    }
    if(!preg_match('/^(?:✏️?|📌|🎨|🖍️?)/u',$title))$title=($kind==='drawing'?'✏️ ':($kind==='coloring'?'🎨 ':'📌 ')).$title;
    $title=pinmeta_limit($title,100);
    $preferredDescription=pinmeta_text($preferred['description']??'');
    $excerpt=pinmeta_text($post['excerpt']??$post['seo_description']??'');
    $parts=[];
    foreach($preferredDescription!==''?[$preferredDescription]:[$alt,$paragraph?:$excerpt] as $value){
        $value=trim(preg_replace('/(?<![\pL\pN])#[\pL\pN_]{2,48}/u','',$value)??'');
        if($value!==''&&!in_array($value,$parts,true))$parts[]=$value;
    }
    $body=implode(' ',array_map(static fn($part)=>preg_match('/[.!?…]$/u',$part)?$part:rtrim($part," ,;:").'.',$parts));
    $body=preg_replace('/\s+([.!?,])/u','$1',$body)??$body;
    if($body==='')$body=$base.'.';
    elseif($preferredDescription===''&&$base!==''&&mb_stripos($body,$base,0,'UTF-8')===false)$body=$base.': '.$body;
    $cta=match($kind){
        'drawing'=>'📌 Visit the full drawing guide and save this idea for your next sketch.',
        'coloring'=>'📌 Visit the article for the full set and save this idea for later.',
        default=>'📌 Explore the article and save this idea for later.'
    };
    // Existing generated descriptions may already contain a useful invitation; avoid repeating it.
    if(preg_match('/\b(?:visit|read|explore|see|view|open|discover|follow)\b.{0,40}\b(?:article|guide|tutorial|collection|website|set)\b/i',$body))$cta='';
    $tags=implode(' ',pinmeta_tags($post,$label,$preferredDescription));
    $tail=trim($cta.($tags!==''?"\n".$tags:''));
    $budget=500-mb_strlen($tail,'UTF-8')-($tail!==''?2:0);
    $description=pinmeta_limit($body,max(80,$budget)).($tail!==''?"\n\n".$tail:'');
    return ['title'=>$title,'description'=>pinmeta_limit($description,500)];
}
function pinmeta_destination(string $url,string $campaign,string $id): string {
    return $url.(str_contains($url,'?')?'&':'?').http_build_query(['utm_source'=>'pinterest','utm_medium'=>'organic','utm_campaign'=>$campaign,'utm_content'=>$id],'','&',PHP_QUERY_RFC3986);
}
function pinmeta_share_url(string $destination,string $media,array $pin): string {
    return 'https://www.pinterest.com/pin/create/button/?'.http_build_query(['url'=>$destination,'media'=>$media,'title'=>$pin['title'],'description'=>$pin['description']],'','&',PHP_QUERY_RFC3986);
}
function pinmeta_admin_actions(array $pin,string $share,bool $includeSave=true): string {
    // Only output for administrators (caller checks access). Copy buttons are a fallback
    // because Pinterest's Save Add-On documents description, not guaranteed title prefilling.
    return '<div class="sa-pin-actions" data-pin-actions'.(!$includeSave?' data-pin-compact':'').'>'
        .($includeSave?'<a class="sa-pin-save" href="'.e($share).'" target="_blank" rel="noopener noreferrer">Save on Pinterest</a>':'')
        .'<button type="button" data-pin-copy="'.e($pin['title']).'">Copy title</button>'
        .'<button type="button" data-pin-copy="'.e($pin['description']).'">Copy description</button>'
        .'<details><summary>Pin details</summary><strong>'.e($pin['title']).'</strong><p>'.nl2br(e($pin['description']),false).'</p></details>'
        .'<span data-pin-copy-status role="status" aria-live="polite"></span></div>';
}
