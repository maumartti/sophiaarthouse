<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/bootstrap.php';
try{
    $email=clean_email($argv[1]??'');
    $u=q('SELECT id,email,status,email_verified_at FROM users WHERE email=?',[$email])->fetch();
    if($u){
        if($u['status']!=='active'||!$u['email_verified_at'])throw new DomainException('Existing user must be active and email-verified before promotion.');
        fwrite(STDOUT,'Grant admin access to verified account '.$email.'? [y/N] ');
        if(strtolower(trim((string)fgets(STDIN)))!=='y')exit(0);
        q("UPDATE users SET role='admin' WHERE id=?",[$u['id']]);echo "Admin access granted.\n";exit(0);
    }
    fwrite(STDOUT,'New admin name: ');$name=mb_substr(trim((string)fgets(STDIN)),0,150);if($name==='')throw new DomainException('Name required.');
    fwrite(STDOUT,'New admin password (10–72 bytes): ');system('stty -echo');
    try{$pw=password_value(rtrim((string)fgets(STDIN),"\r\n"));}finally{system('stty echo');echo PHP_EOL;}
    q("INSERT INTO users(email,name,password_hash,role,email_verified_at) VALUES (?,?,?,'admin',UTC_TIMESTAMP())",[$email,$name,password_hash($pw,PASSWORD_DEFAULT)]);
    echo "Admin created. Sign in at https://sophiaarthouse.com/admin/.\n";
}catch(DomainException $ex){fwrite(STDERR,$ex->getMessage().PHP_EOL);exit(1);}
catch(Throwable $ex){log_failure($ex);fwrite(STDERR,"Cannot create admin. Check the database configuration.\n");exit(1);}
