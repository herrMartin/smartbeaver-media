<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

const SBM_HEIGHTS=[1080,1440,1920,2880];
const SBM_QUALITIES=[75,80,85,90,92];

function sbm_upload_page(){
    sb_care_permission();
    require_once __DIR__.'/encode.php';
    $t=static fn($de,$en)=>esc_html(sb_i($de,$en));
    $imagick=sb_imagick_webp();
    require __DIR__.'/uploader.php';
}

function sbm_staging(){
    $root=sb_webp_root();
    sb_care_guard($root&&sb_webp_private_dir($root.'/encode'),'write');
    return $root.'/encode';
}

function sbm_upload_option($key,$allowed,$fallback){
    $value=filter_var(sb_post_text($_POST,$key,(string)$fallback),FILTER_VALIDATE_INT);
    sb_care_guard(in_array($value,$allowed,true),'invalid');
    return $value;
}

// Only this explicit importer may convert a newly uploaded source. WordPress
// validates the HTTP upload and moves it into a fresh per-file directory first.
function sbm_convert_upload($upload,&$state,$height,$quality,$effort){
    $file=$upload['file'];
    $state['input_bytes']=wp_filesize($file);
    if(!in_array($upload['type'],['image/jpeg','image/png'],true))return $upload;
    $tmp='';
    $target='';
    $created=false;
    try{
        $info=sb_care_picture($file);
        sb_care_guard($info&&$info['mime']===$upload['type'],'format');
        $sourceHash=hash_file('sha256',$file);
        sb_care_guard($sourceHash,'read');
        $encoded=sb_webp_encode($file,$quality,$height,$upload['type'],$effort);
        $tmp=$encoded['path'];
        $name=wp_unique_filename(dirname($file),pathinfo($file,PATHINFO_FILENAME).'.webp');
        $target=dirname($file).'/'.$name;
        $stream=sb_exclusive_file($target);
        sb_care_guard($stream,'write');
        $created=true;
        try{sb_care_guard(readfile_to_stream_sb($tmp,$stream),'write');}
        finally{sb_webp_close($stream);}
        $digest=hash_file('sha256',$target);
        sb_care_guard($digest&&hash_file('sha256',$tmp)===$digest&&filesize($target)===$encoded['filesize'],'write');
        sb_photo_checked($target,'image/webp',$encoded['width'],$encoded['height']);
        $state+=['source'=>$file,'sourceHash'=>$sourceHash,'target'=>$target,'digest'=>$digest,'width'=>$encoded['width'],'height'=>$encoded['height']];
        $state['color']=$encoded['color'];
        $state['status']='webp';
        return ['file'=>$target,'url'=>substr($upload['url'],0,strrpos($upload['url'],'/')+1).rawurlencode($name),'type'=>'image/webp'];
    }catch(\Throwable $error){
        if($created)wp_delete_file_from_directory($target,dirname($file));
        $state['status']='fallback';
        $code=$error->getMessage();
        $state['color']=in_array($code,['color_profile','animated','memory','rotation','editor','alpha'],true)?$code:'unavailable';
        return $upload;
    }finally{
        if($tmp&&is_file($tmp))wp_delete_file($tmp);
    }
}

