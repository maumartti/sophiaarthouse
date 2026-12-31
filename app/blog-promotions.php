<?php
declare(strict_types=1);

// Optional per-article metadata. Existing articles without a manifest are unchanged.
function blog_promotion_manifest(array $post): ?array {
    if (($post['locale']??'')!=='en' || !preg_match('/^[a-z0-9-]{1,180}$/D',(string)($post['slug']??''))) return null;
    $file=dirname(__DIR__).'/content/posts/'.$post['slug'].'.json';
    if (is_file($file)) {
        $data=json_decode((string)file_get_contents($file),true);
        if(is_array($data) && ($data['slug']??null)===$post['slug'] && (isset($data['pinterest_covers'])||isset($data['pack_path']))) return $data;
    }
    // Studio collections persist their promotions with the article ID, so slug edits do not break covers.
    if(empty($post['id']))return null;
    // Two independent studios share the same published cover library.
    foreach(['pinterest_collections','pinterest_tutorials'] as $table){
        try {
            $json=q("SELECT manifest_json FROM {$table} WHERE post_id=?",[(int)$post['id']])->fetchColumn();
            if(!is_string($json))continue;
            $data=json_decode($json,true);
            if(!is_array($data)||!isset($data['pinterest_covers']))continue;
            $data['slug']=$post['slug'];
            return $data;
        }catch(PDOException $ex){
            if((string)$ex->getCode()==='42S02'||(int)($ex->errorInfo[1]??0)===1146)continue;
            throw $ex;
        }
    }
    return null;
}
function blog_promotion_pack(array $manifest): string {
    $path=$manifest['pack_path']??'';
    $id=$manifest['pack_id']??null;
    if(is_string($id)&&preg_match('/^[a-f0-9]{32}$/D',$id)&&is_readable('/var/lib/sophiaarthouse/pinterest-ai/collection-'.$id.'.zip')){
        $path='/journal/collection-download.php?id='.$id;
    }elseif(!is_string($path)||!preg_match('~^/assets/freebies/[a-z0-9-]+/[a-z0-9-]+\.zip$~D',$path)||!is_file(dirname(__DIR__).'/dist'.$path))return '';
    $count=(int)($manifest['pack_count']??0);
    $heading=$count>0?'Download all '.$count.' coloring pages':'Download the complete collection';
    return '<section style="margin:36px 0;padding:24px;background:#f4f5ed;border-radius:12px"><h2>'.e($heading).'</h2><p>Get every drawing together in one ZIP file, ready to print.</p><a class="sa-button" href="'.e($path).'" download>Download the complete free pack</a></section>';
}
function blog_promotion_covers(array $manifest,array $post,string $url): string {
    if(empty($manifest['pinterest_covers']) || !isset($_COOKIE['sophia_session'])) return '';
    $user=current_user();
    if(!$user||$user['role']!=='admin') return '';
    $items='';
    foreach($manifest['pinterest_covers'] as $pin) {
        $path=$pin['image']??'';
        $id=$pin['id']??'';
        if(!is_string($path)||cover_url($path)!==$path||!is_file(dirname(__DIR__).'/dist'.$path)||!is_string($id)||!preg_match('/^[a-z0-9_-]+$/D',$id)) continue;
        $title=(string)($pin['title']??$post['title']);
        $description=(string)($pin['description']??'');
        $dest=$url.'?'.http_build_query(['utm_source'=>'pinterest','utm_medium'=>'organic','utm_campaign'=>(string)($manifest['pinterest_campaign']??$post['slug']),'utm_content'=>$id],'','&',PHP_QUERY_RFC3986);
        $share='https://www.pinterest.com/pin/create/button/?'.http_build_query(['url'=>$dest,'media'=>site_url($path),'title'=>$title,'description'=>mb_substr($title.' — '.$description,0,500)],'','&',PHP_QUERY_RFC3986);
        $items.='<div style="width:140px;max-width:100%"><img src="'.e($path).'" alt="'.e($pin['alt']??$title).'" width="120" height="180" loading="lazy" data-pin-nopin="true" style="width:120px;height:180px;object-fit:cover;border-radius:6px"><p style="font-size:12px;line-height:1.35;margin:5px 0">'.e($title).'</p><a href="'.e($share).'" target="_blank" rel="noopener noreferrer" style="display:inline-block;padding:7px 10px;border-radius:6px;background:#bd0022;color:#fff;text-decoration:none;font-size:13px;font-weight:bold">Save on Pinterest</a></div>';
    }
    return $items===''?'':'<section aria-label="Pinterest covers" style="padding:20px 0;border-top:1px solid #ddd;margin:28px 0"><h2>Pinterest covers</h2><p style="font-size:13px">Administrator only · Each pin points to this article.</p><div style="display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start">'.$items.'</div></section>';
}

