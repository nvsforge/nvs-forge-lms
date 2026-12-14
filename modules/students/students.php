<?php
if (!defined('ABSPATH')) exit;
add_action('admin_menu', function(){
    add_submenu_page('forge-lms', __('Students','nvs-forge-lms'), __('Students','nvs-forge-lms'), 'manage_options', 'forge-students', 'forge_students_overview');
}, 6);
function forge_students_overview(){
    if (!current_user_can('manage_options')) return;
    $verified = isset($_GET['_forge_students_nonce']) && is_string($_GET['_forge_students_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_forge_students_nonce'])), 'forge_students_filter');
    $search = $verified && isset($_GET['s']) && is_string($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
    $course = $verified && isset($_GET['course']) && is_string($_GET['course']) ? absint(wp_unslash($_GET['course'])) : 0;
    $page = $verified && isset($_GET['paged']) && is_string($_GET['paged']) ? max(1,absint(wp_unslash($_GET['paged']))) : 1;
    $student = $verified && isset($_GET['student']) && is_string($_GET['student']) ? absint(wp_unslash($_GET['student'])) : 0;
    $attempt_page = $verified && isset($_GET['attempt_page']) && is_string($_GET['attempt_page']) ? max(1,absint(wp_unslash($_GET['attempt_page']))) : 1;
    $courses = forge_enrollment_courses();
    $steps = [];
    foreach ((array)get_option(NVS_Forge_Course_Progress::CONFIG,[]) as $config) {
        $cid = absint($config['parent'] ?? 0);
        if (!isset($courses[$cid]) || isset($steps[$cid])) continue;
        $steps[$cid] = [];
        foreach ((array)($config['steps'] ?? []) as $id) {
            $p = get_post(absint($id));
            if ($p && $p->post_type === 'page' && $p->post_status === 'publish' && ((int)$p->ID === $cid || in_array($cid,array_map('intval',get_post_ancestors($p)),true))) $steps[$cid][$p->ID] = $p;
        }
    }
    $base=add_query_arg(['page'=>'forge-students','s'=>$search,'course'=>$course,'_forge_students_nonce'=>wp_create_nonce('forge_students_filter'),'paged'=>$page],admin_url('admin.php'));
    if ($student && ($u=get_userdata($student))) {
        echo '<div class="wrap"><p><a href="'.esc_url($base).'">'.esc_html__('Back to students','nvs-forge-lms').'</a></p><h1>'.esc_html($u->display_name).'</h1><p>'.esc_html($u->user_email).'</p><h2>'.esc_html__('Course Progress','nvs-forge-lms').'</h2><table class="widefat striped"><thead><tr>';
        foreach ([__('Course','nvs-forge-lms'),__('Lessons completed','nvs-forge-lms'),__('Course progress','nvs-forge-lms')] as $h) echo '<th scope="col">'.esc_html($h).'</th>';
        echo '</tr></thead><tbody>';
        $ids=forge_students_enrolled_ids($u->ID,$courses);
        foreach ($ids as $id) {
        $list=$steps[$id]??[]; $total=count($list); $done=0;
        $raw=get_user_meta($u->ID,NVS_Forge_Course_Progress::META,true); $key='course_'.$id;
        if (is_array($raw)&&array_key_exists($key,$raw)) $done=count(array_intersect(array_keys($list),array_map('intval',(array)$raw[$key])));
        echo '<tr><td>'.esc_html(get_the_title($id)).'</td><td>'.esc_html($total?$done.' / '.$total:'—').'</td><td>';
        if ($total) { $percent=(int)round(100*$done/$total); echo '<progress max="100" value="'.esc_attr((string)$percent).'" aria-label="'.esc_attr__('Course progress','nvs-forge-lms').'"></progress> '.esc_html($percent.'%'); }
        else echo esc_html__('Not configured','nvs-forge-lms');
        echo '</td></tr>';
    }
        if (!$ids) echo '<tr><td colspan="3">'.esc_html__('No matching enrollments.','nvs-forge-lms').'</td></tr>';
        echo '</tbody></table><h2>'.esc_html__('Quiz Results','nvs-forge-lms').'</h2>';
        if (isset($_GET['forge_deleted']) && $verified && is_string($_GET['forge_deleted'])) {
            /* translators: %d: Number of deleted quiz results. */
            echo '<div class="notice notice-info inline"><p>'.esc_html(sprintf(__('%d quiz results deleted.','nvs-forge-lms'),absint(wp_unslash($_GET['forge_deleted'])))).'</p></div>';
        }
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" id="forge-delete-results">';
        wp_nonce_field('forge_delete_results_'.$student,'forge_delete_nonce');
        echo '<input type="hidden" name="action" value="forge_delete_results"><input type="hidden" name="student" value="'.esc_attr((string)$student).'"><table class="widefat striped"><thead><tr><td class="check-column"><input type="checkbox" id="forge-select-results" aria-label="'.esc_attr__('Select all results','nvs-forge-lms').'"></td>';

        foreach ([__('Course','nvs-forge-lms'),__('Quiz','nvs-forge-lms'),__('Lesson','nvs-forge-lms'),__('Score','nvs-forge-lms'),__('Date','nvs-forge-lms'),__('Actions','nvs-forge-lms')] as $h) echo '<th scope="col">'.esc_html($h).'</th>';
        echo '</tr></thead><tbody>';
        $attempts=forge_students_attempts($student); $pages=max(1,(int)ceil(count($attempts)/25)); $attempt_page=min($attempt_page,$pages);
        foreach (array_slice($attempts,($attempt_page-1)*25,25) as $a) {
            echo '<tr><th scope="row" class="check-column"><input type="checkbox" name="attempts[]" value="'.esc_attr((string)$a['mid']).'" aria-label="'.esc_attr__('Select result','nvs-forge-lms').'"></th><td>'.esc_html($a['course']?get_the_title($a['course']):__('Other quizzes','nvs-forge-lms')).'</td><td>'.esc_html(get_the_title($a['quiz'])).'</td><td>'.esc_html(get_the_title($a['page'])).'</td><td>'.esc_html($a['score'].' / '.$a['total'].' ('.$a['percent'].'%)').'</td><td>'.esc_html(wp_date(get_option('date_format'),(int)$a['date'])).'</td><td><button type="submit" class="button-link-delete" name="single_attempt" value="'.esc_attr((string)$a['mid']).'">'.esc_html__('Delete','nvs-forge-lms').'</button></td></tr>'; 
        }
        if (!$attempts) echo '<tr><td colspan="7">'.esc_html__('No quiz attempts yet.','nvs-forge-lms').'</td></tr>';
        echo '</tbody></table>';
        if ($attempts) echo '<p><button type="submit" class="button">'.esc_html__('Delete selected results','nvs-forge-lms').'</button></p>';
        echo '</form>';
        echo wp_kses_post(paginate_links(['base'=>str_replace('999999','%#%',add_query_arg(['student'=>$student,'attempt_page'=>999999],$base)),'format'=>'','current'=>$attempt_page,'total'=>$pages]));
        echo '</div>'; return;
    }
    echo '<div class="wrap"><h1>'.esc_html__('Students','nvs-forge-lms').'</h1><p>'.esc_html__('View student course progress and quiz results.','nvs-forge-lms').'</p><form class="forge-student-filters" method="get" action="'.esc_url(admin_url('admin.php')).'">';
    wp_nonce_field('forge_students_filter','_forge_students_nonce',false);
    echo '<input type="hidden" name="page" value="forge-students"><label for="forge-student-search">'.esc_html__('Student name or email','nvs-forge-lms').'</label> <input id="forge-student-search" type="search" name="s" value="'.esc_attr($search).'"> <label for="forge-student-course">'.esc_html__('Course','nvs-forge-lms').'</label> <select id="forge-student-course" name="course"><option value="0">'.esc_html__('All courses','nvs-forge-lms').'</option>';
    foreach ($courses as $id=>$c) echo '<option value="'.esc_attr((string)$id).'" '.selected($course,$id,false).'>'.esc_html(get_the_title($id)).'</option>';
    echo '</select> <button class="button">'.esc_html__('Filter','nvs-forge-lms').'</button></form>';
    $rows=[]; $count=0; $offset=($page-1)*25;
    for ($batch=0;;$batch++) {
        $users=get_users(['number'=>100,'offset'=>$batch*100,'orderby'=>['display_name'=>'ASC','ID'=>'ASC'],'count_total'=>false]);
        foreach ($users as $u) {
            $name=trim($u->first_name.' '.$u->last_name);
            if ($search!=='' && stripos($u->display_name,$search)===false && stripos($name,$search)===false && stripos($u->user_login,$search)===false && stripos($u->user_email,$search)===false) continue;
            $ids=forge_students_enrolled_ids($u->ID,$courses);
            if ($course && !in_array($course,$ids,true)) continue;
            if (!$ids && !get_user_meta($u->ID,'_forge_quiz_attempt',false)) continue;
            if ($count >= $offset && count($rows)<25) $rows[]=[$u,count($ids)];
            $count++;
        }
        if (count($users)<100) break;
    }
    echo '<table class="widefat striped" style="margin-top:12px"><thead><tr>';
    foreach ([__('Student','nvs-forge-lms'),__('Email','nvs-forge-lms'),__('Courses','nvs-forge-lms')] as $h) echo '<th scope="col">'.esc_html($h).'</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as [$u,$n]) echo '<tr><td><strong><a href="'.esc_url(add_query_arg('student',$u->ID,$base)).'">'.esc_html($u->display_name).'</a></strong></td><td>'.esc_html($u->user_email).'</td><td>'.esc_html((string)$n).'</td></tr>';
    if (!$rows) echo '<tr><td colspan="3">'.esc_html__('No matching students.','nvs-forge-lms').'</td></tr>';
    /* translators: %d: Number of students matching the current filters. */
    $student_count_label = _n('%d student','%d students',$count,'nvs-forge-lms');
    echo '</tbody></table><p>'.esc_html(sprintf($student_count_label,$count)).'</p>';
    echo wp_kses_post(paginate_links(['base'=>str_replace('999999','%#%',add_query_arg('paged',999999,$base)),'format'=>'','current'=>$page,'total'=>max(1,(int)ceil($count/25))]));
    echo '</div>';
}
function forge_students_enrolled_ids($user,$courses){
    $purchased=NVS_Forge_Course_Access::purchased_ids($user); $ids=[];
    foreach ($courses as $id=>$c) if (array_intersect(array_map('intval',$c['products']??[]),$purchased)) $ids[]=(int)$id;
    return $ids;
}

