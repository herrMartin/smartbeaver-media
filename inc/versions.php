<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

function sb_webp_root(){
    $uploads=wp_upload_dir(null,false);
    if(!empty($uploads['error'])||empty($uploads['basedir']))return false;
    $base=realpath($uploads['basedir']);
    if(!$base||!is_dir($base))return false;
    $dir=$base.'/smartbeaver-media';
    // The parent also holds publicly served image versions. Never
    // require owner-only permissions there or change an existing directory.
    if(is_link($dir)||!wp_mkdir_p($dir)||!is_dir($dir)||is_link($dir))return false;
    $key=get_option('sbm_vault_key','');
    if($key===''){
        add_option('sbm_vault_key',bin2hex(random_bytes(24)),'',false);
        $key=get_option('sbm_vault_key','');
    }
    if(!is_string($key)||!preg_match('/^[a-f0-9]{48}$/D',$key))return false;
    $vault=$dir.'/private-'.$key;
    if(!sb_webp_private_dir($vault)||!wp_is_writable($vault))return false;
    // Protect both the folder name and its contents from directory listings.
    foreach([
        $dir.'/index.html'=>'<!-- SmartBeaver -->',
        $vault.'/index.html'=>'<!-- Private -->',
        $vault.'/.htaccess'=>"<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
        $vault.'/web.config'=>'<configuration><system.webServer><security><authorization><clear/><add accessType="Deny" users="*"/></authorization></security></system.webServer></configuration>'
    ] as $target=>$contents){
        if(is_link($target))return false;
        if(!is_file($target)){
            $stream=sb_exclusive_file($target);
            if(!$stream)return false;
            try{if(!sb_write_bytes($stream,$contents)||!$stream->fflush())return false;}
            finally{sb_webp_close($stream);}
        }
        if(!is_file($target)||is_link($target)||hash_file('sha256',$target)!==hash('sha256',$contents))return false;
    }
    return $vault;
}
function sb_webp_private_dir($dir){
    if(is_link($dir))return false;
    if(!is_dir($dir)&&!sb_local_files()->mkdir($dir,0700)&&!is_dir($dir))return false;
    if(is_link($dir)||!is_dir($dir))return false;
    if(PHP_OS_FAMILY!=='Windows'){
        clearstatcache(true,$dir);
        $mode=fileperms($dir);
        if($mode===false||($mode&0077)!==0)return false;
    }
    return true;
}
function sb_webp_check_paths($paths,$id){
    // LIKE also matches substrings and unrelated months. Verify actual paths,
    // including references to targets that have not yet been created.
    $key=static fn($path)=>strtolower(wp_normalize_path(realpath($path)?:$path));
    $wanted=array_fill_keys(array_map($key,$paths),true);
    foreach(array_chunk(array_unique(array_map('wp_basename',$paths)),32) as $names){
        $cursor=0;
        do{
            $hits=sb_storage()->mediaOwners($names,$id,$cursor);
            if(!$hits)break;
            update_meta_cache('post',$hits);
            foreach($hits as $other){
                $cursor=(int)$other;
                $record=sb_media_record($cursor);
                foreach($record['files'] as $path=>$kind){
                    if(isset($wanted[$key($path)]))throw new \RuntimeException('shared');
                }
                if($record['unknownPaths']||!sb_webp_unique_meta($cursor))throw new \RuntimeException('ambiguous');
            }
        }while(count($hits)===100);
    }
}
function sb_webp_unique_meta($id){
    foreach(['_wp_attached_file','_wp_attachment_metadata','_wp_attachment_backup_sizes'] as $field){
        if(count(get_post_meta($id,$field,false))>1)return false;
    }
    return true;
}
function sb_media_base(): string {
    $uploads=wp_get_upload_dir();
    if(!empty($uploads['error'])||empty($uploads['basedir']))throw new \RuntimeException('write');
    $dir=untrailingslashit(wp_normalize_path($uploads['basedir']));
    foreach(['smartbeaver-media','media'] as $name){
        $dir.='/'.$name;
        if(is_link($dir)||(!is_dir($dir)&&!wp_mkdir_p($dir))||is_link($dir))throw new \RuntimeException('write');
    }
    return $dir;
}
function sb_media_new_dir($id): array {
    $name=absint($id).'-'.bin2hex(random_bytes(12));
    $dir=sb_media_base().'/'.$name;
    if(file_exists($dir)||is_link($dir)||!wp_mkdir_p($dir)||is_link($dir))throw new \RuntimeException('write');
    return [$dir,'smartbeaver-media/media/'.$name.'/'];
}
function sb_media_family($meta,$history): array {
    $files=[wp_basename($meta['file'])];
    if(!empty($meta['original_image']))$files[]=$meta['original_image'];
    foreach([$meta['sizes']??[],$history?:[]] as $set){
        if(!is_array($set))throw new \RuntimeException('metadata');
        foreach($set as $entry)$files[]=$entry['file']??'';
    }
    foreach($files as $name){
        if(!sb_media_filename($name)||!preg_match('/\.(?:jpe?g|png|gif|webp|avif)$/iD',$name))throw new \RuntimeException('metadata');
    }
    return array_unique($files);
}
function sb_media_lock($id): string {
    return sb_media_base().'/sbm-'.absint($id).'.lock';
}


