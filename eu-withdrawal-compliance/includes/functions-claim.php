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
 * Find the request a token can still add to an account, without using it.
 *
 * Same checks as ayudawp_euw_claim_consume(), so the confirmation screen only
 * shows for a link that the button would accept.
 *
 * @param mixed $token Token as it came in the link.
 * @return int Request ID, or 0.
 */
function ayudawp_euw_claim_peek( $token ) {

	if ( ! is_string( $token ) ) {
		return 0;
	}

	$token = wp_unslash( $token );

	if ( 1 !== preg_match( '/^[A-Za-z0-9]{40}$/', $token ) ) {
		return 0;
	}

	$request_id = ayudawp_euw_claim_find( $token );

	if ( ! $request_id ) {
		return 0;
	}

	$expires = (int) get_post_meta( $request_id, '_ayudawp_euw_claim_expires', true );

	if ( $expires < time() || absint( get_post_meta( $request_id, '_ayudawp_euw_user_id', true ) ) ) {
		return 0;
	}

	return $request_id;
}

/**
 * Nonce action of the button that adds a request to the account.
 *
 * Tied to the token, so the button of one link does not confirm another.
 *
 * @param string $token Token as it came in the link.
 * @return string
 */
function ayudawp_euw_claim_nonce_action( $token ) {

	return 'ayudawp_euw_claim_' . substr( hash( 'sha256', (string) $token ), 0, 16 );
}

/**
 * Whether this request is the button of the confirmation screen.
 *
 * A POST that carries the nonce of that screen for this same token.
 *
 * @param string $token Token as it came in the link.
 * @return bool
 */
function ayudawp_euw_claim_is_confirmed( $token ) {

	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'post' !== sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) {
		return false;
	}

	if ( ! isset( $_POST['ayudawp_euw_claim_nonce'] ) || ! is_string( $token ) ) {
		return false;
	}

	return false !== wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ayudawp_euw_claim_nonce'] ) ), ayudawp_euw_claim_nonce_action( $token ) );
}

/**
 * Decide what a visit to the claim link does, and use the token only if it must.
 *
 * Opening the link changes nothing: it asks to log in, or shows what would be
 * added and to which account. Only the button of that screen, a POST with its
 * nonce, adds the request. Up to 2.5.0 opening the link was enough, so a mail
 * scanner that follows links, or a customer opening it while signed in to an
 * account that was not theirs (a shared computer), gave the request away.
 *
 * Kept apart from the handler, which ends in a redirect, so the harness can ask
 * it directly.
 *
 * @param bool  $confirmed Whether the button was pressed (ayudawp_euw_claim_is_confirmed()).
 * @param mixed $token     Token as it came in the link.
 * @param int   $user_id   Current user, or 0.
 * @return array 'action' (login, confirm, claimed or invalid) and 'request' (ID or 0).
 */
function ayudawp_euw_claim_route( $confirmed, $token, $user_id ) {

	$user_id = absint( $user_id );

	if ( ! $user_id ) {
		return array(
			'action'  => 'login',
			'request' => 0,
		);
	}

	$request_id = ayudawp_euw_claim_peek( $token );

	if ( ! $request_id ) {
		return array(
			'action'  => 'invalid',
			'request' => 0,
		);
	}

	if ( true !== $confirmed ) {
		return array(
			'action'  => 'confirm',
			'request' => $request_id,
		);
	}

	return array(
		'action'  => ayudawp_euw_claim_consume( $token, $user_id ) ? 'claimed' : 'invalid',
		'request' => $request_id,
	);
}

/**
 * Handle the claim link in My Account.
 *
 * Without a session it only asks the visitor to log in (the login form of
 * WooCommerce comes back to this same address). With one, it shows the request
 * and the account it would go to, and adds it when the customer presses the
 * button (ayudawp_euw_claim_route()).
 */
