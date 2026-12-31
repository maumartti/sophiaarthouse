<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

const PINTEREST_AI_MODEL = 'gpt-image-2.6-flare';

function pinterest_ai_freebie_themes(): array {
    return [
        'freebie-coloring-kids'=>['board'=>'Free Coloring Pages for Kids','title'=>'Free Printable Coloring Page','style'=>'simple cheerful black ink coloring page for children, bold smooth closed outlines, large open shapes, no shading or gray fills','keywords'=>'free coloring pages for kids, printable coloring pages, coloring sheets'],
        'freebie-coloring-adults'=>['board'=>'Free Coloring Pages for Adults','title'=>'Printable Coloring Page for Adults','style'=>'elegant detailed black ink coloring page for adults with clean closed contours, botanical or decorative linework, plenty of colorable areas, no shading or gray fills','keywords'=>'adult coloring pages, free printable coloring pages, coloring sheets for adults'],
        'freebie-watercolor'=>['board'=>'Watercolor Templates','title'=>'Free Watercolor Template','style'=>'light but legible outline tracing template for watercolor practice, simple clean contour paths, spacious unpainted interior, no finished paint, no gray wash','keywords'=>'watercolor templates, printable watercolor outlines, watercolor painting practice'],
        'freebie-botanical'=>['board'=>'Botanical Coloring Pages','title'=>'Free Botanical Coloring Page','style'=>'precise black ink botanical coloring page with flowers, leaves and organic forms, clean closed lines, white interior, no shading or painted areas','keywords'=>'botanical coloring pages, flower coloring pages, free botanical printables'],
        'freebie-seasonal'=>['board'=>'Seasonal Coloring Pages','title'=>'Free Seasonal Coloring Page','style'=>'joyful original seasonal coloring sheet, readable bold black outlines, generous blank areas for coloring, no color or gray fill','keywords'=>'seasonal coloring pages, holiday coloring sheets, free printable activities'],
        'freebie-bookmarks'=>['board'=>'Printable Bookmarks','title'=>'Free Printable Coloring Bookmarks','style'=>'a printable sheet of three equally sized tall rectangular bookmark outlines with original decorative black ink motifs, clear straight cutting borders, generous white spaces between bookmarks, no text or color','keywords'=>'free printable bookmarks, coloring bookmarks, printable art templates'],
        'freebie-wall-print'=>['board'=>'Free Printable Wall Art','title'=>'Free Printable Wall Art','style'=>'tasteful original decorative fine art for a printable wall-art freebie, softly textured painterly details, restrained refined palette, timeless composition','keywords'=>'free printable wall art, printable art download, free art prints'],
    ];
}

function pinterest_ai_is_freebie(string $theme): bool {
    return isset(pinterest_ai_freebie_themes()[$theme]);
}

function pinterest_ai_themes(): array {
    return [
        'botanical' => ['board'=>'Vintage Botanical Prints','style'=>'vintage botanical plate, fine ink, natural pigments and warm ivory paper','keywords'=>'vintage botanical prints, botanical illustration, botanical wall art'],
        'botanical-drawing' => ['board'=>'Botanical Drawings & Sketches','style'=>'refined original botanical pencil drawing, precise graphite details and delicate strokes on warm white paper','keywords'=>'botanical drawing, botanical sketch, plant drawing, botanical art'],
        'botanical-monochrome' => ['board'=>'Black & White Botanical Art','style'=>'original black and white botanical illustration, monochrome fine ink engraving and crisp botanical detail, no added color','keywords'=>'botanical illustration black and white, black and white botanical art, botanical line art, botanical prints'],
        'floral' => ['board'=>'Vintage Floral Art','style'=>'elegant floral watercolour and hand-painted antique-inspired paper texture','keywords'=>'vintage floral art, flower painting, floral wall decor'],
        'landscape' => ['board'=>'Landscape Art Prints','style'=>'atmospheric painterly landscape, soft natural light and subtle brushwork','keywords'=>'landscape art, nature painting, vintage landscape print'],
        'storybook' => ['board'=>'Cottagecore Art Inspiration','style'=>'whimsical original storybook illustration, muted natural palette and richly textured watercolour','keywords'=>'cottagecore art, storybook illustration, whimsical art'],
        'still-life' => ['board'=>'Vintage Still Life Art','style'=>'refined vintage-inspired still life with nuanced painterly light and natural textures','keywords'=>'still life art, vintage painting, kitchen wall art'],
        'abstract' => ['board'=>'Abstract Art Prints','style'=>'original abstract composition with organic forms, balanced visual rhythm and gentle contemporary colours','keywords'=>'abstract wall art, modern art, neutral decor'],
        'illustration' => ['board'=>'Art & Illustration','style'=>'original fine-art illustration, thoughtful composition and sophisticated visual details','keywords'=>'art illustration, original art, wall art inspiration'],
        'nature' => ['board'=>'Nature & Wildlife Art','style'=>'original natural-history illustration, expressive animal and bird studies, soft natural tones and refined details','keywords'=>'nature illustration, wildlife art, bird art, animal wall art'],
        'minimalist' => ['board'=>'Minimalist Art Prints','style'=>'minimalist fine-art illustration with generous negative space, refined lines and warm neutral tones','keywords'=>'minimalist art, minimal wall decor, simple illustration'],
    ];
}

