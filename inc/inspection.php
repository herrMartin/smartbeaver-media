<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

// Restrict all repairs to regular files beneath this site's upload directory.
// Never open a remote URL, follow symlinks or expand a path from an AJAX request.
function sb_care_relative($path){
    if(!is_string($path)||strlen($path)>1024||preg_match('~[\\\\:\x00-\x1f]~',$path))return false;
    foreach(explode('/',$path) as $part)if($part===''||$part[0]==='.'||strlen($part)>255)return false;
    return (bool)preg_match('/\.(?:jpe?g|png|webp|gif|avif)$/iD',$path);
}
function sb_care_local($rel){
    if(!sb_care_relative($rel))return false;
    $base=realpath(wp_get_upload_dir()['basedir']);
    if(!$base)return false;
    foreach(explode('/',$rel) as $part){
        $base.='/'.$part;
        if(is_link($base))return false;
    }
    return sb_local_path($base);
}
function sb_care_permission($id=0){
    if(!current_user_can('manage_options')||!current_user_can('upload_files')||($id&&!current_user_can('edit_post',$id)))throw new \RuntimeException('protected');
}
function sb_care_guard($ok,$code='changed'){
    if(!$ok)throw new \RuntimeException(sanitize_key($code));
}
function sb_care_fits($info,$factor=12){
    $limit=wp_convert_hr_to_bytes(ini_get('memory_limit'));
    $room=$limit>0?$limit-memory_get_usage(true)-16777216:536870912;
    return $info&&$info[0]>0&&$info[1]>0&&$info[0]*$info[1]*$factor<min($room,536870912);
}
function sb_care_proof($id,$kind,$data){
    return wp_hash(serialize(['care23',get_current_blog_id(),get_current_user_id(),$id,$kind,$data]),'nonce');
}
function sb_care_offer(&$row,&$plans,$kind,$plan){
    $plans[$kind]=$plan;
    $row['actions'][$kind]=sb_care_proof($row['id'],$kind,$plan);
}
function sb_care_picture($path){
    if(!$path||!sb_media_readable($path)||!@filesize($path))return false;
    $info=@wp_getimagesize($path);
    return $info&&in_array($info['mime']??'',['image/jpeg','image/webp','image/avif','image/gif','image/png'],true)?$info:false;
}
// An optimizer may have converted only the unscaled original. The attachment's
// type must describe its current main file, whichever direction the mismatch goes.
function sb_care_type_conflict($stored,$actual){
    $modern=['image/webp','image/avif'];
    $allowed=[...$modern,'image/png','image/jpeg'];
    return $stored!==$actual&&in_array($stored,$allowed,true)&&in_array($actual,$allowed,true)
        &&(in_array($stored,$modern,true)||in_array($actual,$modern,true));
}
function sb_care_visual($file,$info){
    // A small difference hash suggests visually similar images. Never use it to authorize writes.
    if(!function_exists('imagecreatefromstring')||!sb_care_fits($info)||$info[0]*$info[1]>4000000||filesize($file)>8388608)return '';
    $im=@imagecreatefromstring(file_get_contents($file));
    if(!$im)return '';
    $tiny=imagecreatetruecolor(9,8);
    imagecopyresampled($tiny,$im,0,0,0,0,9,8,imagesx($im),imagesy($im));
    $bits='';
    for($y=0;$y<8;$y++){
        $v=0;$last=0;
        for($x=0;$x<9;$x++){
            $c=imagecolorat($tiny,$x,$y);
            $l=($c>>16)*3+(($c>>8)&255)*6+($c&255);
            if($x)$v=($v<<1)|(int)($l>$last);
            $last=$l;
        }
        $bits.=sprintf('%02x',$v);
    }
    return count(array_unique(str_split($bits)))<3?'':$bits.'-'.round(100*$info[0]/$info[1]);
}
function sb_care_case($rel){
    if(!sb_care_relative($rel))return '';
    $base=realpath(wp_get_upload_dir()['basedir']);
    if(!$base)return '';
    $dir=dirname($rel)==='.'?'':dirname($rel).'/';
    foreach(explode('/',rtrim($dir,'/')) as $part){
        if($part==='')continue;
        $base.='/'.$part;
        if(is_link($base)||!is_dir($base))return '';
    }
    if(PHP_OS_FAMILY!=='Windows'&&!is_readable($base))return '';
    $name=wp_basename($rel);$match='';
    foreach(new \DirectoryIterator($base) as $entry){
        if(strcasecmp($name,$entry->getFilename())!==0)continue;
        if($match!==''||$entry->isLink()||!$entry->isFile())return '';
        $match=$dir.$entry->getFilename();
    }
    return $match;
}
function sb_care_candidate($path){
    if(!is_string($path)||strlen($path)>2048)return '';
    $dir=wp_get_upload_dir();
    $base=trailingslashit(wp_normalize_path($dir['basedir']));
    $path=wp_normalize_path($path);
    if(str_starts_with($path,$base))$path=substr($path,strlen($base));
    if(str_starts_with($path,trailingslashit($dir['baseurl'])))$path=substr($path,strlen(trailingslashit($dir['baseurl'])));
    $found=[];
    for($i=0;$i<3;$i++){
        if(sb_care_local($path))$found[$path]=true;
        if(!str_contains($path,'%')||preg_match('~%(?:2f|5c|00)~i',$path))break;
        $path=rawurldecode($path);
    }
    return count($found)===1?array_key_first($found):'';
}
function sb_care_missing_copy($record,$name,$info,$main){
    if($info['mime']==='image/jpeg')return sb_webp_missing_size($record,$name,$info);
    if($info['mime']!=='image/png'||isset($record['backups'][$name])||empty($record['aliases'][$name]))return false;
    $stem=pathinfo($main,PATHINFO_FILENAME);
    if(!preg_match('/^'.preg_quote($stem,'/').'-([1-9]\d{0,5})x([1-9]\d{0,5})\.png$/iD',$name,$d)||sb_png_animated($main))return false;
    $w=(int)$d[1];$h=(int)$d[2];
    if($w>=$info[0]||$h>=$info[1]||!sb_ratio_ok(['width'=>$info[0],'height'=>$info[1]],$w,$h))return false;
    $registered=wp_get_registered_image_subsizes();
    foreach($record['aliases'][$name] as $alias){
        $size=$record['meta']['sizes'][$alias];
        if(!empty($registered[$alias]['crop'])||!empty($size['crop'])||($size['mime-type']??'')!=='image/png'
            ||($size['width']??null)!==$w||($size['height']??null)!==$h)return false;
    }
    return [$w,$h];
}
function sb_care_media($id,&$plans=[],$rules=null){
    sb_care_permission($id);
    sb_care_guard(get_post_type($id)==='attachment'&&get_post_field('post_status',$id,'raw')==='inherit','protected');
    $raw=get_post_meta($id,'_wp_attached_file',true);
    $meta=get_post_meta($id,'_wp_attachment_metadata',true);
    $has=metadata_exists('post',$id,'_wp_attachment_metadata');
    $m=is_array($meta)?$meta:[];
    $row=['id'=>$id,'type'=>'media','name'=>is_string($raw)?wp_basename($raw):'#'.$id,'findings'=>[],'actions'=>[]];
    $issues=&$row['findings'];
    $local=sb_care_local($raw);
    $rel=$local?$raw:sb_care_candidate($raw);
    if(!$rel||(PHP_OS_FAMILY==='Windows'&&$local&&wp_basename($local)!==wp_basename($raw))){
        $rel=sb_care_case($raw)?:($local&&PHP_OS_FAMILY==='Windows'?substr(wp_normalize_path($local),strlen(trailingslashit(wp_normalize_path(realpath(wp_get_upload_dir()['basedir']))))):$rel);
    }
    if(!$local&&$rel)$local=sb_care_local($rel);
    if(!$local||!@filesize($local)){
        $issues[]=$local?'zero':'missing';
        return $row;
    }
    $info=sb_care_picture($local);
    if(!$info){$issues[]='damaged';return $row;}
    $mime=$info['mime'];
    $hash=hash_file('sha256',$local);

    if(!sb_webp_unique_meta($id)||!$hash){$issues[]='ambiguous';return $row;}
    if(!current_user_can('delete_post',$id)){$issues[]='protected';return $row;}
    if(!sb_care_fits($info))$issues[]='memory';
    if($mime==='image/jpeg'&&function_exists('exif_read_data')&&@filesize($local)<33554432){
        $exif=@exif_read_data($local,'IFD0');
        if((int)($exif['Orientation']??1)>1)$issues[]='rotate';
    }
    $old=sb_care_snapshot($id);
    $base=['old'=>$old,'source'=>$rel,'hash'=>$hash];
    if(($mime!==wp_check_filetype($rel)['type'])||$old['mime']!==$mime){
        $issues[]='format';$row['format']=$mime;
        if($mime===wp_check_filetype($rel)['type']&&$raw===$rel&&$old['mime']!==$mime&&($m['file']??'')===$rel){
            sb_care_offer($row,$plans,'mime',$base+['next'=>array_replace($old,['mime'=>$mime])]);
        }
        return $row;
    }
    if($raw!==$rel){
        $issues[]='path';$row['target']=$rel;
        $same=sb_care_local($raw);
        if(is_string($raw)&&is_array($meta)&&in_array($m['file']??null,[$raw,$rel],true)
            &&sb_media_matches($local,$m)&&(!$same||$same===$local)){
            try{sb_webp_check_paths([$local],$id);}catch(\Throwable $e){$issues[]='ambiguous';return $row;}
            $next=$old;$next['rel']=$next['meta']['file']=$rel;
            sb_care_offer($row,$plans,'path',$base+['next'=>$next]);
        }
        return $row;
    }
    $record=sb_media_record($id);
    $rules??=sb_storage_rules();
    if(!$issues&&sb_care_sizes_offer($row,$plans,$base,$record,$info,$rules))return $row;
    if(($has&&!is_array($meta))||!is_array($m['sizes']??[])||isset($record['issues']['overlap'])
        ||(isset($m['file'])&&$m['file']!==$rel)){
        $issues[]='metadataConflict';return $row;
    }
    $new=$m;
    $new['file']=$rel;$new['width']=$info[0];$new['height']=$info[1];
    if(!$has)$new['sizes']=[];
    $dir=dirname($rel)==='.'?'':dirname($rel).'/';
    $broken=[];$variantHashes=[];
    foreach($record['files'] as $path=>$kind){
        if($kind==='main')continue;
        $name=wp_basename($path);$file=sb_care_local($dir.$name);$actual=sb_care_picture($file);
        $aliases=$record['aliases'][$name]??[];
        if(!$actual){
            if($kind==='variants'&&($dim=sb_care_missing_copy($record,$name,$info,$local))
                &&(!$file||!@filesize($file)||!@wp_getimagesize($file)))$broken[$name]=$dim;
            else $issues[]='missingCopy';
            continue;
        }
        foreach($aliases as $alias){
            if(!is_array($new['sizes'][$alias]??null))continue;
            if(($new['sizes'][$alias]['mime-type']??$actual['mime'])!==$actual['mime']){$issues[]='format';continue;}
            if((int)($m['sizes'][$alias]['width']??0)!==$actual[0]||(int)($m['sizes'][$alias]['height']??0)!==$actual[1]){
                $new['sizes'][$alias]['width']=$actual[0];$new['sizes'][$alias]['height']=$actual[1];
                $variantHashes[$dir.$name]=hash_file('sha256',$file);
            }
        }
    }
    if($new!==$meta)$issues[]='metadata';
    if($broken)$issues[]='broken';
    if(!$has||$new!==$meta||$broken ){
        try{sb_webp_check_paths(array_values(array_unique(array_merge([$local],array_keys($record['files'])))),$id);}
        catch(\Throwable $e){
            $issues[]=$e->getMessage()==='shared'?'shared':'ambiguous';
            return $row;
        }
    }
    if($new!==$meta){
        $next=$old;$next['exists']=true;$next['meta']=$new;
        sb_care_offer($row,$plans,'metadata',$base+['next'=>$next,'variants'=>$variantHashes]);
    }elseif($broken&&!in_array('rotate',$issues,true)&&sb_care_fits($info)){
        sb_care_offer($row,$plans,'rebuild',$base+['broken'=>$broken,'aliases'=>$record['aliases']]);

    }
    if(!$row['actions']&&!$issues&&$record['issues'])$issues[]='metadataConflict';
    $row['findings']=array_values(array_unique($issues));
    return $row;
}
function sb_conversion_mime($path){
    return preg_match('/\.png$/iD',$path)?'image/png':'image/jpeg';
}
function sb_webp_missing_size($record,$file,$mainSize){
    if(isset($record['backups'][$file])||empty($record['aliases'][$file]))return false;
    $name=preg_replace('/\.(?:jpe?g|png)$/iD','',wp_basename($record['main']));
    if(!preg_match('/^(.+)-([1-9]\d{0,5})x([1-9]\d{0,5})\.(?:jpe?g|png)$/iD',$file,$match)
        ||!in_array($match[1],[$name,preg_replace('/-scaled$/D','',$name)],true))return false;
    $w=(int)$match[2];$h=(int)$match[3];
    if($w>=$mainSize[0]||$h>=$mainSize[1]||(int)round($mainSize[0]*$h/$mainSize[1])!==$w)return false;
    $registered=wp_get_registered_image_subsizes();
    foreach($record['aliases'][$file] as $alias){
        $size=$record['meta']['sizes'][$alias];
        if(!is_numeric($size['width']??null)||!is_numeric($size['height']??null))return false;
        if(!empty($registered[$alias]['crop'])||!empty($size['crop'])||sb_conversion_mime($file)!==$mainSize['mime']||($size['mime-type']??$mainSize['mime'])!==$mainSize['mime']
            ||(string)($size['width']??'')!==$match[2]||(string)($size['height']??'')!==$match[3])return false;
    }
    return [$w,$h];
}
function sb_care_urls($text){
    if(!is_string($text))return [];
    $text=str_replace(['\/','\u002F','&quot;'],['/','/','"'],$text);
    preg_match_all('~(?:https?://|//|/)[^\s<>"\'()\\\\,]{1,2048}?\.(?:jpe?g|png|gif|webp|avif|svg)(?:\?[^\s<>"\'()\\\\,]*)?(?=[\s<>"\'()\\\\,]|$)~i',$text,$hits);
    return array_unique($hits[0]);
}
function sb_care_refs($id,&$plans=[]){
    sb_care_permission($id);
    $p=get_post($id);
    sb_care_guard($p&&$p->post_type!=='attachment'&&$p->post_type!=='revision','protected');
    $row=['id'=>$id,'name'=>wp_strip_all_tags($p->post_title)?:'#'.$id,'type'=>'post','links'=>[],'actions'=>[],'findings'=>[]];
    // Restrict parsing before constructing the HTML processor. Never apply
    // replacements to a document for which only a partial review is possible.
    if(strlen($p->post_content)>2097152){$row['findings'][]='partial';return $row;}
    $sections=['content'=>$p->post_content,'excerpt'=>$p->post_excerpt];
    $ids=[(int)get_post_thumbnail_id($id)];
    $gallery=get_post_meta($id,'_product_image_gallery',true);
    if(is_string($gallery))$ids=array_merge($ids,array_map('intval',explode(',',$gallery)));
    foreach(array_unique(array_filter($ids)) as $media)if(get_post_type($media)!=='attachment')$row['links'][]=['field'=>'ID','url'=>'#'.$media,'reason'=>'missing'];
    // A keyless read returns the raw, already-primed meta strings. Avoid
    // unserializing builder fields or running a second query per post.
    $count=0;
    foreach(get_post_meta($id) as $key=>$values){
        if(in_array($key,['_sbm_care_links','_sb_care_links','_edit_lock','_edit_last'],true))continue;
        foreach($values as $text){
            if(!is_string($text)||!preg_match('/uploads|http|image/i',$text))continue;
            if($count>=100){$row['findings'][]='partial';break 2;}
            $sections[$key.' '.$count++]=$text;
        }
    }
    $base=trailingslashit(wp_get_upload_dir()['baseurl']);
    $folder=wp_parse_url($base,PHP_URL_PATH);$host=wp_parse_url($base,PHP_URL_HOST);
    $map=[];$existing=get_post_meta($id,'_sbm_care_links',true);
    $tags=new \WP_HTML_Tag_Processor($p->post_content);$safe=[];
    while($tags->next_tag()){
        if(!in_array($tags->get_tag(),['IMG','SOURCE'],true))continue;
        foreach(['src','data-src','data-lazy-src','srcset','data-srcset','data-lazy-srcset'] as $attr){
            $s=$tags->get_attribute($attr);
            if(is_string($s))foreach(preg_split('/[\s,]+/',$s) as $v)$safe[$v]=true;
        }
    }
    $seen=[];
    foreach($sections as $field=>$text){
        if(!is_string($text))continue;
        if(strlen($text)>2097152){$row['findings'][]='partial';$text=substr($text,0,2097152);}
        foreach(sb_care_urls($text) as $url){
            if(isset($seen[$url]))continue;
            $seen[$url]=true;
            if(count($seen)>500){$row['findings'][]='partial';break 2;}
            $path=wp_parse_url($url,PHP_URL_PATH);
            if(!is_string($path)||!$folder||!str_starts_with($path,$folder))continue;
            $domain=wp_parse_url($url,PHP_URL_HOST);
            $rel=substr($path,strlen($folder));
            $local=sb_care_candidate($rel);
            $valid=$local&&sb_care_picture(sb_care_local($local));
            if(str_ends_with(strtolower($path),'.svg'))continue;
            $old=$domain&&strcasecmp($domain,$host)!==0;
            $http=str_starts_with($url,'http://')&&str_starts_with($base,'https://');
            if(!$old&&!$http&&$valid&&rawurldecode($rel)===$local)continue;
            $next=$valid?$base.implode('/',array_map('rawurlencode',explode('/',$local))):'';
            if($next&&is_array($existing)&&($existing[$url]??null)===$next)continue;
            $can=$next&&$field==='content'&&isset($safe[$url])&&!str_contains($url,'?')&&!metadata_exists('post',$id,'_sbm_care_links');
            if($can)$map[$url]=$next;
            $row['links'][]=['field'=>$field,'url'=>strtok($url,'?'),'reason'=>$old?'domain':($http?'http':($valid?'path':'missing')),'target'=>$can?$next:''];
        }
    }
    if(in_array('partial',$row['findings'],true)){
        $map=[];
        foreach($row['links'] as &$item)$item['target']='';
        unset($item);
    }
    if($map)sb_care_offer($row,$plans,'links',['map'=>$map,'stamp'=>hash('sha256',$p->post_content)]);
    return $row;
}
