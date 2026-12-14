<?php
/**
 * Plugin Name: NVS Forge Learning for WooCommerce
 * Description: Page-based learning, WooCommerce course access, progress, practice and audio tools.
 * Version: 1.2.29
 * Plugin URI: https://nvsforge.com/plugins/forge-lms/
 * Author: NVS Forge
 * Author URI: https://nvsforge.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Text Domain: nvs-forge-lms
 * Domain Path: /languages
 */
if (!defined('ABSPATH')) exit;
define('NVSFL_VERSION', '1.2.29');
// Block API v3 was introduced in WordPress 6.3. Keep PHP and editor registration in sync.
define( 'NVSFL_BLOCK_API_VERSION', version_compare( get_bloginfo( 'version' ), '6.3', '>=' ) ? 3 : 2 );
require_once __DIR__.'/modules/connect/connect.php';
require_once __DIR__.'/modules/connect/newsletter.php';
require_once __DIR__.'/modules/connect/survey.php';
register_deactivation_hook(__FILE__, function(){ wp_clear_scheduled_hook('nvsfl_connect_heartbeat'); });
add_action('init', function () {
    global $wp_textdomain_registry;
    $wp_textdomain_registry->set_custom_path('nvs-forge-lms', __DIR__ . '/languages');
}, 0);
add_action('plugins_loaded', function () {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', 'forge_lms_dependency_notice');
        add_action('network_admin_notices', 'forge_lms_dependency_notice');
        // Keep configured protected pages closed while the dependency is unavailable.
        add_action('template_redirect', function () {
            if (!is_singular('page')) return;
            $id = get_queried_object_id();
            foreach ((array) get_option('nvsforgeca_courses_v1', []) as $course) {
                if (in_array($id, array_map('intval', (array) ($course['pages'] ?? [])), true)) {
                    nocache_headers();
                    wp_die(esc_html__('NVS Forge Learning for WooCommerce requires WooCommerce to be installed and active.', 'nvs-forge-lms'), '', ['response'=>503]);
                }
            }
        }, 0);
        return;
    }
    // Avoid duplicate class registration.
    if (class_exists('NVS_Forge_Course_Access') || class_exists('NVS_Forge_Course_Progress')) {
        add_action('admin_notices', function(){
            if (!forge_lms_dependency_notice_allowed()) return;
            echo '<div class="notice notice-error"><p>'.esc_html__('NVS Forge Learning for WooCommerce: deactivate the original standalone learning plugins before using NVS Forge Learning for WooCommerce.', 'nvs-forge-lms').'</p></div>';
        });
        return;
    }
    add_action('admin_init', function(){ register_setting('forge_lms_settings','forge_sidebar',['type'=>'string','sanitize_callback'=>function($v){return in_array($v,['off','left','right'],true)?$v:'off';}]); });
    add_action('admin_init', function(){
        foreach (['forge_quiz_label','forge_quizzes_label'] as $option) register_setting('forge_lms_settings',$option,['type'=>'string','sanitize_callback'=>'sanitize_text_field','default'=>'']);
    });
    add_action('admin_menu', function(){
        add_menu_page('NVS Forge Learning for WooCommerce',__('NVS Forge Learning','nvs-forge-lms'),'manage_options','forge-lms','forge_lms_dashboard','dashicons-welcome-learn-more',56);
        add_submenu_page('forge-lms', __('Overview','nvs-forge-lms'), __('Overview','nvs-forge-lms'), 'manage_options', 'forge-lms', 'forge_lms_dashboard');
    }, 5);
    add_action('admin_enqueue_scripts', function () {
        $screen = get_current_screen();
        if (!$screen) return;
        $pages = ['forge-lms','forge-lms-settings','forge-lms-feedback','forge-students','forge-course-access','forge-progress'];
        $page = isset($_GET['page']) && is_string($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection.
        if (!in_array($page, $pages, true) && $screen->post_type !== 'forge_quiz') return;
        add_filter('admin_body_class', function ($classes) { return $classes . ' nvs-forge-admin'; });
        if ('forge-lms-feedback' === $page) wp_enqueue_script('nvsfl-feedback', plugins_url('assets/feedback.js', __FILE__), [], NVSFL_VERSION, true);
        wp_enqueue_style('nvs-forge-lms-admin-layout', plugins_url('assets/admin-layout.css', __FILE__), [], '1.2.29');
    });
    require_once __DIR__.'/modules/access/forge-course-access.php';
    require_once __DIR__.'/modules/progress/forge-course-progress.php';
    require_once __DIR__.'/modules/practice/forge-practice-block.php';
    require_once __DIR__.'/modules/audio/forge-browser-reader.php';
    require_once __DIR__.'/modules/quiz/quiz.php';
    require_once __DIR__.'/modules/access/enrollment.php';
    require_once __DIR__.'/modules/students/students.php';
    require_once __DIR__.'/modules/email/email.php';
    add_shortcode('forge_course_progress', ['NVS_Forge_Course_Progress','shortcode']);
    add_shortcode('forge_audio', 'forge_audio_render');
});
function forge_lms_dependency_notice_allowed(){
    if (!current_user_can('activate_plugins')) return false;
    $screen = get_current_screen();
    return $screen && in_array($screen->base, ['plugins', 'plugins-network'], true);
}
function forge_lms_dependency_notice(){
    if (!forge_lms_dependency_notice_allowed()) return;
    echo '<div class="notice notice-error"><p>'.esc_html__('NVS Forge Learning for WooCommerce requires WooCommerce to be installed and active.', 'nvs-forge-lms').'</p></div>';
}
function forge_lms_dashboard(){
    if (!current_user_can('manage_options')) return;
    echo '<div class="wrap"><h1>'.esc_html__('Welcome to NVS Forge Learning for WooCommerce','nvs-forge-lms').'</h1><p>NVS Forge Learning for WooCommerce 1.2.29 · NVS Forge</p><p>'.esc_html__('NVS Forge Learning for WooCommerce turns WordPress pages into online courses.','nvs-forge-lms').'</p>';
    nvsfl_newsletter_panel();
    nvsfl_survey_panel();
    echo '<h2>'.esc_html__('Getting started','nvs-forge-lms').'</h2><ol>';
    foreach ([
        __('Create a parent page for each course and child pages for its lessons.','nvs-forge-lms'),
        __('In Course Progress, select the pages to track and arrange them in lesson order. Students mark lessons complete manually.','nvs-forge-lms'),
        __('In Course Access, configure protected pages and link WooCommerce products.','nvs-forge-lms'),
        __('Add learning activities using the NVS Forge Learning for WooCommerce blocks in the WordPress editor.','nvs-forge-lms'),
        __('Use Students for progress and assessment history, and Course Progress for tracking configuration.','nvs-forge-lms'),
        __('Use Settings to configure the optional course navigation sidebar.','nvs-forge-lms'),
    ] as $step) echo '<li>'.esc_html($step).'</li>';
    echo '</ol><h2>'.esc_html__('Gutenberg blocks','nvs-forge-lms').'</h2><dl>';
    foreach (['Forge Practice'=>__('Ungraded exercises with immediate feedback.','nvs-forge-lms'),'Forge Quiz'=>__('Create quizzes in the Quizzes menu, then insert them into lessons for graded assessments.','nvs-forge-lms'),'Forge Audio'=>__('Browser-based narration and dialogues with playback controls.','nvs-forge-lms')] as $name=>$description) echo '<dt><strong>'.esc_html($name).'</strong></dt><dd>'.esc_html($description).'</dd>';
    echo '</dl><h2>'.esc_html__('Available shortcodes','nvs-forge-lms').'</h2><table class="widefat striped" style="max-width:100%"><tbody>';
    foreach (['[forge_quiz id="123"]'=>__('Embed a quiz using its ID.','nvs-forge-lms'),'[forge_audio]Text[/forge_audio]'=>__('Audio reader','nvs-forge-lms')] as $code=>$description) echo '<tr><td><code>'.esc_html($code).'</code></td><td>'.esc_html($description).'</td></tr>';
    echo '</tbody></table><h2>WooCommerce</h2><p>'.esc_html__('WooCommerce is required. Students enroll through qualifying WooCommerce orders and access My Courses and My Results through My Account.','nvs-forge-lms').'</p></div>';
}
add_action('admin_menu', function(){
    if (!isset($GLOBALS['admin_page_hooks']['forge-lms'])) return;
    add_submenu_page('forge-lms', __('Settings','nvs-forge-lms'), __('Settings','nvs-forge-lms'), 'manage_options', 'forge-lms-settings', 'forge_lms_settings_page');
}, 99);
function forge_lms_settings_page(){
    if (!current_user_can('manage_options')) return;
    echo '<div class="wrap"><h1>NVS Forge Learning for WooCommerce — '.esc_html__('Settings','nvs-forge-lms').'</h1>';
    echo '<nav class="nav-tab-wrapper"><a class="nav-tab" href="'.esc_url(admin_url('admin.php?page=forge-lms-settings')).'">'.esc_html__('General','nvs-forge-lms').'</a><a class="nav-tab" href="'.esc_url(admin_url('admin.php?page=forge-lms-settings&tab=emails')).'">'.esc_html__('Emails','nvs-forge-lms').'</a></nav>';
    // Read-only navigation and allowlisted notices; saving uses a separate nonce-protected POST handler.
    // phpcs:disable WordPress.Security.NonceVerification.Recommended
    $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : '';
    $status = isset($_GET['email_status']) && is_string($_GET['email_status']) ? sanitize_key(wp_unslash($_GET['email_status'])) : '';
    // phpcs:enable WordPress.Security.NonceVerification.Recommended
    if ($tab === 'emails') {
        $messages = ['saved'=>__('Settings saved.','nvs-forge-lms'),'sent'=>__('Test accepted by the mail system.','nvs-forge-lms'),'failed'=>__('Test email failed.','nvs-forge-lms')];
        if (isset($messages[$status])) echo '<p>'.esc_html($messages[$status]).'</p>';
        forge_email_settings_page();
        echo '</div>';
        return;
    }
    settings_errors();
    echo '<form method="post" action="options.php">';
    settings_fields('forge_lms_settings');
    echo '<h2>'.esc_html__('Course navigation','nvs-forge-lms').'</h2><table class="form-table" role="presentation"><tr><th scope="row"><label for="forge_sidebar">'.esc_html__('Course sidebar','nvs-forge-lms').'</label></th><td><select id="forge_sidebar" name="forge_sidebar">';
    foreach (['off'=>__('Disabled','nvs-forge-lms'),'left'=>__('Left','nvs-forge-lms'),'right'=>__('Right','nvs-forge-lms')] as $v=>$label) echo '<option value="'.esc_attr($v).'" '.selected(get_option('forge_sidebar','left'),$v,false).'>'.esc_html($label).'</option>';
    echo '</select><p class="description">'.esc_html__('Select a sidebar position for configured lesson pages.','nvs-forge-lms').'</p></td></tr></table>';
    echo '<h2>'.esc_html__('Assessment labels','nvs-forge-lms').'</h2><table class="form-table" role="presentation">';
    foreach (['forge_quiz_label'=>[__('Singular label','nvs-forge-lms'),__('Quiz','nvs-forge-lms')],'forge_quizzes_label'=>[__('Plural label','nvs-forge-lms'),__('Quizzes','nvs-forge-lms')]] as $option=>$labels) {
        echo '<tr><th scope="row"><label for="'.esc_attr($option).'">'.esc_html($labels[0]).'</label></th><td><input type="text" class="regular-text" id="'.esc_attr($option).'" name="'.esc_attr($option).'" value="'.esc_attr(get_option($option,'')).'" placeholder="'.esc_attr($labels[1]).'"></td></tr>';
    }
    echo '</table><p class="description">'.esc_html__('Customize assessment labels in My Results. Leave blank to use the translated defaults.','nvs-forge-lms').'</p>';
    submit_button();
    echo '</form>';
    nvsfl_connect_settings_panel();
    echo '</div>';
}
register_activation_hook(__FILE__, function(){ if (!class_exists('WooCommerce')) wp_die(esc_html__('NVS Forge Learning for WooCommerce requires WooCommerce to be installed and active.', 'nvs-forge-lms'), '', ['back_link'=>true]); add_rewrite_endpoint('restrict-pages-overview', EP_ROOT|EP_PAGES); add_rewrite_endpoint('forge-results', EP_ROOT|EP_PAGES); flush_rewrite_rules(); });
register_deactivation_hook(__FILE__, function(){ delete_option('rewrite_rules'); });

