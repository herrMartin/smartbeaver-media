<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

// Store codes, never exception text, URLs, filenames, nonces or user names.
function sbm_reason(\Throwable $error){
    $reason=$error->getMessage();
    return in_array($reason,['read','write','expired','protected','busy','changed','invalid','memory','timeout','conflict','backup','ambiguous'],true)?$reason:'error';
}
function sbm_event(&$job,$action,$reason='manual'){
    $job['events'][]=['action'=>$action,'reason'=>$reason,'at'=>time(),'checked'=>(int)$job['checked'],
        'total'=>(int)$job['total'],'source'=>$reason==='manual'?'control':(wp_doing_cron()?'cron':'request')];
    $job['events']=array_slice($job['events'],-8);
}
function sbm_skip(&$job,\Throwable $error,$count=1){
    $code=sbm_reason($error);
    $job['skipped']+=$count;
    $job['skip_reasons'][$code]=($job['skip_reasons'][$code]??0)+$count;
}
function sbm_feedback_key($cleanup,$user){
    return ($cleanup?'sbm_cleanup_signal_':'sbm_job_signal_').(int)$user;
}
// A failed save or a terminated PHP request cannot be reported reliably in
// the job itself. Bind a small separate marker to the exact saved revision.
// A newer checkpoint makes any late error from an older request irrelevant.
function sbm_incident($cleanup,$user,$job,$reason){
    if(empty($job['run'])||!sbm_active($job)||!empty($job['paused']))return;
    $signal=['run'=>$job['run'],'revision'=>$job['revision']??0,'at'=>time(),
        'source'=>wp_doing_cron()?'cron':'request','reason'=>$reason];
    try{update_option(sbm_feedback_key($cleanup,$user),$signal,false);}catch(\Throwable $ignored){}
}
function sbm_current_incident($cleanup,$job){
    if(!sbm_active($job)||!empty($job['paused']))return null;
    $signal=get_option(sbm_feedback_key($cleanup,get_current_user_id()));
    if(!is_array($signal)||($signal['run']??null)!==$job['run']||($signal['revision']??null)!==($job['revision']??0))return null;
    if(isset($signal['lease'])){
        $lease=get_option('sbm_care_lease');
        // A concurrent status request can observe a write in progress.
        if($lease&&hash_equals($signal['lease'],hash('sha256',$lease))&&
            (int)$lease>=time()-max(300,(int)ini_get('max_execution_time')+60))return null;
    }
    return $signal;
}
// Hard process kills bypass PHP shutdown handlers. Before each batch,
// require a durable marker. The next committed revision supersedes it.
function sbm_begin_step($cleanup,$job){
    $lease=get_option('sbm_care_lease');
    sb_care_guard(is_string($lease)&&$lease!=='','busy');
    $key=sbm_feedback_key($cleanup,get_current_user_id());
    $mark=['run'=>$job['run'],'revision'=>$job['revision']??0,'at'=>time(),
        'lease'=>hash('sha256',$lease),'source'=>wp_doing_cron()?'cron':'request','reason'=>'interrupted'];
    sb_care_guard(update_option($key,$mark,false)||get_option($key)===$mark,'write');
}
function sbm_watch_step($cleanup,$job){
    $job=array_intersect_key($job,array_flip(['stage','run','revision','paused']));
    $marker=(object)['active'=>true,'reserve'=>str_repeat(' ',131072)];
    $user=get_current_user_id();
    register_shutdown_function(static function()use($marker,$cleanup,$user,$job){
        if(!$marker->active)return;
        $marker->reserve=null;
        $error=error_get_last();
        if(!$error||!in_array($error['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR,E_USER_ERROR,E_RECOVERABLE_ERROR],true))return;
        $code=str_contains($error['message'],'Allowed memory size')?'memory':(str_contains($error['message'],'Maximum execution time')?'timeout':'error');
        sbm_incident($cleanup,$user,$job,$code);
    });
    return $marker;
}
// Called inside the same lease as the cursor update. An interrupted batch
// must not silently look "running" or be retried on its own.
function sbm_step($cleanup,$job,callable $work){
    $started=microtime(true);
    $previous=$job;
    $watch=sbm_watch_step($cleanup,$previous);
    try{
        $incident=sbm_current_incident($cleanup,$job);
        if($incident)return $job;
        sbm_begin_step($cleanup,$job);
        try{
            $work($job);
        }catch(\Throwable $error){
            $reason=sbm_reason($error);
            if($previous['stage']==='scan')$job=$previous;
            $expired=$reason==='expired';
            $job['paused']=!$expired;
            if($expired){$job['stage']='stopped';unset($job['selection']);}
            elseif(!sbm_active($job))$job['stage']=$previous['stage'];
            sbm_event($job,$expired?'stop':'pause',$reason);
        }
        $job['step_ms']=(int)round(1000*(microtime(true)-$started));
        $job['step_items']=max(0,$job['checked']-$previous['checked']);
        if(!$cleanup&&!sbm_active($job))unset($job['selection']);
        return $cleanup?sb_cleanup_save('sbm_cleanup_job_'.get_current_user_id(),$job):sbm_save($job);
    }catch(\Throwable $e){
        sbm_incident($cleanup,get_current_user_id(),$previous,sbm_reason($e));
        throw $e;
    }finally{
        $watch->active=false;$watch->reserve=null;
    }
}
function sbm_checkpoint($key,$job,$hook){
    $job['updated']=time();
    $job['revision']=1+($job['revision']??0);
    if(!update_option($key,$job,false))sb_care_guard(get_option($key)===$job,'write');
    $args=[get_current_user_id(),$job['run']];
    if(sbm_active($job)&&!$job['paused']){
        if(!wp_next_scheduled($hook,$args))wp_schedule_single_event(time()+30,$hook,$args);
    }else wp_clear_scheduled_hook($hook,$args);
    return $job;
}
function sbm_with_incident($job,$cleanup){
    if(empty($job['run']))return $job;
    $signal=sbm_current_incident($cleanup,$job);
    if($signal){
        // Preserve the interruption in the job history when the user confirms an action.
        $job['paused']=true;
        sbm_event($job,'pause',$signal['reason']);
        $i=count($job['events'])-1;
        $job['events'][$i]['at']=$signal['at'];
        $job['events'][$i]['source']=$signal['source'];
    }
    return $job;
}
function sbm_feedback($job,$cleanup){
    if(empty($job['run']))return $job;
    $job=sbm_with_incident($job,$cleanup);
    unset($job['batch']);
    $events=[];
    foreach($job['events']??[] as $event){
        $event['date']=sbm_user_date($event['at']);
        $events[]=$event;
    }
    $job['events']=$events;
    $job['last_update']=isset($job['updated'])?sbm_user_date($job['updated']):'';
    if(sbm_active($job)&&empty($job['paused'])){
        $hook=$cleanup?'sbm_cleanup_worker':'sbm_worker';
        $next=wp_next_scheduled($hook,[get_current_user_id(),$job['run']]);
        $job['background']=!$next?'missing':($next<time()-120?'late':(defined('DISABLE_WP_CRON')&&DISABLE_WP_CRON?'external':'scheduled'));
        if(isset($job['updated'])&&$job['updated']<time()-180)$job['stale']=true;
    }
    return $job;
}
function sbm_worker_problem($cleanup,$user,$run,\Throwable $error){
    $hook=$cleanup?'sbm_cleanup_worker':'sbm_worker';
    $job=get_option(($cleanup?'sbm_cleanup_job_':'sbm_job_').(int)$user);
    if(!is_array($job)||($job['run']??null)!==$run||!sbm_active($job)||!empty($job['paused']))return;
    if($error->getMessage()==='busy'){
        if(!wp_next_scheduled($hook,[$user,$run]))wp_schedule_single_event(time()+60,$hook,[$user,$run]);
        return;
    }
    sbm_incident($cleanup,$user,$job,sbm_reason($error));
}
