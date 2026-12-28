<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
function ask(string $prompt,string $default='',bool $secret=false): string {
    fwrite(STDOUT,$prompt.($default!==''&&!$secret?' ['.$default.']':'').': ');
    if($secret){system('stty -echo');}
    try{$line=fgets(STDIN);if($line===false)throw new RuntimeException('Input cancelled.');$v=trim($line);}
    finally{if($secret){system('stty echo');fwrite(STDOUT,PHP_EOL);}}
    return $v===''?$default:$v;
}
$path='/etc/sophiaarthouse/config.php';
if(is_file($path)){fwrite(STDERR,"Existing configuration preserved: $path\nEdit it manually.\n");exit(0);}
try {
    $c=require dirname(__DIR__).'/config/sophiaarthouse.example.php';
    $c['db_host']=ask('MySQL host','localhost');$c['db_port']=(int)ask('MySQL port','3306');
    $c['db_user']=ask('Existing MySQL username');
    if($c['db_user']==='')throw new RuntimeException('MySQL username is required.');
    $c['db_password']=ask('Existing MySQL password','',true);
    $c['app_key']=bin2hex(random_bytes(32));
    $c['google_client_id']=ask('Google OAuth client ID (optional)');
    if($c['google_client_id']!=='')$c['google_client_secret']=ask('Google OAuth client secret','',true);
    $c['mail_from']=ask('Verified email sender (optional)');
    $c['mail_enabled']=$c['mail_from']!=='' && filter_var($c['mail_from'],FILTER_VALIDATE_EMAIL) && strtolower(ask('Is local sendmail/SMTP delivery configured? y/N','n'))==='y';
    $pdo=new PDO(sprintf('mysql:host=%s;port=%d;dbname=sophiaarthouse;charset=utf8mb4',$c['db_host'],$c['db_port']),$c['db_user'],$c['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $pdo->query('SELECT COUNT(*) FROM users');
    if(!is_dir(dirname($path)))mkdir(dirname($path),0750,true);
    umask(0077);
    if(file_put_contents($path,"<?php\nreturn ".var_export($c,true).";\n",LOCK_EX)===false)throw new RuntimeException('Unable to create configuration.');
    chmod($path,0640);
    echo "Configuration saved. Database connection and users table verified.\n";
} catch(Throwable $ex){fwrite(STDERR,"Configuration not completed. Check that the database and SQL tables exist, and that the selected MySQL user has permission.\n");exit(1);}
