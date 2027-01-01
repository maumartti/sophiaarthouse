<?php
declare(strict_types=1);

const ANALYTICS_COUNTRY_MMDB='/usr/local/share/sophiaarthouse/geoip/dbip-country-lite.mmdb';
const ANALYTICS_CITY_MMDB='/usr/local/share/sophiaarthouse/geoip/dbip-city-lite.mmdb';

function analytics_country_code(mixed $value): ?string {
    if(!is_string($value))return null;
    $value=strtoupper(trim($value));
    return preg_match('/^[A-Z]{2}$/D',$value)&&!in_array($value,['XX','ZZ'],true)?$value:null;
}

function analytics_geo_text(mixed $value): ?string {
    return is_string($value)&&trim($value)!==''&&strlen($value)<=250?trim($value):null;
}

// The lookup is local. No HTTP headers supplied by clients are trusted as geographic data.
function analytics_mmdb_text(string $file,string $ip,array $keys): ?string {
    if(!in_array($file,[ANALYTICS_CITY_MMDB,ANALYTICS_COUNTRY_MMDB],true)||
        filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)===false||
        !is_readable($file)||!is_executable('/usr/bin/mmdblookup')||!function_exists('proc_open'))return null;
    $pipes=[];
    $process=@proc_open(['/usr/bin/mmdblookup','--file',$file,'--ip',$ip,...$keys],
        [0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['file','/dev/null','w']],$pipes);
    if(!is_resource($process))return null;
    $output=stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $code=proc_close($process);
    if($code!==0||!is_string($output)||!preg_match('/"([^"\r\n]+)"\s*<utf8_string>/u',$output,$match))return null;
    return analytics_geo_text($match[1]);
}

function analytics_geo_location(array $server): array {
    $country=null;$regionCode=null;$regionName=null;
    foreach(['SOPHIA_COUNTRY_CODE','MM_COUNTRY_CODE','GEOIP_COUNTRY_CODE'] as $key){
        $country=analytics_country_code($server[$key]??null);
        if($country!==null)break;
    }
    $ip=is_string($server['REMOTE_ADDR']??null)?$server['REMOTE_ADDR']:'';
    // The City Lite file includes country information. The prior country-only file
    // is still available as a fallback until the new database has been installed.
    if($country===null&&$ip!==''){
        $country=analytics_country_code(analytics_mmdb_text(ANALYTICS_CITY_MMDB,$ip,['country','iso_code']))
            ??analytics_country_code(analytics_mmdb_text(ANALYTICS_COUNTRY_MMDB,$ip,['country','iso_code']));
    }
    // No state lookup is needed for the rest of the world.
    if($country==='MX'){
        foreach(['SOPHIA_REGION_CODE','MM_REGION_CODE','GEOIP_REGION'] as $key){
            $regionCode=analytics_geo_text($server[$key]??null);if($regionCode!==null)break;
        }
        foreach(['SOPHIA_REGION_NAME','MM_REGION_NAME','GEOIP_REGION_NAME'] as $key){
            $regionName=analytics_geo_text($server[$key]??null);if($regionName!==null)break;
        }
        if($ip!==''){
            $regionCode=$regionCode??analytics_mmdb_text(ANALYTICS_CITY_MMDB,$ip,['subdivisions','0','iso_code']);
            // DB-IP Lite documents subdivision names; an ISO code may be missing.
            // In that case try the English name and then the Spanish name.
            if(!in_array(strtoupper((string)$regionCode),['ROO','MX-ROO','QROO'],true)){
                $regionName=$regionName??analytics_mmdb_text(ANALYTICS_CITY_MMDB,$ip,['subdivisions','0','names','en'])
                    ??analytics_mmdb_text(ANALYTICS_CITY_MMDB,$ip,['subdivisions','0','names','es']);
            }
        }
    }
    return ['country'=>$country,'region_code'=>$regionCode,'region_name'=>$regionName];
}

function analytics_is_excluded_region(array $location): bool {
    if(analytics_country_code($location['country']??null)!=='MX')return false;
    $code=strtoupper(trim((string)($location['region_code']??'')));
    if(in_array($code,['ROO','MX-ROO','QROO'],true))return true;
    $name=strtolower(trim((string)($location['region_name']??'')));
    $name=trim((string)preg_replace('/[^a-z0-9]+/',' ',$name));
    return in_array($name,['quintana roo','estado de quintana roo','state of quintana roo','quintana roo state'],true);
}
