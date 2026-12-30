<?php
declare(strict_types=1);
require_once __DIR__.'/blog.php';

function drawing_library_ready(): bool {
    static $ready=null;
    if($ready!==null)return $ready;
    try { q('SELECT 1 FROM drawing_library LIMIT 1'); return $ready=true; }
    catch(PDOException $ex) {
        if((string)$ex->getCode()==='42S02' || (int)($ex->errorInfo[1]??0)===1146)return $ready=false;
        throw $ex;
    }
}
function drawing_library_text(mixed $value,int $max): string {
    return mb_substr(trim(preg_replace('/\s+/u',' ',is_string($value)?$value:'')??''),0,$max);
}
function drawing_library_metadata(array $data,bool $classified=true): array {
    $v=['title'=>drawing_library_text($data['title']??'',240),'alt'=>drawing_library_text($data['alt']??'',250),
        'category'=>drawing_library_text($data['category']??'',100),'subcategory'=>drawing_library_text($data['subcategory']??'',100),
        'style'=>drawing_library_text($data['style']??'',120)];
    if($v['title']===''||$v['alt']===''||$v['category']===''||$v['subcategory']==='' ||
        ($classified && (strcasecmp($v['category'],'Unclassified')===0 || strcasecmp($v['subcategory'],'Unclassified')===0))) {
        throw new DomainException('Enter a title, alt text, category and subcategory.');
    }
    return $v;
}
function drawing_library_valid_path(mixed $path): bool {
    if(!is_string($path)||$path===''||strlen($path)>255||cover_url($path)!==$path)return false;
    $file=dirname(__DIR__).'/dist'.$path;
    return is_file($file) && @getimagesize($file)!==false;
}
function drawing_library_insert(string $path,array $data,bool $ignoreExisting=false): void {
    if(!drawing_library_valid_path($path))throw new DomainException('The drawing must be a valid local image.');
    $v=drawing_library_metadata($data,!$ignoreExisting);
    q('INSERT INTO drawing_library(path,title,alt,category,subcategory,style) VALUES (?,?,?,?,?,?)'.($ignoreExisting?' ON DUPLICATE KEY UPDATE path=path':''),
        [$path,$v['title'],$v['alt'],$v['category'],$v['subcategory'],$v['style']]);
}
function drawing_library_register_missing(string $body): void {
    foreach(blog_content_images($body) as $image) {
        if(!$image['download']||!drawing_library_valid_path($image['path']))continue;
        $alt=drawing_library_text($image['alt'],250);
        if($alt==='')continue;
        drawing_library_insert($image['path'],['title'=>drawing_library_text($alt,240),'alt'=>$alt,'category'=>'Unclassified','subcategory'=>'Unclassified'],true);
    }
}
function drawing_library_seed(): int {
    $count=0;
    foreach(glob(dirname(__DIR__).'/content/drawings/*.json')?:[] as $file) {
        $rows=json_decode((string)file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
        if(!is_array($rows)||!array_is_list($rows))throw new RuntimeException('Invalid drawing manifest: '.basename($file));
        foreach($rows as $data) {
            if(!is_array($data))throw new RuntimeException('Invalid drawing record.');
            drawing_library_metadata($data,true);
            if(!drawing_library_valid_path($data['path']??null))throw new RuntimeException('Drawing asset missing: '.($data['path']??''));
            drawing_library_insert($data['path'],$data,true);
            ++$count;
        }
    }
    return $count;
}
function drawing_library_usage(array $paths): array {
    if(!$paths)return [];
    $usage=array_fill_keys($paths,[]);
    $posts=q("SELECT id,locale,slug,title,status,content FROM blog_posts WHERE content LIKE ?",['%![%']);
    while($post=$posts->fetch()) {
        foreach(blog_content_images($post['content']) as $path=>$img) {
            if(array_key_exists($path,$usage))$usage[$path][]=['id'=>$post['id'],'locale'=>$post['locale'],'slug'=>$post['slug'],'title'=>$post['title'],'status'=>$post['status']];
        }
    }
    return $usage;
}
function drawing_library_markdown(array $drawing): string {
    $alt=str_replace(['[',']'],['(',')'],drawing_library_text($drawing['alt'],250));
    return '!['.$alt.']('.$drawing['path'].') {download}';
}
