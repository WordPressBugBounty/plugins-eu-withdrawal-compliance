<?php
/**
 * Email notifications.
 *
 * @package AyudaWP_EU_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default bodies for the status-change emails.
 *
 * Single source of truth for the bundled wording, reused by the settings
 * editor (to pre-fill the textareas) and by the sender below (as the fallback
 * when the admin leaves a field empty).
 *
 * @return array<string, string>
 */
function ayudawp_euw_status_email_defaults() {

	return array(
		'accepted'  => __( 'We have accepted your withdrawal request. If a refund is due, we will make it within the legal deadline.', 'eu-withdrawal-compliance' ),
		'rejected'  => __( 'We have reviewed your withdrawal request and unfortunately we cannot accept it.', 'eu-withdrawal-compliance' ),
		'completed' => __( 'We have finished processing your withdrawal request.', 'eu-withdrawal-compliance' ),
	);
}

/**
 * A name ready to go in front of an address in a mail header.
 *
 * wp_mail() splits the Reply-To header on every comma and reads each piece as
 * "name <address>" (wp-includes/pluggable.php:380 and :483 in 7.2), so a name
 * with a comma and "< address >" in it, which sanitize_text_field() keeps when
 * the "<" is followed by a space, added a recipient of its own. Commas, angle
 * brackets, double quotes and semicolons go; the name only labels the address.
 * The entities the sanitizer leaves behind ("&lt;" for a "<" with no ">", and
 * "&amp;" or "&#039;" in that same stretch) are decoded first, or dropping the
 * semicolon showed "Ana <3" as "Ana &lt 3". Only those five are decoded, so no
 * line break can come back.
 *
 * @param mixed $name Name as stored.
 * @return string Display name, possibly empty.
 */
function ayudawp_euw_header_display_name( $name ) {

	$name = wp_specialchars_decode( sanitize_text_field( (string) $name ), ENT_QUOTES );
	$name = str_replace( array( ',', ';', '<', '>', '"' ), ' ', $name );

	return trim( (string) preg_replace( '/\s+/', ' ', $name ) );
}

/**
 * A value someone typed, ready for a line of a plain-text email.
 *
 * sanitize_text_field() and sanitize_textarea_field() turn a "<" with no ">"
 * after it into "&lt;", together with any "&" or quote in that same stretch
 * (wp_pre_kses_less_than()). That is right for HTML and reads as "&lt;" in a
 * plain-text email, so "size <40" reached the customer as "size &lt;40".
 * Only those five references are undone, so nothing else comes back: no line
 * break and no other character.
 *
 * "&lt;" stays encoded in front of a letter, "/", "!" or "?", because that is
 * how a tag starts: someone who types "&lt;a href=...&gt;" literally (the
 * sanitizer leaves it as typed) would otherwise get a real tag in front of a
 * plugin that wraps plain-text emails in HTML without escaping them. What the
 * sanitizer encodes after a "<" never starts that way, or it would have been a
 * tag and been stripped, so "size <40" and "Ana <3" come back as typed.
 *
 * @param mixed $value Value as collected or stored.
 * @return string
 */
function ayudawp_euw_email_text( $value ) {

	$value = (string) preg_replace( '/&lt;(?![A-Za-z\/!?])/', '<', (string) $value );

	return str_replace( array( '&gt;', '&quot;', '&#039;', '&amp;' ), array( '>', '"', "'", '&' ), $value );
}

/**
 * The subject of an email the plugin sends, after the ayudawp_euw_email_subject filter.
 *
 * @param string $subject Default subject, translated.
 * @param string $type    Which email: customer_receipt, admin_notification,
 *                        status_accepted, status_rejected or status_completed.
 * @param array  $context What the email is about: request_id and order.
 * @return string The filtered subject on one line, or the default when the
 *                filter gives back something empty or not a string.
 */
function ayudawp_euw_email_subject( $subject, $type, $context = array() ) {

	/**
	 * Filter the subject of an email the plugin sends.
	 *
	 * The subject goes out as plain text. Line breaks are turned into spaces.
	 *
	 * @param string $subject Default subject, translated, with the site name.
	 * @param string $type    customer_receipt, admin_notification, status_accepted,
	 *                        status_rejected or status_completed.
	 * @param array  $context request_id (int) and order (the reference the
	 *                        customer typed, plain text).
	 */
	$filtered = apply_filters( 'ayudawp_euw_email_subject', $subject, $type, $context );

	if ( ! is_string( $filtered ) || '' === trim( $filtered ) ) {
		return $subject;
	}

	return trim( str_replace( array( "\r", "\n" ), ' ', $filtered ) );
}

