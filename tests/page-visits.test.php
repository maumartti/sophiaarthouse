<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/page-visits.php';
function pv_check(bool $ok,string $message): void {
    if(!$ok){fwrite(STDERR,$message.PHP_EOL);exit(1);}
}
foreach(['/','/freebies/','/journal/post/free-girly-coloring-pages/','/de/journal/','/freebies/color.php','/art/preview.php'] as $path)
    pv_check(page_visit_path($path)===$path,'Valid public path rejected: '.$path);
foreach(['//example.com/','https://example.com/','/../secret','/assets/logo.webp','/admin/','/es/admin/','/account/','/analytics/visit.php','/freebies/coloring-click.php','/journal/?token=private','/foo#secret','/journal/collection-download.php'] as $bad)
    pv_check(page_visit_path($bad)===null,'Invalid path accepted: '.$bad);
pv_check(page_visit_country_code('us')==='US','Country normalization failed');
pv_check(page_visit_country_code('ZZ')===null,'Unknown country should be null');
pv_check(page_visit_country(['MM_COUNTRY_CODE'=>'NZ'])==='NZ','Trusted country lookup failed');
pv_check(page_visit_country(['HTTP_CF_IPCOUNTRY'=>'US','REMOTE_ADDR'=>'127.0.0.1'])===null,'Untrusted header accepted');
pv_check(page_visit_is_bot('Googlebot') && !page_visit_is_bot('Mozilla/5.0 Firefox/143.0'),'Bot filtering failed');
echo 'Page visits checks passed.'.PHP_EOL;
