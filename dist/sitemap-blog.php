<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/blog.php';
try {
    $rows=q("SELECT locale,slug,updated_at FROM blog_posts WHERE status='published' AND published_at<=UTC_TIMESTAMP() ORDER BY id")->fetchAll();
    header('Content-Type: application/xml; charset=utf-8');
    header('Cache-Control: public, max-age=120');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach($rows as $p) echo '<url><loc>'.e(site_url(post_url($p))).'</loc><lastmod>'.e(substr($p['updated_at'],0,10)).'</lastmod></url>';
    echo '</urlset>';
} catch(Throwable $ex){service_error($ex);}
