<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
require dirname(__DIR__).'/app/blog.php';
try {
    $data=json_decode(file_get_contents(dirname(__DIR__).'/content/posts/valentine-coloring-pages.json'),true,512,JSON_THROW_ON_ERROR);
    $images=blog_content_images($data['content']);
    if (count($images)!==10) throw new RuntimeException('Expected ten distinct coloring pages.');
    foreach ($images as $img) {
        $file=dirname(__DIR__).'/dist'.$img['path'];
        if ($img['download'] || !is_file($file) || !getimagesize($file)) throw new RuntimeException('Missing or invalid image: '.$img['path']);
    }
    $category=freebies_category_id();
    $existing=q('SELECT id,status,content FROM blog_posts WHERE locale=? AND slug=?',['en',$data['slug']])->fetch();
    if ($existing) {
        q('UPDATE blog_posts SET category_id=? WHERE id=? AND (category_id IS NULL OR category_id<>?)',[$category,$existing['id'],$category]);
        if ($existing['content']===$data['content']) {echo 'Article is already up to date.'.PHP_EOL;exit;}
        if (hash('sha256',$existing['content'])==='b77cae4d226af619a77a23124bbae090c8cce4722d7fa2cbe6cc21fc67e694b4') {
            q('UPDATE blog_posts SET content=?,excerpt=?,seo_description=? WHERE id=? AND content=?',[$data['content'],$data['excerpt'],$data['seo_description'],$existing['id'],$existing['content']]);
            echo 'Updated existing article with the email download set (publication status preserved).'.PHP_EOL;exit;
        }
        fwrite(STDERR,'Existing article was edited. Its content was preserved; update the download instructions in Admin manually.'.PHP_EOL);exit(1);
    }
    $author=q("SELECT id FROM users WHERE role='admin' AND status='active' ORDER BY id LIMIT 1")->fetch();
    if (!$author) throw new RuntimeException('An active administrator account is required.');
    q('INSERT INTO blog_posts(category_id,locale,translation_key,slug,title,excerpt,content,cover_image,cover_alt,seo_title,seo_description,status,published_at,author_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(),?)',
        [$category,'en',uuid4(),$data['slug'],$data['title'],$data['excerpt'],$data['content'],$data['cover_image'],$data['cover_alt'],$data['seo_title'],$data['seo_description'],'published',$author['id']]);
    echo 'Published: '.site_url('/journal/post/'.$data['slug'].'/').PHP_EOL;
} catch (Throwable $ex) {
    log_failure($ex);
    fwrite(STDERR,'Could not publish the article: '.$ex->getMessage().PHP_EOL);
    exit(1);
}
