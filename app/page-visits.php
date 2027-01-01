<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

require_once __DIR__.'/analytics-geolocation.php';

function page_visits_ready(): bool {
    static $ready=null;
    if($ready!==null)return $ready;
    try {q('SELECT 1 FROM page_visits LIMIT 1');return $ready=true;}
    catch(PDOException $ex){
        if((string)$ex->getCode()==='42S02'||(int)($ex->errorInfo[1]??0)===1146)return $ready=false;
        throw $ex;
    }
}

// Store only a local public path, never query parameters, fragments or credentials.
function page_visit_path(mixed $value): ?string {
    if(!is_string($value)||strlen($value)>512||
        !preg_match('~^/(?:[A-Za-z0-9_.-]+/)*[A-Za-z0-9_.-]*$~D',$value))return null;
    foreach(explode('/',$value) as $part)if($part==='.'||$part==='..')return null;
    $path=preg_replace('~^/(?:en|es|de|fr|it|pt)(?=/|$)~i','',$value);
    if($path==='')$path='/';
    if(preg_match('~^/(?:admin|account|newsletter|analytics|blog-api|catalog-api|uploads|assets)(?:/|$)~i',$path))return null;
    if(preg_match('~^/(?:freebies/coloring-click|journal/collection-download|sitemap-blog|sitemap-products)\.php$~i',$path))return null;
    // Ignore file downloads and other non-HTML resources.
    if(preg_match('~\.[A-Za-z0-9]+$~D',$path) && !preg_match('~\.(?:php|html)$~iD',$path))return null;
    return $value;
}

// Retain these helpers for the existing admin table and other callers.
function page_visit_country_code(mixed $value): ?string {
    return analytics_country_code($value);
}
function page_visit_country(array $server): ?string {
    return analytics_geo_location($server)['country'];
}

function page_visit_is_bot(mixed $agent): bool {
    return !is_string($agent)||$agent===''||preg_match('/(?:bot\b|crawler|spider|slurp|headless|prerender|preview|facebookexternalhit)/i',$agent)===1;
}
