<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

const VALENTINE_PACK_SLUG = 'valentine-coloring-pages-to-print-for-free';
const VALENTINE_PACK_ID = 'valentine-coloring-pages';

function valentine_pack_path(): string {
    return dirname(__DIR__).'/private-downloads/valentine-coloring-pages.zip';
}
function valentine_pack_available(): bool {
    $c=config();
    return !empty($c['mail_enabled']) && filter_var($c['mail_from']??'',FILTER_VALIDATE_EMAIL) && is_readable(valentine_pack_path());
}
function valentine_pack_signature(string $expires): string {
    return hash_hmac('sha256','valentine-coloring-pages|'.$expires,config()['app_key']);
}
function valentine_pack_url(): string {
    $expires=(string)(time()+30*86400);
    return site_url('/newsletter/valentine-pack.php?expires='.$expires.'&signature='.valentine_pack_signature($expires));
}
function valentine_pack_authorized(mixed $expires,mixed $signature): bool {
    return is_string($expires) && preg_match('/^[0-9]{1,12}$/D',$expires) &&
        (int)$expires>=time() && (int)$expires<=time()+30*86400 &&
        is_string($signature) && preg_match('/^[a-f0-9]{64}$/D',$signature) &&
        hash_equals(valentine_pack_signature($expires),$signature);
}
function valentine_pack_form(): string {
    $ready=valentine_pack_available();
    $disabled=$ready?'':' disabled';
    return '<section class="sa-free-pack" id="free-valentine-pack" aria-labelledby="free-valentine-title">'
        .'<h2 id="free-valentine-title">Get all 10 Valentine coloring pages for free</h2>'
        .'<p>One lovely little collection, ready to print. Enter your email and I’ll send the complete set straight to your inbox.</p>'
        .'<form method="post" action="/newsletter/">'.($ready?csrf_field():'')
        .'<input type="hidden" name="action" value="subscribe"><input type="hidden" name="lang" value="en"><input type="hidden" name="pack" value="'.VALENTINE_PACK_ID.'">'
        .'<label class="sa-field">Email address<input type="email" name="email" placeholder="Your email address" required maxlength="254" autocomplete="email"'.$disabled.'></label>'
        .'<label class="sa-pack-consent"><input type="checkbox" name="consent" value="yes" required'.$disabled.'><span>Send me the free set and occasional emails from Sophia Art House. I can unsubscribe anytime.</span></label>'
        .'<button class="sa-button sa-wide" type="submit"'.$disabled.'>Subscribe &amp; send me the free set</button>'
        .'<p class="sa-pack-privacy"><a href="/account/privacy.php">Privacy notice</a></p>'
        .($ready?'':'<p role="status" class="sa-pack-pending">Email delivery is coming soon.</p>')
        .'</form></section>';
}
