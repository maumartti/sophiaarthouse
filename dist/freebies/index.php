<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/blog.php';
try {
    $raw=$_GET['page']??'1';
    $page=is_string($raw)&&preg_match('/^[1-9][0-9]{0,3}$/D',$raw)?(int)$raw:1;
    $per=24;
    $offset=($page-1)*$per;
    $rows=q("SELECT p.* FROM blog_posts p JOIN blog_categories c ON c.id=p.category_id
        WHERE c.slug='freebies' AND p.locale='en' AND p.status='published' AND p.published_at<=UTC_TIMESTAMP()
        ORDER BY p.published_at DESC,p.id DESC LIMIT 25 OFFSET ".$offset)->fetchAll();
    $hasNext=count($rows)>$per;
    $rows=array_slice($rows,0,$per);
    if($page>1&&!$rows){http_response_code(404);header('Cache-Control: no-store');page_start('Freebies page not found');echo '<h1>Freebies page not found</h1><a href="/freebies/">View free printables</a>';page_end();exit;}
    $title='Freebies – Free Printable Art & Coloring Pages'.($page>1?' – Page '.$page:'');
    $desc='Explore free printable coloring pages, creative templates and art downloads from Sophia Art House. Choose a collection and discover how to get your free set.';
    $url=site_url('/freebies/'.($page>1?'?page='.$page:''));
    $image=site_url($rows?cover_url($rows[0]['cover_image']):'/assets/hero.webp');
    $schema=['@context'=>'https://schema.org','@type'=>'CollectionPage','name'=>$title,'description'=>$desc,'url'=>$url,'inLanguage'=>'en','mainEntity'=>['@type'=>'ItemList','itemListElement'=>array_map(static fn($p,$i)=>['@type'=>'ListItem','position'=>$offset+$i+1,'url'=>site_url(post_url($p)),'name'=>$p['title']],$rows,array_keys($rows))]];
    $head='<!doctype html><html lang="en"><head>'.analytics_head().'<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' | Sophia Art House</title><meta name="description" content="'.e($desc).'"><meta name="robots" content="index,follow,max-image-preview:large"><link rel="canonical" href="'.e($url).'"><meta property="og:type" content="website"><meta property="og:title" content="'.e($title).'"><meta property="og:description" content="'.e($desc).'"><meta property="og:image" content="'.e($image).'"><meta property="og:url" content="'.e($url).'"><link rel="icon" href="/assets/favicon.svg"><link rel="stylesheet" href="/styles.css"><link rel="stylesheet" href="/backend.css"><script type="application/ld+json">'.json_encode($schema,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script></head>';
    $cards='';
    foreach($rows as $post){
        $images=array_values(blog_content_images($post['content']));
        $previews='';
        // Preview up to three original images, keeping their proportions intact.
        if(count($images)>=3){
            foreach(array_slice($images,0,3) as $img) $previews.='<img src="'.e($img['path']).'" alt="'.e($img['alt']).'" loading="lazy" decoding="async">';
            $previews='<div class="freebies-preview freebies-preview-set">'.$previews.'</div>';
        } else {
            $previews='<div class="freebies-preview"><img src="'.e(cover_url($post['cover_image'])).'" alt="'.e($post['cover_alt']?:$post['title']).'" loading="lazy" decoding="async"></div>';
        }
        $cards.='<a class="freebies-card" href="'.e(post_url($post)).'">'.$previews.'<div class="freebies-card-info"><p class="freebies-label">Free download</p><h2>'.e($post['title']).'</h2><p>'.e($post['excerpt']).'</p><span class="button">View free printable set</span></div></a>';
    }
    $pagination='';
    if($page>1||$hasNext){
        $pagination='<nav class="sa-pagination" aria-label="Freebies pages">';
        if($page>1)$pagination.='<a class="sa-button secondary" href="/freebies/'.($page>2?'?page='.($page-1):'').'">Previous</a>';
        $pagination.='<span>Page '.e($page).'</span>';
        if($hasNext)$pagination.='<a class="sa-button secondary" href="/freebies/?page='.($page+1).'">Next</a>';
        $pagination.='</nav>';
    }
    $body='<main id="main"><div class="main-width page-intro"><nav class="breadcrumbs" aria-label="Breadcrumb"><a href="/">Home</a><span aria-hidden="true">/</span><span aria-current="page">Freebies</span></nav><h1>Free printables &amp; coloring pages</h1><p>A little something to make your day more creative. Browse our free coloring pages, art sets and printable resources — no purchase required.</p><nav aria-label="Coloring page categories" class="freebies-category-links"><a class="sa-button secondary" href="/freebies/cozy-bold-coloring-pages/">Cozy Bold Coloring Pages &rarr;</a></nav></div><section class="main-width catalog-section"><div class="freebies-grid">'.($cards?:'<p class="sa-message">New free printables are coming soon. Find more ideas in our <a class="sa-link" href="/journal/">Journal</a>.</p>').'</div>'.$pagination.'</section></main>';
    $template=blog_template('en');
    $template=preg_replace('~^.*?</head>~s','',$template,1);
    // This resource hub is in English; don't send visitors to unrelated translated Journal URLs.
    $template=preg_replace('~<details class="language-switch">.*?</details>~s','',$template,1);
    $template=preg_replace_callback('~<main id="main">.*?</main>~s',fn()=>$body,$template,1);
    header('Cache-Control: public, max-age=120');
    echo $head.$template;
} catch(Throwable $ex){service_error($ex);}
