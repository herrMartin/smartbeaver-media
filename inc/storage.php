<?php
namespace SmartBeaverMedia;
defined('ABSPATH')||exit;

/**
 * Site-scoped storage for operations the public WordPress APIs cannot perform
 * atomically. No caller-supplied SQL, table names or user IDs for authorization.
 * A new instance resolves the CURRENT site's tables after switch_to_blog().
 * The live read paths (ownership, deletion, recovery) never reuse cached answers.
 */
function sb_storage(): SB_Site_Storage {
    global $wpdb;
    return new SB_Site_Storage($wpdb);
}

final class SB_Site_Storage {
    private const LOCKS=[
        'sbm_care_lease',
    ];

    public function __construct(private \wpdb $connection){}

    public function claim(string $key,string $value): bool {
        if(!in_array($key,self::LOCKS,true)||$value==='')return false;
        // A duplicate must not update a competing request's lock.
        $written=$this->connection->query($this->connection->prepare(
            "INSERT IGNORE INTO %i (option_name,option_value,autoload) VALUES (%s,%s,'off')",
            $this->connection->options,$key,$value
        ));
        wp_cache_delete_multiple([$key,'notoptions'],'options');
        if($written===false)throw new \RuntimeException('write');
        return $written===1;
    }

    public function release(string $key,string $stamp): bool {
        if(!in_array($key,self::LOCKS,true)||$stamp==='')return false;
        // Collations are often case insensitive. Require the exact owner token.
        $gone=$this->connection->query($this->connection->prepare(
            'DELETE FROM %i WHERE option_name=%s AND HEX(option_value)=HEX(%s)',
            $this->connection->options,$key,$stamp
        ));
        wp_cache_delete($key,'options');
        return $gone===1;
    }

    public function updateMime(int $id,string $expected,string $next): bool {
        if($id<1||$next===''||$expected===$next)return false;
        $changed=$this->connection->update($this->connection->posts,['post_mime_type'=>$next],
            ['ID'=>$id,'post_type'=>'attachment','post_mime_type'=>$expected]);
        clean_post_cache($id);
        return $changed===1;
    }

    public function fillEmptyMetadata(int $id,$previous,$replacement): bool {
        if($id<1||!empty($previous)||!is_array($replacement))return false;
        $changed=$this->connection->query($this->connection->prepare(
            'UPDATE %i SET meta_value=%s WHERE post_id=%d AND meta_key=%s AND HEX(meta_value)=HEX(%s)',
            $this->connection->postmeta,maybe_serialize($replacement),$id,'_wp_attachment_metadata',maybe_serialize($previous)
        ));
        wp_cache_delete($id,'post_meta');
        return $changed===1;
    }
    public function journalKeys(string $prefix,?int $offset=null): array {
        if(!preg_match('/^sbm_restore_[a-zA-Z0-9]{20}_$/D',$prefix)&&$prefix!=='sbm_care_log_'.get_current_user_id().'_')throw new \RuntimeException('invalid');
        $key=md5(serialize([$this->connection->options,$prefix,$offset,wp_cache_get_last_changed('sbm_journals')]));
        $keys=wp_cache_get($key,'sbm_journals');
        if(is_array($keys))return $keys;
        if($offset===null){
            $keys=$this->connection->get_col($this->connection->prepare(
                'SELECT option_name FROM %i WHERE option_name LIKE %s ORDER BY option_id',
                $this->connection->options,$this->connection->esc_like($prefix).'%'
            ));
        }else{
            $keys=$this->connection->get_col($this->connection->prepare(
                'SELECT option_name FROM %i WHERE option_name LIKE %s ORDER BY option_id DESC LIMIT 50 OFFSET %d',
                $this->connection->options,$this->connection->esc_like($prefix).'%',max(0,(int)$offset)
            ));
        }
        if(!is_array($keys)||$this->connection->last_error)throw new \RuntimeException('read');
        if(count($keys)<=1000)wp_cache_set($key,$keys,'sbm_journals',60);
        return $keys;
    }

