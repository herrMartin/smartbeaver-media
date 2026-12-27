<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

function sbm_has_editor(){
    return !function_exists('PortfolioStudio\sb_version') && current_user_can('manage_options') && current_user_can('upload_files');
}
add_action('admin_enqueue_scripts',static function($screen){
    global $post;
    if(!sbm_has_editor())return;
    if($screen!=='post.php'||!$post||$post->post_type!=='attachment'||!wp_attachment_is_image($post->ID)||!current_user_can('edit_post',$post->ID))return;
    wp_enqueue_script('smartbeaver-media-editor',sb_asset_url('editor.js'),[],VERSION,true);
    wp_enqueue_style('smartbeaver-media-editor',sb_asset_url('editor.css'),[],VERSION);
});

add_action('edit_form_after_title',static function($post){
    if(!sbm_has_editor())return;
    $id=(int)$post->ID;
    if($post->post_type!=='attachment'||!wp_attachment_is_image($id)||!current_user_can('edit_post',$id))return;
    $can_optimize=current_user_can('manage_options')&&current_user_can('upload_files')&&in_array($post->post_mime_type,['image/jpeg','image/webp','image/avif','image/png'],true);
    $actual=$can_optimize&&current_user_can('delete_post',$id)?sb_photo_type($id):'';
    $formats=$actual?sb_photo_formats($actual):[];
    $stamp=$formats?sb_photo_stamp($id):'';
    $meta=$stamp?wp_get_attachment_metadata($id,true):[];
    if(!$stamp||empty($meta['width'])||empty($meta['height']))return;
    ?>
    <section id="sbm-attachment-tools" lang="<?php echo esc_attr(sbm_lang()); ?>" aria-labelledby="sbm-attachment-heading">
        <h2 id="sbm-attachment-heading">SmartBeaver Media</h2>
        <p><button class="button button-primary" type="button" data-edit-photo="<?php echo (int)$id; ?>"
            data-url="<?php echo esc_url(wp_get_attachment_url($id)); ?>"
            data-width="<?php echo (int)$meta['width']; ?>" data-height="<?php echo (int)$meta['height']; ?>"
            data-format="<?php echo esc_attr(substr($actual,6)); ?>"
            data-types="<?php echo esc_attr(implode(',',$formats)); ?>"
            data-filesize="<?php echo esc_attr(size_format(wp_filesize(get_attached_file($id,true)),1)); ?>"
            data-quality="<?php echo (int)get_option('sbm_webp_quality',82); ?>"
            data-nonce="<?php echo esc_attr(wp_create_nonce('sbm_replace_photo_'.$id)); ?>"
            data-stamp="<?php echo esc_attr($stamp); ?>"><?php echo esc_html(sb_i('Zuschneiden & umwandeln','Crop & convert',__('Crop & convert','smartbeaver-media'))); ?></button></p>
    </section>
    <?php
});
