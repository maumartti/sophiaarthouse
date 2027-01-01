<?php
declare(strict_types=1);
require_once __DIR__.'/blog.php';
require_once __DIR__.'/valentine_pack.php';

function coloring_activity_ready(): bool {
    static $ready=null;
    if($ready!==null)return $ready;
    try {q('SELECT 1 FROM coloring_activity LIMIT 1');return $ready=true;}
    catch(PDOException $ex){
        if((string)$ex->getCode()==='42S02'||(int)($ex->errorInfo[1]??0)===1146)return $ready=false;
        throw $ex;
    }
}

function coloring_post_anchor(array $post): ?string {
    if($post['locale']!=='en')return null;
    if($post['slug']===VALENTINE_PACK_SLUG)return 'free-valentine-pack';
    if(($post['category_name']??'')==='Freebies' && preg_match('/^freebie-[a-z0-9-]{1,170}$/D',$post['slug']))return 'freebie-pack';
    return null;
}

function coloring_image_path_valid(mixed $path): bool {
    return is_string($path) && strlen($path)<=255 && $path!=='' && cover_url($path)===$path;
}

// Only drawings publicly offered by an article or the approved Cozy manifest
// are accepted. Never accept an arbitrary user-supplied file/URL or title.
function coloring_resolve(mixed $postId,mixed $path): ?array {
    if(!is_string($postId)||!preg_match('/^(?:0|[1-9][0-9]{0,18})$/D',$postId)
        ||!coloring_image_path_valid($path))return null;
    $id=filter_var($postId,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    if($id===false)return null;
    if($id===0){
        $manifest=dirname(__DIR__).'/content/drawings/cozy-bold-coloring-pages.json';
        $drawings=json_decode((string)file_get_contents($manifest),true,32,JSON_THROW_ON_ERROR);
        foreach($drawings as $drawing)if($drawing['path']===$path){
            return ['post_id'=>0,'path'=>$path,'title'=>$drawing['title'],'alt'=>$drawing['alt'],
                'back'=>'/freebies/cozy-bold-coloring-pages/','collection'=>'Cozy Bold Coloring Pages'];
        }
        return null;
    }
    $post=q("SELECT p.id,p.slug,p.locale,p.title,p.content,c.name AS category_name
        FROM blog_posts p LEFT JOIN blog_categories c ON c.id=p.category_id
        WHERE p.id=? AND p.status='published' AND p.published_at<=UTC_TIMESTAMP()",[$id])->fetch();
    if(!$post)return null;
    $image=blog_content_images($post['content'])[$path]??null;
    if(!$image||!blog_image_is_coloring($image,coloring_post_anchor($post)))return null;
    return ['post_id'=>$id,'path'=>$path,'title'=>$image['alt'],'alt'=>$image['alt'],
        'back'=>post_url($post),'collection'=>$post['title']];
}

function coloring_activity_record(array $drawing,string $action): void {
    if(!in_array($action,['download','color'],true))throw new DomainException('Invalid action.');
    $download=$action==='download'?1:0;
    $color=$action==='color'?1:0;
    q('INSERT INTO coloring_activity (post_id,image_path,image_title,download_clicks,color_clicks,last_clicked_at)
      VALUES (?,?,?,?,?,UTC_TIMESTAMP())
      ON DUPLICATE KEY UPDATE image_title=VALUES(image_title),
        download_clicks=download_clicks+VALUES(download_clicks),
        color_clicks=color_clicks+VALUES(color_clicks),last_clicked_at=UTC_TIMESTAMP()',
      [$drawing['post_id'],$drawing['path'],mb_substr($drawing['title'],0,250),$download,$color]);
}
