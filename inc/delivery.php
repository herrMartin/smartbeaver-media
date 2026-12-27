<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

function sb_webp_links($html){
    if(!is_string($html)||!preg_match('/\.(?:jpe?g|png|webp|avif)\b/i',$html))return $html;
    $map=get_option('sbm_webp_urls',[]);
    if(!is_array($map)||!$map)return $html;
    $base=trailingslashit(wp_get_upload_dir()['baseurl']);
    $relative=wp_parse_url($base,PHP_URL_PATH);
    $regex='~(?:'.preg_quote($base,'~').'|(?<![a-zA-Z0-9._/-])'.preg_quote($relative,'~').')((?:[^"<>\s?#\']+?|[^"<>\r\n,\']{1,1024}?)\.(?:jpe?g|png|webp|avif))(?=["\'\s?,#)]|$)~iu';
    return preg_replace_callback($regex,static function($m)use($map){
        $raw=html_entity_decode($m[1],ENT_QUOTES|ENT_HTML5,'UTF-8');
        $key=rawurldecode($raw);
        if(!isset($map[$key]))$key=$raw;
        $target=$key;$seen=[];
        while(isset($map[$target])){
            if(isset($seen[$target]))return $m[0];
            $seen[$target]=true;
            $target=$map[$target];
            if(!is_string($target)||(dirname($key)!==dirname($target)&&!sb_media_version($target))||!preg_match('/\.(?:webp|avif|png|jpe?g)$/iD',$target)
                ||!sb_media_filename(wp_basename($target)))return $m[0];
        }
        if($target===$key)return $m[0];
        if($target===preg_replace('/\.jpe?g$/iD','.webp',$key))return preg_replace('/\.jpe?g$/iD','.webp',$m[0]);
        if(sb_media_version($target))return substr($m[0],0,-strlen($m[1])).implode('/',array_map('rawurlencode',explode('/',$target)));
        $folder=strrpos($m[0],'/');
        return substr($m[0],0,$folder+1).rawurlencode(wp_basename($target));
    },$html)??$html;
}
add_filter('the_content',__NAMESPACE__.'\sb_webp_links',10);
add_filter('render_block',__NAMESPACE__.'\sb_webp_links',100);
// Use exact, per-post aliases instead of rewriting serialized builder data or stored block markup.
function sb_care_content($html,$id){
    if(!$id||!is_string($html)||!str_contains($html,'<'))return $html;
    $map=get_post_meta($id,'_sbm_care_links',true);
    if(!is_array($map)||!$map)return $html;
    $tags=new \WP_HTML_Tag_Processor($html);
    while($tags->next_tag()){
        if(!in_array($tags->get_tag(),['IMG','SOURCE'],true))continue;
        foreach(['src','data-src','data-lazy-src','srcset','data-srcset','data-lazy-srcset'] as $attr){
            $url=$tags->get_attribute($attr);
            if(!is_string($url)||$url===''||str_starts_with($url,'data:'))continue;
            $values=str_ends_with($attr,'srcset')?preg_split('/([\s,]+)/',$url,-1,PREG_SPLIT_DELIM_CAPTURE):[$url];
            foreach($values as $k=>$v){
                $next=$map[$v]??null;
                if(!is_string($next)||!preg_match('~^https?://~i',$next))continue;
                $uploads=wp_get_upload_dir();$base=trailingslashit($uploads['baseurl']);
                if(!str_starts_with($next,$base))continue;
                $rel=rawurldecode(substr($next,strlen($base)));
                if(preg_match('~[\\\\:\x00-\x1f]|(?:^|/)\.~',$rel))continue;
                $file=sb_local_path(trailingslashit($uploads['basedir']).$rel);
                if($file&&@filesize($file)&&@wp_getimagesize($file))$values[$k]=$next;
            }
            if($url!==implode('',$values))$tags->set_attribute($attr,implode('',$values));
        }
    }
    return $tags->get_updated_html();
}
add_filter('the_content',static function($html){
    return is_admin()?$html:sb_care_content($html,get_the_ID());
},9);
