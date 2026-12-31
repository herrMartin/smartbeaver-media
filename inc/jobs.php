<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;
require_once __DIR__.'/feedback.php';
require_once __DIR__.'/budget.php';

const TASKS=['storage','duplicates','unused','links','repair','webp','avif'];

function sbm_state(){
    return get_option('sbm_job_'.get_current_user_id(),['stage'=>'idle']);
}
function sbm_active($job){
    return in_array($job['stage']??'',['scan','apply'],true);
}
function sbm_available(){
    sb_care_guard(!sb_cleanup_active(get_option('sbm_cleanup_job_'.get_current_user_id(),[])),'busy');
}
function sbm_page_key($run,$number){
    return 'sbm_report_'.get_current_user_id().'_'.$run.'_'.$number;
}
function sbm_read($run,$number){
    $rows=get_transient(sbm_page_key($run,$number));
    sb_care_guard(is_array($rows),'expired');
    return $rows;
}
function sbm_rows($run,$number){
    sb_care_permission();
    $state=sbm_state();
    sb_care_guard(isset($state['run'])&&$run===$state['run']&&$number>=0&&$number<$state['pages'],'expired');
    $rows=sbm_read($run,$number);
    foreach($rows as &$row)unset($row['ticket']);
    return $rows;
}
function sbm_save($job){
    $key='sbm_job_'.get_current_user_id();
    return sbm_checkpoint($key,$job,'sbm_worker');
}
function sbm_findings($task,$id,$rules){
    $plans=[];
    $info=$task==='links'?sb_care_refs($id,$plans):sb_care_media($id,$plans,$rules);
    if(empty($info['links'])&&empty($info['actions'])&&empty($info['findings']))return null;
    $kind=array_key_first($info['actions'])??'';
    $row=['id'=>$id,'name'=>$info['name'],'kind'=>$kind,'findings'=>$info['findings'],
        'ticket'=>$info['actions'][$kind]??''];
    if($task==='links')$row['links']=$info['links'];
    if(isset($info['sizeRepair']))$row['sizes']=array_merge($info['sizeRepair']['linked'],$info['sizeRepair']['created']);
    return $row;
}
function sbm_inspect($task,$id,$rules,&$references){
    sb_care_permission($id);
    if($task==='links'||$task==='repair')return sbm_findings($task,$id,$rules);
    $record=sb_media_record($id);
    $row=['id'=>$id,'name'=>wp_basename((string)$record['main'])?:'#'.$id,'kind'=>''];
    if($task==='storage'){
        $row['files']=[];
        foreach($record['files'] as $path=>$kind){
            $file=sb_local_path($path);
            if(!$file)continue;
            $row['files'][]=['key'=>hash('sha256',$file),'bytes'=>(int)filesize($file),'type'=>$kind,
                'sizes'=>$record['aliases'][wp_basename($file)]??[]];
        }
        return $row;
    }
    $file=sb_care_local(get_post_meta($id,'_wp_attached_file',true));
    $pic=sb_care_picture($file);
    if(!$pic)return null;
    $row['bytes']=(int)filesize($file);
    if(in_array($task,['duplicates','unused'],true)){
        $preview=wp_get_attachment_image_src($id,'thumbnail');
        if($preview&&($preview[3]||$row['bytes']<=1048576))$row['thumb']=esc_url_raw($preview[0],['http','https']);
    }
    if($task==='duplicates'){
        $hash=hash_file('sha256',$file);
        sb_care_guard($hash,'read');
        return $row+['hash'=>$hash,'visual'=>sb_care_visual($file,$pic)];
    }
    if($task==='unused'){
        if(!empty($record['issues'])||wp_get_post_parent_id($id)||sb_storage()->hasUsage($id,$id,true,false))return null;
        foreach($record['files'] as $path=>$kind)$references[]=[$id,wp_basename($path)];
        return $row;
    }
    if(!in_array($pic['mime'],['image/jpeg','image/png'],true)||$pic['mime']!==get_post_mime_type($id)
        ||!in_array($task,sb_photo_formats($pic['mime']),true)||!sb_media_complete($id)||!current_user_can('delete_post',$id))return null;
    $stamp=sb_photo_stamp($id);
    if(!$stamp)return null;
    $row['kind']=$task;
    return $row+['ticket'=>$stamp,'type'=>substr($pic['mime'],6),'width'=>$pic[0],'height'=>$pic[1]];
}

