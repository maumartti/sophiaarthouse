<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/blog.php';
$lang=locale($journal_lang??'en');
$template=blog_template($lang);
$page=max(1,min(10000,(int)($_GET['page']??1)));
try {
    $posts=published_posts($lang,$page);
    $count=(int)q("SELECT COUNT(*) FROM blog_posts WHERE locale=? AND status='published' AND published_at<=UTC_TIMESTAMP()",[$lang])->fetchColumn();
    if($page>1 && !$posts){http_response_code(404);}
    $all=cards($posts);
    if($page===1) $template=str_replace('<div class="journal-grid">','<div class="journal-grid">'.$all,$template);
    else {
        $template=preg_replace('~<div class="journal-grid">.*?</div></section>~s','<div class="journal-grid">'.$all.'</div></section>',$template,1);
        $template=preg_replace('~<link rel="canonical" href="[^"]+">~','<link rel="canonical" href="'.e(site_url(journal_url($lang).'?page='.$page)).'">',$template,1);
        $template=preg_replace('~<link rel="alternate" hreflang="[^"]+" href="[^"]+">~','',$template);
    }
    $max=max(1,(int)ceil($count/12));
    if($max>1){
        $links='<nav class="sa-pagination" aria-label="Pagination">';
        if($page>1)$links.='<a class="text-link" href="'.e(journal_url($lang).($page>2?'?page='.($page-1):'')).'">← Previous</a>';
        $links.='<span>'.e($page).' / '.e($max).'</span>';
        if($page<$max)$links.='<a class="text-link" href="'.e(journal_url($lang).'?page='.($page+1)).'">Next →</a>';
        $template=str_replace('</main>',$links.'</nav></main>',$template);
    }
    header('Cache-Control: public, max-age=120');
} catch(Throwable $ex) {
    log_failure($ex); // Preserve the existing static article list if the database is offline.
    header('Cache-Control: no-store');
}
echo str_replace('</head>','<link rel="stylesheet" href="/backend.css"></head>',$template);
