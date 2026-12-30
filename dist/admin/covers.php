<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/cover-library.php';
try {
    require_admin();
    $ready=cover_library_ready();
    $status=is_string($_GET['status']??null)&&in_array($_GET['status'],['all','pending','used'],true)?$_GET['status']:'all';
    $article=max(0,(int)($_GET['article']??0));
    $search=mb_substr(trim(is_string($_GET['q']??null)?$_GET['q']:''),0,150);
    $page=max(1,min(10000,(int)($_GET['page']??1)));
    $link=static fn(array $extra=[]): string=>'/admin/covers.php?'.http_build_query(array_merge(['status'=>$status,'article'=>$article,'q'=>$search,'page'=>$page],$extra),'','&',PHP_QUERY_RFC3986);
    $error='';$notice=take_flash();
    if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
        verify_csrf();
        try{
            if(!$ready)throw new DomainException('Install cover usage tracking first.');
            $action=$_POST['action']??null;
            $key=$_POST['cover_key']??null;
            if(!in_array($action,['used','pending'],true)||!is_string($key))throw new DomainException('Invalid cover action.');
            cover_library_set_used((int)($_POST['post_id']??0),$key,$action==='used');
            flash($action==='used'?'Cover marked as used.':'Cover marked as pending.');
            redirect($link());
        }catch(DomainException $ex){$error=$ex->getMessage();}
    }

    $all=cover_library_all();
    $articles=[];$usedCount=0;
    foreach($all as $item){
        $articles[$item['post_id']]=$item['post_title'];
        if($item['used_at']!==null)++$usedCount;
    }
    asort($articles,SORT_NATURAL|SORT_FLAG_CASE);
    $rows=array_values(array_filter($all,static function(array $item)use($status,$article,$search): bool{
        if($article&&$item['post_id']!==$article)return false;
        if($status==='used'&&$item['used_at']===null)return false;
        if($status==='pending'&&$item['used_at']!==null)return false;
        if($search!==''&&mb_stripos($item['title'].' '.$item['post_title'].' '.$item['description'],$search)===false)return false;
        return true;
    }));
    // Pending covers first, with the most recently published articles first within each group.
    $rows=array_merge(array_values(array_filter($rows,fn($item)=>$item['used_at']===null)),array_values(array_filter($rows,fn($item)=>$item['used_at']!==null)));
    $count=count($rows);$perPage=48;
    $page=min($page,max(1,(int)ceil($count/$perPage)));
    $visible=array_slice($rows,($page-1)*$perPage,$perPage);

    page_start('Covers');
    ?>
    <link rel="stylesheet" href="/admin/covers.css">
    <nav class="sa-nav">
        <a href="/admin/">Overview</a>
        <a href="/admin/?tab=posts">Blog posts</a>
        <a href="/admin/?tab=users">Users</a>
        <a href="/admin/?tab=newsletter">Newsletter</a>
        <a href="/admin/drawing-library.php">Drawing library</a>
        <a class="active" href="/admin/covers.php" aria-current="page">Covers</a>
        <a href="/admin/pinterest.php">Pinterest</a>
    </nav>
    <div class="cover-heading"><h1>Covers</h1><p>Promotional covers and article cover images from published blog posts.</p></div>
    <?php message($notice);message($error,'error'); ?>
    <?php if(!$ready): ?>
      <div class="sa-message">Install usage tracking with <code>php8.3 bin/install-cover-library.php</code>. Cover previews are available now; status changes will be enabled after installation.</div>
    <?php endif; ?>
    <div class="cover-stats">
        <a class="sa-stat<?= $status==='all'?' cover-stat-active':'' ?>" href="<?=e($link(['status'=>'all','page'=>1,'article'=>0,'q'=>'']))?>">All covers<strong><?=count($all)?></strong></a>
        <?php if($ready): ?>
            <a class="sa-stat<?= $status==='pending'?' cover-stat-active':'' ?>" href="<?=e($link(['status'=>'pending','page'=>1,'article'=>0,'q'=>'']))?>">Pending<strong><?=count($all)-$usedCount?></strong></a>
            <a class="sa-stat<?= $status==='used'?' cover-stat-active':'' ?>" href="<?=e($link(['status'=>'used','page'=>1,'article'=>0,'q'=>'']))?>">Used<strong><?=$usedCount?></strong></a>
        <?php endif; ?>
    </div>
    <section class="sa-card cover-controls">
        <form method="get" action="/admin/covers.php" class="cover-filters">
            <label class="sa-field">Article
                <select name="article"><option value="0">All articles</option>
                <?php foreach($articles as $id=>$title): ?>
                    <option value="<?=(int)$id?>"<?=$article===(int)$id?' selected':''?>><?=e($title)?></option>
                <?php endforeach; ?>
                </select>
            </label>
            <label class="sa-field">Status<select name="status">
                <?php foreach(['all'=>'All','pending'=>'Pending','used'=>'Used'] as $value=>$label): ?>
                    <option value="<?=e($value)?>"<?=$status===$value?' selected':''?>><?=e($label)?></option>
                <?php endforeach; ?>
            </select></label>
            <label class="sa-field">Search<input type="search" name="q" value="<?=e($search)?>" placeholder="Cover or article title"></label>
            <button class="sa-button" type="submit">Filter</button>
            <a class="sa-link" href="/admin/covers.php">Clear</a>
        </form>
        <p class="cover-note"><?=e($count)?> cover<?=$count===1?'':'s'?> found. Mark a cover as used after publishing it on Pinterest.</p>
    </section>
    <?php if(!$visible): ?>
        <section class="sa-card"><p>No covers match these filters.</p></section>
    <?php else: ?>
        <div class="cover-grid">
        <?php foreach($visible as $item): $isUsed=$item['used_at']!==null; ?>
            <article class="cover-card sa-card">
                <div class="cover-card-top">
                    <span class="cover-kind"><?=e($item['kind'])?></span>
                    <?php if($ready): ?><span class="cover-badge <?=$isUsed?'cover-used':'cover-pending'?>"><?=$isUsed?'Used':'Pending'?></span><?php endif; ?>
                </div>
                <a class="cover-preview" href="<?=e($item['image'])?>" target="_blank" rel="noopener noreferrer" aria-label="<?=e('Open image: '.$item['title'])?>">
                    <img src="<?=e($item['image'])?>" alt="<?=e($item['alt'])?>" loading="lazy" decoding="async" width="120" height="180">
                </a>
                <h2><?=e($item['title'])?></h2>
                <a class="cover-article" href="<?=e($item['article_url'])?>" target="_blank" rel="noopener noreferrer"><?=e($item['post_title'])?> <span aria-hidden="true">↗</span></a>
                <?php if($ready&&$isUsed): ?>
                    <p class="cover-date">Used <?=e((new DateTimeImmutable($item['used_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Cancun'))->format('M j, Y · H:i'))?> (Cancún)</p>
                <?php endif; ?>
                <div class="cover-actions">
                    <a class="cover-pin" href="<?=e($item['share_url'])?>" target="_blank" rel="noopener noreferrer">Save on Pinterest</a>
                    <?php if($ready): ?>
                        <form method="post" action="<?=e($link(['page'=>$page]))?>">
                            <?=csrf_field()?><input type="hidden" name="post_id" value="<?=(int)$item['post_id']?>">
                            <input type="hidden" name="cover_key" value="<?=e($item['key'])?>">
                            <input type="hidden" name="action" value="<?=$isUsed?'pending':'used'?>">
                            <button type="submit" class="cover-toggle <?=$isUsed?'cover-reset':'cover-mark'?>"><?=$isUsed?'Mark as pending':'Mark as used'?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
        <nav class="sa-pagination">
            <?php if($page>1): ?><a class="sa-link" href="<?=e($link(['page'=>$page-1]))?>">Previous</a><?php endif; ?>
            <?php if($page*$perPage<$count): ?><a class="sa-link" href="<?=e($link(['page'=>$page+1]))?>">Next</a><?php endif; ?>
        </nav>
    <?php endif; ?>
    <?php page_end();
}catch(Throwable $ex){service_error($ex);}