// In Auto mode, select a relevant board and art treatment from the subject.
function pinterest_ai_resolve_theme(string $theme,string $subject): string {
    if ($theme!=='auto') {
        if (!isset(pinterest_ai_themes()[$theme]) && !pinterest_ai_is_freebie($theme)) throw new DomainException('Choose an art theme.');
        return $theme;
    }
    $s=mb_strtolower($subject);
    $plant=preg_match('~\b(botanical|plant|leaf|leaves|fern|flower|floral|rose|lavender|olive branch|blossom|wildflower|orchid|tulip|hydrangea|foliage|herb|poppy|peony)s?\b~u',$s);
    if ($plant && preg_match('~black and white|black & white|monochrome|pen and ink~u',$s)) return 'botanical-monochrome';
    if ($plant && preg_match('~drawing|sketch|graphite|pencil|line art~u',$s)) return 'botanical-drawing';
    if (preg_match('~^abstract|^minimalist|^storybook|^still life|^landscape|^wildlife|^floral|^vintage botanical~u',$s,$m)) {
        return ['abstract'=>'abstract','minimalist'=>'minimalist','storybook'=>'storybook','still life'=>'still-life','landscape'=>'landscape','wildlife'=>'nature','floral'=>'floral','vintage botanical'=>'botanical'][$m[0]];
    }
    if (preg_match('~storybook|fairy[- ]?tale|whimsical|enchanted|cottagecore~u',$s)) return 'storybook';
    if (preg_match('~abstract|geometric|organic shapes~u',$s)) return 'abstract';
    if (preg_match('~minimalist|minimalism~u',$s)) return 'minimalist';
    if (preg_match('~still life|bowl|tablecloth|teacup|ceramic|fruit|vase~u',$s)) return 'still-life';
    if (preg_match('~landscape|mountain|countryside|coast|river|valley|forest|meadow|lake|sailboat~u',$s)) return 'landscape';
    if (preg_match('~wildlife|bird|butterfly|fox|rabbit|deer|squirrel|owl|animal~u',$s)) return 'nature';
    if (preg_match('~floral|bouquet|blossom|rose|flower|peony|tulip|hydrangea~u',$s)) return 'floral';
    if ($plant) return 'botanical';
    return 'illustration';
}

function pinterest_ai_mockup_board(string $theme): string {
    if (in_array($theme,['botanical','botanical-drawing','botanical-monochrome'],true)) return 'Botanical Wall Decor';
    if ($theme==='floral') return 'Floral Wall Decor';
    if ($theme==='abstract') return 'Abstract Wall Decor';
    return 'Living Room Wall Art';
}

