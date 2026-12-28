<?php
declare(strict_types=1);
// Run interactively as root. The API key is never passed in shell arguments.
if (PHP_SAPI!=='cli') exit(1);
$dir='/var/lib/sophiaarthouse/pinterest-ai';
$path='/etc/sophiaarthouse/pinterest-ai.php';
$tmp=null;
try {
    if (!is_dir(dirname($path)) || !is_writable(dirname($path))) throw new RuntimeException('Run with sudo after installing the Sophia backend.');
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
    if (!is_dir($dir) && !mkdir($dir,0750,true)) throw new RuntimeException('Cannot create private image metadata directory.');
    if (!chown($dir,'www-data')||!chgrp($dir,'www-data')||!chmod($dir,0750)) throw new RuntimeException('Cannot configure private directory permissions.');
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
