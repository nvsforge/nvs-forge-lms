<?php
if (!defined('ABSPATH')) exit;
add_action('init', function(){
 register_post_type('forge_quiz', ['labels'=>['name'=>__('Quizzes','nvs-forge-lms'),'singular_name'=>__('Quiz','nvs-forge-lms'),'add_new_item'=>__('Add quiz','nvs-forge-lms'),'search_items'=>__('Search Quizzes','nvs-forge-lms'),'edit_item'=>__('Edit Quiz','nvs-forge-lms'),'new_item'=>__('New Quiz','nvs-forge-lms'),'not_found'=>__('No quizzes found.','nvs-forge-lms'),'not_found_in_trash'=>__('No quizzes found in Trash.','nvs-forge-lms')], 'public'=>false,'show_ui'=>true,'show_in_menu'=>'forge-lms','supports'=>['title'],'capability_type'=>'post','capabilities'=>['create_posts'=>'manage_options','edit_posts'=>'manage_options','edit_others_posts'=>'manage_options','publish_posts'=>'manage_options','delete_posts'=>'manage_options','edit_post'=>'manage_options','delete_post'=>'manage_options','read_post'=>'manage_options'],'map_meta_cap'=>false]);
 register_block_type('forge/quiz',['api_version'=>NVSFL_BLOCK_API_VERSION,'attributes'=>['quizId'=>['type'=>'number','default'=>0],'displayMode'=>['type'=>'string','default'=>'all']],'editor_script'=>'forge-quiz-editor','render_callback'=>function($a){return forge_quiz_render(['id'=>$a['quizId']??0,'display'=>$a['displayMode']??'all']);}]);
});
add_action('init',function(){
 wp_register_script('forge-quiz-editor',plugins_url('editor.js',__FILE__),['wp-blocks','wp-element','wp-components','wp-i18n','wp-block-editor'],NVSFL_VERSION,true);
    wp_add_inline_script( 'forge-quiz-editor', 'window.nvsflBlockApiVersion=' . (int) NVSFL_BLOCK_API_VERSION . ';', 'before' );
});
add_action('enqueue_block_editor_assets',function(){
 if(!current_user_can('edit_pages') && !current_user_can('edit_posts') && !current_user_can('manage_options'))return;
 $quizzes=get_posts(['post_type'=>'forge_quiz','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC','suppress_filters'=>false]);
 $options=[];
 foreach($quizzes as $quiz){$options[]=['value'=>(string)$quiz->ID,'label'=>html_entity_decode(get_the_title($quiz), ENT_QUOTES | ENT_HTML5, 'UTF-8').' (ID '.$quiz->ID.')'];}
 wp_add_inline_script('forge-quiz-editor','window.forgeQuizLabels='.wp_json_encode(['Forge Quiz'=>__('Forge Quiz','nvs-forge-lms'),'Select quiz'=>__('Select quiz','nvs-forge-lms'),'Choose a quiz'=>__('Choose a quiz','nvs-forge-lms'),'No published quizzes found.'=>__('No published quizzes found.','nvs-forge-lms'),'Display mode'=>__('Display mode','nvs-forge-lms'),'All questions'=>__('All questions','nvs-forge-lms'),'One question at a time'=>__('One question at a time','nvs-forge-lms'),'Unavailable quiz'=>__('Unavailable quiz','nvs-forge-lms')],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';window.forgeQuizOptions='.wp_json_encode($options,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';','before');
});
add_action('add_meta_boxes_forge_quiz',function(){add_meta_box('forge_questions',__('Questions','nvs-forge-lms'),'forge_quiz_editor','forge_quiz');});
function forge_quiz_editor($post){
 wp_nonce_field('forge_quiz_save','forge_quiz_nonce');
 $rows=get_post_meta($post->ID,'_forge_questions',true); if(!is_array($rows)||!$rows)$rows=[['question'=>'','options'=>['','','',''],'correct'=>0]];
 echo '<p>'.esc_html__('Insert the Forge Quiz block or use this shortcode on a lesson page:','nvs-forge-lms').' <code>[forge_quiz id="'.esc_html((string)$post->ID).'"]</code></p>';
 echo '<div id="forge-questions">'; foreach($rows as $i=>$r) forge_quiz_row($i,$r); echo '</div><button type="button" class="button" id="forge-add">'.esc_html__('Add question','nvs-forge-lms').'</button><template id="forge-template">'; forge_quiz_row('INDEX',['question'=>'','options'=>['','','',''],'correct'=>0]); echo '</template>';
 wp_enqueue_script('forge-quiz-admin',plugins_url('admin.js',__FILE__),[],'1.2.5',true);
}
function forge_quiz_row($i,$r){
 $base='forge_questions['.$i.']'; echo '<fieldset class="forge-question-panel"><legend><button type="button" class="button-link forge-question-toggle" aria-expanded="true"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span> '.esc_html__('Question','nvs-forge-lms').' <span class="forge-question-number"></span></button></legend><div class="forge-question-body"><p><label>'.esc_html__('Question','nvs-forge-lms').'<br><input class="widefat" name="'.esc_attr($base.'[question]').'" value="'.esc_attr($r['question']).'"></label></p>';
 $options=array_values((array)($r['options']??[]));
 $keys=array_keys((array)($r['options']??[]));
 $correct=array_search((int)($r['correct']??0),$keys,true);
 echo '<div class="forge-option-list">';
 foreach($options as $j=>$option) forge_quiz_option($base,$j,$option,$correct);
 echo '</div><div class="forge-question-actions"><button type="button" class="button forge-add-option">'.esc_html__('Add answer','nvs-forge-lms').'</button><template class="forge-option-template">';
 forge_quiz_option($base,'OPTION','',-1);
 echo '</template>';

 echo '<button type="button" class="button forge-remove">'.esc_html__('Remove question','nvs-forge-lms').'</button></div></div></fieldset>';
}
function forge_quiz_option($base,$j,$option,$correct){
 echo '<p class="forge-option"><label>'.esc_html__('Answer','nvs-forge-lms').' <span class="forge-option-number">'.esc_html(is_numeric($j)?(string)($j+1):'').'</span> <input class="regular-text forge-option-text" name="'.esc_attr($base.'[options]['.$j.']').'" value="'.esc_attr($option).'"></label> <label class="forge-correct-label"><input type="radio" class="forge-option-correct" name="'.esc_attr($base.'[correct]').'" value="'.esc_attr((string)$j).'" '.checked($correct,$j,false).'><span class="screen-reader-text">'.esc_html__('Correct answer','nvs-forge-lms').'</span></label> <button type="button" class="button forge-remove-option" aria-label="'.esc_attr__('Remove answer','nvs-forge-lms').'" title="'.esc_attr__('Remove answer','nvs-forge-lms').'"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button></p>';
}
add_action('save_post_forge_quiz',function($id){
 if(!current_user_can('manage_options')||wp_is_post_revision($id)||wp_is_post_autosave($id)||!isset($_POST['forge_quiz_nonce'])||!is_string($_POST['forge_quiz_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['forge_quiz_nonce'])),'forge_quiz_save'))return;
 $input = isset($_POST['forge_questions']) && is_array($_POST['forge_questions']) ? map_deep(wp_unslash($_POST['forge_questions']), 'sanitize_text_field') : [];
 $rows=[]; foreach($input as $r){if(!is_array($r))continue;$q=isset($r['question'])&&is_string($r['question'])?sanitize_text_field($r['question']):'';$opts=array_map(static function($v){return is_string($v)?sanitize_text_field($v):'';},(array)($r['options']??[]));$opts=array_filter($opts,function($v){return $v!=='';});$c=isset($r['correct'])&&is_scalar($r['correct'])&&ctype_digit((string)$r['correct'])?(int)$r['correct']:-1;if($q&&count($opts)>=2&&isset($opts[$c]))$rows[]=['question'=>$q,'options'=>array_values($opts),'correct'=>array_search($c,array_keys($opts),true)];} update_post_meta($id,'_forge_questions',$rows);
});
add_shortcode('forge_quiz','forge_quiz_render');
function forge_quiz_render($atts){
 $id=absint($atts['id']??0);$page=get_queried_object_id(); if(get_post_type($id)!=='forge_quiz'||get_post_status($id)!=='publish'||get_post_type($page)!=='page'||get_post_status($page)!=='publish')return '';
 $course=NVS_Forge_Course_Access::course_for_page($page); if($course&&!NVS_Forge_Course_Access::has_access($course,get_current_user_id()))return '';
 if(!is_user_logged_in())return '<p>'.esc_html__('Log in to take this quiz.','nvs-forge-lms').'</p>';
 $rows=get_post_meta($id,'_forge_questions',true);if(!is_array($rows)||!$rows)return '';
 wp_enqueue_style('forge-quiz',plugins_url('quiz.css',__FILE__),[],NVSFL_VERSION);
 $step=($atts['display']??'all')==='single';
 wp_enqueue_script('forge-quiz-view',plugins_url('view.js',__FILE__),[],NVSFL_VERSION,true);
 $result=null;$answers=[];
 if(isset($_POST['forge_quiz_nonce']) && is_string($_POST['forge_quiz_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['forge_quiz_nonce'])),'forge_quiz_'.$id.'_'.$page) && isset($_POST['forge_quiz_id']) && is_string($_POST['forge_quiz_id']) && absint(sanitize_text_field(wp_unslash($_POST['forge_quiz_id'])))===$id){
 $raw=isset($_POST['forge_answers']) && is_array($_POST['forge_answers']) ? map_deep(wp_unslash($_POST['forge_answers']), 'sanitize_text_field') : [];$score=0;foreach($rows as $i=>$r){if(!isset($raw[$i])||!is_scalar($raw[$i])||!ctype_digit((string)$raw[$i])||!isset($r['options'][(int)$raw[$i]]))continue;$answers[$i]=(int)$raw[$i];if($answers[$i]===(int)$r['correct'])$score++;} if(count($answers)===count($rows)){$result=round(100*$score/count($rows));add_user_meta(get_current_user_id(),'_forge_quiz_attempt',['quiz'=>$id,'page'=>$page,'score'=>$score,'total'=>count($rows),'date'=>time(),'course'=>forge_results_course($page)]);forge_email_send('quiz',get_current_user_id(),forge_results_course($page),['{quiz_name}'=>get_the_title($id),'{quiz_score}'=>$result.'%']);}}
 // Only restore position after a verified, fully graded submission.
 $result_top = null;
 if ( null !== $result && isset( $_POST['forge_quiz_top'] ) && is_string( $_POST['forge_quiz_top'] ) ) {
     $top = sanitize_text_field( wp_unslash( $_POST['forge_quiz_top'] ) );
     if ( preg_match( '/^[0-9]{1,5}$/D', $top ) ) {
         $result_top = $top;
     }
 }
 ob_start();echo '<section class="forge-quiz"><h2>'.esc_html(html_entity_decode(get_the_title($id), ENT_QUOTES | ENT_HTML5, 'UTF-8')).'</h2><form method="post"'.($step&&$result===null?' data-forge-steps':'').'>';wp_nonce_field('forge_quiz_'.$id.'_'.$page,'forge_quiz_nonce');echo '<input type="hidden" name="forge_quiz_id" value="'.esc_attr((string)$id).'">';
 foreach($rows as $i=>$r){echo '<fieldset><legend>'.esc_html(($i+1).'. '.$r['question']).'</legend>';foreach($r['options'] as $j=>$option){echo '<label><input type="radio" required name="forge_answers['.esc_attr((string)$i).']" value="'.esc_attr((string)$j).'" '.checked($answers[$i]??-1,$j,false).' '.disabled($result!==null,true,false).'> '.esc_html($option).'</label>';}if($result!==null){echo '<p class="forge-quiz-feedback"><strong>'.esc_html($answers[$i]===(int)$r['correct']?__('Correct','nvs-forge-lms'):__('Incorrect','nvs-forge-lms')).'</strong> — '.esc_html($r['options'][$r['correct']]).'</p>';}echo '</fieldset>';}
 /* translators: %1$s: Current question number. %2$s: Total number of questions. */
 $question_counter_format = __('Question %1$s of %2$s','nvs-forge-lms');
 if($step&&$result===null)echo '<div class="forge-quiz-nav" hidden><p class="forge-quiz-counter" role="status" data-format="'.esc_attr($question_counter_format).'"></p><button type="button" class="button wp-element-button forge-prev">'.esc_html__('Previous','nvs-forge-lms').'</button> <button type="button" class="button wp-element-button forge-next">'.esc_html__('Next','nvs-forge-lms').'</button></div>';
 if ( null === $result ) {
     echo '<button class="button wp-element-button" type="submit">' . esc_html__( 'Submit Quiz', 'nvs-forge-lms' ) . '</button>';
 } else {
     echo '<p class="forge-quiz-result" role="status" tabindex="-1"';
     if ( null !== $result_top ) {
         echo ' data-forge-result-top="' . esc_attr( $result_top ) . '"';
     }
     echo '><strong>' . esc_html__( 'Quiz result', 'nvs-forge-lms' ) . ': ' . esc_html( (string) $result ) . '%</strong></p>';
     echo '<a class="button wp-element-button" href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html__( 'Retake Quiz', 'nvs-forge-lms' ) . '</a>';
 }
 echo '</form></section>';
 return ob_get_clean();
}

require_once __DIR__.'/results.php';
