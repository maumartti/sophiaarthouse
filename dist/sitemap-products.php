<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/product-previews.php';
try {
    header('Content-Type: application/xml; charset=utf-8');
    header('Cache-Control: public, max-age=120');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    if(product_previews_ready())foreach(preview_products() as $p) echo '<url><loc>'.e(site_url($p['url'])).'</loc><lastmod>'.e(substr($p['updated_at'],0,10)).'</lastmod></url>';
    echo '</urlset>';
} catch(Throwable $ex){log_failure($ex);http_response_code(503);}
