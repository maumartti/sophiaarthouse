<?php
declare(strict_types=1);
require_once __DIR__.'/blog.php';
require_once __DIR__.'/pinterest-ai.php';

function product_previews_ready(): bool {
    try { q('SELECT product_id FROM pinterest_product_previews LIMIT 1'); return true; }
    catch(Throwable $ex) { log_failure($ex); return false; }
}
function preview_product_path(string $slug): string {
    return '/art/preview.php?slug='.rawurlencode($slug);
}
function preview_product_categories(string $theme): array {
    return match($theme) {
        'botanical'=>['vintage-botanical-prints','botanical-art-prints','vintage-art-prints'],
        'botanical-drawing'=>['botanical-art-prints','vintage-botanical-prints'],
        'botanical-monochrome'=>['black-and-white-art-prints','botanical-art-prints'],
        'floral'=>['botanical-art-prints','vintage-art-prints'],
        'landscape'=>['landscape-art-prints'],
        'abstract'=>['abstract-art-prints'],
        'minimalist'=>['minimalist-art-prints'],
        default=>['vintage-art-prints'],
    };
}
// These are constrained paths, not URLs taken from a request or stored JSON.
function preview_product_image(string $id): ?string {
    if (!preg_match('/^[a-f0-9]{32}$/D',$id)) return null;
    return is_file(config()['public_upload_dir'].'/'.$id.'.jpg') ? '/uploads/blog/'.$id.'.jpg' : null;
}
function preview_product_mockup(string $id,string $room='living-room'): ?string {
    return preview_product_image(pinterest_ai_mockup_id($id,$room));
}
function preview_product_from_row(array $p): ?array {
    $image=preview_product_image($p['source_id']);
    if (!$image || $p['preview_image']!==$image) return null;
    return [
        'slug'=>$p['slug'],'name'=>$p['title'],'description'=>$p['description']??'',
        'style'=>'Art print','price'=>((int)$p['price_cents'])/100,
        'currency'=>$p['currency'],'categories'=>array_values(array_filter(explode(',',$p['category_slugs']??''))),
        'format'=>'digital-preview','aspect'=>'portrait','width'=>1024,'height'=>1536,
        'image'=>$image,'mockup'=>preview_product_mockup($p['source_id']),'bedroom_mockup'=>preview_product_mockup($p['source_id'],'bedroom'),
        'url'=>preview_product_path($p['slug']),'updated_at'=>$p['updated_at'],
    ];
}
function preview_product_query(string $filter='',array $args=[],int $limit=1000): array {
    $limit=max(1,min(1000,$limit));
    $sql="SELECT p.slug,p.title,p.description,p.price_cents,p.currency,p.preview_image,p.updated_at,pr.source_id,
        (SELECT GROUP_CONCAT(c.slug ORDER BY c.slug SEPARATOR ',') FROM product_category pc JOIN product_categories c ON c.id=pc.category_id WHERE pc.product_id=p.id) AS category_slugs
        FROM pinterest_product_previews pr JOIN products p ON p.id=pr.product_id
        WHERE pr.visible=1 AND p.status='draft' AND p.kind='digital_print' AND p.currency='USD' ".$filter." ORDER BY pr.published_at DESC,p.id DESC LIMIT ".$limit;
    $rows=q($sql,$args)->fetchAll();
    $result=[];foreach($rows as $p) { $v=preview_product_from_row($p); if($v)$result[]=$v; }
    return $result;
}
function preview_products(): array { return preview_product_query(); }
function preview_product(string $slug): ?array {
    if(!preg_match('/^[a-z0-9-]{1,180}$/D',$slug))return null;
    return preview_product_query(' AND p.slug=?',[$slug],1)[0]??null;
}
function preview_product_map(): array {
    if(!product_previews_ready())return [];
    $map=[];
    foreach(q("SELECT pr.source_id,p.slug FROM pinterest_product_previews pr JOIN products p ON p.id=pr.product_id WHERE pr.visible=1 AND p.status='draft'")->fetchAll() as $r) {
        if(preview_product_image($r['source_id'])) $map[$r['source_id']]=site_url(preview_product_path($r['slug']));
    }
    return $map;
}
function publish_pinterest_product(string $source): array {
    if(!preg_match('/^[a-f0-9]{32}$/D',$source))throw new DomainException('Invalid source artwork.');
    if(!product_previews_ready())throw new DomainException('Install the product preview database table first.');
    // Only the administrator may select a saved standalone artwork, never an
    // arbitrary upload path, mockup, or another remote URL.
    $private='/var/lib/sophiaarthouse/pinterest-ai';
    $path=$private.'/'.$source.'.json';
    $image=preview_product_image($source);
    if(!$image || !is_file($path))throw new DomainException('Source artwork not found.');
    $art=json_decode((string)file_get_contents($path),true);
    if(!is_array($art)||($art['variant']??'')!=='artwork'||($art['id']??'')!==$source)throw new DomainException('Choose the original artwork, not the mockup.');
    $theme=(string)($art['theme']??'illustration');
    $title=trim((string)($art['subject']??''));
    if(!$title)throw new DomainException('Missing artwork title.');
    $title=mb_substr($title,0,210);
    $slug=substr(blog_slug($title),0,120).'-'.$source;
    $description=mb_substr((string)($art['description']??''),0,2000);
    $categories=preview_product_categories($theme);
    $all=json_decode((string)file_get_contents(dirname(__DIR__).'/catalog.json'),true,512,JSON_THROW_ON_ERROR);
    $names=[];foreach($all['categories'] as $category)$names[$category['slug']]=$category['name'];
    $pdo=db();
    $pdo->beginTransaction();
    try {
        $existing=q("SELECT p.slug,p.status,pr.visible FROM pinterest_product_previews pr JOIN products p ON p.id=pr.product_id WHERE pr.source_id=? FOR UPDATE",[$source])->fetch();
        if($existing){
            if($existing['status']!=='draft')throw new DomainException('This product already exists and is no longer a draft preview.');
            q("UPDATE pinterest_product_previews SET visible=1 WHERE source_id=?",[$source]);
            $slug=$existing['slug'];
        } else {
            q("INSERT INTO products (slug,title,description,kind,status,price_cents,currency,preview_image) VALUES (?,?,?,'digital_print','draft',699,'USD',?)",[$slug,$title,$description,$image]);
            $id=(int)$pdo->lastInsertId();
            q("INSERT INTO pinterest_product_previews (product_id,source_id) VALUES (?,?)",[$id,$source]);
            foreach($categories as $cat) {
                if(!isset($names[$cat]))continue;
                q("INSERT INTO product_categories (slug,name) VALUES (?,?) ON DUPLICATE KEY UPDATE slug=slug",[$cat,$names[$cat]]);
                q("INSERT INTO product_category (product_id,category_id) SELECT ?,id FROM product_categories WHERE slug=?",[$id,$cat]);
            }
            q("INSERT INTO product_translations (product_id,locale,title,description,seo_title,seo_description) VALUES (?,'en',?,?,?,?)",[$id,$title,$description,mb_substr($title.' | Wall Art Print',0,240),mb_substr($description,0,320)]);
        }
        $pdo->commit();
    } catch(Throwable $ex) {
        if($pdo->inTransaction())$pdo->rollBack();
        throw $ex;
    }
    return ['url'=>site_url(preview_product_path($slug)),'source_id'=>$source];
}
