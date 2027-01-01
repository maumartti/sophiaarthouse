<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/page-visits.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){http_response_code(405);header('Allow: POST');exit;}
try {
    $origin=$_SERVER['HTTP_ORIGIN']??'';
    $fetchSite=$_SERVER['HTTP_SEC_FETCH_SITE']??'';
    if(($origin!==''&&$origin!==rtrim(config()['base_url'],'/'))||
        ($fetchSite!==''&&$fetchSite!=='same-origin')){http_response_code(403);exit;}
    $path=page_visit_path($_POST['path']??null);
    if($path===null){http_response_code(400);exit;}
    if(page_visit_is_bot($_SERVER['HTTP_USER_AGENT']??null)){http_response_code(204);exit;}
    // Ignore our own browsing when signed in to an administrator account.
    if(isset($_COOKIE['sophia_session'])){
        $user=current_user();
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        if(($user['role']??'')==='admin'){http_response_code(204);exit;}
    }
    if(!page_visits_ready()){http_response_code(204);exit;}
    throttle('public-page-visit',120,60);
    // Ignore identified Quintana Roo traffic without blocking public browsing.
    // Unknown regions are counted rather than accidentally excluding all Mexico.
    try {$location=analytics_geo_location($_SERVER);}
    catch(Throwable $geoError){$location=['country'=>null];log_failure($geoError);}
    if(analytics_is_excluded_region($location)){http_response_code(204);exit;}
    $country=$location['country'];
    q('INSERT INTO page_visits(country_code,page_path,visited_at) VALUES (?,?,UTC_TIMESTAMP())',[$country,$path]);
    http_response_code(204);
}catch(DomainException $ex){http_response_code(429);}
catch(Throwable $ex){log_failure($ex);http_response_code(503);}