// Retrieve stable metadata row IDs so identical attempts can be deleted independently.
function forge_students_attempts($student){
    global $wpdb;
    // Metadata API returns values only, not row IDs. This admin-only query is scoped to one user and key.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh row IDs required for exact deletion.
    $ids=$wpdb->get_col($wpdb->prepare("SELECT umeta_id FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = %s",$student,'_forge_quiz_attempt'));
    $out=[];
    foreach ($ids as $mid){
        $meta=get_metadata_by_mid('user',(int)$mid);
        if (!$meta || (int)$meta->user_id !== (int)$student || $meta->meta_key !== '_forge_quiz_attempt') continue;
        $a=$meta->meta_value;
        if (!is_array($a)||empty($a['total'])||empty($a['quiz'])||empty($a['page'])||(int)$a['total']<=0) continue;
        $a['course']=isset($a['course'])?absint($a['course']):forge_results_course(absint($a['page']));
        $a['percent']=round(100*max(0,min((int)$a['score'],(int)$a['total']))/(int)$a['total']);
        $a['mid']=(int)$mid; $out[]=$a;
    }
    usort($out,function($a,$b){return ((int)$a['quiz']<=>(int)$b['quiz']) ?: ((int)($a['date']??0)<=>(int)($b['date']??0)) ?: ($a['mid']<=>$b['mid']);});
    return $out;
}
add_action('admin_post_forge_delete_results','forge_students_delete_results');
function forge_students_delete_results(){
    if (!current_user_can('manage_options')) wp_die(esc_html__('You are not allowed to do this.','nvs-forge-lms'),'', ['response'=>403]);
    $student=isset($_POST['student']) && is_string($_POST['student']) ? absint(wp_unslash($_POST['student'])) : 0;
    check_admin_referer('forge_delete_results_'.$student,'forge_delete_nonce');
    if (!$student || !get_userdata($student)) wp_die(esc_html__('Invalid student.','nvs-forge-lms'),'', ['response'=>400]);
    $ids=[];
    if (isset($_POST['single_attempt']) && is_string($_POST['single_attempt'])) $ids=[absint(wp_unslash($_POST['single_attempt']))];
    elseif (isset($_POST['attempts']) && is_array($_POST['attempts'])) {
        foreach (array_slice(map_deep(wp_unslash($_POST['attempts']), 'sanitize_text_field'),0,25) as $id) {
            if (is_string($id) && ctype_digit($id)) $ids[]=absint($id);
        }
    }
    $deleted=0;
    foreach (array_unique($ids) as $id){
        if (!$id) continue;
        $meta=get_metadata_by_mid('user',$id);
        if (!$meta || (int)$meta->user_id !== $student || $meta->meta_key !== '_forge_quiz_attempt') continue;
        if (delete_metadata_by_mid('user',$id)) $deleted++;
    }
    wp_safe_redirect(add_query_arg(['page'=>'forge-students','student'=>$student,'_forge_students_nonce'=>wp_create_nonce('forge_students_filter'),'forge_deleted'=>$deleted],admin_url('admin.php')));
    exit;
}
add_action('admin_enqueue_scripts',function($hook){
    if ($hook !== 'forge-lms_page_forge-students') return;
    wp_enqueue_script('forge-student-results',plugins_url('results.js',__FILE__),[],'1.1.12',true);
    wp_localize_script('forge-student-results','forgeStudentResults',['confirm'=>__('Permanently delete the selected quiz results?','nvs-forge-lms'),'empty'=>__('Select at least one result.','nvs-forge-lms')]);
});
