<?php
if ( ! defined( 'ABSPATH' ) ) exit;
function nvsfl_survey_choices() {
    return array(
        'purpose' => array( 'school' => __( 'School or educational institution', 'nvs-forge-lms' ), 'business' => __( 'Business or employee training', 'nvs-forge-lms' ), 'independent' => __( 'Independent instructor', 'nvs-forge-lms' ), 'courses' => __( 'Selling online courses', 'nvs-forge-lms' ), 'client' => __( 'Building a website for a client', 'nvs-forge-lms' ), 'personal' => __( 'Personal project', 'nvs-forge-lms' ), 'other' => __( 'Other', 'nvs-forge-lms' ) ),
        'discovery' => array( 'wordpress' => __( 'WordPress.org', 'nvs-forge-lms' ), 'google' => __( 'Google search', 'nvs-forge-lms' ), 'social' => __( 'Social media', 'nvs-forge-lms' ), 'recommendation' => __( 'Recommendation', 'nvs-forge-lms' ), 'website' => __( 'NVS Forge website', 'nvs-forge-lms' ), 'ai' => __( 'AI assistant', 'nvs-forge-lms' ), 'other' => __( 'Other', 'nvs-forge-lms' ) ),
    );
}
add_action( 'admin_post_nvsfl_survey', function() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'nvs-forge-lms' ) );
    check_admin_referer( 'nvsfl_survey' );
    $op = isset( $_POST['operation'] ) && is_string( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
    if ( 'dismiss' === $op ) { update_user_meta( get_current_user_id(), 'nvsfl_survey_dismissed', NVSFL_VERSION ); wp_safe_redirect( admin_url( 'admin.php?page=forge-lms' ) ); exit; }
    $notice = 'invalid';
    $data = array();
    if ( 'submit' === $op && NVSFL_VERSION !== get_option( 'nvsfl_survey_submitted' ) && isset( $_POST['survey_consent'] ) && is_string( $_POST['survey_consent'] ) && '1' === sanitize_key( wp_unslash( $_POST['survey_consent'] ) ) ) {
        $data = array();
        foreach ( nvsfl_survey_choices() as $field => $choices ) {
            $value = isset( $_POST[$field] ) && is_string( $_POST[$field] ) ? sanitize_key( wp_unslash( $_POST[$field] ) ) : '';
            $data[$field] = isset( $choices[$value] ) ? $value : '';
        }
        $data['feedback'] = isset( $_POST['feedback'] ) && is_string( $_POST['feedback'] ) ? wp_html_excerpt( sanitize_textarea_field( wp_unslash( $_POST['feedback'] ) ), 1000, '' ) : '';
        if ( implode( '', $data ) ) {
            $data['consent'] = true; $data['policy_version'] = '1';
            $result = nvsfl_connect_request( 'survey', $data );
            $notice = 'saved' === ( $result['status'] ?? '' ) ? 'saved' : 'failed';
            if ( 'saved' === $notice ) { update_option( 'nvsfl_survey_submitted', NVSFL_VERSION, false ); delete_transient( 'nvsfl_survey_draft_' . get_current_user_id() ); }
        }
    }
    if ( 'saved' !== $notice && $data ) { unset( $data['consent'], $data['policy_version'] ); set_transient( 'nvsfl_survey_draft_' . get_current_user_id(), $data, 15 * MINUTE_IN_SECONDS ); }
    $args = array();
    if ( 'submit' === $op && isset( $_POST['survey_consent'] ) && is_string( $_POST['survey_consent'] ) && '1' === sanitize_key( wp_unslash( $_POST['survey_consent'] ) ) ) $args['survey_notice'] = $notice;
    if ( 'submit' === $op && isset( $_POST['newsletter_optin'] ) && is_string( $_POST['newsletter_optin'] ) && '1' === sanitize_key( wp_unslash( $_POST['newsletter_optin'] ) ) ) {
        $args['newsletter_notice'] = nvsfl_newsletter_request_from_form( 'subscribe', 'newsletter_optin', 'nvsfl_survey' );
    }
    if ( 'submit' === $op ) {
        $state = nvsfl_connect_state();
        $optin = isset( $_POST['reporting_optin'] ) && is_string( $_POST['reporting_optin'] ) && '1' === sanitize_key( wp_unslash( $_POST['reporting_optin'] ) );
        if ( $optin && ! nvsfl_connect_can_report( $state ) ) $args['connect_notice'] = nvsfl_connect_enable();
        elseif ( ! $optin && ( ! empty( $state['enabled'] ) || ! empty( $state['token'] ) ) ) $args['connect_notice'] = nvsfl_connect_disable();
    }
    if ( ! $args ) $args['feedback_notice'] = 'none';
    wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=forge-lms-feedback' ) ) ); exit;
} );
function nvsfl_survey_panel() {
    if ( ! current_user_can( 'manage_options' ) || NVSFL_VERSION === get_option( 'nvsfl_survey_submitted' ) || NVSFL_VERSION === get_user_meta( get_current_user_id(), 'nvsfl_survey_dismissed', true ) ) return;
    echo '<div class="nvsfl-engagement"><span class="dashicons dashicons-feedback" aria-hidden="true"></span><div class="nvsfl-engagement-copy"><h2>' . esc_html__( 'Help shape Forge LMS', 'nvs-forge-lms' ) . '</h2><p>' . esc_html__( 'Share optional feedback to help us improve Forge LMS.', 'nvs-forge-lms' ) . '</p></div><div class="nvsfl-engagement-actions"><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=forge-lms-feedback' ) ) . '">' . esc_html__( 'Share feedback', 'nvs-forge-lms' ) . '</a><form method="post" style="margin:0" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="nvsfl_survey">';
    wp_nonce_field( 'nvsfl_survey' ); echo '<button class="button button-link" name="operation" value="dismiss">' . esc_html__( 'Dismiss', 'nvs-forge-lms' ) . '</button></form></div></div>';
}
function nvsfl_survey_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    echo '<section class="nvsfl-connect-card"><h2>' . esc_html__( 'Help shape Forge LMS', 'nvs-forge-lms' ) . '</h2>';
    $submitted = NVSFL_VERSION === get_option( 'nvsfl_survey_submitted' );
    $draft = (array) get_transient( 'nvsfl_survey_draft_' . get_current_user_id() );
    $state = nvsfl_connect_state();
    $enabled = nvsfl_connect_can_report( $state );
    echo '<p>' . esc_html__( 'Help us continue developing and improving Forge LMS. Your feedback and support help us prioritize new features and improve compatibility. All fields and participation options are voluntary.', 'nvs-forge-lms' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="nvsfl_survey">'; wp_nonce_field( 'nvsfl_survey' );
    if ( $submitted ) echo '<p>' . esc_html__( 'Thank you for your feedback! You have already submitted a survey for this version. You can still choose the other participation options below.', 'nvs-forge-lms' ) . '</p>';
    if ( ! $submitted ) {
    $labels = array( 'purpose' => __( 'What are you using Forge LMS for?', 'nvs-forge-lms' ), 'discovery' => __( 'How did you discover Forge LMS?', 'nvs-forge-lms' ) );
    foreach ( nvsfl_survey_choices() as $field => $choices ) { echo '<p><label for="nvsfl-survey-' . esc_attr( $field ) . '"><strong>' . esc_html( $labels[$field] ) . '</strong></label><br><select style="max-width:100%" id="nvsfl-survey-' . esc_attr( $field ) . '" name="' . esc_attr( $field ) . '"><option value="">' . esc_html__( 'Select an answer (optional)', 'nvs-forge-lms' ) . '</option>'; foreach ( $choices as $key => $label ) echo '<option value="' . esc_attr( $key ) . '"' . selected( $draft[$field] ?? '', $key, false ) . '>' . esc_html( $label ) . '</option>'; echo '</select></p>'; }
    echo '<p><label for="nvsfl-survey-feedback"><strong>' . esc_html__( 'What features would you like to see?', 'nvs-forge-lms' ) . '</strong></label><br><textarea class="large-text" id="nvsfl-survey-feedback" name="feedback" rows="4" maxlength="1000">' . esc_textarea( $draft['feedback'] ?? '' ) . '</textarea></p>';
    }
    echo '<p id="newsletter"><label for="nvsfl-survey-email"><strong>' . esc_html__( 'Email address (optional)', 'nvs-forge-lms' ) . '</strong></label><br><input class="regular-text" type="email" id="nvsfl-survey-email" name="email" maxlength="254"><br><span class="description">' . esc_html__( 'Only required for newsletter requests.', 'nvs-forge-lms' ) . '</span></p><hr><h3>' . esc_html__( 'How would you like to support Forge LMS?', 'nvs-forge-lms' ) . '</h3>';
    echo '<p><label><input type="checkbox" name="survey_consent" value="1"' . disabled( $submitted, true, false ) . '> ' . esc_html__( 'I agree to share my survey answers with NVS Forge.', 'nvs-forge-lms' ) . '</label><br><span class="description">' . esc_html__( 'Survey answers are sent separately to nvsforge.com without your email or site URL. Do not include personal information.', 'nvs-forge-lms' ) . '</span></p>';
    echo '<p><label><input type="checkbox" id="nvsfl-survey-newsletter-optin" name="newsletter_optin" value="1"> ' . esc_html__( 'I control this email address and would like to receive product news, announcements and email updates from NVS Forge.', 'nvs-forge-lms' ) . '</label><br><span class="description">' . esc_html__( 'Your email and consent are sent separately to nvsforge.com and forwarded to MailerLite for confirmation. You can unsubscribe at any time using the link included in our emails.', 'nvs-forge-lms' ) . '</span></p>';
    echo '<p><label><input type="checkbox" name="reporting_optin" value="1"' . checked( $enabled, true, false ) . '> ' . esc_html__( 'I agree to share basic installation information to support the ongoing development of Forge LMS.', 'nvs-forge-lms' ) . '</label><br><span class="description">' . esc_html__( 'Installation information includes your website URL, plugin versions and Pro installation and activation status. Reports are sent to nvsforge.com on registration, when this information changes, or when manually requested. No student data, email addresses, course content or PHP errors are included.', 'nvs-forge-lms' ) . '</span></p><p><a href="' . esc_url( admin_url( 'admin.php?page=forge-lms-settings&tab=general&reporting=1#nvsfl-usage-reporting' ) ) . '">' . esc_html__( 'Manage reporting consent in Settings', 'nvs-forge-lms' ) . '</a></p><p>' . esc_html__( 'Participation is optional and does not affect plugin functionality. You can withdraw consent at any time.', 'nvs-forge-lms' ) . '</p><p><a href="https://nvsforge.com/privacy-policy/">' . esc_html__( 'Privacy policy', 'nvs-forge-lms' ) . '</a> | <a href="https://www.mailerlite.com/legal/privacy-policy">' . esc_html__( 'MailerLite privacy policy', 'nvs-forge-lms' ) . '</a></p><button class="button button-primary" name="operation" value="submit">' . esc_html__( 'Submit', 'nvs-forge-lms' ) . '</button></form></section>';
}