function sbm_import_file($height,$quality,$effort){
    sb_care_permission();
    require_once __DIR__.'/encode.php';
    require_once ABSPATH.'wp-admin/includes/file.php';
    require_once ABSPATH.'wp-admin/includes/media.php';
    require_once ABSPATH.'wp-admin/includes/image.php';
    $mimes=array_intersect(get_allowed_mime_types(),['image/jpeg','image/png','image/webp','image/gif','image/avif']);
    if(!$mimes)return new \WP_Error('sbm_image_type');
    $state=['input_bytes'=>0,'status'=>'original','color'=>''];
    $folder='/smartbeaver-media/imports/'.bin2hex(random_bytes(12));
    $destination=static function($uploads)use($folder){
        if(!empty($uploads['error']))return $uploads;
        $base=untrailingslashit($uploads['basedir']);
        foreach(['/smartbeaver-media','/smartbeaver-media/imports',$folder] as $dir){
            if(is_link($base.$dir)){
                $uploads['error']=sb_i('Upload-Verzeichnis nicht verfügbar.','Upload directory unavailable.');
                return $uploads;
            }
        }
        $uploads['subdir']=$folder;
        $uploads['path']=$base.$folder;
        $uploads['url']=untrailingslashit($uploads['baseurl']).$folder;
        return $uploads;
    };
    $prepare=static function($upload,$context)use(&$state,$folder,$height,$quality,$effort){
        if($context!=='upload'||empty($upload['file'])||!empty($upload['error']))return $upload;
        $file=$upload['file'];
        if(!sb_local_path($file)||!str_ends_with(wp_normalize_path(dirname($file)),$folder))return $upload;
        return sbm_convert_upload($upload,$state,$height,$quality,$effort);
    };
    $threshold=static function($default)use(&$state){
        return $state['status']==='original'?$default:false;
    };
    $claim=static function($id)use(&$state){
        if($state['status']!=='original')sb_optimizer_hold($id);
    };
    $sizes=static function($sizes)use(&$state){
        // Core/GD derivatives can discard a retained profile. Avoid untagged
        // copies when color conversion was unavailable or the source is unsafe.
        return $state['color']==='preserved'||$state['status']==='fallback'?[]:$sizes;
    };
    add_filter('upload_dir',$destination);
    add_filter('wp_handle_upload',$prepare,20,2);
    add_filter('big_image_size_threshold',$threshold,99);
    add_filter('intermediate_image_sizes_advanced',$sizes,PHP_INT_MAX);
    add_action('add_attachment',$claim,1);
    try{
        $id=media_handle_upload('image',0,[],['test_form'=>false,'mimes'=>$mimes]);
    }finally{
        remove_filter('upload_dir',$destination);
        remove_filter('wp_handle_upload',$prepare,20);
        remove_filter('big_image_size_threshold',$threshold,99);
        remove_filter('intermediate_image_sizes_advanced',$sizes,PHP_INT_MAX);
        remove_action('add_attachment',$claim,1);
    }
    if(is_wp_error($id)||!$id)return new \WP_Error('sbm_upload_failed');
    $file=get_attached_file($id,true);
    $meta=wp_get_attachment_metadata($id,true);
    $kept=false;
    if(isset($state['source'])){
        $source=$state['source'];
        $kept=true;
        // Never touch any pre-existing attachment or the file on the user's device.
        if($file&&sb_local_path($file)&&realpath($file)===realpath($state['target'])
            &&get_post_mime_type($id)==='image/webp'&&($meta['width']??null)===$state['width']
            &&($meta['height']??null)===$state['height']&&sb_media_complete($id)
            &&hash_file('sha256',$file)===$state['digest']&&sb_local_path($source)
            &&hash_file('sha256',$source)===$state['sourceHash']){
            $kept=!wp_delete_file_from_directory($source,dirname($file))||file_exists($source);
        }
    }
    return ['id'=>(int)$id,'status'=>$state['status'],'color'=>$state['color'],'kept'=>$kept,
        'type'=>get_post_mime_type($id),'width'=>(int)($meta['width']??0),'height'=>(int)($meta['height']??0),
        'input_bytes'=>$state['input_bytes'],'output_bytes'=>$file?(int)wp_filesize($file):0,
        'thumb'=>esc_url_raw(wp_get_attachment_image_url($id,'thumbnail')?:'',['https','http'])];
}

add_action('wp_ajax_sbm_upload',static function(){
    if(!current_user_can('manage_options')||!current_user_can('upload_files'))wp_send_json_error('protected',403);
    check_ajax_referer('sbm_upload','nonce');
    $file=$_FILES['image']??null;
    if(!is_array($file)||!is_string($file['name']??null)||!is_string($file['tmp_name']??null)||!isset($file['error'])||$file['error']!==UPLOAD_ERR_OK)wp_send_json_error('file',400);
    try{
        $result=sbm_import_file(sbm_upload_option('height',SBM_HEIGHTS,2880),sbm_upload_option('quality',SBM_QUALITIES,80),sbm_upload_option('effort',[0,3,6],3));
    }catch(\Throwable $error){wp_send_json_error($error->getMessage()==='invalid'?'invalid':'failed',400);}
    if(is_wp_error($result))wp_send_json_error('failed',400);
    wp_send_json_success($result);
});
