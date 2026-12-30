<?php
declare(strict_types=1);
require_once __DIR__.'/blog.php';
require_once __DIR__.'/blog-promotions.php';

// The path is the image identity within a post, not the pin's mutable title.
function cover_library_key(string $path): string { return hash('sha256',$path); }

function cover_library_ready(): bool {
    static $ready=null;
    if($ready!==null)return $ready;
    try {q('SELECT 1 FROM blog_pinterest_cover_usage LIMIT 1');return $ready=true;}
    catch(PDOException $ex){
        if((string)$ex->getCode()==='42S02'||(int)($ex->errorInfo[1]??0)===1146)return $ready=false;
        throw $ex;
    }
}

function cover_library_valid_path(mixed $path): bool {
    return is_string($path)&&$path!==''&&cover_url($path)===$path&&is_file(dirname(__DIR__).'/dist'.$path);
}

function cover_library_items(array $post): array {
    $manifest=blog_promotion_manifest($post);
    $pins=$manifest['pinterest_covers']??[];
    if(!is_array($pins))$pins=[];
    $items=[];
    $url=site_url(post_url($post));
    foreach($pins as $pin){
        if(!is_array($pin))continue;
        $path=$pin['image']??null;$id=$pin['id']??null;
        if(!cover_library_valid_path($path)||!is_string($id)||!preg_match('/^[a-z0-9_-]+$/D',$id))continue;
        $key=cover_library_key($path);
        if(isset($items[$key]))continue;
        $title=(string)($pin['title']??$post['title']);
        $description=(string)($pin['description']??$post['excerpt']??'');
        $dest=$url.'?'.http_build_query(['utm_source'=>'pinterest','utm_medium'=>'organic','utm_campaign'=>(string)($manifest['pinterest_campaign']??$post['slug']),'utm_content'=>$id],'','&',PHP_QUERY_RFC3986);
        $items[$key]=['key'=>$key,'image'=>$path,'title'=>$title,'alt'=>(string)($pin['alt']??$title),'description'=>$description,'destination'=>$dest,'kind'=>'Pinterest cover'];
    }
    // Include the main article image when it is not already one of its variants.
    $path=$post['cover_image']??null;
    if(cover_library_valid_path($path)){
        $key=cover_library_key($path);
        if(!isset($items[$key])){
            $dest=$url.'?'.http_build_query(['utm_source'=>'pinterest','utm_medium'=>'organic','utm_campaign'=>$post['slug'],'utm_content'=>'article_cover'],'','&',PHP_QUERY_RFC3986);
            $items[$key]=['key'=>$key,'image'=>$path,'title'=>(string)$post['title'],'alt'=>(string)(($post['cover_alt']??'')?:$post['title']),'description'=>(string)($post['excerpt']??''),'destination'=>$dest,'kind'=>'Article cover'];
        }
    }
    foreach($items as &$item){
        $item['post_id']=(int)$post['id'];
        $item['post_title']=(string)$post['title'];
        $item['article_url']=$url;
        $item['share_url']='https://www.pinterest.com/pin/create/button/?'.http_build_query([
            'url'=>$item['destination'],'media'=>site_url($item['image']),'title'=>$item['title'],
            'description'=>mb_substr($item['title'].($item['description']!==''?' — '.$item['description']:''),0,500)
        ],'','&',PHP_QUERY_RFC3986);
    }
    unset($item);
    return $items;
}

function cover_library_all(): array {
    $usage=[];
    if(cover_library_ready()){
        foreach(q('SELECT post_id,cover_key,used_at FROM blog_pinterest_cover_usage WHERE used_at IS NOT NULL')->fetchAll() as $row)
            $usage[(int)$row['post_id']][$row['cover_key']]=$row['used_at'];
    }
    $posts=q("SELECT id,title,slug,locale,excerpt,cover_image,cover_alt,published_at FROM blog_posts WHERE status='published' AND published_at<=UTC_TIMESTAMP() ORDER BY published_at DESC,id DESC");
    $result=[];
    while($post=$posts->fetch()){
        foreach(cover_library_items($post) as $item){
            $item['used_at']=$usage[$item['post_id']][$item['key']]??null;
            $result[]=$item;
        }
    }
    return $result;
}

function cover_library_set_used(int $postId,string $key,bool $used): void {
    if($postId<1||!preg_match('/^[a-f0-9]{64}$/D',$key))throw new DomainException('Invalid cover.');
    $post=q("SELECT id,title,slug,locale,excerpt,cover_image,cover_alt FROM blog_posts WHERE id=? AND status='published' AND published_at<=UTC_TIMESTAMP()",[$postId])->fetch();
    if(!$post||!isset(cover_library_items($post)[$key]))throw new DomainException('This cover is no longer available.');
    if($used){
        q('INSERT INTO blog_pinterest_cover_usage(post_id,cover_key,used_at) VALUES (?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE used_at=COALESCE(used_at,VALUES(used_at))',[$postId,$key]);
    }else{
        q('UPDATE blog_pinterest_cover_usage SET used_at=NULL WHERE post_id=? AND cover_key=?',[$postId,$key]);
    }
}
