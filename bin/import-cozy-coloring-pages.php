<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/app/drawing-library.php';

try {
    if(!drawing_library_ready())throw new RuntimeException('Install the drawing library first with bin/install-drawing-library.php.');
    $rows=json_decode((string)file_get_contents(dirname(__DIR__).'/content/drawings/cozy-bold-coloring-pages.json'),true,512,JSON_THROW_ON_ERROR);
    if(!is_array($rows)||count($rows)!==2)throw new RuntimeException('Expected exactly two drawings.');
    foreach($rows as $drawing){
        if(!drawing_library_valid_path($drawing['path']))throw new RuntimeException('Missing or invalid image: '.$drawing['path']);
        drawing_library_metadata($drawing);
    }
    $db=db();$db->beginTransaction();
    try {
        foreach($rows as $drawing)drawing_library_insert($drawing['path'],$drawing,true);
        $count=(int)q('SELECT COUNT(*) FROM drawing_library WHERE category=?',['Cozy Bold Coloring Pages'])->fetchColumn();
        $db->commit();
    } catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    echo 'Cozy Bold Coloring Pages: '.$count.' drawings in the library.'.PHP_EOL;
} catch(Throwable $e){
    fwrite(STDERR,'Could not import drawings: '.$e->getMessage().PHP_EOL);exit(1);
}
