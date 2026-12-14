<?php
if (!defined('ABSPATH')) exit;
function forge_results_course($page){
 foreach(NVS_Forge_Course_Access::courses() as $c){if((int)$c['parent']===$page||in_array($page,array_map('intval',$c['pages']??[]),true))return (int)$c['parent'];}
 return 0;
}
function forge_results_attempts($user,$course=null){
 $out=[];foreach(get_user_meta($user,'_forge_quiz_attempt',false) as $index=>$a){
 if(!is_array($a)||empty($a['total'])||empty($a['quiz'])||empty($a['page']))continue;
 $a['course']=isset($a['course'])?absint($a['course']):forge_results_course(absint($a['page']));
 if($course!==null&&$a['course']!==$course)continue;
 $a['percent']=round(100*max(0,min((int)$a['score'],(int)$a['total']))/(int)$a['total']);$a['_order']=$index;$out[]=$a;
 }usort($out,function($a,$b){return ((int)$a['quiz']<=>(int)$b['quiz']) ?: ((int)($a['date']??0)<=>(int)($b['date']??0)) ?: ($a['_order']<=>$b['_order']);});return $out;
}
function forge_results_summary($rows){
 if(!$rows)return '';
 $scores=array_column($rows,'percent');$unique=[];foreach($rows as $a)$unique[$a['quiz'].':'.$a['page']]=true;
 $plural=trim((string)get_option('forge_quizzes_label',''));
 /* translators: %s: custom plural assessment label. */
 $completed=$plural!==''?sprintf(__('%s completed','nvs-forge-lms'),$plural):__('Quizzes completed','nvs-forge-lms');
 $stats=[[$completed,count($unique)],[__('Average score','nvs-forge-lms'),round(array_sum($scores)/count($scores)).'%'],[__('Best score','nvs-forge-lms'),max($scores).'%']];
 $html='<div class="forge-results-summary">';foreach($stats as [$label,$value]){$html.='<div class="forge-results-stat"><span>'.esc_html($label).'</span><strong>'.esc_html((string)$value).'</strong></div>';}return $html.'</div>';
}
function forge_results_html($user,$course_filter=null){
 $singular=trim((string)get_option('forge_quiz_label',''));
 $plural=trim((string)get_option('forge_quizzes_label',''));
 /* translators: %s: custom plural assessment label. */
 $empty=$plural!==''?sprintf(__('No attempts yet for %s.','nvs-forge-lms'),$plural):__('No quiz attempts yet.','nvs-forge-lms');
 /* translators: %s: custom plural assessment label. */
 $other=$plural!==''?sprintf(__('Other %s','nvs-forge-lms'),$plural):__('Other quizzes','nvs-forge-lms');
 $rows=forge_results_attempts($user,$course_filter);if(!$rows)return '<p>'.esc_html($empty).'</p>';
 $html='<div class="forge-results">'.forge_results_summary($rows);$groups=[];foreach($rows as $a)$groups[$a['course']][]=$a;
 foreach($groups as $course=>$attempts){$html.='<h3>'.esc_html($course?get_the_title($course):$other).'</h3><div class="forge-results-scroll"><table role="table" class="shop_table forge-results-table forge-results-responsive"><thead role="rowgroup"><tr role="row">';
 $headings=[$singular!==''?$singular:__('Quiz','nvs-forge-lms'),__('Lesson','nvs-forge-lms'),__('Score','nvs-forge-lms'),__('Date','nvs-forge-lms')]; foreach($headings as $heading)$html.='<th role="columnheader" scope="col">'.esc_html($heading).'</th>';
 $html.='</tr></thead><tbody role="rowgroup">';foreach($attempts as $a){$html.='<tr role="row"><td role="cell"><span class="forge-results-mobile-label" aria-hidden="true">'.esc_html($headings[0]).'</span><span class="forge-results-value">'.esc_html(get_the_title($a['quiz'])).'</span></td><td role="cell"><span class="forge-results-mobile-label" aria-hidden="true">'.esc_html($headings[1]).'</span><span class="forge-results-value">'.esc_html(get_the_title($a['page'])).'</span></td><td role="cell"><span class="forge-results-mobile-label" aria-hidden="true">'.esc_html($headings[2]).'</span><span class="forge-results-value">'.esc_html((string)$a['percent']).'% ('.esc_html((string)$a['score']).'/'.esc_html((string)$a['total']).')</span></td><td role="cell"><span class="forge-results-mobile-label" aria-hidden="true">'.esc_html($headings[3]).'</span><span class="forge-results-value">'.esc_html(wp_date(get_option('date_format'),(int)$a['date'])).'</span></td></tr>';}$html.='</tbody></table></div>';}
 return $html.'</div>';
}
function forge_results_shortcode(){return is_user_logged_in()?forge_results_html(get_current_user_id()):'<p>'.esc_html__('Log in to view your results.','nvs-forge-lms').'</p>';}
add_action('init',function(){add_rewrite_endpoint('forge-results',EP_ROOT|EP_PAGES);if(get_option('forge_results_rewrite')!=='0.2.7'){flush_rewrite_rules(false);update_option('forge_results_rewrite','0.2.7',false);}},99);

add_action('woocommerce_account_forge-results_endpoint',function(){echo wp_kses_post(forge_results_shortcode());});
function forge_results_styles(){wp_enqueue_style('forge-results',plugins_url('results.css',__FILE__),[],NVSFL_VERSION);}
add_action( 'wp_enqueue_scripts', function () {
    // Custom account endpoints may have an empty string as their value.
    if ( null !== get_query_var( 'forge-results', null ) ||
        null !== get_query_var( NVS_Forge_Course_Access::ENDPOINT, null ) ) {
        forge_results_styles();
    }
} );
