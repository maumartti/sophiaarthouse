<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/blog.php';
require_once dirname(__DIR__,2).'/app/valentine_pack.php';
require_once dirname(__DIR__,2).'/app/freebie-packs.php';
require_once dirname(__DIR__,2).'/app/blog-promotions.php';
try {
    $lang=locale($_GET['lang']??'en');$slug=$_GET['slug']??'';
    if(!is_string($slug)||!preg_match('/^[a-z0-9-]{1,180}$/D',$slug)){http_response_code(404);exit('Article not found.');}
    $post=q("SELECT p.*,c.name AS category_name,u.name AS author_name FROM blog_posts p LEFT JOIN blog_categories c ON c.id=p.category_id JOIN users u ON u.id=p.author_id WHERE p.slug=? AND p.locale=? AND p.status='published' AND p.published_at<=UTC_TIMESTAMP()",[$slug,$lang])->fetch();
    if(!$post){http_response_code(404);page_start('Article not found',$lang);echo '<h1>Article not found</h1><a class="sa-link" href="'.e(journal_url($lang)).'">Back to Journal</a>';page_end();exit;}
    $isValentine=$lang==='en' && $slug===VALENTINE_PACK_SLUG;
    $isGenerated=$lang==='en' && is_generated_freebie_slug($slug) && ($post['category_name']??'')==='Freebies';
    $hasPack=$isValentine||$isGenerated;
    $anchor=$isValentine?'free-valentine-pack':'freebie-pack';
    $packMarkup=$isValentine?valentine_pack_form():($isGenerated?generated_freebie_form($post):'');
    $content=$post['content'];
    $url=site_url(post_url($post));$title=$post['seo_title']?:$post['title'];$desc=$post['seo_description']?:$post['excerpt'];
    $coverPath=cover_url($post['cover_image']);
    $image=site_url($coverPath);
    $inlineImages=blog_content_images($post['content']);
    $schemaImages=array_values(array_unique(array_merge([$image],array_map('site_url',array_keys($inlineImages)))));
    $coverMarkup=isset($inlineImages[$coverPath])?'':'<div class="article-image"><img class="sa-article-photo" src="'.e($coverPath).'" alt="'.e($post['cover_alt']?:$post['title']).'"></div>';
    // Only drawing tutorials with a real complete reference get the side-by-side hero.
    $tutorialReference=$hasPack?null:blog_tutorial_reference($content,$coverPath);
    $tutorialHero=$tutorialReference?blog_tutorial_hero($coverPath,$post['cover_alt']?:$post['title'],$tutorialReference):'';
    if($tutorialHero!=='')$coverMarkup=$tutorialHero;
    $alts=$post['translation_key']?q("SELECT locale,slug FROM blog_posts WHERE translation_key=? AND status='published' AND published_at<=UTC_TIMESTAMP()",[$post['translation_key']])->fetchAll():[$post];
    $alternate='';foreach($alts as $alt){$alternate.='<link rel="alternate" hreflang="'.e($alt['locale']).'" href="'.e(site_url(post_url($alt))).'">';if($alt['locale']==='en')$alternate.='<link rel="alternate" hreflang="x-default" href="'.e(site_url(post_url($alt))).'">';}
    $schema=['@context'=>'https://schema.org','@type'=>'BlogPosting','headline'=>$post['title'],'description'=>$desc,'image'=>$schemaImages,'datePublished'=>str_replace(' ','T',$post['published_at']).'Z','dateModified'=>str_replace(' ','T',$post['updated_at']).'Z','inLanguage'=>$lang,'author'=>['@type'=>'Organization','name'=>'Sophia Art House'],'publisher'=>['@type'=>'Organization','name'=>'Sophia Art House'],'mainEntityOfPage'=>$url];
    $head='<!doctype html><html lang="'.e($lang).'"><head>'.analytics_head().'<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' | Sophia Art House</title><meta name="description" content="'.e($desc).'"><meta name="robots" content="index,follow,max-image-preview:large"><link rel="canonical" href="'.e($url).'">'.$alternate.'<meta property="og:type" content="article"><meta property="og:title" content="'.e($title).'"><meta property="og:description" content="'.e($desc).'"><meta property="og:image" content="'.e($image).'"><meta property="og:url" content="'.e($url).'"><link rel="icon" href="/assets/favicon.svg"><link rel="stylesheet" href="/styles.css"><link rel="stylesheet" href="/backend.css"><link rel="stylesheet" href="/assets/coloring-actions.css?v=1"><script src="/assets/coloring-clicks.js?v=1" defer></script><script type="application/ld+json">'.json_encode($schema,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script></head>';
    if($tutorialHero!=='')$head=str_replace('</head>','<link rel="stylesheet" href="/assets/tutorial-article.css?v=1"></head>',$head);
    $body='<main id="main"><article class="main-width article-page"><nav class="breadcrumbs"><a href="'.e(journal_url($lang)).'">Journal</a><span>/</span><span>'.e($post['title']).'</span></nav><div class="article-lead"><p class="eyebrow">'.e($post['category_name']??'Journal').'</p><h1>'.e($post['title']).'</h1><p>'.e($post['excerpt']).'</p><p class="article-byline">Sophia Art House · <time datetime="'.e(substr($post['published_at'],0,10)).'">'.e(substr($post['published_at'],0,10)).'</time></p></div>'.$coverMarkup.'<div class="prose article-body">'.$packMarkup.render_blog_content($content,$hasPack?$anchor:null,(int)$post['id']).($hasPack?'<p><a class="sa-button" href="#'.e($anchor).'">Get the complete free printable set</a></p>':'').'<p><a class="button" href="'.e(journal_url($lang)).'">More from the Journal</a></p></div></article></main>';
    $promotion=blog_promotion_manifest($post);
    $pinDetails=pinmeta_inline_details($content);
    $pinVariants=[];
    foreach($promotion['pinterest_covers']??[] as $variant){
        if(is_array($variant)&&isset($variant['image'])&&is_string($variant['image']))$pinVariants[$variant['image']]=$variant;
    }
    $pinAdmin=false;
    if(isset($_COOKIE['sophia_session'])){
        $pinUser=current_user();$pinAdmin=$pinUser&&($pinUser['role']??'')==='admin';
    }
    if($pinAdmin)$head=str_replace('</head>','<link rel="stylesheet" href="/assets/pin-metadata.css?v=1"><script src="/assets/pin-metadata.js?v=1" defer></script></head>',$head);
    $body=preg_replace_callback('~<img\b[^>]*>~i',static function(array $m)use($url,$post,$pinDetails,$coverPath,$pinVariants,$promotion,$pinAdmin,$lang):string{
        $tag=$m[0];
        $decode=static fn(string $value):string=>html_entity_decode($value,ENT_QUOTES|ENT_HTML5,'UTF-8');
        $alt=preg_match('~\salt="([^"]*)"~i',$tag,$match)?trim($decode($match[1])):'';
        $path=preg_match('~\ssrc="([^"]*)"~i',$tag,$match)?$decode($match[1]):'';
        if($path===''||cover_url($path)!==$path||($path!==$coverPath&&!isset($pinDetails[$path])))return $tag;
        // The paired collage is for display, not a fourth pin; individual full-size versions
        // remain shareable through the administrator's Pinterest cover section.
        if(($promotion['thumbnail_pair']??null)===$path)return '<img data-pin-nopin="true"'.substr($tag,4);
        $details=$pinDetails[$path]??['alt'=>$alt];
        $variant=$pinVariants[$path]??[];
        if($path===$coverPath&&!$variant)$variant=['title'=>$post['title'],'description'=>$post['excerpt']??''];
        $pin=pinmeta_format($post,$details,$variant);
        // Existing translated articles retain their own language; English tutorials and
        // coloring posts use the English Pinterest copy.
        if($lang!=='en'){
            $pin['title']=pinmeta_limit(pinmeta_text($post['title']),100);
            $pin['description']=pinmeta_limit(implode(' — ',array_filter([$alt,$details['paragraph']??$post['excerpt'],$post['title']])),500);
        }
        $id=$path===$coverPath?'article_cover':'image-'.substr(hash('sha256',$path),0,12);
        if(is_string($variant['id']??null)&&preg_match('/^[a-z0-9_-]+$/D',$variant['id']))$id=$variant['id'];
        $destination=pinmeta_destination($url,(string)($promotion['pinterest_campaign']??$post['slug']),$id);
        $image='<img data-pin-url="'.e($destination).'" data-pin-description="'.e($pin['description']).'"'.substr($tag,4);
        return $image.($pinAdmin?pinmeta_admin_actions($pin,pinmeta_share_url($destination,site_url($path),$pin)):'');
    },$body)??$body;
    if($promotion!==null){
        $extra=blog_promotion_pack($promotion).blog_promotion_covers($promotion,$post,$url);
        $body=str_replace('</article></main>',$extra.'</article></main>',$body);
    }
    $template=blog_template($lang);
    $template=preg_replace('~^.*?</head>~s', '',$template,1);
    $template=preg_replace_callback('~<main id="main">.*?</main>~s',fn()=>$body,$template,1);
    header(($hasPack||$promotion!==null||isset($_COOKIE['sophia_session']))?'Cache-Control: private, no-store':'Cache-Control: public, max-age=120');echo $head.$template;
} catch(Throwable $ex){service_error($ex);}



