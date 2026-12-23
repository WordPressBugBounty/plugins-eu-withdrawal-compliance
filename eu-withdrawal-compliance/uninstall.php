<?php
/**
 * Uninstall handler.
 *
 * Removes plugin options, internal flags and the custom capabilities granted
 * to roles. Withdrawal request log entries (CPT) are preserved by default for
 * legal record-keeping. Set the AYUDAWP_EUW_DELETE_DATA constant to true in
 * wp-config.php to wipe everything, including stored requests.
 *
 * @package AyudaWP_EU_Withdrawal
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Remove plugin options: every registered setting plus the internal flags.
$ayudawp_euw_options = array(
	// General.
	'ayudawp_euw_notify_email',
	'ayudawp_euw_page_id',
	'ayudawp_euw_account_status_enabled',
	// Eligibility and deadline.
	'ayudawp_euw_allowed_statuses',
	'ayudawp_euw_email_notice_style',
	// Settings of its WooCommerce emails (WC_Settings_API::get_option_key()).
	'woocommerce_ayudawp_euw_receipt_settings',
	'woocommerce_ayudawp_euw_status_settings',
	'woocommerce_ayudawp_euw_admin_request_settings',
	'ayudawp_euw_accept_unmatched',
	'ayudawp_euw_exclusions_in_orders',
	'ayudawp_euw_deadline_basis',
	'ayudawp_euw_deadline_mode',
	'ayudawp_euw_grace_days',
	// Excluded-products notice.
	'ayudawp_euw_excluded_notice_enabled',
	'ayudawp_euw_excluded_notice_display',
	'ayudawp_euw_policy_url',
	'ayudawp_euw_excluded_notice_title_art16m_digital',
	'ayudawp_euw_excluded_notice_body_art16m_digital',
	'ayudawp_euw_excluded_notice_title_art16l_accommodation',
	'ayudawp_euw_excluded_notice_body_art16l_accommodation',
	'ayudawp_euw_excluded_notice_title_art16_other',
	'ayudawp_euw_excluded_notice_body_art16_other',
	// Checkout consents.
	'ayudawp_euw_consent_a_enabled',
	'ayudawp_euw_consent_a_text',
	'ayudawp_euw_consent_b_enabled',
	'ayudawp_euw_consent_b_text',
	'ayudawp_euw_consent_b_required',
	'ayudawp_euw_consent_b_note_enabled',
	'ayudawp_euw_consent_b_note_text',
	'ayudawp_euw_consent_location',
	// Harmonised legal guarantee notice.
	'ayudawp_euw_guarantee_enabled',
	'ayudawp_euw_guarantee_display',
	'ayudawp_euw_guarantee_page_id',
	'ayudawp_euw_guarantee_email_ids',
	'ayudawp_euw_guarantee_pdf_attach',
	'ayudawp_euw_guarantee_es_note',
	'ayudawp_euw_guarantee_terms_anchor',
	'ayudawp_euw_guarantee_order_note',
	'ayudawp_euw_guarantee_fallback_lang',
	'ayudawp_euw_guarantee_custom_files',
	'ayudawp_euw_guarantee_announce',
	// Annex I.B model form.
	'ayudawp_euw_annex_b_enabled',
	'ayudawp_euw_trader_address',
	'ayudawp_euw_trader_email',
	'ayudawp_euw_trader_phone',
	// Public form.
	'ayudawp_euw_form_intro_enabled',
	'ayudawp_euw_form_intro_text',
	'ayudawp_euw_legal_note_text',
	'ayudawp_euw_consumer_check_enabled',
	'ayudawp_euw_consumer_check_text',
	// Emails.
	'ayudawp_euw_from_name',
	'ayudawp_euw_from_email',
	'ayudawp_euw_status_email_body_accepted',
	'ayudawp_euw_status_email_body_rejected',
	'ayudawp_euw_status_email_body_completed',
	// Permissions.
	'ayudawp_euw_manager_roles',
	'ayudawp_euw_caps_setup_done',
	// Internal flags and legacy migrations.
	'ayudawp_euw_version',
	'ayudawp_euw_notes_cleanup',
	'ayudawp_euw_notes_cleanup_lock',
	'ayudawp_euw_notes_cleanup_pending',
	'ayudawp_euw_page_created_id',
	'ayudawp_euw_page_created_hash',
	'ayudawp_euw_excluded_categories',
	'ayudawp_euw_excluded_categories_migrated',
);

foreach ( $ayudawp_euw_options as $ayudawp_euw_option ) {
	delete_option( $ayudawp_euw_option );
}

// The cached answer to "does this catalogue hold physical products". The other
// transients of the plugin are the tokens of a submission in progress, minutes
// long and named after the token, so they are left to expire.
delete_transient( 'ayudawp_euw_shop_sells_goods' );

// The order-note clean-up: its step, its hourly watcher, and the retry that 2.4.4
// and 2.4.5 scheduled after a failed pass. Without the plugin nothing would run
// them, and the watcher, being recurring, would stay in the cron option for good.
// The cron option belongs to each site, and uninstall.php runs once, on one site
// of the network, so every site is visited, in batches.
$ayudawp_euw_cron_hooks = array(
	'ayudawp_euw_clean_order_notes',
	'ayudawp_euw_watch_order_notes',
	'ayudawp_euw_retry_order_notes',
);

if ( is_multisite() ) {

	$ayudawp_euw_offset = 0;

	do {
		$ayudawp_euw_sites = get_sites(
			array(
				'fields' => 'ids',
				'number' => 100,
				'offset' => $ayudawp_euw_offset,
			)
		);

		foreach ( $ayudawp_euw_sites as $ayudawp_euw_site_id ) {
			switch_to_blog( $ayudawp_euw_site_id );

			foreach ( $ayudawp_euw_cron_hooks as $ayudawp_euw_hook ) {
				wp_unschedule_hook( $ayudawp_euw_hook );
			}

			restore_current_blog();
		}

		$ayudawp_euw_offset += 100;
	} while ( count( $ayudawp_euw_sites ) === 100 );

} else {

	foreach ( $ayudawp_euw_cron_hooks as $ayudawp_euw_hook ) {
		wp_unschedule_hook( $ayudawp_euw_hook );
	}
}

// Remove the custom capabilities the plugin granted to roles: they live in the
// wp_user_roles option, so they would otherwise outlive the plugin. On a
// reinstall the activation routine re-seeds them from scratch, admin-only.
if ( function_exists( 'wp_roles' ) ) {

	$ayudawp_euw_caps = array(
		'edit_ayudawp_withdrawals',
		'edit_others_ayudawp_withdrawals',
		'edit_published_ayudawp_withdrawals',
		'edit_private_ayudawp_withdrawals',
		'read_private_ayudawp_withdrawals',
		'publish_ayudawp_withdrawals',
		'delete_ayudawp_withdrawals',
		'delete_others_ayudawp_withdrawals',
		'delete_published_ayudawp_withdrawals',
		'delete_private_ayudawp_withdrawals',
	);

	foreach ( array_keys( wp_roles()->roles ) as $ayudawp_euw_role_slug ) {

		$ayudawp_euw_role = get_role( $ayudawp_euw_role_slug );

		if ( ! $ayudawp_euw_role ) {
			continue;
		}

		foreach ( $ayudawp_euw_caps as $ayudawp_euw_cap ) {
			$ayudawp_euw_role->remove_cap( $ayudawp_euw_cap );
		}
	}
}

// Optionally delete all withdrawal records.
if ( defined( 'AYUDAWP_EUW_DELETE_DATA' ) && AYUDAWP_EUW_DELETE_DATA ) {

	$posts = get_posts(
		array(
			'post_type'      => 'ayudawp_withdrawal',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);

	foreach ( $posts as $post_id ) {
		wp_delete_post( $post_id, true );
	}
}
