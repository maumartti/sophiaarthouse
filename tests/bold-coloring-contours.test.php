<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require_once dirname(__DIR__).'/app/pinterest-collections.php';
function lineart_check(bool $condition,string $reason): void {
    if(!$condition)throw new RuntimeException($reason);
}
lineart_check(str_contains(pc_drawing_style_prompt('simple'),'fully enclosed'),'Simple drawing style asks for enclosed regions');
lineart_check(str_contains(pc_drawing_style_prompt('simple'),'very thick'),'Simple drawing style asks for bold outlines');
$source=imagecreatetruecolor(32,32);
imagefill($source,0,0,0xffffff);
// Continuous outline with a two-pixel opening at the top.
imageline($source,5,5,12,5,0x111111);
imageline($source,15,5,26,5,0x111111);
imageline($source,5,5,5,26,0x111111);
imageline($source,26,5,26,26,0x111111);
imageline($source,5,26,26,26,0x111111);
imagesetpixel($source,16,16,0xeeeeee);
$clean=pc_bold_lineart_crop($source,0,0,32,32);
lineart_check(imagesx($clean)===32&&imagesy($clean)===32,'Crop dimensions retained');
lineart_check(imagecolorat($clean,4,10)===0&&imagecolorat($clean,6,10)===0,'Thin outline thickened');
lineart_check(imagecolorat($clean,13,5)===0&&imagecolorat($clean,14,5)===0,'Two-pixel gap connected');
lineart_check(imagecolorat($clean,16,16)===0xffffff,'Light gray artifacts removed');
lineart_check(imagecolorat($clean,0,0)===0xffffff,'White margin preserved');
imagefill($clean,16,16,0xff00ff);
lineart_check(imagecolorat($clean,0,0)===0xffffff,'Bucket fill stays inside the connected contour');
imagedestroy($clean);imagedestroy($source);
echo "Bold coloring contour tests passed.\n";
