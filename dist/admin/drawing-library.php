<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/drawing-library.php';
try {
    $u=require_admin();
    if(!drawing_library_ready()){
        page_start('Drawing library');
        echo '<h1>Drawing library</h1><p>Install the database table first with <code>php8.3 bin/install-drawing-library.php</code>.</p><a class="sa-link" href="/admin/">Back to administration</a>';
        page_end();exit;
    }
    $error='';$notice=take_flash();
    if($_SERVER['REQUEST_METHOD']==='POST') {
        verify_csrf();
        try {
            $action=$_POST['action']??'';
            if($action==='add'){
                $v=drawing_library_metadata($_POST);
                $path=trim(is_string($_POST['path']??null)?$_POST['path']:'');
                $upload=$_FILES['drawing']??[];
                if(($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {
                    if($path!=='')throw new DomainException('Select an upload or an existing image path, not both.');
                    $path=store_cover($upload)??'';
                }
                if(!drawing_library_valid_path($path))throw new DomainException('Upload an image or enter a valid local image path.');
                if(q('SELECT id FROM drawing_library WHERE path=?',[$path])->fetch())throw new DomainException('This image is already in the library. Edit its existing record.');
                drawing_library_insert($path,$v);
                flash('Drawing added to the library.');redirect('/admin/drawing-library.php');
            }
            if($action==='edit'){
                $id=max(0,(int)($_POST['id']??0));
                $v=drawing_library_metadata($_POST);
                if(!$id||!q('SELECT id FROM drawing_library WHERE id=?',[$id])->fetch())throw new DomainException('Drawing not found.');
                q('UPDATE drawing_library SET title=?,alt=?,category=?,subcategory=?,style=? WHERE id=?',[$v['title'],$v['alt'],$v['category'],$v['subcategory'],$v['style'],$id]);
                flash('Drawing classification updated.');redirect('/admin/drawing-library.php');
            }
            if($action==='draft'){
                $ids=array_values(array_unique(array_filter(array_map('intval',is_array($_POST['drawings']??null)?$_POST['drawings']:[]),fn($id)=>$id>0)));
                if(!$ids||count($ids)>100)throw new DomainException('Select between 1 and 100 drawings.');
                $title=drawing_library_text($_POST['title']??'',240);
                if($title==='')throw new DomainException('Enter a title for the new article.');
                $slug=blog_slug($title);
                if(q("SELECT id FROM blog_posts WHERE locale='en' AND slug=?",[$slug])->fetch())throw new DomainException('That URL slug already exists. Choose a different title.');
                $rows=q('SELECT * FROM drawing_library WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).')',$ids)->fetchAll();
                if(count($rows)!==count($ids))throw new DomainException('One or more drawings no longer exist.');
                $byId=[];foreach($rows as $row)$byId[(int)$row['id']]=$row;
                $parts=['Explore these free printable coloring pages. Choose your favorite drawings and download them individually.'];
                $n=0;
                foreach($ids as $id){
                    $drawing=$byId[$id];
                    if(!drawing_library_valid_path($drawing['path']))throw new DomainException('An image file is missing: '.$drawing['title']);
                    $parts[]='## '.(++$n).'. '.$drawing['title']."\n\n".drawing_library_markdown($drawing);
                }
                $content=implode("\n\n",$parts);
                $summary=count($ids).' free printable coloring pages to download and color at home.';
                q("INSERT INTO blog_posts(category_id,locale,translation_key,slug,title,excerpt,content,cover_image,cover_alt,seo_title,seo_description,status,published_at,author_id) VALUES (?,'en',?,?,?,?,?,?,?,?,?,'draft',NULL,?)",
                    [freebies_category_id(),uuid4(),$slug,$title,$summary,$content,$byId[$ids[0]]['path'],$byId[$ids[0]]['alt'],$title,$summary,$u['id']]);
                $postId=(int)db()->lastInsertId();
                flash('Draft created from '.count($ids).' existing drawings. Review its text and cover before publishing.');
                redirect('/admin/?tab=edit&id='.$postId);
            }
        }catch(DomainException $ex){$error=$ex->getMessage();}
    }
    $cat=drawing_library_text($_GET['category']??'',100);
    $sub=drawing_library_text($_GET['subcategory']??'',100);
    $search=drawing_library_text($_GET['q']??'',100);
    $page=max(1,min(10000,(int)($_GET['page']??1)));
    $limit=36;$offset=($page-1)*$limit;
    $cats=q('SELECT DISTINCT category FROM drawing_library ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
    $subs=$cat===''?q('SELECT DISTINCT subcategory FROM drawing_library ORDER BY subcategory')->fetchAll(PDO::FETCH_COLUMN):q('SELECT DISTINCT subcategory FROM drawing_library WHERE category=? ORDER BY subcategory',[$cat])->fetchAll(PDO::FETCH_COLUMN);
    if($sub!==''&&!in_array($sub,$subs,true))$sub='';
    $where=[];$args=[];
    if($cat!==''){$where[]='category=?';$args[]=$cat;}
    if($sub!==''){$where[]='subcategory=?';$args[]=$sub;}
    if($search!==''){$where[]='(title LIKE ? OR alt LIKE ? OR category LIKE ? OR subcategory LIKE ? OR style LIKE ?)';for($i=0;$i<5;$i++)$args[]='%'.$search.'%';}
    $clause=$where?' WHERE '.implode(' AND ',$where):'';
    $total=(int)q('SELECT COUNT(*) FROM drawing_library'.$clause,$args)->fetchColumn();
    $rows=q('SELECT * FROM drawing_library'.$clause.' ORDER BY category,subcategory,title LIMIT '.$limit.' OFFSET '.$offset,$args)->fetchAll();
    $usage=drawing_library_usage(array_column($rows,'path'));
    $editId=max(0,(int)($_GET['edit']??0));
    if(($_POST['action']??'')==='edit' && $error)$editId=max(0,(int)($_POST['id']??0));
    $edit=$editId?q('SELECT * FROM drawing_library WHERE id=?',[$editId])->fetch():null;
    if($editId&&!$edit){$error='Drawing not found.';}
    $v=$edit?:[];
    if($error&&in_array($_POST['action']??'', ['add','edit'],true))$v=array_merge($v,array_intersect_key($_POST,array_flip(['title','alt','category','subcategory','style','path'])));
    $url=static fn(array $extra=[]): string=>'/admin/drawing-library.php?'.http_build_query(array_merge(['category'=>$cat,'subcategory'=>$sub,'q'=>$search],$extra),'','&',PHP_QUERY_RFC3986);
    page_start('Drawing library');
    echo '<link rel="stylesheet" href="/admin/drawing-library.css"><div class="sa-actions" style="justify-content:space-between"><h1>Drawing library</h1><a class="sa-link" href="/admin/">Back to administration</a></div>';
    message($notice);message($error,'error');
    echo '<section class="sa-card"><form method="get" class="draw-filters"><label class="sa-field">Category<select name="category"><option value="">All categories</option>';
    foreach($cats as $c)echo '<option value="'.e($c).'"'.($cat===$c?' selected':'').'>'.e($c).'</option>';
    echo '</select></label><label class="sa-field">Subcategory<select name="subcategory"><option value="">All subcategories</option>';
    foreach($subs as $s)echo '<option value="'.e($s).'"'.($sub===$s?' selected':'').'>'.e($s).'</option>';
    echo '</select></label><label class="sa-field">Search subject or style<input type="search" name="q" value="'.e($search).'" placeholder="Gecko, flowers, Māori-inspired"></label><button class="sa-button" type="submit">Filter</button><a class="sa-link" href="/admin/drawing-library.php">Clear</a></form><p>'.e($total).' drawings found.</p></section>';
    echo '<details class="sa-card"'.($edit||$error&&in_array($_POST['action']??'',['add','edit'],true)?' open':'').'><summary>'.($edit?'Edit drawing classification':'Add a drawing').'</summary><form method="post" enctype="multipart/form-data" action="'.e($url($edit?['edit'=>$editId]:[])).'">'.csrf_field().'<input type="hidden" name="action" value="'.($edit?'edit':'add').'">';
    if($edit)echo '<input type="hidden" name="id" value="'.e($editId).'"><img class="draw-edit-preview" src="'.e($edit['path']).'" alt="'.e($edit['alt']).'">';
    else {
        echo '<label class="sa-field">Upload a new drawing<input type="file" name="drawing" accept="image/jpeg,image/png,image/webp"></label>';
        text_field('path','Or existing local image path',(string)($v['path']??''),'text',false,'maxlength="255"');
    }
    echo '<div class="draw-fields">';
    text_field('title','Drawing title',(string)($v['title']??''),'text',true,'maxlength="240"');
    text_field('alt','Image alt text',(string)($v['alt']??''),'text',true,'maxlength="250"');
    text_field('category','Category',(string)($v['category']??''),'text',true,'maxlength="100" list="draw-cats"');
    text_field('subcategory','Subcategory',(string)($v['subcategory']??''),'text',true,'maxlength="100" list="draw-subs"');
    text_field('style','Style or theme',(string)($v['style']??''),'text',false,'maxlength="120" placeholder="Māori-inspired"');
    echo '</div><datalist id="draw-cats">';
    foreach($cats as $c)if($c!=='Unclassified')echo '<option value="'.e($c).'">';
    echo '</datalist><datalist id="draw-subs">';
    foreach(q('SELECT DISTINCT subcategory FROM drawing_library ORDER BY subcategory')->fetchAll(PDO::FETCH_COLUMN) as $s)if($s!=='Unclassified')echo '<option value="'.e($s).'">';
    echo '</datalist><div class="sa-actions"><button class="sa-button" type="submit">'.($edit?'Save classification':'Add drawing').'</button>';
    if($edit)echo '<a class="sa-link" href="'.e($url()).'">Cancel edit</a>';echo '</div></form></details>';
    if(!$rows)echo '<section class="sa-card"><p>No drawings match your filters.</p></section>';
    else {
        echo '<form method="post" action="'.e($url()).'" id="draw-draft-form">'.csrf_field().'<input type="hidden" name="action" value="draft"><section class="sa-card draw-draft"><div><h2>Create an article from existing drawings</h2><p>Select drawings below and create a draft. The original files will be reused.</p></div><div class="draw-draft-fields">';
        text_field('title','New article title',($_POST['action']??'')==='draft'?drawing_library_text($_POST['title']??'',240):'','text',true,'maxlength="240" placeholder="20 Free Animal Coloring Pages"');
        echo '<button class="sa-button" type="submit">Create draft</button><button class="sa-button secondary" type="button" id="draw-select-all">Select this page</button><span id="draw-selection-count" role="status">0 selected</span></div></section><div class="draw-grid">';
        $selected=($_POST['action']??'')==='draft'&&is_array($_POST['drawings']??null)?array_map('intval',$_POST['drawings']):[];
        foreach($rows as $row){
            $id=(int)$row['id'];$posts=$usage[$row['path']]??[];
            echo '<article class="draw-card sa-card"><label class="draw-choice"><input type="checkbox" name="drawings[]" value="'.$id.'"'.(in_array($id,$selected,true)?' checked':'').'><span>Select drawing</span></label><img class="draw-preview" src="'.e($row['path']).'" alt="'.e($row['alt']).'" loading="lazy" decoding="async"><h3>'.e($row['title']).'</h3><p class="draw-taxonomy">'.e($row['category']).' &rarr; '.e($row['subcategory']).'</p>';
            if($row['style']!=='')echo '<p class="draw-style">'.e($row['style']).'</p>';
            if($row['category']==='Unclassified')echo '<p class="draw-warning">Needs classification</p>';
            echo '<details class="draw-usage"><summary>Used in '.count($posts).' article'.(count($posts)===1?'':'s').'</summary>';
            if(!$posts)echo '<p>Not used yet.</p>';else {echo '<ul>';foreach($posts as $post)echo '<li><a href="/admin/?tab=edit&amp;id='.(int)$post['id'].'">'.e($post['title']).'</a> <small>('.e($post['status']).')</small></li>';echo '</ul>';}
            echo '</details><div class="draw-card-actions"><a class="sa-link" href="'.e($url(['edit'=>$id])).'">Edit</a><button type="button" class="sa-button secondary draw-copy" data-snippet="'.e(drawing_library_markdown($row)).'">Copy to post</button></div><details><summary>Image code</summary><textarea readonly rows="3" aria-label="Image Markdown">'.e(drawing_library_markdown($row)).'</textarea></details></article>';
        }
        echo '</div></form>';
    }
    echo '<nav class="sa-pagination">';
    if($page>1)echo '<a href="'.e($url(['page'=>$page-1])).'">Previous</a>';
    if($offset+$limit<$total)echo '<a href="'.e($url(['page'=>$page+1])).'">Next</a>';
    echo '</nav><script src="/admin/drawing-library.js" defer></script>';
    page_end();
} catch(Throwable $ex){service_error($ex);}