/**
 * A mailto: link for an address someone typed in the public form.
 *
 * is_email() allows "?", "&", "#" and "%" in the local part, and in a mailto:
 * link "?" starts the header fields, so "a?bcc=x%40example.org&z=1@example.com"
 * passes and a reply from the requests list sent a blind copy to x@example.org.
 * Percent-encoded (RFC 6068), those characters are part of the address again.
 * So are "{", "}", "^" and "`": is_email() allows them too, and esc_url() would
 * drop them, so "a{b}@example.com" linked to "ab@example.com".
 *
 * @param string $email Address, not escaped.
 * @return string URL to pass to esc_url().
 */
function ayudawp_euw_mailto_url( $email ) {

	return 'mailto:' . str_replace(
		array( '%', '?', '&', '#', '{', '}', '^', '`' ),
		array( '%25', '%3F', '%26', '%23', '%7B', '%7D', '%5E', '%60' ),
		(string) $email
	);
}

/**
 * Run a wp_mail() call with the plugin's configured From name/address applied.
 *
 * The wp_mail_from / wp_mail_from_name filters are global, so (like WooCommerce)
 * we add them just before sending and remove them right after, to avoid leaking
 * the override onto unrelated site emails. Each override is skipped when its
 * setting is empty, preserving the site default and the previous behaviour.
 *
 * @param callable $send Callback that performs the wp_mail() call and returns its result.
 * @return mixed Whatever $send returns (wp_mail()'s boolean).
 */
function ayudawp_euw_with_sender( $send ) {

	$from_name  = trim( (string) get_option( 'ayudawp_euw_from_name', '' ) );
	$from_email = trim( (string) get_option( 'ayudawp_euw_from_email', '' ) );

	$name_filter  = null;
	$email_filter = null;

	if ( '' !== $from_name ) {
		$name_filter = static function () use ( $from_name ) {
			return $from_name;
		};
		add_filter( 'wp_mail_from_name', $name_filter );
	}

	if ( '' !== $from_email && is_email( $from_email ) ) {
		$email_filter = static function () use ( $from_email ) {
			return $from_email;
		};
		add_filter( 'wp_mail_from', $email_filter );
	}

	$result = call_user_func( $send );

	if ( $name_filter ) {
		remove_filter( 'wp_mail_from_name', $name_filter );
	}

	if ( $email_filter ) {
		remove_filter( 'wp_mail_from', $email_filter );
	}

	return $result;
}

/**
 * Register the three emails of the plugin with WooCommerce.
 *
 * WC_Email only exists once WooCommerce builds its mailer, so the class files
 * are loaded here and not before. Without WooCommerce this filter never runs and
 * the senders below fall back to plain text.
 *
 * @param array $emails Email classes, keyed by class name.
 * @return array
 */
function ayudawp_euw_register_wc_emails( $emails ) {

	if ( ! class_exists( 'WC_Email' ) ) {
		return $emails;
	}

	require_once AYUDAWP_EUW_DIR . 'includes/emails/class-ayudawp-euw-email-base.php';
	require_once AYUDAWP_EUW_DIR . 'includes/emails/class-ayudawp-euw-email-receipt.php';
	require_once AYUDAWP_EUW_DIR . 'includes/emails/class-ayudawp-euw-email-status.php';
	require_once AYUDAWP_EUW_DIR . 'includes/emails/class-ayudawp-euw-email-admin-request.php';

	$emails['AyudaWP_EUW_Email_Receipt']       = new AyudaWP_EUW_Email_Receipt();
	$emails['AyudaWP_EUW_Email_Status']        = new AyudaWP_EUW_Email_Status();
	$emails['AyudaWP_EUW_Email_Admin_Request'] = new AyudaWP_EUW_Email_Admin_Request();

	return $emails;
}
add_filter( 'woocommerce_email_classes', 'ayudawp_euw_register_wc_emails' );

/**
 * The WooCommerce email object for one of the plugin's emails, or null.
 *
 * Null means the email goes out as plain text through wp_mail(): WooCommerce is
 * not active, or its mailer does not list the class.
 *
 * @param string $class_name AyudaWP_EUW_Email_Receipt, _Status or _Admin_Request.
 * @return object|null
 */
function ayudawp_euw_get_wc_email( $class_name ) {

	if ( ! function_exists( 'WC' ) || ! class_exists( 'WC_Emails' ) ) {
		return null;
	}

	$mailer = WC()->mailer();

	if ( ! is_object( $mailer ) || ! method_exists( $mailer, 'get_emails' ) ) {
		return null;
	}

	$emails = $mailer->get_emails();

	return ( is_array( $emails ) && isset( $emails[ $class_name ] ) && is_object( $emails[ $class_name ] ) ) ? $emails[ $class_name ] : null;
}

