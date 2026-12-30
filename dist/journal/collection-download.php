<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/pinterest-collections.php';
try{
    $id=pc_id($_GET['id']??null);
    $row=q("SELECT p.slug FROM pinterest_collections c JOIN blog_posts p ON p.id=c.post_id WHERE c.id=? AND p.status='published' AND p.published_at<=UTC_TIMESTAMP()",[$id])->fetch();
    $path=pc_pack_path($id);
    if(!$row||!is_file($path)||!is_readable($path))throw new DomainException('Not found.');
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="'.blog_slug($row['slug']).'.zip"');
    header('Content-Length: '.filesize($path));header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=3600');
    readfile($path);
}catch(Throwable $e){http_response_code(404);echo 'Download not found.';}
