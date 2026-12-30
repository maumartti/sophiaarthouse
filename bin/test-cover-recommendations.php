<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require_once dirname(__DIR__).'/app/cover-library.php';

function cover_test(bool $condition,string $message): void {
    if(!$condition)throw new RuntimeException($message);
}
$tz=new DateTimeZone('America/Cancun');
$utc=new DateTimeZone('UTC');
foreach([1=>[3,10],2=>[5,12],3=>[10,20],4=>[10,20],8=>[10,20]] as $n=>[$min,$max]){
    $delays=[];
    for($i=0;$i<100;$i++){
        $seed='test-'.$i;
        $days=cover_library_delay($n,$seed);
        cover_test($days>=$min&&$days<=$max,'Wait within range for '.$n);
        cover_test($days===cover_library_delay($n,$seed),'Consistent wait on reload');
        $delays[]=$days;
    }
    cover_test(count(array_unique($delays))>1,'Delays vary with article/event');
}
$published='2026-12-30 03:00:00'; // Dec 29 at 22:00 in Cancún.
$today=new DateTimeImmutable('2026-12-29 23:00:00',$tz);
$items=[];
foreach([10,20] as $postId)for($i=0;$i<5;$i++){
    $items[]=['post_id'=>$postId,'key'=>hash('sha256',(string)$i),'published_at'=>$published,'used_at'=>null,
        'title'=>'Cover '.$i,'post_title'=>'Article '.$postId,'description'=>''];
}
$recommend=static fn(array $rows):array=>array_values(array_filter($rows,static fn($r)=>$r['recommended']));
$first=cover_library_recommendations($items,[],$today);
cover_test(count($recommend($first))===2,'One first pin per article');
cover_test($recommend($first)[0]['recommendation_date']==='2026-12-29','First pin uses local publication date');
cover_test($first===cover_library_recommendations($items,[],$today),'Stable date and cover on refresh');
$used=$recommend($first)[0];
$history=[10=>[$used['key']=>'2026-12-30 03:30:00']];
foreach($items as &$item)if($item['post_id']===10&&$item['key']===$used['key'])$item['used_at']=$history[10][$used['key']];
unset($item);
$after=cover_library_recommendations($items,$history,$today);
cover_test(count($recommend($after))===1,'Article is blocked after first pin');
$next=array_values(array_filter($after,static fn($r)=>$r['post_id']===10&&$r['next_candidate']))[0];
$date=new DateTimeImmutable($next['recommendation_date'],$tz);
$interval=(int)(new DateTimeImmutable('2026-12-29',$tz))->diff($date)->format('%a');
cover_test($interval>=3&&$interval<=10,'First interval is based on local usage date');
$due=cover_library_recommendations($items,$history,$date);
$dueNext=array_values(array_filter($recommend($due),static fn($r)=>$r['post_id']===10));
cover_test(count($dueNext)===1&&$dueNext[0]['key']===$next['key'],'Only chosen cover appears at due date');
$overdue=cover_library_recommendations($items,$history,$date->modify('+5 days'));
cover_test(count($recommend($overdue))===2,'Missed recommendations stay eligible');
$secondUsed=$date->setTime(15,0)->setTimezone($utc)->format('Y-m-d H:i:s');
$history[10][$next['key']]=$secondUsed;
foreach($items as &$item)if($item['post_id']===10&&$item['key']===$next['key'])$item['used_at']=$secondUsed;
unset($item);
$after2=cover_library_recommendations($items,$history,$date);
$next2=array_values(array_filter($after2,static fn($r)=>$r['post_id']===10&&$r['next_candidate']))[0];
$interval2=(int)$date->diff(new DateTimeImmutable($next2['recommendation_date'],$tz))->format('%a');
cover_test($interval2>=5&&$interval2<=12,'Second use uses second delay range');
$history[10]['removed-cover']=$date->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
$after3=cover_library_recommendations($items,$history,$date->modify('+1 day'));
$next3=array_values(array_filter($after3,static fn($r)=>$r['post_id']===10&&$r['next_candidate']))[0];
$interval3=(int)$date->modify('+1 day')->diff(new DateTimeImmutable($next3['recommendation_date'],$tz))->format('%a');
cover_test($interval3>=10&&$interval3<=20,'Removed historical cover still counts');
unset($history[10]['removed-cover']);
cover_test(cover_library_recommendations($items,$history,$date)===$after2,'Undo restores the previous schedule');
$stats=cover_library_stats($after);
cover_test($stats['recommended']===1&&$stats['pending']===9&&$stats['used']===1&&$stats['all']===10,'Counters stay consistent');
cover_test(count(array_filter($after,static fn($r)=>cover_library_matches($r,'recommended',20,'')))===1,'Recommended and article filters combine');
echo "Cover scheduling tests passed.\n";
