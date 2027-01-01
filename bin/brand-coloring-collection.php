<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/pinterest-collections.php';
try {
    $slug=$argv[1]??'';
    if(!is_string($slug)||!preg_match('/^[a-z0-9-]{1,180}$/D',$slug))throw new DomainException('Usage: php bin/brand-coloring-collection.php ARTICLE-SLUG');
    $row=q("SELECT c.id,c.owner_id FROM pinterest_collections c JOIN blog_posts p ON p.id=c.post_id WHERE p.locale='en' AND p.slug=?",[$slug])->fetch();
    if(!$row)throw new DomainException('No generated coloring collection found for that slug.');
    $id=$row['id'];$owner=(int)$row['owner_id'];
    pc_lock($id,static function()use($id,$owner){
        $job=pc_get($id,$owner);
        pc_brand_saved_collection($job);
    });
    echo "Online-coloring footers and covers updated for {$slug}.\n";
}catch(Throwable $ex){fwrite(STDERR,$ex->getMessage().PHP_EOL);exit(1);}