// Search terms supplied by the site owner. Volumes are directional estimates,
// not verified live metrics. Only target terms relevant to the artwork.
function pinterest_ai_focuses(): array {
    return [
        'wall-art'=>['keyword'=>'wall art','volume'=>'1.3M','title'=>'Wall Art Inspiration','direction'=>'Make the original artwork itself the full composition.','detail'=>'wall art inspiration for your home'],
        'prints'=>['keyword'=>'wall art prints','volume'=>'109K','title'=>'Wall Art Prints','direction'=>'Show a standalone print-style artwork with no mockup, frame or surrounding room.','detail'=>'ideas for decorative wall art prints'],
        'living-room'=>['keyword'=>'wall art living room','volume'=>'98K','title'=>'Living Room Wall Art','direction'=>'Create an original interior inspiration scene: the artwork is prominently displayed in a frame on a tasteful living room wall, large enough to be the visual focal point.','detail'=>'living room wall art inspiration'],
        'painting'=>['keyword'=>'wall art painting','volume'=>'41K','title'=>'Wall Art Painting Ideas','direction'=>'Show the original painterly artwork itself with expressive brushwork and fine-art textures.','detail'=>'painting and wall art inspiration'],
        'above-bed'=>['keyword'=>'wall art above bed','volume'=>'7.4K','title'=>'Wall Art Above the Bed','direction'=>'Create a warm bedroom interior inspiration scene with the artwork mounted above the bed as the focal point.','detail'=>'bedroom wall art ideas for above the bed'],
        'funky'=>['keyword'=>'wall art funky','volume'=>'4.1K','title'=>'Funky Wall Art Ideas','direction'=>'Give the original art a playful, expressive, unexpected colour palette and stylish visual rhythm. Show the art itself, without a room mockup.','detail'=>'funky and playful wall art inspiration'],
        'living-room-decor'=>['keyword'=>'wall art living room decor ideas','volume'=>'3.1K','title'=>'Living Room Decor Ideas','direction'=>'Create a vertical editorial interior scene with the original framed wall artwork as the centrepiece of a carefully styled living room.','detail'=>'living room decor ideas with wall art'],
    ];
}

function pinterest_ai_settings(): ?array {
    $path = '/etc/sophiaarthouse/pinterest-ai.php';
    if (!is_file($path) || !is_readable($path)) return null;
    $c = require $path;
    if (!is_array($c) || !is_string($c['api_key'] ?? null) || strlen(trim($c['api_key'])) < 20) return null;
    $key = trim($c['api_key']);
    if (strlen($key)>512 || preg_match('/[\x00-\x20\x7f]/', $key)) return null;
    return [
        'key'=>$key,
        'dir'=>'/var/lib/sophiaarthouse/pinterest-ai',
    ];
}

function pinterest_ai_day(): array {
    $now = new DateTimeImmutable('now',new DateTimeZone('America/Cancun'));
    $day = $now->format('Y-m-d');
    return [
        'bucket'=>hash('sha256','pinterest-ai-generation:'.$day),
        'expires'=>$now->modify('tomorrow')->setTime(0,0)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
    ];
}

function pinterest_ai_used(): int {
    return (int)q('SELECT hits FROM rate_limits WHERE bucket=?',[pinterest_ai_day()['bucket']])->fetchColumn();
}

// Record every attempted billable request atomically, without a daily cap.
// Failed or timed-out requests count too: the provider may have billed them.
function pinterest_ai_record_attempt(): void {
    $day=pinterest_ai_day();
    q('INSERT INTO rate_limits (bucket,hits,expires_at) VALUES (?,1,?) ON DUPLICATE KEY UPDATE hits=hits+1',[$day['bucket'],$day['expires']]);
}

function pinterest_ai_link(string $link): string {
    $link=trim($link);
    $base=parse_url(site_url('/'));
    $parts=parse_url($link);
    if (strlen($link)>1500 || !$parts || !$base || ($parts['scheme']??'')!=='https'
        || strtolower($parts['host']??'')!==strtolower($base['host']??'')
        || ($parts['port']??443)!==($base['port']??443)
        || isset($parts['user']) || isset($parts['pass'])
        || preg_match('~^/(?:admin|account|private-downloads)(?:/|$)~i',$parts['path']??'/')
        || preg_match('/[\x00-\x20\x7f]/',$link)) {
        throw new DomainException('Use a public HTTPS destination on Sophia Art House.');
    }
    return $link;
}

