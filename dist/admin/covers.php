<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/cover-library.php';
try {
    require_admin();
    $ready=cover_library_ready();
    $status=is_string($_GET['status']??null)&&in_array($_GET['status'],['recommended','all','pending','used'],true)?$_GET['status']:($ready?'recommended':'all');
    if(!$ready&&$status==='recommended')$status='all';
    $article=max(0,(int)($_GET['article']??0));
    $search=mb_substr(trim(is_string($_GET['q']??null)?$_GET['q']:''),0,150);
    $page=max(1,min(10000,(int)($_GET['page']??1)));
    $link=static fn(array $extra=[]): string=>'/admin/covers.php?'.http_build_query(array_merge(['status'=>$status,'article'=>$article,'q'=>$search,'page'=>$page],$extra),'','&',PHP_QUERY_RFC3986);
    $error='';$notice=take_flash();
    header('Cache-Control: private, no-store, max-age=0');
    header('Pragma: no-cache');
    if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
        $json=($_POST['response']??null)==='json';
        if($json)header('Content-Type: application/json; charset=utf-8');
        verify_csrf();
        try{
            if(!$ready)throw new DomainException('Install cover usage tracking first.');
            $action=$_POST['action']??null;
            $key=$_POST['cover_key']??null;
            if(!in_array($action,['used','pending'],true)||!is_string($key))throw new DomainException('Invalid cover action.');
            $postId=(int)($_POST['post_id']??0);
            $state=cover_library_set_used($postId,$key,$action==='used');
            $all=cover_library_all();
            $actual=null;
            foreach($all as $item)if($item['post_id']===$postId&&$item['key']===$key){$actual=$item;break;}
            // Verify the same fresh catalog read used for the counters and visible card.
            if($actual===null||($actual['used_at']!==null)!==($action==='used'))
                throw new DomainException('The status could not be confirmed in the cover list. Reload and check the cover.');
            $stats=cover_library_stats($all);
            $label=$action==='used'?'used':'pending';
            $message=($state['changed']?'Cover marked as ':'Cover was already ').$label.'. Pending: '.$stats['pending'].' · Used: '.$stats['used'].'.';
            $schedule=[];
            foreach($all as $item){
                if($item['post_id']!==$postId)continue;
                $schedule[$item['key']]=cover_library_recommendation_state($item);
                if($state['changed']&&$action==='used'&&!empty($item['next_candidate'])){
                    $message.=' Next recommended pin for this article: '.(new DateTimeImmutable($item['recommendation_date'],new DateTimeZone('America/Cancun')))->format('M j, Y').' (Cancún).';
                }
            }
            if($json){
                $matched=count(array_filter($all,fn($item)=>cover_library_matches($item,$status,$article,$search)));
                echo json_encode(['ok'=>true,'message'=>$message,'post_id'=>$postId,'cover_key'=>$key,'used'=>$actual['used_at']!==null,'used_label'=>cover_library_used_label($actual['used_at']),'counts'=>$stats,'schedule'=>$schedule,'matched'=>$matched,'matches_filter'=>cover_library_matches($actual,$status,$article,$search)],JSON_THROW_ON_ERROR);exit;
            }
            flash($message);
            redirect($link());
        }catch(DomainException $ex){
            if($json){http_response_code(422);echo json_encode(['ok'=>false,'error'=>$ex->getMessage()]);exit;}
            $error=$ex->getMessage();
        }catch(Throwable $ex){
            if($json){log_failure($ex);http_response_code(503);echo json_encode(['ok'=>false,'error'=>'The database status could not be confirmed. Reload before trying again.']);exit;}
            throw $ex;
        }
    }

    $all=cover_library_all();
    $stats=cover_library_stats($all);
    $articles=[];
    foreach($all as $item)$articles[$item['post_id']]=$item['post_title'];
    asort($articles,SORT_NATURAL|SORT_FLAG_CASE);
    $rows=array_values(array_filter($all,fn(array $item)=>cover_library_matches($item,$status,$article,$search)));
    // Pending covers first, with the most recently published articles first within each group.
    $rows=array_merge(array_values(array_filter($rows,fn($item)=>$item['used_at']===null)),array_values(array_filter($rows,fn($item)=>$item['used_at']!==null)));
    if($status==='recommended'){
        // Oldest due first; mix articles with equal due dates reproducibly.
        usort($rows,static fn(array $a,array $b):int=>strcmp($a['recommendation_date'],$b['recommendation_date'])
            ?:strcmp(hash('sha256',$a['post_id'].'|'.$a['recommendation_date']),hash('sha256',$b['post_id'].'|'.$b['recommendation_date'])));
    }
    $count=count($rows);$perPage=48;
    $page=min($page,max(1,(int)ceil($count/$perPage)));
    $visible=array_slice($rows,($page-1)*$perPage,$perPage);

    page_start('Covers');
    ?>
    <link rel="stylesheet" href="/admin/covers.css?v=3">
    <link rel="stylesheet" href="/assets/pin-metadata.css?v=1">
    <nav class="sa-nav">
        <a href="/admin/">Overview</a>
        <a href="/admin/?tab=posts">Blog posts</a>
        <a href="/admin/?tab=users">Users</a>
        <a href="/admin/?tab=newsletter">Newsletter</a>
        <a href="/admin/drawing-library.php">Drawing library</a>
        <a class="active" href="/admin/covers.php" aria-current="page">Covers</a>
        <a href="/admin/pinterest.php">Pinterest</a><a href="/admin/pinterest2.php">Pinterest 2</a>
    </nav>
    <div class="cover-heading"><h1>Covers</h1><p>Promotional covers and article cover images from published blog posts.</p></div>
    <?php message($notice);message($error,'error'); ?>
    <div id="cover-feedback" class="sa-message" role="status" aria-live="polite" hidden></div>
    <?php if(!$ready): ?>
      <div class="sa-message">Install usage tracking with <code>php8.3 bin/install-cover-library.php</code>. Cover previews are available now; status changes will be enabled after installation.</div>
    <?php endif; ?>
    <div class="cover-stats">
        <?php if($ready): ?>
            <a class="sa-stat cover-stat-recommended<?= $status==='recommended'?' cover-stat-active':'' ?>" href="<?=e($link(['status'=>'recommended','page'=>1,'article'=>0,'q'=>'']))?>">Recommended today<strong id="cover-count-recommended"><?=$stats['recommended']?></strong></a>
        <?php endif; ?>
        <a class="sa-stat<?= $status==='all'?' cover-stat-active':'' ?>" href="<?=e($link(['status'=>'all','page'=>1,'article'=>0,'q'=>'']))?>">All covers<strong id="cover-count-all"><?=$stats['all']?></strong></a>
        <?php if($ready): ?>
            <a class="sa-stat<?= $status==='pending'?' cover-stat-active':'' ?>" href="<?=e($link(['status'=>'pending','page'=>1,'article'=>0,'q'=>'']))?>">Pending<strong id="cover-count-pending"><?=$stats['pending']?></strong></a>
            <a class="sa-stat<?= $status==='used'?' cover-stat-active':'' ?>" href="<?=e($link(['status'=>'used','page'=>1,'article'=>0,'q'=>'']))?>">Used<strong id="cover-count-used"><?=$stats['used']?></strong></a>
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
                <?php foreach(($ready?['recommended'=>'Recommended today']:[])+['all'=>'All','pending'=>'Pending','used'=>'Used'] as $value=>$label): ?>
                    <option value="<?=e($value)?>"<?=$status===$value?' selected':''?>><?=e($label)?></option>
                <?php endforeach; ?>
            </select></label>
            <label class="sa-field">Search<input type="search" name="q" value="<?=e($search)?>" placeholder="Cover or article title"></label>
            <button class="sa-button" type="submit">Filter</button>
            <a class="sa-link" href="/admin/covers.php?status=all">Clear</a>
        </form>
        <p class="cover-note"><span id="cover-result-count"><?=e($count)?> cover<?=$count===1?'':'s'?> found.</span> <?= $status==='recommended'?'One ready-to-publish cover per article. Missed recommendations remain available until marked as used.':'Mark a cover as used after publishing it on Pinterest. The total stays the same; Pending and Used change.' ?></p>
    </section>
    <?php if(!$visible): ?>
        <section class="sa-card"><p><?= $status==='recommended'?'No covers are recommended today for these filters. Check Pending to see upcoming dates.':'No covers match these filters.' ?></p></section>
    <?php else: ?>
        <div class="cover-grid">
        <?php foreach($visible as $item): $isUsed=$item['used_at']!==null;$isRecommended=!empty($item['recommended']); ?>
            <article class="cover-card sa-card<?=$ready&&$isUsed?' cover-card-used':''?><?=$isRecommended?' cover-card-recommended':''?>" data-post-id="<?=(int)$item['post_id']?>" data-cover-key="<?=e($item['key'])?>">
                <div class="cover-card-top">
                    <span class="cover-kind"><?=e($item['kind'])?></span>
                    <?php if($ready): ?><span data-cover-badge class="cover-badge <?=$isUsed?'cover-used':($isRecommended?'cover-recommended':'cover-pending')?>"><?=$isUsed?'Used':($isRecommended?'Recommended':'Pending')?></span><?php endif; ?>
                </div>
                <a class="cover-preview" href="<?=e($item['image'])?>" target="_blank" rel="noopener noreferrer" aria-label="<?=e('Open image: '.$item['title'])?>">
                    <img src="<?=e($item['image'])?>" alt="<?=e($item['alt'])?>" loading="lazy" decoding="async" width="120" height="180">
                </a>
                <h2><?=e($item['title'])?></h2>
                <a class="cover-article" href="<?=e($item['article_url'])?>" target="_blank" rel="noopener noreferrer"><?=e($item['post_title'])?> <span aria-hidden="true">↗</span></a>
                <?php if($ready): ?>
                    <p class="cover-date" data-cover-date<?=$isUsed?'':' hidden'?>><?=e(cover_library_used_label($item['used_at']))?></p>
                    <p class="cover-date cover-recommendation" data-cover-recommendation<?=$isUsed?' hidden':''?>><?=e(cover_library_recommendation_label($item))?></p>
                <?php endif; ?>
                <div class="cover-actions">
                    <a class="cover-pin" href="<?=e($item['share_url'])?>" target="_blank" rel="noopener noreferrer">Save on Pinterest</a>
                    <?=pinmeta_admin_actions($item,$item['share_url'],false)?>
                    <?php if($ready): ?>
                        <form class="cover-status-form" method="post" action="<?=e($link(['page'=>$page]))?>">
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
    <script src="/admin/covers.js?v=5" defer></script>
    <script src="/assets/pin-metadata.js?v=1" defer></script>
    <?php page_end();
}catch(Throwable $ex){service_error($ex);}





