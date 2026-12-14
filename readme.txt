=== NVS Forge Learning for WooCommerce ===
Contributors: nvsforge
Tags: lms, courses, woocommerce, education, quizzes
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.2.29
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create online courses with native WordPress pages, WooCommerce enrollment, lesson progress, quizzes and interactive learning blocks.

== Description ==
NVS Forge Learning for WooCommerce adds learning management tools to native WordPress pages without a proprietary course builder. Organize lessons as child pages and connect courses to WooCommerce products.

= Features =
* Course access through qualifying WooCommerce orders, including free courses.
* Manual lesson completion and optional course navigation sidebar.
* Interactive ungraded practice exercises and graded quizzes with saved results, variable answer choices and optional single-question display.
* Select published quizzes directly in the block editor.
* Browser-based audio narration and two-speaker dialogue.
* Student course and results dashboards in WooCommerce My Account.
* Administrator student records and configurable email notifications.
* Bundled French, Spanish, German, Italian and Brazilian Portuguese translations; translation coverage may vary.
* Internationalized interface compatible with WordPress language packs.

All editable PHP, JavaScript and CSS source is included in the plugin package under the GPL-2.0-or-later license. No build step is required.

= Data and services =
Course progress and quiz results are stored in the WordPress database. Enrollment uses WooCommerce order records. Configured notifications use WordPress mail. Audio uses the browser speech synthesis API; depending on the selected voice and browser, text may be processed by the browser or operating system speech provider. No separate audio API key is required.

Optional usage reporting is disabled by default. Administrators may opt in under NVS Forge Learning > Settings > General > Optional usage reporting. The service at https://nvsforge.com receives the site URL, LMS version, Pro installation and activation status, and Pro version on registration, when an administrator visits the dashboard after a change to the LMS version or Pro installation, activation or version status, and when manually requested. Installation credentials authenticate reports. No student data or PHP errors are sent. Withdrawal stops local reporting immediately and requests remote revocation; if unavailable, retry withdrawal. Privacy policy: https://nvsforge.com/privacy-policy/

Optional newsletter: administrators can explicitly request subscription under NVS Forge Learning > Feedback & Updates. The email address, operation, consent flag and policy version are sent to https://nvsforge.com/wp-json/nvs-connect/v1/subscribe only on form submission. Subscription requests are forwarded to MailerLite, which handles double opt-in confirmation. Unsubscribe at any time using the link in MailerLite newsletter emails. Newsletter consent is independent of usage reporting. No newsletter email is stored locally by this module. The dashboard invitation can be dismissed. Privacy: https://nvsforge.com/privacy-policy/ and https://www.mailerlite.com/legal/privacy-policy.

Documentation: https://nvsforge.com/documentation/
Live demo: https://nvsforge.com/live-demo/

= Important limitations =
Test on a staging site and back up your files and database before deployment. Page access controls do not guarantee protection of media files, REST responses, feeds, previews or cached content. Audit these paths before using the plugin for production paid content. Deactivating NVS Forge Learning for WooCommerce removes its access enforcement. Browser audio depends on available speech synthesis voices. Theme and WooCommerce compatibility should be tested on your site.

== Installation ==
1. Install and activate WooCommerce.
2. Upload the NVS Forge Learning for WooCommerce ZIP through Plugins > Add New > Upload Plugin and activate it.
3. Create a parent course page and child lesson pages.
4. Create a WooCommerce product and configure NVS Forge Learning > Course Access and Course Progress.
5. Configure account creation and test enrollment and access with a non-administrator account.

== Frequently Asked Questions ==
= Is WooCommerce required? =
Yes. WooCommerce must be installed and active. Course access depends on qualifying orders.

= Can I offer free courses? =
Yes. Connect a course to a zero-price WooCommerce product.

= Do I need a special course builder? =
No. Courses and lessons use native WordPress pages.

= Does a passing quiz automatically complete a lesson? =
No. Lesson completion is manual in this version.

= Does audio require an external API key? =
No. The audio block uses browser speech synthesis. Voice availability varies by device and browser.

== Screenshots ==

1. Course lesson with navigation sidebar and progress bar.
2. My Courses dashboard.
3. Forge Practice interactive exercise with immediate feedback.
4. Forge Quiz graded assessment.
5. My Results dashboard with assessment history.
6. Forge Audio block with playback controls.

Optional feedback survey: only after explicit consent and submission, selected purpose, discovery, optional feedback and consent policy version are sent to https://nvsforge.com/wp-json/nvs-connect/v1/survey. No registration or newsletter consent is required. Survey invitations and submissions are version-aware. Do not include personal information. Privacy policy: https://nvsforge.com/privacy-policy/.

== Changelog ==

= 1.2.29 =
* Skip unrelated course page lookups, group student attempts once per dashboard render and reuse the redirect page list in Course Access.

= 1.2.28 =
* Escape the quiz result scroll offset directly at output.

= 1.2.27 =
* Load course progress and results styles only where needed. Load Practice assets with exercises and retain block editor styling.

= 1.2.26 =
* Keep keyboard focus on practice feedback and available playback controls.
* Improve focus indicators, speaker labels and course link names for assistive technology.

