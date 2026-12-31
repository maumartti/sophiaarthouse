<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require_once dirname(__DIR__).'/app/blog.php';
function hero_check(bool $ok,string $message): void {if(!$ok)throw new RuntimeException('Failed: '.$message);}
$cover='/uploads/blog/'.str_repeat('a',32).'.jpg';
$sheet='/uploads/blog/'.str_repeat('b',32).'.jpg';
$step='/uploads/blog/'.str_repeat('c',32).'.jpg';
$pair='/uploads/blog/'.str_repeat('d',32).'.jpg';
$content="Intro.\n\n## Step-by-step drawing guide\n\n### Step 1: First shapes\n\n![A step]($step)\n\n## Complete drawing reference\n\n![All 20 stages together]($sheet)\n\n## Save this tutorial for later\n\n![Two alternate covers]($pair)";
$reference=blog_tutorial_reference($content,$cover);
hero_check($reference!==null&&$reference['path']===$sheet&&$reference['alt']==='All 20 stages together','Find actual complete reference, not individual steps or cover collage');
$hero=blog_tutorial_hero($cover,'Full cover',$reference);
hero_check(str_contains($hero,'class="sa-tutorial-hero"')&&substr_count($hero,'<img ')===2,'Render two independent hero images');
hero_check(strpos($hero,'src="'.$cover.'"')<strpos($hero,'src="'.$sheet.'"'),'Cover first, complete sheet second');
hero_check(!str_contains($hero,'class="article-image"')&&!str_contains($hero,$pair),'No legacy cropped image container or pin collage');
hero_check(str_contains($hero,'href="'.$sheet.'"'),'Can open complete drawing at full resolution');
hero_check(blog_tutorial_reference("## Coloring pages\n![All drawings]($sheet) {download}",$cover)===null,'Coloring posts unchanged');
hero_check(blog_tutorial_reference("## Complete drawing reference\n![Cover]($cover)\n## Next section\n![Not the reference]($pair)",$cover)===null,'No accidental duplicate or next-section image');
hero_check(blog_tutorial_reference("## Complete drawing reference\n![External](https://example.com/x.jpg)",$cover)===null,'No external URLs');
hero_check(blog_tutorial_hero($cover,'Unsafe markup <tag>',['path'=>$sheet,'alt'=>'All steps "together"'])!==''&&str_contains(blog_tutorial_hero($cover,'Unsafe markup <tag>',['path'=>$sheet,'alt'=>'All steps "together"']),'&lt;tag&gt;'),'Escape alternative texts');
echo "Tutorial article header tests passed.\n";
