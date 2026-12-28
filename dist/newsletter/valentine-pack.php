<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/valentine_pack.php';
try {
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    if (!valentine_pack_authorized($_GET['expires']??null,$_GET['signature']??null)) {
        http_response_code(403);
        echo 'This download link is invalid or expired. Request a new link from the Journal.';exit;
    }
    $file=valentine_pack_path();
    if (!is_file($file)||!is_readable($file)) {http_response_code(503);echo 'The set is temporarily unavailable. Please try again later.';exit;}
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="sophia-art-house-valentine-coloring-pages.zip"');
    header('Content-Length: '.filesize($file));
    readfile($file);
} catch(Throwable $ex) {service_error($ex);}
