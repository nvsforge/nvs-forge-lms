<?php
if ( ! defined( 'ABSPATH' ) ) exit;
add_action( 'admin_menu', function() {
    if ( isset( $GLOBALS['admin_page_hooks']['forge-lms'] ) ) add_submenu_page( 'forge-lms', __( 'Feedback & Updates', 'nvs-forge-lms' ), __( 'Feedback & Updates', 'nvs-forge-lms' ), 'manage_options', 'forge-lms-feedback', 'nvsfl_feedback_page' );
}, 101 );
add_action( 'admin_post_nvsfl_newsletter', 'nvsfl_newsletter_action' );
function nvsfl_newsletter_action() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'nvs-forge-lms' ) );
    check_admin_referer( 'nvsfl_newsletter' );
    $op = isset( $_POST['operation'] ) && is_string( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
    $notice = 'invalid';
    if ( 'dismiss' === $op ) {
        update_user_meta( get_current_user_id(), 'nvsfl_newsletter_dismissed', '1' );
        wp_safe_redirect( admin_url( 'admin.php?page=forge-lms' ) ); exit;
    }
    $notice = nvsfl_newsletter_request_from_form( $op );
    wp_safe_redirect( add_query_arg( 'newsletter_notice', $notice, admin_url( 'admin.php?page=forge-lms-feedback' ) ) ); exit;
}
function nvsfl_newsletter_panel() {
    if ( ! current_user_can( 'manage_options' ) || get_user_meta( get_current_user_id(), 'nvsfl_newsletter_dismissed', true ) ) return;
    echo '<div class="nvsfl-engagement"><span class="dashicons dashicons-email-alt" aria-hidden="true"></span><div class="nvsfl-engagement-copy"><h2>' . esc_html__( 'Stay informed with NVS Forge', 'nvs-forge-lms' ) . '</h2><p>' . esc_html__( 'Optional product news, tutorials and updates. Newsletter signup is independent of usage reporting.', 'nvs-forge-lms' ) . '</p></div><div class="nvsfl-engagement-actions"><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=forge-lms-feedback#newsletter' ) ) . '">' . esc_html__( 'Newsletter signup', 'nvs-forge-lms' ) . '</a><form method="post" style="margin:0" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="nvsfl_newsletter">';
    wp_nonce_field( 'nvsfl_newsletter' );
    echo '<button class="button button-link" name="operation" value="dismiss">' . esc_html__( 'Dismiss', 'nvs-forge-lms' ) . '</button></form></div></div>';
}
function nvsfl_feedback_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    echo '<div class="wrap"><h1>' . esc_html__( 'Feedback & Updates', 'nvs-forge-lms' ) . '</h1>';
    $messages = array(
        'survey_notice' => array( 'saved' => __( 'Thank you for your feedback!', 'nvs-forge-lms' ), 'failed' => __( 'Survey not submitted. Please retry later.', 'nvs-forge-lms' ), 'invalid' => __( 'Survey not submitted. Check your answers and consent.', 'nvs-forge-lms' ) ),
        'newsletter_notice' => array( 'sent' => __( 'Subscription request received. If confirmation is needed, check your inbox for the MailerLite confirmation email.', 'nvs-forge-lms' ), 'failed' => __( 'Newsletter request unsuccessful. Please retry later.', 'nvs-forge-lms' ), 'invalid' => __( 'Enter a valid email address for the newsletter request.', 'nvs-forge-lms' ) ),
        'connect_notice' => array( 'disabled' => __( 'Usage reporting disabled and registration revoked.', 'nvs-forge-lms' ), 'pending' => __( 'Reporting stopped locally. Remote revocation is pending; retry withdrawal.', 'nvs-forge-lms' ), 'enabled' => __( 'Usage reporting enabled.', 'nvs-forge-lms' ), 'failed' => __( 'Usage reporting could not be enabled. Check Settings or retry later.', 'nvs-forge-lms' ) ),
        'feedback_notice' => array( 'none' => __( 'No participation options selected. Nothing was sent.', 'nvs-forge-lms' ) ),
    );
    foreach ( $messages as $key => $choices ) {
        $notice = isset( $_GET[$key] ) && is_string( $_GET[$key] ) ? sanitize_key( wp_unslash( $_GET[$key] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice.
        if ( isset( $choices[$notice] ) ) echo '<div class="notice notice-' . esc_attr( in_array( $notice, array( 'saved', 'enabled', 'sent', 'disabled' ), true ) ? 'success' : ( 'none' === $notice ? 'info' : ( 'pending' === $notice ? 'warning' : 'error' ) ) ) . '"><p>' . esc_html( $choices[$notice] ) . '</p></div>';
    }
    nvsfl_survey_page();
    echo '</div>';
}

function nvsfl_newsletter_request_from_form( $op, $consent_field = 'consent', $nonce_action = 'nvsfl_newsletter' ) {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'nvs-forge-lms' ) );
    check_admin_referer( $nonce_action );
    $notice = 'invalid';
    $raw = isset( $_POST['email'] ) && is_string( $_POST['email'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['email'] ) ) ) : '';
    $email = sanitize_email( $raw );
    $consent = isset( $_POST[$consent_field] ) && is_string( $_POST[$consent_field] ) && '1' === sanitize_key( wp_unslash( $_POST[$consent_field] ) );
    if ( $email === $raw && is_email( $email ) && strlen( $email ) <= 254 && 'subscribe' === $op && $consent ) {
        $response = nvsfl_connect_request( 'subscribe', array( 'email' => $email, 'operation' => $op, 'consent' => 'subscribe' === $op && $consent, 'policy_version' => '1' ) );
        $notice = 'confirmation_required' === ( $response['status'] ?? '' ) ? 'sent' : 'failed';
    }
    return $notice;
}