// Bound each request by elapsed time and number of records. A cursor and a
// fixed upper ID prevent a new upload from moving the page boundaries.
function sbm_scan(&$job,$budget){
    $task=$job['task'];
    $storage=sb_storage();
    $limit=$budget->limit;
    $ids=$task==='links'?$storage->scanPosts($job['cursor'],$job['end'],$limit):$storage->cleanupImages($job['cursor'],$job['end'],$limit);
    $rows=$refs=[];
    $rules=$task==='repair'?sb_storage_rules():null;
    foreach(sbm_budget_posts($ids,$budget,$task==='links') as $id){
        try{
            $row=sbm_inspect($task,$id,$rules,$refs);
            if($row)$rows[$id]=$row;
        }catch(\Throwable $error){
            sbm_skip($job,$error);
        }
        $job['cursor']=$id;
        $job['checked']++;
        if(count($refs)>=$budget->refs)break;
    }
    if($refs)foreach(sb_storage()->cleanupLinks($refs) as $index=>$unused)unset($rows[$refs[$index][0]]);
    if($rows){
        $key=sbm_page_key($job['run'],$job['pages']);
        $list=array_values($rows);
        sb_care_guard(set_transient($key,$list,2*DAY_IN_SECONDS)||get_transient($key)===$list,'write');
        $job['pages']++;
        $job['found']+=count($rows);
        foreach($rows as $row)if($row['kind']!=='')$job['available']++;
    }
    if(!$ids||$job['cursor']===$job['end']||($job['cursor']===end($ids)&&count($ids)<$limit))$job['stage']='ready';
}

function sbm_apply(&$job,$budget){
    $task=$job['task'];
    while($job['index']<$job['pages']){
        if(!sbm_budget_room($budget))return;
        $list=sbm_read($job['run'],$job['index']);
        for($n=count($list);$job['offset']<$n;){
            if(!sbm_budget_take($budget))return;
            $row=$list[$job['offset']++];
            $id=$row['id'];
            if($row['kind']!==''&&($job['selection']==='all'||isset($job['selection'][$id]))){
                $job['checked']++;
                try{
                    if($task==='webp'||$task==='avif'){
                        sb_care_guard($row['kind']===$task);
                        $edit=['format'=>$task,'crop'=>null,'stamp'=>$row['ticket'],'resumed'=>null];
                        $result=sb_photo_replace($id,$job['quality'],$edit);
                        $job['before']+=$result['before'];
                        $job['after']+=$result['after'];
                    }else sb_care_apply($id,$row['kind'],$row['ticket']);
                    $job['ok']++;
                }catch(\Throwable $error){
                    sbm_skip($job,$error);
                    if(count($job['failed'])<12)$job['failed'][]=$row['name'];
                }
            }
        }
        $job['index']++;
        $job['offset']=0;
    }
    $job['stage']='done';
    if($job['ok'])sb_clear_cache();
}

