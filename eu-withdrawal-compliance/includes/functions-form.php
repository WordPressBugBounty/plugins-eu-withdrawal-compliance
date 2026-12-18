<?php
/**
 * Withdrawal form rendering.
 *
 * @package AyudaWP_EU_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default legal note: a withdrawal request is subject to the statutory
 * deadlines and conditions and is not accepted merely by being submitted.
 *
 * For goods the 14 days run from delivery, and for services and digital content
 * from the conclusion of the contract (Directive 2011/83/EU, Article 9(2);
 * TRLGDCU, Article 104). Starting a download is what can end the right for
 * digital content, under Article 16(m), not what starts the period.
 *
 * @return string
 */
function ayudawp_euw_legal_conditions_default() {

	return __( 'Your withdrawal is subject to the legal deadlines and conditions: the 14-day period (for goods, counted from delivery; for services and digital content, from the day the contract was concluded) and the statutory exceptions to the right of withdrawal, such as digital content you started to download or stream after agreeing to lose that right. We verify these before confirming, so submitting a request does not by itself guarantee its acceptance.', 'eu-withdrawal-compliance' );
}

/**
 * Legal note shown on the public form, the confirmation screen and the customer
 * acknowledgement email.
 *
 * One source for the three places, so the note reads the same everywhere,
 * whether it is the bundled text or the trader's own. Returned as plain text;
 * callers escape it for their own context, and leave it out when it is empty.
 *
 * @return string
 */
function ayudawp_euw_legal_conditions_text() {

	$text = get_option( 'ayudawp_euw_legal_note_text', '' );

	if ( ! is_string( $text ) || '' === trim( $text ) ) {
		$text = ayudawp_euw_legal_conditions_default();
	}

	/**
	 * Filter the legal note shown on the form, the confirmation screen and the
	 * acknowledgement email.
	 *
	 * Plain text: it is escaped on the page and the email is sent as plain text.
	 * Return an empty string to leave the note out in all three places. Anything
	 * that is not a string is ignored and the note stays as it was: casting it
	 * printed «Array» for an array and stopped the page with a fatal error for
	 * an object without __toString().
	 *
	 * @param string $text Legal note: the trader's text from Settings, or the bundled one.
	 */
	$filtered = apply_filters( 'ayudawp_euw_legal_conditions_text', $text );

	return trim( is_string( $filtered ) ? $filtered : $text );
}

/**
 * Default intro paragraph shown above the public withdrawal form.
 *
 * Single source of truth so the settings editor pre-fills the textarea with the
 * same copy used when the merchant has not customised it.
 *
 * @return string
 */
function ayudawp_euw_form_intro_default() {

	return __( 'Use this form to exercise your withdrawal right under applicable EU consumer protection law. Submitting it registers your request and we will confirm by email; it does not by itself mean the withdrawal is accepted.', 'eu-withdrawal-compliance' );
}

/**
 * Default text of the optional "bought as a consumer" self-declaration.
 *
 * @return string
 */
function ayudawp_euw_consumer_check_default_text() {

	return __( 'I confirm that I made this purchase as a consumer, that is, as a natural person acting for purposes outside my trade, business or profession.', 'eu-withdrawal-compliance' );
}

/**
 * Whether a form field was flagged invalid on the previous submission.
 *
 * @param string             $field  Field key.
 * @param array<int, string> $errors Field keys that failed validation.
 * @return string The error CSS class (with a leading space) or an empty string.
 */
function ayudawp_euw_field_error_class( $field, $errors ) {

	return in_array( $field, (array) $errors, true ) ? ' ayudawp-euw-field--error' : '';
}

/**
 * Value for a field's aria-invalid attribute on the previous submission.
 *
 * @param string             $field  Field key.
 * @param array<int, string> $errors Field keys that failed validation.
 * @return string 'true' or 'false'.
 */
function ayudawp_euw_field_aria_invalid( $field, $errors ) {

	return in_array( $field, (array) $errors, true ) ? 'true' : 'false';
}

/**
 * Help line under the order number field.
 *
 * What the form accepts depends on the shop. With WooCommerce active and the
 * "Accept unmatched requests" setting off, the reference has to resolve to an
 * order whose billing email is the one typed (ayudawp_euw_validate_wc_order()),
 * so the only thing to promise is the number from the confirmation email. Two
 * exceptions are left out of the line on purpose: an order with no billing email
 * is registered unlinked whatever the setting says, and the
 * ayudawp_euw_allow_unverified_order filter accepts any reference; neither is
 * something to promise a customer who has the confirmation email. Without
 * WooCommerce, or with that setting on, any reference is registered (the second
 * one flagged as unverified for the shop to check by hand), so the line can say
 * that anything that lets the shop identify the contract will do. A field that is
 * locked (the form opened from an order in My Account, with the number already in
 * it) is not one to type in, so it keeps the short line.
 *
 * @param bool $locked Whether the field is read-only.
 * @return string Translated help text.
 */
function ayudawp_euw_order_help_text( $locked = false ) {

	if ( ! $locked && ( ! function_exists( 'wc_get_order' ) || ayudawp_euw_accepts_unmatched() ) ) {
		return __( 'You can find it in the confirmation email we sent you. If you cannot find it, enter any reference that lets us identify your contract, such as an invoice number.', 'eu-withdrawal-compliance' );
	}

	return __( 'You can find it in the confirmation email we sent you.', 'eu-withdrawal-compliance' );
}

