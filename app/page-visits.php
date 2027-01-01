<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

const PAGE_VISIT_MMDB = '/usr/local/share/sophiaarthouse/geoip/dbip-country-lite.mmdb';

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

function page_visit_country_code(mixed $value): ?string {
    if(!is_string($value))return null;
    $value=strtoupper(trim($value));
    return preg_match('/^[A-Z]{2}$/D',$value) && !in_array($value,['XX','ZZ'],true)?$value:null;
}

// A server-provided country (not an HTTP header) can be used if configured.
// Otherwise query a local DB-IP Lite MMDB using the real server-observed IP.
// The IP is never transmitted to a geolocation service or stored in page_visits.
function page_visit_country(array $server): ?string {
    foreach(['SOPHIA_COUNTRY_CODE','MM_COUNTRY_CODE','GEOIP_COUNTRY_CODE'] as $key){
        $country=page_visit_country_code($server[$key]??null);
        if($country!==null)return $country;
    }
    $ip=$server['REMOTE_ADDR']??null;
    if(!is_string($ip)||filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)===false
        ||!is_readable(PAGE_VISIT_MMDB)||!is_executable('/usr/bin/mmdblookup')||!function_exists('proc_open'))return null;
    $pipes=[];
    // The argument array bypasses the shell. The only variable is a validated IP address.
    $process=@proc_open(['/usr/bin/mmdblookup','--file',PAGE_VISIT_MMDB,'--ip',$ip,'country','iso_code'],
        [0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['file','/dev/null','w']],$pipes);
    if(!is_resource($process))return null;
    $output=stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $code=proc_close($process);
    if($code!==0||!is_string($output)||!preg_match('/"([A-Z]{2})"\s*<utf8_string>/',$output,$match))return null;
    return page_visit_country_code($match[1]);
}

function page_visit_is_bot(mixed $agent): bool {
    return !is_string($agent)||$agent===''||preg_match('/(?:bot\b|crawler|spider|slurp|headless|prerender|preview|facebookexternalhit)/i',$agent)===1;
}