/**
 * The sender name of the plugin, over WooCommerce's, only for the plugin's emails.
 *
 * @param mixed  $name  Name WooCommerce would use.
 * @param object $email The WC_Email being sent.
 * @return mixed
 */
function ayudawp_euw_wc_from_name( $name, $email = null ) {

	if ( ! ( $email instanceof AyudaWP_EUW_Email_Base ) ) {
		return $name;
	}

	$own = trim( (string) get_option( 'ayudawp_euw_from_name', '' ) );

	return ( '' !== $own ) ? $own : $name;
}
add_filter( 'woocommerce_email_from_name', 'ayudawp_euw_wc_from_name', 10, 2 );

/**
 * The sender address of the plugin, over WooCommerce's, only for the plugin's emails.
 *
 * @param mixed  $address Address WooCommerce would use.
 * @param object $email   The WC_Email being sent.
 * @return mixed
 */
function ayudawp_euw_wc_from_address( $address, $email = null ) {

	if ( ! ( $email instanceof AyudaWP_EUW_Email_Base ) ) {
		return $address;
	}

	$own = trim( (string) get_option( 'ayudawp_euw_from_email', '' ) );

	return ( '' !== $own && is_email( $own ) ) ? $own : $address;
}
add_filter( 'woocommerce_email_from_address', 'ayudawp_euw_wc_from_address', 10, 2 );

/**
 * Prepare plain-text lines for WooCommerce's plain-text pipeline.
 *
 * WC_Email::get_content() runs the plain template through wp_strip_all_tags(),
 * which reads "<40" as the start of a tag and drops everything up to a ">", and
 * then turns &lt; &gt; and &amp; back into characters. Encoding those three first
 * makes what the customer typed survive both steps.
 *
 * @param array $lines Plain-text lines.
 * @return string The lines joined by line breaks.
 */
function ayudawp_euw_wc_plain_text( $lines ) {

	return str_replace(
		array( '&', '<', '>' ),
		array( '&amp;', '&lt;', '&gt;' ),
		implode( "\n", array_map( 'strval', (array) $lines ) )
	);
}

/**
 * The recipients of the notification to the shop, from the plugin setting.
 *
 * The setting may hold several comma-separated addresses. Each is validated and
 * the invalid ones dropped; if none survive, the site admin email answers so a
 * request is never silently un-notified.
 *
 * @return string[]
 */
function ayudawp_euw_admin_recipients() {

	$notify_option = (string) get_option( 'ayudawp_euw_notify_email', get_option( 'admin_email' ) );

	$recipients = array();

	foreach ( explode( ',', $notify_option ) as $candidate ) {

		$candidate = sanitize_email( trim( $candidate ) );

		if ( '' !== $candidate && is_email( $candidate ) ) {
			$recipients[] = $candidate;
		}
	}

	if ( empty( $recipients ) ) {
		$recipients = array( get_option( 'admin_email' ) );
	}

	return $recipients;
}

/**
 * What the acknowledgement of receipt says, composed once for both renderings.
 *
 * Every text value is plain text ready for a line of a plain-text email
 * (ayudawp_euw_email_text()); the HTML template escapes it with esc_html().
 *
 * @param string $email        Customer email.
 * @param string $name         Customer name.
 * @param string $order        Order reference.
 * @param string $scope        Withdrawal scope.
 * @param string $receipt_hash SHA-256 receipt hash.
 * @param string $submitted_at GMT timestamp (Y-m-d H:i:s) of submission.
 * @param string $details      Free-text details.
 * @param string $date         Order date as typed by the customer.
 * @param int    $request_id   Request ID.
 * @return array<string, mixed>
 */
function ayudawp_euw_receipt_email_data( $email, $name, $order, $scope, $receipt_hash, $submitted_at, $details, $date, $request_id ) {

	return array(
		'site_name'         => ayudawp_euw_get_site_name(),
		'request_id'        => (int) $request_id,
		'name'              => ayudawp_euw_email_text( $name ),
		'order'             => ayudawp_euw_email_text( $order ),
		'date'              => ( '' !== $date ) ? ayudawp_euw_email_text( ayudawp_euw_format_order_date( $date ) ) : '',
		'scope_label'       => ( 'partial' === $scope )
			? __( 'Partial withdrawal (specific products only)', 'eu-withdrawal-compliance' )
			: __( 'Full withdrawal', 'eu-withdrawal-compliance' ),
		'details'           => ( '' !== $details ) ? ayudawp_euw_email_text( $details ) : '',
		'submitted_display' => ayudawp_euw_format_datetime( $submitted_at ),
		'hash'              => (string) $receipt_hash,
		'legal_note'        => ayudawp_euw_legal_conditions_text(),
		'account_url'       => ayudawp_euw_get_customer_requests_url( $email, $request_id ),
		'claim'             => array(),
	);
}