    // Maintenance walks use an ID cursor and an upper bound to avoid shifting
    // pages while authors publish new material. Do not retain scan cursors.
    public function postStats(): array {
        $stats=$this->connection->get_row($this->connection->prepare(
            "SELECT COUNT(*) AS total,COALESCE(MAX(ID),0) AS last_id FROM %i
             WHERE post_type NOT IN ('attachment','revision','customize_changeset','oembed_cache')
             AND post_status NOT IN ('auto-draft','trash')",$this->connection->posts
        ));
        if($this->connection->last_error||!$stats)throw new \RuntimeException('read');
        return [(int)$stats->total,(int)$stats->last_id];
    }

    // Keyset paging keeps the cost of the final page independent of its offset.
    public function cleanupStats(): array {
        $db=$this->connection;
        $stats=$db->get_row($db->prepare(
            "SELECT COUNT(*) AS total,COALESCE(MAX(ID),0) AS last_id FROM %i
             WHERE post_type='attachment' AND post_status='inherit' AND post_mime_type LIKE %s",$db->posts,'image/%'
        ));
        if($db->last_error||!$stats)throw new \RuntimeException('read');
        return [(int)$stats->total,(int)$stats->last_id];
    }

    public function cleanupImages(int $cursor,int $end,int $limit): array {
        if($cursor<0||$end<$cursor||$limit<1||$limit>250)throw new \RuntimeException('read');
        $db=$this->connection;
        $ids=$db->get_col($db->prepare(
            "SELECT ID FROM %i WHERE ID>%d AND ID<=%d AND post_type='attachment'
             AND post_status='inherit' AND post_mime_type LIKE %s ORDER BY ID LIMIT %d",
            $db->posts,$cursor,$end,'image/%',$limit
        ));
        if($db->last_error||!is_array($ids))throw new \RuntimeException('read');
        return array_map('intval',$ids);
    }

    // Match several files in one round trip. Only the owner's standard file
    // map and private maintenance records are exempt. Other owners count as use.
    public function cleanupLinks(array $files): array {
        $db=$this->connection;$blocked=[];
        foreach(array_chunk($files,24,true) as $group){
            $parts=[];$args=[];
            foreach($group as $i=>[$owner,$name]){
                if(!is_int($i)||$owner<1||!sb_media_filename($name))throw new \RuntimeException('invalid');
                foreach(array_unique([$name,rawurlencode($name)]) as $needle){
                    $parts[]='SELECT %d AS num, %d AS owner_id, %s AS pattern';
                    array_push($args,$i,$owner,'%'.$db->esc_like($needle).'%');
                }
            }
            $skip=[];
            foreach(['_transient_','_site_transient_','sbm_care_log_','sbm_care_rows_','sbm_cleanup_'] as $prefix)
                $skip[]=$db->esc_like($prefix).'%';
            $matches=$db->get_col($db->prepare(
                "SELECT DISTINCT n.num FROM (".implode(' UNION ALL ',$parts).") n WHERE
                 EXISTS (SELECT 1 FROM %i WHERE post_type<>'revision' AND (post_content LIKE n.pattern OR post_excerpt LIKE n.pattern))
                 OR EXISTS (SELECT 1 FROM %i WHERE (post_id<>n.owner_id OR meta_key NOT IN
                    ('_wp_attached_file','_wp_attachment_metadata','_wp_attachment_backup_sizes')) AND meta_value LIKE n.pattern)
                 OR EXISTS (SELECT 1 FROM %i WHERE option_name NOT LIKE %s AND option_name NOT LIKE %s
                    AND option_name NOT LIKE %s AND option_name NOT LIKE %s AND option_name NOT LIKE %s AND option_value LIKE n.pattern)
                 OR EXISTS (SELECT 1 FROM %i WHERE meta_value LIKE n.pattern)
                 OR EXISTS (SELECT 1 FROM %i WHERE meta_value LIKE n.pattern)
                 OR EXISTS (SELECT 1 FROM %i WHERE comment_content LIKE n.pattern)",
                array_merge($args,[$db->posts,$db->postmeta,$db->options],$skip,[$db->termmeta,$db->usermeta,$db->comments])
            ));
            if($db->last_error||!is_array($matches))throw new \RuntimeException('read');
            foreach($matches as $i)$blocked[(int)$i]=true;
        }
        return $blocked;
    }

