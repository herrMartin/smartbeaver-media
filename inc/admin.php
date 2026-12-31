<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

add_action('admin_menu',static function(){
    if(!current_user_can('manage_options')||!current_user_can('upload_files'))return;
    $page=add_menu_page('SmartBeaver Media','SmartBeaver Media','manage_options','smartbeaver-media',__NAMESPACE__.'\sbm_admin_page',sb_asset_url('icon-64x64.png'),10.5);
    $title=sb_i('Bilder hochladen','Upload images');
    $upload=add_menu_page($title.' · SmartBeaver Media',$title,'manage_options','smartbeaver-upload',__NAMESPACE__.'\sbm_upload_page',sb_asset_url('upload-icon.png'),11);
    add_action('admin_enqueue_scripts',static function($screen)use($page,$upload){
        wp_add_inline_style('admin-menu',
            '#toplevel_page_smartbeaver-media > a .wp-menu-image img,'.
            '#toplevel_page_smartbeaver-upload > a .wp-menu-image img{width:20px;height:20px;box-sizing:content-box;object-fit:contain;padding:7px 0 0;opacity:1;}'.
            '@media screen and (min-width:783px){body:not(.folded) #toplevel_page_smartbeaver-media > a .wp-menu-name{font-size:13px;letter-spacing:-.2px;line-height:1.4;}}');
        if($screen!==$page&&$screen!==$upload)return;
        if($screen===$upload)wp_enqueue_style('smartbeaver-media-studio',sb_asset_url('studio.css'),[],VERSION);
        if($screen===$page)wp_enqueue_script('smartbeaver-media-feedback',sb_asset_url('feedback.js'),[],VERSION,true);
        foreach($screen===$upload?['upload']:['studio','cleanup'] as $name){
            $handle='smartbeaver-media-'.$name;
            wp_enqueue_style($handle,sb_asset_url($name.'.css'),[],VERSION);
            wp_enqueue_script($handle,sb_asset_url($name.'.js'),$screen===$page?['smartbeaver-media-feedback']:[],VERSION,true);
        }
    });
});

function sbm_admin_page(){
    sb_care_permission();
    require_once __DIR__.'/guide.php';
    $config=sbm_config();
    $sizes=wp_get_registered_image_subsizes();
    $formats=array_unique(array_merge(sb_photo_formats('image/jpeg'),sb_photo_formats('image/png')));
    $tasks=[
        'storage'=>['database',sb_i('Speicherplatz','Storage'),sb_i('Wie viel Platz belegen Bilder und Vorschauen?','How much space do images and previews use?'),sb_i('Speicher analysieren','Analyze storage')],
        'duplicates'=>['admin-page',sb_i('Doppelte Bilder','Duplicate images'),sb_i('Identische Dateien und ähnliche Motive vergleichen.','Compare identical files and similar images.'),sb_i('Dubletten suchen','Find duplicates')],
        'unused'=>['hidden',sb_i('Ungenutzte Bilder','Unused images'),sb_i('Bilder ohne erkennbaren Verweis einzeln prüfen.','Review images with no detected references.'),sb_i('Verwendung prüfen','Check usage')],
        'repair'=>['admin-tools',sb_i('Bildvorschauen','Previews'),sb_i('Fehlende Größen und fehlerhafte Bilddaten finden.','Find missing sizes and incorrect image metadata.'),sb_i('Vorschauen prüfen','Check previews')],
        'links'=>['admin-links',sb_i('Bildverknüpfungen','Image links'),sb_i('Defekte Bildlinks finden und Korrekturen prüfen.','Find broken image links and review corrections.'),sb_i('Bildlinks prüfen','Check links')],
        'convert'=>['image-rotate',sb_i('Bilder umwandeln','Convert images'),sb_i('JPEG und PNG als neue Version speichern.','Save JPEG and PNG as new versions.'),null],
    ];
    $previous=sbm_state();
    $cleanup=sb_cleanup_control('status');
    $t=static fn($de,$en)=>esc_html(sb_i($de,$en));
    require __DIR__.'/screen.php';
}
