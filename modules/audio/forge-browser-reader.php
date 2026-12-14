<?php

if (!defined('ABSPATH')) exit;
add_action('init', function () {
 wp_register_script('forge-reader', plugins_url('reader.js', __FILE__), array(), NVSFL_VERSION, true);
 wp_add_inline_script('forge-reader', 'window.forgeLmsStrings='.forge_lms_dictionary_json().';', 'before');
    wp_register_style('forge-reader', plugins_url('reader.css', __FILE__), array(), NVSFL_VERSION);
});
function forge_audio_render($atts, $content = null) {
 if ($content === null || !trim(wp_strip_all_tags($content))) return '';
 $atts = shortcode_atts(array('title'=>__('Listen to the dialogue','nvs-forge-lms'),'speed'=>'0.9','language'=>'en-US','mode'=>'auto','transcript'=>'collapsed'), $atts, 'forge_audio');
 $language = preg_match('/^[a-z]{2,3}(?:-[a-zA-Z0-9]{2,8})*$/D', $atts['language']) ? $atts['language'] : 'en-US';
 $speed = max(0.6, min(1.2, floatval($atts['speed'])));
 $script = trim(wp_strip_all_tags(shortcode_unautop($content)));
 $lines = preg_split('/\r\n|\r|\n/', html_entity_decode($script, ENT_QUOTES, 'UTF-8'));
 $parts = array(); $speakers = array();
 foreach ($lines as $line) {
  $line=trim($line); if (!$line) continue;
  if ($atts['mode'] !== 'narration' && preg_match('/^([^:]{1,45}):\s*(.+)$/u', $line, $m)) {
   $speaker=trim($m[1]); $speech=trim($m[2]);
   if (!in_array($speaker,$speakers,true)) $speakers[]=$speaker;
  } else { $speaker=''; $speech=$line; }
  $parts[]=array('speaker'=>$speaker,'text'=>$speech);
 }
 if (!$parts) return '';
 wp_enqueue_script('forge-reader'); wp_enqueue_style('forge-reader');
 $json=wp_json_encode(array('parts'=>$parts,'speakers'=>array_slice($speakers,0,2)), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
 ob_start(); ?>
 <div class="nvs-forge-reader" data-dialogue="<?php echo esc_attr($json); ?>" data-speed="<?php echo esc_attr($speed); ?>" data-language="<?php echo esc_attr($language); ?>">
  <div class="nvs-forge-reader-title"><?php echo esc_html($atts['title']); ?></div>
  <div class="nvs-forge-reader-voices" role="group" aria-label="<?php echo esc_html__('Voice selection','nvs-forge-lms'); ?>">
   <label class="nvs-forge-reader-voice-a"><span class="ep-speaker-a"><?php echo esc_html__('Voice 1','nvs-forge-lms'); ?></span><select></select></label>
   <label class="nvs-forge-reader-voice-b"><span class="ep-speaker-b"><?php echo esc_html__('Voice 2','nvs-forge-lms'); ?></span><select></select></label>
  </div>
  <div class="nvs-forge-reader-controls">
   <button type="button" class="nvs-forge-reader-play button wp-element-button"><?php echo esc_html__('▶ Play','nvs-forge-lms'); ?></button>
   <button type="button" class="nvs-forge-reader-pause button wp-element-button" disabled><?php echo esc_html__('⏸ Pause','nvs-forge-lms'); ?></button>
   <button type="button" class="nvs-forge-reader-stop button wp-element-button" disabled><?php echo esc_html__('■ Stop','nvs-forge-lms'); ?></button>
   <select class="nvs-forge-reader-speed" aria-label="<?php echo esc_attr__('Speed','nvs-forge-lms'); ?>"><option value="0.75"><?php echo esc_html__('Slow','nvs-forge-lms'); ?></option><option value="0.9"><?php echo esc_html__('Moderate','nvs-forge-lms'); ?></option><option value="1"><?php echo esc_html__('Normal','nvs-forge-lms'); ?></option><option value="1.1"><?php echo esc_html__('Fast','nvs-forge-lms'); ?></option></select>
  </div>
  <div class="nvs-forge-reader-status" role="status" aria-live="polite"></div>
  <?php if ($atts['transcript'] !== 'hidden') { ?>
  <details <?php if ($atts['transcript'] === 'open') echo 'open'; ?>><summary><?php echo esc_html__('Show transcript','nvs-forge-lms'); ?></summary><div class="nvs-forge-reader-transcript">
   <?php foreach ($parts as $part) { ?><p><?php if ($part['speaker']) { ?><strong><?php echo esc_html($part['speaker']); ?>:</strong> <?php } echo esc_html($part['text']); ?></p><?php } ?>
  </div></details><?php } ?>
 </div>
 <?php return ob_get_clean();
}

add_action('init', function () {
 wp_register_script('forge-audio-editor', plugins_url('editor.js', __FILE__), array('wp-blocks','wp-element','wp-block-editor','wp-components','wp-i18n'), NVSFL_VERSION, true);
    wp_add_inline_script( 'forge-audio-editor', 'window.nvsflBlockApiVersion=' . (int) NVSFL_BLOCK_API_VERSION . ';', 'before' );
 wp_add_inline_script('forge-audio-editor', 'window.forgeAudioLabels='.wp_json_encode(array(
 'Forge Audio'=>__('Forge Audio','nvs-forge-lms'), 'Audio title'=>__('Audio title','nvs-forge-lms'), 'Text or dialogue'=>__('Text or dialogue','nvs-forge-lms'), 'Playback language'=>__('Playback language','nvs-forge-lms'), 'Playback mode'=>__('Playback mode','nvs-forge-lms'), 'Narration'=>__('Narration','nvs-forge-lms'), 'Dialogue'=>__('Dialogue','nvs-forge-lms'), 'Transcript'=>__('Transcript','nvs-forge-lms'), 'Collapsed'=>__('Collapsed','nvs-forge-lms'), 'Expanded'=>__('Expanded','nvs-forge-lms'), 'Hidden'=>__('Hidden','nvs-forge-lms'), 'Default playback speed'=>__('Default playback speed','nvs-forge-lms'), 'Use Speaker: text on separate lines for up to two voices.'=>__('Use Speaker: text on separate lines for up to two voices.','nvs-forge-lms')
 )).';','before');
 register_block_type('forge-lms/audio', array('api_version'=>NVSFL_BLOCK_API_VERSION,'editor_script'=>'forge-audio-editor','attributes'=>array(
 'title'=>array('type'=>'string','default'=>''), 'text'=>array('type'=>'string','default'=>''), 'language'=>array('type'=>'string','default'=>'en-US'), 'mode'=>array('type'=>'string','default'=>'dialogue'), 'speed'=>array('type'=>'string','default'=>'0.9'), 'transcript'=>array('type'=>'string','default'=>'collapsed')
 ),'render_callback'=>function($attrs){ return forge_audio_render(array('title'=>sanitize_text_field($attrs['title'] ?: __('Listen to the dialogue','nvs-forge-lms')),'language'=>sanitize_text_field($attrs['language']),'mode'=>sanitize_key($attrs['mode']),'speed'=>sanitize_text_field($attrs['speed']),'transcript'=>sanitize_key($attrs['transcript'])), sanitize_textarea_field($attrs['text'])); }));
});
