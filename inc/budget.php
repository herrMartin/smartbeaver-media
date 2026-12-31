<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

// Keep the old ceilings. Reserve time for references, writes and releasing
// the lease, including time already used by WordPress and earlier cron jobs.
function sbm_budget($job){
    $now=microtime(true);
    $seconds=(int)ini_get('max_execution_time');
    $start=(float)($_SERVER['REQUEST_TIME_FLOAT']??$_SERVER['REQUEST_TIME']??$now);
    $deadline=$seconds>0?min($now,$start)+$seconds-min(2.0,$seconds*.25):INF;
    $memory=wp_convert_hr_to_bytes(ini_get('memory_limit'));
    if($memory<=0)$memory=PHP_INT_MAX;
    $room=$memory-memory_get_usage(true);
    $apply=$job['stage']==='apply';
    $reserve=($apply&&in_array($job['task']??'',['webp','avif','repair'],true)?16:8)*MB_IN_BYTES;
    if($room<=$reserve)throw new \RuntimeException('memory');
    if($deadline-$now<.15)throw new \RuntimeException('timeout');

    $cleanup=isset($job['source']);
    if($cleanup)$limit=$apply?60:($job['source']==='vault'?50:200);
    else $limit=$apply||$job['task']==='storage'?150:75;
    $target=$cleanup?1.5:1.4;
    if($room<24*MB_IN_BYTES||$deadline-$now<1){
        $limit=min($limit,8);$target=.35;
    }elseif($room<48*MB_IN_BYTES||$deadline-$now<3){
        $limit=min($limit,24);$target=.6;
    }elseif($room<96*MB_IN_BYTES||$deadline-$now<6){
        $limit=min($limit,64);$target=.9;
    }

    // Measure visits, not the public progress counter. A visit can skip a
    // selection, check several sizes or walk a non-quarantine journal entry.
    $last=$job['batch']??null;
    $elapsed=($job['step_ms']??0)/1000;
    $cost=0;
    if($last===0)$limit=1; // One probe after resuming a resource interruption.
    elseif($last>0){
        $cost=$elapsed/$last;
        if($elapsed>$target*1.25)$target*=.7;
        $limit=min($limit,(int)ceil($last*1.5));
        if($cost>0)$limit=min($limit,max(1,(int)floor(.9*$target/$cost)));
    }
    if($cost>$deadline-$now)throw new \RuntimeException('timeout');
    return (object)['limit'=>$limit,'items'=>0,'until'=>min($now+$target,$deadline),
        'refs'=>$target<.5?6:($target<1?12:24),
        'deadline'=>$deadline,'ceiling'=>$memory-$reserve,'cost'=>$cost];
}

// Stop only BETWEEN complete records. Commit a partial batch normally. If
// preloading already exhausted the budget, pause instead of polling forever.
function sbm_budget_room($budget){
    if($budget->items>=$budget->limit)return false;
    $now=microtime(true);
    if($budget->items){
        $cost=max($budget->cost,($now-$budget->started)/$budget->items);
        return $now+$cost<$budget->until&&memory_get_usage(true)<$budget->ceiling;
    }
    if(memory_get_usage(true)>=$budget->ceiling)throw new \RuntimeException('memory');
    if($now+max(.1,$budget->cost)>=$budget->deadline)throw new \RuntimeException('timeout');
    $budget->started=$now;
    return true;
}
function sbm_budget_take($budget){
    if(!sbm_budget_room($budget))return false;
    $budget->items++;
    return true;
}
// Builder posts can carry megabytes of metadata. Fetch only a few together
// and recheck headroom after priming, before accepting the next record.
function sbm_budget_posts($ids,$budget,$links=false){
    foreach(array_chunk($ids,$links?3:($budget->limit<75?8:$budget->limit)) as $chunk){
        if(!sbm_budget_room($budget))return;
        _prime_post_caches($chunk,false,true);
        foreach($chunk as $id){
            if(!sbm_budget_take($budget))return;
            yield $id;
        }
    }
}
function sbm_budget_resume(&$job){
    $events=$job['events']??[];
    $last=end($events);
    if(in_array($last['reason']??'',['memory','timeout'],true))$job['batch']=0;
}
