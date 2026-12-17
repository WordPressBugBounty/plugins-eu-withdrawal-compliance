<?php
/**
 * Claim link: adds a request sent without logging in to a customer account.
 *
 * Whoever sends a request without a session does not see it in My Account, and
 * the address on the request proves nothing (WooCommerce lets a customer change
 * the address of an account without confirming it). The acknowledgement of
 * receipt only reaches the mailbox of the sender, so the proof travels in it: a
 * link with a one-time secret. Only the hash of the secret is stored.
 *
 * @package AyudaWP_EUW_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How long a claim link works, in seconds.
 *
 * @return int
 */
function ayudawp_euw_claim_ttl() {

	/**
	 * Filter how long the link that adds a request to an account works.
	 *
	 * @param int $seconds Seconds from the moment the acknowledgement is sent. Default 30 days.
	 */
	$ttl = (int) apply_filters( 'ayudawp_euw_claim_ttl', 30 * DAY_IN_SECONDS );

	return max( HOUR_IN_SECONDS, $ttl );
}

/**
 * Create the claim link of a request, if it applies.
 *
 * It applies when the request was sent without a session, WooCommerce provides
 * My Account and the account status is shown there.
 *
 * @param int $request_id Request ID.
 * @return array url and expires (the date, formatted), or an empty array.
 */
function ayudawp_euw_claim_issue( $request_id ) {

	$request_id = absint( $request_id );

	if ( ! $request_id || 'ayudawp_withdrawal' !== get_post_type( $request_id ) ) {
		return array();
	}

	if ( absint( get_post_meta( $request_id, '_ayudawp_euw_user_id', true ) ) ) {
		return array();
	}

	if ( ! function_exists( 'wc_get_page_permalink' ) || ! ayudawp_euw_show_account_status() || '' === ayudawp_euw_get_requests_list_url() ) {
		return array();
	}

	$account = (string) wc_get_page_permalink( 'myaccount' );

	if ( '' === $account ) {
		return array();
	}

	$token   = wp_generate_password( 40, false );
	$expires = time() + ayudawp_euw_claim_ttl();

	update_post_meta( $request_id, '_ayudawp_euw_claim_hash', hash( 'sha256', $token ) );
	update_post_meta( $request_id, '_ayudawp_euw_claim_expires', $expires );

	return array(
		'url'     => add_query_arg( 'ayudawp_euw_claim', $token, $account ),
		'expires' => wp_date( get_option( 'date_format' ), $expires ),
	);
}

/**
 * Find the request a token belongs to.
 *
 * @param string $token Token as it came in the link.
 * @return int Request ID, or 0.
 */
function ayudawp_euw_claim_find( $token ) {

	$ids = get_posts(
		array(
			'post_type'              => 'ayudawp_withdrawal',
			'post_status'            => 'any',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			'meta_key'               => '_ayudawp_euw_claim_hash', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One lookup, by the hash of a one-time secret.
			'meta_value'             => hash( 'sha256', $token ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Same lookup.
		)
	);

	return $ids ? absint( $ids[0] ) : 0;
}

/**
 * Use a claim token: give the request to the user.
 *
 * Fails, with the same answer for every reason, when the token is not a string of
 * 40 letters and digits, matches no request, has expired, was already used, or the
 * request already belongs to someone.
 *
 * @param mixed $token   Token as it came in the link.
 * @param int   $user_id User that claims it.
 * @return bool Whether the request is now the user's.
 */
function ayudawp_euw_claim_consume( $token, $user_id ) {

	$user_id = absint( $user_id );

	if ( ! $user_id || ! is_string( $token ) ) {
		return false;
	}

	$token = wp_unslash( $token );

	if ( 1 !== preg_match( '/^[A-Za-z0-9]{40}$/', $token ) ) {
		return false;
	}

	$request_id = ayudawp_euw_claim_find( $token );

	if ( ! $request_id ) {
		return false;
	}

	$hash    = (string) get_post_meta( $request_id, '_ayudawp_euw_claim_hash', true );
	$expires = (int) get_post_meta( $request_id, '_ayudawp_euw_claim_expires', true );

	if ( '' === $hash || $expires < time() || absint( get_post_meta( $request_id, '_ayudawp_euw_user_id', true ) ) ) {
		return false;
	}

	// The hash is deleted first and the delete tells whether this request was the
	// one that used it: two at the same time cannot both succeed.
	if ( ! delete_post_meta( $request_id, '_ayudawp_euw_claim_hash', $hash ) ) {
		return false;
	}

	update_post_meta( $request_id, '_ayudawp_euw_user_id', $user_id );
	delete_post_meta( $request_id, '_ayudawp_euw_claim_expires' );

	return true;
}

/**
 * Handle the claim link in My Account.
 *
 * A GET that changes something, protected by the secret in the link: it works
 * once, expires, and without a session it only asks the visitor to log in (the
 * login form of WooCommerce comes back to this same address).
 */
function ayudawp_euw_handle_claim() {

	// The secret in the link is the authorisation; there is no nonce to check.
	// The parameter is a public query variable (below), so no superglobal is read.
	$token = get_query_var( 'ayudawp_euw_claim', null );

	if ( null === $token ) {
		return;
	}

	if ( ! function_exists( 'is_account_page' ) || ! function_exists( 'wc_add_notice' ) || ! is_account_page() ) {
		return;
	}

	$account = (string) wc_get_page_permalink( 'myaccount' );

	if ( ! is_user_logged_in() ) {
		wc_add_notice( __( 'Log in or create an account to add your withdrawal request to it.', 'eu-withdrawal-compliance' ), 'notice' );
		return;
	}

	if ( ayudawp_euw_claim_consume( $token, get_current_user_id() ) ) {

		wc_add_notice( __( 'Done. The withdrawal request is now in your account.', 'eu-withdrawal-compliance' ), 'success' );

		$target = ayudawp_euw_get_requests_list_url();

		wp_safe_redirect( '' !== $target ? $target : $account );
		exit;
	}

	wc_add_notice( __( 'This link is no longer valid. If you have already used it, the request is in your account. Otherwise, contact the shop.', 'eu-withdrawal-compliance' ), 'error' );

	wp_safe_redirect( $account );
	exit;
}
add_action( 'template_redirect', 'ayudawp_euw_handle_claim' );

/**
 * Let WordPress keep the claim parameter of the address among its query variables.
 *
 * @param string[] $vars Public query variables.
 * @return string[]
 */
function ayudawp_euw_claim_query_vars( $vars ) {

	$vars[] = 'ayudawp_euw_claim';

	return $vars;
}
add_filter( 'query_vars', 'ayudawp_euw_claim_query_vars' );
