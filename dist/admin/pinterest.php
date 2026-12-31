<?php
declare(strict_types=1);
require dirname(__DIR__, 2).'/app/blog.php';
require dirname(__DIR__, 2).'/app/pinterest-ai.php';
require_once dirname(__DIR__, 2).'/app/product-previews.php';
require_once dirname(__DIR__, 2).'/app/freebie-packs.php';

try {
    $user = require_admin();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && ($_GET['mode'] ?? '') !== 'planner') redirect('/admin/pinterest-collections.php');
    $ai = pinterest_ai_settings();

    // This endpoint accepts an actual image only; authentication and CSRF are
    // required, and the existing validated, non-executable upload folder is used.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        header('Content-Type: application/json; charset=utf-8');
        try {
            $action = $_POST['action'] ?? '';
            if ($action === 'generate_image') {
                if (!$ai) throw new DomainException('Configure the OpenAI API key on the server first.');
                foreach (['theme','subject','quality','link','focus'] as $field) {
                    if (!is_string($_POST[$field] ?? null)) throw new DomainException('Invalid generation parameters.');
                }
                // Release the session lock during the slow API call; the SQL
                // counter still records each attempted request atomically.
                session_write_close();
                ignore_user_abort(true);
                echo json_encode(pinterest_ai_generate($ai,$_POST['theme'],$_POST['subject'],$_POST['quality'],$_POST['link'],$_POST['focus']),JSON_THROW_ON_ERROR);
            } elseif ($action === 'save_mockup') {
                if (!$ai) throw new DomainException('Configure image storage first.');
                if (!is_string($_POST['source']??null)) throw new DomainException('Invalid source artwork.');
                $room=$_POST['room']??'living-room';
                if (!is_string($room)) throw new DomainException('Invalid mockup room.');
                echo json_encode(['row'=>pinterest_ai_save_mockup($ai,$_POST['source'],$_FILES['image']??[],$room)],JSON_THROW_ON_ERROR);
            } elseif ($action === 'publish_product_preview') {
                if (!is_string($_POST['source']??null)) throw new DomainException('Invalid source artwork.');
                echo json_encode(publish_pinterest_product($_POST['source']),JSON_THROW_ON_ERROR);
            } elseif ($action === 'create_freebie_draft') {
                if (!is_string($_POST['title']??null) || !is_string($_POST['sources']??null)) throw new DomainException('Invalid freebie selection.');
                $sources=json_decode($_POST['sources'],true);
                if (!is_array($sources)) throw new DomainException('Invalid freebie selection.');
                echo json_encode(create_pinterest_freebie_draft($_POST['title'],$sources,(int)$user['id']),JSON_THROW_ON_ERROR);
            } elseif ($action === 'upload_image') {
                $path = store_cover($_FILES['image'] ?? []);
                if (!$path || !preg_match('~^/uploads/blog/[a-f0-9]{32}\.(?:jpg|png)$~D', $path)) {
                    throw new DomainException('Upload a JPEG or PNG image.');
                }
                echo json_encode(['url' => site_url($path)], JSON_THROW_ON_ERROR);
            } else throw new DomainException('Invalid action.');
        } catch (DomainException $ex) {
            http_response_code(422);
            $result=['error'=>$ex->getMessage()];
            echo json_encode($result);
        }
        exit;
    }

    $catalog = json_decode((string)file_get_contents(dirname(__DIR__, 2).'/catalog.json'), true, 512, JSON_THROW_ON_ERROR);
    $categories = [];
    foreach ($catalog['categories'] as $category) $categories[$category['slug']] = $category['name'];
    $items = [];
    foreach ($catalog['products'] as $product) {
        $slug = $product['slug'];
        if (!preg_match('/^[a-z0-9-]+$/D', $slug) || !is_file(dirname(__DIR__).'/assets/prints/'.$slug.'.webp')) continue;
        $board = $categories[$product['categories'][0] ?? ''] ?? 'Art Prints';
        $items[] = [
            'image' => site_url('/assets/prints/'.$slug.'.webp'),
            'title' => $product['name'].' | '.$board,
            'board' => $board,
            'description' => $product['description'],
            'link' => site_url('/art/'.$slug.'/'),
            'keywords' => $board.', '.$product['style'].', wall art, wall art prints, art inspiration',
            'kind' => 'Artwork',
        ];
    }
    $posts = q("SELECT p.title,p.slug,p.locale,p.excerpt,p.cover_image,c.slug AS category_slug FROM blog_posts p LEFT JOIN blog_categories c ON c.id=p.category_id WHERE p.locale='en' AND p.status='published' AND p.published_at<=UTC_TIMESTAMP() AND p.cover_image IS NOT NULL ORDER BY p.published_at DESC LIMIT 200")->fetchAll();
    foreach ($posts as $post) {
        $cover = cover_url($post['cover_image']);
        if ($cover !== $post['cover_image'] || !is_file(dirname(__DIR__).$cover)) continue;
        $items[] = [
            'image' => site_url($cover), 'title' => $post['title'],
            'board' => ($post['category_slug']??'')==='freebies'?'Free Printables':'Art & Home Decor Inspiration', 'description' => $post['excerpt'],
            'link' => site_url(post_url($post)), 'keywords' => ($post['category_slug']??'')==='freebies'?'free printables, coloring pages, printable art':'art inspiration, wall art, home decor',
            'kind' => ($post['category_slug']??'')==='freebies'?'Freebie collection':'Journal',
        ];
    }
    $items = array_merge(pinterest_ai_gallery($ai),$items);
    $freebieUrls=published_freebie_source_map();
    foreach($items as &$item) if(($item['variant']??'')==='freebie' && isset($freebieUrls[$item['id']])) { $item['freebie_url']=$freebieUrls[$item['id']]; if($item['link']===site_url('/freebies/'))$item['link']=$item['freebie_url']; }
    unset($item);
    $productsReady=product_previews_ready();
    $productUrls=$productsReady?preview_product_map():[];
    foreach($items as &$item) {
        $source=$item['pair_id']??'';
        if(isset($productUrls[$source])) {
            $item['product_url']=$productUrls[$source];
            // Respect an explicitly chosen custom destination; link home-default pins
            // to their new public product preview.
            if($item['link']===site_url('/'))$item['link']=$productUrls[$source];
        }
    }
    unset($item);
    $config = [
        'items' => $items, 'baseUrl' => site_url('/'), 'csrf' => csrf(),
        'ai' => ['enabled'=>(bool)$ai,'themes'=>pinterest_ai_themes(),'freebies'=>pinterest_ai_freebie_themes()],
        'owner' => (int)$user['id'],
        'productsReady'=>$productsReady,
        'today' => (new DateTimeImmutable('today', new DateTimeZone('America/Cancun')))->format('Y-m-d'),
        'tomorrow' => (new DateTimeImmutable('tomorrow', new DateTimeZone('America/Cancun')))->format('Y-m-d'),
    ];

    page_start('Pinterest planner');
    ?>
    <link rel="stylesheet" href="/admin/pinterest.css">
    <nav class="sa-nav">
        <a href="/admin/">Overview</a>
        <a href="/admin/?tab=posts">Blog posts</a>
        <a href="/admin/?tab=users">Users</a>
        <a href="/admin/?tab=newsletter">Newsletter</a>
        <a href="/admin/drawing-library.php">Drawing library</a>
        <a href="/admin/covers.php">Covers</a>
        <a class="active" href="/admin/pinterest.php?mode=planner">Pinterest</a><a href="/admin/pinterest2.php">Pinterest 2</a>
    </nav>
    <div class="pin-heading">
        <div><h1>Pinterest planner</h1><p>Prepare up to seven Pins per day. Each Pin gets a relevant board and scheduled date in your Pinterest CSV.</p></div>
        <a class="sa-button secondary" href="https://help.pinterest.com/en/business/article/bulk-upload-video-pins" target="_blank" rel="noopener noreferrer">Import instructions</a>
    </div>
    <div class="sa-grid pin-stats">
        <div class="sa-stat">Pins per day<strong>7</strong></div>
        <div class="sa-stat">Ready in this batch<strong id="pin-count">0 / 196</strong></div>
        <div class="sa-stat">Days scheduled<strong id="pin-days">0</strong></div>
        <div class="sa-stat">Schedule<strong id="pin-range">—</strong></div>
    </div>
    <section class="sa-card pin-controls">
        <div><h2>Schedule</h2><p>8:00, 10:00, 12:00, 15:00, 17:00, 19:00 and 21:00 in Cancún (UTC−5); dates in the CSV are converted to UTC. If you choose today, select how many hours after CSV download the first Pin should be published (minimum three).</p></div>
        <label class="sa-field">Start date<input id="pin-start" type="date" min="<?=e($config['today'])?>" value="<?=e($config['tomorrow'])?>"></label>
        <div id="pin-start-delay-field" hidden>
            <label class="sa-field">First Pin after download
                <select id="pin-start-delay">
                    <?php for ($hours=3;$hours<=24;$hours++): ?>
                        <option value="<?=$hours?>"><?=$hours?> hours from now</option>
                    <?php endfor; ?>
                </select>
            </label>
        </div>
        <div class="sa-actions">
            <button type="button" id="pin-export" class="sa-button">Download Pinterest CSV</button>
            <button type="button" id="pin-clear" class="sa-button secondary">Clear batch</button>
        </div>
        <p class="pin-note">Up to 196 distinct images per 28-day batch, under the 200-Pin CSV limit. Your draft is stored in this browser; downloading does not publish the Pins. Upload the finished CSV in Pinterest Business → Settings → Import content.</p>
        <div id="pin-status" class="pin-status" role="status" aria-live="polite"></div>
    </section>
    <section class="sa-card" id="pin-generator">
        <div class="pin-section-title">
            <h2>AI artwork &amp; freebies generator</h2>
        </div>
        <p>Create up to seven original vertical artworks or printable freebies at a time. Auto selects a relevant category for each subject. Choose the artwork, a living-room or bedroom mockup, or both room settings. Mockups reuse the same artwork without another paid image request.</p>
        <?php if (!$ai): ?>
        <div class="sa-message">To activate generation, run <code>sudo php8.3 bin/configure-pinterest-ai.php</code> on the server with your OpenAI API key, then reload this page.</div>
        <?php endif; ?>
        <div class="pin-form">
            <label class="sa-field">Content type / board<select id="pin-ai-theme">
                <option value="auto" selected>Auto — mix themes and choose the best board</option>
                <optgroup label="Art &amp; wall decor">
                <?php foreach (pinterest_ai_themes() as $value=>$theme): ?>
                <option value="<?=e($value)?>"><?=e($theme['board'])?></option>
                <?php endforeach; ?>
                </optgroup><optgroup label="Freebies &amp; printables">
                <?php foreach (pinterest_ai_freebie_themes() as $value=>$theme): ?>
                <option value="<?=e($value)?>"><?=e($theme['board'])?></option>
                <?php endforeach; ?>
                </optgroup>
            </select></label>
            <label class="sa-field">Image quality<select id="pin-ai-quality"><option value="low">Low (economy)</option><option value="medium" selected>Medium</option><option value="high">High (higher cost)</option></select></label>
            <label class="sa-field pin-wide">Pin versions<select id="pin-ai-mode"><option value="both" selected>Artwork + mockup(s)</option><option value="artwork">Artwork only</option><option value="mockup">Mockup only</option></select></label>
            <label class="sa-field pin-wide">Mockup room<select id="pin-ai-room"><option value="auto" selected>Auto — bedroom for above-bed searches; otherwise living room</option><option value="living-room">Living room · sofa</option><option value="bedroom">Bedroom · bed</option><option value="both">Both rooms · two mockups</option></select></label>
            <label class="sa-field pin-wide">Pinterest search focus (search estimates supplied by Sophia Art House)<select id="pin-ai-focus">
                <?php foreach (pinterest_ai_focuses() as $value=>$seo): ?>
                <option value="<?=e($value)?>" <?= $value==='prints'?'selected':'' ?>><?=e($seo['keyword'].' · '.$seo['volume'])?></option>
                <?php endforeach; ?>
            </select></label>
            <label class="sa-field pin-wide">Destination URL<input id="pin-ai-link" type="url" value="<?=e(site_url('/'))?>"></label>
            <div class="sa-field pin-wide">
                <div class="pin-section-title" style="margin-bottom:8px">
                    <label for="pin-ai-subjects">Subjects (one per line, up to seven)</label>
                    <button type="button" id="pin-ai-suggest" class="sa-button secondary">Generate 7 subjects</button>
                </div>
                <textarea id="pin-ai-subjects" rows="7" placeholder="Click Generate 7 subjects for fresh ideas, or write your own."></textarea>
                <span class="pin-note" id="pin-ai-batch-summary" aria-live="polite"></span>
            </div>
        </div>
        <div class="sa-actions" style="margin-top:16px">
            <button type="button" id="pin-ai-generate" class="sa-button" <?= !$ai ? 'disabled' : '' ?>>Generate and add to batch</button>
        </div>
        <p class="pin-note">Each generation starts a new batch, replacing the previous draft when the first new Pin is ready. Download your previous CSV before generating again. Saved images remain in the library. Each artwork uses one paid OpenAI request. The living-room and bedroom mockups reuse the same artwork at no additional image API cost. Room-related search terms are used only for relevant Pins. Paired Pins are scheduled on different days. Generating subjects is free; images are generated only when you confirm. The draft does not publish automatically. Failed or timed-out requests may still be billed; review the image library before retrying.</p>
        <p id="pin-ai-status" class="pin-status" role="status" aria-live="polite"></p>
        <div class="sa-divider"></div>
        <h3>Create a Freebies collection from the batch</h3>
        <p>Generate and review your free printable pages, then create an editable Journal draft. Publish it from the blog editor to make its email download form and Pinterest destination available. No additional image API requests.</p>
        <label class="sa-field">Collection title<input id="pin-freebie-title" maxlength="120" placeholder="e.g. 7 Free Botanical Coloring Pages"></label>
        <button type="button" id="pin-freebie-draft" class="sa-button secondary" disabled>Create Freebies draft</button>
        <div id="pin-freebie-result" class="pin-status" role="status" aria-live="polite"></div>
    </section>
    <section class="sa-card">
        <div class="pin-section-title"><h2>Choose from Sophia Art House</h2><div class="sa-actions"><button type="button" id="pin-add-all" class="sa-button secondary">Add all visible</button></div></div>
        <?php if (!$productsReady): ?><p class="pin-note">To add artworks to the shop, run <code>php8.3 bin/install-product-previews.php</code> on the server once.</p><?php endif; ?>
        <div class="pin-filter"><label class="sa-field">Search artworks, AI images or Journal<input id="pin-search" type="search" placeholder="Search by title or board"></label></div>
        <div id="pin-catalog" class="pin-catalog"></div>
        <p class="pin-note">The library also includes the 300 most recent generated images. Add an original artwork to the shop as a $6.99 digital preview; existing mockups are included automatically. No checkout or download is activated. Review every destination and promote only content that is ready to share.</p>
    </section>
    <section class="sa-card">
        <h2>Add original images</h2>
        <p>Upload one or several original artworks to create new Pins; the same defaults can be edited per Pin below. Images are converted to public JPEGs for Pinterest.</p>
        <div class="pin-form">
            <label class="sa-field">Images (JPEG, PNG or WebP)<input id="pin-files" type="file" multiple accept="image/jpeg,image/png,image/webp"></label>
            <label class="sa-field">Pinterest board<input id="pin-custom-board" maxlength="100" value="Vintage Botanical Prints"></label>
            <label class="sa-field">Destination URL<input id="pin-custom-link" type="url" value="<?=e(site_url('/'))?>"></label>
            <label class="sa-field">Keywords (comma separated)<input id="pin-custom-keywords" value="vintage art, botanical prints, wall art"></label>
            <label class="sa-field pin-wide">Description<textarea id="pin-custom-description" maxlength="500" placeholder="Write an English description relevant to the images."></textarea></label>
        </div>
        <button type="button" id="pin-upload" class="sa-button secondary">Upload and add images</button>
    </section>
    <section class="sa-card">
        <div class="pin-section-title"><h2>Batch preview</h2><span class="pin-note">Edit each Pin before download.</span></div>
        <div id="pin-queue"></div>
    </section>
    <script type="application/json" id="pin-config"><?=json_encode($config, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?></script>
    <script src="/admin/pinterest-mockup-template.js?v=1" defer></script>
    <script src="/admin/pinterest-bedroom-template.js?v=1" defer></script>
    <script src="/admin/pinterest.js?v=11" defer></script>
    <?php
    page_end();
} catch (Throwable $ex) {
    service_error($ex);
}


