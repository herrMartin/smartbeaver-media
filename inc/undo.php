<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

// Store only this attachment's changes to the site-wide URL map.
function sbm_record_version($key,$id,$old,$next,$renames,$created,$map,$prior){
    $folder=dirname($old['path'])==='.'?'':dirname($old['path']).'/';
    $prefix=dirname($next['path']).'/';
    $files=$links=[];
    foreach($renames as $path=>[$target,$hash])$files[$folder.wp_basename($path)]=$hash;
    foreach($created as $path)$files[$prefix.wp_basename($path)]=hash_file('sha256',$path);
    foreach($map as $name=>$item){
        $from=$folder.$name;
        $links[$from]=[$prior[$from]??null,$prefix.$item['file']];
    }
    $entry=['id'=>$id,'at'=>time(),'kind'=>'version','name'=>wp_basename($old['path']),'plan'=>compact('old','next','files','links')];
    sb_care_remember($key,$entry);
}

function sbm_undo($key){
    sb_care_permission();
    $name=sb_care_key($key);
    $item=get_option($name);
    sb_care_guard(isset($item['data'],$item['proof'])&&sb_restore_proof_valid($name,$item['data'],$item['proof']));
    $entry=$item['data'];
    if($entry['kind']!=='version')return sb_care_undo($key);
    $id=$entry['id'];
    sb_photo_permission($id);
    $plan=$entry['plan'];
    $current=$plan['next'];
    $original=$plan['old'];
    $lock=sb_media_lock($id);
    $handle=sb_exclusive_file($lock);
    sb_care_guard($handle,'busy');
    try{
        clean_post_cache($id);
        sb_care_guard(sb_webp_unique_meta($id)&&sb_restore_state($id)===$current);
        foreach($plan['files'] as $rel=>$hash){
            $file=sb_care_local($rel);
            sb_care_guard($file&&$hash&&hash_file('sha256',$file)===$hash);
        }
        $urls=get_option('sbm_webp_urls',[]);
        sb_care_guard(is_array($urls));
        foreach($plan['links'] as $from=>[$was,$now]){
            sb_care_guard(($urls[$from]??null)===$now);
            if($was===null)unset($urls[$from]);
            else $urls[$from]=$was;
        }
        $changed=[];
        $mime=false;
        try{
            foreach(['path'=>'_wp_attached_file','meta'=>'_wp_attachment_metadata','history'=>'_wp_attachment_backup_sizes'] as $field=>$meta){
                if($current[$field]===$original[$field])continue;
                sb_care_guard(update_post_meta($id,$meta,wp_slash($original[$field]),$current[$field]));
                $changed[$field]=$meta;
            }
            if($current['mime']!==$original['mime']){
                sb_care_guard(sb_change_media_mime($id,$current['mime'],$original['mime']));
                $mime=true;
            }
            clean_post_cache($id);
            sb_care_guard(sb_restore_state($id)===$original&&sb_media_complete($id));
            sb_care_guard(update_option('sbm_webp_urls',$urls,false)||get_option('sbm_webp_urls',[])===$urls);
        }catch(\Throwable $error){
            if($mime)sb_change_media_mime($id,$original['mime'],$current['mime']);
            foreach($changed as $field=>$meta)update_post_meta($id,$meta,wp_slash($current[$field]),$original[$field]);
            clean_post_cache($id);
            throw $error;
        }
        // Keep both sets of public files for links in caches and third-party content.
        delete_option($name);
        sb_clear_cache();
        return true;
    }finally{
        sb_webp_close($handle);
        wp_delete_file($lock);
    }
}