/**
 * A value the customer typed, ready to be escaped on a front-end screen.
 *
 * The form is a shortcode and it gives the customer their own text back. Core
 * runs do_shortcode() once, but a page builder that renders the shortcode inside
 * the_content leaves core to run it again over the result, and then "[tag]" typed
 * in a field runs in that visitor's own request. So "[" goes out as "&#x5B;":
 * do_shortcode() does not see it, unescape_invalid_shortcodes() only turns the
 * decimal "&#91;" back (wp-includes/shortcodes.php:587 in 7.2), and the browser
 * shows and sends "[".
 *
 * Hexadecimal and not "&#091;", which 2.4.4 used, because some of these values go
 * through kses after being escaped (the details on the confirmation screen), and
 * the kses of WordPress 7.2 rebuilds a decimal reference without its leading
 * zeros: "&#091;" comes out as "&#91;", which unescape_invalid_shortcodes() turns
 * into "[" for the next pass to run. It passes "&#x5B;" through as it is
 * (wp-includes/kses.php:1312-1324 in 7.2), and so do the older kses and
 * esc_html() and esc_attr() (wp_kses_normalize_entities3(), kses.php:3711).
 *
 * A reference the customer typed for "[" in any of its forms ("&#91;",
 * "&#0091;", "&#x5b;") is rewritten the same way. Otherwise "&#91;" would get
 * round it: esc_html() turns it into "&#091;" (wp_kses_normalize_entities2(),
 * kses.php:3681) and the 7.2 kses back into "&#91;". The browser showed "[" for
 * it already, so what the customer sees does not change. One without the
 * semicolon is left alone: esc_html() encodes its "&" and it stays text.
 *
 * Nothing else is touched: sanitize_text_field() stores a lone "<" as "&lt;", and
 * that has to be shown as "<" again. A textarea does not use this function but
 * ayudawp_euw_textarea_text(), which encodes every "&" and "#" first, so there a
 * typed reference shows as typed.
 *
 * @param mixed $value Value as typed, not escaped.
 * @return string Value to pass to esc_attr() or esc_html().
 */
function ayudawp_euw_inert_brackets( $value ) {

	$value = (string) $value;
	$typed = preg_replace( '/&#(?:0*91|[xX]0*5[bB]);/', '[', $value );

	// Should the expression fail, every typed reference is shown as text instead.
	if ( null === $typed ) {
		$typed = str_replace( '&#', '&amp;#', $value );
	}

	return str_replace( '[', '&#x5B;', $typed );
}

/**
 * A stored value ready for esc_html() inside a <textarea>.
 *
 * A textarea decodes character references, so the text goes in with every "&"
 * encoded, as esc_textarea() does, and "[" inert as in
 * ayudawp_euw_inert_brackets(), because this is a front-end screen too.
 *
 * Encoding "&" and then calling esc_html() only matches esc_textarea() when
 * wp_kses_normalize_entities() handles numeric references before named ones, as
 * WordPress 7.1 does. Older versions did it the other way round: "AT&#38;T"
 * became "AT&amp;#38;T", "&amp;" was kept as an entity and the "#38;" behind it
 * was read as a numeric reference again, so the field showed "AT&T", and a typed
 * "&#60;b&#62;x&#60;/b&#62;" came back as a tag and was lost on the next submit.
 * Encoding "#" as well leaves no numeric reference for that second step to find,
 * in either order. A reference typed for "[" is shown as typed, because its "&"
 * and "#" are encoded first.
 *
 * Before that, the five named references that sanitize_textarea_field() writes
 * itself go back to the characters typed: it turns a "<" with no ">" after it
 * into "&lt;", with any "&" or quote in that stretch (wp_pre_kses_less_than()),
 * so "size <40" came back in "Edit data" as "size &lt;40". The inputs never
 * showed it, because esc_attr() does not encode a reference twice. Sending the
 * form again turns the "<" into "&lt;" again, so the value stored is the same.
 * Numeric references are left as typed.
 *
 * @param mixed $value Value as stored, not escaped.
 * @return string Value to pass to esc_html().
 */
function ayudawp_euw_textarea_text( $value ) {

	// "&amp;" last, or "&amp;lt;" would become "<".
	$typed = str_replace( array( '&lt;', '&gt;', '&quot;', '&#039;', '&amp;' ), array( '<', '>', '"', "'", '&' ), (string) $value );

	return str_replace( array( '&', '#', '[' ), array( '&amp;', '&#035;', '&#x5B;' ), $typed );
}

/**
 * An address taken from the current request, ready to be escaped on a front-end screen.
 *
 * Same reason as ayudawp_euw_inert_brackets(): whoever builds the link chooses the
 * path and the query string, and esc_url() leaves "[" and "]" as they are in a
 * relative URL that has "//" further on (wp-includes/formatting.php:4591-4624 in
 * 7.1.5). Percent-encoded, the address is the same one and do_shortcode() does not
 * see it.
 *
 * @param string $url URL, not escaped.
 * @return string Value to pass to esc_url().
 */
function ayudawp_euw_inert_url( $url ) {

	return str_replace( array( '[', ']' ), array( '%5B', '%5D' ), (string) $url );
}

/**
 * Print the nonce of a front-end form and its "_wp_http_referer" field.
 *
 * The same two fields wp_nonce_field() prints, except that the referer, which is
 * the current address, goes through ayudawp_euw_inert_url().
 *
 * @param string $action Nonce action.
 * @param string $name   Nonce field name.
 */
function ayudawp_euw_front_nonce_field( $action, $name ) {

	wp_nonce_field( $action, $name, false );

	printf(
		'<input type="hidden" name="_wp_http_referer" value="%s" />',
		esc_url( ayudawp_euw_inert_url( remove_query_arg( '_wp_http_referer' ) ) )
	);
}

/**
 * Print the inline, per-field error note when a field failed validation.
 *
 * Keeps the feedback next to the field that needs fixing (a red highlight plus a
 * short reason) instead of stacking every message at the top of the form.
 *
 * @param string             $field      Field key.
 * @param array<int, string> $errors     Field keys that failed validation.
 * @param string             $error_code The active error code ('fields', 'email', ...).
 */