/**
 * Lines of the acknowledgement of receipt in plain text.
 *
 * @param array $d Data from ayudawp_euw_receipt_email_data().
 * @return string[]
 */
function ayudawp_euw_receipt_plain_lines( $d ) {

	$lines = array(
		sprintf(
			/* translators: %s: customer name. */
			__( 'Hi %s,', 'eu-withdrawal-compliance' ),
			$d['name']
		),
		'',
		__( 'We have received and registered your withdrawal request. This message is your acknowledgement of receipt on a durable medium, as required by EU consumer law. Please keep it as proof.', 'eu-withdrawal-compliance' ),
		'',
		__( 'Content of your declaration:', 'eu-withdrawal-compliance' ),
		sprintf( '- %s: %s', __( 'Name', 'eu-withdrawal-compliance' ), $d['name'] ),
		sprintf( '- %s: %s', __( 'Order', 'eu-withdrawal-compliance' ), $d['order'] ),
	);

	if ( '' !== $d['date'] ) {
		$lines[] = sprintf( '- %s: %s', __( 'Order date', 'eu-withdrawal-compliance' ), $d['date'] );
	}

	$lines[] = sprintf( '- %s: %s', __( 'Scope', 'eu-withdrawal-compliance' ), $d['scope_label'] );

	if ( '' !== $d['details'] ) {
		$lines[] = sprintf( '- %s: %s', __( 'Affected products / additional information', 'eu-withdrawal-compliance' ), $d['details'] );
	}

	if ( '' !== $d['submitted_display'] ) {
		$lines[] = '';
		$lines[] = sprintf( '%s: %s', __( 'Date and time of submission', 'eu-withdrawal-compliance' ), $d['submitted_display'] );
	}

	if ( '' !== $d['hash'] ) {
		$lines[] = '';
		$lines[] = '----';
		$lines[] = __( 'Receipt verification code (keep this email as proof of submission):', 'eu-withdrawal-compliance' );
		$lines[] = $d['hash'];
	}

	if ( '' !== $d['legal_note'] ) {
		$lines[] = '';
		$lines[] = $d['legal_note'];
	}

	$lines[] = '';
	$lines[] = __( 'We will review the request and confirm next steps as soon as possible. If you do not hear from us, please reply to this email.', 'eu-withdrawal-compliance' );

	if ( '' !== $d['account_url'] ) {
		$lines[] = '';
		$lines[] = __( 'You can also follow your withdrawal requests from your account:', 'eu-withdrawal-compliance' );
		$lines[] = $d['account_url'];
	}

	if ( ! empty( $d['claim']['url'] ) ) {
		$lines[] = '';
		$lines[] = __( 'Follow this request from your account', 'eu-withdrawal-compliance' );
		$lines[] = __( 'You sent it without logging in. If you have an account in our shop, or create one later, this link adds the request to it so you can follow it from My account.', 'eu-withdrawal-compliance' );
		$lines[] = $d['claim']['url'];
		$lines[] = sprintf(
			/* translators: %s: date the link stops working. */
			__( 'The link works once and expires on %s.', 'eu-withdrawal-compliance' ),
			$d['claim']['expires']
		);
	}

	$lines[] = '';
	$lines[] = sprintf(
		/* translators: %s: site name. */
		__( 'Thanks, the %s team', 'eu-withdrawal-compliance' ),
		$d['site_name']
	);

	return $lines;
}

/**
 * Send the acknowledgement of receipt to the customer.
 *
 * This email is the durable-medium acknowledgement required by Article 11a(4)
 * of Directive 2011/83/EU: it reproduces the content of the declaration and
 * the date and time of its submission, and carries the verifiable SHA-256
 * receipt hash. The return value mirrors wp_mail() so the caller can record
 * whether the acknowledgement was accepted for delivery (burden of proof).
 *
 * With WooCommerce it goes out as a WooCommerce email (HTML template, plain text
 * or both, as the shop chose); without it, as the plain-text message of always.
 *
 * @param string $email        Customer email.
 * @param string $name         Customer name.
 * @param string $order        Order reference.
 * @param string $scope        Withdrawal scope.
 * @param string $receipt_hash Optional SHA-256 receipt hash to include as proof.
 * @param string $submitted_at Optional GMT timestamp (Y-m-d H:i:s) of submission.
 * @param string $details      Optional free-text details of the declaration.
 * @param string $date         Optional order date as provided by the customer.
 * @param int    $request_id   Optional request ID, used to decide whether to link the account screen.
 * @return bool Whether the email was accepted for delivery.
 */