= 1.2.25 =
* Keep the score near the Submit Quiz button position after grading in both standard quiz layouts.

= 1.2.24 =
* Use Block API v3 for Quiz, Practice and Audio on WordPress 6.3 and newer. Retain API v2 on WordPress 6.2.
* Refresh cached block editor scripts on plugin updates.

= 1.2.23 =
* Fix mobile quiz results layout with responsive stacked cards and translated field labels.

= 1.2.22 =
* Updated WordPress compatibility metadata to 7.2.

= 1.2.21 =
* Improved frontend results table compatibility by allowing theme and WooCommerce table styles to apply while retaining horizontal scrolling.

= 1.2.20 =
* Improved theme compatibility for quiz and practice buttons using standard WordPress button classes.

= 1.2.19 =
* Delegate public newsletter unsubscription to MailerLite; preserve usage reporting consent controls.

= 1.2.18 =
* Clarify MailerLite subscription confirmation and separate unsubscribe confirmation notices.

= 1.2.17 =
* Allow reporting consent withdrawal from Feedback & Updates and open the reporting panel directly from its Settings link.

= 1.2.16 =
* Unify feedback, newsletter and optional usage reporting consent in one form with independent choices.
* Display submission results at the top of Feedback & Updates.

= 1.2.15 =
* Move optional usage reporting into a collapsible General settings panel; retain independent consent and manual reporting.

= 1.2.14 =
* Replace weekly usage reporting with consent-based installation change detection and manual reporting.
* Remove the legacy scheduled reporting event.

= 1.2.13 =
* Fix Overview notice markup and explicitly verify form nonces in the shared newsletter handler.

= 1.2.12 =
* Combine feedback and newsletter administration; offer independent optional newsletter enrollment alongside survey submission.

= 1.2.11 =
* Report plugin version changes for opted-in installations; retain weekly and manual reporting.
* Allow optional survey invitations and submissions once per plugin version.

= 1.2.10 =
* Refine engagement panels and survey confirmation; retain failed survey answers locally for retry.

= 1.2.9 =
* Optional onboarding survey and responsive engagement panels.

= 1.2.8 =
* Sanitize newsletter email input before validation.

= 1.2.7 =
* Add optional newsletter signup and email-confirmed withdrawal interface.

= 1.2.6 =
* Add optional consent-based usage reporting module.

= 1.2.5 =
* Restore baseline quiz, practice and audio styling for theme compatibility.
* Restore hidden Previous button on the first quiz question while retaining navigation bounds checks.
* Preserve quiz title decoding and responsive results table improvements.

= 1.2.4 =
* Fix numeric and named HTML entities in quiz titles displayed in the editor and quiz heading.

= 1.2.3 =
* Decode HTML entities in quiz selector labels and quiz headings.
* Refine learning activity spacing, responsive controls and quiz results styling.
* Improve quiz navigation boundaries and keyboard focus indicators.

= 1.2.2 =
* Label the first administration submenu Overview.

= 1.2.1 =
* Align the plugin directory and translation text domain with the WordPress.org assigned slug, nvs-forge-lms.
* Preserve existing course data, settings and functionality.

= 1.2.0 =
* Prepare the renamed plugin for directory review and refresh release documentation.
* Consolidate course administration, assessment editor, audio playback, security and localization improvements from the 1.1 series.
* Preserve the functionality and data identifiers of 1.1.20.
* Sites upgrading from older development builds with legacy identifiers should back up their data and verify course configuration and student records before deployment.


= 1.1.20 =
* Register bundled translations for on-demand loading without the discouraged translation loader.
= 1.1.19 =
* Restore bundled translation catalogs and update assessment terminology.

= 1.1.18 =
* Escape Quiz and Practice question counter formats at output.
= 1.1.17 =
* Add translator comments for Quiz and Practice question counters.
= 1.1.16 =
* Harden protected-page preview and cache handling, quiz input validation, and admin translation escaping.
= 1.1.15 =
* Reinforce hidden Practice retry button against theme display overrides.

= 1.1.14 =
* Hide Practice retry controls until an incorrect answer is selected; clear feedback on reset.

= 1.1.13 =
* Refine Practice editor answer alignment, remove icons and question controls.

= 1.1.12 =
* Improve Quiz and Practice question editing layouts and collapsible panels.

= 1.1.11 =
* Standardize administration spacing and quiz list controls; use quiz-specific search labels.

= 1.1.10 =
* Align student search and course filter controls in a responsive row.

= 1.1.9 =
* Fix fatal error in student details when no current course progress is recorded. Remove obsolete legacy metadata fallback.
= 1.1.8 =
* Standardized administration page widths and added collapsible email notification panels.

= 1.1.7 =
* Removed legacy namespaces and aliases; staging course access and progress must be reconfigured.

= 1.1.6 =
* Add optional single-question Practice display and improve editor button spacing.

= 1.1.5 =
* Match Quiz and Practice editor styling to Forge Audio.

= 1.1.4 =
* Fix Quiz block selection in Gutenberg.
* Add configurable assessment labels in My Results.

