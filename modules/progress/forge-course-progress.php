<?php

if (!defined('ABSPATH')) exit;
final class NVS_Forge_Course_Progress {
    private static $admin_hook = false;
    const META = '_nvs_forge_progress_v2';
    const CONFIG = 'nvs_forge_progress_config_v14';
    const NONCE = 'nvs_forge_progress_v2';
    private static $rendered = false;
    public static function init() {
        add_action('admin_enqueue_scripts',[__CLASS__,'admin_assets']);
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_post_nvsforgecp_save_settings', [__CLASS__, 'save_settings']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'assets']);
        add_filter('the_content', [__CLASS__, 'inject'], 20);
        add_action('wp_ajax_nvsforgecp_v2_progress', [__CLASS__, 'ajax_progress']);
    }
    public static function menu() {
        self::$admin_hook = add_submenu_page('forge-lms',__('Course Progress','nvs-forge-lms'),__('Course Progress','nvs-forge-lms'),'manage_options','forge-progress',[__CLASS__,'settings']);
    }
    private static function configurations() {
        $v=get_option('nvs_forge_progress_config_v14',[]);
        return is_array($v)?$v:[];
    }
    public static function admin_assets($hook) {
        if (!current_user_can('manage_options') || $hook !== self::$admin_hook) return;
        $pages=get_pages(['post_status'=>['publish','private','draft'],'hierarchical'=>false,'sort_column'=>'post_title']);
        $data=[];
        foreach($pages as $p)$data[]=['id'=>(int)$p->ID,'parent'=>(int)$p->post_parent,'title'=>html_entity_decode(get_the_title($p), ENT_QUOTES | ENT_HTML5, 'UTF-8')];
        wp_enqueue_style('nvs-forge-lms-progress-admin', plugins_url('assets/admin.css', __FILE__), [], '1.2.1');
        wp_enqueue_script('nvs-forge-lms-progress-admin', plugins_url('assets/admin.js', __FILE__), [], '1.2.1', true);
        wp_add_inline_script('nvs-forge-lms-progress-admin', 'window.nvsforgecpPages='.wp_json_encode($data, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';window.nvsforgecpCourses='.wp_json_encode(array_values(self::configurations()), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';'.'window.forgeAdminDictionary='.forge_lms_dictionary_json().';', 'before');
    }
    public static function settings() {
        if(!current_user_can('manage_options'))return;
        echo '<div class="wrap"><h1>NVS Forge Learning for WooCommerce — Course Progress</h1><p>'.esc_html__('Select the pages to track and use the arrows to reorder them:','nvs-forge-lms').'</p>';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only success notice.
  if(isset($_GET['updated']))echo '<div class="notice notice-success"><p>'.esc_html__('Settings saved.','nvs-forge-lms').'</p></div>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        wp_nonce_field('nvsforgecp_save_settings');
        echo '<input type="hidden" name="action" value="nvsforgecp_save_settings"><div id="nvsforgecp-admin-courses"></div><p><button type="button" class="button" id="nvsforgecp-add">'.esc_html__('+ Add course','nvs-forge-lms').'</button></p>';
        submit_button(__('Save courses','nvs-forge-lms'));
        echo '</form></div>';

    }
    public static function save_settings(){
        if(!current_user_can('manage_options'))wp_die(esc_html__('Access denied.','nvs-forge-lms'));
        check_admin_referer('nvsforgecp_save_settings');
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nested IDs validated individually below.
        $raw=isset($_POST['courses'])&&is_array($_POST['courses'])?wp_unslash($_POST['courses']):[];
        $out=[];$used=[];
        foreach($raw as $entry){
            if(!is_array($entry))continue;
            $pid=isset($entry['parent'])&&is_string($entry['parent'])?absint($entry['parent']):0;
            $parent=get_post($pid);
            if(!$parent||$parent->post_type!=='page')continue;
            $ids=[];
            foreach((isset($entry['steps'])&&is_array($entry['steps'])?$entry['steps']:[]) as $id){
                if(!is_string($id))continue;$id=absint($id);$p=get_post($id);
                if(!$p||$p->post_type!=='page'||in_array($id,$ids,true)||in_array($id,$used,true)||($id!==$pid&&!in_array($pid,get_post_ancestors($p),true)))continue;
                $ids[]=$id;$used[]=$id;
            }
            $out[]=['parent'=>$pid,'steps'=>$ids];
        }
        update_option('nvs_forge_progress_config_v14',$out,false);
        wp_safe_redirect(add_query_arg(['page'=>'forge-progress','updated'=>1],admin_url('admin.php')));exit;
    }
    private static function course_for_page($page) {
        if (!$page instanceof WP_Post || $page->post_type !== 'page' || $page->post_status !== 'publish') return null;
        foreach (self::configurations() as $config) {
            $parent_id = absint($config['parent'] ?? 0);
            if (!$parent_id) continue;
            // Check membership before resolving any posts or walking their ancestors.
            if ( $parent_id !== (int) $page->ID &&
                ! in_array( (int) $page->ID, array_map( 'absint', (array) ( $config['steps'] ?? [] ) ), true ) ) {
                continue;
            }
            $parent = get_post($parent_id);
            if (!$parent || $parent->post_type !== 'page') continue;
            $steps = [];
            foreach (($config['steps'] ?? []) as $id) {
                $child = get_post(absint($id));
                if (!$child || $child->post_type !== 'page' || $child->post_status !== 'publish') continue;
                if ((int)$child->ID !== $parent_id && !in_array($parent_id, array_map('intval', get_post_ancestors($child)), true)) continue;
                $steps[] = $child;
            }
            foreach ($steps as $index => $step) {
                if ((int)$step->ID === (int)$page->ID) {
                    return ['parent_id'=>$parent_id, 'parent'=>$parent, 'steps'=>$steps, 'index'=>$index, 'page_id'=>(int)$page->ID];
                }
            }
            if ((int)$page->ID === $parent_id && $steps) {
                return ['parent_id'=>$parent_id, 'parent'=>$parent, 'steps'=>$steps, 'index'=>-1, 'page_id'=>$parent_id];
            }
        }
        return null;
    }
    private static function context() {
        if (!is_singular('page')) return null;
        return self::course_for_page(get_queried_object());
    }
    private static function completed($user_id, $ctx) {
        $key = 'course_' . $ctx['parent_id'];
        $raw = get_user_meta($user_id, self::META, true);
        $all = is_array($raw) ? $raw : [];
        $all[$key] = $all[$key] ?? [];
        $valid = array_map('intval', wp_list_pluck($ctx['steps'], 'ID'));
        return array_values(array_intersect($valid, array_map('intval', (array)$all[$key])));
    }
    private static function payload($ctx, $user_id) {
        $done = self::completed($user_id, $ctx);
        return ['course_id'=>$ctx['parent_id'], 'page_id'=>$ctx['page_id'], 'completed'=>in_array($ctx['page_id'], $done, true),
            'done'=>$done, 'count'=>count($done), 'total'=>count($ctx['steps'])];
    }
    public static function ajax_progress() {
        if (!is_user_logged_in()) wp_send_json_error(['message'=>__('Please log in.','nvs-forge-lms')], 401);
        if (!check_ajax_referer(self::NONCE, 'nonce', false)) wp_send_json_error(['message'=>__('Session expired. Reload the page.','nvs-forge-lms')], 403);
        $page_id = isset($_POST['page_id']) && is_string($_POST['page_id']) ? absint(wp_unslash($_POST['page_id'])) : 0;
        $ctx = self::course_for_page(get_post($page_id));
        if (!$ctx) wp_send_json_error(['message'=>__('This page is not part of a configured course.','nvs-forge-lms')], 400);
        $user_id = get_current_user_id();
        $restricted = NVS_Forge_Course_Access::course_for_page($page_id);
        if ($restricted && !NVS_Forge_Course_Access::has_access($restricted, $user_id)) wp_send_json_error(['message'=>__('Access denied.','nvs-forge-lms')],403);
        if (isset($_POST['set_completed'])) {
            if ($ctx['index'] < 0) wp_send_json_error(['message'=>__('This page is not part of a configured course.','nvs-forge-lms')], 400);
            $wanted = is_string($_POST['set_completed']) ? sanitize_text_field(wp_unslash($_POST['set_completed'])) : ''; 
            if ($wanted !== '0' && $wanted !== '1') wp_send_json_error(['message'=>__('Invalid status.','nvs-forge-lms')], 400);
            $done = self::completed($user_id, $ctx);
            $done = array_values(array_diff($done, [$page_id]));
            if ($wanted === '1') $done[] = $page_id;
            $done = array_values(array_unique(array_map('intval', $done)));
            $raw = get_user_meta($user_id, self::META, true);
            $all = is_array($raw) ? $raw : [];
            $all['course_'.$ctx['parent_id']] = $done;
            update_user_meta($user_id, self::META, $all);
            wp_cache_delete($user_id, 'user_meta');
            $saved = self::completed($user_id, $ctx);
            if (in_array($page_id, $saved, true) !== ($wanted === '1')) {
                wp_send_json_error(['message'=>__('Unable to save progress.','nvs-forge-lms')], 500);
            }
            if ($wanted==='1' && count($saved)===count($ctx['steps']) && add_user_meta($user_id,'_forge_completion_email_'.$ctx['parent_id'],1,true)) forge_email_send('complete',$user_id,$ctx['parent_id'],['{course_progress}'=>'100%']);
        }
        wp_send_json_success(self::payload($ctx, $user_id));
    }
    public static function dashboard_progress($parent_id, $user_id) {
        if (!$user_id || (int)$user_id !== get_current_user_id()) return null;
        $parent = get_post($parent_id);
        if (!$parent || $parent->post_status !== 'publish') return null;
        foreach (self::configurations() as $config) {
            if (absint($config['parent'] ?? 0) !== (int)$parent_id) continue;
            $steps = [];
            foreach ((array)($config['steps'] ?? []) as $id) {
                $step = get_post(absint($id));
                if (!$step || $step->post_type !== 'page' || $step->post_status !== 'publish') continue;
                if ((int)$step->ID !== (int)$parent_id && !in_array((int)$parent_id, array_map('intval', get_post_ancestors($step)), true)) continue;
                $steps[$step->ID] = $step;
            }
            if (!$steps) return null;
            $ctx = ['parent_id'=>(int)$parent_id,'parent'=>$parent,'steps'=>array_values($steps)];
            $done = self::completed($user_id,$ctx);
            $total = count($steps); $count = count($done);
            /* translators: %1$d: completed lessons, %2$d: total lessons. */
            $html = '<div class="nvsforgecp-head"><span></span><span class="nvsforgecp-count">'.esc_html(sprintf(__('%1$d / %2$d lessons completed','nvs-forge-lms'),$count,$total)).'</span></div>';
            $html .= self::segments($ctx,$done).'<div class="nvsforgecp-stats"><span>'.esc_html__('Course progress','nvs-forge-lms').'</span><strong>'.esc_html(round(100*$count/$total)).'%</strong></div>';
            $next = $parent_id;
            foreach ($steps as $step) {
                if (in_array((int)$step->ID,$done,true)) continue;
                $protected = NVS_Forge_Course_Access::course_for_page($step->ID);
                if (!$protected || NVS_Forge_Course_Access::has_access($protected,$user_id)) { $next = $step->ID; break; }
            }
            return ['html'=>$html,'next'=>$next,'complete'=>$count===$total];
        }
        return null;
    }
    private static function segments($ctx,$done=[]) {
        $html = '<div class="nvsforgecp-segments" role="progressbar" aria-label="'.esc_attr__('Course progress','nvs-forge-lms').'" aria-valuemin="0" aria-valuemax="'.esc_attr(count($ctx['steps'])).'" aria-valuenow="'.esc_attr(count($done)).'">';
        foreach ($ctx['steps'] as $index=>$step) $html .= '<span class="nvsforgecp-segment'.(isset($ctx['index']) && $index===$ctx['index']?' is-current':'').(in_array((int)$step->ID,$done,true)?' is-done':'').'" data-step="'.esc_attr($step->ID).'" aria-hidden="true"></span>';
        return $html.'</div>';
    }
    private static function progress($ctx) {
        $total = count($ctx['steps']);
        $html = '<section class="nvsforgecp-progress" data-course="'.esc_attr($ctx['parent_id']).'" data-page="'.esc_attr($ctx['page_id']).'" aria-label="Course progress">';
        $html .= '<div class="nvsforgecp-head"><strong><a href="'.esc_url(get_permalink($ctx['parent'])).'">'.esc_html(get_the_title($ctx['parent'])).'</a></strong><span class="nvsforgecp-count">'.esc_html__('Loading...','nvs-forge-lms').'</span></div>';
        $html .= self::segments($ctx). '<div class="nvsforgecp-stats"><span>'.esc_html__('Course progress','nvs-forge-lms').'</span><strong class="nvsforgecp-percent">...</strong></div>';
        $html .= '<p class="nvsforgecp-course-done" hidden>'.esc_html__('✓ Course completed','nvs-forge-lms').'</p><div class="nvsforgecp-nav">';
        if ($ctx['index']>0) $html .= '<a href="'.esc_url(get_permalink($ctx['steps'][$ctx['index']-1])).'">&larr; '.esc_html__('Previous lesson','nvs-forge-lms').'</a>';
        else $html .= '<span></span>';
        if ($ctx['index'] < 0) $html .= '<span></span>';
        else $html .= '<span>'.esc_html__('Lesson ','nvs-forge-lms').''.esc_html($ctx['index']+1).' / '.esc_html($total).'</span>';
        if ($ctx['index']<$total-1) $html .= '<a href="'.esc_url(get_permalink($ctx['steps'][$ctx['index']+1])).'">'.esc_html__('Next lesson','nvs-forge-lms').' &rarr;</a>';
        $html .= '</div></section>';
        return $html;
    }
    private static function completion($ctx) {
        $total = count($ctx['steps']);
        $nav = '<nav class="nvsforgecp-nav nvsforgecp-bottom-nav" aria-label="'.esc_html__('Lesson navigation','nvs-forge-lms').'">';
        if ($ctx['index'] > 0) {
            $nav .= '<a href="'.esc_url(get_permalink($ctx['steps'][$ctx['index']-1])).'">&larr; '.esc_html__('Previous lesson','nvs-forge-lms').'</a>';
        } else {
            $nav .= '<span></span>';
        }
        if ($ctx['index'] < 0) $nav .= '<span></span>';
        else $nav .= '<span>'.esc_html__('Lesson ','nvs-forge-lms').''.esc_html($ctx['index']+1).' / '.esc_html($total).'</span>';
        if ($ctx['index'] < $total - 1) {
            $nav .= '<a href="'.esc_url(get_permalink($ctx['steps'][$ctx['index']+1])).'">'.esc_html__('Next lesson','nvs-forge-lms').' &rarr;</a>';
        } else {
            $nav .= '<span></span>';
        }
        $nav .= '</nav>';
        if ($ctx['index'] < 0) return $nav;
        if (!is_user_logged_in()) return '<section class="nvsforgecp-completion"><p>'.esc_html__('Log in to save your progress.','nvs-forge-lms').'</p>'.$nav.'</section>';
        return '<section class="nvsforgecp-completion" data-page="'.esc_attr($ctx['page_id']).'">'
            .'<p class="nvsforgecp-completion-label">'.esc_html__('Loading your progress...','nvs-forge-lms').'</p>'
            .'<button type="button" class="nvsforgecp-toggle" disabled aria-pressed="false">'.esc_html__('Loading...','nvs-forge-lms').'</button>'
            .'<p class="nvsforgecp-message" role="status" aria-live="polite"></p>'.$nav.'</section>';
    }
    public static function inject($content) {
        if (is_admin() || !is_main_query() || !in_the_loop() || !is_singular('page')) return $content;
        $ctx = self::context();
        if (!$ctx || self::$rendered) return $content;
        self::$rendered = true;
        $manual=has_shortcode($content,'forge_course_progress');
        $body=$manual?$content:self::progress($ctx).$content.self::completion($ctx);
        $side=get_option('forge_sidebar','left');
        if (!in_array($side,['left','right'],true)) return $body;
        $nav='<nav class="forge-sidebar" aria-label="'.esc_html__('Course navigation','nvs-forge-lms').'"><strong><a href="'.esc_url(get_permalink($ctx['parent'])).'">'.esc_html(get_the_title($ctx['parent'])).'</a></strong><p class="forge-sidebar-percent" aria-live="polite"></p><ol>';
        foreach($ctx['steps'] as $step) {
            if ((int)$step->ID === (int)$ctx['parent_id']) continue;
            $nav.='<li data-forge-step="'.esc_attr($step->ID).'"><span class="forge-check" aria-hidden="true"></span> <a '.((int)$step->ID===$ctx['page_id']?'aria-current="page" ':'').'href="'.esc_url(get_permalink($step)).'">'.esc_html(get_the_title($step)).'</a></li>';
        }
        return '<div class="forge-layout forge-'.$side.'">'.$nav.'</ol></nav><div class="forge-lesson">'.$body.'</div></div>';
    }
    public static function shortcode() {
        $ctx = self::context();
        return $ctx ? self::progress($ctx).self::completion($ctx) : '';
    }
    public static function assets() {
        $ctx = self::context();
        // My Courses displays progress bars without the lesson completion script.
        if ( ! $ctx && null === get_query_var( NVS_Forge_Course_Access::ENDPOINT, null ) ) {
            return;
        }
        wp_register_style('forge-course-progress', false, [], '1.2.1');
        wp_enqueue_style('forge-course-progress');
        wp_add_inline_style('forge-course-progress', '.nvsforgecp-progress,.nvsforgecp-completion{border:1px solid currentColor;border-radius:10px;padding:18px;margin:20px 0;background:transparent;color:inherit}.nvsforgecp-head,.nvsforgecp-stats,.nvsforgecp-nav{display:flex;align-items:center;justify-content:space-between;gap:12px}.nvsforgecp-head{font-size:15px}.nvsforgecp-count,.nvsforgecp-stats,.nvsforgecp-nav{font-size:13px}.nvsforgecp-count,.nvsforgecp-stats span{color:inherit}.nvsforgecp-segments{display:flex;gap:4px;margin:14px 0 8px}.nvsforgecp-segment{height:11px;background:transparent;border:1px solid currentColor;border-radius:3px;flex:1}.nvsforgecp-segment.is-done{background:var(--wp--preset--color--contrast, currentColor)}.nvsforgecp-segment.is-current{outline:2px solid currentColor;outline-offset:2px}.nvsforgecp-nav{border-top:1px solid currentColor;margin-top:14px;padding-top:12px;flex-wrap:wrap}.nvsforgecp-nav a{color:inherit;text-decoration:none}.nvsforgecp-course-done{color:inherit;font-weight:700;margin:12px 0 0}.nvsforgecp-course-done[hidden]{display:none}.nvsforgecp-bottom-nav{text-align:left}.nvsforgecp-bottom-nav span{white-space:nowrap}.nvsforgecp-completion{text-align:center}.nvsforgecp-completion-label{margin:0 0 12px}.nvsforgecp-toggle{background:transparent;color:inherit;border:1px solid currentColor;border-radius:6px;padding:12px 18px;cursor:pointer;font-size:15px}.nvsforgecp-toggle:hover,.nvsforgecp-toggle:focus{background:transparent;color:inherit}.nvsforgecp-toggle:disabled{opacity:.65;cursor:wait}.nvsforgecp-message{font-size:13px;margin:10px 0 0;min-height:1em}.nvsforgecp-message:empty{display:none}@media(max-width:600px){.nvsforgecp-progress,.nvsforgecp-completion{padding:13px}.nvsforgecp-head{align-items:flex-start}.nvsforgecp-nav{font-size:12px}}');
        wp_add_inline_style('forge-course-progress', '.forge-layout{margin-block-start:var(--wp--style--block-gap, 1.5em);display:grid;grid-template-columns:minmax(180px,1fr) minmax(0,3fr);gap:1.5rem}.forge-right{grid-template-columns:minmax(0,3fr) minmax(180px,1fr)}.forge-right .forge-sidebar{grid-column:2;grid-row:1}.forge-right .forge-lesson{grid-column:1;grid-row:1}.forge-sidebar{border:1px solid currentColor;padding:1rem;align-self:start;border-radius:10px;box-sizing:border-box;font-size:0.875em}.forge-sidebar ol{list-style:none;padding:0;margin:0}.forge-sidebar li{display:flex;align-items:baseline;gap:.5em;margin:.5em 0}.forge-check{flex:0 0 1em}.forge-sidebar li a{min-width:0;overflow-wrap:anywhere}.forge-sidebar a[aria-current=page]{font-weight:bold;text-decoration:underline}.forge-lesson{min-width:0;align-self:start}.forge-layout > .forge-sidebar{margin-top:0}.forge-layout > .forge-lesson > .nvsforgecp-progress:first-child{margin-top:0}@media(max-width:700px){.forge-layout{display:block}.forge-sidebar{margin-bottom:1rem}}');
        wp_add_inline_style('forge-course-progress', '.forge-course-access > .nvsforgeca-dashboard-course:first-child{margin-top:0}.forge-course-access > .nvsforgeca-dashboard-course{box-sizing:border-box;width:100%}.forge-course-access > .nvsforgeca-dashboard-course > h3:first-child{margin-top:0}.forge-course-access > .nvsforgeca-dashboard-course > p:last-child{margin-bottom:0}');
        if (!$ctx) return;
        wp_register_script('forge-course-progress', false, [], '1.2.1', true);
        wp_enqueue_script('forge-course-progress');
        wp_add_inline_script('forge-course-progress', 'window.nvsforgecpV2='.wp_json_encode(['url'=>admin_url('admin-ajax.php'), 'nonce'=>wp_create_nonce(self::NONCE)]).';', 'before');
        wp_add_inline_script('forge-course-progress', 'var forgeT = k => ('.forge_lms_dictionary_json().')[k] || k;', 'before');
        wp_add_inline_script('forge-course-progress', <<<'JS'
(function(){
  function request(page, desired){
    var p=new URLSearchParams({action:'nvsforgecp_v2_progress',nonce:window.nvsforgecpV2.nonce,page_id:page});
    if(desired!==null)p.set('set_completed',desired?'1':'0');
    return fetch(window.nvsforgecpV2.url,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:p.toString()})
      .then(function(r){return r.text().then(function(t){var json;try{json=JSON.parse(t)}catch(e){throw Error(forgeT("Invalid server response (HTTP ")+r.status+').')}if(!r.ok||!json.success)throw Error(json.data&&json.data.message||forgeT("Connection error."));return json.data;});});
  }
  function show(data,section){
    var bar=document.querySelector('.nvsforgecp-progress[data-course="'+data.course_id+'"]');
    if(bar){
      bar.querySelector('.nvsforgecp-count').textContent=data.count+' / '+data.total+forgeT(" lessons completed");
      bar.querySelector('.nvsforgecp-percent').textContent=(data.total?Math.round(data.count*100/data.total):0)+'%';
      bar.querySelector('.nvsforgecp-segments').setAttribute('aria-valuenow',String(data.count));
      bar.querySelectorAll('.nvsforgecp-segment').forEach(function(s){s.classList.toggle('is-done',data.done.includes(Number(s.dataset.step)));});
      bar.querySelector('.nvsforgecp-course-done').hidden=!(data.total>0&&data.count===data.total);
    }
    document.querySelectorAll("[data-forge-step]").forEach(function(el){el.querySelector(".forge-check").textContent=data.done.includes(Number(el.dataset.forgeStep))?"✓":"○";});
    document.querySelectorAll(".forge-sidebar-percent").forEach(function(el){el.textContent=Math.round(data.count*100/Math.max(1,data.total))+"%";});
    if(section){
      var button=section.querySelector('.nvsforgecp-toggle');
      button.setAttribute('aria-pressed',data.completed?'true':'false');
      button.textContent=data.completed?forgeT("Mark incomplete"):forgeT("✓ Mark complete");
      section.querySelector('.nvsforgecp-completion-label').textContent=data.completed?forgeT("✓ Lesson completed"):forgeT("Have you completed this lesson?");
      button.disabled=false;
    }
  }
  function load(){
    var section=document.querySelector('.nvsforgecp-completion[data-page]');
    if(!section){
      var bar=document.querySelector('.nvsforgecp-progress[data-page]');
      if(bar) request(bar.dataset.page,null).then(function(data){show(data,null);}).catch(function(e){bar.querySelector('.nvsforgecp-count').textContent=e.message;});
      return;
    }
    var button=section.querySelector('.nvsforgecp-toggle');button.disabled=true;
    request(section.dataset.page,null).then(function(data){show(data,section);section.querySelector('.nvsforgecp-message').textContent='';})
      .catch(function(e){section.querySelector('.nvsforgecp-message').textContent=e.message;});
  }
  document.addEventListener('DOMContentLoaded',load);
  // bfcache restores old DOM; always read current progress again when returning via Back.
  window.addEventListener('pageshow',function(e){if(e.persisted)load();});
  document.addEventListener('click',function(e){
    var button=e.target.closest('.nvsforgecp-toggle');if(!button||button.disabled)return;
    var section=button.closest('.nvsforgecp-completion'),desired=button.getAttribute('aria-pressed')!=='true';
    button.disabled=true;section.querySelector('.nvsforgecp-message').textContent=forgeT("Saving...");
    request(section.dataset.page,desired).then(function(data){show(data,section);section.querySelector('.nvsforgecp-message').textContent=forgeT("Progress saved.");})
      .catch(function(err){section.querySelector('.nvsforgecp-message').textContent=err.message;button.disabled=false;});
  });
})();
JS
        );
    }
}
NVS_Forge_Course_Progress::init();

// Compatibility with existing premium extensions.
