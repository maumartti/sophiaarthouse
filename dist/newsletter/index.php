<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/bootstrap.php';
require_once dirname(__DIR__,2).'/app/valentine_pack.php';
try {
    begin_session(); config(); $lang=locale($_GET['lang']??$_POST['lang']??'en');
    $view=in_array($_GET['view']??'', ['confirm','unsubscribe'],true)?$_GET['view']:'subscribe';
    $notice=''; $error=''; $u=current_user();
    $pack=($_POST['pack']??'')===VALENTINE_PACK_ID;
    try {
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            verify_csrf();
            $action=$_POST['action']??'';
            if ($action==='subscribe') {
                throttle('newsletter',8,3600);
                $email=clean_email($_POST['email']??null); throttle('newsletter-email',3,3600,$email);
                if (($_POST['consent']??'')!=='yes') throw new DomainException('Please consent to receive the newsletter.');
                if ($pack && !valentine_pack_available()) throw new DomainException('Email delivery is temporarily unavailable. Please try again later.');
                if (empty(config()['mail_enabled'])) throw new DomainException('Newsletter sign-up is temporarily unavailable.');
                $confirm=random_token();$unsubscribe=random_token();
                $uid=$u&&$u['email']===$email?$u['id']:null;
                $subscriber=q('SELECT status FROM newsletter_subscribers WHERE email=?',[$email])->fetch();
                if (!$subscriber || $subscriber['status']!=='subscribed') {
                    q("INSERT INTO newsletter_subscribers(user_id,email,locale,status,consent_source,consent_at,confirm_token_hash,confirm_expires_at,unsubscribe_token_hash)
                       VALUES (?,?,?,'pending',?,UTC_TIMESTAMP(),?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 48 HOUR),?)
                       ON DUPLICATE KEY UPDATE user_id=COALESCE(VALUES(user_id),user_id),locale=VALUES(locale),status='pending',consent_source=VALUES(consent_source),consent_at=UTC_TIMESTAMP(),confirmed_at=NULL,unsubscribed_at=NULL,confirm_token_hash=VALUES(confirm_token_hash),confirm_expires_at=VALUES(confirm_expires_at),unsubscribe_token_hash=VALUES(unsubscribe_token_hash)",
                        [$uid,$email,$lang,$pack?VALENTINE_PACK_ID:'website',token_hash($confirm),token_hash($unsubscribe)]);
                    $subject=$pack?'Your 10 free Valentine coloring pages':'Confirm your Sophia Art House newsletter';
                    $body=$pack?"Here are all ten Valentine coloring pages! Download the complete ZIP set (link available for 30 days):\n".valentine_pack_url()."\n\n":'';
                    $body.="Confirm your subscription:\n".site_url('/newsletter/?view=confirm&token='.$confirm)."\n\nUnsubscribe at any time:\n".site_url('/newsletter/?view=unsubscribe&token='.$unsubscribe);
                    if (!send_email($email,$subject,$body)) {
                        log_failure(new RuntimeException('Mail transport failed'));
                        if ($pack) throw new DomainException('We could not send the set right now. Please try again later.');
                    }
                } elseif ($pack) {
                    // A repeat request from an existing subscriber does not change consent or confirmation.
                    if (!send_email($email,'Your 10 free Valentine coloring pages',"Here are all ten Valentine coloring pages! Download the complete ZIP set (link available for 30 days):\n".valentine_pack_url()."\n\nEnjoy coloring!\nSophia Art House")) {
                        throw new DomainException('We could not send the set right now. Please try again later.');
                    }
                }
                if ($pack) {
                    $notice='Check your inbox (and spam folder) for your complete coloring set and, if needed, a newsletter confirmation link.';
                    $view='done';
                } else $notice='If eligible, a confirmation link has been sent. Check your inbox.';
            } elseif ($action==='confirm'||$action==='unsubscribe') {
                throttle('newsletter-token',20,900);$raw=token_value($_POST['token']??null);
                if ($action==='confirm') {
                    $s=q("UPDATE newsletter_subscribers SET status='subscribed',confirmed_at=UTC_TIMESTAMP(),confirm_token_hash=NULL,confirm_expires_at=NULL WHERE status='pending' AND confirm_token_hash=? AND confirm_expires_at>UTC_TIMESTAMP()",[token_hash($raw)]);
                    $notice=$s->rowCount()?'Thank you for subscribing!':'This link is no longer valid.';
                } else {
                    $s=q("UPDATE newsletter_subscribers SET status='unsubscribed',unsubscribed_at=UTC_TIMESTAMP(),confirm_token_hash=NULL,confirm_expires_at=NULL,unsubscribe_token_hash=NULL WHERE unsubscribe_token_hash=?",[token_hash($raw)]);
                    $notice=$s->rowCount()?'You are unsubscribed.':'This link is no longer valid.';
                }
                $view='done';
            }
        }
    } catch(DomainException $ex) {$error=$ex->getMessage();}
    page_start('Newsletter',$lang); echo '<section class="sa-panel"><h1>'.($pack?'Your free Valentine coloring pages':'Notes from Sophia').'</h1><p>'.($pack?'A set of ten pages to print and color.':'New collections, wall art inspiration and Journal updates, delivered to your inbox.').'</p>'; message($notice); message($error,'error');
    if ($pack) {
        if ($view!=='done') echo valentine_pack_form();
        echo '<p><a class="sa-link" href="/journal/post/'.VALENTINE_PACK_SLUG.'/">Back to the coloring pages</a></p>';
    } elseif ($view!=='done') {
        echo '<form method="post">'.csrf_field().'<input type="hidden" name="action" value="'.e($view).'"><input type="hidden" name="lang" value="'.e($lang).'">';
        if ($view==='subscribe') {
            text_field('email','Email address',$u['email']??'', 'email',true,'maxlength="254" autocomplete="email"');
            echo '<label class="sa-field"><span><input type="checkbox" name="consent" value="yes" required style="width:auto"> I agree to receive Sophia Art House emails. I can unsubscribe at any time.</span></label><p><a class="sa-link" href="/account/privacy.php">Privacy notice</a></p>';
        } else echo '<input type="hidden" name="token" value="'.e($_GET['token']??$_POST['token']??'').'">';
        echo '<button class="sa-button sa-wide">'.e(['subscribe'=>'Subscribe','confirm'=>'Confirm subscription','unsubscribe'=>'Unsubscribe'][$view]).'</button></form>';
    }
    echo '</section>'; page_end();
} catch(Throwable $ex) { service_error($ex); }
