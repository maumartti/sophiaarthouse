<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/pinterest-ai.php';
function check(bool $ok,string $message): void { if (!$ok) throw new RuntimeException($message); }
function rejects(callable $fn): void {
    try { $fn(); } catch (DomainException $ex) { return; }
    throw new RuntimeException('Expected invalid input to fail.');
}
$payload=pinterest_ai_payload('botanical','A lavender sprig','medium');
check($payload['model']===PINTEREST_AI_MODEL,'Model mismatch');
check($payload['n']===1 && $payload['size']==='1024x1536','Expected one portrait');
check($payload['output_format']==='jpeg','Expected JPEG');
check(str_contains($payload['prompt'],'A lavender sprig'),'Subject missing');
rejects(fn()=>pinterest_ai_payload('unknown','A lavender sprig','medium'));
rejects(fn()=>pinterest_ai_payload('botanical','x','medium'));
rejects(fn()=>pinterest_ai_payload('botanical','A lavender sprig','invalid'));
rejects(fn()=>pinterest_ai_payload('botanical','A lavender sprig','medium','3d-warehouse'));
$room=pinterest_ai_payload('botanical','Lavender sprigs','medium','living-room');
check(str_contains($room['prompt'],'standalone artwork'),'The original must remain standalone for mockup compositing');
check(pinterest_ai_focuses()['prints']['keyword']==='wall art prints','Search focus missing');
rejects(fn()=>pinterest_ai_decode([]));
rejects(fn()=>pinterest_ai_decode(['data'=>[['b64_json'=>base64_encode('not an image')]]]));
$day=pinterest_ai_day();
check(strlen($day['bucket'])===64,'Invalid quota bucket');
check(pinterest_ai_resolve_theme('auto','Black and white botanical illustration: ferns')==='botanical-monochrome','Monochrome routing');
check(pinterest_ai_resolve_theme('auto','Botanical pencil drawing: olive leaves')==='botanical-drawing','Botanical drawing routing');
check(pinterest_ai_resolve_theme('auto','Landscape: a quiet lake')==='landscape','Landscape routing');
check(pinterest_ai_resolve_theme('floral','A flower')==='floral','Explicit theme preserved');
check(pinterest_ai_mockup_board('botanical-monochrome')==='Botanical Wall Decor','Botanical mockup board');
echo "Pinterest AI payload and validation tests passed (no API calls).\n";

$source=str_repeat('a',32);
check(pinterest_ai_mockup_id($source,'living-room')===substr(hash('sha256','sophia-living-room-mockup-v1:'.$source),0,32),'Existing living room IDs must not change');
check(pinterest_ai_mockup_id($source,'bedroom')!==pinterest_ai_mockup_id($source,'living-room'),'Bedroom needs a separate image');
rejects(fn()=>pinterest_ai_mockup_id($source,'unknown'));

foreach(pinterest_ai_freebie_themes() as $theme=>$type){
    $printable=pinterest_ai_payload($theme,'A woodland mushroom','medium');
    check($printable['size']==='1024x1536','Freebie portrait dimensions');
    check(str_contains($printable['prompt'],'printable page'),'Freebie prompt missing');
    check(str_contains($printable['prompt'],'no frame, mockup'),'Freebie must be a standalone printable');
    check(pinterest_ai_is_freebie($theme),'Freebie type validation');
}
check(!pinterest_ai_is_freebie('botanical'),'Paid art must not be classified as freebie');