    public function scanPosts(int $cursor,int $end,int $limit): array {
        if($cursor<0||$end<$cursor||$limit<1||$limit>500)throw new \RuntimeException('read');
        $ids=$this->connection->get_col($this->connection->prepare(
            "SELECT ID FROM %i WHERE ID>%d AND ID<=%d
             AND post_type NOT IN ('attachment','revision','customize_changeset','oembed_cache')
             AND post_status NOT IN ('auto-draft','trash') ORDER BY ID LIMIT %d",
            $this->connection->posts,$cursor,$end,$limit
        ));
        if($this->connection->last_error||!is_array($ids))throw new \RuntimeException('read');
        return array_map('intval',$ids);
    }

    public function mediaOwners(array $names,int $exclude=0,int $cursor=0,int $limit=100): array {
        if(!$names||count($names)>32||$exclude<0||$cursor<0||$limit<1||$limit>100)throw new \RuntimeException('ambiguous');
        $patterns=[];
        foreach($names as $name){
            if(!is_string($name)||$name===''||str_contains($name,"\0"))throw new \RuntimeException('ambiguous');
            $patterns[]='%'.$this->connection->esc_like($name).'%';
        }
        $ids=$this->connection->get_col($this->connection->prepare(
            "SELECT DISTINCT post_id FROM %i WHERE post_id<>%d AND post_id>%d
             AND meta_key IN ('_wp_attached_file','_wp_attachment_metadata','_wp_attachment_backup_sizes')
             AND (".implode(' OR ',array_fill(0,count($patterns),'meta_value LIKE %s')).")
             ORDER BY post_id LIMIT %d",
            array_merge([$this->connection->postmeta,$exclude,$cursor],$patterns,[$limit])
        ));
        if($this->connection->last_error||!is_array($ids))throw new \RuntimeException('ambiguous');
        return array_map('intval',$ids);
    }
    public function hasUsage($term,int $id,bool $number,bool $font): bool {
        if($id<0||(!is_int($term)&&!is_string($term))||(string)$term==='')return true;
        $pattern=$number?'(^|[^0-9])'.intval($term).'([^0-9]|$)':'%'.$this->connection->esc_like((string)$term).'%';
        // One fresh statement checks every source of references at the same
        // instant. Never reuse a previous negative result before deleting a file.
        $used=$this->connection->get_var($this->connection->prepare(
            "SELECT CASE
            WHEN EXISTS (SELECT 1 FROM %i WHERE ID<>%d AND post_type<>'revision'
                AND (%d=0 OR post_type NOT IN ('wp_font_face','wp_font_family'))
                AND (CASE WHEN %d=1 THEN post_content REGEXP %s OR post_excerpt REGEXP %s
                         ELSE post_content LIKE %s OR post_excerpt LIKE %s END)) THEN 1
            WHEN EXISTS (SELECT 1 FROM %i WHERE post_id<>%d AND (%d=0 OR meta_key<>'_wp_font_face_file')
                AND meta_key NOT IN ('_edit_lock','_edit_last')
                AND (%d=0 OR meta_key NOT IN ('_wp_attachment_metadata','_wp_attachment_backup_sizes'))
                AND (CASE WHEN %d=1 THEN meta_value REGEXP %s ELSE meta_value LIKE %s END)) THEN 1
            WHEN EXISTS (SELECT 1 FROM %i WHERE option_name NOT LIKE %s AND option_name NOT LIKE %s
                AND option_name NOT IN ('sbm_local_faces','hs_local_faces')
                AND option_name NOT LIKE %s AND option_name NOT LIKE %s
                AND (CASE WHEN %d=1 THEN option_value REGEXP %s ELSE option_value LIKE %s END)) THEN 1
            WHEN EXISTS (SELECT 1 FROM %i WHERE (CASE WHEN %d=1 THEN meta_value REGEXP %s ELSE meta_value LIKE %s END)) THEN 1
            WHEN EXISTS (SELECT 1 FROM %i WHERE (CASE WHEN %d=1 THEN meta_value REGEXP %s ELSE meta_value LIKE %s END)) THEN 1
            ELSE 0 END",
            $this->connection->posts,$id,(int)$font,(int)$number,$pattern,$pattern,$pattern,$pattern,
            $this->connection->postmeta,$id,(int)$font,(int)$number,(int)$number,$pattern,$pattern,
            $this->connection->options,$this->connection->esc_like('_transient_').'%',$this->connection->esc_like('_site_transient_').'%',$this->connection->esc_like('sbm_cleanup_').'%',$this->connection->esc_like('sbm_job_').'%', (int)$number,$pattern,$pattern,
            $this->connection->termmeta,(int)$number,$pattern,$pattern,
            $this->connection->usermeta,(int)$number,$pattern,$pattern
        ));
        return $this->connection->last_error!==''||(string)$used!=='0';
    }

