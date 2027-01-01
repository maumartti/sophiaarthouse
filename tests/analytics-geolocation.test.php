<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/analytics-geolocation.php';
function geo_check(bool $ok,string $message): void {
    if(!$ok){fwrite(STDERR,$message.PHP_EOL);exit(1);}
}
foreach([
    ['country'=>'MX','region_code'=>'ROO','region_name'=>null],
    ['country'=>'MX','region_code'=>'MX-ROO','region_name'=>null],
    ['country'=>'MX','region_code'=>null,'region_name'=>'Quintana Roo'],
    ['country'=>'mx','region_code'=>null,'region_name'=>'Estado de Quintana Roo'],
    ['country'=>'MX','region_code'=>null,'region_name'=>'Quintana  Roo'],
] as $location)geo_check(analytics_is_excluded_region($location),'Quintana Roo should be excluded');
foreach([
    ['country'=>'MX','region_code'=>'YUC','region_name'=>'Yucatán'],
    ['country'=>'MX','region_code'=>'QUE','region_name'=>'Querétaro'],
    ['country'=>'MX','region_code'=>null,'region_name'=>null],
    ['country'=>'US','region_code'=>'ROO','region_name'=>'Quintana Roo'],
    ['country'=>null,'region_code'=>null,'region_name'=>'Quintana Roo'],
] as $location)geo_check(!analytics_is_excluded_region($location),'Other or unknown regions must remain counted');
$trusted=analytics_geo_location(['MM_COUNTRY_CODE'=>'MX','MM_REGION_CODE'=>'ROO']);
geo_check(analytics_is_excluded_region($trusted),'Trusted server country and region not respected');
$untrusted=analytics_geo_location(['HTTP_CF_IPCOUNTRY'=>'MX','HTTP_MM_REGION_CODE'=>'ROO','REMOTE_ADDR'=>'127.0.0.1']);
geo_check(!analytics_is_excluded_region($untrusted),'Client-supplied headers must not cause exclusion');
echo 'Regional analytics checks passed.'.PHP_EOL;
