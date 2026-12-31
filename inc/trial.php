<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

// Read the current user's saved scan, never a path or attachment ID supplied
// by the browser. Closed-over lease prevents a simultaneous apply or rescan.
function sbm_trial($data){
    sb_care_permission();
    return sb_care_locked(static function()use($data){
        $job=get_option('sbm_cleanup_job_'.get_current_user_id(),[]);
        sb_care_guard(is_array($job)&&!empty($job['run'])&&($data['run']??null)===$job['run']
            &&$job['source']==='scan'&&!sbm_active(sbm_state()),'changed');
        $paused=$job['stage']==='apply'&&!empty($job['paused'])&&in_array($job['mode'],['delete','quarantine'],true);
        sb_care_guard($paused||$job['stage']==='ready','changed');
        $keys=$paused?array_keys($job['selection']):($data['keys']??null);
        sb_care_guard(is_array($keys)&&$keys&&count($keys)<=count($job['groups']),'invalid');
        $selected=[];$count=0;$bytes=0;$indices=[];
        $first=$paused?(int)$job['index']:0;
        foreach($keys as $key){
            sb_care_guard(is_string($key)&&isset($job['groups'][$key])&&!isset($selected[$key]),'invalid');
            $selected[$key]=true;
            $group=$job['groups'][$key];
            $count+=$group['count'];$bytes+=$group['bytes'];
            foreach(['first_page','last_page'] as $mark)if(isset($group[$mark])&&$group[$mark]>=$first)$indices[$group[$mark]]=true;
        }
        if($paused){$count-=$job['checked'];$bytes-=$job['bytes'];}
        sb_care_guard($count>0&&$bytes>=0&&$first<$job['pages'],'changed');
        $budget=sbm_budget($job);
        $budget->limit=min(5,$budget->limit);
        $rules=sb_storage_rules();sb_care_guard($rules[3],'invalid');
        $prefix=sb_cleanup_prefix($job);
        $last=$job['pages']-1;
        $indices=[$first=>true]+$indices;
        // Bound option reads even for a sparse pre-upgrade scan.
        for($i=0;$i<=11;$i++)$indices[$first+(int)round(($last-$first)*$i/11)]=true;
        $seen=$passed=$testedBytes=$passedBytes=0;$issues=[];
        $start=microtime(true);
        foreach(array_slice(array_keys($indices),0,16) as $page){
            if($page<$first||$page>$last||!sbm_budget_room($budget))break;
            $rows=get_option($prefix.$page);
            sb_care_guard(is_array($rows),'read');
            if($paused&&$page===$first)$rows=array_slice($rows,$job['offset'],null,true);
            foreach($rows as $id=>$row){
                $subset=array_intersect_key($row,$selected);
                if(!$subset)continue;
                if(!sbm_budget_take($budget))break 2;
                $n=count($subset);$seen+=$n;$weight=array_sum(array_column($subset,'bytes'));$testedBytes+=$weight;
                try{
                    // Same validation and hashes as a real apply. No commit,
                    // deletion, image metadata update, cron tick or job save.
                    sb_cleanup_plan((int)$id,$subset,$rules);
                    $passed+=$n;$passedBytes+=$weight;
                }catch(\Throwable $error){
                    $reason=sbm_reason($error);
                    $issues[$reason]=($issues[$reason]??0)+$n;
                    if(!in_array($reason,['protected','changed'],true))break 2;
                }
                if($seen>=min(12,$budget->refs))break 2;
            }
        }
        $ms=(int)round(1000*(microtime(true)-$start));
        return ['count'=>$count,'bytes'=>max(0,$bytes-$testedBytes+$passedBytes),'checked'=>$seen,'passed'=>$passed,
            'issues'=>$issues,'elapsed'=>$ms,'slow'=>$ms>=1500,'images'=>$budget->items];
    });
}
