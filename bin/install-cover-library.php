<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/cover-library.php';
try {
    db()->exec((string)file_get_contents(dirname(__DIR__).'/database/cover-library.sql'));
    echo 'Cover library ready.'.PHP_EOL;
} catch(Throwable $ex) {
    fwrite(STDERR,'Could not install cover library: '.$ex->getMessage().PHP_EOL);exit(1);
}
