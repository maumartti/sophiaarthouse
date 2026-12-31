<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/blog.php';
require_once dirname(__DIR__).'/app/pinterest-metadata.php';
function check_pinmeta(bool $ok,string $label): void {
    if(!$ok)throw new RuntimeException('Failed: '.$label);
}
$post=['title'=>'How to Draw a Penguin','excerpt'=>'Learn to sketch a penguin in pencil, from simple shapes to shading.','slug'=>'how-to-draw-a-penguin'];
$content="## Step 1: Basic shapes\nSketch two ovals.\n![Penguin construction](/assets/penguin-1.webp)\n\n## Step 2: Add the flippers\n![Penguin flippers](/assets/penguin-2.webp)\nDraw the curved outline of the wings.";
$details=pinmeta_inline_details($content);
check_pinmeta(count($details)===2,'extract both illustrations');
check_pinmeta($details['/assets/penguin-1.webp']['paragraph']==='Sketch two ovals.','paragraph before image');
check_pinmeta($details['/assets/penguin-2.webp']['paragraph']==='Draw the curved outline of the wings.','paragraph after image');
$a=pinmeta_format($post,$details['/assets/penguin-1.webp']);
$b=pinmeta_format($post,$details['/assets/penguin-2.webp']);
check_pinmeta($a['title']!==$b['title'],'per-image title');
check_pinmeta($a['description']!==$b['description'],'per-image description');
check_pinmeta(str_contains($a['description'],'#HowToDrawAPenguin'),'topic hashtag');
check_pinmeta(str_contains($a['description'],'Visit the full drawing guide'),'tutorial CTA');
$c=pinmeta_format($post,['paragraph'=>str_repeat('Draw the shapes with soft pencil strokes. ',100)]);
check_pinmeta(mb_strlen($c['description'],'UTF-8')<=500&&mb_strlen($c['title'],'UTF-8')<=100,'Pinterest field limits');
$expectedTags=pinmeta_tags($post,'');
check_pinmeta(count($expectedTags)===4,'four relevant hashtags selected');
check_pinmeta(str_ends_with($c['description'],implode(' ',$expectedTags)),'all selected hashtags retained after truncation');
check_pinmeta(str_contains($c['description'],'Visit the full drawing guide'),'CTA retained after truncation');
$d=pinmeta_format($post,[],['title'=>'Penguin pencil tutorial','description'=>'Visit the full tutorial for shading tips. #PenguinDrawing']);
check_pinmeta(str_contains($d['description'],'#PenguinDrawing')&&!str_contains($d['description'],'Visit the full drawing guide'),'preserve existing tags and CTA');
$dest=pinmeta_destination('https://sophiaarthouse.com/journal/how-to-draw-a-penguin/',$post['slug'],'image-1');
$share=pinmeta_share_url($dest,'https://sophiaarthouse.com/assets/penguin-1.webp',$a);
parse_str((string)parse_url($share,PHP_URL_QUERY),$params);
check_pinmeta($params['title']===$a['title']&&$params['description']===$a['description']&&$params['url']===$dest,'share URL round trip');
check_pinmeta(str_contains($dest,'utm_content=image-1'),'attribution');
echo "Pinterest metadata tests passed.\n";