// Separate request construction and image validation make it possible to test
// without sending a billable API request.
function pinterest_ai_payload(string $theme, string $subject, string $quality, string $focus='prints'): array {
    $theme=pinterest_ai_resolve_theme($theme,$subject);
    $themes=pinterest_ai_themes()+pinterest_ai_freebie_themes();
    $focuses=pinterest_ai_focuses();
    if (!isset($focuses[$focus])) throw new DomainException('Choose a relevant search focus.');
    if (!isset($themes[$theme])) throw new DomainException('Choose an art theme.');
    $subject=trim($subject);
    if (mb_strlen($subject)<3 || mb_strlen($subject)>110 || preg_match('/[\x00-\x1f\x7f]/',$subject)
        || preg_match('/^[=+\-@]/',$subject)) throw new DomainException('Enter one subject, 3–110 characters, per image.');
    if (!in_array($quality,['low','medium','high'],true)) throw new DomainException('Invalid image quality.');
    if (pinterest_ai_is_freebie($theme)) {
        $type=pinterest_ai_freebie_themes()[$theme];
        return ['model'=>PINTEREST_AI_MODEL,'prompt'=>'Create one original printable page for Sophia Art House. Subject: '.$subject.'. Format: '.$type['style'].'. Portrait 2:3 printable sheet, whole design inside generous safe white margins, white background, crisp clean linework where appropriate, no frame, mockup, furniture, shadows, text, logo, watermark or copyrighted characters. Make an independent original design, not a reproduction.','n'=>1,'size'=>'1024x1536','quality'=>$quality,'output_format'=>'jpeg','output_compression'=>94];
    }
    $artFocus=in_array($focus,['living-room','living-room-decor','above-bed'],true)?'prints':$focus;
    return [
        'model'=>PINTEREST_AI_MODEL,
        'prompt'=>'Create a new original illustration for Sophia Art House. Subject of the artwork: '.$subject.'. Art direction: '.$themes[$theme]['style'].'. Presentation: '.$focuses[$artFocus]['direction'].' Always show only the standalone artwork edge to edge, never a frame, furniture, wall or room scene. Vertical 2:3 composition, fine-art details, strong composition and a visually compelling focal point for art and home-decor inspiration. No text, signatures, logos, branding, watermarks or existing copyrighted characters. Do not copy existing artworks; create an independent original composition.',
        'n'=>1, 'size'=>'1024x1536', 'quality'=>$quality,
        'output_format'=>'jpeg','output_compression'=>88,
    ];
}

function pinterest_ai_decode(array $response,int $width=1024,int $height=1536): string {
    $encoded=$response['data'][0]['b64_json']??null;
    if (!is_string($encoded) || strlen($encoded)>8*1024*1024) throw new DomainException('The image API did not return a usable JPEG.');
    $bytes=base64_decode($encoded,true);
    if ($bytes===false || strlen($bytes)>5*1024*1024) throw new DomainException('The generated image exceeds the upload limit.');
    $info=@getimagesizefromstring($bytes);
    if (!$info || ($info['mime']??'')!=='image/jpeg' || $info[0]!==$width || $info[1]!==$height) {
        throw new DomainException('The image API returned an unexpected file format or size.');
    }
    return $bytes;
}

