<?php
/**
 * Plugin Name: SmartBeaver Media
 * Plugin URI: https://github.com/herrMartin/smartbeaver-media
 * Description: Upload photos directly as WebP, manage image sizes, review storage and repair previews.
 * Version: 1.0.2
 * Requires at least: 7.1
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 * Text Domain: smartbeaver-media
 * Update URI: https://smartbeaver-media.invalid/smartbeaver-media/
 */
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

const VERSION='1.0.2';

require_once __DIR__.'/inc/updates.php';
require_once __DIR__.'/inc/settings.php';
require_once __DIR__.'/inc/integrity.php';
require_once __DIR__.'/inc/delivery.php';
require_once __DIR__.'/inc/optimizers.php';

function sbm_deactivate(){
    // Never remove active versions, settings, or restore points on deactivation.
    wp_unschedule_hook('sbm_cleanup_worker');
    wp_unschedule_hook('sbm_worker');
}
register_deactivation_hook(__FILE__,__NAMESPACE__.'\sbm_deactivate');

if(!is_admin()&&!wp_doing_cron()&&!(defined('WP_CLI')&&WP_CLI))return;

function sbm_lang(){
    // An empty profile locale means English here, independent of the site's language.
    $locale=get_user_meta(get_current_user_id(),'locale',true);
    return is_string($locale)&&preg_match('/^de(?:[_-]|$)/i',$locale)?'de':'en';
}
function sb_i($de,$en,$translated=null){
    return sbm_lang()==='de'?$de:$en;
}
function sbm_user_date($timestamp){
    // Keep the site timezone, but never inherit translated month names from the site.
    return (new \DateTimeImmutable('@'.(int)$timestamp))->setTimezone(wp_timezone())
        ->format(sbm_lang()==='de'?'d.m.Y H:i':'M j, Y H:i');
}
add_filter('all_plugins',static function($plugins){
    if(isset($plugins[SBM_PLUGIN])&&sbm_lang()==='de'){
        $plugins[SBM_PLUGIN]['Description']='Fotos direkt als WebP hochladen, Bildgrößen verwalten, Speicher prüfen und Vorschauen reparieren.';
    }
    return $plugins;
});
function sb_asset_url($name){
    return plugins_url('assets/'.$name,__FILE__);
}
function sb_post_text($form,$key,$default=''){
    return is_string($form[$key]??null)?trim(wp_unslash($form[$key])):$default;
}
function sb_restore_proof_valid($name,$data,$proof){
    return is_array($data)&&is_string($proof)&&hash_equals(wp_hash($name.serialize($data)),$proof);
}
function sb_clear_cache(){
    // Individual post and metadata caches are invalidated with each change.
    do_action('sbm_media_changed');
}

foreach(['files','storage','color','versions','inspection','sizes','repair','editor','cleanup','undo','jobs','admin','attachment','upload'] as $sbm_source){
    require_once __DIR__.'/inc/'.$sbm_source.'.php';
}
unset($sbm_source);
add_filter('plugin_action_links_'.plugin_basename(__FILE__),static function($links){
    if(current_user_can('manage_options')&&current_user_can('upload_files'))array_unshift($links,'<a href="'.esc_url(admin_url('admin.php?page=smartbeaver-upload')).'">'.esc_html(sb_i('Bilder hochladen','Upload images')).'</a>');
    if(current_user_can('manage_options'))array_unshift($links,'<a href="'.esc_url(admin_url('upload.php?page=smartbeaver-media')).'">'.esc_html(sb_i('Öffnen','Open')).'</a>');
    return $links;
});
