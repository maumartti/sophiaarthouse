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
echo "Pinterest AI payload and validation tests passed (no API calls).\n";