function ayudawp_euw_print_field_error( $field, $errors, $error_code ) {

	if ( ! in_array( $field, (array) $errors, true ) ) {
		return;
	}

	if ( 'email' === $error_code ) {
		$message = ( 'email' === $field ) ? __( 'Enter a valid email address.', 'eu-withdrawal-compliance' ) : '';
	} elseif ( 'fields' === $error_code ) {
		if ( in_array( $field, array( 'privacy', 'consumer' ), true ) ) {
			$message = __( 'Please tick this box to continue.', 'eu-withdrawal-compliance' );
		} elseif ( 'details' === $field ) {
			$message = __( 'List the products you are withdrawing from.', 'eu-withdrawal-compliance' );
		} else {
			$message = __( 'This field is required.', 'eu-withdrawal-compliance' );
		}
	} else {
		// order / status / expired: the notice above the form already explains it.
		$message = '';
	}

	if ( '' === $message ) {
		return;
	}

	printf(
		'<span class="ayudawp-euw-field-error" role="alert">%s</span>',
		esc_html( $message )
	);
}

/**
 * Token of the declaration waiting on the confirmation screen, if any.
 *
 * Single reader of that query arg, so the callers that need to know whether the
 * review screen of step 2 is on display (the form itself, and the My Account
 * endpoint, which keeps the request list off that screen) share one place. The
 * token is a 40-character single-use secret held server-side and is what
 * authorises the screen, so no nonce gates reading it: an invalid or expired
 * token resolves to nothing and the caller falls back to the form.
 *
 * @return string Token, or an empty string.
 */
function ayudawp_euw_get_confirm_token() {

	return ayudawp_euw_get_token_arg( 'ayudawp_euw_confirm' );
}

/**
 * Value of one of the three token query args of the form, if any.
 *
 * Single reader of ayudawp_euw_confirm (confirmation screen), ayudawp_euw_edit
 * ("Edit data") and ayudawp_euw_recover (the form returned after an error). Each
 * token is a random single-use secret held server-side and is what authorises
 * its screen, so no nonce gates reading it: an invalid or expired token resolves
 * to nothing and the caller falls back to the form. Any other name returns an
 * empty string.
 *
 * @param string $name One of the three arg names.
 * @return string Token, or an empty string.
 */
