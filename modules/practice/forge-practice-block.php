<?php

if (!defined('ABSPATH')) exit;
add_action('init', function () {
    wp_register_script('forge-practice-editor', plugins_url('assets/editor.js', __FILE__), ['wp-blocks','wp-element','wp-block-editor','wp-components'], NVSFL_VERSION, true);
    wp_add_inline_script( 'forge-practice-editor', 'window.nvsflBlockApiVersion=' . (int) NVSFL_BLOCK_API_VERSION . ';', 'before' );
    wp_register_script('forge-practice-view', plugins_url('assets/view.js', __FILE__), [], NVSFL_VERSION, true);
    wp_add_inline_script('forge-practice-editor', 'window.forgeLmsStrings='.forge_lms_dictionary_json().';', 'before');
    wp_add_inline_script('forge-practice-view', 'window.forgeLmsStrings='.forge_lms_dictionary_json().';', 'before');
    wp_register_style('forge-practice-style', plugins_url('assets/style.css', __FILE__), [], NVSFL_VERSION);
    $settings = [
        'api_version' => NVSFL_BLOCK_API_VERSION,
        'editor_script_handles' => [ 'forge-practice-editor' ],
        'view_script_handles' => [ 'forge-practice-view' ],
        'editor_style_handles' => [ 'forge-practice-style' ],
        'attributes' => [
            'displayMode' => ['type'=>'string','default'=>'all'],
            'heading' => ['type'=>'string','default'=>''],
            'questions' => ['type'=>'array','default'=>[['prompt'=>'She ___ from France.','choices'=>['am','is','are'],'correct'=>1,'explanation'=>'We use “is” with she.']]],
        ],
        'render_callback' => function($attrs) {
            $heading = isset($attrs['heading']) ? sanitize_text_field($attrs['heading']) : '';
            $questions = isset($attrs['questions']) && is_array($attrs['questions']) ? $attrs['questions'] : [];
            if (!$questions) return '';
            $single = isset($attrs['displayMode']) && $attrs['displayMode'] === 'single';
            $out = '<section class="nvs-forge-practice"'.($single ? ' data-practice-steps' : '').' aria-label="'.esc_attr($heading !== '' ? $heading : __('Practice','nvs-forge-lms')).'">';
            if ($heading !== '') $out .= '<h3 class="nvs-forge-practice-heading">'.esc_html($heading).'</h3>';
            foreach ($questions as $i=>$q) {
                if (!is_array($q)) continue;
                $prompt = isset($q['prompt']) ? sanitize_text_field($q['prompt']) : '';
                $choices = isset($q['choices']) && is_array($q['choices']) ? array_values($q['choices']) : [];
                $correct = isset($q['correct']) ? (int)$q['correct'] : -1;
                $explanation = isset($q['explanation']) ? sanitize_textarea_field($q['explanation']) : '';
                if (!$prompt || count($choices)<2 || $correct<0 || $correct>=count($choices)) continue;
                $out .= '<fieldset class="nvs-forge-practice-question" data-correct="'.esc_attr($correct).'">';
                $out .= '<legend class="nvs-forge-practice-prompt">'.esc_html(($i+1).'. '.$prompt).'</legend>';
                $out .= '<div class="nvs-forge-practice-options">';
                 $group = wp_unique_id('forge-practice-');
                foreach ($choices as $j=>$choice) {
                    $out .= '<label class="nvs-forge-practice-choice"><input type="radio" class="nvs-forge-practice-option" name="'.esc_attr($group).'" data-index="'.esc_attr($j).'" value="'.esc_attr($j).'"><span>'.esc_html($choice).'</span></label>';
                }
                $out .= '</div><p class="nvs-forge-practice-feedback" tabindex="-1" role="status" aria-live="polite"></p>';
                $out .= '<p class="nvs-forge-practice-explanation" hidden>'.esc_html($explanation).'</p>';
                $out .= '<button type="button" class="nvs-forge-practice-reset" hidden style="display:none!important">'.esc_html__('Try again','nvs-forge-lms').'</button></fieldset>';
            }
            if ($single) {
                /* translators: %1$s: Current question number. %2$s: Total number of questions. */
                $question_counter_format = __('Question %1$s of %2$s','nvs-forge-lms');
                $out .= '<div class="nvs-forge-practice-nav" hidden><p class="nvs-forge-practice-counter" role="status" data-format="'.esc_attr($question_counter_format).'"></p><button type="button" class="button wp-element-button nvs-forge-practice-prev">'.esc_html__('Previous','nvs-forge-lms').'</button> <button type="button" class="button wp-element-button nvs-forge-practice-next">'.esc_html__('Next','nvs-forge-lms').'</button></div>';
            }
            // Also cover template parts, synced patterns and secondary loops.
            wp_enqueue_style( 'forge-practice-style' );
            return $out.'</section>';
        }
    ];
    register_block_type('nvs-forge-lms/practice', $settings);
});

add_action( 'wp_enqueue_scripts', function () {
    // Load CSS in the head when the queried post contains a practice block.
    if ( is_singular() && has_block( 'nvs-forge-lms/practice', get_queried_object() ) ) {
        wp_enqueue_style( 'forge-practice-style' );
    }
} );
