<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/drawing-library.php';
try {
    db()->exec((string)file_get_contents(dirname(__DIR__).'/database/drawing-library.sql'));
    $count=drawing_library_seed();
    $posts=q('SELECT content FROM blog_posts ORDER BY id');
    while($p=$posts->fetch())drawing_library_register_missing((string)$p['content']);
    echo 'Drawing library ready. '.$count.' manifest drawings checked; '.(int)q('SELECT COUNT(*) FROM drawing_library')->fetchColumn().' total drawings.'.PHP_EOL;
} catch(Throwable $ex) {
    fwrite(STDERR,'Drawing library installation failed: '.$ex->getMessage().PHP_EOL);exit(1);
}
