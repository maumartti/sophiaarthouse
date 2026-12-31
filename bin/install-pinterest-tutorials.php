<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/app/blog.php';
try {
    $sql=file_get_contents(dirname(__DIR__).'/database/pinterest-tutorials.sql');
    if(!is_string($sql)||trim($sql)==='')throw new RuntimeException('Missing tutorial database migration.');
    db()->exec($sql);
    echo "Pinterest 2 database table is ready.\n";
}catch(Throwable $e){fwrite(STDERR,"Could not install Pinterest 2: ".$e->getMessage()."\n");exit(1);}