function ayudawp_euw_send_customer_email( $email, $name, $order, $scope, $receipt_hash = '', $submitted_at = '', $details = '', $date = '', $request_id = 0 ) {

	$data = ayudawp_euw_receipt_email_data( $email, $name, $order, $scope, $receipt_hash, $submitted_at, $details, $date, $request_id );

	$wc_email = ayudawp_euw_get_wc_email( 'AyudaWP_EUW_Email_Receipt' );

	if ( $wc_email ) {

		// The link that adds a request sent without logging in to an account
		// lives in this email, the only place that proves who sent it.
		$data['claim'] = ayudawp_euw_claim_issue( $request_id );

		return (bool) $wc_email->trigger( $email, $data );
	}

	$subject = ayudawp_euw_email_subject(
		sprintf(
			/* translators: %s: site name. */
			__( '[%s] We received your withdrawal request', 'eu-withdrawal-compliance' ),
			$data['site_name']
		),
		'customer_receipt',
		array(
			'request_id' => (int) $request_id,
			'order'      => $data['order'],
		)
	);

	$message = implode( "\r\n", ayudawp_euw_receipt_plain_lines( $data ) );

	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

	return ayudawp_euw_with_sender(
		static function () use ( $email, $subject, $message, $headers ) {
			return wp_mail( $email, $subject, $message, $headers );
		}
	);
}

/**
 * What the notification to the shop says, composed once for both renderings.
 *
 * The text values are plain text ready for a plain-text email. The "raw" entry
 * keeps what the customer typed, as stored, for the ayudawp_euw_admin_email_lines
 * filter, which has always received it that way.
 *
 * @param int    $post_id        Withdrawal CPT ID.
 * @param string $name           Customer name.
 * @param string $email          Customer email.
 * @param string $order          Order reference.
 * @param string $scope          Withdrawal scope.
 * @param string $details        Free-text details.
 * @param array  $excluded_items Items that match an Article 16 exclusion.
 * @param int    $deadline_ts    Approximate withdrawal-window close timestamp.
 * @return array<string, mixed>
 */
