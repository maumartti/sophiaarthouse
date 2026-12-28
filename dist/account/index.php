<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/bootstrap.php';
try {
    begin_session(); config();
    $view=is_string($_GET['view']??null)?$_GET['view']:'login';
    $next=($_GET['next']??$_POST['next']??'')==='admin'?'admin':'account';
    $lang=locale($_GET['lang']??$_POST['lang']??$_SESSION['locale']??'en');
    $_SESSION['locale']=$lang;
    $u=current_user(); $error=''; $notice=take_flash();
    try {
        if ($view==='google_callback') google_callback();
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            verify_csrf(); $action=$_POST['action']??'';
            if ($action==='google') google_start($next);
            if ($action==='logout') { sign_out(); redirect('/account/'); }
            if ($action==='register') {
                throttle('register',8,3600);
                $email=clean_email($_POST['email']??null);
                $name=mb_substr(trim((string)($_POST['name']??'')),0,150);
                if ($name==='') throw new DomainException('Enter your name.');
                $password=password_value($_POST['password']??null);
                if (($_POST['terms']??'')!=='yes') throw new DomainException('Accept the terms and privacy notice.');
                if (empty(config()['mail_enabled'])) throw new DomainException('Email registration is temporarily unavailable. Please use Google or check back later.');
                $existing=q('SELECT id FROM users WHERE email=?',[$email])->fetch();
                if (!$existing) {
                    try {
                        q('INSERT INTO users(email,name,password_hash,locale) VALUES (?,?,?,?)',[$email,$name,password_hash($password,PASSWORD_DEFAULT),$lang]);
                        $new=['id'=>(int)db()->lastInsertId(),'email'=>$email];
                        if (!send_verify($new)) log_failure(new RuntimeException('Mail transport failed'));
                    } catch(PDOException $ex) { if ((string)$ex->getCode()!=='23000') throw $ex; }
                }
                flash('If registration is available for that email, we sent a confirmation link. Check your inbox, or resend it.');
                redirect('/account/?view=login');
            }
            if ($action==='login') {
                throttle('login',15,900);
                $email=clean_email($_POST['email']??null);
                throttle('login-email',8,900,$email);
                $candidate=q('SELECT * FROM users WHERE email=?',[$email])->fetch();
                $pw=$_POST['password']??'';
                $hash=$candidate['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
                $valid=is_string($pw)&&strlen($pw)<=72&&password_verify($pw,$hash);
                if (!$candidate || !$candidate['password_hash'] || !$valid || $candidate['status']!=='active') throw new DomainException('Email or password is incorrect.');
                if (!$candidate['email_verified_at']) throw new DomainException('Please confirm your email first. You can resend the confirmation.');
                if (password_needs_rehash($candidate['password_hash'],PASSWORD_DEFAULT)) q('UPDATE users SET password_hash=? WHERE id=?',[password_hash($pw,PASSWORD_DEFAULT),$candidate['id']]);
                sign_in($candidate); redirect($next==='admin'&&$candidate['role']==='admin'?'/admin/':'/account/');
            }
            if ($action==='resend'||$action==='forgot') {
                throttle($action,5,3600);
                $email=clean_email($_POST['email']??null);
                throttle($action.'-email',2,1800,$email);
                $candidate=q("SELECT * FROM users WHERE email=? AND status='active'",[$email])->fetch();
                if (!empty(config()['mail_enabled']) && $candidate) {
                    if ($action==='resend'&&!$candidate['email_verified_at']) send_verify($candidate);
                    if ($action==='forgot'&&$candidate['email_verified_at']) {
                        $raw=issue_auth_token((int)$candidate['id'],'reset_password');
                        send_email($email,'Reset your Sophia Art House password',"Reset your password:\n".site_url('/account/?view=reset&token='.$raw)."\n\nThe link expires in 30 minutes.");
                    }
                }
                $notice='If eligible, the account will receive an email. Check your inbox.';
            }
            if ($action==='verify'||$action==='reset') {
                throttle($action,15,900);
                $raw=token_value($_POST['token']??null);
                $purpose=$action==='verify'?'verify_email':'reset_password';
                $pw=$action==='reset'?password_value($_POST['password']??null):null;
                $pdo=db(); $pdo->beginTransaction();
                try {
                    $row=auth_token_row($raw,$purpose,true);
                    if (!$row || $row['status']!=='active') throw new DomainException('Invalid or expired link. Request a new one.');
                    q('UPDATE auth_tokens SET consumed_at=UTC_TIMESTAMP() WHERE id=?',[$row['id']]);
                    if ($action==='verify') q('UPDATE users SET email_verified_at=COALESCE(email_verified_at,UTC_TIMESTAMP()) WHERE id=?',[$row['user_id']]);
                    else {
                        q('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?',[password_hash($pw,PASSWORD_DEFAULT),$row['user_id']]);
                        q("UPDATE auth_tokens SET consumed_at=UTC_TIMESTAMP() WHERE user_id=? AND purpose='reset_password' AND consumed_at IS NULL",[$row['user_id']]);
                    }
                    $pdo->commit();
                } catch(Throwable $ex) { if($pdo->inTransaction())$pdo->rollBack(); throw $ex; }
                flash($action==='verify'?'Email confirmed. You can sign in now.':'Password updated. You can sign in now.');
                redirect('/account/');
            }
            if ($action==='profile' && $u) {
                $name=mb_substr(trim((string)($_POST['name']??'')),0,150);
                if ($name==='') throw new DomainException('Enter your name.');
                q('UPDATE users SET name=?,locale=? WHERE id=?',[$name,$lang,$u['id']]);
                flash('Profile updated.');redirect('/account/');
            }
            if ($action==='unsubscribe' && $u) {
                q("UPDATE newsletter_subscribers SET status='unsubscribed',unsubscribed_at=UTC_TIMESTAMP(),confirm_token_hash=NULL,unsubscribe_token_hash=NULL WHERE email=?",[$u['email']]);
                flash('You are unsubscribed.');redirect('/account/');
            }
        }
    } catch(DomainException $ex) { $error=$ex->getMessage(); if($view==='google_callback')$view='login'; }
    page_start($u?'My account':'Sophia Art House account',$lang);
    echo '<section class="sa-panel">';
    message($notice);message($error,'error');
    if ($u) {
        echo '<h1>My account</h1><p>'.e($u['email']).'</p><form method="post" action="/account/">'.csrf_field().'<input type="hidden" name="action" value="profile">';
        text_field('name','Name',$u['name']);
        echo '<label class="sa-field">Language<select name="lang">';
        foreach(SOPHIA_LANGS as $k=>$v) echo '<option value="'.e($k).'" '.($u['locale']===$k?'selected':'').'>'.e($v).'</option>';
        echo '</select></label><button class="sa-button">Save profile</button></form><div class="sa-divider"></div>';
        if ($u['role']==='admin') echo '<p><a class="sa-button" href="/admin/">Administration</a></p>';
        $linked=q("SELECT id FROM oauth_identities WHERE user_id=? AND provider='google'",[$u['id']])->fetch();
        if ($linked) echo '<p>Google account connected.</p>';
        elseif (google_ready()) echo '<form method="post" action="/account/">'.csrf_field().'<input type="hidden" name="action" value="google"><button class="sa-button secondary">Connect Google</button></form>';
        $sub=q('SELECT status FROM newsletter_subscribers WHERE email=?',[$u['email']])->fetchColumn();
        echo '<h2 style="margin-top:24px">Newsletter</h2>';
        if ($sub==='subscribed') echo '<p>Subscribed.</p><form method="post">'.csrf_field().'<input type="hidden" name="action" value="unsubscribe"><button class="sa-button secondary">Unsubscribe</button></form>';
        else echo '<p>Receive new artwork and Journal updates.</p><a class="sa-link" href="/newsletter/">Subscribe</a>';
        echo '<div class="sa-divider"></div><h2>My downloads</h2><p>Digital orders and downloads will appear here once the shop is enabled.</p><form method="post" action="/account/">'.csrf_field().'<input type="hidden" name="action" value="logout"><button class="sa-button secondary">Sign out</button></form>';
    } else {
        $titles=['register'=>'Create an account','forgot'=>'Reset your password','resend'=>'Resend confirmation','verify'=>'Confirm email','reset'=>'Choose a new password','login'=>'Welcome back'];
        if(!isset($titles[$view]))$view='login';
        echo '<h1>'.e($titles[$view]).'</h1>';
        if(in_array($view,['register','login'],true)&&google_ready()){
            echo '<form method="post" action="/account/">'.csrf_field().'<input type="hidden" name="action" value="google"><input type="hidden" name="next" value="'.e($next).'"><button class="sa-button sa-google"><span class="sa-g">G</span> Continue with Google</button></form><div class="sa-divider"></div>';
        }
        echo '<form method="post" action="/account/?view='.e($view).'">'.csrf_field().'<input type="hidden" name="action" value="'.e($view).'"><input type="hidden" name="next" value="'.e($next).'"><input type="hidden" name="lang" value="'.e($lang).'">';
        if ($view==='register') text_field('name','Name','','text',true,'maxlength="150" autocomplete="name"');
        if (!in_array($view,['verify','reset'],true)) text_field('email','Email','','email',true,'maxlength="254" autocomplete="email"');
        if (in_array($view,['register','reset','login'],true)) text_field('password','Password','','password',true,'maxlength="72" '.($view==='login'?'autocomplete="current-password"':'autocomplete="new-password" minlength="10"'));
        if (in_array($view,['verify','reset'],true)) echo '<input type="hidden" name="token" value="'.e($_POST['token']??$_GET['token']??'').'">';
        if ($view==='register') echo '<label class="sa-field"><span><input type="checkbox" name="terms" value="yes" required style="width:auto"> I agree to the <a class="sa-link" href="/terms/">terms</a> and have read the <a class="sa-link" href="/account/privacy.php">privacy notice</a>.</span></label>';
        echo '<button class="sa-button sa-wide">'.e($titles[$view]==='Welcome back'?'Sign in':$titles[$view]).'</button></form><div class="sa-actions" style="justify-content:center">';
        if ($view!=='login') echo '<a class="sa-link" href="/account/">Sign in</a>';
        else echo '<a class="sa-link" href="/account/?view=register">Create account</a><a class="sa-link" href="/account/?view=forgot">Forgot password?</a><a class="sa-link" href="/account/?view=resend">Resend confirmation</a>';
        echo '</div>';
    }
    echo '</section>'; page_end();
} catch(Throwable $ex) { service_error($ex); }
