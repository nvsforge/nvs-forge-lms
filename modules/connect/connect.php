<?php
if (!defined('ABSPATH')) exit;
function nvsfl_connect_report() {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    $pro = ''; $active = false; $installed = false;
    foreach (get_plugins() as $file => $headers) {
        if (preg_match('~^(?:nvs-)?forge-lms-pro/~', $file) || in_array($headers['Name'], ['Forge LMS Pro','NVS Forge LMS Pro','NVS Forge Learning Pro','NVS Forge Learning for WooCommerce Pro'], true)) {
            $installed = true; $active = is_plugin_active($file); $pro = substr(preg_replace('/[^0-9A-Za-z.+_-]/', '', $headers['Version']), 0, 32); break;
        }
    }
    return ['site_url'=>untrailingslashit(home_url()),'lms_version'=>NVSFL_VERSION,'pro_installed'=>$installed,'pro_active'=>$active,'pro_version'=>$pro];
}
function nvsfl_connect_request($operation, $body) {
    $response = wp_remote_post('https://nvsforge.com/wp-json/nvs-connect/v1/'.$operation, ['timeout'=>10,'redirection'=>0,'sslverify'=>true,'headers'=>['Content-Type'=>'application/json'],'body'=>wp_json_encode($body)]);
    if (is_wp_error($response)) return [];
    $code = wp_remote_retrieve_response_code($response);
    $data = json_decode(wp_remote_retrieve_body($response), true);
    return $code >= 200 && $code < 300 && is_array($data) ? $data : [];
}
function nvsfl_connect_state() { return (array)get_option('nvsfl_connect_state', []); }
function nvsfl_connect_save($state) { update_option('nvsfl_connect_state', $state, false); }
// Remove the legacy weekly event; reporting is driven by changed installation data.
add_action('init', function(){
    if (wp_next_scheduled('nvsfl_connect_heartbeat')) wp_clear_scheduled_hook('nvsfl_connect_heartbeat');
});
function nvsfl_connect_can_report($s) {
    return !empty($s['enabled']) && !empty($s['uuid']) && !empty($s['token']) && ($s['site']??'')===untrailingslashit(home_url());
}
function nvsfl_connect_send_report($automatic = true, $changed_only = false) {
    $s = nvsfl_connect_state();
    if (!nvsfl_connect_can_report($s)) return false;
    $report = nvsfl_connect_report();
    $fingerprint = hash('sha256', wp_json_encode($report));
    if ($changed_only && ($s['last_reported_fingerprint']??'') === $fingerprint) return false;
    // Limit retries for the same payload, without delaying a new installation change.
    if ($automatic && get_transient('nvsfl_connect_report_retry') === $fingerprint) return false;
    set_transient('nvsfl_connect_report_retry', $fingerprint, 15 * MINUTE_IN_SECONDS);
    $result = nvsfl_connect_request('heartbeat', ['uuid'=>$s['uuid'],'token'=>$s['token'],'payload'=>$report]);
    if (empty($result['reported'])) return false;
    $current = nvsfl_connect_state();
    if (nvsfl_connect_can_report($current) && $current['token'] === $s['token']) {
        $current['last_reported_version'] = $report['lms_version'];
        $current['last_reported_fingerprint'] = $fingerprint;
        delete_transient('nvsfl_connect_report_retry');
        nvsfl_connect_save($current);
    }
    return true;
}
add_action('admin_init', function(){
    if (wp_doing_ajax() || !current_user_can('manage_options')) return;
    nvsfl_connect_send_report(true, true);
});
function nvsfl_connect_enable() {
    if (!current_user_can('manage_options')) return 'failed';
    $s=nvsfl_connect_state();
    if (nvsfl_connect_can_report($s)) return 'enabled';
    if (!empty($s['token'])) return 'failed';
        $report=nvsfl_connect_report();
        $r=nvsfl_connect_request('register',['consent'=>true,'policy_version'=>'1','payload'=>$report]);
        if (isset($r['uuid'],$r['token']) && is_string($r['uuid']) && wp_is_uuid($r['uuid'],4) && is_string($r['token']) && preg_match('/\A[a-f0-9]{64}\z/',$r['token'])) {
            nvsfl_connect_save(['enabled'=>true,'uuid'=>$r['uuid'],'token'=>$r['token'],'site'=>$report['site_url'],'last_reported_version'=>$report['lms_version'],'last_reported_fingerprint'=>hash('sha256', wp_json_encode($report))]); delete_transient('nvsfl_connect_report_retry'); return 'enabled';
        }
    return 'failed';
}
function nvsfl_connect_disable() {
    if (!current_user_can('manage_options')) return 'failed';
    $s=nvsfl_connect_state();
        $s['enabled']=false; nvsfl_connect_save($s); wp_clear_scheduled_hook('nvsfl_connect_heartbeat'); delete_transient('nvsfl_connect_report_retry');
        $notice='pending';
        if (empty($s['token']) || !empty(nvsfl_connect_request('revoke',['uuid'=>$s['uuid'],'token'=>$s['token']])['revoked'])) { delete_option('nvsfl_connect_state'); $notice='disabled'; }
    return $notice;
}
function nvsfl_connect_admin_action() {
    if (!current_user_can('manage_options')) wp_die(esc_html__('Access denied.','nvs-forge-lms'));
    check_admin_referer('nvsfl_connect_action');
    $op=isset($_POST['operation']) && is_string($_POST['operation']) ? sanitize_key(wp_unslash($_POST['operation'])) : '';
    $s=nvsfl_connect_state(); $notice='failed';
    if ('enable'===$op && empty($s['token']) && isset($_POST['consent']) && '1'===$_POST['consent']) {
        $notice=nvsfl_connect_enable();
    } elseif ('disable'===$op) {
        $notice=nvsfl_connect_disable();
    } elseif ('report'===$op && !empty($s['enabled']) && !empty($s['token']) && ($s['site']??'')===untrailingslashit(home_url())) {
        if (nvsfl_connect_send_report(false)) $notice='reported';
    }
    wp_safe_redirect(add_query_arg('connect_notice',$notice,admin_url('admin.php?page=forge-lms-settings&tab=general&reporting=1')).'#nvsfl-usage-reporting'); exit;
}
add_action('admin_post_nvsfl_connect', 'nvsfl_connect_admin_action');
function nvsfl_connect_settings_panel() {
    if (!current_user_can('manage_options')) return;
    $s=nvsfl_connect_state();
    $messages=['failed'=>__('Request unsuccessful. Reporting may be unavailable or rate limited.','nvs-forge-lms'),'enabled'=>__('Usage reporting enabled.','nvs-forge-lms'),'disabled'=>__('Usage reporting disabled and registration revoked.','nvs-forge-lms'),'pending'=>__('Reporting stopped locally. Remote revocation is pending; retry withdrawal.','nvs-forge-lms'),'reported'=>__('Report accepted.','nvs-forge-lms')];
    $notice=isset($_GET['connect_notice']) && is_string($_GET['connect_notice']) ? sanitize_key(wp_unslash($_GET['connect_notice'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice.
    $open = isset($_GET['reporting']) && '1' === $_GET['reporting']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only panel navigation.
    echo '<details id="nvsfl-usage-reporting" class="nvsfl-connect-card nvsfl-reporting-panel"'.($open || isset($messages[$notice]) ? ' open' : '').'><summary>'.esc_html__('Optional usage reporting','nvs-forge-lms').'</summary>';
    echo '<p>'.esc_html__('Reporting status:','nvs-forge-lms').' <strong>'.esc_html(nvsfl_connect_can_report($s) ? __('Enabled','nvs-forge-lms') : __('Disabled','nvs-forge-lms')).'</strong></p>';
    if (isset($messages[$notice])) echo '<div class="notice notice-' . esc_attr( 'failed' === $notice ? 'error' : ( 'pending' === $notice ? 'warning' : 'success' ) ) . '"><p>'.esc_html($messages[$notice]).'</p></div>';
    echo '<div><p>'.esc_html__('Help NVS Forge understand plugin adoption. If enabled, the report below is sent to nvsforge.com on registration, when an administrator visits the dashboard after a change to the LMS version or Pro installation, activation or version status, and when manually requested. No student data, email addresses or PHP errors are included. Declining does not affect LMS functionality.','nvs-forge-lms').'</p><p><a href="https://nvsforge.com/privacy-policy/">'.esc_html__('Privacy policy','nvs-forge-lms').'</a></p><pre>'.esc_html(wp_json_encode(nvsfl_connect_report(),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)).'</pre>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nvsfl_connect">'; wp_nonce_field('nvsfl_connect_action');
    if (empty($s['token'])) { echo '<p><label><input type="checkbox" name="consent" value="1" required> '.esc_html__('I consent to sending the displayed usage data to NVS Forge.','nvs-forge-lms').'</label></p>'; echo '<button class="button button-primary" name="operation" value="enable">'.esc_html__('Enable usage reporting','nvs-forge-lms').'</button>'; }
    else { if (!empty($s['enabled']) && ($s['site']??'')===untrailingslashit(home_url())) echo '<button class="button" name="operation" value="report">'.esc_html__('Send report now','nvs-forge-lms').'</button> '; echo '<button class="button" name="operation" value="disable">'.esc_html__('Withdraw consent and revoke registration','nvs-forge-lms').'</button>'; }
    echo '</form></div></details>';
}
