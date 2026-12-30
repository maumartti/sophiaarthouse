<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/blog.php';
try {
    $root=dirname(__DIR__);
    $data=json_decode(file_get_contents($root.'/content/posts/free-maori-inspired-coloring-pages.json'),true,512,JSON_THROW_ON_ERROR);
    $images=blog_content_images($data['content']);
    if(count($images)!==20) throw new RuntimeException('Expected exactly 20 distinct coloring pages.');
    foreach($images as $img) {
        if(!$img['download'] || !is_file($root.'/dist'.$img['path']) || !getimagesize($root.'/dist'.$img['path'])) throw new RuntimeException('Missing or invalid drawing: '.$img['path']);
    }
    if(count($data['pinterest_covers'])!==5) throw new RuntimeException('Expected five Pinterest covers.');
    foreach($data['pinterest_covers'] as $pin) {
        if(cover_url($pin['image'])!==$pin['image'] || !is_file($root.'/dist'.$pin['image']) || !getimagesize($root.'/dist'.$pin['image'])) throw new RuntimeException('Missing or invalid Pinterest cover.');
    }
    $pack=$root.'/dist'.$data['pack_path'];
    if(!is_file($pack)) {
        if(!class_exists('ZipArchive')) throw new RuntimeException('Install php8.3-zip, then run this command again.');
        $tmp=tempnam(dirname($pack),'pack-');
        if($tmp===false) throw new RuntimeException('Could not create the download pack.');
        try {
            $zip=new ZipArchive();
            if($zip->open($tmp,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true) throw new RuntimeException('Could not open the download pack.');
            foreach($images as $img) {
                if(!$zip->addFile($root.'/dist'.$img['path'],basename($img['path']))) throw new RuntimeException('Could not add a coloring page to the pack.');
            }
            if(!$zip->close()) throw new RuntimeException('Could not finish the pack.');
            chmod($tmp,0644);
            if(!rename($tmp,$pack)) throw new RuntimeException('Could not install the pack.');
        } finally {
            if(is_file($tmp)) unlink($tmp);
        }
    }
    $existing=q('SELECT id,status,content FROM blog_posts WHERE locale=? AND slug=?',['en',$data['slug']])->fetch();
    if($existing) {
        if($existing['content']===$data['content']) { echo 'Article already exists (status: '.$existing['status'].'): '.site_url('/journal/post/'.$data['slug'].'/').PHP_EOL; exit; }
        throw new RuntimeException('Existing post differs; preserved it. Edit it in the admin manually.');
    }
    $author=q("SELECT id FROM users WHERE role='admin' AND status='active' ORDER BY id LIMIT 1")->fetch();
    if(!$author) throw new RuntimeException('An active administrator account is required.');
    q('INSERT INTO blog_posts(category_id,locale,translation_key,slug,title,excerpt,content,cover_image,cover_alt,seo_title,seo_description,status,published_at,author_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(),?)',
        [freebies_category_id(),'en',uuid4(),$data['slug'],$data['title'],$data['excerpt'],$data['content'],$data['cover_image'],$data['cover_alt'],$data['seo_title'],$data['seo_description'],'published',$author['id']]);
    echo 'Published: '.site_url('/journal/post/'.$data['slug'].'/').PHP_EOL;
} catch(Throwable $ex) {
    fwrite(STDERR,'Could not publish: '.$ex->getMessage().PHP_EOL);
    exit(1);
}