// The current image model accepts these two larger portrait contact sheets.
function pinterest_ai_output_dimensions(string $size): array {
    return match($size){
        '1536x1024'=>[1536,1024],'1024x1024'=>[1024,1024],
        '1536x2560'=>[1536,2560],'2048x2560'=>[2048,2560],
        '1024x1536'=>[1024,1536],default=>throw new DomainException('Unsupported image dimensions.')
    };
}
function pinterest_ai_request(array $settings,array $payload,?string $reference=null): string {
    if (!function_exists('curl_init')) throw new DomainException('Install the PHP cURL extension before generating images.');
    [$width,$height]=pinterest_ai_output_dimensions($payload['size']??'1024x1536');
    $ch=curl_init('https://api.openai.com/v1/images/'.($reference===null?'generations':'edits'));
    $headers=['Authorization: Bearer '.$settings['key']];
    if($reference===null){
        $fields=json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        $headers[]='Content-Type: application/json';
    }else{
        // PHP cURL sets the multipart boundary. The input is a local, validated tutorial JPEG.
        if(!is_file($reference)||!is_readable($reference))throw new DomainException('The reference drawing is unavailable.');
        $fields=array_map(static fn($value)=>(string)$value,$payload);
        $fields['image[]']=new CURLFile($reference,'image/jpeg','tutorial-reference.jpg');
    }
    curl_setopt_array($ch,[
        CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true,
        CURLOPT_POSTFIELDS=>$fields,
        CURLOPT_HTTPHEADER=>$headers,
        CURLOPT_CONNECTTIMEOUT=>10, CURLOPT_TIMEOUT=>($width*$height>3000000?175:125), CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2,
    ]);
    $body=curl_exec($ch);
    $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body===false || $code!==200) {
        // Do not log the API key, prompt or untrusted provider response body.
        error_log('Sophia Pinterest image API HTTP status: '.$code);
        if ($code===401 || $code===403) throw new DomainException('OpenAI rejected the API credentials or model access. Check your API project.');
        if ($code===429) throw new DomainException('OpenAI API limit or billing quota reached. Check your API project.');
        if ($code===400) throw new DomainException('OpenAI rejected this image request. Review the subject and model access.');
        throw new DomainException('Image generation did not finish successfully. Check the private gallery before retrying; the API may have billed this attempt.');
    }
    if (!is_string($body) || strlen($body)>9*1024*1024) throw new DomainException('Image API response too large.');
    $data=json_decode($body,true);
    if (!is_array($data)) throw new DomainException('Image API returned an invalid response.');
    return pinterest_ai_decode($data,$width,$height);
}

function pinterest_ai_atomic_write(string $dir,string $name,string $contents,int $mode): void {
    $tmp=tempnam($dir,'.pinterest-');
    if ($tmp===false) throw new DomainException('Unable to create the generated image file.');
    try {
        if (file_put_contents($tmp,$contents,LOCK_EX)!==strlen($contents) || !chmod($tmp,$mode) || !rename($tmp,$dir.'/'.$name)) {
            throw new DomainException('Could not save generated artwork.');
        }
    } finally { if (is_file($tmp)) @unlink($tmp); }
}

