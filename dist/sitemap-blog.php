<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/blog.php';
try {
    $rows=q("SELECT locale,slug,updated_at,content,cover_image FROM blog_posts WHERE status='published' AND published_at<=UTC_TIMESTAMP() ORDER BY id")->fetchAll();
    header('Content-Type: application/xml; charset=utf-8');
    header('Cache-Control: public, max-age=120');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
    echo '<url><loc>'.e(site_url('/freebies/')).'</loc></url>';
    echo '<url><loc>'.e(site_url('/freebies/cozy-bold-coloring-pages/')).'</loc>';
    $cozy=json_decode((string)file_get_contents(dirname(__DIR__).'/content/drawings/cozy-bold-coloring-pages.json'),true,512,JSON_THROW_ON_ERROR);
    foreach($cozy as $drawing){
        $path=$drawing['path'];
        if(cover_url($path)===$path&&is_file(__DIR__.$path))echo '<image:image><image:loc>'.e(site_url($path)).'</image:loc></image:image>';
    }
    echo '</url>';

    foreach($rows as $p) {
        echo '<url><loc>'.e(site_url(post_url($p))).'</loc><lastmod>'.e(substr($p['updated_at'],0,10)).'</lastmod>';
        $paths=array_keys(blog_content_images($p['content']));
        if ($p['cover_image'] && cover_url($p['cover_image'])===$p['cover_image']) $paths[]=$p['cover_image'];
        foreach(array_unique($paths) as $path) echo '<image:image><image:loc>'.e(site_url($path)).'</image:loc></image:image>';
        echo '</url>';
    }
    echo '</urlset>';
} catch(Throwable $ex){service_error($ex);}
