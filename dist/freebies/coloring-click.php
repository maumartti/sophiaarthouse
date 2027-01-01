<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/coloring-activity.php';
require_once dirname(__DIR__,2).'/app/analytics-geolocation.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){http_response_code(405);header('Allow: POST');exit;}
try {
    $origin=$_SERVER['HTTP_ORIGIN']??'';
    $fetchSite=$_SERVER['HTTP_SEC_FETCH_SITE']??'';
    if(($origin!==''&&$origin!==rtrim(config()['base_url'],'/'))||
        ($fetchSite!==''&&$fetchSite!=='same-origin')){http_response_code(403);exit;}
    $action=$_POST['action']??null;
    if(!is_string($action)||!in_array($action,['download','color'],true)){http_response_code(400);exit;}
    // Logged-in administrators can test the buttons without inflating analytics.
    if(isset($_COOKIE['sophia_session'])){
        $user=current_user();
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        if(($user['role']??'')==='admin'){http_response_code(204);exit;}
    }
    if(!coloring_activity_ready()){http_response_code(204);exit;}
    throttle('coloring-activity',120,60);
    try {$location=analytics_geo_location($_SERVER);}
    catch(Throwable $geoError){$location=['country'=>null];log_failure($geoError);}
    if(analytics_is_excluded_region($location)){http_response_code(204);exit;}
    $drawing=coloring_resolve($_POST['post']??null,$_POST['image']??null);
    if(!$drawing){http_response_code(404);exit;}
    coloring_activity_record($drawing,$action);
    http_response_code(204);
}catch(DomainException $ex){http_response_code(429);}
catch(Throwable $ex){log_failure($ex);http_response_code(503);}
