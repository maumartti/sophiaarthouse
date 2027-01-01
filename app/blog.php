<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

function blog_slug(string $value): string {
    $value=mb_strtolower(trim($value),'UTF-8');
    $value=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$value)?:$value;
    $value=strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',$value),'-'));
    if ($value===''||strlen($value)>180) throw new DomainException('Enter a valid URL slug (up to 180 characters).');
    return $value;
}
// Explicitly invoked by CLI setup/publishing, never by a public GET request.
function freebies_category_id(): int {
    q("INSERT INTO blog_categories(slug,name) VALUES ('freebies','Freebies') ON DUPLICATE KEY UPDATE slug=slug");
    return (int)q("SELECT id FROM blog_categories WHERE slug='freebies'")->fetchColumn();
}
function cover_url(?string $url): string {
    if ($url && preg_match('~^/(?:assets/[a-zA-Z0-9_./-]+\.(?:webp|png|jpe?g)|uploads/blog/[a-f0-9]{32}\.(?:webp|png|jpg))$~D',$url) && !str_contains($url,'..')) return $url;
    return '/assets/botanical-hero.webp';
}
function store_cover(array $file): ?string {
    if (($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return null;
    if (($file['error']??1)!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size']>5*1024*1024) throw new DomainException('Upload a valid image up to 5 MB.');
    $img=@getimagesize($file['tmp_name']);
    $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!$img || !isset($allowed[$mime]) || ($img['mime']??'')!==$mime || $img[0]>7000 || $img[1]>7000) throw new DomainException('Only JPEG, PNG and WebP images up to 7000 pixels per side.');
    $dir=config()['public_upload_dir'];
    if (!is_dir($dir)||!is_writable($dir)) throw new DomainException('Upload folder is not writable. Ask the server administrator.');
    $name=bin2hex(random_bytes(16)).'.'.$allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'],$dir.'/'.$name)) throw new DomainException('Could not save image.');
    chmod($dir.'/'.$name,0644);
    return '/uploads/blog/'.$name;
}
function published_posts(string $lang,int $page=1,int $per=12): array {
    $offset=max(0,($page-1)*$per); $per=max(1,min(30,$per));
    return q("SELECT p.*,c.name AS category_name FROM blog_posts p LEFT JOIN blog_categories c ON c.id=p.category_id
      WHERE p.locale=? AND p.status='published' AND p.published_at<=UTC_TIMESTAMP() ORDER BY p.published_at DESC,p.id DESC LIMIT {$per} OFFSET {$offset}",[$lang])->fetchAll();
}
function cards(array $posts): string {
    $html='';
    foreach($posts as $p) $html.='<a class="journal-card" href="'.e(post_url($p)).'"><img src="'.e(cover_url($p['cover_image'])).'" alt="'.e($p['cover_alt']?:$p['title']).'" width="512" height="512" loading="lazy"><h2>'.e($p['title']).'</h2><p>'.e($p['excerpt']).'</p></a>';
    return $html;
}
// Only standalone images from the site's permitted static or blog-upload paths.
function blog_inline_image(string $line): ?array {
    if (!preg_match('~^!\[([^\]\r\n]+)\]\((/[^)\r\n]+)\)(?:\s+\{download\})?$~D',trim($line),$m)) return null;
    if (trim($m[1])==='' || cover_url($m[2])!==$m[2]) return null;
    // The default cover is also a valid path; the validator rejects unknown paths.
    return ['alt'=>trim($m[1]),'path'=>$m[2],'download'=>str_ends_with(trim($line),' {download}')];
}
function blog_content_images(string $body): array {
    $images=[];
    foreach(preg_split('/\r\n|\r|\n/',$body) as $line) {
        $img=blog_inline_image($line);
        if ($img) $images[$img['path']]=$img;
    }
    return $images;
}
// Pinterest 2 articles include an explicitly named complete reference section.
// Select that real image rather than guessing from the last illustration or a pin collage.
function blog_tutorial_reference(string $body,string $coverPath): ?array {
    $inReference=false;
    foreach(preg_split('/\r\n|\r|\n/',$body) as $line){
        $line=trim($line);
        if(preg_match('/^#{2,3}\s+(.+)$/u',$line,$heading)){
            $inReference=mb_strtolower(trim($heading[1]),'UTF-8')==='complete drawing reference';
            continue;
        }
        if(!$inReference)continue;
        $image=blog_inline_image($line);
        if($image!==null&&!$image['download']&&$image['path']!==$coverPath)return $image;
    }
    return null;
}
function blog_tutorial_hero_image(string $path,string $alt,bool $primary): string {
    $size=@getimagesize(dirname(__DIR__).'/dist'.$path);
    $dimensions=$size?' width="'.(int)$size[0].'" height="'.(int)$size[1].'"':'';
    return '<img src="'.e($path).'" alt="'.e($alt).'"'.$dimensions.' decoding="async"'.($primary?' fetchpriority="high"':'').' loading="eager">';
}
function blog_tutorial_hero(string $coverPath,string $coverAlt,array $reference): string {
    // Both images are standalone and retain their own Pinterest metadata.
    if(cover_url($coverPath)!==$coverPath||!is_string($reference['path']??null)
        ||cover_url($reference['path'])!==$reference['path']||$reference['path']===$coverPath)return '';
    return '<div class="sa-tutorial-hero"><figure class="sa-tutorial-hero-cover">'
        .blog_tutorial_hero_image($coverPath,$coverAlt,true)
        .'</figure><figure class="sa-tutorial-hero-reference">'
        .blog_tutorial_hero_image($reference['path'],$reference['alt'],false)
        .'<figcaption><a href="'.e($reference['path']).'" target="_blank" rel="noopener">View full-size drawing reference</a></figcaption>'
        .'</figure></div>';
}
// Explicit {download} lines are coloring pages. Legacy email packs retain their
// download form; only coloring designs inside those packs get a painting link.
function blog_image_is_coloring(array $img, ?string $downloadAnchor=null): bool {
    return !empty($img['download']) || $downloadAnchor==='free-valentine-pack'
        || ($downloadAnchor!==null && preg_match('/\b(?:coloring|colouring)\b/iu',$img['alt'])===1);
}
function blog_coloring_click_attributes(string $action,int $postId,string $path): string {
    return ' data-coloring-action="'.e($action).'" data-coloring-post="'.e($postId).'" data-coloring-image="'.e($path).'"';
}
function blog_coloring_url(int $postId,string $path): string {
    return '/freebies/color.php?'.http_build_query(['post'=>$postId,'image'=>$path],'','&',PHP_QUERY_RFC3986);
}
function render_blog_image(array $img, ?string $downloadAnchor=null, ?int $postId=null): string {
    $path=$img['path']; $alt=$img['alt'];
    $size=@getimagesize(dirname(__DIR__).'/dist'.$path);
    $dimensions=$size?' width="'.(int)$size[0].'" height="'.(int)$size[1].'"':'';
    $html='<figure class="sa-article-figure"><img src="'.e($path).'" alt="'.e($alt).'"'.$dimensions.' loading="lazy" decoding="async">';
    $coloring=$postId!==null && $postId>0 && blog_image_is_coloring($img,$downloadAnchor);
    $tracking=$coloring?blog_coloring_click_attributes('download',$postId,$path):'';
    $buttons='';
    if ($downloadAnchor!==null) $buttons='<a class="sa-button sa-pack-download" href="#'.e($downloadAnchor).'" aria-label="'.e('Download the free set: '.$alt).'"'.$tracking.'>Download</a>';
    elseif ($img['download']) $buttons='<a class="sa-button" href="'.e($path).'" download aria-label="'.e('Download free coloring page: '.$alt).'"'.$tracking.'>Download free coloring page</a>';
    if($coloring) $buttons.='<a class="sa-button sa-color-here" href="'.e(blog_coloring_url($postId,$path)).'" aria-label="'.e('Color here: '.$alt).'"'.blog_coloring_click_attributes('color',$postId,$path).'><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 20 4-1 12-12-3-3L5 16l-1 4ZM14 7l3 3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg> Color Here</a>';
    if($buttons!=='')$html.='<figcaption class="sa-coloring-actions">'.$buttons.'</figcaption>';
    return $html.'</figure>';
}
function render_blog_content(string $body, ?string $downloadAnchor=null, ?int $postId=null): string {
    // Minimal safe editor syntax: headings, paragraphs, bullets and bold. HTML is never executed.
    $lines=preg_split('/\r\n|\r|\n/',$body);
    $out='';$para=[];$list=false;
    $format=static function(string $s): string {
        // Only allow same-site, root-relative Markdown links with safe path characters.
        $escaped=e($s);
        $linked=preg_replace_callback('~\[([^\]\r\n]+)\]\((/[a-zA-Z0-9][a-zA-Z0-9/_-]*/?)\)~',
            static fn(array $m): string => '<a class="text-link" href="'.$m[2].'">'.$m[1].'</a>', $escaped);
        return preg_replace('/\*\*([^*]+)\*\*/','<strong>$1</strong>',$linked??$escaped);
    };
    $flush=static function()use(&$para,&$out,$format):void{if($para){$out.='<p class="sa-article-line">'.$format(implode("\n",$para)).'</p>';$para=[];}};
    foreach($lines as $line){
        if($img=blog_inline_image($line)){$flush();if($list){$out.='</ul>';$list=false;}$out.=render_blog_image($img,$downloadAnchor,$postId);}
        elseif(preg_match('/^(#{2,3})\s+(.+)$/',$line,$m)){$flush();if($list){$out.='</ul>';$list=false;}$tag=strlen($m[1])===2?'h2':'h3';$out.='<'.$tag.'>'.$format($m[2]).'</'.$tag.'>';}
        elseif(preg_match('/^[-*]\s+(.+)$/',$line,$m)){$flush();if(!$list){$out.='<ul>';$list=true;}$out.='<li>'.$format($m[1]).'</li>';}
        elseif(trim($line)===''){$flush();if($list){$out.='</ul>';$list=false;}}
        else{if($list){$out.='</ul>';$list=false;}$para[]=$line;}
    }
    $flush();if($list)$out.='</ul>'; return $out;
}
function blog_template(string $lang): string {
    $path=dirname(__DIR__).'/dist'.lang_prefix($lang).'/journal/index.html';
    $html=file_get_contents($path); if($html===false)throw new RuntimeException('Missing journal template');
    return $html;
}
function uuid4(): string {
    $d=random_bytes(16);$d[6]=chr((ord($d[6])&0x0f)|0x40);$d[8]=chr((ord($d[8])&0x3f)|0x80);return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($d),4));
}

