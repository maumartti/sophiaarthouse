<?php
declare(strict_types=1);
require dirname(__DIR__, 2).'/app/blog.php';

try {
    $user = require_admin();

    // This endpoint accepts an actual image only; authentication and CSRF are
    // required, and the existing validated, non-executable upload folder is used.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        header('Content-Type: application/json; charset=utf-8');
        try {
            if (($_POST['action'] ?? '') !== 'upload_image') throw new DomainException('Invalid action.');
            $path = store_cover($_FILES['image'] ?? []);
            if (!$path || !preg_match('~^/uploads/blog/[a-f0-9]{32}\.(?:jpg|png)$~D', $path)) {
                throw new DomainException('Upload a JPEG or PNG image.');
            }
            echo json_encode(['url' => site_url($path)], JSON_THROW_ON_ERROR);
        } catch (DomainException $ex) {
            http_response_code(422);
            echo json_encode(['error' => $ex->getMessage()]);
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
            'keywords' => $board.', '.$product['style'].', wall art, art inspiration',
            'kind' => 'Artwork',
        ];
    }
    $posts = q("SELECT title,slug,locale,excerpt,cover_image FROM blog_posts WHERE locale='en' AND status='published' AND published_at<=UTC_TIMESTAMP() AND cover_image IS NOT NULL ORDER BY published_at DESC LIMIT 200")->fetchAll();
    foreach ($posts as $post) {
        $cover = cover_url($post['cover_image']);
        if ($cover !== $post['cover_image'] || !is_file(dirname(__DIR__).$cover)) continue;
        $items[] = [
            'image' => site_url($cover), 'title' => $post['title'],
            'board' => 'Art & Home Decor Inspiration', 'description' => $post['excerpt'],
            'link' => site_url(post_url($post)), 'keywords' => 'art inspiration, wall art, home decor',
            'kind' => 'Journal',
        ];
    }
    $config = [
        'items' => $items, 'baseUrl' => site_url('/'), 'csrf' => csrf(),
        'owner' => (int)$user['id'],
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
        <a class="active" href="/admin/pinterest.php">Pinterest</a>
    </nav>
    <div class="pin-heading">
        <div><h1>Pinterest planner</h1><p>Prepare five original pins per day. Import a scheduled CSV into Pinterest Business.</p></div>
        <a class="sa-button secondary" href="https://help.pinterest.com/en/business/article/bulk-upload-video-pins" target="_blank" rel="noopener noreferrer">Import instructions</a>
    </div>
    <div class="sa-grid pin-stats">
        <div class="sa-stat">Pins per day<strong>5</strong></div>
        <div class="sa-stat">Ready in this batch<strong id="pin-count">0 / 150</strong></div>
        <div class="sa-stat">Days covered<strong id="pin-days">0</strong></div>
        <div class="sa-stat">Schedule<strong id="pin-range">—</strong></div>
    </div>
    <section class="sa-card pin-controls">
        <div><h2>Schedule</h2><p>9:00, 12:00, 15:00, 18:00 and 21:00 in Cancún (UTC−5); dates in the CSV are converted to UTC.</p></div>
        <label class="sa-field">Start date<input id="pin-start" type="date" min="<?=e($config['tomorrow'])?>" value="<?=e($config['tomorrow'])?>"></label>
        <div class="sa-actions">
            <button type="button" id="pin-export" class="sa-button">Download Pinterest CSV</button>
            <button type="button" id="pin-clear" class="sa-button secondary">Clear batch</button>
        </div>
        <p class="pin-note">Up to 150 distinct images per 30-day batch. Your draft is stored in this browser; downloading does not publish the Pins. Upload the finished CSV in Pinterest Business → Settings → Import content.</p>
        <div id="pin-status" class="pin-status" role="status" aria-live="polite"></div>
    </section>
    <section class="sa-card">
        <div class="pin-section-title"><h2>Choose from Sophia Art House</h2><div class="sa-actions"><button type="button" id="pin-add-all" class="sa-button secondary">Add all visible</button></div></div>
        <div class="pin-filter"><label class="sa-field">Search artwork or Journal<input id="pin-search" type="search" placeholder="Search by title or board"></label></div>
        <div id="pin-catalog" class="pin-catalog"></div>
        <p class="pin-note">The catalogue contains gallery previews. Review every destination and promote only content that is ready to share.</p>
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
    <script src="/admin/pinterest.js" defer></script>
    <?php
    page_end();
} catch (Throwable $ex) {
    service_error($ex);
}