function pinterest_ai_generate(array $settings,string $theme,string $subject,string $quality,string $link,string $focus='prints'): array {
    $theme=pinterest_ai_resolve_theme($theme,$subject);
    $payload=pinterest_ai_payload($theme,$subject,$quality,$focus);
    $link=pinterest_ai_link($link);
    $public=config()['public_upload_dir'];
    $private=$settings['dir'];
    // Validate storage before spending any money on the external API.
    if (!is_dir($private)||!is_writable($private))
        throw new DomainException('Private gallery storage is not writable. Run sudo php8.3 bin/configure-pinterest-ai.php --repair-storage.');
    if (!is_dir($public)||!is_writable($public))
        throw new DomainException('Public image upload directory is not writable. Run sudo php8.3 bin/configure-pinterest-ai.php --repair-storage.');
    if (!function_exists('curl_init')) throw new DomainException('Install the PHP cURL extension.');
    if (function_exists('set_time_limit')) @set_time_limit(150);
    pinterest_ai_record_attempt();
    // Never retry automatically; a lost response may still have incurred a charge.
    $bytes=pinterest_ai_request($settings,$payload);
    $id=bin2hex(random_bytes(16));
    $filename=$id.'.jpg';
    $path='/uploads/blog/'.$filename;
    $freebie=pinterest_ai_is_freebie($theme);
    $style=$freebie?pinterest_ai_freebie_themes()[$theme]:pinterest_ai_themes()[$theme];
    $subject=trim($subject);
    if ($freebie) {
        $suffix=' | '.$style['title'];
        $record=['image'=>site_url($path),'media'=>site_url($path),'title'=>mb_substr($subject,0,100-mb_strlen($suffix)).$suffix,
            'board'=>$style['board'],'description'=>'A printable '.$subject.' design for your next creative afternoon. Discover free printable art and coloring resources at Sophia Art House.',
            'link'=>$link,'keywords'=>$style['keywords'].', '.$subject,'kind'=>'Freebie','created_at'=>gmdate('c'),
            'id'=>$id,'pair_id'=>$id,'variant'=>'freebie','subject'=>$subject,'theme'=>$theme,'focus'=>'prints'];
        pinterest_ai_atomic_write($public,$filename,$bytes,0644);
        try {pinterest_ai_atomic_write($private,$id.'.json',json_encode($record,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),0640);}
        catch(Throwable $ex){@unlink($public.'/'.$filename);throw $ex;}
        return ['row'=>$record];
    }
    $artFocus=in_array($focus,['living-room','living-room-decor','above-bed'],true)?'prints':$focus;
    $seo=pinterest_ai_focuses()[$artFocus];
    // Preserve the search focus even for long subjects. Use a natural title,
    // the exact relevant keyword in the keyword list, and no offer claims.
    $captionTitle=match($theme){
        'botanical-drawing'=>'Botanical Drawing Ideas',
        'botanical-monochrome'=>'Black & White Botanical Illustration',
        default=>$seo['title'],
    };
    $titleSuffix=' | '.$captionTitle;
    $keywordList=array_values(array_unique(array_map('trim',explode(', ',$seo['keyword'].', '.$subject.', '.$style['keywords'].', wall art, art inspiration'))));
    $record=[
        'image'=>site_url($path), 'media'=>site_url($path),
        'title'=>mb_substr($subject,0,100-mb_strlen($titleSuffix)).$titleSuffix,
        'board'=>$style['board'],
        'description'=>'Explore '.$seo['detail'].' featuring '.$subject.'. Discover more art and home decor inspiration at Sophia Art House.',
        'link'=>$link,'keywords'=>implode(', ',$keywordList),
        'kind'=>'Artwork','created_at'=>gmdate('c'),
        'id'=>$id,'pair_id'=>$id,'variant'=>'artwork','subject'=>$subject,'theme'=>$theme,'focus'=>$focus,
    ];
    pinterest_ai_atomic_write($public,$filename,$bytes,0644);
    try {
        pinterest_ai_atomic_write($private,$id.'.json',json_encode($record,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),0640);
    } catch (Throwable $ex) {
        @unlink($public.'/'.$filename);
        throw $ex;
    }
    return ['row'=>$record];
}

// A mockup is a local composition of the original artwork and a room photo.
// Reusing the same deterministic record prevents duplicate mockups and charges.
function pinterest_ai_mockup_id(string $source,string $room='living-room'): string {
    if(!preg_match('/^[a-f0-9]{32}$/D',$source))throw new DomainException('Invalid source artwork.');
    if(!in_array($room,['living-room','bedroom'],true))throw new DomainException('Choose a supported mockup room.');
    // Keep all existing living-room IDs and create one separate bedroom variant.
    return substr(hash('sha256','sophia-'.$room.'-mockup-v1:'.$source),0,32);
}