function ayudawp_euw_admin_email_data( $post_id, $name, $email, $order, $scope, $details, $excluded_items = array(), $deadline_ts = 0 ) {

	// Saved before this email is composed, so the flag is already on the post.
	$unverified_key = (string) get_post_meta( $post_id, '_ayudawp_euw_unverified', true );

	$unverified = array();

	if ( '' !== $unverified_key ) {

		$unverified[] = __( '⚠ UNVERIFIED REQUEST: these details could not be verified against an order.', 'eu-withdrawal-compliance' );

		if ( 'email_mismatch' === $unverified_key ) {

			$hint = absint( get_post_meta( $post_id, '_ayudawp_euw_unverified_order_hint', true ) );

			if ( $hint ) {
				$unverified[] = sprintf(
					/* translators: %s: WooCommerce order number, as the shop shows it. */
					__( 'The reference matches order #%s, but its billing email differs from the address submitted.', 'eu-withdrawal-compliance' ),
					ayudawp_euw_email_text( ayudawp_euw_get_hint_order_number( $hint ) )
				);
			} else {
				$unverified[] = __( 'The reference matches an existing order, but its billing email differs from the address submitted.', 'eu-withdrawal-compliance' );
			}
		} elseif ( 'order_without_email' === $unverified_key ) {

			$hint = absint( get_post_meta( $post_id, '_ayudawp_euw_unverified_order_hint', true ) );

			if ( $hint ) {
				$unverified[] = sprintf(
					/* translators: %s: WooCommerce order number, as the shop shows it. */
					__( 'The reference matches order #%s, which has no billing email to check against. The order date the customer gave matches it, give or take a day.', 'eu-withdrawal-compliance' ),
					ayudawp_euw_email_text( ayudawp_euw_get_hint_order_number( $hint ) )
				);
			} else {
				$unverified[] = __( 'The reference matches an order with no billing email to check against. The order date the customer gave does not match it or was left empty, so no order is suggested.', 'eu-withdrawal-compliance' );
			}
		} else {
			$unverified[] = __( 'No order was found for the reference provided. It may be a typo or a purchase made outside WooCommerce.', 'eu-withdrawal-compliance' );
		}

		// An order without a billing email is registered whatever the setting says,
		// so the usual reason would be false here.
		if ( 'order_without_email' === $unverified_key ) {
			$unverified[] = __( 'Requests on orders without a billing email are always registered, whatever the “Accept unmatched requests” setting says. Verify it manually against your records before deciding.', 'eu-withdrawal-compliance' );
		} else {
			$unverified[] = __( 'It was registered because “Accept unmatched requests” is enabled. Verify it manually against your records before deciding.', 'eu-withdrawal-compliance' );
		}
	}

	$excluded = array();

	if ( ! empty( $excluded_items ) ) {

		$excluded = array(
			'title' => __( '⚠ The order contains items flagged as excluded from the right of withdrawal (Article 16):', 'eu-withdrawal-compliance' ),
			'items' => array(),
			'note'  => __( 'Review manually before accepting or rejecting. A partial withdrawal over non-excluded items may still be valid.', 'eu-withdrawal-compliance' ),
		);

		foreach ( $excluded_items as $item ) {
			$excluded['items'][] = array(
				'name'     => (string) $item['name'],
				'quantity' => (int) $item['quantity'],
			);
		}
	}

	$company      = (string) get_post_meta( $post_id, '_ayudawp_euw_billing_company', true );
	$company_info = array();

	if ( '' !== $company ) {
		$company_info = array(
			__( 'Company in billing', 'eu-withdrawal-compliance' ),
			/* translators: %s: company name in the billing address of the order. */
			sprintf( __( 'The order\'s billing address has a company: %s.', 'eu-withdrawal-compliance' ), ayudawp_euw_email_text( $company ) ),
			__( 'For your information only. It does not block the request, and the customer does not see it.', 'eu-withdrawal-compliance' ),
		);
	}

	$late = array();

	if ( $deadline_ts && time() > $deadline_ts ) {
		$late = array(
			__( '⚠ This request may be outside the 14-day window based on the order date.', 'eu-withdrawal-compliance' ),
			__( 'For goods the legal period runs from delivery, a date the plugin cannot detect automatically, so check the actual delivery date (e.g. the carrier tracking) before deciding. For services and digital content it runs from the day the contract was concluded. Never auto-rejected.', 'eu-withdrawal-compliance' ),
		);
	}

	// This email is composed inside the customer's public submission request, where the
	// current user is the (often logged-out) customer and lacks the capability to edit the
	// request. get_edit_post_link() checks that capability and would return an empty string,
	// leaving the admin notification without a link. Build the URL directly instead; wp-admin
	// re-checks capabilities when the recipient opens it.
	$edit_link = add_query_arg(
		array(
			'post'   => (int) $post_id,
			'action' => 'edit',
		),
		admin_url( 'post.php' )
	);

	return array(
		'site_name'     => ayudawp_euw_get_site_name(),
		'post_id'       => (int) $post_id,
		'name'          => ayudawp_euw_email_text( $name ),
		'email'         => (string) $email,
		'order'         => ayudawp_euw_email_text( $order ),
		'scope_label'   => ( 'partial' === $scope )
			? __( 'Partial withdrawal', 'eu-withdrawal-compliance' )
			: __( 'Full withdrawal', 'eu-withdrawal-compliance' ),
		'details'       => ( ! empty( $details ) ? ayudawp_euw_email_text( $details ) : __( '(empty)', 'eu-withdrawal-compliance' ) ),
		'unverified'    => $unverified,
		'is_unverified' => ( '' !== $unverified_key ),
		'excluded'      => $excluded,
		'late'          => $late,
		'company'       => $company_info,
		'edit_link'     => $edit_link,
		'raw'           => array(
			'post_id' => (int) $post_id,
			'name'    => $name,
			'email'   => $email,
			'order'   => $order,
			'scope'   => $scope,
			'details' => $details,
		),
	);
}

/**
 * Lines of the notification to the shop in plain text, after the lines filter.
 *
 * @param array $d Data from ayudawp_euw_admin_email_data().
 * @return array
 */
