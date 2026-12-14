<?php

if (!defined('ABSPATH')) exit;
final class NVS_Forge_Course_Access {
    private static $admin_hook = false;
 const OPTION='nvsforgeca_courses_v1'; const SETTINGS='nvsforgeca_settings_v1'; const ENDPOINT='restrict-pages-overview';
 static function init(){
  add_action('admin_enqueue_scripts',[__CLASS__,'admin_assets']);
  add_action('admin_menu',[__CLASS__,'menu']);add_action('admin_post_nvsforgeca_save',[__CLASS__,'save']);
  add_action('template_redirect',[__CLASS__,'protect'],1);
  add_action('init',[__CLASS__,'endpoint']);
  add_filter('woocommerce_account_menu_items',[__CLASS__,'account_menu'],9999);
  add_action('woocommerce_account_restrict-pages-overview_endpoint',[__CLASS__,'dashboard']);
 }
 static function activate(){self::endpoint();flush_rewrite_rules();}
 static function deactivate(){flush_rewrite_rules();}
 static function courses(){ $v=get_option(self::OPTION,[]);return is_array($v)?$v:[];}
 static function settings(){return wp_parse_args((array)get_option(self::SETTINGS,[]),['login'=>0,'denied'=>0,'admins'=>1,'statuses'=>['completed','processing']]);}
 static function menu(){self::$admin_hook = add_submenu_page('forge-lms',__('Course Access','nvs-forge-lms'),__('Course Access','nvs-forge-lms'),'manage_options','forge-course-access',[__CLASS__,'admin']);}
 static function page_options($selected=0, $pages=null){if (null === $pages) $pages=get_pages(['post_status'=>['publish','draft','private'],'sort_column'=>'post_title']);$html='<option value="0">'.esc_html__('Select a page','nvs-forge-lms').'</option>';foreach($pages as $p)$html.='<option value="'.(int)$p->ID.'" '.selected((int)$selected,(int)$p->ID,false).'>'.esc_html($p->post_title).' (ID '.(int)$p->ID.')</option>';return $html;}
    public static function admin_assets($hook) {
        if (!current_user_can('manage_options') || $hook !== self::$admin_hook) return;
  $courses=self::courses();
  $pages=get_pages(['post_status'=>['publish','draft','private'],'hierarchical'=>false]);$page_data=[];foreach($pages as $p)$page_data[]=['id'=>(int)$p->ID,'parent'=>(int)$p->post_parent,'title'=>html_entity_decode(get_the_title($p), ENT_QUOTES | ENT_HTML5, 'UTF-8')];
  $products=[];if(function_exists('wc_get_products')){foreach(wc_get_products(['limit'=>-1,'status'=>['publish','private','draft'],'type'=>['simple','variable'],'orderby'=>'title','order'=>'ASC']) as $p){$products[]=['id'=>$p->get_id(),'name'=>$p->get_name(),'parent'=>0];if($p->is_type('variable'))foreach($p->get_children() as $vid){$v=wc_get_product($vid);if($v)$products[]=['id'=>$vid,'name'=>$p->get_name().' - '.wc_get_formatted_variation($v,true,false,true),'parent'=>$p->get_id()];}}}
        wp_enqueue_style('nvs-forge-lms-access-admin', plugins_url('assets/admin.css', __FILE__), [], '1.2.1');
        wp_enqueue_script('nvs-forge-lms-access-admin', plugins_url('assets/admin.js', __FILE__), [], '1.2.1', true);
        wp_add_inline_script('nvs-forge-lms-access-admin', 'window.nvsforgecaData='.wp_json_encode(['courses'=>array_values($courses),'pages'=>$page_data,'products'=>$products], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';'.'window.forgeAdminDictionary='.forge_lms_dictionary_json().';', 'before');
    }
 static function admin(){
  if(!current_user_can('manage_options'))return;
  $s=self::settings();
  echo '<div class="wrap"><h1>NVS Forge Learning for WooCommerce — Course Access</h1><p>'.esc_html__('Link a WooCommerce product to a course and select the pages to protect. The parent page remains public unless selected.','nvs-forge-lms').'</p>';
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only success notice.
  if(isset($_GET['updated']))echo '<div class="notice notice-success"><p>'.esc_html__('Settings saved.','nvs-forge-lms').'</p></div>';
  echo '<form action="'.esc_url(admin_url('admin-post.php')).'" method="post">';wp_nonce_field('nvsforgeca_save');echo '<input type="hidden" name="action" value="nvsforgeca_save">';
  $redirect_pages = get_pages( [ 'post_status' => [ 'publish', 'draft', 'private' ], 'sort_column' => 'post_title' ] );
  echo '<h2>'.esc_html__('Settings','nvs-forge-lms').'</h2><table class="form-table"><tr><th>'.esc_html__('Logged-out visitor','nvs-forge-lms').'</th><td><select name="login">'.wp_kses(self::page_options($s['login'], $redirect_pages), ['option'=>['value'=>true,'selected'=>true]]).'</select><p class="description">'.esc_html__('Select My Account for the login redirect.','nvs-forge-lms').'</p></td></tr><tr><th>'.esc_html__('Customer without access','nvs-forge-lms').'</th><td><select name="denied">'.wp_kses(self::page_options($s['denied'], $redirect_pages), ['option'=>['value'=>true,'selected'=>true]]).'</select><p class="description">'.esc_html__('Select the access denied page.','nvs-forge-lms').'</p></td></tr><tr><th>'.esc_html__('Administrators','nvs-forge-lms').'</th><td><label><input type="checkbox" name="admins" value="1" '.checked($s['admins'],1,false).'> '.esc_html__('Access without purchase','nvs-forge-lms').'</label></td></tr><tr><th>'.esc_html__('Eligible orders','nvs-forge-lms').'</th><td><label><input type="checkbox" name="statuses[]" value="completed" '.checked(in_array('completed',$s['statuses'],true),true,false).'> '.esc_html__('Completed','nvs-forge-lms').'</label><br><label><input type="checkbox" name="statuses[]" value="processing" '.checked(in_array('processing',$s['statuses'],true),true,false).'> '.esc_html__('Processing','nvs-forge-lms').'</label><p class="description">'.esc_html__('Refunded or cancelled orders do not grant access.','nvs-forge-lms').'</p></td></tr></table>';
  echo '<h2>'.esc_html__('Protected courses','nvs-forge-lms').'</h2><p>'.esc_html__('Use the arrows to reorder courses and pages. Save to apply the order to the dashboard.','nvs-forge-lms').'</p><div id="nvsforgeca-courses"></div><p><button class="button" type="button" id="nvsforgeca-add">'.esc_html__('+ Add course','nvs-forge-lms').'</button></p>';submit_button(__('Save','nvs-forge-lms'));echo '</form><p><strong>'.esc_html__('Dashboard:','nvs-forge-lms').'</strong> '.esc_html__('My Account → My Courses.','nvs-forge-lms').'</p><p><strong>'.esc_html__('Important:','nvs-forge-lms').'</strong> '.esc_html__('Course progress is configured in NVS Forge Learning for WooCommerce under Course Progress.','nvs-forge-lms').'</p>';
  echo '</div>';

 }
 static function descendants($id,$parent){return (int)$id===(int)$parent||in_array((int)$parent,array_map('intval',get_post_ancestors($id)),true);}
 static function save(){
  if(!current_user_can('manage_options'))wp_die(esc_html__('Access denied.','nvs-forge-lms'));check_admin_referer('nvsforgeca_save');
  $s=['login'=>(isset($_POST['login'])&&is_string($_POST['login'])?absint(wp_unslash($_POST['login'])):0),'denied'=>(isset($_POST['denied'])&&is_string($_POST['denied'])?absint(wp_unslash($_POST['denied'])):0),'admins'=>isset($_POST['admins'])&&is_string($_POST['admins'])&&sanitize_text_field(wp_unslash($_POST['admins']))==='1'?1:0,'statuses'=>[]];
  $statuses = isset($_POST['statuses']) && is_array($_POST['statuses']) ? map_deep(wp_unslash($_POST['statuses']), 'sanitize_key') : [];
  foreach($statuses as $status)if(in_array($status,['completed','processing'],true))$s['statuses'][]=$status;
  foreach(['login','denied'] as $key)if($s[$key]&&get_post_type($s[$key])!=='page')$s[$key]=0;
  $out=[];$used=[];
  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nested IDs validated individually below.
  foreach((isset($_POST['courses'])&&is_array($_POST['courses'])?wp_unslash($_POST['courses']):[]) as $entry){if(!is_array($entry))continue;$parent=isset($entry['parent'])&&is_string($entry['parent'])?absint($entry['parent']):0;if(get_post_type($parent)!=='page')continue;
   $products=[];foreach((array)($entry['products']??[]) as $id){if(!is_string($id))continue;$id=absint($id);if($id&&function_exists('wc_get_product')&&wc_get_product($id))$products[$id]=$id;}
   $pages=[];foreach((array)($entry['pages']??[]) as $id){if(!is_string($id))continue;$id=absint($id);if($id&&get_post_type($id)==='page'&&self::descendants($id,$parent)&&!isset($used[$id])){$pages[]=$id;$used[$id]=true;}}
   if($pages&&$products)$out[]=['parent'=>$parent,'pages'=>$pages,'products'=>array_values($products),'order'=>(isset($entry['order'])&&is_string($entry['order'])?absint($entry['order']):count($out))];
  }
  usort($out,static function($a,$b){return $a['order']<=>$b['order'];});
  update_option(self::SETTINGS,$s,false);update_option(self::OPTION,$out,false);
  wp_safe_redirect(add_query_arg(['page'=>'forge-course-access','updated'=>1],admin_url('admin.php')));exit;
 }
 static function course_for_page($id){foreach(self::courses() as $course)if(in_array((int)$id,array_map('intval',$course['pages']??[]),true))return $course;return null;}
 static function purchased_ids($user){
  static $cache=[];if(isset($cache[$user]))return $cache[$user];$ids=[];
  if(!function_exists('wc_get_orders'))return $cache[$user]=[];
  $statuses=self::settings()['statuses'];if(!$statuses)return $cache[$user]=[];
  $page=1;do{$orders=wc_get_orders(['customer_id'=>$user,'status'=>$statuses,'limit'=>100,'paged'=>$page,'return'=>'objects']);foreach($orders as $order){foreach($order->get_items('line_item') as $item){$product=(int)$item->get_product_id();$variation=(int)$item->get_variation_id();if($product)$ids[$product]=true;if($variation)$ids[$variation]=true;}}$page++;}while(count($orders)===100&&$page<=100);
  return $cache[$user]=array_keys($ids);
 }
 static function has_access($course,$user){if(!$user)return false;if(self::settings()['admins']&&user_can($user,'manage_options'))return true;return (bool)array_intersect(array_map('intval',$course['products']??[]),self::purchased_ids($user));}
 static function protect(){
  if(!is_singular('page')||is_admin()||wp_doing_ajax())return;
  $id=get_queried_object_id();$course=self::course_for_page($id);if(!$course)return;
  nocache_headers();
  if(is_preview()&&current_user_can('edit_post',$id))return;
  if(is_user_logged_in()&&self::has_access($course,get_current_user_id()))return;
  $s=self::settings();$target=is_user_logged_in()?$s['denied']:$s['login'];
  if(!is_user_logged_in()&&(!$target||$target===$id||get_post_status($target)!=='publish'||self::course_for_page($target))){$target=function_exists('wc_get_page_id')?absint(max(0,wc_get_page_id('myaccount'))):0;}
  if($target&&$target!==$id&&get_post_status($target)==='publish'&&!self::course_for_page($target)){$url=get_permalink($target);if($url&&wp_safe_redirect($url,302)){exit;}}
  if(!is_user_logged_in()&&wp_safe_redirect(wp_login_url(get_permalink($id)),302)){exit;}
  status_header(403);wp_die(esc_html(is_user_logged_in()?__('Purchase this course to access this lesson.','nvs-forge-lms'):__('Log in to access this lesson.','nvs-forge-lms')),esc_html__('Access restricted','nvs-forge-lms'),['response'=>403]);
 }
 static function endpoint(){add_rewrite_endpoint(self::ENDPOINT,EP_ROOT|EP_PAGES);}
 static function account_menu($items){
  unset($items[self::ENDPOINT],$items['forge-results']);
  $logout=$items['customer-logout']??null;unset($items['customer-logout']);
  $links=[self::ENDPOINT=>__('My Courses','nvs-forge-lms')];
  if(function_exists('forge_results_shortcode'))$links['forge-results']=__('My Results','nvs-forge-lms');
  $out=[];foreach($items as $key=>$label){$out[$key]=$label;if($key==='dashboard')$out+=$links;}
  if(!isset($out[self::ENDPOINT]))$out=$links+$out;
  if($logout!==null)$out['customer-logout']=$logout;
  return $out;
 }
 static function dashboard(){echo wp_kses_post(self::dashboard_html());}
 static function dashboard_html(){if(!is_user_logged_in())return '<p>'.esc_html__('Log in to view your courses.','nvs-forge-lms').'</p>';
  $user=get_current_user_id();$html='<div class="forge-course-access">';$found=false;
  $attempts_by_course = null;
  foreach(self::courses() as $course){
   if(!self::has_access($course,$user))continue;
   $parent=get_post(absint($course['parent']));
   if(!$parent || $parent->post_status!=='publish')continue;
   $found=true;
   $html.='<section class="nvsforgeca-dashboard-course nvsforgecp-progress"><h3><a href="'.esc_url(get_permalink($parent)).'">'.esc_html(get_the_title($parent)).'</a></h3>';
   $progress=NVS_Forge_Course_Progress::dashboard_progress($parent->ID,$user);
   if($progress){
    $action_label = $progress['complete']?__('Review Course','nvs-forge-lms'):__('Continue Learning','nvs-forge-lms');
    $html.=$progress['html'].'<p><a class="button wp-element-button" aria-label="'.esc_attr($action_label.' — '.wp_strip_all_tags(get_the_title($parent))).'" href="'.esc_url(get_permalink($progress['next'])).'">'.esc_html($action_label).'</a></p>';
   } else {
    $action_label = __('View Course','nvs-forge-lms');
    $html.='<p><a class="button wp-element-button" aria-label="'.esc_attr($action_label.' — '.wp_strip_all_tags(get_the_title($parent))).'" href="'.esc_url(get_permalink($parent)).'">'.esc_html($action_label).'</a></p>';
   }
   if(function_exists('forge_results_summary')){
    // Load only after the first accessible course. Keep this map local to the current render.
    if ( null === $attempts_by_course ) {
        $attempts_by_course = [];
        foreach ( forge_results_attempts( $user ) as $attempt ) {
            $attempts_by_course[ $attempt['course'] ][] = $attempt;
        }
    }
    $html .= forge_results_summary( $attempts_by_course[ (int) $parent->ID ] ?? [] );
    if(function_exists('wc_get_account_endpoint_url'))$html.='<p><a href="'.esc_url(wc_get_account_endpoint_url('forge-results')).'">'.esc_html__('View Results','nvs-forge-lms').'</a></p>'; }
   $html.='</section>'; 
  }
  if(!$found)$html.='<p>'.esc_html__('You do not have access to any online courses yet.','nvs-forge-lms').'</p>';
  return $html.'</div>';
 }
}
NVS_Forge_Course_Access::init();

// Compatibility with existing premium extensions.
