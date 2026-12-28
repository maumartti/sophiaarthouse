<?php
declare(strict_types=1);
require_once __DIR__.'/blog.php';
require_once __DIR__.'/pinterest-ai.php';

function is_generated_freebie_slug(mixed $slug): bool {
    return is_string($slug)&&preg_match('/^freebie-[a-z0-9-]{1,170}$/D',$slug)===1;
}
function create_pinterest_freebie_draft(string $title,array $sources,int $author): array {
    $title=trim($title);
    if(mb_strlen($title)<5||mb_strlen($title)>120||preg_match('/[\x00-\x1f\x7f]/',$title))throw new DomainException('Enter a collection title of 5–120 characters.');
    if(count($sources)<1||count($sources)>7)throw new DomainException('Choose 1–7 generated freebies in the batch.');
    $seen=[];$records=[];
    foreach($sources as $id){
        if(!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)||isset($seen[$id]))throw new DomainException('Choose distinct generated freebies.');
        $seen[$id]=true;
        $file='/var/lib/sophiaarthouse/pinterest-ai/'.$id.'.json';
        $image=config()['public_upload_dir'].'/'.$id.'.jpg';
        if(!is_file($file)||!is_file($image))throw new DomainException('A selected freebie is missing from the library.');
        $record=json_decode((string)file_get_contents($file),true,32,JSON_THROW_ON_ERROR);
        if(($record['variant']??'')!=='freebie'||($record['id']??'')!==$id||!pinterest_ai_is_freebie((string)($record['theme']??'')))throw new DomainException('Only original freebies can be included in a free collection.');
        $subject=trim((string)($record['subject']??''));
        $subject=str_replace(['[',']','(',')'], '',$subject);
        $subject=preg_replace('/[\x00-\x1f\x7f]/',' ',$subject);
        $records[]=['path'=>'/uploads/blog/'.$id.'.jpg','subject'=>$subject,'alt'=>mb_substr($subject.' — '.pinterest_ai_freebie_themes()[$record['theme']]['title'],0,240)];
    }
    $ids=array_keys($seen);sort($ids);
    $slug='freebie-'.substr(blog_slug($title),0,110).'-'.substr(hash('sha256',implode(',',$ids)),0,12);
    $existing=q("SELECT id,status FROM blog_posts WHERE locale='en' AND slug=?",[$slug])->fetch();
    if($existing)return ['edit_url'=>'/admin/?tab=edit&id='.$existing['id'],'status'=>$existing['status'],'slug'=>$slug];
    $count=count($records);
    $excerpt='Explore '.$count.' original printable '.($count===1?'design':'designs').' in this free collection from Sophia Art House. Preview the artwork and get the complete set by email.';
    $content="Sometimes a small creative project is all you need to make an afternoon feel a little different. Browse the printable designs below and choose the ones you would like to use.\n\n## How to get your free set\n\nEnter your email address above to receive the complete set in one ZIP download. Extract the files and print the designs on A4 or US Letter paper using portrait orientation and Fit to page.\n\n";
    foreach($records as $r)$content.="### ".$r['subject']."\n\n![".$r['alt']."](".$r['path'].")\n\n";
    $content.="## A note about using these printables\n\nThese original designs are free for personal and classroom use. Please do not sell or redistribute the original files. Enjoy making them your own!";
    $category=freebies_category_id();
    q("INSERT INTO blog_posts(category_id,locale,translation_key,slug,title,excerpt,content,cover_image,cover_alt,seo_title,seo_description,status,author_id) VALUES (?,'en',?,?,?,?,?,?,?,?,?,'draft',?)",
        [$category,uuid4(),$slug,$title,$excerpt,$content,$records[0]['path'],$records[0]['alt'],$title,mb_substr($excerpt,0,160),$author]);
    return ['edit_url'=>'/admin/?tab=edit&id='.(int)db()->lastInsertId(),'status'=>'draft','slug'=>$slug];
}
function published_freebie_source_map(): array {
    $map=[];
    $rows=q("SELECT p.locale,p.slug,p.content FROM blog_posts p JOIN blog_categories c ON c.id=p.category_id WHERE c.slug='freebies' AND p.locale='en' AND p.slug LIKE 'freebie-%' AND p.status='published' AND p.published_at<=UTC_TIMESTAMP() ORDER BY p.published_at DESC LIMIT 300")->fetchAll();
    foreach($rows as $p)foreach(blog_content_images($p['content']) as $image){
        if(preg_match('~^/uploads/blog/([a-f0-9]{32})\.jpg$~D',$image['path'],$m)&&!isset($map[$m[1]]))$map[$m[1]]=site_url(post_url($p));
    }
    return $map;
}
function generated_freebie_post(mixed $slug): ?array {
    if(!is_generated_freebie_slug($slug))return null;
    $p=q("SELECT p.* FROM blog_posts p JOIN blog_categories c ON c.id=p.category_id WHERE c.slug='freebies' AND p.locale='en' AND p.slug=? AND p.status='published' AND p.published_at<=UTC_TIMESTAMP()",[$slug])->fetch();
    return $p?:null;
}
function generated_freebie_files(array $post): array {
    $files=[];$total=0;
    foreach(blog_content_images($post['content']) as $img){
        if(!preg_match('~^/uploads/blog/([a-f0-9]{32})\.jpg$~D',$img['path'],$m))continue;
        $file=config()['public_upload_dir'].'/'.$m[1].'.jpg';
        $size=is_file($file)?filesize($file):false;
        if($size===false||$size<1||$size>5*1024*1024)return [];
        $total+=$size;
        $name=blog_slug(mb_substr($img['alt'],0,75));
        $files[]=['file'=>$file,'name'=>sprintf('%02d-%s.jpg',count($files)+1,$name)];
    }
    return count($files)<=7&&$total<=35*1024*1024?$files:[];
}
function generated_freebie_available(array $post): bool {
    $c=config();
    return class_exists('ZipArchive')&&!empty($c['mail_enabled'])&&filter_var($c['mail_from']??'',FILTER_VALIDATE_EMAIL)&&count(generated_freebie_files($post))>0;
}
function generated_freebie_signature(string $slug,string $expires): string {
    return hash_hmac('sha256','generated-freebie|'.$slug.'|'.$expires,config()['app_key']);
}
function generated_freebie_url(string $slug): string {
    $expires=(string)(time()+30*86400);
    return site_url('/newsletter/freebie-pack.php?slug='.rawurlencode($slug).'&expires='.$expires.'&signature='.generated_freebie_signature($slug,$expires));
}
function generated_freebie_authorized(mixed $slug,mixed $expires,mixed $signature): bool {
    return is_generated_freebie_slug($slug)&&is_string($expires)&&preg_match('/^[0-9]{1,12}$/D',$expires)&&
        (int)$expires>=time()&&(int)$expires<=time()+30*86400&&is_string($signature)&&preg_match('/^[a-f0-9]{64}$/D',$signature)&&
        hash_equals(generated_freebie_signature($slug,$expires),$signature);
}
function generated_freebie_form(array $post): string {
    $ready=generated_freebie_available($post);$disabled=$ready?'':' disabled';
    $count=count(generated_freebie_files($post));
    return '<section class="sa-free-pack" id="freebie-pack" aria-labelledby="freebie-pack-title"><h2 id="freebie-pack-title">Get the complete free printable set</h2><p>Enter your email and receive '.e($count).' printable '.($count===1?'design':'designs').' together in one ZIP download.</p>'
        .'<form method="post" action="/newsletter/">'.($ready?csrf_field():'').'<input type="hidden" name="action" value="subscribe"><input type="hidden" name="lang" value="en"><input type="hidden" name="pack" value="'.e($post['slug']).'">'
        .'<label class="sa-field">Email address<input type="email" name="email" placeholder="Your email address" required maxlength="254" autocomplete="email"'.$disabled.'></label><label class="sa-pack-consent"><input type="checkbox" name="consent" value="yes" required'.$disabled.'><span>Send me the free set and occasional emails from Sophia Art House. I can unsubscribe anytime.</span></label>'
        .'<button class="sa-button sa-wide" type="submit"'.$disabled.'>Subscribe &amp; send me the free set</button><p class="sa-pack-privacy"><a href="/account/privacy.php">Privacy notice</a></p>'.($ready?'':'<p role="status" class="sa-pack-pending">Email delivery is coming soon.</p>').'</form></section>';
}