function ayudawp_euw_handle_claim() {

	// The parameter is a public query variable (below), so no superglobal is read
	// for the token. The nonce of the button is checked in ayudawp_euw_claim_is_confirmed().
	$token = get_query_var( 'ayudawp_euw_claim', null );

	if ( null === $token ) {
		return;
	}

	if ( ! function_exists( 'is_account_page' ) || ! function_exists( 'wc_add_notice' ) || ! is_account_page() ) {
		return;
	}

	$account = (string) wc_get_page_permalink( 'myaccount' );
	$route   = ayudawp_euw_claim_route( ayudawp_euw_claim_is_confirmed( $token ), $token, get_current_user_id() );

	if ( 'login' === $route['action'] ) {
		wc_add_notice( __( 'Log in or create an account to add your withdrawal request to it.', 'eu-withdrawal-compliance' ), 'notice' );
		return;
	}

	if ( 'confirm' === $route['action'] ) {

		$GLOBALS['ayudawp_euw_claim_request'] = $route['request'];

		// The screen takes the place of the dashboard, or of whichever endpoint
		// the link was opened on, so nothing else competes with the question.
		remove_action( 'woocommerce_account_content', 'woocommerce_account_content' );
		add_action( 'woocommerce_account_content', 'ayudawp_euw_render_claim_confirmation' );
		return;
	}

	if ( 'claimed' === $route['action'] ) {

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
 * An email address with most of its first part hidden, as m•••@example.net.
 *
 * @param string $email Email address.
 * @return string Masked address, not escaped.
 */
function ayudawp_euw_mask_email( $email ) {

	$email = (string) $email;
	$at    = strrpos( $email, '@' );

	if ( false === $at || 0 === $at ) {
		return '•••';
	}

	return mb_substr( $email, 0, 1 ) . '•••' . substr( $email, $at );
}

/**
 * Screen that asks before adding a request to the account in session.
 */
function ayudawp_euw_render_claim_confirmation() {

	$request_id = isset( $GLOBALS['ayudawp_euw_claim_request'] ) ? absint( $GLOBALS['ayudawp_euw_claim_request'] ) : 0;
	$user       = wp_get_current_user();

	if ( ! $request_id || ! $user || ! $user->exists() ) {
		return;
	}

	$token = get_query_var( 'ayudawp_euw_claim', '' );
	$token = is_string( $token ) ? $token : '';

	$order_ref = (string) get_post_meta( $request_id, '_ayudawp_euw_order', true );
	$sent_from = (string) get_post_meta( $request_id, '_ayudawp_euw_email', true );
	$submitted = (string) get_post_meta( $request_id, '_ayudawp_euw_submitted_at', true );
	$is_partial = ( 'partial' === get_post_meta( $request_id, '_ayudawp_euw_scope', true ) );

	// Only a warning, never a block: the address of a guest order is often an old
	// one, and the customer may own both. The account's billing address counts
	// too, because that is the one WooCommerce fills in at checkout.
	$own = array_filter(
		array_map(
			'strtolower',
			array(
				(string) $user->user_email,
				(string) get_user_meta( $user->ID, 'billing_email', true ),
			)
		)
	);
	$differs = ( '' !== $sent_from ) && ! in_array( strtolower( $sent_from ), $own, true );

	$claim_url  = add_query_arg( 'ayudawp_euw_claim', $token, (string) wc_get_page_permalink( 'myaccount' ) );
	$switch_url = wp_logout_url( $claim_url );
	?>
	<div class="ayudawp-euw-wrapper ayudawp-euw-claim" id="ayudawp-euw-claim">

		<h2 class="ayudawp-euw-account-heading"><?php esc_html_e( 'Add this withdrawal request to your account?', 'eu-withdrawal-compliance' ); ?></h2>

		<p><?php esc_html_e( 'You opened the link from the email we sent when this request was submitted.', 'eu-withdrawal-compliance' ); ?></p>

		<table class="ayudawp-euw-summary">
			<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Order number', 'eu-withdrawal-compliance' ); ?></th>
					<td><?php echo esc_html( '' !== $order_ref ? ayudawp_euw_inert_brackets( $order_ref ) : '—' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Submitted', 'eu-withdrawal-compliance' ); ?></th>
					<td><?php echo esc_html( '' !== $submitted ? ayudawp_euw_format_datetime( $submitted ) : '—' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Scope of the withdrawal', 'eu-withdrawal-compliance' ); ?></th>
					<td><?php echo esc_html( $is_partial ? __( 'Specific products only', 'eu-withdrawal-compliance' ) : __( 'Full order', 'eu-withdrawal-compliance' ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Sent from', 'eu-withdrawal-compliance' ); ?></th>
					<td><?php echo esc_html( ayudawp_euw_mask_email( $sent_from ) ); ?></td>
				</tr>
			</tbody>
		</table>

		<p>
			<?php
			printf(
				/* translators: %s: email address of the account in session. */
				esc_html__( 'You are signed in as %s.', 'eu-withdrawal-compliance' ),
				'<strong>' . esc_html( $user->user_email ) . '</strong>'
			);
			?>
		</p>

		<?php if ( $differs ) : ?>
			<div class="ayudawp-euw-notice ayudawp-euw-notice--warning" role="status">
				<p><?php esc_html_e( 'This request was sent from a different email address than the one in this account. Add it only if both addresses are yours.', 'eu-withdrawal-compliance' ); ?></p>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( $claim_url ); ?>" class="ayudawp-euw-form ayudawp-euw-confirm-form ayudawp-euw-claim-form">
			<?php wp_nonce_field( ayudawp_euw_claim_nonce_action( $token ), 'ayudawp_euw_claim_nonce', false ); ?>
			<div class="ayudawp-euw-submit ayudawp-euw-confirm-actions">
				<a class="ayudawp-euw-button ayudawp-euw-button--secondary" href="<?php echo esc_url( $switch_url ); ?>"><?php esc_html_e( 'Sign in with another account', 'eu-withdrawal-compliance' ); ?></a>
				<button type="submit" class="ayudawp-euw-button"><?php esc_html_e( 'Add to this account', 'eu-withdrawal-compliance' ); ?></button>
			</div>
		</form>

		<p class="ayudawp-euw-help"><?php esc_html_e( 'Nothing changes until you choose. Your order and the request stay as they are.', 'eu-withdrawal-compliance' ); ?></p>
	</div>
	<?php
}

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