function ayudawp_euw_get_token_arg( $name ) {

	if ( ! in_array( $name, array( 'ayudawp_euw_confirm', 'ayudawp_euw_edit', 'ayudawp_euw_recover' ), true ) ) {
		return '';
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the single-use token is the secret; nothing is written on this read.
	return isset( $_GET[ $name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) : '';
}

/**
 * Keeps page caches away from the screens that show what a customer typed.
 *
 * The confirmation screen, "Edit data" and the form returned after an error
 * print the details held in a short-lived transient (15 minutes, and 5 and
 * single use for the error case). A page cache that stores those addresses,
 * or one that ignores the query string and files them under the page itself,
 * would keep a copy after the transient is gone and could serve it to the next
 * visitor. So any request that carries one of the three tokens is marked as not
 * cacheable: DONOTCACHEPAGE for the page-cache plugins that honour it, and the
 * no-store headers of nocache_headers() for proxies and CDNs.
 *
 * Any non-empty token counts, valid or not: an expired one still renders a
 * notice on the page, and that page must not be cached as the plain form either.
 *
 * @return void
 */
function ayudawp_euw_nocache_token_screens() {

	if ( '' === ayudawp_euw_get_token_arg( 'ayudawp_euw_confirm' )
		&& '' === ayudawp_euw_get_token_arg( 'ayudawp_euw_edit' )
		&& '' === ayudawp_euw_get_token_arg( 'ayudawp_euw_recover' ) ) {
		return;
	}

	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- the name page-cache plugins read; a prefixed one would do nothing.
	}

	nocache_headers();
}
add_action( 'template_redirect', 'ayudawp_euw_nocache_token_screens', 1 );

/**
 * Render the withdrawal form HTML directly to output.
 *
 * This function echoes the form markup. Callers that need a string (e.g. the
 * shortcode) should use ayudawp_euw_get_form_html() instead.
 *
 * @param array $atts Optional atts. Currently supports:
 *                    - order_id: pre-fill order number.
 *                    - email: pre-fill email.
 *                    - name: pre-fill full name.
 *                    - date: pre-fill order date (Y-m-d).
 *                    - scope: pre-select scope (full|partial).
 *                    - details: pre-fill the free-text details.
 *                    - lock: when true, render the order-derived fields (name,
 *                      email, order, date) read-only. Only set by the My
 *                      Account button, where the values come from an order the
 *                      logged-in customer owns, so they match what we validate.
 */
function ayudawp_euw_render_form( $atts = array() ) {

	$atts = wp_parse_args(
		$atts,
		array(
			'order_id'       => '',
			'email'          => '',
			'name'           => '',
			'date'           => '',
			'scope'          => '',
			'details'        => '',
			'lock'           => false,
			'consumer_check' => '',
			'contest'        => 0,
		)
	);

	// Field values to render. Start from whatever the caller pre-filled; the
	// edit/recover tokens handled below may override these. The privacy consent
	// is never pre-filled or restored.
	$prefill = array(
		'name'    => $atts['name'],
		'email'   => $atts['email'],
		'order'   => $atts['order_id'],
		'date'    => $atts['date'],
		'scope'   => $atts['scope'],
		'details' => $atts['details'],
	);

	$lock = ! empty( $atts['lock'] );

	// The rejected request this one contests, when the customer came from
	// "Contest the rejection". Checked again here and when it is registered.
	$contest = absint( $atts['contest'] );

	// Show success/error message if the form was just submitted. Both flags
	// only render after a redirect from functions-handler.php that adds an
	// 'ayudawp_euw_form_feedback' nonce to the URL.
	$success   = false;
	$error     = '';
	$errors    = array();
	$autofocus = false;

	if ( isset( $_GET['_wpnonce'] )
		&& wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ),
			'ayudawp_euw_form_feedback'
		)
	) {
		$success = isset( $_GET['ayudawp_euw_sent'] )
			&& '1' === sanitize_text_field( wp_unslash( $_GET['ayudawp_euw_sent'] ) );
		$error   = isset( $_GET['ayudawp_euw_error'] )
			? sanitize_key( wp_unslash( $_GET['ayudawp_euw_error'] ) )
			: '';
	}

	if ( $success ) {

		// What the customer can do next. Each line shows only when it is true for this
		// shop: the account link needs a session and the status view switched on, and
		// the contact line needs a valid address (the one the Annex I.B model form
		// shows, so both pages name the same mailbox).
		$account_url = ( is_user_logged_in() && ayudawp_euw_show_account_status() )
			? ayudawp_euw_get_requests_list_url()
			: '';

		$contact       = ayudawp_euw_annex_b_resolve_trader_email();
		$contact_email = ( is_array( $contact ) && isset( $contact['email'] ) ) ? sanitize_email( $contact['email'] ) : '';

		if ( ! is_email( $contact_email ) ) {
			$contact_email = '';
		}

		?>
		<div class="ayudawp-euw-wrapper ayudawp-euw-wrapper--feedback" id="ayudawp-euw-form">
			<div class="ayudawp-euw-notice ayudawp-euw-notice--success ayudawp-euw-next-steps" role="status">
				<p><?php esc_html_e( 'We have received your withdrawal request and sent a confirmation email. Your request will be reviewed against the legal deadlines and conditions before it is accepted.', 'eu-withdrawal-compliance' ); ?></p>
				<p class="ayudawp-euw-next-steps__title"><?php esc_html_e( 'What happens next', 'eu-withdrawal-compliance' ); ?></p>
				<ul>
					<li><?php esc_html_e( 'Keep the confirmation email: it is your acknowledgement of receipt, with the date and time of your request and a code to verify it. If it has not arrived in a few minutes, check your spam folder.', 'eu-withdrawal-compliance' ); ?></li>
					<li><?php esc_html_e( 'The shop will review your request and email you whenever its status changes.', 'eu-withdrawal-compliance' ); ?></li>
					<?php if ( '' !== $account_url ) : ?>
						<li>
							<?php
							echo wp_kses(
								sprintf(
									/* translators: %s: URL of the customer's withdrawal requests in My Account. */
									__( 'You can follow it at any time in <a href="%s">your account</a>.', 'eu-withdrawal-compliance' ),
									esc_url( $account_url )
								),
								array( 'a' => array( 'href' => array() ) )
							);
							?>
						</li>
					<?php endif; ?>
					<?php if ( '' !== $contact_email ) : ?>
						<li>
							<?php
							echo wp_kses(
								sprintf(
									/* translators: %s: contact email address of the shop, as a link. */
									__( 'For any question about it, write to %s quoting your order number.', 'eu-withdrawal-compliance' ),
									'<a href="' . esc_url( 'mailto:' . $contact_email ) . '">' . esc_html( $contact_email ) . '</a>'
								),
								array( 'a' => array( 'href' => array() ) )
							);
							?>
						</li>
					<?php endif; ?>
				</ul>
			</div>
		</div>
		<?php
		return;
	}

	// Step 2: a validated declaration is waiting to be confirmed. Article
	// 11a(3) requires the consumer to confirm through a dedicated confirmation
	// function before the request is submitted.
	$confirm_token = ayudawp_euw_get_confirm_token();

	if ( '' !== $confirm_token ) {
		$pending = get_transient( 'ayudawp_euw_pending_' . $confirm_token );

		if ( is_array( $pending ) ) {
			ayudawp_euw_render_confirmation( $confirm_token, $pending );
			return;
		}

		// Expired or already used: fall back to the form with a notice. The two
		// cases need opposite advice, so tell them apart before choosing it.
		$error = ayudawp_euw_token_was_confirmed( $confirm_token ) ? 'done' : 'session';
	}

	// "Edit data" on the confirmation screen sends the customer back here with
	// the pending token so the form is repopulated and editable. The transient
	// is kept (resubmitting mints a fresh token) and expires on its own.
	$edit_token = ayudawp_euw_get_token_arg( 'ayudawp_euw_edit' );

	if ( '' !== $edit_token ) {
		$editing = get_transient( 'ayudawp_euw_pending_' . $edit_token );

		if ( is_array( $editing ) ) {
			foreach ( array( 'name', 'email', 'order', 'date', 'scope', 'details' ) as $field ) {
				if ( isset( $editing[ $field ] ) ) {
					$prefill[ $field ] = $editing[ $field ];
				}
			}

			$contest = isset( $editing['contests'] ) ? absint( $editing['contests'] ) : 0;

			$lock = false;

			// The link back from the confirmation screen carries no fragment
			// (see ayudawp_euw_render_confirmation), so bring the customer to
			// the fields with focus instead of an anchor no theme can swallow.
			$autofocus = true;
		} else {

			// The declaration is gone: the window elapsed, it was already
			// confirmed, or an object cache dropped the transient. Without a
			// notice the form simply renders again (empty here, back to the
			// order values and read-only in My Account), which reads as the
			// "Edit data" button doing nothing at all.
			$error = ayudawp_euw_token_was_confirmed( $edit_token ) ? 'done' : 'session';
		}
	}

	// Restore the values from a failed validation attempt so the customer does
	// not have to retype everything (see ayudawp_euw_redirect_with_error).
	$recover_token = ayudawp_euw_get_token_arg( 'ayudawp_euw_recover' );

	if ( '' !== $recover_token ) {
		$recovered = get_transient( 'ayudawp_euw_recover_' . $recover_token );

		if ( is_array( $recovered ) ) {
			delete_transient( 'ayudawp_euw_recover_' . $recover_token );

			foreach ( array( 'name', 'email', 'order', 'date', 'scope', 'details' ) as $field ) {
				if ( isset( $recovered[ $field ] ) ) {
					$prefill[ $field ] = $recovered[ $field ];
				}
			}

			$contest = isset( $recovered['contests'] ) ? absint( $recovered['contests'] ) : 0;

			if ( isset( $recovered['_invalid'] ) && is_array( $recovered['_invalid'] ) ) {
				$errors = $recovered['_invalid'];
			}

			$lock = false;
		}
	}

	$contested = $contest ? ayudawp_euw_get_contestable_request( $contest ) : array();

	// Where the cursor lands. After "Edit data", on the first field. From the
	// order button or from "Contest the rejection" the order fields come filled
	// in and read-only, so on the first thing left to decide: the scope, or the
	// text when the scope is already chosen.
	$focus_field = '';

	if ( $autofocus && ! $lock ) {
		$focus_field = 'name';
	} elseif ( $lock ) {
		$focus_field = ( ! empty( $contested ) || 'partial' === $prefill['scope'] ) ? 'details' : 'scope';
	}

	$lock_attr  = $lock ? 'readonly' : '';
	$focus_attr = ( 'name' === $focus_field ) ? 'autofocus' : '';
	?>
	<div class="ayudawp-euw-wrapper" id="ayudawp-euw-form">

		<?php
		if ( $error ) :

			// "Already submitted" is an outcome, not a failure: it gets the
			// neutral notice and a polite live region, not the error styling. The
			// same goes for a request the order already has open.
			$is_done = in_array( $error, array( 'done', 'duplicate' ), true );
			?>
			<div class="ayudawp-euw-notice ayudawp-euw-notice--<?php echo esc_attr( $is_done ? 'warning' : 'error' ); ?>" role="<?php echo esc_attr( $is_done ? 'status' : 'alert' ); ?>">
				<p><?php echo esc_html( ayudawp_euw_get_error_message( $error ) ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $contested ) ) : ?>
			<div class="ayudawp-euw-notice ayudawp-euw-notice--info ayudawp-euw-contesting">
				<p>
					<?php
					printf(
						/* translators: 1: order number, 2: date the request was sent, 3: date it was rejected. */
						esc_html__( 'You are contesting your request for order #%1$s, sent on %2$s and rejected on %3$s.', 'eu-withdrawal-compliance' ),
						esc_html( ayudawp_euw_inert_brackets( $contested['order'] ) ),
						esc_html( $contested['sent'] ),
						esc_html( $contested['rejected'] )
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<?php
		// Intro paragraph: editable in Settings and hideable via its toggle. Empty
		// text falls back to the bundled default; unticking the toggle hides the
		// paragraph entirely (e.g. when the page already explains the withdrawal
		// above the shortcode). The legal note below has its own setting.
		$intro_enabled = 'yes' === get_option( 'ayudawp_euw_form_intro_enabled', 'yes' );
		$intro_text    = (string) get_option( 'ayudawp_euw_form_intro_text', '' );

		if ( '' === trim( $intro_text ) ) {
			$intro_text = ayudawp_euw_form_intro_default();
		}

		if ( $intro_enabled && '' !== trim( $intro_text ) ) :
			?>
			<p class="ayudawp-euw-intro"><?php echo esc_html( $intro_text ); ?></p>
		<?php endif; ?>

		<?php
		$legal_note = ayudawp_euw_legal_conditions_text();

		if ( '' !== $legal_note ) :
			?>
			<p class="ayudawp-euw-legal-note"><?php echo esc_html( $legal_note ); ?></p>
		<?php endif; ?>

		<?php
		// No action attribute: the form posts to the page it sits on, the way the
		// WooCommerce login form does, and ayudawp_euw_handle_review() picks it up
		// on wp_loaded. It used to post to admin-post.php, and anything that keeps
		// visitors or customers out of /wp-admin/ swallowed the request there: the
		// customer landed on the front page with nothing registered. The old
		// address stays available behind a filter.
		if ( ayudawp_euw_form_uses_admin_post() ) :
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ayudawp-euw-form" novalidate>
			<input type="hidden" name="action" value="ayudawp_euw_review">
		<?php else : ?>
			<form method="post" class="ayudawp-euw-form" novalidate>
		<?php endif; ?>

			<?php
			ayudawp_euw_front_nonce_field( 'ayudawp_euw_review_action', 'ayudawp_euw_nonce' );

			if ( ! empty( $contested ) ) :
				?>
				<input type="hidden" name="ayudawp_euw_contests" value="<?php echo esc_attr( (string) $contest ); ?>">
				<?php
			endif;

			// Honeypot field for basic spam protection.
			?>
			<div class="ayudawp-euw-hp" aria-hidden="true">
				<label for="ayudawp_euw_website"><?php esc_html_e( 'Leave this field empty', 'eu-withdrawal-compliance' ); ?></label>
				<input type="text" id="ayudawp_euw_website" name="ayudawp_euw_website" tabindex="-1" autocomplete="off">
			</div>

			<div class="ayudawp-euw-field<?php echo esc_attr( ayudawp_euw_field_error_class( 'name', $errors ) ); ?>">
				<label for="ayudawp_euw_name"><?php esc_html_e( 'Full name', 'eu-withdrawal-compliance' ); ?> <span class="ayudawp-euw-required">*</span></label>
				<input type="text" id="ayudawp_euw_name" name="ayudawp_euw_name" value="<?php echo esc_attr( ayudawp_euw_inert_brackets( $prefill['name'] ) ); ?>" aria-invalid="<?php echo esc_attr( ayudawp_euw_field_aria_invalid( 'name', $errors ) ); ?>" <?php echo esc_attr( $lock_attr ); ?> <?php echo esc_attr( $focus_attr ); ?> required>
				<?php ayudawp_euw_print_field_error( 'name', $errors, $error ); ?>
			</div>

			<div class="ayudawp-euw-field<?php echo esc_attr( ayudawp_euw_field_error_class( 'email', $errors ) ); ?>">
				<label for="ayudawp_euw_email"><?php esc_html_e( 'Email used in the order', 'eu-withdrawal-compliance' ); ?> <span class="ayudawp-euw-required">*</span></label>
				<input type="email" id="ayudawp_euw_email" name="ayudawp_euw_email" value="<?php echo esc_attr( $prefill['email'] ); ?>" aria-invalid="<?php echo esc_attr( ayudawp_euw_field_aria_invalid( 'email', $errors ) ); ?>" aria-describedby="ayudawp_euw_email_help" <?php echo esc_attr( $lock_attr ); ?> required>
				<small class="ayudawp-euw-help" id="ayudawp_euw_email_help"><?php esc_html_e( 'The withdrawal acknowledgement will be sent to this address.', 'eu-withdrawal-compliance' ); ?></small>
				<?php ayudawp_euw_print_field_error( 'email', $errors, $error ); ?>
			</div>

			<div class="ayudawp-euw-field<?php echo esc_attr( ayudawp_euw_field_error_class( 'order', $errors ) ); ?>">
				<label for="ayudawp_euw_order"><?php esc_html_e( 'Order number', 'eu-withdrawal-compliance' ); ?> <span class="ayudawp-euw-required">*</span></label>
				<input type="text" id="ayudawp_euw_order" name="ayudawp_euw_order" value="<?php echo esc_attr( ayudawp_euw_inert_brackets( $prefill['order'] ) ); ?>" aria-invalid="<?php echo esc_attr( ayudawp_euw_field_aria_invalid( 'order', $errors ) ); ?>" aria-describedby="ayudawp_euw_order_help" <?php echo esc_attr( $lock_attr ); ?> required>
				<small class="ayudawp-euw-help" id="ayudawp_euw_order_help"><?php echo esc_html( ayudawp_euw_order_help_text( '' !== $lock_attr ) ); ?></small>
				<?php ayudawp_euw_print_field_error( 'order', $errors, $error ); ?>
			</div>

			<div class="ayudawp-euw-field">
				<label for="ayudawp_euw_date"><?php esc_html_e( 'Order date', 'eu-withdrawal-compliance' ); ?></label>
				<input type="date" id="ayudawp_euw_date" name="ayudawp_euw_date" value="<?php echo esc_attr( ayudawp_euw_inert_brackets( $prefill['date'] ) ); ?>" max="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>" <?php echo esc_attr( $lock_attr ); ?>>
			</div>

			<div class="ayudawp-euw-field">
				<label for="ayudawp_euw_scope"><?php esc_html_e( 'Scope of the withdrawal', 'eu-withdrawal-compliance' ); ?> <span class="ayudawp-euw-required">*</span></label>
				<select id="ayudawp_euw_scope" name="ayudawp_euw_scope" required <?php echo ( 'scope' === $focus_field ) ? 'autofocus' : ''; ?>>
					<option value="full" <?php selected( $prefill['scope'], 'full' ); ?>><?php esc_html_e( 'Full order', 'eu-withdrawal-compliance' ); ?></option>
					<option value="partial" <?php selected( $prefill['scope'], 'partial' ); ?>><?php esc_html_e( 'Specific products only', 'eu-withdrawal-compliance' ); ?></option>
				</select>
			</div>

			<div class="ayudawp-euw-field<?php echo esc_attr( ayudawp_euw_field_error_class( 'details', $errors ) ); ?>">
				<label for="ayudawp_euw_details">
					<?php
					if ( ! empty( $contested ) ) {
						esc_html_e( 'Why do you disagree?', 'eu-withdrawal-compliance' );
					} else {
						esc_html_e( 'Affected products / additional information', 'eu-withdrawal-compliance' );
					}
					?>
				</label>
				<textarea id="ayudawp_euw_details" name="ayudawp_euw_details" rows="5" aria-describedby="ayudawp_euw_details_help" aria-invalid="<?php echo esc_attr( ayudawp_euw_field_aria_invalid( 'details', $errors ) ); ?>" <?php echo ( 'details' === $focus_field ) ? 'autofocus' : ''; ?>><?php echo esc_html( ayudawp_euw_textarea_text( $prefill['details'] ) ); ?></textarea>
				<small class="ayudawp-euw-help" id="ayudawp_euw_details_help"><?php esc_html_e( 'Required if you withdraw from specific products only: list them here.', 'eu-withdrawal-compliance' ); ?></small>
				<?php ayudawp_euw_print_field_error( 'details', $errors, $error ); ?>
			</div>

			<?php
			// Optional B2B self-declaration. Shown when enabled globally or forced
			// on via the shortcode attribute; integrators can override per request
			// (e.g. only for VIES-verified buyers) through the filter.
			$consumer_att = isset( $atts['consumer_check'] ) ? sanitize_key( (string) $atts['consumer_check'] ) : '';

			if ( 'yes' === $consumer_att ) {
				$show_consumer = true;
			} elseif ( 'no' === $consumer_att ) {
				$show_consumer = false;
			} else {
				$show_consumer = ( 'yes' === get_option( 'ayudawp_euw_consumer_check_enabled', 'no' ) );
			}

			$show_consumer = (bool) apply_filters( 'ayudawp_euw_show_consumer_check', $show_consumer, $prefill );

			if ( $show_consumer ) :
				$consumer_text = (string) get_option( 'ayudawp_euw_consumer_check_text', '' );

				if ( '' === trim( $consumer_text ) ) {
					$consumer_text = ayudawp_euw_consumer_check_default_text();
				}
				?>
				<div class="ayudawp-euw-field ayudawp-euw-field--checkbox<?php echo esc_attr( ayudawp_euw_field_error_class( 'consumer', $errors ) ); ?>">
					<label for="ayudawp_euw_consumer">
						<input type="checkbox" id="ayudawp_euw_consumer" name="ayudawp_euw_consumer" value="1" aria-invalid="<?php echo esc_attr( ayudawp_euw_field_aria_invalid( 'consumer', $errors ) ); ?>" required>
						<span><?php echo esc_html( $consumer_text ); ?></span>
					</label>
					<?php ayudawp_euw_print_field_error( 'consumer', $errors, $error ); ?>
				</div>
				<?php
			endif;
			?>

			<?php
			$privacy_policy = get_option( 'wp_page_for_privacy_policy' );
			$privacy_url    = $privacy_policy ? get_permalink( $privacy_policy ) : '';
			?>
			<div class="ayudawp-euw-field ayudawp-euw-field--checkbox<?php echo esc_attr( ayudawp_euw_field_error_class( 'privacy', $errors ) ); ?>">
				<label for="ayudawp_euw_privacy">
					<input type="checkbox" id="ayudawp_euw_privacy" name="ayudawp_euw_privacy" value="1" aria-invalid="<?php echo esc_attr( ayudawp_euw_field_aria_invalid( 'privacy', $errors ) ); ?>" required>
					<span>
						<?php
						if ( $privacy_url ) {
							printf(
								wp_kses(
									/* translators: %s: privacy policy URL. */
									__( 'I have read and accept the <a href="%s" target="_blank" rel="noopener nofollow">privacy policy</a>.', 'eu-withdrawal-compliance' ),
									array(
										'a' => array(
											'href'   => array(),
											'target' => array(),
											'rel'    => array(),
										),
									)
								),
								esc_url( $privacy_url )
							);
						} else {
							esc_html_e( 'I confirm that the information provided is correct.', 'eu-withdrawal-compliance' );
						}
						?>
					</span>
				</label>
				<?php ayudawp_euw_print_field_error( 'privacy', $errors, $error ); ?>
			</div>

			<?php
			/**
			 * Fires inside the form, right before the submit button.
			 *
			 * Use it to render an anti-spam / captcha widget or an extra
			 * informational field: anything echoed here is posted with the form
			 * and can be rejected through the `ayudawp_euw_validation_result`
			 * filter. The required legal fields above cannot be removed.
			 *
			 * @param array $prefill Current field values being rendered.
			 * @param bool  $lock    Whether order-derived fields are read-only.
			 */
			do_action( 'ayudawp_euw_form_before_submit', $prefill, $lock );
			?>

			<div class="ayudawp-euw-submit">
				<button type="submit" class="ayudawp-euw-button"><?php esc_html_e( 'Continue', 'eu-withdrawal-compliance' ); ?></button>
			</div>
		</form>

		<?php
		/**
		 * Fires inside the withdrawal-form wrapper, right after the form.
		 *
		 * Used by the Annex I.B module to render the collapsible model
		 * withdrawal form. Hook with a higher priority to inject content
		 * below the form without coupling either module to the other.
		 */
		do_action( 'ayudawp_euw_after_form' );
		?>
	</div>
	<?php
}

