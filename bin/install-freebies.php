<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
require dirname(__DIR__).'/app/blog.php';
try {
    $id=freebies_category_id();
    $updated=q("UPDATE blog_posts SET category_id=? WHERE locale='en' AND slug='valentine-coloring-pages-to-print-for-free' AND (category_id IS NULL OR category_id<>?)",[$id,$id])->rowCount();
    echo 'Freebies category is ready. Valentine article linked: '.$updated.PHP_EOL;
    echo 'Publish future free resources in the Freebies category from Admin.'.PHP_EOL;
} catch(Throwable $ex) {
    log_failure($ex);
    fwrite(STDERR,'Could not set up Freebies: '.$ex->getMessage().PHP_EOL);
    exit(1);
}
