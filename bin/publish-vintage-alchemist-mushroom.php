<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
require dirname(__DIR__).'/app/product-previews.php';

try {
    $id='6ae5d5fe62ab8305ee732a798ec934e5';
    $title='Vintage Alchemist Mushroom Illustration';
    $slug='vintage-alchemist-mushroom-illustration-'.$id;
    $source=dirname(__DIR__).'/content/artworks/vintage-alchemist-mushroom-illustration.jpg';
    $hash='a9aa758273d7f009c2639cb207192f1371c15dff2263d77faecb04c939373470';
    $bytes=file_get_contents($source);
    if ($bytes===false || !hash_equals($hash,hash('sha256',$bytes))) throw new RuntimeException('Artwork source is missing or damaged.');
    $size=getimagesizefromstring($bytes);
    if (!$size || $size[0]!==1024 || $size[1]!==1536 || $size['mime']!=='image/jpeg') throw new RuntimeException('Unexpected preview dimensions or format.');
    if (!product_previews_ready()) throw new RuntimeException('Run bin/install-product-previews.php first.');
    $private='/var/lib/sophiaarthouse/pinterest-ai';
    $public=config()['public_upload_dir'];
    foreach ([$private,$public] as $dir) {
        if (!is_dir($dir) || !is_writable($dir)) throw new RuntimeException('Gallery storage is not writable. Run the storage repair command if needed.');
    }
    $filename=$id.'.jpg';
    $imagePath=$public.'/'.$filename;
    $recordPath=$private.'/'.$id.'.json';
    if (is_file($imagePath)) {
        if (!hash_equals($hash,hash_file('sha256',$imagePath))) throw new RuntimeException('An unrelated image already uses this source ID.');
    } else {
        pinterest_ai_atomic_write($public,$filename,$bytes,0644);
    }
    if (is_file($recordPath)) {
        $record=json_decode((string)file_get_contents($recordPath),true,512,JSON_THROW_ON_ERROR);
        if (($record['id']??'')!==$id || ($record['variant']??'')!=='artwork' || ($record['subject']??'')!==$title) throw new RuntimeException('An existing gallery record differs; no record was overwritten.');
    } else {
        $image=site_url('/uploads/blog/'.$filename);
        $record=[
            'id'=>$id,'pair_id'=>$id,'variant'=>'artwork','subject'=>$title,'theme'=>'botanical','focus'=>'prints',
            'image'=>$image,'media'=>$image,'title'=>$title,'board'=>'Vintage Mushroom Art',
            'description'=>'An original vintage-inspired woodland mushroom illustration in rich ochre and sepia tones, with delicate watercolor textures, faded alchemical handwriting and archival stamps on aged parchment. Inspired by antique natural-history manuscripts, it brings a quiet dark academia and cottagecore mood to a gallery wall. Newly created artwork, not a historical original.',
            'link'=>site_url(preview_product_path($slug)),
            'keywords'=>'vintage mushroom art, mushroom wall art, botanical illustration, vintage botanical prints, medieval alchemy, dark academia decor, cottagecore art',
            'kind'=>'Artwork','created_at'=>gmdate('c'),
        ];
        pinterest_ai_atomic_write($private,$id.'.json',json_encode($record,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),0640);
    }
    $result=publish_pinterest_product($id);
    $preview=preview_product($slug);
    if (!$preview || $result['url']!==site_url(preview_product_path($slug))) throw new RuntimeException('The existing product uses a different slug; check the catalog before publishing to Pinterest.');
    echo 'Published preview: '.$result['url'].PHP_EOL;
} catch (Throwable $ex) {
    log_failure($ex);
    fwrite(STDERR,'Could not publish the mushroom artwork: '.$ex->getMessage().PHP_EOL);
    exit(1);
}
