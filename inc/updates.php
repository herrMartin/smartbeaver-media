<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

const SBM_SLUG='smartbeaver-media';
const SBM_PLUGIN=SBM_SLUG.'/'.SBM_SLUG.'.php';
const SBM_REPOSITORY='https://github.com/herrMartin/smartbeaver-media';
const SBM_RELEASES=SBM_REPOSITORY.'/releases/';
const SBM_MANIFEST=SBM_RELEASES.'latest/download/smartbeaver-media-manifest.json';
// This URI identifies a verified package to WordPress. It is never a network endpoint.
const SBM_PACKAGE='https://smartbeaver-media.invalid/smartbeaver-media/';
const SBM_RELEASE_KEY=<<<'PEM'
-----BEGIN PUBLIC KEY-----
MIIBojANBgkqhkiG9w0BAQEFAAOCAY8AMIIBigKCAYEAyiFqedENDJQFzxUub1nu
m6CAcd0j5nn9tR6KNa/33DgcCMfsnEpEgd2AKCm4Lg714VMipbShoQYoQdBinM6l
kJ0aQOnXXK93C3Ux4x4xcdldMRTJg8LNng9hVBYJtSmtxp8dQh1ogdH/dAQ63g0a
1O22WzGgMt1FqGtmRYxpw0VrXwAUQTuiQHLqxScbvsCU+9Y8885YT5kBTYFhrnE/
4gRbo6P3FtXTiF4wmpS8Bepk0zHXUamJoj5gfBTkLzvEyCk0U+RwJvcPTcso7u7p
qCPo/gmN9z1ODTRwo6uwGwwjU3beSQ94tMZODi/chDYmGfAfeFWHZgKPuus/3KW4
BlRUEZ7QpgQghMBLy4HmP6R5n09+Qz3rY5m0ygqCNxOxvBcQGfZjb2YfKY+T2ExY
LOXj5qGGBCAST/KQ6Uc8NmUAMMOXlVAbG2h+W3sydWYafQ24t1jLyxkz5TqCIDpB
6xlFCSW2DwV4Pki661z/VcRY6IByQp/BBs10XVOqYt3lAgMBAAE=
-----END PUBLIC KEY-----
PEM;

function sbm_manifest($raw){
    if(!is_string($raw)||strlen($raw)>4096||!function_exists('openssl_verify'))return false;
    $data=json_decode($raw,true,4);
    if(!is_array($data)||($data['slug']??null)!==SBM_SLUG)return false;
    $version=$data['version']??null;
    $hash=$data['sha256']??null;
    if(!is_string($version)||!preg_match('/^\d{1,5}\.\d{1,5}\.\d{1,5}$/D',$version))return false;
    if(!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$hash)||!is_string($data['signature']??null))return false;
    $signature=base64_decode($data['signature'],true);
    $message=SBM_SLUG."\n".$version."\n".$hash;
    if(!$signature||openssl_verify($message,$signature,SBM_RELEASE_KEY,OPENSSL_ALGO_SHA256)!==1)return false;
    return ['version'=>$version,'sha256'=>$hash,'package'=>SBM_PACKAGE.$hash.'.zip'];
}

function sbm_release_get($url,$limit,$timeout){
    $response=wp_safe_remote_get($url,[
        'timeout'=>$timeout,'redirection'=>4,'limit_response_size'=>$limit+1,
        'user-agent'=>'SmartBeaver Media WordPress Updater','headers'=>['Accept'=>'application/octet-stream']
    ]);
    if(is_wp_error($response)||wp_remote_retrieve_response_code($response)!==200)return false;
    $body=wp_remote_retrieve_body($response);
    return is_string($body)&&strlen($body)<=$limit?$body:false;
}

function sbm_artwork(){
    return [
        'icons'=>['1x'=>sb_asset_url('icon-128x128.png'),'2x'=>sb_asset_url('icon-256x256.png')],
        'banners'=>['low'=>sb_asset_url('banner-772x250.png'),'high'=>sb_asset_url('banner-1544x500.png')]
    ];
}

