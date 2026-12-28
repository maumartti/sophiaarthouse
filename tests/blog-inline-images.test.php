<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require dirname(__DIR__).'/app/blog.php';
function check(bool $condition,string $message): void {
    if (!$condition) {fwrite(STDERR,$message.PHP_EOL);exit(1);}
}
$data=json_decode(file_get_contents(dirname(__DIR__).'/content/posts/valentine-coloring-pages.json'),true,512,JSON_THROW_ON_ERROR);
$images=blog_content_images($data['content']);
$html=render_blog_content($data['content'],'free-valentine-pack');
check(count($images)===10,'Expected ten unique images');
check(substr_count($html,'<figure class="sa-article-figure">')===10,'Expected ten inline figures');
check(substr_count($html,' download aria-label=')===0,'Individual downloads should not be offered in this set');
check(substr_count($html,'href="#free-valentine-pack"')===10,'Expected one pack signup anchor below each image');
check(substr_count($html,'>Download</a>')===10,'Expected ten Download buttons');
check(count(array_unique(array_column($images,'alt')))===10,'Expected ten distinct alt descriptions');
foreach ($images as $img) check(is_file(dirname(__DIR__).'/dist'.$img['path']),'Missing asset: '.$img['path']);
check(blog_inline_image('![bad](https://example.org/tracker.png)')===null,'External image accepted');
check(blog_inline_image('![bad](/assets/../private.png)')===null,'Unsafe path accepted');
check(!str_contains(render_blog_content('<script>alert(1)</script>'),'<script>'),'Raw script not escaped');
check(!str_contains(render_blog_content('![Example](/assets/botanical-hero.webp)'),' download aria-label='),'Unexpected download button');
check(str_contains(render_blog_content('![Example](/assets/botanical-hero.webp) {download}'),' download aria-label='),'Explicit downloads must still work in other articles');
echo 'Blog image checks passed.'.PHP_EOL;
