<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

const SWITCHABLE=['medium','medium_large','large','1536x1536','2048x2048'];

function sbm_config(){
    $config=get_option('sbm_sizes',[]);
    $off=$config['disabled']??[];
    $widths=$config['custom']??[];
    return ['disabled'=>is_array($off)?array_values(array_intersect(SWITCHABLE,$off)):[],
            'custom'=>is_array($widths)?array_slice(array_filter($widths,static fn($w)=>is_int($w)&&$w>=64&&$w<=4096),0,12):[]];
}
function sbm_custom(){
    $sizes=[];
    foreach(sbm_config()['custom'] as $w)$sizes['sbm-'.$w]=['width'=>$w,'height'=>0,'crop'=>false];
    return $sizes;
}
add_action('init',static function(){
    foreach(sbm_custom() as $key=>$spec)add_image_size($key,$spec['width'],0,false);
});
add_filter('intermediate_image_sizes_advanced',static function($sizes){
    return array_diff_key($sizes,array_flip(sbm_config()['disabled']));
},99);

function sb_storage_rules(){
    $keys=sbm_config()['disabled'];
    $off=array_combine($keys,$keys);
    $known=wp_get_registered_image_subsizes()+sbm_custom();
    $selected=['thumbnail'=>true,'full'=>true,'original'=>true];
    $valid=true;
    // The optional gallery plugin knows which sizes its grids still use.
    // Always keep those sizes out of the removal list.
    if(function_exists('PortfolioStudio\sb_storage_rules')){
        [,$other,$used,$valid]=\PortfolioStudio\sb_storage_rules();
        $selected+=$used;
        $known+=$other;
    }
    return [$off,array_diff_key($known,$off),$selected,$valid];
}

function sbm_save_sizes($data){
    sb_care_permission();
    $off=$data['disabled']??null;
    $custom=$data['custom']??null;
    sb_care_guard(is_array($off)&&is_array($custom)&&count($custom)<=12,'invalid');
    foreach($off as $key)sb_care_guard(in_array($key,SWITCHABLE,true),'invalid');
    foreach($custom as $w)sb_care_guard(is_int($w)&&$w>=64&&$w<=4096,'invalid');
    $config=['disabled'=>array_values(array_unique($off)),'custom'=>array_values(array_unique($custom))];
    sort($config['custom'],SORT_NUMERIC);
    $prior=sbm_custom();
    if(!update_option('sbm_sizes',$config,false))sb_care_guard(get_option('sbm_sizes')===$config,'write');
    foreach(array_diff_key($prior,sbm_custom()) as $key=>$spec)remove_image_size($key);
    foreach(sbm_custom() as $key=>$spec)add_image_size($key,$spec['width'],0,false);
    return sbm_config();
}
