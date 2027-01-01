<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/coloring-activity.php';
try {
    $drawing=coloring_resolve($_GET['post']??null,$_GET['image']??null);
    if(!$drawing){
        http_response_code(404);header('Cache-Control: no-store');
        page_start('Coloring page not found');echo '<h1>Coloring page not found</h1><p><a class="sa-link" href="/freebies/">Browse free coloring pages</a></p>';page_end();exit;
    }
    $path=$drawing['path'];
    $file=str_starts_with($path,'/uploads/blog/')?config()['public_upload_dir'].'/'.basename($path):dirname(__DIR__).$path;
    if(!is_file($file)||!is_readable($file)){
        http_response_code(404);header('Cache-Control: no-store');echo 'Coloring image not found.';exit;
    }
    $template=file_get_contents(dirname(__DIR__,2).'/bin/cozy-color-editor-template.html');
    if($template===false)throw new RuntimeException('Missing coloring editor template');
    $id=pathinfo($path,PATHINFO_FILENAME);
    $entry=['id'=>$id,'path'=>$path,'title'=>$drawing['title'],'alt'=>$drawing['alt']];
    $json=json_encode([$entry],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR);
    $html=strtr($template,[
        '{{ANALYTICS}}'=>analytics_head(),'{{DRAWINGS}}'=>$json,
        '<title>Color Online | Sophia Art House</title>'=>'<title>Color '.e($drawing['title']).' Online | Sophia Art House</title>',
        'Color our cozy illustrations online'=>'Color free printable illustrations online',
        'href="/freebies/cozy-bold-coloring-pages/"'=>'href="'.e($drawing['back']).'"',
        'Cozy Bold Coloring Pages'=>e($drawing['collection'])
    ]);
    // strtr performs replacements simultaneously; the supplied title is safely escaped.
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    echo $html;
}catch(Throwable $ex){service_error($ex);}
