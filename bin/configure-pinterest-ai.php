<?php
declare(strict_types=1);
// Run interactively as root. The API key is never passed in shell arguments.
if (PHP_SAPI!=='cli') exit(1);
require_once dirname(__DIR__).'/app/bootstrap.php';
$dir='/var/lib/sophiaarthouse/pinterest-ai';
$path='/etc/sophiaarthouse/pinterest-ai.php';
function repair_pinterest_storage(string $private): void {
    $public=config()['public_upload_dir']??'';
    $expected=dirname(__DIR__).'/dist/uploads/blog';
    if ($public!==$expected) throw new RuntimeException('Configured public_upload_dir differs from '.$expected.'. Check /etc/sophiaarthouse/config.php before changing permissions.');
    // mkdir(..., 0750, true) can leave the parent root:root and inaccessible
    // to www-data, even when the leaf directory has correct permissions.
    $parent=dirname($private);
    if ($parent!=='/var/lib/sophiaarthouse' || is_link($parent)) throw new RuntimeException('Unexpected private gallery parent directory.');
    if (!is_dir($parent) && !mkdir($parent,0750,true)) throw new RuntimeException('Cannot create '.$parent);
    if (!chown($parent,'root') || !chgrp($parent,'www-data') || !chmod($parent,0750)) throw new RuntimeException('Cannot configure '.$parent);
    foreach ([$private=>0750,$public=>0755] as $folder=>$mode) {
        if (is_link($folder) || is_link(dirname($folder))) throw new RuntimeException('Refusing to change a symlink: '.$folder);
        if (!is_dir($folder) && !mkdir($folder,$mode,true)) throw new RuntimeException('Cannot create '.$folder);
        if (!chown($folder,'www-data') || !chgrp($folder,'www-data') || !chmod($folder,$mode)) throw new RuntimeException('Cannot configure '.$folder);
        // Verify access as the Apache/PHP-FPM account, not merely as root.
        $output=[]; $status=0;
        exec('runuser -u www-data -- test -w '.escapeshellarg($folder).' && runuser -u www-data -- test -x '.escapeshellarg($folder),$output,$status);
        if ($status!==0) throw new RuntimeException('www-data cannot access '.$folder.'. Inspect ancestor permissions with namei -l.');
        fwrite(STDOUT,"Storage ready (www-data verified): ".$folder.PHP_EOL);
    }
}
$tmp=null;
try {
    if (!is_dir(dirname($path)) || !is_writable(dirname($path))) throw new RuntimeException('Run with sudo after installing the Sophia backend.');
    repair_pinterest_storage($dir);
    if (($argv[1]??'')==='--repair-storage') {
        fwrite(STDOUT,"Permissions repaired. Existing API key and daily limit unchanged.".PHP_EOL);
        exit(0);
    }
    if (is_file($path)) {
        fwrite(STDOUT,"Replace the existing Pinterest AI configuration? [y/N]: ");
        if (strtolower(trim((string)fgets(STDIN)))!=='y') exit(0);
    }
    fwrite(STDOUT,"OpenAI API key (hidden): ");
    if (system('stty -echo',$status)===false || $status!==0) throw new RuntimeException('Run this script in an interactive terminal.');
    try { $key=trim((string)fgets(STDIN)); }
    finally { system('stty echo'); fwrite(STDOUT,PHP_EOL); }
    if (strlen($key)<20 || strlen($key)>512 || preg_match('/[\x00-\x20\x7f]/',$key)) throw new RuntimeException('Invalid API key format.');
    fwrite(STDOUT,"Maximum image requests per day [7]: ");
    $input=trim((string)fgets(STDIN));
    if ($input!=='' && !preg_match('/^[0-9]{1,3}$/D',$input)) throw new RuntimeException('Enter a number from 1 to 196.');
    $limit=$input===''?7:(int)$input;
    if ($limit<1||$limit>196) throw new RuntimeException('Daily limit must be between 1 and 196.');
    umask(0077);
    $tmp=tempnam(dirname($path),'.pinterest-ai-');
    if ($tmp===false) throw new RuntimeException('Cannot create private configuration.');
    $content="<?php\nreturn ".var_export(['api_key'=>$key,'daily_limit'=>$limit],true).";\n";
    if (file_put_contents($tmp,$content,LOCK_EX)!==strlen($content)||!chown($tmp,'root')||!chgrp($tmp,'www-data')||!chmod($tmp,0640)||!rename($tmp,$path)) throw new RuntimeException('Unable to save private configuration.');
    fwrite(STDOUT,"Pinterest AI configured. Daily generation attempts: ".$limit.".\n");
    fwrite(STDOUT,"Open /admin/pinterest.php and generate one test image. OpenAI API generation is billed separately.\n");
} catch (Throwable $ex) {
    fwrite(STDERR,"Configuration failed: ".$ex->getMessage()."\n");exit(1);
} finally { if (is_string($tmp)&&is_file($tmp)) @unlink($tmp); }