// Publish a fully staged attachment family. A null destination protects a retained WP edit backup.
function sb_media_commit($id,$mime,$output,$relative,$meta,$history,$next,$oldSizes,$pending,$renames,$missing,$map,$batch,&$created,&$keepFiles){
    [$directory,$prefix]=sb_media_new_dir($id);
    $prior=dirname(get_attached_file($id,true));
    $targets=[];
    foreach($pending as $path=>$source){
        $name=wp_basename($path);
        if(!sb_media_filename($name)||!preg_match('/\.(?:jpe?g|png|webp|avif)$/iD',$name))throw new \RuntimeException('metadata');
        $targets[$directory.'/'.$name]=$source;
    }
    // A native crop history and any unconverted sizes must stay usable
    // relative to the new attachment. Do not hard-link editable originals.
    foreach(sb_media_family($next,$oldSizes) as $name){
        $target=$directory.'/'.$name;
        if(isset($targets[$target]))continue;
        $source=sb_local_path($prior.'/'.$name);
        if(!$source)throw new \RuntimeException('changed');
        $targets[$target]=$source;
    }
    $pending=$targets;
    $next['file']=$prefix.wp_basename($next['file']);
    foreach($pending as $target=>$tmp){

        $out=sb_exclusive_file($target);
        if(!$out)throw new \RuntimeException(file_exists($target)?'conflict':'write');
        $created[]=$target;
        try{if(!readfile_to_stream_sb($tmp,$out))throw new \RuntimeException('write');}finally{sb_webp_close($out);}
        if(hash_file('sha256',$tmp)!==hash_file('sha256',$target))throw new \RuntimeException('write');
    }
    foreach($renames as $path=>[$target,$before])if(!$before||hash_file('sha256',$path)!==$before)throw new \RuntimeException('changed');
    clearstatcache();
    foreach($missing as $path=>$dims)if(file_exists($path)||is_link($path))throw new \RuntimeException('changed');
    clean_post_cache($id);
    $old=['path'=>$relative,'meta'=>$meta,'history'=>$history,'mime'=>$mime];
    $expected=['path'=>$next['file'],'meta'=>$next,'history'=>$oldSizes,'mime'=>$output];
    if(!sb_webp_unique_meta($id)||sb_restore_state($id)!==$old)throw new \RuntimeException('changed');
    sb_webp_check_paths(array_merge(array_keys($pending),array_keys($renames),array_keys($missing)),$id);
    // Prepare the old links before committing changes to the attachment.
    $urls=get_option('sbm_webp_urls',[]);
    if(!is_array($urls))throw new \RuntimeException('links');
    $oldUrls=$urls;
    $folder=dirname($relative)==='.'?'':dirname($relative).'/';
    foreach($map as $name=>$item)$urls[$folder.$name]=$prefix.$item['file'];
    // Core unslashes the new value only. The previous value is compared
    // as stored, including quotes in filenames, captions and EXIF fields.
    if(!update_post_meta($id,'_wp_attached_file',wp_slash($next['file']),$relative))throw new \RuntimeException('changed');
    $mimeChanged=false;$recorded=false;
    try{
        if(!update_post_meta($id,'_wp_attachment_metadata',wp_slash($next),$meta))throw new \RuntimeException('metadata');
        if($history!==$oldSizes&&!update_post_meta($id,'_wp_attachment_backup_sizes',wp_slash($oldSizes),$history))throw new \RuntimeException('history');
        if($mime!==$output&&!sb_change_media_mime($id,$mime,$output))throw new \RuntimeException('mime');
        $mimeChanged=$mime!==$output;
        if(!$mimeChanged)clean_post_cache($id);
        if(sb_restore_state($id)!==$expected||!sb_media_complete($id))throw new \RuntimeException('metadata');
        if($batch!==''){
            sbm_record_version($batch,$id,$old,$expected,$renames,$created,$map,$oldUrls);
            $recorded=true;
        }
        if(!update_option('sbm_webp_urls',$urls,false)&&get_option('sbm_webp_urls',[])!==$urls)throw new \RuntimeException('links');
        $keepFiles=true;
    }catch(\Throwable $e){
        // Preserve both file sets until all restored references have been verified.
        if($recorded)delete_option(sb_care_key($batch));
        $keepFiles=true;
        if($mimeChanged&&!sb_change_media_mime($id,$output,$mime)){
            clean_post_cache($id);
            throw $e;
        }
        update_post_meta($id,'_wp_attached_file',wp_slash($relative),$next['file']);
        update_post_meta($id,'_wp_attachment_metadata',wp_slash($meta),$next);
        if($oldSizes!==$history){
            if($history==='')delete_post_meta($id,'_wp_attachment_backup_sizes',$oldSizes);
            else update_post_meta($id,'_wp_attachment_backup_sizes',wp_slash($history),$oldSizes);
        }
        clean_post_cache($id);
        if(get_post_meta($id,'_wp_attached_file',true)===$relative
            &&wp_get_attachment_metadata($id,true)===$meta
            &&get_post_meta($id,'_wp_attachment_backup_sizes',true)===$history)$keepFiles=false;
        throw $e;
    }
    clean_post_cache($id);
    // Previous public URLs and original bytes remain valid.
    return ['left'=>0,'leftBytes'=>0,'retained'=>true];
}
function sb_change_media_mime($id,$expected,$next){
    return sb_storage()->updateMime($id,$expected,$next);
}
function sb_restore_state($id){
    return ['path'=>get_post_meta($id,'_wp_attached_file',true),'meta'=>wp_get_attachment_metadata($id,true),
        'history'=>get_post_meta($id,'_wp_attachment_backup_sizes',true),'mime'=>get_post_mime_type($id)];
}
function sb_restore_referenced($file,$id){
    return sb_storage()->referencesFile($file,$id);
}
