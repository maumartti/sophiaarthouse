<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/pinterest-collections.php';
try {
    $user=require_admin();$owner=(int)$user['id'];
    if($_SERVER['REQUEST_METHOD']==='POST'){
        verify_csrf();header('Content-Type: application/json; charset=utf-8');
        session_write_close();ignore_user_abort(true);@set_time_limit(180);
        try {
            if(!pc_ready())throw new DomainException('Run the collections database migration first.');
            $action=$_POST['action']??'';$id=pc_id($_POST['id']??null);
            if($action==='create'){$job=pc_create($id,$owner,$_POST);}
            elseif($action==='state'){$job=pc_get($id,$owner);}
            else{
                $job=pc_lock($id,static function()use($id,$owner,$action){
                    $job=pc_get($id,$owner);
                    if($action==='next'){
                        pc_assert_ready();
                        if($job['post_id'])return $job;
                        if(!$job['plan']){
                            $plan=pc_request_plan($job['settings']);
                            q('UPDATE pinterest_collections SET plan_json=? WHERE id=?',[pc_json($plan),$id]);
                        }elseif(count($job['drawings'])<$job['settings']['count']){
                            $index=intdiv(count($job['drawings']),$job['settings']['grid']);
                            $expected=$_POST['sheet']??'';
                            if((string)$index!==(string)$expected)throw new DomainException('Collection changed. Reload its progress before continuing.');
                            pc_sheet($job,$index);
                        }else pc_finish($job);
                    }elseif($action==='brand'){
                        pc_brand_saved_collection($job);
                    }elseif($action==='save'||$action==='publish'){
                        $input=json_decode((string)($_POST['article']??''),true);
                        if(!is_array($input))throw new DomainException('Invalid article information.');
                        pc_save($job,$input,$action==='publish');
                    }else throw new DomainException('Invalid collection action.');
                    return pc_get($id,$owner);
                });
            }
            echo pc_json(['collection'=>pc_state($job)]);
        }catch(DomainException $ex){http_response_code(422);echo pc_json(['error'=>$ex->getMessage()]);}
        catch(Throwable $ex){log_failure($ex);http_response_code(500);echo pc_json(['error'=>'The operation could not finish. Reload the collection before retrying.']);}
        exit;
    }
    $errors=pc_dependencies();
    $jobs=pc_ready()?q('SELECT c.id,c.settings_json,c.updated_at,p.title,p.status FROM pinterest_collections c LEFT JOIN blog_posts p ON p.id=c.post_id WHERE c.owner_id=? ORDER BY c.updated_at DESC LIMIT 100',[$owner])->fetchAll():[];
    page_start('Pinterest collections');
?>
<link rel="stylesheet" href="/admin/pinterest-collections.css?v=6">
<nav class="sa-nav">
    <a href="/admin/">Overview</a><a href="/admin/?tab=posts">Blog posts</a><a href="/admin/?tab=users">Users</a><a href="/admin/?tab=newsletter">Newsletter</a><a href="/admin/drawing-library.php">Drawing library</a><a href="/admin/covers.php">Covers</a><a class="active" href="/admin/pinterest.php">Pinterest</a><a href="/admin/pinterest2.php">Pinterest 2</a>
</nav>
<div class="pc-heading"><div><h1>Collection studio</h1><p>Create coloring collections, articles and Pinterest covers in one place.</p></div><a class="sa-button secondary" href="/admin/pinterest.php?mode=planner">Open Pinterest planner</a></div>
<?php if($errors): ?><div class="sa-message" role="alert"><strong>Setup required</strong><ul><?php foreach($errors as $error): ?><li><?=e($error)?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="pc-layout">
<section class="sa-card pc-setup">
  <h2>New collection</h2>
  <form id="pc-create">
    <?=csrf_field()?>
    <label class="sa-field">Topic<input name="topic" required maxlength="120" placeholder="e.g. Cute ocean animals"></label>
    <div class="pc-two">
      <label class="sa-field">Content type<select name="type"><option value="coloring">Coloring pages</option></select></label>
      <label class="sa-field">Drawing category<select name="category" id="pc-category" required>
        <option value="auto" selected>Automatic — detect from theme</option>
        <?php foreach(pc_categories() as $value=>$label): ?><option value="<?=e($value)?>"><?=e($label)?></option><?php endforeach; ?>
        <option value="__custom__">Other / custom category</option>
      </select></label>
      <label class="sa-field" id="pc-custom-category-field" hidden>Custom category<input name="custom_category" maxlength="100" placeholder="e.g. Architecture" disabled></label>
      <label class="sa-field">Number of drawings<input name="count" type="number" min="4" max="60" value="20" required></label>
      <label class="sa-field">Drawing style<select name="style"><option value="simple">Simple · kids</option><option value="balanced" selected>Balanced · all ages</option><option value="detailed">Detailed · adults</option></select></label>
    </div>
    <fieldset class="pc-grid-choice"><legend>Drawings per generated image</legend>
      <?php foreach([4=>[2,2,'Best detail'],6=>[2,3,'Balanced'],9=>[3,3,'Fewest requests']] as $n=>$info): ?>
      <label class="pc-choice"><input type="radio" name="grid" value="<?=$n?>" <?=$n===4?'checked':''?>><span class="pc-grid-icon" style="--cols:<?=$info[0]?>;--rows:<?=$info[1]?>"><?php for($i=0;$i<$n;$i++): ?><i></i><?php endfor; ?></span><strong><?=$n?> drawings</strong><small><?=$info[0]?> × <?=$info[1]?> · <?=e($info[2])?></small></label>
      <?php endforeach; ?>
    </fieldset>
    <label class="sa-field">API image quality<select name="quality"><option value="low">Low · faster</option><option value="medium" selected>Medium</option><option value="high">High · more detail</option></select></label>
    <label class="sa-field">Extra instructions (optional)<textarea name="notes" rows="3" maxlength="500" placeholder="Audience, difficulty, specific subjects or visual style"></textarea></label>
    <div class="pc-request-summary" id="pc-estimate"></div>
    <label class="sa-field">Cover color palette<select name="cover_palette_group"><option value="auto">Automatic · all colors</option><option value="pink-violet">Pink &amp; violet · feminine</option></select></label>
    <fieldset class="pc-primary-picker">
      <legend>Primary cover design</legend>
      <label class="pc-primary-auto">
        <input type="radio" name="cover_primary" value="auto" checked>
        <span><strong>Automatic selection</strong><small>Avoid the primary designs from the last three collections.</small></span>
      </label>
      <div class="pc-primary-grid">
        <?php $coverIndex=0; foreach(pc_cover_templates() as $key=>$template): ?>
        <label class="pc-primary-choice">
          <input type="radio" name="cover_primary" value="<?=e($key)?>">
          <span class="pc-primary-thumb" style="--thumb-x:<?=($coverIndex%3)*50?>%;--thumb-y:<?=intdiv($coverIndex,3)*50?>%" aria-hidden="true"></span>
          <span class="pc-primary-name"><?=e($template['name'])?></span>
        </label>
        <?php $coverIndex++; endforeach; ?>
      </div>
      <p class="pc-muted pc-primary-explanation">Choose one design to make it the first cover. The other four are selected automatically. Aesthetic Ink always stays black and white.</p>
    </fieldset>
    <fieldset class="pc-cover-options">
      <legend>Cover enhancements</legend>
      <p class="pc-muted">Choose enhancements for the color designs. Aesthetic Ink stays black and white. Everything is rendered locally from the actual drawings.</p>
      <label class="pc-extra-check">
        <input type="checkbox" name="cover_cta" value="1" checked>
        <span><strong>Red download button &amp; border</strong><small>Rounded red call to action with white text and a down arrow, placed in each design's own slot.</small></span>
      </label>
      <div class="pc-extra-sample pc-red-sample" aria-hidden="true"><span class="pc-cta-sample" id="pc-cta-sample">Free download <span>↓</span></span></div>
      <label class="sa-field pc-extra-select" id="pc-cta-field">Download button text
        <select name="cover_cta_text"><option value="auto">Random variation</option><option value="download">Free download</option><option value="all_pages">Get all 20 free pages</option><option value="print">Download &amp; print</option></select>
      </label>
      <label class="pc-extra-check">
        <input type="checkbox" name="cover_colored" value="1" checked>
        <span><strong>Partially colored preview</strong><small>Color a few areas of one real drawing to show coloring inspiration. The download stays black and white.</small></span>
      </label>
      <div class="pc-extra-sample pc-color-sample" aria-hidden="true">
        <svg viewBox="0 0 92 64" width="92" height="64"><rect x="1" y="1" width="90" height="62" rx="4" fill="#fff" stroke="#d6d5cf"/><g stroke="#262626" stroke-width="1.6" stroke-linejoin="round"><path d="M41 53 C40 42 46 30 47 21" fill="none"/><path d="M44 46 Q20 49 25 34 Q36 35 44 46Z" fill="#a4d0b1"/><path d="M44 39 Q64 38 66 27 Q52 26 44 39Z" fill="#fff"/><path d="M46 29 C26 27 22 12 34 11 C42 9 45 16 46 20 C45 4 61 5 63 15 C63 21 57 25 52 27 C72 18 75 32 65 36 C57 39 51 33 48 29 C41 45 28 36 34 29Z" fill="#f8bfce"/><circle cx="47" cy="25" r="6" fill="#f8dea0"/></g></svg>
        <span>Coloring inspiration</span>
      </div>
      <label class="pc-extra-check">
        <input type="checkbox" name="cover_sticker" value="1" checked>
        <span><strong>Promotional sticker</strong><small>A contrasting label matched to the cover palette.</small></span>
      </label>
      <div class="pc-extra-sample pc-sticker-sample" aria-hidden="true"><span id="pc-sticker-sample">PRINT AT HOME</span></div>
      <label class="sa-field pc-extra-select" id="pc-sticker-field">Sticker text
        <select name="cover_sticker_text"><option value="auto">Random variation</option><option value="print">Print at home</option><option value="free">100% free</option><option value="pages">20 printable pages</option></select>
      </label>
      <label class="sa-field">Apply enhancements to
        <select name="cover_mix"><option value="balanced">Automatic varied mix (recommended)</option><option value="all">All color covers</option></select>
      </label>
      <p class="pc-extra-summary" id="pc-extra-summary" aria-live="polite"></p>
    </fieldset>
    <p class="pc-muted">A larger grid uses fewer paid image requests, but each cropped drawing has less original detail. Use original subjects or designs you have permission to publish.</p>
    <button id="pc-generate" class="sa-button" type="submit" <?=$errors?'disabled':''?>>Generate collection</button>
  </form>
</section>
<div class="pc-workspace">
<section class="sa-card">
  <h2>Collection history</h2>
  <label class="sa-field">Continue a saved collection<select id="pc-history"><option value="">Choose a collection</option><?php foreach($jobs as $job): $s=pc_decode($job['settings_json']); ?><option value="<?=e($job['id'])?>"><?=e(($job['title']?:$s['topic']).' · '.($job['status']?:'In progress'))?></option><?php endforeach; ?></select></label>
  <div id="pc-status" role="status" aria-live="polite" class="pc-status">Choose a theme and generate to get started.</div>
  <div id="pc-progress" hidden><progress id="pc-bar" value="0" max="1"></progress><p id="pc-progress-label"></p></div>
  <div class="pc-actions"><button class="sa-button secondary" type="button" id="pc-resume" hidden <?=$errors?'disabled':''?>>Continue generation</button><button type="button" class="sa-button secondary" id="pc-pause" hidden>Pause after this step</button></div>
</section>
<section class="sa-card" id="pc-drawings-card" hidden><h2>Drawings</h2><p class="pc-muted">Check the crops and individual subjects before publishing. Each drawing is filed by category and subcategory. Automatic classification uses the subject of each drawing.</p><div class="pc-drawings" id="pc-drawings"></div></section>
<section class="sa-card" id="pc-review" hidden>
  <h2>Article &amp; covers</h2>
  <p class="pc-muted">The text is written in natural English. Review the drawing descriptions and edit anything before publishing.</p>
  <form id="pc-article">
    <label class="sa-field">Article title<input name="title" required maxlength="240"></label>
    <label class="sa-field">Excerpt<textarea name="excerpt" required rows="3" maxlength="500"></textarea></label>
    <div class="pc-two"><label class="sa-field">SEO title<input name="seo_title" required maxlength="240"></label><label class="sa-field">SEO description<textarea name="seo_description" rows="3" required maxlength="320"></textarea></label></div>
    <label class="sa-field">Article content<textarea name="content" rows="16" required></textarea></label>
    <h3>Pinterest covers</h3><p class="pc-muted">Five different templates, with your chosen primary design and optional enhancements. Pin titles and descriptions are editable.</p>
    <div id="pc-covers" class="pc-covers"></div>
    <div class="pc-actions"><button type="button" class="sa-button secondary" id="pc-brand">Apply online-coloring footer</button></div>
    <p class="pc-muted">Adds the website and rainbow color-wheel footer to the saved collection and its covers without creating new AI images. Also applies a requested pink &amp; violet palette to all five color covers. Girly travel collections without the palette preset receive a pink primary cover. Save any article edits first.</p>
    <div id="pc-draft-actions">
      <label class="pc-confirm"><input type="checkbox" name="reviewed" value="1"> I reviewed the artwork, article, and rights to publish.</label>
      <div class="pc-actions"><button type="submit" class="sa-button secondary" id="pc-save">Save draft</button><button type="button" class="sa-button" id="pc-publish">Publish article</button></div>
    </div>
  </form>
  <div class="pc-actions" id="pc-published" hidden><a class="sa-button" id="pc-public-link" target="_blank" rel="noopener noreferrer">View article</a><a class="sa-button secondary" href="/admin/covers.php">Manage Pinterest covers</a></div>
</section>
</div></div>
<script src="/admin/pinterest-collections.js?v=7" defer></script>
<?php page_end();
}catch(Throwable $ex){service_error($ex);}

