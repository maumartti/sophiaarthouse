<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/blog.php';
try {
    $posts=published_posts(locale($_GET['lang']??'en'),1,3);
    header('Content-Type: application/json; charset=utf-8');header('Cache-Control: public, max-age=120');
    echo json_encode(array_map(fn($p)=>['title'=>$p['title'],'excerpt'=>$p['excerpt'],'image'=>cover_url($p['cover_image']),'url'=>post_url($p)],$posts),JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
} catch(Throwable $ex){log_failure($ex);http_response_code(503);header('Content-Type: application/json');echo '[]';}
