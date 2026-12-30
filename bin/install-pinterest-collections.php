<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit(1);
require_once dirname(__DIR__).'/app/bootstrap.php';
db()->exec((string)file_get_contents(dirname(__DIR__).'/database/pinterest-collections.sql'));
echo "Pinterest collections table ready.\n";
