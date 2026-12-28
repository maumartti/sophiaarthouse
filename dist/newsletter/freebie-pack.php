<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/freebie-packs.php';
$tmp=null;
try {
    header('X-Robots-Tag: noindex, nofollow');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');
    $slug=$_GET['slug']??null;
    if(!generated_freebie_authorized($slug,$_GET['expires']??null,$_GET['signature']??null)){http_response_code(403);echo 'Invalid or expired download link.';exit;}
    $post=generated_freebie_post($slug);
    $files=$post?generated_freebie_files($post):[];
    if(!$files||!class_exists('ZipArchive')){http_response_code(503);echo 'This free set is currently unavailable.';exit;}
    $tmp=tempnam(sys_get_temp_dir(),'sophia-freebie-');
    if($tmp===false)throw new RuntimeException('Could not create a download.');
    $zip=new ZipArchive();
    if($zip->open($tmp,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)throw new RuntimeException('Could not open the download archive.');
    foreach($files as $f)if(!$zip->addFile($f['file'],$f['name']))throw new RuntimeException('Could not add a printable.');
    $zip->addFromString('READ-ME.txt',"Sophia Art House\nFree for personal and classroom use. Please do not sell or redistribute the original files.\nPrint with Fit to page selected.\nhttps://sophiaarthouse.com/\n");
    if(!$zip->close())throw new RuntimeException('Could not finish the archive.');
    header('Content-Type: application/zip');header('Content-Disposition: attachment; filename="'.e($slug).'.zip"');header('Content-Length: '.filesize($tmp));readfile($tmp);
} catch(Throwable $ex){if(is_string($tmp)&&is_file($tmp))@unlink($tmp);service_error($ex);}
finally{if(is_string($tmp)&&is_file($tmp))@unlink($tmp);}