function sbm_check_release($prior,$headers,$file){
    if($file!==SBM_PLUGIN)return $prior;
    $raw=function_exists('openssl_verify')?sbm_release_get(SBM_MANIFEST,4096,8):false;
    $release=sbm_manifest($raw);
    if($release)update_site_option('sbm_release_manifest',$raw);
    $new=$release&&version_compare($release['version'],VERSION,'>');
    return sbm_artwork()+[
        'slug'=>SBM_SLUG,'url'=>SBM_RELEASES.'latest','requires'=>'7.1','requires_php'=>'8.0',
        'version'=>$new?$release['version']:VERSION,'package'=>$new?$release['package']:''
    ];
}
add_filter('update_plugins_smartbeaver-media.invalid',__NAMESPACE__.'\sbm_check_release',10,3);

function sbm_download_release($reply,$package,$upgrader,$extra){
    if(($extra['plugin']??'')!==SBM_PLUGIN)return $reply;
    $error=new \WP_Error('sbm_invalid_release',sb_i('SmartBeaver Media konnte das Update nicht verifizieren. Bitte erneut nach Updates suchen.','SmartBeaver Media could not verify the package. Please check for updates again.'));
    $release=sbm_manifest(get_site_option('sbm_release_manifest',''));
    if(!$release||$release['package']!==$package||!version_compare($release['version'],VERSION,'>'))return $error;
    // The URL is constructed locally from the signed version, never supplied by a feed.
    $version=$release['version'];
    $url=SBM_RELEASES.'download/v'.$version.'/'.SBM_SLUG.'-'.$version.'.zip';
    $zip=sbm_release_get($url,8388608,45);
    if(!$zip)return new \WP_Error('sbm_download',sb_i('SmartBeaver Media konnte das ZIP nicht von GitHub laden.','SmartBeaver Media could not download the ZIP from GitHub.'));
    if(!str_starts_with($zip,"PK\x03\x04")||!hash_equals($release['sha256'],hash('sha256',$zip)))return $error;
    if(!function_exists('wp_tempnam'))require_once ABSPATH.'wp-admin/includes/file.php';
    $path=wp_tempnam(SBM_SLUG.'.zip');
    if(!$path)return $error;
    if(file_put_contents($path,$zip,LOCK_EX)!==strlen($zip)){
        wp_delete_file($path);
        return $error;
    }
    return $path;
}
add_filter('upgrader_pre_download',__NAMESPACE__.'\sbm_download_release',99,4);

function sbm_update_details($result,$action,$args){
    if($action!=='plugin_information'||($args->slug??'')!==SBM_SLUG)return $result;
    $release=sbm_manifest(get_site_option('sbm_release_manifest',''));
    $version=$release&&version_compare($release['version'],VERSION,'>')?$release['version']:VERSION;
    require_once __DIR__.'/guide.php';
    $description=sb_i('Fotos direkt als WebP hochladen, Bildgrößen verwalten, Speicher prüfen und Vorschauen reparieren.','Upload photos directly as WebP, manage image sizes, review storage and repair previews.');
    $label=sb_i('Änderungen auf GitHub ansehen','Read release notes on GitHub');
    ob_start();
    sbm_guide(true);
    $screens=ob_get_clean();
    return (object)(sbm_artwork()+[
        'name'=>'SmartBeaver Media','slug'=>SBM_SLUG,'version'=>$version,'homepage'=>SBM_REPOSITORY,
        'download_link'=>SBM_RELEASES.'download/v'.$version.'/'.SBM_SLUG.'-'.$version.'.zip',
        'requires'=>'7.1','requires_php'=>'8.0','author'=>'herrMartin',
        'sections'=>[
            'description'=>'<p>'.esc_html($description).'</p>',
            'screenshots'=>$screens,
            'changelog'=>'<p><a target="_blank" rel="noopener noreferrer" href="'.esc_url(SBM_RELEASES.'tag/v'.$version).'">'.esc_html($label).' · '.esc_html($version).'</a></p>'
        ],
        'external'=>true
    ]);
}
add_filter('plugins_api',__NAMESPACE__.'\sbm_update_details',10,3);