function sbm_public($job){
    unset($job['selection']);
    return sbm_feedback($job,false);
}
function sbm_engine($mode,$data=[]){
    sb_care_permission();
    if($mode==='status')return sbm_public(sbm_state());
    return sbm_public(sb_care_locked(static function()use($mode,$data){
        $job=sbm_state();
        if(in_array($mode,TASKS,true)){
            sbm_available();
            sb_care_guard(!sbm_active($job),'busy');
            [$total,$end]=$mode==='links'?sb_storage()->postStats():sb_storage()->cleanupStats();
            $next=['task'=>$mode,'stage'=>'scan','run'=>wp_generate_password(20,false),'end'=>$end,'total'=>$total,
                'cursor'=>0,'checked'=>0,'skipped'=>0,'ok'=>0,'found'=>0,'available'=>0,'pages'=>0,'paused'=>false,'started'=>time()];
            $next=sbm_save($next);
            // Report transients expire by themselves after two days. Avoid
            // thousands of synchronous deletes while holding the lease.
            for($i=0;$i<min(8,$job['pages']??0);$i++)delete_transient(sbm_page_key($job['run'],$i));
            return $next;
        }
        sb_care_guard(isset($job['run'])&&($data['run']??'')===$job['run'],'expired');
        if($mode==='tick'){
            if(!sbm_active($job)||$job['paused'])return $job;
            return sbm_step(false,$job,static function(&$job){
                $budget=sbm_budget($job);
                if($job['stage']==='scan')sbm_scan($job,$budget);
                else sbm_apply($job,$budget);
                $job['batch']=$budget->items;
            });
        }elseif(in_array($mode,['pause','resume','stop'],true)){
            sb_care_guard(sbm_active($job));
            $job=sbm_with_incident($job,false);
            if($mode==='resume')sbm_budget_resume($job);
            sbm_event($job,$mode);
            $job['paused']=$mode==='pause';
            if($mode==='stop')$job['stage']='stopped';
        }elseif($mode==='apply'){
            sbm_available();
            sb_care_guard($job['stage']==='ready'&&$job['available']&&($data['confirm']??'')===$job['task'],'invalid');
            $ids=$data['ids']??[];
            $quality=$data['quality']??82;
            sb_care_guard(is_int($quality)&&$quality>=1&&$quality<=100,'invalid');
            if($ids!=='all'){
                sb_care_guard(is_array($ids)&&count($ids)>0&&count($ids)<=$job['available'],'invalid');
                foreach($ids as $id)sb_care_guard(is_int($id)&&$id>0,'invalid');
            }
            $job['selection']=$ids==='all'?'all':array_fill_keys($ids,true);
            $job['quality']=$quality;
            unset($job['skip_reasons'],$job['step_ms'],$job['step_items'],$job['batch']);
            $job['stage']='apply';
            $job['total']=$ids==='all'?$job['available']:count($job['selection']);
            $job['index']=$job['offset']=$job['ok']=$job['checked']=$job['skipped']=$job['before']=$job['after']=0;
            $job['failed']=[];
        }else throw new \RuntimeException('invalid');
        if(!sbm_active($job))unset($job['selection']);
        return sbm_save($job);
    }));
}

add_action('sbm_worker',static function($user,$run){
    $previous=get_current_user_id();
    try{
        wp_set_current_user((int)$user);
        sbm_engine('tick',['run'=>$run]);
    }catch(\Throwable $error){
        sbm_worker_problem(false,$user,$run,$error);
    }finally{wp_set_current_user($previous);}
},10,2);

function sbm_dispatch($mode,$data){
    sb_care_permission();
    if($mode==='rows'){
        $run=$data['run']??'';
        $page=(int)($data['page']??0);
        $span=min(4,max(1,(int)($data['span']??1)));
        $rows=sbm_rows($run,$page);
        $end=min($page+$span,sbm_state()['pages']);
        for($i=$page+1;$i<$end;$i++)array_push($rows,...sbm_rows($run,$i));
        return $rows;
    }
    if($mode==='history')return sb_care_history(max(0,(int)($data['offset']??0)));
    if($mode==='sizes'||$mode==='undo'){
        return sb_care_locked(static function()use($mode,$data){
            sbm_available();
            sb_care_guard(!sbm_active(sbm_state()),'busy');
            if($mode==='sizes')return sbm_save_sizes($data);
            sb_care_guard(($data['confirm']??'')==='undo'&&is_string($data['key']??null),'invalid');
            return sbm_undo($data['key']);
        });
    }
    return sbm_engine($mode,$data);
}
add_action('wp_ajax_sbm_job',static function(){
    check_ajax_referer('sbm_job','nonce');
    try{
        $data=json_decode(sb_post_text($_POST,'data','{}'),true,12);
        sb_care_guard(is_array($data),'invalid');
        wp_send_json_success(sbm_dispatch(sb_post_text($_POST,'mode'),$data));
    }catch(\Throwable $error){
        $reason=$error->getMessage();
        wp_send_json_error(in_array($reason,['protected','busy','invalid','read','write','expired','changed'],true)?$reason:'error',409);
    }
});