/**
 * Return the withdrawal form HTML as a string.
 *
 * Thin wrapper around ayudawp_euw_render_form() for callers (like the
 * shortcode) that need a return value rather than direct output.
 *
 * @param array $atts Optional atts. See ayudawp_euw_render_form().
 * @return string HTML markup of the form.
 */
function ayudawp_euw_get_form_html( $atts = array() ) {

	ob_start();
	ayudawp_euw_render_form( $atts );
	return ob_get_clean();
}

/**
 * Render the confirmation screen (step 2).
 *
 * Echoes a read-only summary of the declaration plus the dedicated confirmation
 * function required by Article 11a(3) of Directive 2011/83/EU: a button
 * labelled only with "Confirm withdrawal". The request is registered only when
 * this button is pressed, which prevents the unintended exercise of the right.
 *
 * @param string $token Single-use token identifying the pending declaration.
 * @param array  $data  Validated declaration recovered from the transient.
 */
function ayudawp_euw_render_confirmation( $token, $data ) {

	$scope_label = ( 'partial' === $data['scope'] )
		? __( 'Specific products only', 'eu-withdrawal-compliance' )
		: __( 'Full order', 'eu-withdrawal-compliance' );

	// With the unmatched-requests setting on, an unmatched declaration reaches
	// this screen instead of erroring out, so warn the consumer before they
	// confirm: they can fix a typo via "Edit data" or knowingly submit the
	// request for manual review by the shop.
	$unverified = '';

	if ( function_exists( 'wc_get_order' ) && ayudawp_euw_accepts_unmatched() ) {
		$check = ayudawp_euw_validate_wc_order( $data['order'], $data['email'] );

		// Only the two reasons the customer can fix by editing what they typed. An
		// order without a billing email gets no warning, because "Edit data" cannot
		// help, so this screen looks like the one for an order that matches. That
		// still tells a visitor the order exists, as up to 2.3.2, when such an order
		// was simply treated as matching, and as the form does with this setting
		// off, where it lets the request through instead of returning an error.
		if ( ! empty( $check['unverified'] ) && in_array( $check['unverified'], array( 'order_not_found', 'email_mismatch' ), true ) ) {
			$unverified = (string) $check['unverified'];
		}
	}

	$contested = ! empty( $data['contests'] ) ? ayudawp_euw_get_contestable_request( $data['contests'] ) : array();

	?>
	<div class="ayudawp-euw-wrapper" id="ayudawp-euw-form">

		<h2 class="ayudawp-euw-confirm-title"><?php esc_html_e( 'Review and confirm your withdrawal', 'eu-withdrawal-compliance' ); ?></h2>

		<p class="ayudawp-euw-intro">
			<?php esc_html_e( 'Please review the details below. Your withdrawal will only be submitted when you press the “Confirm withdrawal” button.', 'eu-withdrawal-compliance' ); ?>
		</p>

		<?php
		$legal_note = ayudawp_euw_legal_conditions_text();

		if ( '' !== $legal_note ) :
			?>
			<p class="ayudawp-euw-legal-note"><?php echo esc_html( $legal_note ); ?></p>
		<?php endif; ?>

		<?php if ( '' !== $unverified ) : ?>
			<div class="ayudawp-euw-notice ayudawp-euw-notice--warning" role="alert">
				<p><?php esc_html_e( 'We could not match these details with an order in our records. Please double-check the order number and the email address using the “Edit data” button below. You can still confirm: your request will be registered and reviewed manually by the shop.', 'eu-withdrawal-compliance' ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $contested ) ) : ?>
			<div class="ayudawp-euw-notice ayudawp-euw-notice--info ayudawp-euw-contesting">
				<p>
					<?php
					printf(
						/* translators: 1: order number, 2: date the request was sent, 3: date it was rejected. */
						esc_html__( 'You are contesting your request for order #%1$s, sent on %2$s and rejected on %3$s.', 'eu-withdrawal-compliance' ),
						esc_html( ayudawp_euw_inert_brackets( $contested['order'] ) ),
						esc_html( $contested['sent'] ),
						esc_html( $contested['rejected'] )
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<table class="ayudawp-euw-summary">
			<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Full name', 'eu-withdrawal-compliance' ); ?></th>
					<td><?php echo esc_html( ayudawp_euw_inert_brackets( $data['name'] ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Order number', 'eu-withdrawal-compliance' ); ?></th>
					<td><?php echo esc_html( ayudawp_euw_inert_brackets( $data['order'] ) ); ?></td>
				</tr>
				<?php if ( ! empty( $data['date'] ) ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Order date', 'eu-withdrawal-compliance' ); ?></th>
						<td><?php echo esc_html( ayudawp_euw_inert_brackets( ayudawp_euw_format_order_date( $data['date'] ) ) ); ?></td>
					</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Scope of the withdrawal', 'eu-withdrawal-compliance' ); ?></th>
					<td><?php echo esc_html( $scope_label ); ?></td>
				</tr>
				<?php if ( ! empty( $data['details'] ) ) : ?>
					<tr>
						<th scope="row">
							<?php
							if ( ! empty( $contested ) ) {
								esc_html_e( 'Why do you disagree?', 'eu-withdrawal-compliance' );
							} else {
								esc_html_e( 'Affected products / additional information', 'eu-withdrawal-compliance' );
							}
							?>
						</th>
						<td><?php echo wp_kses( nl2br( esc_html( ayudawp_euw_inert_brackets( $data['details'] ) ) ), array( 'br' => array() ) ); ?></td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>

		<p class="ayudawp-euw-confirm-channel">
			<?php esc_html_e( 'You will receive the acknowledgement of receipt at this address:', 'eu-withdrawal-compliance' ); ?>
			<strong><?php echo esc_html( $data['email'] ); ?></strong>
		</p>

		<?php if ( ayudawp_euw_form_uses_admin_post() ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ayudawp-euw-form ayudawp-euw-confirm-form">
			<input type="hidden" name="action" value="ayudawp_euw_confirm">
		<?php else : ?>
			<form method="post" class="ayudawp-euw-form ayudawp-euw-confirm-form">
		<?php endif; ?>

			<input type="hidden" name="ayudawp_euw_token" value="<?php echo esc_attr( $token ); ?>">
			<?php ayudawp_euw_front_nonce_field( 'ayudawp_euw_confirm_action', 'ayudawp_euw_confirm_nonce' ); ?>

			<div class="ayudawp-euw-submit ayudawp-euw-confirm-actions">
				<?php
				// No '#ayudawp-euw-form' fragment on this link, on purpose. It keeps
				// the path of the page it sits on, and that anchor exists on this very
				// screen, so a theme smooth-scroll script (the ones matching links with
				// a fragment that compare only the path and ignore the query string)
				// cancels the click and scrolls to where the customer already is: the
				// button looks dead. Reported with Kadence 1.5.2, whose
				// initAnchorScrollTo() does exactly that, and Divi behaves the same way.
				// The form autofocuses its first field instead.
				?>
				<a class="ayudawp-euw-button ayudawp-euw-button--secondary" href="<?php echo esc_url( ayudawp_euw_inert_url( add_query_arg( 'ayudawp_euw_edit', $token, remove_query_arg( 'ayudawp_euw_confirm' ) ) ) ); ?>"><?php esc_html_e( 'Edit data', 'eu-withdrawal-compliance' ); ?></a>
				<button type="submit" class="ayudawp-euw-button"><?php esc_html_e( 'Confirm withdrawal', 'eu-withdrawal-compliance' ); ?></button>
			</div>
		</form>
	</div>
	<?php
}

/**
 * Translate an error code into a human-readable message.
 *
 * @param string $code Error code.
 * @return string Translated message.
 */
function ayudawp_euw_get_error_message( $code ) {

	$messages = array(
		'nonce'     => __( 'Security check failed. Please refresh the page and try again.', 'eu-withdrawal-compliance' ),
		'spam'      => __( 'Your request looks like spam and was rejected.', 'eu-withdrawal-compliance' ),
		'fields'    => __( 'Please complete the fields highlighted below.', 'eu-withdrawal-compliance' ),
		'email'     => __( 'The email address is not valid.', 'eu-withdrawal-compliance' ),
		'order'     => __( 'We could not match this email with the order number provided.', 'eu-withdrawal-compliance' ),
		'status'    => __( 'This order is not eligible for withdrawal because of its current order status. If you believe this is a mistake, please contact us.', 'eu-withdrawal-compliance' ),
		'expired'   => __( 'The withdrawal period for this order has passed. If you believe this is a mistake, please contact us.', 'eu-withdrawal-compliance' ),
		'session'   => __( 'This request is no longer awaiting confirmation. The review screen stays available for 15 minutes and can only be confirmed once, so please fill in the form again.', 'eu-withdrawal-compliance' ),
		'done'      => __( 'This withdrawal request has already been submitted, so there is nothing left to confirm. We sent the acknowledgement of receipt to your email address. Use the form below only if you want to submit a different request.', 'eu-withdrawal-compliance' ),
		'duplicate' => __( 'We already have a withdrawal request for this whole order and it is being handled, so there is nothing to send again. If you want to add or change something, reply to the acknowledgement of receipt we sent you.', 'eu-withdrawal-compliance' ),
		'general'   => __( 'An error occurred. Please try again later.', 'eu-withdrawal-compliance' ),
	);

	return isset( $messages[ $code ] ) ? $messages[ $code ] : $messages['general'];
}
