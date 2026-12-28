<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/product-previews.php';
try {
    $slug=$_GET['slug']??'';
    $p=is_string($slug)&&product_previews_ready()?preview_product($slug):null;
    if(!$p){http_response_code(404);header('Cache-Control: no-store');page_start('Artwork not found');echo '<h1>Artwork not found</h1><a class="sa-button" href="/shop/">Explore the collection</a>';page_end();exit;}
    $url=site_url($p['url']);
    $title=$p['name'].' | Wall Art Print';
    $desc=mb_substr($p['description']?:'Discover this decorative artwork from Sophia Art House.',0,160);
    $head='<!doctype html><html lang="en"><head>'.analytics_head().'<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' | Sophia Art House</title><meta name="description" content="'.e($desc).'"><meta name="robots" content="index,follow,max-image-preview:large"><link rel="canonical" href="'.e($url).'"><meta property="og:type" content="website"><meta property="og:title" content="'.e($title).'"><meta property="og:description" content="'.e($desc).'"><meta property="og:image" content="'.e(site_url($p['image'])).'"><meta property="og:url" content="'.e($url).'"><link rel="icon" href="/assets/favicon.svg"><link rel="stylesheet" href="/styles.css"></head>';
    $room=$p['mockup']?'<div class="product-main-image" style="margin-top:16px"><img class="product-large portrait-print" src="'.e($p['mockup']).'" alt="'.e($p['name'].' displayed in a living room').'" width="1024" height="1536" loading="lazy"></div><p class="image-credit">Room styling inspiration · Frame not included</p>':'';
    if($p['bedroom_mockup']) $room.='<div class="product-main-image" style="margin-top:16px"><img class="product-large portrait-print" src="'.e($p['bedroom_mockup']).'" alt="'.e($p['name'].' displayed above a bed').'" width="1024" height="1536" loading="lazy"></div><p class="image-credit">Bedroom styling inspiration · Frame not included</p>';
    $tags='';foreach($p['categories'] as $cat)if(preg_match('/^[a-z0-9-]+$/D',$cat))$tags.='<a class="filter" href="/collections/'.e($cat).'/">'.e(ucwords(str_replace('-',' ',$cat))).'</a>';
    $price=number_format($p['price'],2);
    $body='<main id="main"><div class="main-width"><nav class="breadcrumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><a href="/shop/">Shop Art</a><span>/</span><span aria-current="page">'.e($p['name']).'</span></nav><section class="product-layout"><div class="product-gallery"><div class="product-main-image"><img class="product-large portrait-print" src="'.e($p['image']).'" alt="'.e($p['name']).'" width="1024" height="1536" fetchpriority="high"></div>'.$room.'</div><div class="product-details"><p class="eyebrow">Digital download preview</p><h1>'.e($p['name']).'</h1><p class="detail-price">$'.e($price).' <small>USD</small></p><p class="product-description">'.e($p['description']).'</p><div class="preview-callout"><strong>Coming soon</strong><p>A high-resolution digital download is being prepared. Purchases and downloads are not available yet.</p></div><details open><summary>Digital format</summary><p>Planned as a digital artwork, not a physical print or frame.</p></details><div class="product-tags">'.$tags.'</div><a class="button" href="/shop/">Explore more artwork</a></div></section></div></main>';
    $template=blog_template('en');
    $template=preg_replace('~^.*?</head>~s','',$template,1);
    $template=preg_replace_callback('~<main id="main">.*?</main>~s',fn()=>$body,$template,1);
    header('Cache-Control: public, max-age=60');echo $head.$template;
} catch(Throwable $ex){service_error($ex);}
