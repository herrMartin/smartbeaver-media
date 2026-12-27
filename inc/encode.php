<?php
namespace SmartBeaverMedia;

defined('ABSPATH') || exit;

/**
 * Recommend at most two uploads when Linux exposes a measurable CPU and memory
 * budget for this PHP process. Hosting without these signals stays sequential.
 */
function sb_import_parallelism() {
    if (PHP_OS_FAMILY !== 'Linux' || !in_array(PHP_SAPI, ['fpm-fcgi', 'cgi-fcgi', 'litespeed', 'apache2handler'], true)) {
        return 1;
    }

    $php_limit = wp_convert_hr_to_bytes(ini_get('memory_limit'));
    $image_limit = wp_convert_hr_to_bytes(WP_MAX_MEMORY_LIMIT);
    if ($php_limit <= 0 || $image_limit <= 0) {
        return 1;
    }

    $membership = @file_get_contents('/proc/self/cgroup', false, null, 0, 8192);
    $meminfo = @file_get_contents('/proc/meminfo', false, null, 0, 2048);
    $status = @file_get_contents('/proc/self/status', false, null, 0, 8192);
    if (!$membership || !preg_match('~^0::(/[a-zA-Z0-9_./:@-]*)$~m', $membership, $group) ||
        !$meminfo || !preg_match('/^MemAvailable:\s+(\d+) kB$/m', $meminfo, $available) ||
        !$status || !preg_match('/^Cpus_allowed_list:\h*(\d+)([-,])/m', $status)) {
        return 1;
    }

    $root = '/sys/fs/cgroup';
    $path = realpath($root . $group[1]);
    if ($path === false || ($path !== $root && !str_starts_with($path, $root . '/')) ||
        !is_file($root . '/cgroup.controllers')) {
        return 1;
    }

    $memory_headroom = (int) $available[1] * 1024;
    $cpu_budget = INF;
    $has_memory_group = false;
    for ($dir = $path; ; $dir = dirname($dir)) {
        $cpu = @file_get_contents($dir . '/cpu.max', false, null, 0, 128);
        if ($cpu && preg_match('/^(\d+)\s+([1-9]\d*)$/', trim($cpu), $quota)) {
            $cpu_budget = min($cpu_budget, (int) $quota[1] / (int) $quota[2]);
        }

        $max = @file_get_contents($dir . '/memory.max', false, null, 0, 128);
        $high = @file_get_contents($dir . '/memory.high', false, null, 0, 128);
        $used = @file_get_contents($dir . '/memory.current', false, null, 0, 128);
        foreach ([$max, $high] as $limit) {
            if ($limit !== false && ctype_digit(trim($limit))) {
                if ($used === false || !ctype_digit(trim($used))) {
                    return 1;
                }
                $has_memory_group = true;
                $memory_headroom = min($memory_headroom, (int) trim($limit) - (int) trim($used));
            }
        }

        if ($dir === $root) {
            break;
        }
    }

    // Budget one reserve per potential import and leave one more for other requests.
    $reserve = max(256 * MB_IN_BYTES, $php_limit, $image_limit);
    return $has_memory_group && is_finite($cpu_budget) && $cpu_budget >= 2 && $memory_headroom >= 3 * $reserve ? 2 : 1;
}

