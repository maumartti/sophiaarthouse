<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/product-previews.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=60');
try {
    echo json_encode(product_previews_ready()?preview_products():[],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
} catch(Throwable $ex) {
    log_failure($ex);http_response_code(503);header('Cache-Control: no-store');echo '[]';
}
