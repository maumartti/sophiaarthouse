<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
require_once dirname(__DIR__).'/app/bootstrap.php';
try {
    $sql=file_get_contents(dirname(__DIR__).'/database/pinterest_product_previews.sql');
    if ($sql===false) throw new RuntimeException('Migration file missing.');
    db()->exec($sql);
    q('SELECT product_id FROM pinterest_product_previews LIMIT 1');
    fwrite(STDOUT,"Product preview storage ready. Existing products and downloads unchanged.".PHP_EOL);
} catch (Throwable $ex) {
    log_failure($ex);
    fwrite(STDERR,"Could not install preview storage. Check DB permissions or import database/pinterest_product_previews.sql in phpMyAdmin.".PHP_EOL);
    exit(1);
}