    public function referencesFile(string $file,int $id): bool {
        $name=wp_basename($file);
        if($name===''||$id<0)return true;
        foreach(array_unique([$name,rawurlencode($name)]) as $needle){
            $like='%'.$this->connection->esc_like($needle).'%';
            $linked=$this->connection->get_var($this->connection->prepare(
                "SELECT EXISTS(SELECT 1 FROM %i WHERE post_type<>'revision' AND (post_content LIKE %s OR post_excerpt LIKE %s))
                  OR EXISTS(SELECT 1 FROM %i WHERE (post_id<>%d OR meta_key NOT IN ('_wp_attached_file','_wp_attachment_metadata','_wp_attachment_backup_sizes')) AND meta_value LIKE %s)",
                $this->connection->posts,$like,$like,$this->connection->postmeta,$id,$like
            ));
            if($this->connection->last_error!==''||(string)$linked!=='0')return true;
        }
        return false;
    }
}
function sb_claim_lease($key,$value){
    return sb_storage()->claim($key,$value);
}
function sb_release_lease($key,$stamp){
    return sb_storage()->release($key,$stamp);
}
// A list of names is reusable; check access and verify the actual journal
// against the current data every time it is consumed.
function sb_journal_changed($key){
    if(str_starts_with($key,'sbm_care_log_')||str_starts_with($key,'sbm_restore_'))
        wp_cache_set_last_changed('sbm_journals');
}
add_action('added_option',__NAMESPACE__.'\sb_journal_changed');
add_action('deleted_option',__NAMESPACE__.'\sb_journal_changed');
function sb_journal_keys($prefix,$offset=null){
    return sb_storage()->journalKeys($prefix,$offset);
}
function sb_care_locked($callback){
    sb_care_permission();
    $key='sbm_care_lease';$stamp=time().'-'.wp_generate_password(14,false);
    $prior=get_option($key);
    if($prior&&is_string($prior)&&(int)$prior<time()-max(300,(int)ini_get('max_execution_time')+60)){
        sb_release_lease($key,$prior);
    }
    sb_care_guard(sb_claim_lease($key,$stamp),'busy');
    // A shutdown may skip finally. Release only this request's exact token.
    $owned=true;
    register_shutdown_function(static function()use(&$owned,$key,$stamp){
        if($owned)try{sb_release_lease($key,$stamp);}catch(\Throwable $ignored){}
    });
    try{return $callback();}
    finally{
        sb_release_lease($key,$stamp);
        $owned=false;
    }
}
