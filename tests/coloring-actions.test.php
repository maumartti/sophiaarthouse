<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/coloring-activity.php';
function coloring_check(bool $condition,string $message): void {
    if(!$condition){fwrite(STDERR,$message.PHP_EOL);exit(1);}
}
$path='/uploads/blog/0123456789abcdef0123456789abcdef.jpg';
$body='![Beach coloring page]('.$path.') {download}';
$html=render_blog_content($body,null,17);
coloring_check(str_contains($html,'href="'.$path.'" download'),'Individual download must remain available');
coloring_check(substr_count($html,'data-coloring-action="download"')===1,'Download click not instrumented exactly once');
coloring_check(substr_count($html,'data-coloring-action="color"')===1,'Color click not instrumented exactly once');
coloring_check(str_contains($html,'/freebies/color.php?post=17&amp;image='.rawurlencode($path)),'Painting link must open the exact drawing');
coloring_check(!str_contains(render_blog_content('![Completed tutorial]('.$path.')',null,17),'Color Here'),'Non-coloring tutorial received an editor button');
$legacy=render_blog_content('![Free Printable Coloring Page]('.$path.')','freebie-pack',17);
coloring_check(str_contains($legacy,'href="#freebie-pack"'),'Email download flow was changed');
coloring_check(str_contains($legacy,'Color Here'),'Legacy coloring pack has no editor');
$art=render_blog_content('![Free Printable Wall Art]('.$path.')','freebie-pack',17);
coloring_check(!str_contains($art,'Color Here'),'Decorative printable should not get a coloring editor');
$valentine=render_blog_content('![Lovebirds]('.$path.')','free-valentine-pack',17);
coloring_check(str_contains($valentine,'Color Here'),'Valentine pack must support coloring');
coloring_check(!coloring_image_path_valid('/assets/../private.jpg'),'Unsafe image path accepted');
coloring_check(!coloring_image_path_valid('https://example.org/file.jpg'),'Remote image accepted');
coloring_check(coloring_resolve('invalid',$path)===null,'Invalid post ID accepted');
coloring_check(coloring_resolve('0',$path)===null,'Unapproved Cozy path accepted');
$cozy=coloring_resolve('0','/assets/freebies/cozy-bold-coloring-pages/drawings/cozy-kitchen.webp');
coloring_check($cozy!==null && $cozy['post_id']===0,'Approved Cozy drawing not resolved');
echo 'Coloring action checks passed.'.PHP_EOL;
