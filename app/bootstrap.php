<?php
declare(strict_types=1);

const SOPHIA_LANGS = ['en'=>'English','es'=>'Español','it'=>'Italiano','fr'=>'Français','de'=>'Deutsch','pt'=>'Português'];

function config(): array {
    static $c;
    if ($c !== null) return $c;
    $path = getenv('SOPHIA_CONFIG') ?: '/etc/sophiaarthouse/config.php';
    if (!is_file($path) || !is_readable($path)) throw new RuntimeException('App configuration missing');
    $c = require $path;
    if (!is_array($c) || empty($c['db_user']) || empty($c['app_key']) || !preg_match('/^[a-f0-9]{64}$/i', $c['app_key'])) throw new RuntimeException('App configuration incomplete');
    return $c;
}

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $c=config();
        $dsn=sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['db_host'], (int)$c['db_port'], $c['db_name']);
        $pdo=new PDO($dsn,$c['db_user'],$c['db_password'], [
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false
        ]);
        $pdo->exec("SET time_zone = '+00:00'");
    }
    return $pdo;
}
function q(string $sql, array $args=[]): PDOStatement {
    $s=db()->prepare($sql); $s->execute($args); return $s;
}
function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function locale(mixed $v): string { return is_string($v) && isset(SOPHIA_LANGS[$v]) ? $v : 'en'; }
function lang_prefix(string $lang): string { return $lang==='en'?'':'/'.$lang; }
// Public page templates only; do not track authenticated admin/account pages.
function analytics_head(): string {
    $tag=__DIR__.'/analytics-head.html';
    return is_readable($tag)?(string)file_get_contents($tag):'';
}
function site_url(string $path=''): string { return rtrim((string)config()['base_url'],'/').$path; }
function journal_url(string $lang='en'): string { return lang_prefix($lang).'/journal/'; }
function post_url(array $post): string { return journal_url($post['locale']).'post/'.rawurlencode($post['slug']).'/'; }
function redirect(string $path, int $status=303): never { header('Location: '.$path,true,$status); exit; }
function begin_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    session_name('sophia_session');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Frame-Options: DENY');
}
function csrf(): string { begin_session(); return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.e(csrf()).'">'; }
function verify_csrf(): void {
    $value=$_POST['csrf']??'';
    if (!is_string($value) || !hash_equals(csrf(),$value)) { http_response_code(403); exit('Invalid or expired request. Reload and try again.'); }
}
function current_user(): ?array {
    begin_session();
    if (empty($_SESSION['uid'])) return null;
    $u=q('SELECT id,email,name,role,status,locale,email_verified_at,session_version FROM users WHERE id=?',[(int)$_SESSION['uid']])->fetch();
    if (!$u || $u['status'] !== 'active' || (int)($u['session_version']??0)!==(int)($_SESSION['session_version']??-1)) { unset($_SESSION['uid']); return null; }
    return $u;
}
function sign_in(array $u): void {
    begin_session();
    if ($u['status'] !== 'active') throw new DomainException('Account unavailable.');
    session_regenerate_id(true);
    $_SESSION['uid']=(int)$u['id'];
    $_SESSION['session_version']=(int)$u['session_version'];
    $_SESSION['csrf']=bin2hex(random_bytes(32));
    q('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=?',[$u['id']]);
}
function sign_out(): void {
    begin_session(); $_SESSION=[];
    setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    session_destroy();
}
function require_admin(): array {
    $u=current_user();
    if (!$u) redirect('/account/?next=admin');
    if ($u['role']!=='admin') { http_response_code(403); exit('Access denied.'); }
    return $u;
}
function clean_email(mixed $v): string {
    $email=is_string($v)?strtolower(trim($v)):'';
    if (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter a valid email address.');
    return $email;
}
function password_value(mixed $v): string {
    if (!is_string($v) || strlen($v)<10 || strlen($v)>72) throw new DomainException('Use a password between 10 and 72 bytes.');
    return $v;
}
function token_hash(string $token): string { return hash('sha256',$token); }
function random_token(): string { return bin2hex(random_bytes(32)); }
function token_value(mixed $value): string {
    if (!is_string($value) || !preg_match('/^[a-f0-9]{64}$/D',$value)) throw new DomainException('Invalid or expired link.');
    return $value;
}
function throttle(string $action, int $limit=10, int $seconds=900, string $extra=''): void {
    $bucket=hash_hmac('sha256',$action.'|'.($_SERVER['REMOTE_ADDR']??'cli').'|'.$extra,config()['app_key']);
    $seconds=max(60,min($seconds,86400));
    q("INSERT INTO rate_limits(bucket,hits,expires_at) VALUES (?,1,DATE_ADD(UTC_TIMESTAMP(), INTERVAL {$seconds} SECOND))
       ON DUPLICATE KEY UPDATE hits=IF(expires_at<=UTC_TIMESTAMP(),1,hits+1), expires_at=IF(expires_at<=UTC_TIMESTAMP(),VALUES(expires_at),expires_at)",[$bucket]);
    if ((int)q('SELECT hits FROM rate_limits WHERE bucket=?',[$bucket])->fetchColumn()>$limit) throw new DomainException('Too many requests. Please try again later.');
    if (random_int(1,100)===1) q('DELETE FROM rate_limits WHERE expires_at < UTC_TIMESTAMP() LIMIT 500');
}
function send_email(string $to,string $subject,string $body): bool {
    $c=config();
    if (empty($c['mail_enabled']) || !filter_var($c['mail_from']??'',FILTER_VALIDATE_EMAIL)) return false;
    return mail($to,$subject,$body, ['From'=>$c['mail_from'],'Content-Type'=>'text/plain; charset=UTF-8','MIME-Version'=>'1.0']);
}
function issue_auth_token(int $uid,string $purpose): string {
    $raw=random_token();
    $duration=$purpose==='reset_password'?30:1440;
    $pdo=db(); $pdo->beginTransaction();
    try {
        q('UPDATE auth_tokens SET consumed_at=UTC_TIMESTAMP() WHERE user_id=? AND purpose=? AND consumed_at IS NULL',[$uid,$purpose]);
        q("INSERT INTO auth_tokens(user_id,purpose,token_hash,expires_at) VALUES (?,?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL {$duration} MINUTE))",[$uid,$purpose,token_hash($raw)]);
        $pdo->commit();
    } catch(Throwable $ex) { $pdo->rollBack(); throw $ex; }
    return $raw;
}
function auth_token_row(string $raw,string $purpose,bool $lock=false): ?array {
    $res=q('SELECT t.id,t.user_id,u.email,u.status FROM auth_tokens t JOIN users u ON u.id=t.user_id WHERE t.token_hash=? AND t.purpose=? AND t.consumed_at IS NULL AND t.expires_at>UTC_TIMESTAMP()'.($lock?' FOR UPDATE':''),[token_hash($raw),$purpose])->fetch();
    return $res?:null;
}
function send_verify(array $u): bool {
    if (empty(config()['mail_enabled'])) return false;
    $raw=issue_auth_token((int)$u['id'],'verify_email');
    return send_email($u['email'],'Confirm your Sophia Art House account',"Confirm your email address:\n".site_url('/account/?view=verify&token='.$raw)."\n\nIf you did not register, ignore this message.");
}
function google_ready(): bool { $c=config(); return !empty($c['google_client_id'])&&!empty($c['google_client_secret']); }
function fetch_json(string $url,?array $data=null,?string $bearer=null): array {
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
    if ($data!==null) curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($data),CURLOPT_HTTPHEADER=>['Content-Type: application/x-www-form-urlencoded']]);
    if ($bearer!==null) curl_setopt($ch,CURLOPT_HTTPHEADER,['Authorization: Bearer '.$bearer]);
    $body=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
    if (!is_string($body)||$code!==200) throw new DomainException('Google sign-in could not be completed. Please retry.');
    $json=json_decode($body,true); if (!is_array($json)) throw new DomainException('Google sign-in could not be completed.');
    return $json;
}
function google_start(string $target): never {
    verify_csrf();
    if (!google_ready()) throw new DomainException('Google sign-in has not been configured.');
    throttle('google',15);
    $state=random_token(); $verifier=bin2hex(random_bytes(48));
    $_SESSION['google_oauth']=['state'=>$state,'verifier'=>$verifier,'expires'=>time()+600,'next'=>$target,'link_uid'=>$_SESSION['uid']??null];
    $query=['client_id'=>config()['google_client_id'],'redirect_uri'=>site_url('/account/google-callback.php'),'response_type'=>'code','scope'=>'openid email profile','state'=>$state,'code_challenge'=>rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'='),'code_challenge_method'=>'S256','prompt'=>'select_account'];
    redirect('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($query),302);
}
function google_callback(): never {
    $flow=$_SESSION['google_oauth']??null; unset($_SESSION['google_oauth']);
    if (!is_array($flow)||($flow['expires']??0)<time()||!is_string($_GET['state']??null)||!hash_equals($flow['state'],$_GET['state'])||!is_string($_GET['code']??null)) throw new DomainException('Google sign-in expired or was cancelled. Please retry.');
    if (($flow['link_uid']??null)!==($_SESSION['uid']??null)) throw new DomainException('Session changed. Please retry.');
    $token=fetch_json('https://oauth2.googleapis.com/token',['code'=>$_GET['code'],'client_id'=>config()['google_client_id'],'client_secret'=>config()['google_client_secret'],'redirect_uri'=>site_url('/account/google-callback.php'),'grant_type'=>'authorization_code','code_verifier'=>$flow['verifier']]);
    if (!is_string($token['access_token']??null)) throw new DomainException('Google sign-in could not be completed.');
    $profile=fetch_json('https://openidconnect.googleapis.com/v1/userinfo',null,$token['access_token']);
    $sub=$profile['sub']??null;
    if (!is_string($sub)||strlen($sub)>255||$sub===''||($profile['email_verified']??false)!==true) throw new DomainException('Google did not verify this email address.');
    $email=clean_email($profile['email']??'');
    $pdo=db(); $pdo->beginTransaction();
    try {
        $user=q("SELECT u.* FROM users u JOIN oauth_identities o ON o.user_id=u.id WHERE o.provider='google' AND o.provider_subject=? FOR UPDATE",[$sub])->fetch();
        if ($user && $flow['link_uid'] && (int)$user['id']!==(int)$flow['link_uid']) throw new DomainException('This Google account is already connected to another account.');
        if (!$user) {
            $existing=q('SELECT * FROM users WHERE email=? FOR UPDATE',[$email])->fetch();
            if ($existing) {
                if (!$flow['link_uid'] || (int)$existing['id']!==(int)$flow['link_uid']) throw new DomainException('An account already exists for this email. Sign in with your password first, then connect Google from your account.');
                $user=$existing;
            } else {
                if ($flow['link_uid']) throw new DomainException('Connect Google with the same email address as your account.');
                $name=mb_substr(trim((string)($profile['name']??'')),0,150)?:strstr($email,'@',true);
                q('INSERT INTO users(email,name,email_verified_at) VALUES (?,?,UTC_TIMESTAMP())',[$email,$name]);
                $user=q('SELECT * FROM users WHERE id=?',[(int)$pdo->lastInsertId()])->fetch();
            }
            q("INSERT INTO oauth_identities(user_id,provider,provider_subject,provider_email) VALUES (?,'google',?,?)",[$user['id'],$sub,$email]);
            q('UPDATE users SET email_verified_at=COALESCE(email_verified_at,UTC_TIMESTAMP()) WHERE id=?',[$user['id']]);
        }
        if ($user['status']!=='active') throw new DomainException('Account unavailable.');
        $pdo->commit();
    } catch(Throwable $ex) { if($pdo->inTransaction())$pdo->rollBack(); throw $ex; }
    sign_in($user);
    redirect($flow['next']==='admin' && $user['role']==='admin'?'/admin/':'/account/');
}
function log_failure(Throwable $ex): void { error_log('Sophia backend: '.get_class($ex).' at '.basename($ex->getFile()).':'.$ex->getLine()); }
function service_error(Throwable $ex): never {
    log_failure($ex); http_response_code(503); header('Retry-After: 60'); header('Cache-Control: no-store');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Temporarily unavailable</title><h1>Temporarily unavailable</h1><p>Please try again later.</p><a href="/">Back to Sophia Art House</a></html>'; exit;
}
function flash(string $message): void { begin_session(); $_SESSION['flash']=$message; }
function take_flash(): string { begin_session(); $msg=(string)($_SESSION['flash']??''); unset($_SESSION['flash']); return $msg; }

function page_start(string $title,string $lang='en'): void {
    echo '<!doctype html><html lang="'.e($lang).'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.e($title).' | Sophia Art House</title><link rel="stylesheet" href="/styles.css"><link rel="stylesheet" href="/backend.css"></head><body><header class="sa-top"><a href="/"><img src="/assets/sophia-logo.webp" alt="Sophia Art House"></a><nav><a href="'.e(journal_url($lang)).'">Journal</a><a href="/shop/">Shop</a><a href="/account/">My account</a></nav></header><main class="sa-shell">';
}
function page_end(): void { echo '</main><footer class="sa-foot">Sophia Art House · <a href="/account/privacy.php">Privacy</a> · <a href="/terms/">Terms</a></footer></body></html>'; }
function message(string $s,string $kind=''): void { if ($s!=='') echo '<div role="status" class="sa-message '.e($kind).'">'.e($s).'</div>'; }
function text_field(string $name,string $label,string $value='',string $type='text',bool $required=true,string $extra=''): void {
    echo '<label class="sa-field">'.e($label).'<input type="'.e($type).'" name="'.e($name).'" value="'.e($value).'" '.($required?'required ':'').$extra.'></label>';
}
