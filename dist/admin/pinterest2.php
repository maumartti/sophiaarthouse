<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/pinterest-tutorials.php';
try {
    $user=require_admin();$owner=(int)$user['id'];
    if($_SERVER['REQUEST_METHOD']==='POST'){
        verify_csrf();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
        session_write_close();ignore_user_abort(true);@set_time_limit(200);
        try{
            if(!pt_ready())throw new DomainException('Install the tutorial database table.');
            $action=$_POST['action']??'';$id=pc_id($_POST['id']??null);
            if($action==='create')$job=pt_create($id,$owner,$_POST);
            elseif($action==='state')$job=pt_get($id,$owner);
            else $job=pc_lock($id,static function()use($id,$owner,$action){
                $job=pt_get($id,$owner);
                if($action==='next'){
                    if($job['post_id'])return $job;
                    pt_assert_ready();
                    $stage=pt_work_stage($job);
                    if(($_POST['stage']??'')!==$stage)throw new DomainException('The tutorial has changed. Load its saved progress first.');
                    if($stage==='plan')q('UPDATE pinterest_tutorials SET plan_json=? WHERE id=?',[pc_json(pt_plan($job['settings'])),$id]);
                    elseif($stage==='art')pt_generate_art($job);
                    elseif($stage==='crop')throw new DomainException('Use Fix crops or adjust the crop lines. No new image request is needed.');
                    elseif($stage==='covers'){
                        if(!empty($job['manifest']['cover_batch'])||($job['settings']['cover_mode']??'local')==='ai')
                            pta_generate_next($job,(int)($_POST['cover_index']??-1));
                        else pt_generate_covers($job);
                    }
                }elseif($action==='regenerate'){
                    pt_assert_ready();if(($_POST['revision']??'')!==($job['artwork']['revision']??null))throw new DomainException('Reload the current tutorial before regenerating.');
                    pt_generate_art($job);
                }elseif($action==='recrop'){
                    if(($_POST['revision']??'')!==($job['artwork']['revision']??null)||
                        ($_POST['crop_revision']??'')!==($job['artwork']['crop_revision']??''))throw new DomainException('Reload the current tutorial before recropping.');
                    $manual=null;
                    if(isset($_POST['guide'])){
                        $manual=json_decode((string)$_POST['guide'],true);
                        if(!is_array($manual))throw new DomainException('Invalid manual crop divisions.');
                    }
                    pt_recrop($job,$manual);
                }elseif($action==='recompose'){
                    if($job['post_id'])throw new DomainException('The article already exists. Its covers are preserved.');
                    // Reuse the existing illustrations; no AI call and no change to article data.
                    pt_generate_covers($job,(string)($_POST['primary']??'auto'),isset($_POST['cta'])?$_POST['cta']==='1':null);
                }elseif($action==='recompose_ai'){
                    pt_assert_ready();
                    pta_start_batch($job,(string)($_POST['primary']??'auto'),($_POST['cta']??'')==='1',pta_cover_quality($_POST['cover_quality']??'medium'));
                }elseif($action==='finish'){
                    pt_assert_ready();pt_finish($job,(string)($_POST['primary']??''),($_POST['reviewed']??'')==='1');
                }elseif($action==='save'||$action==='publish'){
                    $input=json_decode((string)($_POST['article']??''),true);
                    if(!is_array($input))throw new DomainException('Invalid article details.');
                    pt_save($job,$input,$action==='publish');
                }else throw new DomainException('Invalid tutorial action.');
                return pt_get($id,$owner);
            });
            echo pc_json(['tutorial'=>pt_state($job)]);
        }catch(DomainException $ex){http_response_code(422);echo pc_json(['error'=>$ex->getMessage()]);}
        catch(Throwable $ex){log_failure($ex);http_response_code(500);echo pc_json(['error'=>'The operation could not finish. Load the saved tutorial before retrying.']);}
        exit;
    }
    $errors=pt_errors();
    $jobs=pt_ready()?q('SELECT t.id,t.settings_json,t.updated_at,p.title,p.status FROM pinterest_tutorials t LEFT JOIN blog_posts p ON p.id=t.post_id WHERE t.owner_id=? ORDER BY t.updated_at DESC LIMIT 100',[$owner])->fetchAll():[];
    page_start('Pinterest 2 · Drawing tutorials');
?>
<link rel="stylesheet" href="/admin/pinterest-collections.css?v=6">
<link rel="stylesheet" href="/admin/pinterest2.css?v=9">
<nav class="sa-nav">
  <a href="/admin/">Overview</a><a href="/admin/?tab=posts">Blog posts</a><a href="/admin/?tab=users">Users</a><a href="/admin/?tab=newsletter">Newsletter</a><a href="/admin/drawing-library.php">Drawing library</a><a href="/admin/covers.php">Covers</a><a href="/admin/pinterest.php">Pinterest</a><a class="active" aria-current="page" href="/admin/pinterest2.php">Pinterest 2</a>
</nav>
<div class="pc-heading"><div><h1>Drawing tutorial studio</h1><p>Create illustrated drawing guides and original Pinterest covers. All article text is generated in English.</p></div><a class="sa-button secondary" href="/admin/covers.php">Open Covers</a></div>
<?php if($errors): ?><div class="sa-message" role="alert"><strong>Setup required</strong><ul><?php foreach($errors as $error): ?><li><?=e($error)?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="pc-layout">
<section class="sa-card pc-setup">
  <h2>New drawing tutorial</h2>
  <form id="pt-create">
    <?=csrf_field()?>
    <label class="sa-field">Topic<input name="topic" required minlength="3" maxlength="120" placeholder="e.g. How to draw a bulldog, male anatomy, a rose"></label>
    <div class="pc-two">
      <label class="sa-field">Drawing category<select name="category"><option value="auto">Automatic</option><?php foreach(pc_categories() as $value=>$label): ?><option value="<?=e($value)?>"><?=e($label)?></option><?php endforeach; ?></select></label>
      <label class="sa-field">Drawing style<select name="style"><option value="pencil">Graphite pencil</option><option value="technical">Technical anatomy / construction</option><option value="simple">Easy beginner sketch</option><option value="shading">Light and shadow studies</option></select></label>
      <label class="sa-field">Article format<select name="format"><option value="tutorial">Step-by-step tutorial</option><option value="ideas">Drawing ideas / varied studies</option></select></label>
      <label class="sa-field">Number of illustrations<select name="count"><option>4</option><option selected>6</option><option>8</option><option>10</option><option>15</option><option>20</option></select></label>
      <label class="sa-field">Image quality<select name="quality"><option value="low">Low · faster</option><option value="medium">Medium · balanced</option><option value="high" selected>High · recommended</option></select></label>
    </div>
    <label class="sa-field">Extra instructions (optional)<textarea name="notes" rows="3" maxlength="600" placeholder="e.g. Same pose throughout, detailed graphite shading, no text or step numbers inside the illustrations."></textarea></label>
    <fieldset class="pc-cover-options">
      <legend>Cover design</legend>
      <p class="pc-muted">Choose how to create your three vertical Pinterest covers.</p>
      <div class="pt-cover-engine" role="radiogroup" aria-label="Cover generation method">
        <label class="pt-auto-choice"><input type="radio" name="cover_mode" value="local" checked><span><strong>Local templates · no extra AI</strong><small>Three automatic covers from the existing drawings.</small></span></label>
        <label class="pt-auto-choice"><input type="radio" name="cover_mode" value="ai"><span><strong>AI-designed covers</strong><small>Three individually designed, vintage paper-style pins using the original illustration sheet as a reference. Three extra image requests.</small></span></label>
      </div>
      <label class="sa-field">AI cover quality<select name="cover_quality" disabled><option value="low">Low · lowest cost</option><option value="medium" selected>Medium · recommended</option><option value="high">High · more detail, higher cost</option></select><small>Fixed portrait 2:3 size; final JPEG 1000 × 1500 px.</small></label>
      <p class="pc-muted">Pick the layout for the first cover. The other two use different designs. Multi Formas uses AI to put one finished drawing above loose, unfinished studies.</p>
      <div role="radiogroup" aria-label="Preferred main cover">
        <label class="pt-auto-choice"><input type="radio" name="primary" value="auto" checked><span><strong>Automatic · match the subject</strong><small>Or select a design below as the first cover.</small></span></label>
        <div class="pt-layout-examples">
          <?php foreach(pt_designs() as $id=>$label): ?><label class="pt-template-choice"><input type="radio" name="primary" value="<?=e($id)?>"><span class="pt-wire <?=e($id)?>" aria-hidden="true"><i></i><b></b><b></b><b></b><em></em></span><small><?=e($label)?></small></label><?php endforeach; ?>
        </div>
      </div>
      <label class="pc-extra-check"><input type="checkbox" name="cta" value="1" checked><span><strong>Red tutorial button</strong><small>Drawn on the image; white text and right arrow.</small></span></label>
      <label class="sa-field">Button text<select name="cta_text"><option value="tutorial">View full tutorial</option><option value="learn">Learn to draw</option><option value="guide">See the full guide</option></select></label>
      <label class="pc-extra-check"><input type="checkbox" name="border" value="1"><span><strong>Red border</strong></span></label>
      <div class="pt-cta-preview"><span>View full tutorial →</span></div>
    </fieldset>
    <div id="pt-request-summary" class="pc-request-summary" aria-live="polite">1 text request + 1 illustration sheet request. Three covers composed locally.</div>
    <div class="pc-actions"><button id="pt-start" class="sa-button" type="submit" <?=$errors?'disabled':''?>>Generate tutorial</button></div>
  </form>
  <hr>
  <label class="sa-field">Resume an existing tutorial<select id="pt-history"><option value="">Choose a tutorial</option><?php foreach($jobs as $j): $s=pc_decode($j['settings_json']); ?><option value="<?=e($j['id'])?>"><?=e(($j['title']??$s['topic']??'Tutorial').' · '.($j['status']??'In progress'))?></option><?php endforeach; ?></select></label>
  <button class="sa-button secondary" type="button" id="pt-load">Load tutorial</button>
</section>
<div class="pc-workspace">
  <section class="sa-card">
    <h2>Generation and review</h2><p class="pc-status" id="pt-status" role="status" aria-live="polite">Enter a topic to begin.</p>
    <div id="pt-progress" hidden><progress max="3" value="0" id="pt-bar"></progress><p id="pt-progress-label"></p></div>
    <div class="pc-actions"><button id="pt-resume" class="sa-button" type="button" hidden>Continue generation</button><button id="pt-retry" class="sa-button secondary" hidden type="button">Regenerate drawing sheet</button></div>
    <div id="pt-plan" hidden><h3 id="pt-plan-title"></h3><p id="pt-plan-excerpt"></p></div>
  </section>
  <section class="sa-card" id="pt-art" hidden>
    <h2 id="pt-art-title">Illustrated steps</h2><p class="pc-muted" id="pt-art-hint">Check that the subject and pose stay consistent and that all the panels contain the intended stages.</p>
    <a id="pt-sheet-link" target="_blank" rel="noopener"><img id="pt-sheet" alt="Complete generated drawing reference"></a>
    <div class="pc-actions">
      <button id="pt-recrop" class="sa-button secondary" type="button">Fix image crops · no AI</button>
      <button id="pt-manual-crop" class="sa-button secondary" type="button" aria-expanded="false">Adjust crop lines</button>
    </div>
    <p class="pc-muted" id="pt-crop-note">Automatically find the real paper gaps between the drawings. The original sheet is preserved.</p>
    <div id="pt-crop-editor" hidden>
      <div class="pt-crop-preview"><img id="pt-crop-img" alt="Original sheet with crop division preview"><div id="pt-crop-lines" aria-hidden="true"></div></div>
      <p class="pc-muted">Adjust the orange divisions to sit entirely in the empty space. Each row can have different column positions. Values are percentages of the full sheet.</p>
      <div id="pt-crop-inputs"></div>
      <button class="sa-button" type="button" id="pt-apply-crops">Apply adjusted crops · no AI</button>
    </div>
    <div class="pc-drawings" id="pt-steps"></div>
  </section>
  <section class="sa-card" id="pt-cover-review" hidden>
    <h2>Choose the main cover</h2><p class="pc-muted">The other two will be shown small, together at the end of the article.</p>
    <div id="pt-covers" class="pc-covers"></div>
    <div id="pt-create-draft">
      <div class="pt-recompose">
        <label class="sa-field">Try another cover style<select id="pt-recompose-style"><option value="auto">Automatic · match the subject</option><?php foreach(pt_designs() as $id=>$label): ?><option value="<?=e($id)?>"><?=e($label)?></option><?php endforeach; ?></select></label>
        <label class="pc-extra-check pt-recompose-cta"><input type="checkbox" id="pt-recompose-cta" checked><span><strong>Red tutorial button</strong></span></label>
        <label class="sa-field">AI cover quality<select id="pt-recompose-quality"><option value="low">Low · lowest cost</option><option value="medium" selected>Medium · recommended</option><option value="high">High · more detail</option></select></label>
        <div class="pt-cover-engine-actions">
          <button class="sa-button" type="button" id="pt-recompose-ai">Generate 3 covers with AI</button>
          <button class="sa-button secondary" type="button" id="pt-recompose">Recompose covers · no AI</button>
        </div>
        <small id="pt-ai-cover-hint" class="pc-muted">AI covers use the saved drawings, without regenerating the illustration sheet. Three additional image requests.</small>
      </div>
      <div id="pt-finish-area"><label class="pc-confirm"><input type="checkbox" id="pt-art-reviewed"> I reviewed the artwork, sequence and cover previews.</label>
      <button type="button" class="sa-button" id="pt-finish">Create article draft</button></div>
    </div>
  </section>
  <section class="sa-card" id="pt-review" hidden>
    <h2>Article and SEO</h2>
    <form id="pt-article">
      <label class="sa-field">Article title<input name="title" required maxlength="240"></label>
      <label class="sa-field">Summary<textarea name="excerpt" rows="3" required maxlength="500"></textarea></label>
      <label class="sa-field">SEO title<input name="seo_title" maxlength="240" required></label>
      <label class="sa-field">SEO description<textarea name="seo_description" rows="3" maxlength="320" required></textarea></label>
      <label class="sa-field">Article content<textarea name="content" rows="17" required></textarea></label>
      <h3>Pinterest titles and descriptions</h3><div id="pt-pin-fields"></div>
      <div id="pt-draft-actions">
        <label class="pc-confirm"><input type="checkbox" name="reviewed"> I checked the article, illustrations and Pinterest copy; the tutorial is ready to publish.</label>
        <div class="pc-actions"><button class="sa-button secondary" type="submit" id="pt-save">Save draft</button><button class="sa-button" type="button" id="pt-publish">Publish article</button></div>
      </div>
      <div id="pt-published" class="pc-actions" hidden><a class="sa-button" id="pt-public-link" target="_blank" rel="noopener">View article</a><a class="sa-button secondary" href="/admin/covers.php">View Covers</a><a class="sa-button secondary" id="pt-edit-link">Edit article</a></div>
    </form>
  </section>
</div>
</div>
<script src="/admin/pinterest2.js?v=8" defer></script>
<?php page_end();
}catch(Throwable $ex){log_failure($ex);http_response_code(500);page_start('Drawing tutorial studio');echo '<h1>Unable to open drawing tutorials</h1><p>Check the application log and server setup.</p>';page_end();}