function forge_lms_dictionary_json(){ $out = [
    'Select a page' => __('Select a page', 'nvs-forge-lms'),
    'Link a WooCommerce product to a course and select the pages to protect. The parent page remains public unless selected.' => __('Link a WooCommerce product to a course and select the pages to protect. The parent page remains public unless selected.', 'nvs-forge-lms'),
    'Settings saved.' => __('Settings saved.', 'nvs-forge-lms'),
    'Settings' => __('Settings', 'nvs-forge-lms'),
    'Logged-out visitor' => __('Logged-out visitor', 'nvs-forge-lms'),
    'Select My Account for the login redirect.' => __('Select My Account for the login redirect.', 'nvs-forge-lms'),
    'Customer without access' => __('Customer without access', 'nvs-forge-lms'),
    'Select the access denied page.' => __('Select the access denied page.', 'nvs-forge-lms'),
    'Administrators' => __('Administrators', 'nvs-forge-lms'),
    'Access without purchase' => __('Access without purchase', 'nvs-forge-lms'),
    'Eligible orders' => __('Eligible orders', 'nvs-forge-lms'),
    'Completed' => __('Completed', 'nvs-forge-lms'),
    'Processing' => __('Processing', 'nvs-forge-lms'),
    'Refunded or cancelled orders do not grant access.' => __('Refunded or cancelled orders do not grant access.', 'nvs-forge-lms'),
    'Protected courses' => __('Protected courses', 'nvs-forge-lms'),
    'Use the arrows to reorder courses and pages. Save to apply the order to the dashboard.' => __('Use the arrows to reorder courses and pages. Save to apply the order to the dashboard.', 'nvs-forge-lms'),
    '+ Add course' => __('+ Add course', 'nvs-forge-lms'),
    'Save courses' => __('Save courses', 'nvs-forge-lms'),
    'Save' => __('Save', 'nvs-forge-lms'),
    'Dashboard:' => __('Dashboard:', 'nvs-forge-lms'),
    'My Account → My Courses.' => __('My Account → My Courses.', 'nvs-forge-lms'),
    'Important:' => __('Important:', 'nvs-forge-lms'),
    'Course progress is configured in NVS Forge Learning for WooCommerce under Course Progress.' => __('Course progress is configured in NVS Forge Learning for WooCommerce under Course Progress.', 'nvs-forge-lms'),
    'Course' => __('Course', 'nvs-forge-lms'),
    'Parent page:' => __('Parent page:', 'nvs-forge-lms'),
    'Select' => __('Select', 'nvs-forge-lms'),
    'Products granting access:' => __('Products granting access:', 'nvs-forge-lms'),
    'Pages to protect:' => __('Pages to protect:', 'nvs-forge-lms'),
    'Remove this course' => __('Remove this course', 'nvs-forge-lms'),
    'Select a parent page with child pages.' => __('Select a parent page with child pages.', 'nvs-forge-lms'),
    'Access denied.' => __('Access denied.', 'nvs-forge-lms'),
    'Purchase this course to access this lesson.' => __('Purchase this course to access this lesson.', 'nvs-forge-lms'),
    'Log in to access this lesson.' => __('Log in to access this lesson.', 'nvs-forge-lms'),
    'Access restricted' => __('Access restricted', 'nvs-forge-lms'),
    'Log in to view your courses.' => __('Log in to view your courses.', 'nvs-forge-lms'),
    'You do not have access to any online courses yet.' => __('You do not have access to any online courses yet.', 'nvs-forge-lms'),
    'Move up' => __('Move up', 'nvs-forge-lms'),
    'Move down' => __('Move down', 'nvs-forge-lms'),
    'Configure each course. The parent title is used automatically, but no progress bar appears on the parent page.' => __('Configure each course. The parent title is used automatically, but no progress bar appears on the parent page.', 'nvs-forge-lms'),
    'Select the pages to track and use the arrows to reorder them:' => __('Select the pages to track and use the arrows to reorder them:', 'nvs-forge-lms'),
    'Select a parent page.' => __('Select a parent page.', 'nvs-forge-lms'),
    'Require completion of the parent course page' => __('Require completion of the parent course page', 'nvs-forge-lms'),
    'Include the parent page in overall course progress.' => __('Include the parent page in overall course progress.', 'nvs-forge-lms'),
    'No child pages found.' => __('No child pages found.', 'nvs-forge-lms'),
    'Please log in.' => __('Please log in.', 'nvs-forge-lms'),
    'Session expired. Reload the page.' => __('Session expired. Reload the page.', 'nvs-forge-lms'),
    'This page is not part of a configured course.' => __('This page is not part of a configured course.', 'nvs-forge-lms'),
    'Invalid status.' => __('Invalid status.', 'nvs-forge-lms'),
    'Unable to save progress.' => __('Unable to save progress.', 'nvs-forge-lms'),
    'Course progress' => __('Course progress', 'nvs-forge-lms'),
    'Loading your progress...' => __('Loading your progress...', 'nvs-forge-lms'),
    'Loading...' => __('Loading...', 'nvs-forge-lms'),
    '✓ Course completed' => __('✓ Course completed', 'nvs-forge-lms'),
    'Display mode' => __('Display mode', 'nvs-forge-lms'),
    'All questions' => __('All questions', 'nvs-forge-lms'),
    'One question at a time' => __('One question at a time', 'nvs-forge-lms'),
    'Previous lesson' => __('Previous lesson', 'nvs-forge-lms'),
    'Next lesson' => __('Next lesson', 'nvs-forge-lms'),
    'Lesson ' => __('Lesson ', 'nvs-forge-lms'),
    'Lesson navigation' => __('Lesson navigation', 'nvs-forge-lms'),
    'Log in to save your progress.' => __('Log in to save your progress.', 'nvs-forge-lms'),
    'Invalid server response (HTTP ' => __('Invalid server response (HTTP ', 'nvs-forge-lms'),
    'Connection error.' => __('Connection error.', 'nvs-forge-lms'),
    ' lessons completed' => __(' lessons completed', 'nvs-forge-lms'),
    'Mark incomplete' => __('Mark incomplete', 'nvs-forge-lms'),
    '✓ Mark complete' => __('✓ Mark complete', 'nvs-forge-lms'),
    '✓ Lesson completed' => __('✓ Lesson completed', 'nvs-forge-lms'),
    'Have you completed this lesson?' => __('Have you completed this lesson?', 'nvs-forge-lms'),
    'Saving...' => __('Saving...', 'nvs-forge-lms'),
    'Progress saved.' => __('Progress saved.', 'nvs-forge-lms'),
    'Listen to the dialogue' => __('Listen to the dialogue', 'nvs-forge-lms'),
    'Voice selection' => __('Voice selection', 'nvs-forge-lms'),
    'Voice 1' => __('Voice 1', 'nvs-forge-lms'),
    'Voice 2' => __('Voice 2', 'nvs-forge-lms'),
    'First speaker voice' => __('First speaker voice', 'nvs-forge-lms'),
    'Second speaker voice' => __('Second speaker voice', 'nvs-forge-lms'),
    '▶ Play' => __('▶ Play', 'nvs-forge-lms'),
    '■ Stop' => __('■ Stop', 'nvs-forge-lms'),
    'Speed' => __('Speed', 'nvs-forge-lms'),
    'Slow' => __('Slow', 'nvs-forge-lms'),
    'Moderate' => __('Moderate', 'nvs-forge-lms'),
    'Normal' => __('Normal', 'nvs-forge-lms'),
    'Fast' => __('Fast', 'nvs-forge-lms'),
    'Show transcript' => __('Show transcript', 'nvs-forge-lms'),
    '▶ Resume' => __('▶ Resume', 'nvs-forge-lms'),
    'Default browser voice' => __('Default browser voice', 'nvs-forge-lms'),
    'Playback finished.' => __('Playback finished.', 'nvs-forge-lms'),
    'Playing: ' => __('Playing: ', 'nvs-forge-lms'),
    'Playing…' => __('Playing…', 'nvs-forge-lms'),
    'Playback interrupted: ' => __('Playback interrupted: ', 'nvs-forge-lms'),
    'Speech playback is unavailable in this browser.' => __('Speech playback is unavailable in this browser.', 'nvs-forge-lms'),
    'Playback paused.' => __('Playback paused.', 'nvs-forge-lms'),
    'Playback stopped.' => __('Playback stopped.', 'nvs-forge-lms'),
    'Heading (optional)' => __('Heading (optional)', 'nvs-forge-lms'),
    'Practice' => __('Practice', 'nvs-forge-lms'),
    'Try again' => __('Try again', 'nvs-forge-lms'),
    'Not quite. Try again!' => __('Not quite. Try again!', 'nvs-forge-lms'),
    '✓ Correct! ' => __('✓ Correct! ', 'nvs-forge-lms'),
    'Course Access' => __('Course Access', 'nvs-forge-lms'),
    'Course Progress' => __('Course Progress', 'nvs-forge-lms'),
    'My Courses' => __('My Courses', 'nvs-forge-lms'),
    'Course navigation' => __('Course navigation', 'nvs-forge-lms'),
    'Course sidebar' => __('Course sidebar', 'nvs-forge-lms'),
    'Disabled' => __('Disabled', 'nvs-forge-lms'),
    'Left' => __('Left', 'nvs-forge-lms'),
    'Right' => __('Right', 'nvs-forge-lms'),
    'Learning tools' => __('Learning tools', 'nvs-forge-lms'),
    'Active' => __('Active', 'nvs-forge-lms'),
    'Not active — required for purchase-based access' => __('Not active — required for purchase-based access', 'nvs-forge-lms'),
    'Forge Practice' => __('Forge Practice', 'nvs-forge-lms'),
    'Ungraded multiple-choice exercises with instant feedback.' => __('Ungraded multiple-choice exercises with instant feedback.', 'nvs-forge-lms'),
    'Question' => __('Question', 'nvs-forge-lms'),
    'Question ' => __('Question ', 'nvs-forge-lms'),
    'Choice ' => __('Choice ', 'nvs-forge-lms'),
    'Correct answer' => __('Correct answer', 'nvs-forge-lms'),
    'Explanation shown after correct answer' => __('Explanation shown after correct answer', 'nvs-forge-lms'),
    'Add choice' => __('Add choice', 'nvs-forge-lms'),
    'Remove choice' => __('Remove choice', 'nvs-forge-lms'),
    'Remove last choice' => __('Remove last choice', 'nvs-forge-lms'),
    'Delete question' => __('Delete question', 'nvs-forge-lms'),
    'Add question' => __('Add question', 'nvs-forge-lms'),
    'Students receive immediate feedback. No grades or results are stored.' => __('Students receive immediate feedback. No grades or results are stored.', 'nvs-forge-lms'),
    '⏸ Pause' => __('⏸ Pause', 'nvs-forge-lms'),
    'Create courses using WordPress parent and child pages. Configure access and progress below.' => __('Create courses using WordPress parent and child pages. Configure access and progress below.', 'nvs-forge-lms'),
    'Course access' => __('Course access', 'nvs-forge-lms'),
    'NVS Forge Learning for WooCommerce requires WooCommerce to be installed and active.' => __('NVS Forge Learning for WooCommerce requires WooCommerce to be installed and active.', 'nvs-forge-lms'),
]; return wp_json_encode($out, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); }
