<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

// Used by REST and frontend URL filters as well as admin media operations.
function sb_media_version($path,$id=0): bool {
    return is_string($path)&&preg_match('~^smartbeaver-media/media/([1-9][0-9]*)-[a-f0-9]{24}/[^/]+$~D',$path,$matches)
        &&(!$id||(int)$matches[1]===(int)$id)&&sb_media_filename(wp_basename($path));
}

// Read the unfiltered record before asking WordPress to derive a path. Old
// imports can contain arrays, absolute URLs or metadata for a different file.
function sb_media_filename($file){
    return is_string($file)&&$file!==''&&!in_array($file,['.','..'],true)
        &&!preg_match('~[\\\\/:\x00-\x1f]~',$file)&&wp_basename($file)===$file;
}
function sb_media_record($id){
    $issues=[];$files=[];$aliases=[];$backups=[];
    $raw=get_post_meta($id,'_wp_attached_file',true);
    $main='';
    if(is_string($raw)&&$raw!==''&&!str_contains($raw,'://')&&!preg_match('~[\x00-\x1f]|(^|/)\.\.(/|$)~',wp_normalize_path($raw))){
        $main=get_attached_file($id,true);
        if(!is_string($main)||!sb_media_filename(wp_basename($main)))$main='';
    }
    if(!$main)$issues['path']=true;
    else $files[wp_normalize_path($main)]='main';
    $meta=wp_get_attachment_metadata($id,true);
    $unknownPaths=!$main||!is_array($meta);
    $image=in_array(get_post_mime_type($id),['image/jpeg','image/webp','image/avif','image/png','image/gif'],true);
    if(!is_array($meta)){
        if($image||!empty($meta))$issues['metadata']=true;
        $meta=[];
    }
    if($image){
        foreach(['width','height'] as $axis){
            if(!is_numeric($meta[$axis]??null)||(int)$meta[$axis]<1)$issues['metadata']=true;
        }
        if(!is_string($meta['file']??null)||$meta['file']===''||!$main||
            wp_normalize_path($meta['file'])!==wp_normalize_path(_wp_relative_upload_path($main)))$issues['mismatch']=true;
    }
    $unknownPaths=$unknownPaths||isset($issues['mismatch']);
    $add=static function($file,$kind)use(&$files,&$issues,&$unknownPaths,$main){
        if(!sb_media_filename($file)){$unknownPaths=$issues['metadata']=true;return false;}
        if(!$main)return false;
        $path=wp_normalize_path(dirname($main).'/'.$file);
        if(isset($files[$path])&&($files[$path]==='main'||$files[$path]==='original'))$issues['overlap']=true;
        $files[$path]??=$kind;
        return true;
    };
    if(!empty($meta['original_image']))$add($meta['original_image'],'original');
    $history=get_post_meta($id,'_wp_attachment_backup_sizes',true);
    foreach(['variants'=>$meta['sizes']??[],'backup'=>$history===''?[]:$history] as $kind=>$entries){
        if($kind==='backup')$displayIssues=$issues;
        if(!is_array($entries)){$unknownPaths=$issues['metadata']=true;continue;}
        foreach($entries as $key=>$size){
            if(!is_array($size)){$unknownPaths=$issues['metadata']=true;continue;}
            $file=$size['file']??null;
            if(!$add($file,$kind))continue;
            if($kind==='backup')$backups[$file]=true;
            else{
                $aliases[$file][]=(string)$key;
                if($image&&(!is_numeric($size['width']??null)||!is_numeric($size['height']??null)
                    ||(int)$size['width']<1||(int)$size['height']<1))$issues['metadata']=true;
            }
        }
    }
    return compact('main','meta','files','aliases','backups','issues','displayIssues','image','unknownPaths');
}
function sb_media_readable($path){
    // On Windows an ACL probe can fail even when PHP can open the local file.
    return is_readable($path)||(PHP_OS_FAMILY==='Windows'&&@file_get_contents($path,false,null,0,1)!==false);
}
// Never offer destructive actions on a partial local copy or ambiguous source.
function sb_media_complete($id){
    $record=sb_media_record($id);
    if($record['issues']||!$record['files'])return false;
    foreach($record['files'] as $path=>$kind){
        $local=sb_local_path($path);
        if(!$local||!sb_media_readable($local)||!@filesize($local))return false;
        if($record['image']&&$kind==='main'&&!sb_media_matches($local,$record['meta']))return false;
    }
    return true;
}
function sb_media_matches($local,$meta){
    $size=wp_getimagesize($local);
    return $size&&(int)($meta['width']??0)===$size[0]&&(int)($meta['height']??0)===$size[1];
}
function sb_local_path($file,$root=''){
    if(!is_string($file)||!$file||str_contains($file,"\0")||wp_is_stream($file)||is_link($file)||!is_file($file))return false;
    $root=realpath($root?:wp_get_upload_dir()['basedir']);
    $real=realpath($file);
    if(!$root||!$real||!str_starts_with(wp_normalize_path($real),trailingslashit(wp_normalize_path($root))))return false;
    return $real;
}
function sb_ratio_ok($meta,$w,$h){
    $width=(int)($meta['width']??0);$height=(int)($meta['height']??0);
    return $width>0&&$height>0&&abs($w*$height-$h*$width)<=max($width,$height);
}