function pinterest_ai_save_mockup(array $settings,string $source,array $upload,string $room='living-room'): array {
    $id=pinterest_ai_mockup_id($source,$room);
    $private=$settings['dir'];
    $public=config()['public_upload_dir'];
    $srcPath=$private.'/'.$source.'.json';
    if (!is_file($srcPath) || !is_file($public.'/'.$source.'.jpg')) throw new DomainException('Source artwork is missing.');
    $art=json_decode((string)file_get_contents($srcPath),true);
    if (!is_array($art) || ($art['variant']??'')!=='artwork' || ($art['id']??'')!==$source) throw new DomainException('Choose a standalone generated artwork.');
    $filename=$id.'.jpg';
    $recordPath=$private.'/'.$id.'.json';
    $lock=fopen($private.'/.mockup.lock','c');
    if (!$lock) throw new DomainException('Mockup storage is unavailable.');
    try {
        if (!flock($lock,LOCK_EX)) throw new DomainException('Could not lock mockup storage.');
        if (is_file($recordPath) && is_file($public.'/'.$filename)) {
            $existing=json_decode((string)file_get_contents($recordPath),true);
            if (is_array($existing) && ($existing['pair_id']??'')===$source && ($existing['mockup_room']??'living-room')===$room) { $existing['mockup_room']=$room; return $existing; }
        }
        $tmp=$upload['tmp_name']??'';
        if (($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)
            || filesize($tmp)>5*1024*1024) throw new DomainException('Upload a valid mockup JPEG up to 5 MB.');
        $info=@getimagesize($tmp);
        if (!$info || ($info['mime']??'')!=='image/jpeg' || $info[0]!==1024 || $info[1]!==1536) throw new DomainException('The mockup must be a 1024 × 1536 JPEG.');
        $bytes=file_get_contents($tmp);
        if ($bytes===false) throw new DomainException('Could not read mockup.');
        $subject=$art['subject'];
        $focus=$room==='bedroom'?'above-bed':(($art['focus']??'')==='living-room-decor'?'living-room-decor':'living-room');
        $seo=pinterest_ai_focuses()[$focus];
        $style=pinterest_ai_themes()[$art['theme']];
        $suffix=' | '.$seo['title'];
        $record=[
            'id'=>$id,'pair_id'=>$source,'variant'=>'mockup','mockup_room'=>$room,'subject'=>$subject,'theme'=>$art['theme'],'focus'=>$focus,
            'image'=>site_url('/uploads/blog/'.$filename),'media'=>site_url('/uploads/blog/'.$filename),
            'title'=>mb_substr($subject,0,100-mb_strlen($suffix)).$suffix,
            'board'=>$room==='bedroom'?'Bedroom Wall Art':pinterest_ai_mockup_board($art['theme']),
            'description'=>$room==='bedroom'?'Style the wall above your bed with framed art featuring '.$subject.'. Discover cozy bedroom wall art and decorating inspiration at Sophia Art House.':'Style your living room with framed art featuring '.$subject.'. Explore warm, inviting wall art and decorating ideas at Sophia Art House.',
            'link'=>pinterest_ai_link($art['link']),
            'keywords'=>implode(', ',array_unique([$seo['keyword'],$subject,$style['keywords'],'wall art prints','framed wall art',$room==='bedroom'?'bedroom wall decor':'living room decor'])),
            'kind'=>$room==='bedroom'?'Bedroom mockup':'Living room mockup','created_at'=>gmdate('c'),
        ];
        pinterest_ai_atomic_write($public,$filename,$bytes,0644);
        try {
            pinterest_ai_atomic_write($private,$id.'.json',json_encode($record,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),0640);
        } catch (Throwable $ex) { @unlink($public.'/'.$filename); throw $ex; }
        return $record;
    } finally { flock($lock,LOCK_UN); fclose($lock); }
}

function pinterest_ai_gallery(?array $settings): array {
    // Gallery records remain outside the public document root. They include
    // only public marketing metadata, never credentials or full API responses.
    $dir=$settings['dir']??'/var/lib/sophiaarthouse/pinterest-ai';
    if (!is_dir($dir)||!is_readable($dir)) return [];
    $paths=glob($dir.'/*.json')?:[];
    usort($paths,static fn($a,$b)=>(@filemtime($b)?:0)<=>(@filemtime($a)?:0));
    $rows=[];
    foreach (array_slice($paths,0,300) as $file) {
        if (!preg_match('/^[a-f0-9]{32}\.json$/D',basename($file))) continue;
        try {
            $r=json_decode((string)file_get_contents($file),true,32,JSON_THROW_ON_ERROR);
            $name=substr(basename($file),0,32).'.jpg';
            if (!is_file(config()['public_upload_dir'].'/'.$name) || !is_array($r) || !isset($r['title'],$r['board'],$r['description'],$r['link'],$r['keywords'])) continue;
            $r['image']=$r['media']=site_url('/uploads/blog/'.$name);
            if(($r['variant']??'')==='mockup') {
                $r['mockup_room']=$r['mockup_room']??'living-room';
                $r['kind']=$r['mockup_room']==='bedroom'?'Bedroom mockup':'Living room mockup';
            } elseif(($r['variant']??'')==='freebie') $r['kind']='Freebie';
            else $r['kind']='Artwork';
            $rows[]=$r;
        } catch (Throwable $ex) { continue; }
    }
    return $rows;
}


