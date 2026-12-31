<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/app/drawing-library.php';
try{
    $root=dirname(__DIR__);
    $data=json_decode((string)file_get_contents($root.'/content/posts/15-simple-rose-drawing-ideas.json'),true,512,JSON_THROW_ON_ERROR);
    $images=blog_content_images($data['content']);
    if(count($images)!==16||count($data['drawings'])!==16||count($data['pinterest_covers'])!==1)
        throw new RuntimeException('Expected 15 individual examples, the full reference and one main cover.');
    foreach(array_merge(array_keys($images),[$data['cover_image']]) as $path){
        if(!drawing_library_valid_path($path))throw new RuntimeException('Missing or invalid image: '.$path);
    }
    if(!blog_tutorial_reference($data['content'],$data['cover_image']))
        throw new RuntimeException('The full drawing reference is missing from the article.');
    foreach($data['drawings'] as $drawing){
        if(!isset($images[$drawing['path']]))throw new RuntimeException('A drawing is missing from the article.');
        drawing_library_metadata($drawing);
    }
    $existing=q('SELECT id,status,content,cover_image FROM blog_posts WHERE locale=? AND slug=?',['en',$data['slug']])->fetch();
    if($existing){
        if($existing['content']!==$data['content']||$existing['cover_image']!==$data['cover_image'])
            throw new RuntimeException('An article already uses this slug; preserved the existing article.');
        echo 'Article already exists (status: '.$existing['status'].'): '.site_url('/journal/post/'.$data['slug'].'/').PHP_EOL;
        exit;
    }
    $author=q("SELECT id FROM users WHERE role='admin' AND status='active' ORDER BY id LIMIT 1")->fetch();
    if(!$author)throw new RuntimeException('An active administrator account is required.');
    $libraryReady=drawing_library_ready();$db=db();$db->beginTransaction();
    try{
        q("INSERT INTO blog_posts(category_id,locale,translation_key,slug,title,excerpt,content,cover_image,cover_alt,seo_title,seo_description,status,published_at,author_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,'published',UTC_TIMESTAMP(),?)",
          [freebies_category_id(),'en',uuid4(),$data['slug'],$data['title'],$data['excerpt'],$data['content'],$data['cover_image'],$data['cover_alt'],$data['seo_title'],$data['seo_description'],$author['id']]);
        if($libraryReady)foreach($data['drawings'] as $drawing)drawing_library_insert($drawing['path'],$drawing,true);
        $db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    echo 'Published: '.site_url('/journal/post/'.$data['slug'].'/').PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Could not publish: '.$e->getMessage().PHP_EOL);exit(1);}
