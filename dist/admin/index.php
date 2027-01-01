<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/blog.php';
require_once dirname(__DIR__,2).'/app/drawing-library.php';
require_once dirname(__DIR__,2).'/app/coloring-activity.php';
require_once dirname(__DIR__,2).'/app/page-visits.php';
try {
    $u=require_admin();
    $tab=is_string($_GET['tab']??null)?$_GET['tab']:'dashboard';
    if(!in_array($tab,['dashboard','posts','edit','users','newsletter'],true))$tab='dashboard';
    $error='';$notice=take_flash();$edit=null;
    $id=max(0,(int)($_GET['id']??0));
    $cats=q('SELECT id,name FROM blog_categories ORDER BY name')->fetchAll();
    if($tab==='newsletter' && ($_GET['export']??'')==='csv'){
        header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="newsletter-subscribers.csv"');
        $rows=q("SELECT email,locale,confirmed_at FROM newsletter_subscribers WHERE status='subscribed' ORDER BY confirmed_at DESC");
        $out=fopen('php://output','w');fputcsv($out,['email','locale','confirmed_at'],',','"','');
        while($row=$rows->fetch()){foreach($row as &$v){if(is_string($v)&&preg_match('/^[=+\-@\t\r]/',$v))$v="'".$v;}unset($v);fputcsv($out,array_values($row),',','"','');}fclose($out);exit;
    }
    try {
        if($_SERVER['REQUEST_METHOD']==='POST'){
            verify_csrf();$action=$_POST['action']??'';
            if($action==='save_post'){
                $id=max(0,(int)($_POST['id']??0));$tab='edit';
                $old=$id?q('SELECT * FROM blog_posts WHERE id=?',[$id])->fetch():null;
                if($id&&!$old)throw new DomainException('Post not found.');
                $title=mb_substr(trim((string)($_POST['title']??'')),0,240);
                $content=trim((string)($_POST['content']??''));
                if($title===''||$content===''||strlen($content)>250000)throw new DomainException('Enter a title and content (maximum 250 KB).');
                $slug=blog_slug(trim((string)($_POST['slug']??''))?:$title);
                $lang=locale($_POST['locale']??'en');
                $excerpt=mb_substr(trim((string)($_POST['excerpt']??'')),0,500);
                if($excerpt==='')$excerpt=mb_substr(trim(preg_replace('/\s+/',' ',strip_tags($content))),0,220);
                $category=(int)($_POST['category_id']??0)?:null;
                if($category && !in_array($category,array_map(fn($c)=>(int)$c['id'],$cats),true))throw new DomainException('Invalid category.');
                $status=in_array($_POST['status']??'',['draft','published','archived'],true)?$_POST['status']:'draft';
                $key=strtolower(trim((string)($_POST['translation_key']??''))) ?: ($old['translation_key']??uuid4());
                if(!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD',$key))throw new DomainException('Translation group must be a UUID copied from the original post.');
                if(q('SELECT id FROM blog_posts WHERE locale=? AND (slug=? OR translation_key=?) AND id<>?',[$lang,$slug,$key,$id])->fetch())throw new DomainException('This slug or translation group already exists in the selected language.');
                $cover=$old['cover_image']??null;
                $typed=trim((string)($_POST['cover_image']??''));
                if($typed!=='' && cover_url($typed)!==$typed)throw new DomainException('Cover path must point to a valid local image.');
                if($typed!=='')$cover=$typed;
                if(($_POST['remove_cover']??'')==='yes')$cover=null;
                if(isset($_FILES['cover_upload']))$cover=store_cover($_FILES['cover_upload'])??$cover;
                $alt=mb_substr(trim((string)($_POST['cover_alt']??'')),0,250);
                $seoTitle=mb_substr(trim((string)($_POST['seo_title']??'')),0,240)?:null;
                $seoDesc=mb_substr(trim((string)($_POST['seo_description']??'')),0,320)?:null;
                $published=$status==='published'?($old['published_at']??gmdate('Y-m-d H:i:s')):($old['published_at']??null);
                $args=[$category,$lang,$key,$slug,$title,$excerpt,$content,$cover,$alt,$seoTitle,$seoDesc,$status,$published];
                if($id)q('UPDATE blog_posts SET category_id=?,locale=?,translation_key=?,slug=?,title=?,excerpt=?,content=?,cover_image=?,cover_alt=?,seo_title=?,seo_description=?,status=?,published_at=? WHERE id=?',[...$args,$id]);
                else {q('INSERT INTO blog_posts(category_id,locale,translation_key,slug,title,excerpt,content,cover_image,cover_alt,seo_title,seo_description,status,published_at,author_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[...$args,$u['id']]);$id=(int)db()->lastInsertId();}
                if(drawing_library_ready()) drawing_library_register_missing($content);
                q("INSERT INTO audit_log(actor_id,action,resource_type,resource_id) VALUES (?,'save','blog_post',?)",[$u['id'],$id]);
                flash('Post saved.');redirect('/admin/?tab=edit&id='.$id);
            }
            if($action==='archive'){
                $id=max(0,(int)($_POST['id']??0));
                q("UPDATE blog_posts SET status='archived' WHERE id=?",[$id]);
                q("INSERT INTO audit_log(actor_id,action,resource_type,resource_id) VALUES (?,'archive','blog_post',?)",[$u['id'],$id]);
                flash('Post archived.');redirect('/admin/?tab=posts');
            }
        }
    }catch(DomainException $ex){$error=$ex->getMessage();}
    if($tab==='edit'){
        $edit=$id?q('SELECT * FROM blog_posts WHERE id=?',[$id])->fetch():null;
        if($id&&!$edit){http_response_code(404);$tab='posts';$error='Post not found.';}
        if($error && ($_POST['action']??'')==='save_post')$edit=array_merge($edit?:[],array_intersect_key($_POST,array_flip(['title','slug','excerpt','content','category_id','locale','translation_key','cover_image','cover_alt','seo_title','seo_description','status'])));
    }
    page_start('Administration');
    echo '<div class="sa-actions" style="justify-content:space-between"><h1>Administration</h1><a class="sa-button" href="/admin/?tab=edit">+ New post</a></div><nav class="sa-nav">';
    foreach(['dashboard'=>'Overview','posts'=>'Blog posts','users'=>'Users','newsletter'=>'Newsletter'] as $k=>$label)echo '<a class="'.(($tab===$k||$tab==='edit'&&$k==='posts')?'active':'').'" href="/admin/?tab='.$k.'">'.e($label).'</a>';
    echo '<a href="/admin/drawing-library.php">Drawing library</a><a href="/admin/covers.php">Covers</a><a href="/admin/pinterest.php">Pinterest</a><a href="/admin/pinterest2.php">Pinterest 2</a></nav>';message($notice);message($error,'error');
    if($tab==='dashboard'){
        $stats=['Published posts'=>"SELECT COUNT(*) FROM blog_posts WHERE status='published' AND published_at<=UTC_TIMESTAMP()", 'Draft posts'=>"SELECT COUNT(*) FROM blog_posts WHERE status='draft'",'Registered users'=>'SELECT COUNT(*) FROM users','Confirmed subscribers'=>"SELECT COUNT(*) FROM newsletter_subscribers WHERE status='subscribed'"];
        echo '<div class="sa-grid">';foreach($stats as $label=>$sql)echo '<div class="sa-stat">'.e($label).'<strong>'.e(q($sql)->fetchColumn()).'</strong></div>';echo '</div><div class="sa-card"><h2>Quick actions</h2><div class="sa-actions"><a class="sa-button" href="/admin/?tab=edit">Write a post</a><a class="sa-button secondary" href="/journal/" target="_blank" rel="noopener">View Journal</a><a class="sa-button secondary" href="/sitemap-blog.php" target="_blank" rel="noopener">Blog sitemap</a><a class="sa-button secondary" href="/admin/pinterest.php">Pinterest planner</a></div><p>Publish articles and manage the audience. Payments and digital delivery are not enabled yet.</p></div>';
    }
    if($tab==='dashboard'){
        echo '<section class="sa-card" id="coloring-activity"><h2>Coloring page activity</h2>';
        if(!coloring_activity_ready()){
            echo '<p>Import <code>database/coloring-activity.sql</code> to enable the counters. The coloring buttons still work.</p>';
        }else{
            $totals=q('SELECT COALESCE(SUM(download_clicks),0) AS downloads,COALESCE(SUM(color_clicks),0) AS colors,COUNT(DISTINCT image_path) AS drawings FROM coloring_activity')->fetch();
            echo '<div class="sa-grid">';
            foreach(['Download clicks'=>$totals['downloads'],'Color Here clicks'=>$totals['colors'],'Drawings clicked'=>$totals['drawings']] as $label=>$value){
                echo '<div class="sa-stat">'.e($label).'<strong>'.e($value).'</strong></div>';
            }
            echo '</div><p class="sa-help">All-time button clicks, not unique visitors or completed downloads. Logged-in administrators and traffic identified as Quintana Roo, MX, are excluded. Email-pack download buttons count clicks to the signup form.</p>';
            $pg=max(1,min(10000,(int)($_GET['activity_page']??1)));$offset=($pg-1)*30;
            $rows=q("SELECT a.*,p.title AS post_title,p.slug,p.locale FROM coloring_activity a
                LEFT JOIN blog_posts p ON p.id=a.post_id
                ORDER BY (a.download_clicks+a.color_clicks) DESC,a.last_clicked_at DESC,a.post_id,a.image_path
                LIMIT 31 OFFSET {$offset}")->fetchAll();
            $more=count($rows)>30;if($more)array_pop($rows);
            if(!$rows)echo '<p>No coloring page clicks recorded yet.</p>';
            else {
                echo '<div class="sa-table-wrap"><table class="sa-table"><thead><tr><th>Drawing</th><th>Article / gallery</th><th>Downloads</th><th>Color Here</th><th>Last click (UTC)</th></tr></thead><tbody>';
                foreach($rows as $row){
                    $path=$row['image_path'];
                    $preview=coloring_image_path_valid($path)?'<a href="'.e($path).'" target="_blank" rel="noopener"><img src="'.e($path).'" alt="" width="64" height="64" loading="lazy" style="object-fit:contain;vertical-align:middle;background:#fff;margin-right:10px"></a>':'';
                    $source=(int)$row['post_id']===0?'<a class="sa-link" href="/freebies/cozy-bold-coloring-pages/">Cozy Bold Coloring Pages</a>':($row['post_title']!==null?'<a class="sa-link" href="'.e(post_url($row)).'" target="_blank" rel="noopener">'.e($row['post_title']).'</a>':'Deleted article #'.e($row['post_id']));
                    echo '<tr><td>'.$preview.e($row['image_title']).'</td><td>'.$source.'</td><td>'.e($row['download_clicks']).'</td><td>'.e($row['color_clicks']).'</td><td>'.e($row['last_clicked_at']).'</td></tr>';
                }
                echo '</tbody></table></div>';
            }
            echo '<div class="sa-pagination">';
            if($pg>1)echo '<a class="sa-link" href="/admin/?activity_page='.($pg-1).'#coloring-activity">Previous</a>';
            if($more)echo '<a class="sa-link" href="/admin/?activity_page='.($pg+1).'#coloring-activity">Next</a>';
            echo '</div>';
        }
        echo '</section>';
    }
    if($tab==='dashboard'){
        echo '<section class="sa-card" id="recent-visits"><div class="sa-actions" style="justify-content:space-between"><h2>Latest visits</h2><a class="sa-button secondary" href="/admin/#recent-visits">Refresh</a></div>';
        if(!page_visits_ready()){
            echo '<p>Import <code>database/page-visits.sql</code> to start logging public page visits.</p>';
        }else{
            if(!is_readable(ANALYTICS_CITY_MMDB)||!function_exists('proc_open')||!is_executable('/usr/bin/mmdblookup'))echo '<p class="sa-help">Regional exclusion requires local City Lite geolocation. Run <code>sudo bash bin/install-visit-geolocation.sh</code> on the server and ensure PHP can use the lookup tool.</p>';
            $pg=max(1,min(10000,(int)($_GET['visits_page']??1)));$offset=($pg-1)*50;
            $visits=q("SELECT country_code,page_path,visited_at FROM page_visits ORDER BY visited_at DESC,id DESC LIMIT 51 OFFSET {$offset}")->fetchAll();
            $more=count($visits)>50;if($more)array_pop($visits);
            if(!$visits)echo '<p>No public visits recorded yet.</p>';
            else {
                echo '<div class="sa-table-wrap"><table class="sa-table"><thead><tr><th>Country</th><th>Visited URL</th><th>Date / time (UTC)</th></tr></thead><tbody>';
                foreach($visits as $visit){
                    $country=page_visit_country_code($visit['country_code'])??'—';
                    $path=page_visit_path($visit['page_path']);
                    $url=$path!==null?'<a class="sa-link" href="'.e($path).'" target="_blank" rel="noopener" style="overflow-wrap:anywhere">'.e($path).'</a>':e($visit['page_path']);
                    echo '<tr><td><strong>'.e($country).'</strong></td><td>'.$url.'</td><td style="white-space:nowrap">'.e($visit['visited_at']).'</td></tr>';
                }
                echo '</tbody></table></div>';
            }
            echo '<div class="sa-pagination">';
            if($pg>1)echo '<a class="sa-link" href="/admin/?visits_page='.($pg-1).'#recent-visits">Previous</a>';
            if($more)echo '<a class="sa-link" href="/admin/?visits_page='.($pg+1).'#recent-visits">Next</a>';
            echo '</div><p class="sa-help">Public page views, not unique visitors. Logged-in administrators and traffic identified as Quintana Roo, MX, are excluded. A dash means the country was not available. <a href="https://db-ip.com/" target="_blank" rel="noopener">IP Geolocation by DB-IP</a>.</p>';
        }
        echo '</section>';
    }
    if($tab==='posts'){
        $pg=max(1,min(10000,(int)($_GET['page']??1)));$offset=($pg-1)*30;
        $rows=q("SELECT id,slug,locale,title,status,published_at,updated_at FROM blog_posts ORDER BY updated_at DESC LIMIT 30 OFFSET {$offset}")->fetchAll();
        echo '<section class="sa-card"><h2>Blog posts</h2><p>The three original static Journal articles remain published separately.</p>';
        if(!$rows)echo '<p>No database posts yet. Create your first article.</p>';
        else {echo '<div class="sa-table-wrap"><table class="sa-table"><thead><tr><th>Title</th><th>Language</th><th>Status</th><th>Updated (UTC)</th><th>Actions</th></tr></thead><tbody>';
            foreach($rows as $p){echo '<tr><td>'.e($p['title']).'</td><td>'.e(strtoupper($p['locale'])).'</td><td><span class="sa-badge '.e($p['status']).'">'.e($p['status']).'</span></td><td>'.e($p['updated_at']).'</td><td><a class="sa-link" href="/admin/?tab=edit&amp;id='.$p['id'].'">Edit</a>';if($p['status']==='published')echo ' · <a class="sa-link" href="'.e(post_url($p)).'" target="_blank" rel="noopener">View</a>';echo '</td></tr>';}
            echo '</tbody></table></div>';}
        echo '<div class="sa-pagination">';if($pg>1)echo '<a class="sa-link" href="/admin/?tab=posts&amp;page='.($pg-1).'">Previous</a>';if(count($rows)===30)echo '<a class="sa-link" href="/admin/?tab=posts&amp;page='.($pg+1).'">Next</a>';echo '</div></section>';
    }
    if($tab==='edit'){
        $p=$edit?:[];
        echo '<h2>'.($id?'Edit post':'Write a new post').'</h2><form method="post" enctype="multipart/form-data" action="/admin/?tab=edit'.($id?'&amp;id='.$id:'').'">'.csrf_field().'<input type="hidden" name="action" value="save_post"><input type="hidden" name="id" value="'.e($id).'"><div class="sa-editor"><section class="sa-card">';
        text_field('title','Article title',$p['title']??'','text',true,'maxlength="240"');
        text_field('slug','URL slug (optional; generated from title)',$p['slug']??'','text',false,'maxlength="180"');
        echo '<label class="sa-field">Summary<textarea name="excerpt" maxlength="500">'.e($p['excerpt']??'').'</textarea></label><div class="sa-actions"><a class="sa-button secondary" href="/admin/drawing-library.php" target="_blank" rel="noopener">Browse reusable drawings</a></div><label class="sa-field">Article content<textarea name="content" required>'.e($p['content']??'').'</textarea></label><p class="sa-help">Format using ## Heading, ### Subheading, **bold**, bullet lines starting with -, [link text](/collections/example/) for internal links, and blank lines between paragraphs. Add an image on its own line using ![Descriptive alt text](/assets/example.png), or append {download} to show a free download button. HTML is displayed as text.</p>';
        text_field('seo_title','SEO title',$p['seo_title']??'','text',false,'maxlength="240"');
        echo '<label class="sa-field">SEO description<textarea name="seo_description" maxlength="320">'.e($p['seo_description']??'').'</textarea></label></section><aside class="sa-card"><h2>Publishing</h2><label class="sa-field">Status<select name="status">';
        foreach(['draft','published','archived'] as $s)echo '<option value="'.$s.'" '.(($p['status']??'draft')===$s?'selected':'').'>'.ucfirst($s).'</option>';echo '</select></label><label class="sa-field">Language<select name="locale">';
        foreach(SOPHIA_LANGS as $k=>$v)echo '<option value="'.$k.'" '.(($p['locale']??'en')===$k?'selected':'').'>'.e($v).'</option>';echo '</select></label><label class="sa-field">Category<select name="category_id"><option value="0">None</option>';
        foreach($cats as $c)echo '<option value="'.$c['id'].'" '.((int)($p['category_id']??0)===(int)$c['id']?'selected':'').'>'.e($c['name']).'</option>';echo '</select></label>';
        text_field('translation_key','Translation group (optional)',$p['translation_key']??'','text',false);echo '<p class="sa-help">Copy this UUID to another language version to connect hreflang.</p><label class="sa-field">Cover image upload<input type="file" name="cover_upload" accept="image/jpeg,image/png,image/webp"></label>';
        if(!empty($p['cover_image']))echo '<img class="sa-cover" alt="" src="'.e(cover_url($p['cover_image'])).'">';
        text_field('cover_image','Or local image path',$p['cover_image']??'','text',false,'maxlength="255"');text_field('cover_alt','Cover alt text',$p['cover_alt']??'','text',false,'maxlength="250"');
        echo '<label><input type="checkbox" name="remove_cover" value="yes"> Remove existing cover</label><div class="sa-actions"><button class="sa-button sa-wide">Save post</button></div>';
        if(($p['status']??'')==='published'&&$id)echo '<a class="sa-link" href="'.e(post_url($p)).'" target="_blank" rel="noopener">View public post</a>';
        echo '</aside></div></form>';
        if($id)echo '<form method="post" action="/admin/?tab=edit&amp;id='.$id.'">'.csrf_field().'<input type="hidden" name="action" value="archive"><input type="hidden" name="id" value="'.$id.'"><button class="sa-button danger">Archive post</button></form>';
    }
    if($tab==='users'||$tab==='newsletter'){
        $isUsers=$tab==='users';$pg=max(1,min(10000,(int)($_GET['page']??1)));$offset=($pg-1)*50;
        $rows=q($isUsers?"SELECT name,email,role,status,created_at,email_verified_at FROM users ORDER BY created_at DESC LIMIT 50 OFFSET {$offset}":"SELECT email,locale,status,created_at,confirmed_at FROM newsletter_subscribers ORDER BY created_at DESC LIMIT 50 OFFSET {$offset}")->fetchAll();
        echo '<section class="sa-card"><h2>'.($isUsers?'Registered users':'Newsletter subscriptions').'</h2>';
        if(!$isUsers)echo '<a class="sa-button secondary" href="/admin/?tab=newsletter&amp;export=csv">Export confirmed subscribers CSV</a>';
        if(!$rows)echo '<p>No records yet.</p>';
        else {echo '<div class="sa-table-wrap"><table class="sa-table"><thead><tr>';
            foreach(array_keys($rows[0]) as $field)echo '<th>'.e(ucfirst(str_replace('_',' ',$field))).'</th>';echo '</tr></thead><tbody>';
            foreach($rows as $row){echo '<tr>';foreach($row as $v)echo '<td>'.e($v??'—').'</td>';echo '</tr>';}echo '</tbody></table></div>';}
        echo '<div class="sa-pagination">';if($pg>1)echo '<a class="sa-link" href="/admin/?tab='.$tab.'&amp;page='.($pg-1).'">Previous</a>';if(count($rows)===50)echo '<a class="sa-link" href="/admin/?tab='.$tab.'&amp;page='.($pg+1).'">Next</a>';echo '</div></section>';
    }
    page_end();
}catch(Throwable $ex){service_error($ex);}