= 1.1.3 =
* Allow variable answer choices and individual choice removal in Practice blocks.

= 1.1.2 =
* Allow variable answer choices in quiz questions.

= 1.1.1 =
* Optional one-question-at-a-time quiz display.

= 1.1.0 =
* Replace manual quiz ID entry with a published quiz selector in the block editor.

= 1.0.9.2 =
* Unify speech playback and pause checkpoints across devices without device detection.

= 1.0.9.1 =
* Track mobile speech playback using sentence and phrase checkpoints.

= 1.0.9 =
* Improve mobile audio pause and resume using cancellation and position-aware restart.

= 1.0.8.1 =
* Match collapsed course panel styling and hide reorder controls until expanded.
* Shorten the administration menu label.
= 1.0.8 =
* Collapsible course configuration panels in Course Access and Course Progress.
= 1.0.7 =
* Rename plugin and text domain; retain legacy content and data compatibility.

= 1.0.6 =
* Removed obsolete Domain Path header and sanitized the course access administrator checkbox.

= 1.0.5 =
* Limit dependency and legacy-plugin notices to the Plugins screen.
* Clarify source availability, browser audio and data handling.
* Refresh bundled module documentation.


= 1.0.4 =
* Prepare translations for WordPress.org language packs; preserve existing translation catalogs separately.


= 1.0.0 =
* Correct HTML entity display in Course Access and Course Progress page selectors.
* Prepare initial directory release metadata and documentation based on 0.3.21.
* Preserve existing learning functionality and data identifiers.


= 0.3.21 =
* Sort student and administrator quiz results by quiz ID ascending, then submission date ascending, with stable attempt tie-breaking.

= 0.3.20 =
* Decode HTML entities in plain-text email subjects before sanitization.

= 0.3.19 =
* Restore course layout top spacing using the theme block gap when available.
* Fall back to WooCommerce My Account or WordPress login for logged-out protected page requests; avoid protected redirect targets.

= 0.3.18 =
* Sanitize bulk quiz attempt IDs and reject non-numeric values before deletion.

= 0.3.17 =
* Add administrator-only individual and bulk quiz result deletion in Students. Deletion is permanent and leaves course progress and orders unchanged.

= 0.3.16 =
* Remove direct manual enrollment. Existing manual-only access is no longer recognized; learning records and legacy metadata are retained.

= 0.3.15 =
* Require WooCommerce and suspend LMS modules when it is unavailable.
* Keep configured protected page requests closed while WooCommerce is unavailable.
* Remove standalone student dashboard shortcodes; use WooCommerce My Account.
* Update dependency notices and bundled translations. No data migration.
 
= 0.3.14 =
* Bundle Spanish, German, Italian and Brazilian Portuguese translation catalogs.

= 0.3.13 =
* Refresh French localization and translation template; localize quiz editor labels.

= 0.3.12 =
* Added translator context for the student count pluralization.

= 0.3.11 =
* Consolidate student progress and quiz history into individual student records.


= 0.3.10 =
* Sanitize read-only settings navigation and document nonce exceptions.
* Skip the current WooCommerce order in PHP instead of using an exclusionary query.
* Document the quiz attempt existence query and retain reporting behavior.
* Record the WordPress 7.1 series used in staging testing.

= 0.3.9 =
* Make email URLs clickable and improve the default enrollment link.

= 0.3.8 =
* Keep course navigation and progress visible on an untracked parent page; prevent completion writes for that page.

= 0.3.7 =
* Separate the optional parent completion checkbox from child lesson selection. The parent is first when selected and saved.

= 0.3.6 =
* Hide the duplicate parent page from the sidebar lesson list while retaining course progress tracking.

= 0.3.5 =
* Optional editable heading for Forge Practice blocks.

= 0.3.4 =
* Configurable student email notifications and test messages.
= 0.3.3 =
* Restore read-only Students overview with one row per enrollment, name search, course filter and progress.
= 0.3.2 =
* Move manual enrollment into Course Access and remove the redundant Students menu. Existing enrollment metadata is retained.

= 0.3.1 =
* Restore welcome documentation and simplify student detail pages.

= 0.3.0 =
* Student directory, progress overview and manual enrollment.
= 0.2.8 =
* Align audio playback buttons and speed selector.

= 0.2.7 =
Adds Forge Audio block with narration, dialogue, language, speed and transcript settings; refreshes results endpoint rewrite rules.
= 0.2.6 =
Align account course cards with results and normalize dashboard card spacing.
= 0.2.5 =
Align course progress panel and navigation sidebar.
= 0.2.4 =
Validate quiz and status inputs, verify results filters and preserve bundled translation loading.
= 0.2.3 =
Improved administrator results table, filters and student detail; removed redundant results heading.
= 0.2.2 =
Responsive quiz results table, date-only display, summary panels and account menu ordering.
= 0.2.1 =
Student and administrator quiz history, course quiz summaries, and manual lesson completion retained. [forge_my_results] provides standalone results.
= 0.2.0 =
Adds dashboard-managed quizzes, server-side grading and saved attempts.
= 0.1.8 =
Security and metadata corrections. Live compatibility testing pending.