function ayudawp_euw_admin_plain_lines( $d ) {

	$lines = array(
		__( 'A new withdrawal request has just been submitted.', 'eu-withdrawal-compliance' ),
		'',
		sprintf( '%s: %s', __( 'Customer', 'eu-withdrawal-compliance' ), $d['name'] ),
		sprintf( '%s: %s', __( 'Email', 'eu-withdrawal-compliance' ), $d['email'] ),
		sprintf( '%s: %s', __( 'Order', 'eu-withdrawal-compliance' ), $d['order'] ),
		sprintf( '%s: %s', __( 'Scope', 'eu-withdrawal-compliance' ), $d['scope_label'] ),
		'',
		__( 'Details:', 'eu-withdrawal-compliance' ),
		$d['details'],
	);

	if ( ! empty( $d['unverified'] ) ) {
		$lines[] = '';

		foreach ( $d['unverified'] as $line ) {
			$lines[] = $line;
		}
	}

	if ( ! empty( $d['excluded'] ) ) {
		$lines[] = '';
		$lines[] = $d['excluded']['title'];

		foreach ( $d['excluded']['items'] as $item ) {
			$lines[] = sprintf( '- %s × %d', $item['name'], (int) $item['quantity'] );
		}

		$lines[] = $d['excluded']['note'];
	}

	if ( ! empty( $d['late'] ) ) {
		$lines[] = '';

		foreach ( $d['late'] as $line ) {
			$lines[] = $line;
		}
	}

	if ( ! empty( $d['company'] ) ) {
		$lines[] = '';

		foreach ( $d['company'] as $line ) {
			$lines[] = $line;
		}
	}

	$lines[] = '';
	$lines[] = __( 'View in admin:', 'eu-withdrawal-compliance' );
	$lines[] = $d['edit_link'];

	/**
	 * Filter the lines of the admin notification email before they are joined.
	 *
	 * Each entry is one plain-text line, so integrators can add, remove or
	 * reorder lines to customise the notification without rebuilding the email.
	 * It applies to the plain-text version of the email (the fallback without
	 * WooCommerce, and the plain-text type of the WooCommerce email); the HTML
	 * version comes from the template.
	 *
	 * The email goes out as plain text, and the values in `$context` (name, email,
	 * order, scope, details) are what the customer typed, as plain text, sanitised
	 * for storage and not escaped for output: a "< a href=...>" can still be in
	 * them. A line added here is printed as it is. If a callback turns the email
	 * into HTML, or prints these values anywhere else, it has to escape them for
	 * that place (esc_html(), esc_attr(), esc_url()...).
	 *
	 * The values in `$context` are as stored, so a "<" with no ">" after it reads
	 * "&lt;". The lines are already prepared for a plain-text email by
	 * ayudawp_euw_email_text(), which turns those references back into what the
	 * customer typed.
	 *
	 * @param array $lines   Lines of the notification body.
	 * @param array $context Request context: post_id, name, email, order, scope, details (plain text, not escaped).
	 */
	return apply_filters( 'ayudawp_euw_admin_email_lines', $lines, $d['raw'] );
}

/**
 * The Reply-To header that lets the shop answer the customer.
 *
 * @param string $name  Customer name as stored.
 * @param string $email Customer email as stored.
 * @return string The header without line break, or an empty string.
 */
function ayudawp_euw_admin_reply_to_header( $name, $email ) {

	// Sanitize the Reply-To header values to prevent CRLF header injection.
	$clean_name  = ayudawp_euw_header_display_name( $name );
	$clean_email = sanitize_email( $email );

	return $clean_email ? sprintf( 'Reply-To: %s <%s>', $clean_name, $clean_email ) : '';
}

/**
 * Send notification to the shop admin.
 *
 * @param int    $post_id        Withdrawal CPT ID.
 * @param string $name           Customer name.
 * @param string $email          Customer email.
 * @param string $order          Order reference.
 * @param string $scope          Withdrawal scope.
 * @param string $details        Free-text details.
 * @param array  $excluded_items Items in the order that match an Article 16 exclusion, if any.
 * @param int    $deadline_ts    Approximate withdrawal-window close timestamp; when in the past, an advisory flag is added.
 */
function ayudawp_euw_send_admin_email( $post_id, $name, $email, $order, $scope, $details, $excluded_items = array(), $deadline_ts = 0 ) {

	$data = ayudawp_euw_admin_email_data( $post_id, $name, $email, $order, $scope, $details, $excluded_items, $deadline_ts );

	$wc_email = ayudawp_euw_get_wc_email( 'AyudaWP_EUW_Email_Admin_Request' );

	if ( $wc_email ) {
		$wc_email->trigger( ayudawp_euw_admin_recipients(), $data );
		return;
	}

	$subject = ( $data['is_unverified'] )
		? sprintf(
			/* translators: 1: site name, 2: order number. */
			__( '[%1$s] New withdrawal request (unverified) — order %2$s', 'eu-withdrawal-compliance' ),
			$data['site_name'],
			$data['order']
		)
		: sprintf(
			/* translators: 1: site name, 2: order number. */
			__( '[%1$s] New withdrawal request — order %2$s', 'eu-withdrawal-compliance' ),
			$data['site_name'],
			$data['order']
		);

	$subject = ayudawp_euw_email_subject(
		$subject,
		'admin_notification',
		array(
			'request_id' => (int) $post_id,
			'order'      => $data['order'],
		)
	);

	$message = implode( "\r\n", (array) ayudawp_euw_admin_plain_lines( $data ) );

	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

	$reply_to = ayudawp_euw_admin_reply_to_header( $name, $email );

	if ( '' !== $reply_to ) {
		$headers[] = $reply_to;
	}

	$admin_email = ayudawp_euw_admin_recipients();

	ayudawp_euw_with_sender(
		static function () use ( $admin_email, $subject, $message, $headers ) {
			return wp_mail( $admin_email, $subject, $message, $headers );
		}
	);
}