function sb_imagick_webp(){
    try{return class_exists('Imagick')&&(method_exists('Imagick','autoOrient')||method_exists('Imagick','autoOrientImage'))
        &&(bool)\Imagick::queryFormats('WEBP');}catch(\Throwable $error){return false;}
}
function sb_webp_encode($path,$q,$max_height=0,$mime='image/jpeg',$effort=null){
    $icc=$mime==='image/jpeg'?sb_jpeg_icc($path):sb_png_profile($path);
    if($icc!==''&&(strlen($icc)<132||unpack('N',$icc)[1]!==strlen($icc)))throw new \RuntimeException('color_profile');
    $jpeg=wp_getimagesize($path);
    $cmyk=($jpeg['channels']??0)===4;
    if($cmyk&&($icc===''||substr($icc,16,4)!=='CMYK'))throw new \RuntimeException('color_profile');
    if(sb_imagick_webp()){
        $tmp=sbm_staging().'/sbm-'.wp_generate_password(24,false).'.webp';
        $im=new \Imagick();
        try{
            $im->readImage($path);
            if($mime==='image/png'){
                if($im->getNumberImages()!==1)throw new \RuntimeException('animated');
                if($im->getImageProfiles('icc',false))$icc=$im->getImageProfile('icc');
            }
            if($icc!==''){
                $srgb=file_get_contents(__DIR__.'/../assets/sRGB-v2-magic.icc');
                if(!$srgb)throw new \RuntimeException('color_profile');
                if(!$im->getImageProfiles('icc',false)&&!$im->profileImage('icc',$icc)){
                    throw new \RuntimeException('color_profile');
                }
                if(!$im->profileImage('icc',$srgb))throw new \RuntimeException('color_profile');
            }
            if(method_exists($im,'autoOrient'))$im->autoOrient();
            else $im->autoOrientImage();
            $im->setImageOrientation(\Imagick::ORIENTATION_TOPLEFT);
            if($max_height&&$im->getImageHeight()>$max_height
                &&!$im->resizeImage(0,$max_height,\Imagick::FILTER_LANCZOS,1)){
                throw new \RuntimeException('resize');
            }
            foreach(['exif','xmp','iptc'] as $profile)if($im->getImageProfiles($profile,false))$im->removeImageProfile($profile);
            $im->setOption('webp:method',(string)($effort??($max_height?3:4)));
            $im->setOption('webp:thread-level','1');
            $im->setImageFormat('webp');
            // Set both the encoder default and the current frame quality.
            if(!$im->setCompressionQuality($q)||!$im->setImageCompressionQuality($q))throw new \RuntimeException('quality');
            $im->setOption('webp:quality',(string)$q);
            $im->setOption('webp:lossless',$q===100?'true':'false');
            if(!$im->writeImage($tmp))throw new \RuntimeException('encode');
            $size=wp_getimagesize($tmp);
            if(!$size||$size['mime']!=='image/webp'||$size[0]!==$im->getImageWidth()||$size[1]!==$im->getImageHeight())throw new \RuntimeException('encode');
            if($mime==='image/png')sb_check_transparency($path,$tmp,$mime,'image/webp');
            if($icc!==''){
                $header=file_get_contents($tmp,false,null,30,8+strlen($srgb));
                if($header!=='ICCP'.pack('V',strlen($srgb)).$srgb){
                    throw new \RuntimeException('color_profile');
                }
            }
            return ['file'=>basename($tmp),'width'=>$size[0],'height'=>$size[1],'mime-type'=>'image/webp','filesize'=>filesize($tmp),'path'=>$tmp,'color'=>$icc!==''?'srgb':'untagged'];
        }catch(\Throwable $e){if(is_file($tmp))wp_delete_file($tmp);}
        finally{$im->clear();}
    }
    // GD can preserve RGB values but cannot convert ICC profiles.
    if(!sb_care_fits($jpeg,8))throw new \RuntimeException('memory');
    if(!in_array($mime,['image/jpeg','image/png'],true)||$cmyk||($icc!==''&&substr($icc,16,4)!=='RGB '))throw new \RuntimeException('color_profile');
    if(!function_exists('imagewebp'))throw new \RuntimeException('editor');
    $prefer_gd=static fn($editors)=>array_values(array_unique(array_merge(['WP_Image_Editor_GD'],$editors)));
    if(function_exists('imagewebp'))add_filter('wp_image_editors',$prefer_gd,999);
    try{
        $editor=wp_get_image_editor($path,['mime_type'=>$mime,'output_mime_type'=>'image/webp']);
    }finally{remove_filter('wp_image_editors',$prefer_gd,999);}
    if(is_wp_error($editor)||!($editor instanceof \WP_Image_Editor_GD))throw new \RuntimeException('editor');
    if($mime==='image/png')sb_expand_palette($editor,$path);
    if($mime==='image/jpeg'&&is_wp_error($editor->maybe_exif_rotate()))throw new \RuntimeException('rotation');
    if($max_height&&$editor->get_size()['height']>$max_height
        &&is_wp_error($editor->resize(null,$max_height,false)))throw new \RuntimeException('resize');
    $dim=$editor->get_size();
    if(is_wp_error($editor->set_quality($q)))throw new \RuntimeException('quality');
    $tmp=sbm_staging().'/sbm-'.wp_generate_password(24,false).'.webp';
    $filter=static fn($quality,$mime)=>$mime==='image/webp'?$q:$quality;
    add_filter('wp_editor_set_quality',$filter,999,2);
    add_filter('image_editor_output_format',__NAMESPACE__.'\sb_optimizer_keep_format',PHP_INT_MAX,3);
    try{
        $result=$editor->save($tmp,'image/webp');
        unset($editor);
        $size=is_file($tmp)?wp_getimagesize($tmp):false;
        if(is_wp_error($result)||!$size||$size['mime']!=='image/webp'||$size[0]!==$dim['width']||$size[1]!==$dim['height'])throw new \RuntimeException('encode');
        if($mime==='image/png')sb_check_transparency($path,$tmp,$mime,'image/webp');
        if($icc!==''){
            $profiled=sb_webp_rgb_copy($tmp,$icc,$size);
            wp_delete_file($tmp);
            $tmp=$profiled;
        }
        return ['file'=>basename($tmp),'width'=>$size[0],'height'=>$size[1],'mime-type'=>'image/webp','filesize'=>filesize($tmp),'path'=>$tmp,'color'=>$icc!==''?'preserved':'untagged'];
    }catch(\Throwable $e){if(is_file($tmp))wp_delete_file($tmp);throw $e;}
    finally{
        remove_filter('image_editor_output_format',__NAMESPACE__.'\sb_optimizer_keep_format',PHP_INT_MAX);
        remove_filter('wp_editor_set_quality',$filter,999);
    }
}
