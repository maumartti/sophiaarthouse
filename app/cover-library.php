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
    $ready=cover_library_ready();
    if($ready){
        foreach(q('SELECT post_id,cover_key,used_at FROM blog_pinterest_cover_usage WHERE used_at IS NOT NULL')->fetchAll() as $row)
            $usage[(int)$row['post_id']][$row['cover_key']]=$row['used_at'];
    }
    $posts=q("SELECT id,title,slug,locale,excerpt,cover_image,cover_alt,published_at FROM blog_posts WHERE status='published' AND published_at<=UTC_TIMESTAMP() ORDER BY published_at DESC,id DESC");
    $result=[];
    while($post=$posts->fetch()){
        foreach(cover_library_items($post) as $item){
            $item['used_at']=$usage[$item['post_id']][$item['key']]??null;
            $item['published_at']=$post['published_at'];
            $result[]=$item;
        }
    }
    return $ready?cover_library_recommendations($result,$usage):$result;
}

// The existing used_at history is the source of truth. A deterministic
// pseudorandom delay is derived from the article and most recent use event,
// so a reload never moves a due date or changes the chosen cover.
function cover_library_delay(int $usedCount,string $seed): int {
    if($usedCount<1)return 0;
    [$min,$max]=match($usedCount){1=>[3,10],2=>[5,12],default=>[10,20]};
    return $min+((int)hexdec(substr(hash('sha256','cover-delay-v1|'.$seed),0,8))%($max-$min+1));
}

function cover_library_recommendations(array $items,array $usage,?DateTimeImmutable $today=null): array {
    $tz=new DateTimeZone('America/Cancun');
    $utc=new DateTimeZone('UTC');
    $today=($today??new DateTimeImmutable('now',$tz))->setTimezone($tz)->format('Y-m-d');
    $pending=[];
    foreach($items as $i=>&$item){
        $item['recommended']=false;
        $item['next_candidate']=false;
        $item['recommendation_date']=null;
        if($item['used_at']===null)$pending[(int)$item['post_id']][]=$i;
    }
    unset($item);
    foreach($pending as $postId=>$indices){
        // Include past pins even if their cover asset was later removed.
        $history=array_values(array_filter($usage[$postId]??[],static fn($date)=>is_string($date)&&$date!==''));
        $count=count($history);
        $anchor=$count?max($history):(string)$items[$indices[0]]['published_at'];
        $seed=$postId.'|'.$count.'|'.$anchor;
        $base=(new DateTimeImmutable($anchor,$utc))->setTimezone($tz)->setTime(0,0);
        $date=$base->modify('+'.cover_library_delay($count,$seed).' days')->format('Y-m-d');
        // Exactly one pending cover per article, stable until use/undo.
        usort($indices,static function(int $a,int $b)use($items,$seed): int {
            return strcmp(hash('sha256','cover-choice-v1|'.$seed.'|'.$items[$a]['key']),hash('sha256','cover-choice-v1|'.$seed.'|'.$items[$b]['key']));
        });
        foreach($indices as $position=>$i){
            $items[$i]['recommendation_date']=$date;
            $items[$i]['next_candidate']=$position===0;
            $items[$i]['recommended']=$position===0&&$date<=$today;
        }
    }
    return $items;
}
function cover_library_recommendation_label(array $item): string {
    if($item['used_at']!==null||empty($item['recommendation_date']))return '';
    $date=(new DateTimeImmutable($item['recommendation_date'],new DateTimeZone('America/Cancun')))->format('M j, Y');
    if(!empty($item['recommended']))return 'Recommended today · eligible since '.$date;
    if(!empty($item['next_candidate']))return 'Next recommended: '.$date.' (Cancún)';
    return 'Waiting for the next pin from this article.';
}
function cover_library_recommendation_state(array $item): array {
    return ['recommended'=>!empty($item['recommended']),'next_candidate'=>!empty($item['next_candidate']),
        'label'=>cover_library_recommendation_label($item)];
}

function cover_library_read_state(int $postId,string $key): ?string {
    $row=q('SELECT used_at FROM blog_pinterest_cover_usage WHERE post_id=? AND cover_key=?',[$postId,$key])->fetch();
    return $row&&$row['used_at']!==null?(string)$row['used_at']:null;
}

function cover_library_set_used(int $postId,string $key,bool $used): array {
    if($postId<1||!preg_match('/^[a-f0-9]{64}$/D',$key))throw new DomainException('Invalid cover.');
    $post=q("SELECT id,title,slug,locale,excerpt,cover_image,cover_alt FROM blog_posts WHERE id=? AND status='published' AND published_at<=UTC_TIMESTAMP()",[$postId])->fetch();
    if(!$post||!isset(cover_library_items($post)[$key]))throw new DomainException('This cover is no longer available.');
    $before=cover_library_read_state($postId,$key);
    if($used){
        q('INSERT INTO blog_pinterest_cover_usage(post_id,cover_key,used_at) VALUES (?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE used_at=COALESCE(used_at,UTC_TIMESTAMP())',[$postId,$key]);
    }else{
        q('UPDATE blog_pinterest_cover_usage SET used_at=NULL WHERE post_id=? AND cover_key=?',[$postId,$key]);
    }
    // Do not report success based only on an INSERT/UPDATE completing.
    $after=cover_library_read_state($postId,$key);
    if(($after!==null)!==$used)throw new DomainException('The database did not retain the requested cover status. Please reload and try again.');
    return ['used_at'=>$after,'used'=>$after!==null,'changed'=>($before!==null)!==($after!==null)];
}

function cover_library_stats(array $all): array {
    $used=0;$recommended=0;
    foreach($all as $item){if($item['used_at']!==null)++$used;if(!empty($item['recommended']))++$recommended;}
    return ['all'=>count($all),'pending'=>count($all)-$used,'used'=>$used,'recommended'=>$recommended];
}
function cover_library_matches(array $item,string $status,int $article,string $search): bool {
    if($article&&$item['post_id']!==$article)return false;
    if($status==='recommended'&&empty($item['recommended']))return false;
    if($status==='used'&&$item['used_at']===null)return false;
    if($status==='pending'&&$item['used_at']!==null)return false;
    if($search!==''&&mb_stripos($item['title'].' '.$item['post_title'].' '.$item['description'],$search)===false)return false;
    return true;
}
function cover_library_used_label(?string $usedAt): string {
    return $usedAt===null?'':'Used '.(new DateTimeImmutable($usedAt,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Cancun'))->format('M j, Y · H:i').' (Cancún)';
}