/**
 * What the status-change email says, composed once for both renderings.
 *
 * @param string $email      Customer email.
 * @param string $name       Customer name.
 * @param string $order      Order reference.
 * @param string $status     accepted, rejected or completed.
 * @param string $comment    Optional admin comment.
 * @param int    $request_id Optional request ID.
 * @return array<string, mixed>
 */
function ayudawp_euw_status_email_data( $email, $name, $order, $status, $comment = '', $request_id = 0 ) {

	// Admins can override each status body in Settings; an empty field falls back
	// to the bundled default. The order number and sign-off are always appended
	// in code, so the editable text is only the lead paragraph.
	$defaults = ayudawp_euw_status_email_defaults();
	$body     = (string) get_option( 'ayudawp_euw_status_email_body_' . $status, '' );

	if ( '' === trim( $body ) ) {
		$body = $defaults[ $status ];
	}

	return array(
		'site_name'   => ayudawp_euw_get_site_name(),
		'request_id'  => (int) $request_id,
		'status'      => $status,
		'name'        => ayudawp_euw_email_text( $name ),
		'order'       => ayudawp_euw_email_text( $order ),
		'body'        => $body,
		'comment'     => ( '' !== $comment ) ? ayudawp_euw_email_text( $comment ) : '',
		'account_url' => ayudawp_euw_get_customer_requests_url( $email, $request_id ),
	);
}

/**
 * Lines of the status-change email in plain text.
 *
 * @param array $d Data from ayudawp_euw_status_email_data().
 * @return string[]
 */
function ayudawp_euw_status_plain_lines( $d ) {

	$lines = array(
		sprintf(
			/* translators: %s: customer name. */
			__( 'Hi %s,', 'eu-withdrawal-compliance' ),
			$d['name']
		),
		'',
		$d['body'],
		'',
		sprintf( '%s: %s', __( 'Order', 'eu-withdrawal-compliance' ), $d['order'] ),
	);

	if ( '' !== $d['comment'] ) {
		$lines[] = '';
		$lines[] = __( 'Additional information from our team:', 'eu-withdrawal-compliance' );
		$lines[] = $d['comment'];
	}

	if ( '' !== $d['account_url'] ) {
		$lines[] = '';
		$lines[] = __( 'You can also follow your withdrawal requests from your account:', 'eu-withdrawal-compliance' );
		$lines[] = $d['account_url'];
	}

	$lines[] = '';
	$lines[] = sprintf(
		/* translators: %s: site name. */
		__( 'Thanks, the %s team', 'eu-withdrawal-compliance' ),
		$d['site_name']
	);

	return $lines;
}

/**
 * Notify the customer that the status of their withdrawal request changed.
 *
 * Only fires for accepted/rejected/completed transitions; pending is the
 * initial state and already covered by the submission acknowledgement.
 *
 * @param string $email      Customer email.
 * @param string $name       Customer name.
 * @param string $order      Order reference.
 * @param string $status     New status (accepted|rejected|completed).
 * @param string $comment    Optional admin comment.
 * @param int    $request_id Optional request ID, used to decide whether to link the account screen.
 */
function ayudawp_euw_send_status_email( $email, $name, $order, $status, $comment = '', $request_id = 0 ) {

	if ( ! in_array( $status, array( 'accepted', 'rejected', 'completed' ), true ) ) {
		return;
	}

	$data = ayudawp_euw_status_email_data( $email, $name, $order, $status, $comment, $request_id );

	$wc_email = ayudawp_euw_get_wc_email( 'AyudaWP_EUW_Email_Status' );

	if ( $wc_email ) {
		$wc_email->trigger( $email, $data );
		return;
	}

	$site_name = $data['site_name'];

	$subjects = array(
		'accepted'  => sprintf(
			/* translators: %s: site name. */
			__( '[%s] Your withdrawal request has been accepted', 'eu-withdrawal-compliance' ),
			$site_name
		),
		'rejected'  => sprintf(
			/* translators: %s: site name. */
			__( '[%s] Your withdrawal request has been rejected', 'eu-withdrawal-compliance' ),
			$site_name
		),
		'completed' => sprintf(
			/* translators: %s: site name. */
			__( '[%s] Your withdrawal request has been processed', 'eu-withdrawal-compliance' ),
			$site_name
		),
	);

	$subject = ayudawp_euw_email_subject(
		$subjects[ $status ],
		'status_' . $status,
		array(
			'request_id' => (int) $request_id,
			'order'      => $data['order'],
		)
	);

	$message = implode( "\r\n", ayudawp_euw_status_plain_lines( $data ) );

	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

	ayudawp_euw_with_sender(
		static function () use ( $email, $subject, $message, $headers ) {
			return wp_mail( $email, $subject, $message, $headers );
		}
	);
}
