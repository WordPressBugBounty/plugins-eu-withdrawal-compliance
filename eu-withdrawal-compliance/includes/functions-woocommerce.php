<?php
/**
 * WooCommerce integration: order validation, My Account endpoint and order notes.
 *
 * @package AyudaWP_EU_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve the user-supplied order reference to a WC_Order instance.
 *
 * Accepts both the WordPress internal order ID (when no numbering plugin is
 * active) and the displayed order number stored by plugins such as
 * "WooCommerce Sequential Order Numbers" (free + Pro) or "Custom Order Numbers
 * for WooCommerce" (WPFactory) in the standard `_order_number` post meta.
 *
 * Resolution strategies, in order of specificity:
 *   1. `ayudawp_euw_pre_resolve_wc_order` filter — short-circuit hook for
 *      plugins with non-meta numbering schemes (e.g. YITH Sequential Order
 *      Number, custom ERP integrations).
 *   2. Lookup by `_order_number` meta — covers the de-facto standard used by
 *      the most popular numbering plugins.
 *   3. Literal ID lookup with strict cross-check against `get_order_number()`
 *      — only accepts when the displayed number matches what the customer
 *      typed. Prevents access by guessing internal IDs in stores that use
 *      custom numbering.
 *
 * The resolved order (or false) is finally passed through the
 * `ayudawp_euw_resolve_wc_order` filter for late override / auditing.
 *
 * @param string $order_ref Raw order reference as typed by the customer.
 * @return WC_Order|false WC_Order instance, or false when no match was found.
 */
function ayudawp_euw_resolve_wc_order( $order_ref ) {

	$order_ref = is_scalar( $order_ref ) ? trim( (string) $order_ref ) : '';

	if ( '' === $order_ref || ! function_exists( 'wc_get_order' ) ) {
		return false;
	}

	/**
	 * Filter the resolution result before built-in strategies run.
	 *
	 * Return a WC_Order instance to short-circuit. Return false to reject
	 * explicitly. Return null (default) to let the built-in strategies run.
	 *
	 * @param WC_Order|false|null $pre       Pre-resolved order, or null to fall through.
	 * @param string              $order_ref Raw order reference typed by the customer.
	 */
	$pre = apply_filters( 'ayudawp_euw_pre_resolve_wc_order', null, $order_ref );

	if ( $pre instanceof WC_Order ) {
		return $pre;
	}

	if ( false === $pre ) {
		return false;
	}

	$order = false;

	// Strategy 1 — custom order-number meta lookup. HPOS/CPT agnostic via
	// wc_get_orders(). Different "custom order number" plugins store the visible
	// number under different meta keys, so we try a known list in priority order
	// and stop at the first match.
	if ( function_exists( 'wc_get_orders' ) ) {

		/**
		 * Filter the order-number meta keys checked when resolving a typed order
		 * reference, in priority order (first match wins).
		 *
		 * Covers WPFactory / WooCommerce Sequential Order Numbers
		 * (`_order_number`, `_order_number_formatted`) and Tyche "Custom Order
		 * Numbers for WooCommerce" (`_alg_wc_full_custom_order_number`,
		 * `_alg_wc_custom_order_number`) out of the box. Add a key here to
		 * support any other numbering plugin.
		 *
		 * @param array<int, string> $meta_keys Meta keys to query, in priority order.
		 * @param string             $order_ref Raw order reference typed by the customer.
		 */
		$meta_keys = apply_filters(
			'ayudawp_euw_order_number_meta_keys',
			array(
				'_order_number',
				'_order_number_formatted',
				'_alg_wc_full_custom_order_number',
				'_alg_wc_custom_order_number',
			),
			$order_ref
		);

		// Without a `type`, wc_get_orders() asks for every type shown in the order
		// lists (wc-order-functions.php:252-258, class-wc-order-query.php:28 in
		// WooCommerce 11.3.1), and refunds are one of them (class-wc-post-types.php:491).
		// A refund that carries the same number in one of these keys is newer than its
		// order, so it came first and, not being a WC_Order, ended the lookup with no
		// match while the real order existed. Only the refunds are left out; any other
		// type that a plugin registers stays in. If the list ever came out empty, the
		// plain order type stands in: what an empty `type` means is up to each data
		// store, and a customer's request is no place to find out.
		$order_types = function_exists( 'wc_get_order_types' )
			? array_values( array_diff( (array) wc_get_order_types( 'view-orders' ), array( 'shop_order_refund' ) ) )
			: array();

		if ( empty( $order_types ) ) {
			$order_types = array( 'shop_order' );
		}

		foreach ( (array) $meta_keys as $meta_key ) {

			$meta_key = (string) $meta_key;

			if ( '' === $meta_key ) {
				continue;
			}

			$matches = wc_get_orders(
				array(
					'type'       => $order_types,
					'limit'      => 1,
					'meta_key'   => $meta_key,  // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value' => $order_ref, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					'orderby'    => 'date',
					'order'      => 'DESC',
					'return'     => 'ids',
					'status'     => array_keys( wc_get_order_statuses() ),
				)
			);

			if ( ! empty( $matches ) ) {
				$order = wc_get_order( (int) $matches[0] );
				break;
			}
		}
	}

	// Strategy 2 — literal ID with strict displayed-number cross-check. Only a
	// real order counts: wc_get_order() also returns a refund by its ID, and a
	// refund carries no billing details to check the request against.
	if ( ! $order && ctype_digit( $order_ref ) ) {
		$candidate = wc_get_order( absint( $order_ref ) );

		if ( $candidate instanceof WC_Order ) {
			$displayed = method_exists( $candidate, 'get_order_number' )
				? (string) $candidate->get_order_number()
				: (string) $candidate->get_id();

			if ( trim( $displayed ) === $order_ref ) {
				$order = $candidate;
			}
		}
	}

	/**
	 * Filter the final resolution result.
	 *
	 * Anything other than a WC_Order (a refund, for instance) is read as no match.
	 *
	 * @param WC_Order|false $order     Resolved order or false.
	 * @param string         $order_ref Raw order reference typed by the customer.
	 */
	$order = apply_filters( 'ayudawp_euw_resolve_wc_order', $order, $order_ref );

	return ( $order instanceof WC_Order ) ? $order : false;
}

/**
 * Whether unmatched requests are accepted and flagged instead of rejected.
 *
 * Controlled by the "Accept unmatched requests" checkbox in the eligibility
 * settings. Off by default: the strict order/email check stays the standard
 * behaviour unless the merchant opts in.
 *
 * @return bool
 */
function ayudawp_euw_accepts_unmatched() {

	return 'yes' === get_option( 'ayudawp_euw_accept_unmatched', 'no' );
}

/**
 * Human-readable label for the unverified-request reason stored on a request.
 *
 * Shared by the CSV export and any listing that prints the flag. Returns an
 * empty string for a matched request (no meta stored).
 *
 * @param string $reason Stored reason ('order_not_found'|'email_mismatch'|'order_without_email'), or ''.
 * @return string Translated label, or empty string.
 */
function ayudawp_euw_unverified_reason_label( $reason ) {

	if ( '' === (string) $reason ) {
		return '';
	}

	$labels = array(
		'order_not_found'     => __( 'Order not found', 'eu-withdrawal-compliance' ),
		'email_mismatch'      => __( 'Email mismatch', 'eu-withdrawal-compliance' ),
		'order_without_email' => __( 'Order without email', 'eu-withdrawal-compliance' ),
	);

	return isset( $labels[ $reason ] ) ? $labels[ $reason ] : __( 'Unverified', 'eu-withdrawal-compliance' );
}

/**
 * Validate that a given order/email pair belongs to a real WC order
 * and that the 14-day withdrawal window is still open.
 *
 * If WooCommerce is not active, the function returns valid by default
 * because we cannot check anything against an order database. When WC is
 * active, the order must exist and the email must match its billing email.
 * Two escape hatches relax the check for unmatched pairs: the
 * "Accept unmatched requests" setting registers the request anyway, flagged
 * as unverified for manual review, and the legacy
 * `ayudawp_euw_allow_unverified_order` filter keeps its original behaviour
 * (accept as plain valid, no flag) for sites that treat non-WC purchases as
 * normal business.
 *
 * @param string $order_ref     Order number or ID provided by the user.
 * @param string $email         Customer email.
 * @param string $declared_date Optional. Order date typed by the customer (Y-m-d). Only compared for orders without a billing email.
 * @return array {
 *     @type bool   $valid           Whether the request may proceed.
 *     @type string $error           Error code if invalid.
 *     @type int    $order_id        WooCommerce order ID if matched.
 *     @type string $unverified      Optional. Reason the request was accepted
 *                                   without a matched order ('order_not_found',
 *                                   'email_mismatch' or 'order_without_email').
 *     @type int    $unverified_hint Optional. Order ID whose billing email did
 *                                   not match, stored as an admin-only hint. Also
 *                                   the order without a billing email whose date
 *                                   matched the one the customer gave.
 * }
 */
function ayudawp_euw_validate_wc_order( $order_ref, $email, $declared_date = '' ) {

	$default = array(
		'valid'    => true,
		'error'    => '',
		'order_id' => 0,
	);

	// Skip validation if WooCommerce is not active.
	if ( ! function_exists( 'wc_get_order' ) ) {
		return $default;
	}

	$order = ayudawp_euw_resolve_wc_order( $order_ref );

	// If WooCommerce is active but we cannot match the order, the request fails
	// validation by default. Two opt-ins relax that: the "Accept unmatched
	// requests" setting registers it anyway, flagged as unverified for manual
	// review, and the legacy filter keeps accepting it as plain valid for sites
	// that genuinely take non-WC purchases (manual invoices, marketplaces).
	if ( ! $order ) {
		if ( ayudawp_euw_accepts_unmatched() ) {
			return array(
				'valid'      => true,
				'error'      => '',
				'order_id'   => 0,
				'unverified' => 'order_not_found',
			);
		}

		if ( apply_filters( 'ayudawp_euw_allow_unverified_order', false, $order_ref, $email ) ) {
			return $default;
		}

		return array(
			'valid'    => false,
			'error'    => 'order',
			'order_id' => 0,
		);
	}

	$order_email = method_exists( $order, 'get_billing_email' ) ? $order->get_billing_email() : '';

	// An order with no billing email (a phone order keyed in by hand) has nothing
	// to check the customer's email against, so it is never linked: typing an
	// order number is no proof of ownership. The request is registered unlinked
	// for manual review, and the order ID travels as an admin-only hint only when
	// the order date the customer typed matches the order's (give or take a day;
	// the date never links, one in thirty orders would pass it by chance).
	// This is the one case that ignores the "Accept unmatched requests" setting:
	// the missing email was left out by the shop, not the customer, and Article
	// 11a asks for the function to be available to every consumer. Returning here
	// also keeps this path clear of the duplicate notice further down, which would
	// reveal whether that order already has an open request.
	if ( '' === trim( (string) $order_email ) ) {
		$result = array(
			'valid'      => true,
			'error'      => '',
			'order_id'   => 0,
			'unverified' => 'order_without_email',
		);

		if ( ayudawp_euw_order_date_matches( $order, $declared_date ) ) {
			$result['unverified_hint'] = $order->get_id();
		}

		return $result;
	}

	// If we have a WC order, verify the email matches. On mismatch, the
	// unmatched-requests setting also applies: the request is registered
	// unlinked (typing an order number is no proof of ownership), with the
	// order ID stored separately as an admin-only hint for the manual check.
	if ( strtolower( trim( $order_email ) ) !== strtolower( trim( $email ) ) ) {
		if ( ayudawp_euw_accepts_unmatched() ) {
			return array(
				'valid'           => true,
				'error'           => '',
				'order_id'        => 0,
				'unverified'      => 'email_mismatch',
				'unverified_hint' => $order->get_id(),
			);
		}

		return array(
			'valid'    => false,
			'error'    => 'order',
			'order_id' => 0,
		);
	}

	// The order status must be one of the configured eligible statuses — the
	// same gate the My Account button and the email notice use. This keeps
	// every entry point consistent: an order that doesn't qualify for the
	// button can't slip a request through the public form either. When the
	// admin has cleared the whitelist entirely we don't gate here (the feature
	// is effectively disabled) rather than block every submission.
	$allowed_statuses = ayudawp_euw_get_allowed_statuses( $order );

	if ( ! empty( $allowed_statuses )
		&& method_exists( $order, 'get_status' )
		&& ! in_array( $order->get_status(), $allowed_statuses, true )
	) {
		return array(
			'valid'    => false,
			'error'    => 'status',
			'order_id' => 0,
		);
	}

	// In strict mode, re-apply the deadline as a hard gate — but only for a
	// brand-new request. A valid order/email pair can reach the form or the email
	// link even when the button is hidden, so a new request past the window (plus
	// grace days) must be rejected. A rejected request being contested is exempt:
	// strict mode blocks opening new processes, not re-engaging one already decided
	// (the My Account "Contest the rejection" button stays visible for it).
	if ( ayudawp_euw_deadline_is_strict() && ! ayudawp_euw_order_has_rejected_request( $order->get_id() ) ) {

		$deadline = ayudawp_euw_get_order_deadline_timestamp( $order );

		if ( $deadline && time() > $deadline ) {
			return array(
				'valid'    => false,
				'error'    => 'expired',
				'order_id' => 0,
			);
		}
	}

	// A request that already withdraws from the whole order is still open, so
	// another one, for all of it or for a part, has nothing to add. Checked last,
	// once the order number and the email are known to belong together, so the
	// message cannot be used to learn whether somebody else's order has a request.
	if ( ayudawp_euw_order_has_open_full_request( $order->get_id() ) ) {
		return array(
			'valid'    => false,
			'error'    => 'duplicate',
			'order_id' => 0,
		);
	}

	// In advisory mode (the default) the 14-day window is not a hard gate. For
	// goods the period runs from physical possession of the order (Art. 9(2)(b)
	// of Directive 2011/83/EU), a date the shop cannot detect automatically, so
	// rejecting on a date we only approximate (order or completion date) risked
	// turning away consumers still within their legal window. Eligibility is
	// governed by the order status above; the approximate deadline is surfaced to
	// the admin as an advisory flag in the notification email so a human can
	// verify the real delivery date and decide. Never auto-rejected here.
	return array(
		'valid'    => true,
		'error'    => '',
		'order_id' => $order->get_id(),
	);
}

/**
 * Whether the order date the customer typed matches the order's, give or take a day.
 *
 * Used only for orders without a billing email, where it decides whether the
 * order is offered to the shop as a hint. It never links a request to an order:
 * a date is guessable, so one in thirty orders would pass by chance.
 *
 * Both sides are calendar dates, not instants. The customer read the date on a
 * receipt printed in the site's time zone (wc_format_datetime()), and
 * WC_DateTime::date() formats the order's timestamp with the site's offset
 * (includes/class-wc-datetime.php:92-94 in WooCommerce 11.2.1), so the two are
 * compared as written. They are rebuilt as midnight in UTC only so that the
 * difference in days is not thrown off by a clock change.
 *
 * @param object $order         WC_Order instance.
 * @param string $declared_date Date typed by the customer (Y-m-d), or empty.
 * @return bool False when either date is missing or the typed one is not a strict Y-m-d.
 */
function ayudawp_euw_order_date_matches( $order, $declared_date ) {

	$declared_date = trim( (string) $declared_date );

	if ( '' === $declared_date || ! method_exists( $order, 'get_date_created' ) ) {
		return false;
	}

	$created = $order->get_date_created();

	if ( ! $created ) {
		return false;
	}

	$utc      = new DateTimeZone( 'UTC' );
	$declared = DateTime::createFromFormat( '!Y-m-d', $declared_date, $utc );

	// createFromFormat() accepts 2026-02-31 and rolls it over, so the round trip
	// is what proves the string was a real date written the strict way.
	if ( ! $declared || $declared->format( 'Y-m-d' ) !== $declared_date ) {
		return false;
	}

	$ordered = DateTime::createFromFormat( '!Y-m-d', $created->date( 'Y-m-d' ), $utc );

	if ( ! $ordered ) {
		return false;
	}

	return $declared->diff( $ordered )->days <= 1;
}

/**
 * Compute the timestamp at which the approximate withdrawal window closes.
 *
 * Reads the deadline basis (order date vs completion date) and the grace days
 * from the plugin settings, then applies the `ayudawp_euw_grace_days` filter
 * for backward compatibility with installs that customised the window before
 * the UI was added.
 *
 * Since 1.8.0 this value no longer gates submissions or the button: it only
 * feeds the advisory "may be past the window" flag in the admin notification
 * email. The real period runs from delivery (Art. 9(2)(b) of Directive
 * 2011/83/EU), which the shop verifies manually.
 *
 * @param object $order WC_Order instance.
 * @return int Unix timestamp, or 0 if no usable date is available.
 */
function ayudawp_euw_get_order_deadline_timestamp( $order ) {

	$info = ayudawp_euw_get_order_deadline_info( $order );

	return $info['deadline'];
}

/**
 * The approximate withdrawal window of an order, with what it was counted from.
 *
 * The same calculation as ayudawp_euw_get_order_deadline_timestamp(), which
 * returns only the deadline. The rest is what the request screen needs to explain
 * the "Check deadline" mark: the date the period was counted from, whether that
 * is the completion date or the order date (and whether the order date stands in
 * for a completion date the order does not have), and the grace days added.
 *
 * @param object $order WC_Order instance.
 * @return array{deadline:int, base:int, basis:string, grace:int} Timestamps in
 *         Unix time; basis is 'completion_date', 'order_date' or
 *         'order_date_fallback'. Deadline and base are 0 without a usable date.
 */
function ayudawp_euw_get_order_deadline_info( $order ) {

	$setting   = get_option( 'ayudawp_euw_deadline_basis', 'order_date' );
	$basis     = 'order_date';
	$base_date = null;

	if ( 'completion_date' === $setting && method_exists( $order, 'get_date_completed' ) ) {
		$base_date = $order->get_date_completed();
		$basis     = $base_date ? 'completion_date' : 'order_date_fallback';
	}

	if ( ! $base_date && method_exists( $order, 'get_date_created' ) ) {
		$base_date = $order->get_date_created();
	}

	$option_grace = (int) get_option( 'ayudawp_euw_grace_days', 0 );

	/** This filter is documented in includes/functions-woocommerce.php */
	$grace_days = (int) apply_filters( 'ayudawp_euw_grace_days', $option_grace );

	if ( ! $base_date ) {
		return array(
			'deadline' => 0,
			'base'     => 0,
			'basis'    => $basis,
			'grace'    => $grace_days,
		);
	}

	$base = (int) $base_date->getTimestamp();

	return array(
		'deadline' => $base + ( 14 * DAY_IN_SECONDS ) + ( $grace_days * DAY_IN_SECONDS ),
		'base'     => $base,
		'basis'    => $basis,
		'grace'    => $grace_days,
	);
}

/**
 * Whether the withdrawal deadline is enforced in strict mode.
 *
 * Default ('advisory') keeps the 1.8.0 behaviour: the approximate 14-day window
 * never gates a request, it only flags it for manual review. In 'strict' mode
 * the merchant opts back into hiding the entry points and rejecting requests
 * once the window (plus grace days) has elapsed.
 *
 * @return bool
 */
function ayudawp_euw_deadline_is_strict() {

	return 'strict' === get_option( 'ayudawp_euw_deadline_mode', 'advisory' );
}

/**
 * Return the order statuses for which the withdrawal button/notice is offered.
 *
 * Statuses are stored and returned without the `wc-` prefix to align with
 * `WC_Order::get_status()`. Defaults to processing and completed.
 *
 * @param object|null $order Optional WC_Order, passed to the filter.
 * @return array<int, string>
 */
function ayudawp_euw_get_allowed_statuses( $order = null ) {

	$stored = get_option( 'ayudawp_euw_allowed_statuses', array( 'processing', 'completed' ) );

	if ( ! is_array( $stored ) ) {
		$stored = array( 'processing', 'completed' );
	}

	$statuses = array_values( array_filter( array_map( 'sanitize_key', $stored ) ) );

	/**
	 * Filter the order statuses considered eligible for the withdrawal flow.
	 *
	 * Use this filter to force a specific list programmatically, regardless of
	 * the option saved in settings.
	 *
	 * @param array<int, string> $statuses Status keys without the `wc-` prefix.
	 * @param object|null        $order    Current WC_Order, when available.
	 */
	return (array) apply_filters( 'ayudawp_euw_allowed_statuses', $statuses, $order );
}

/**
 * Decide whether the withdrawal button/notice should be shown for an order.
 *
 * Reused by the My Account action and the email notice injector: the order must
 * be present and its status must be in the configured whitelist. Two more checks
 * apply to a brand-new request, unless $check_deadline is false: in strict mode
 * the approximate deadline, and the order not holding only excluded products.
 *
 * @param object $order          WC_Order instance.
 * @param bool   $check_deadline Whether to apply the checks reserved for a
 *                               brand-new request: the strict-mode deadline and
 *                               the order holding only excluded products. Pass
 *                               false to gate on order status only, for the
 *                               "Contest the rejection" path on an already open
 *                               request, which neither of them may hide.
 * @return bool
 */
function ayudawp_euw_should_show_withdrawal( $order, $check_deadline = true ) {

	if ( ! $order || ! method_exists( $order, 'get_status' ) ) {
		return false;
	}

	$allowed = ayudawp_euw_get_allowed_statuses( $order );

	if ( empty( $allowed ) || ! in_array( $order->get_status(), $allowed, true ) ) {
		return false;
	}

	// In strict mode the merchant opts back into hiding the entry points once the
	// approximate 14-day window (plus grace days) has elapsed. Advisory mode (the
	// default) never gates here: the window only approximates the legal period
	// (which runs from delivery), so it is surfaced to the admin as a flag
	// instead of hiding the button from a consumer who may still be within it.
	if ( $check_deadline && ayudawp_euw_deadline_is_strict() ) {

		$deadline = ayudawp_euw_get_order_deadline_timestamp( $order );

		if ( $deadline && time() > $deadline ) {
			return false;
		}
	}

	$show = true;

	// An order that only holds excluded products has nothing to offer, and telling
	// that customer "you have 14 days" contradicts the product page and the
	// checkout. Like the deadline, this only applies when offering a brand-new
	// request ($check_deadline true), so "Contest the rejection" on a request that
	// already exists is never hidden. The public form is untouched: it keeps
	// accepting such requests and flagging them for review.
	if ( $check_deadline
		&& ayudawp_euw_exclusions_apply_to_orders()
		&& ayudawp_euw_order_is_fully_excluded( $order )
	) {
		$show = false;
	}

	/**
	 * Filter whether the withdrawal button and notice are offered for an order.
	 *
	 * Runs once the order has passed the status and deadline checks above, on every
	 * entry point the customer sees: the button in My Account and the notice in the
	 * WooCommerce emails. Return false to keep them off an order, for example a
	 * course that starts once the withdrawal period is over.
	 *
	 * $show arrives false for an order that only holds products excluded from the
	 * right of withdrawal, while the "Orders with excluded products" setting is on
	 * and the question is about a brand-new request ($check_deadline true).
	 * Returning true brings the offer back for that order, for example when the
	 * shop grants the withdrawal on some of its excluded products. Nothing else
	 * can be added this way: an order in a status the shop left out, or past the
	 * deadline in strict mode, still never reaches the filter, because the form
	 * would turn that request down anyway. A callback with nothing to say must
	 * return $show, not true, or it brings the offer back on every excluded order.
	 *
	 * With $check_deadline false the question comes from an order that already has
	 * a request, and returning false there also hides "Contest the rejection" from
	 * My Account. Leave that case alone unless that is what you mean.
	 *
	 * @param bool   $show           Whether the order qualifies. False for an order
	 *                               that only holds excluded products, when
	 *                               $check_deadline is true and the setting is on.
	 * @param object $order          WC_Order instance.
	 * @param bool   $check_deadline Whether the checks reserved for a brand-new
	 *                               request were applied (the strict-mode deadline
	 *                               and the order holding only excluded products).
	 */
	return (bool) apply_filters( 'ayudawp_euw_show_withdrawal', $show, $order, $check_deadline );
}

/**
 * Whether an order's most recent withdrawal request was rejected.
 *
 * A rejected request is the one case where the customer may legitimately
 * re-engage the process, to contest the rejection. Strict mode must not hide the
 * My Account button nor block the contesting submission for it: strict mode
 * blocks opening NEW requests, not handling one that is already open.
 *
 * @param int $wc_order_id WC order ID.
 * @return bool
 */
function ayudawp_euw_order_has_rejected_request( $wc_order_id ) {

	$existing = ayudawp_euw_get_request_for_order( $wc_order_id );

	if ( ! $existing ) {
		return false;
	}

	$status = get_post_meta( $existing, '_ayudawp_euw_status', true );

	return 'rejected' === ( $status ? $status : 'pending' );
}

/**
 * Whether a request that withdraws from the whole order is still open.
 *
 * Open means pending or accepted: once such a request exists, sending the form
 * again for the same order only registers a duplicate and mails everyone twice.
 *
 * Deliberately narrow, because a form that refuses to go on is the one thing a
 * withdrawal function must not become:
 *   - Partial requests never count. A customer may withdraw from some products
 *     today and from others later, and the public form is the only way to do
 *     it, since the My Account button hides as soon as a request exists.
 *   - Rejected ones do not count: submitting again is how a rejection is
 *     contested.
 *   - Unverified ones cannot count, as they are never linked to an order.
 *
 * @param int $wc_order_id WC order ID.
 * @return bool
 */
function ayudawp_euw_order_has_open_full_request( $wc_order_id ) {

	$wc_order_id = absint( $wc_order_id );

	if ( ! $wc_order_id ) {
		return false;
	}

	$query = new WP_Query(
		array(
			'post_type'              => 'ayudawp_withdrawal',
			'post_status'            => 'any',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Single-row lookup that only runs while a submission of the public form is being validated, never on a page view, on meta keys indexed by WordPress (`wp_postmeta.meta_key`).
			'meta_query'             => array(
				array(
					'key'   => '_ayudawp_euw_wc_order_id',
					'value' => $wc_order_id,
				),
				array(
					'key'   => '_ayudawp_euw_scope',
					'value' => 'full',
				),
				array(
					'key'     => '_ayudawp_euw_status',
					'value'   => array( 'pending', 'accepted' ),
					'compare' => 'IN',
				),
			),
		)
	);

	return ! empty( $query->posts );
}

/**
 * Add a private note to the WooCommerce order linking to the withdrawal log.
 *
 * @param int    $wc_order_id WC order ID.
 * @param int    $cpt_id      Withdrawal CPT ID.
 * @param string $scope       Withdrawal scope.
 * @param string $details     Customer-provided details.
 */
function ayudawp_euw_add_wc_order_note( $wc_order_id, $cpt_id, $scope, $details ) {

	if ( ! function_exists( 'wc_get_order' ) ) {
		return;
	}

	$order = wc_get_order( $wc_order_id );

	if ( ! $order ) {
		return;
	}

	$scope_label = ( 'partial' === $scope )
		? __( 'partial', 'eu-withdrawal-compliance' )
		: __( 'full', 'eu-withdrawal-compliance' );

	// WooCommerce prints order notes through wp_kses_post(), which turns a
	// "< div ...>" left by sanitize_textarea_field() into a real element on the
	// order screen. The customer's text goes in escaped, so it reads as typed.
	$note = sprintf(
		/* translators: 1: scope label, 2: details, 3: log ID. */
		__( 'EU withdrawal request received (%1$s). Details: %2$s. Log ID: #%3$d', 'eu-withdrawal-compliance' ),
		$scope_label,
		( ! empty( $details ) ? esc_html( $details ) : '—' ),
		$cpt_id
	);

	// add_order_note() hands the text to wp_insert_comment() as it is, and that
	// function runs wp_unslash() on it (wp-includes/comment.php:2159 in 7.1.5;
	// WooCommerce 11.3.1, class-wc-order.php:2082-2114, does not slash first), so a
	// backslash in the customer's text was lost. If WooCommerce ever slashes inside
	// add_order_note(), this wp_slash() has to go or the backslashes double.
	$order->add_order_note( wp_slash( $note ), 0, false );
	$order->update_meta_data( '_ayudawp_euw_request_id', $cpt_id );
	$order->save();
}

/**
 * Add a private note to the WC order when a withdrawal status changes.
 *
 * @param int    $wc_order_id WC order ID.
 * @param int    $cpt_id      Withdrawal CPT ID.
 * @param string $status      New status.
 * @param string $comment     Optional admin comment.
 */
function ayudawp_euw_add_status_order_note( $wc_order_id, $cpt_id, $status, $comment = '' ) {

	if ( ! function_exists( 'wc_get_order' ) ) {
		return;
	}

	$order = wc_get_order( $wc_order_id );

	if ( ! $order ) {
		return;
	}

	$labels = array(
		'pending'   => __( 'pending', 'eu-withdrawal-compliance' ),
		'accepted'  => __( 'accepted', 'eu-withdrawal-compliance' ),
		'rejected'  => __( 'rejected', 'eu-withdrawal-compliance' ),
		'completed' => __( 'completed', 'eu-withdrawal-compliance' ),
	);

	$label = isset( $labels[ $status ] ) ? $labels[ $status ] : $status;

	$note = sprintf(
		/* translators: 1: status label, 2: log ID. */
		__( 'EU withdrawal request %1$s. Log ID: #%2$d', 'eu-withdrawal-compliance' ),
		$label,
		$cpt_id
	);

	// Escaped for the same reason as the details in ayudawp_euw_add_wc_order_note():
	// the comment is plain text, and whoever holds the request capabilities may
	// not be allowed to post HTML.
	if ( '' !== $comment ) {
		$note .= "\n" . sprintf(
			/* translators: %s: admin comment. */
			__( 'Comment: %s', 'eu-withdrawal-compliance' ),
			esc_html( $comment )
		);
	}

	// Slashed for the same reason as the "request received" note above.
	$order->add_order_note( wp_slash( $note ), 0, false );
}

/**
 * Register the My Account endpoint for WooCommerce.
 */
function ayudawp_euw_register_wc_endpoint() {

	add_rewrite_endpoint( 'withdrawal', EP_ROOT | EP_PAGES );
}
add_action( 'init', 'ayudawp_euw_register_wc_endpoint' );

/**
 * Slug of the My Account endpoint: `withdrawal` unless a developer changes it.
 *
 * Only the slug in the address changes. The key stays `withdrawal` in the code
 * (the menu item, the `woocommerce_account_withdrawal_endpoint` action and
 * every URL built with wc_get_account_endpoint_url( 'withdrawal' )), and
 * WooCommerce maps the new slug to that key through its own query vars, so the
 * links follow it without being touched.
 *
 * @return string
 */
function ayudawp_euw_account_endpoint_slug() {

	/**
	 * Filters the slug of the "Right of withdrawal" endpoint in My Account.
	 *
	 * For a shop that wants it in its own language, such as
	 * `/mon-compte/retractation/`. Save Settings > Permalinks once after
	 * changing it. The `withdrawal` address keeps working as an alias.
	 *
	 * @param string $slug Endpoint slug. Default 'withdrawal'.
	 */
	$slug = apply_filters( 'ayudawp_euw_account_endpoint', 'withdrawal' );
	$slug = is_string( $slug ) ? sanitize_title( $slug ) : '';

	return '' !== $slug ? $slug : 'withdrawal';
}

/**
 * Hand a custom endpoint slug to WooCommerce's My Account query vars.
 *
 * WooCommerce reads this filter each time it needs the query vars, so a
 * `ayudawp_euw_account_endpoint` callback added by a theme arrives in time. A
 * site that does not use that filter is left exactly as it was: the endpoint
 * stays registered by ayudawp_euw_register_wc_endpoint() alone.
 *
 * @param array $vars WooCommerce query vars, key => slug.
 * @return array
 */
function ayudawp_euw_account_endpoint_query_var( $vars ) {

	$slug = ayudawp_euw_account_endpoint_slug();

	if ( 'withdrawal' !== $slug && is_array( $vars ) ) {
		$vars['withdrawal'] = $slug;
	}

	return $vars;
}
add_filter( 'woocommerce_get_query_vars', 'ayudawp_euw_account_endpoint_query_var' );

/**
 * Add the endpoint to WooCommerce's My Account query vars.
 *
 * @param array $vars Query vars.
 * @return array
 */
function ayudawp_euw_add_query_var( $vars ) {

	$vars[] = 'withdrawal';
	return $vars;
}
add_filter( 'query_vars', 'ayudawp_euw_add_query_var', 0 );

/**
 * Add the menu item to WooCommerce My Account navigation.
 *
 * @param array $items Navigation items.
 * @return array
 */
function ayudawp_euw_add_account_menu_item( $items ) {

	if ( ! function_exists( 'wc_get_endpoint_url' ) ) {
		return $items;
	}

	// Insert the new item before the logout link.
	$logout = isset( $items['customer-logout'] ) ? array( 'customer-logout' => $items['customer-logout'] ) : array();

	if ( $logout ) {
		unset( $items['customer-logout'] );
	}

	$items['withdrawal'] = __( 'Right of withdrawal', 'eu-withdrawal-compliance' );

	return array_merge( $items, $logout );
}
add_filter( 'woocommerce_account_menu_items', 'ayudawp_euw_add_account_menu_item' );

/**
 * Render the form inside the My Account endpoint.
 *
 * Two entry points land here:
 *   - The per-order "Withdraw from contract" button, which carries a per-order
 *     nonce (validated by ayudawp_euw_get_prefill_order_id). Only then do we
 *     pull the real billing details from the order and lock them, so what the
 *     customer submits always matches the order on file.
 *   - A direct visit to the "Right of withdrawal" My Account menu item, which
 *     has no nonce: we render a blank form with just the account email and
 *     never expose order details to a plain endpoint visit.
 *
 * ayudawp_euw_render_form() echoes the markup directly with per-token
 * esc_attr / esc_html / esc_url; no late wrapping is needed here.
 */
function ayudawp_euw_account_endpoint_content() {

	// The review screen of step 2 is the dedicated confirmation function of
	// Article 11a(3) and stays free of anything else, so the list is skipped
	// while it is on screen.
	$confirming = ( '' !== ayudawp_euw_get_confirm_token() );
	$show_list  = ( ! $confirming && ayudawp_euw_show_account_status() );

	$prefill_ref = ayudawp_euw_get_prefill_order_id();
	$atts        = ( '' !== $prefill_ref ) ? ayudawp_euw_get_order_prefill( $prefill_ref ) : array();

	// What the signed link adds to the order: the rejected request being
	// contested, or the partial scope of "Withdraw from other products". Only on
	// the customer's own order, the one the pre-fill locks.
	if ( ! empty( $atts['lock'] ) ) {
		$atts = array_merge( $atts, ayudawp_euw_get_prefill_extras( $prefill_ref ) );
	}

	if ( empty( $atts ) ) {
		$user = wp_get_current_user();
		$atts = array(
			'email' => ( $user && ! empty( $user->user_email ) ) ? $user->user_email : '',
		);
	}

	// Someone who arrives from an order came to send a request for it: the form
	// goes first and the list follows, with no heading to tell them apart.
	if ( ! empty( $atts['lock'] ) ) {

		ayudawp_euw_render_form( $atts );

		if ( $show_list ) {
			ayudawp_euw_render_account_requests();
		}

		return;
	}

	$listed = $show_list ? ayudawp_euw_render_account_requests() : false;

	// The heading only earns its place once something precedes the form. With
	// no requests yet the endpoint is what it has always been, a form.
	if ( $listed ) {
		printf(
			'<h2 class="ayudawp-euw-account-heading">%s</h2>',
			esc_html__( 'Submit a new request', 'eu-withdrawal-compliance' )
		);
	}

	ayudawp_euw_render_form( $atts );
}
add_action( 'woocommerce_account_withdrawal_endpoint', 'ayudawp_euw_account_endpoint_content' );

/**
 * IDs of the withdrawal requests that belong to a customer.
 *
 * Two criteria, both of them proof of ownership. Requests sent while logged in
 * carry the author's user ID, which covers the ones sent from the public form
 * and the unverified ones, never linked to an order and otherwise invisible to
 * the person who sent them. The order link covers the rest, including requests
 * sent with an address other than the account's, common when the billing email
 * of the order is not the one used to register.
 *
 * Matching by the address of the account, which is what the GDPR exporter does,
 * is deliberately NOT one of them: that exporter runs on an address the owner
 * has confirmed through the WordPress data-request flow, while WooCommerce lets
 * a customer change the address of their own account without confirming it. A
 * self-service list keyed on it would hand anyone the requests sent as a guest
 * from any address that has no account on the shop. Guest requests therefore
 * stay out of the account until there is a way to claim them, and their trace
 * remains the acknowledgement email.
 *
 * @param int $user_id Optional user ID. Defaults to the current user.
 * @param int $limit   Maximum number of requests to return.
 * @return array<int, int> Request IDs, newest first.
 */
function ayudawp_euw_get_customer_requests( $user_id = 0, $limit = 20 ) {

	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();

	if ( ! $user_id ) {
		return array();
	}

	$criteria = array(
		'relation' => 'OR',
		array(
			'key'   => '_ayudawp_euw_user_id',
			'value' => $user_id,
		),
	);

	$order_ids = ayudawp_euw_get_customer_order_ids( $user_id );

	if ( ! empty( $order_ids ) ) {
		$criteria[] = array(
			'key'     => '_ayudawp_euw_wc_order_id',
			'value'   => $order_ids,
			'compare' => 'IN',
		);
	}

	$query = new WP_Query(
		array(
			'post_type'              => 'ayudawp_withdrawal',
			'post_status'            => 'any',
			'posts_per_page'         => absint( $limit ),
			// Newest first, and by ID when two share the same second: the list
			// reads the first request of an order as its latest one.
			'orderby'                => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One bounded query, on a screen a customer opens to read their own requests, over meta keys indexed by WordPress. The alternative would be a custom table.
			'meta_query'             => $criteria,
		)
	);

	return array_map( 'absint', $query->posts );
}

/**
 * Order IDs of a customer, capped so the lookup above stays bounded.
 *
 * The cap is not a coverage problem in practice: a request sent with the same
 * address as the account is matched by email regardless of how old its order is.
 *
 * @param int $user_id User ID.
 * @return array<int, int>
 */
function ayudawp_euw_get_customer_order_ids( $user_id ) {

	if ( ! function_exists( 'wc_get_orders' ) ) {
		return array();
	}

	$orders = wc_get_orders(
		array(
			'customer_id' => absint( $user_id ),
			'limit'       => 100,
			'orderby'     => 'date',
			'order'       => 'DESC',
			'return'      => 'ids',
		)
	);

	return is_array( $orders ) ? array_map( 'absint', $orders ) : array();
}

/**
 * Text that says when a request was decided, one per status.
 *
 * A single "Resolved on %s." read the same for an accepted request and for one
 * that was not accepted, and the customer had to look at the status to tell.
 *
 * @param string $status Request status.
 * @return string Translated text with a %s for the date. Not escaped.
 */
function ayudawp_euw_customer_resolved_on_text( $status ) {

	switch ( $status ) {
		case 'accepted':
			/* translators: %s: date the request was accepted. */
			return __( 'Accepted on %s.', 'eu-withdrawal-compliance' );

		case 'rejected':
			/* translators: %s: date the request was not accepted. */
			return __( 'Not accepted on %s.', 'eu-withdrawal-compliance' );

		case 'completed':
			/* translators: %s: date the request was processed. */
			return __( 'Processed on %s.', 'eu-withdrawal-compliance' );
	}

	/* translators: %s: date the request was resolved. */
	return __( 'Resolved on %s.', 'eu-withdrawal-compliance' );
}

/**
 * Plain text, already escaped, with its paragraphs and line breaks kept.
 *
 * wpautop() would add <p>, and a <p> inside the <span> of a table cell is not
 * valid HTML, so the browser closes the cell's spans early and themes lay it out
 * as they like. Each paragraph goes in a span shown as a block instead, and a
 * single line break stays a <br>.
 *
 * @param string $escaped Text already passed through esc_html().
 * @return string HTML with only span and br tags.
 */
function ayudawp_euw_text_paragraphs_inline( $escaped ) {

	$text       = str_replace( array( "\r\n", "\r" ), "\n", trim( (string) $escaped ) );
	$paragraphs = preg_split( '/\n\s*\n/', $text );
	$out        = '';

	foreach ( (array) $paragraphs as $paragraph ) {
		$paragraph = trim( $paragraph );

		if ( '' === $paragraph ) {
			continue;
		}

		$out .= '<span class="ayudawp-euw-paragraph">' . nl2br( $paragraph, false ) . '</span>';
	}

	return $out;
}

/**
 * The button a row of the customer's request list offers, if any.
 *
 * - A request that was not accepted can be contested. If the order already has a
 *   newer request, the button takes the customer to that row instead of opening
 *   the form for a second time.
 * - The latest request of an order, accepted or processed, that covered only some
 *   products offers to withdraw from the rest, while the order still allows a new
 *   request (its status, the strict deadline, products not all excluded).
 *
 * @param int    $request_id Request ID.
 * @param string $status     Request status.
 * @param int    $order_id   Linked WooCommerce order ID, or 0.
 * @param string $order_ref  Order number as the request stores it.
 * @param bool   $is_partial Whether the request covered only some products.
 * @param int    $latest_id  Latest request of the same order in this list.
 * @return array{url: string, label: string}|array Empty for no button.
 */
function ayudawp_euw_account_request_action( $request_id, $status, $order_id, $order_ref, $is_partial, $latest_id ) {

	if ( ! $order_id ) {
		return array();
	}

	if ( 'rejected' === $status ) {

		if ( $latest_id && $latest_id !== $request_id ) {
			return array(
				'url'   => '#ayudawp-euw-request-' . absint( $latest_id ),
				'label' => __( 'Contest the rejection', 'eu-withdrawal-compliance' ),
			);
		}

		$url = ayudawp_euw_get_prefill_endpoint_url( $order_ref, array( 'contest' => $request_id ) );

		return ( '' !== $url )
			? array(
				'url'   => $url,
				'label' => __( 'Contest the rejection', 'eu-withdrawal-compliance' ),
			)
			: array();
	}

	if ( ! $is_partial || $latest_id !== $request_id || ! in_array( $status, array( 'accepted', 'completed' ), true ) ) {
		return array();
	}

	$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;

	if ( ! $order || absint( $order->get_customer_id() ) !== get_current_user_id() || ! ayudawp_euw_should_show_withdrawal( $order ) ) {
		return array();
	}

	$url = ayudawp_euw_get_prefill_endpoint_url( $order_ref, array( 'scope' => 'partial' ) );

	return ( '' !== $url )
		? array(
			'url'   => $url,
			'label' => __( 'Withdraw from other products in this order', 'eu-withdrawal-compliance' ),
		)
		: array();
}

/**
 * Render the customer's own withdrawal requests above the form.
 *
 * Echoes nothing when the customer has no requests: an empty table pushing the
 * form down is worse than the form on its own.
 *
 * @return bool Whether anything was rendered.
 */
function ayudawp_euw_render_account_requests() {

	$requests = ayudawp_euw_get_customer_requests();

	if ( empty( $requests ) ) {
		return false;
	}

	$date_format = get_option( 'date_format' );

	// The list comes newest first, so the first request seen for an order is the
	// latest one. A rejection that already has a newer request waiting for an
	// answer points there instead of opening the form again, and only the latest
	// request of an order offers to withdraw from the rest of it.
	$latest_for_order = array();

	foreach ( $requests as $listed_id ) {
		$listed_order = absint( get_post_meta( $listed_id, '_ayudawp_euw_wc_order_id', true ) );

		if ( $listed_order && ! isset( $latest_for_order[ $listed_order ] ) ) {
			$latest_for_order[ $listed_order ] = $listed_id;
		}
	}
	?>
	<section class="ayudawp-euw-requests" id="ayudawp-euw-requests">

		<h2 class="ayudawp-euw-account-heading"><?php esc_html_e( 'Your withdrawal requests', 'eu-withdrawal-compliance' ); ?></h2>

		<table class="ayudawp-euw-requests-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Submitted', 'eu-withdrawal-compliance' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Order', 'eu-withdrawal-compliance' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Scope', 'eu-withdrawal-compliance' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'eu-withdrawal-compliance' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $requests as $request_id ) : ?>
					<?php
					$status = get_post_meta( $request_id, '_ayudawp_euw_status', true );
					$status = $status ? $status : 'pending';

					$submitted = get_post_meta( $request_id, '_ayudawp_euw_submitted_at', true );
					$submitted = $submitted ? strtotime( $submitted . ' UTC' ) : get_post_time( 'U', true, $request_id );

					$resolved = get_post_meta( $request_id, '_ayudawp_euw_status_changed_at', true );
					$resolved = $resolved ? strtotime( $resolved . ' UTC' ) : 0;

					$order_ref = (string) get_post_meta( $request_id, '_ayudawp_euw_order', true );
					$order_id  = absint( get_post_meta( $request_id, '_ayudawp_euw_wc_order_id', true ) );
					$comment   = (string) get_post_meta( $request_id, '_ayudawp_euw_status_comment', true );
					$hash      = (string) get_post_meta( $request_id, '_ayudawp_euw_receipt_hash', true );

					$is_partial  = ( 'partial' === get_post_meta( $request_id, '_ayudawp_euw_scope', true ) );
					$scope_label = $is_partial
						? __( 'Specific products', 'eu-withdrawal-compliance' )
						: __( 'Full order', 'eu-withdrawal-compliance' );

					// The order page of My Account is WooCommerce's, and it only opens
					// for the account that owns the order. A request can be listed here
					// because it was sent from this account for an order of another one
					// (an address typed by hand, a guest order claimed later), and that
					// link led to an error page.
					$can_view_order = $order_id && current_user_can( 'view_order', $order_id );

					$latest_id = ( $order_id && isset( $latest_for_order[ $order_id ] ) ) ? $latest_for_order[ $order_id ] : $request_id;
					?>
					<tr id="<?php echo esc_attr( 'ayudawp-euw-request-' . $request_id ); ?>">
						<td data-title="<?php esc_attr_e( 'Submitted', 'eu-withdrawal-compliance' ); ?>">
							<?php echo esc_html( $submitted ? wp_date( $date_format, $submitted ) : '—' ); ?>
						</td>
						<td data-title="<?php esc_attr_e( 'Order', 'eu-withdrawal-compliance' ); ?>">
							<?php if ( $can_view_order && function_exists( 'wc_get_endpoint_url' ) && function_exists( 'wc_get_page_permalink' ) ) : ?>
								<a href="<?php echo esc_url( wc_get_endpoint_url( 'view-order', $order_id, wc_get_page_permalink( 'myaccount' ) ) ); ?>">
									<?php echo esc_html( ayudawp_euw_inert_brackets( $order_ref ) ); ?>
								</a>
							<?php else : ?>
								<?php echo esc_html( '' !== $order_ref ? ayudawp_euw_inert_brackets( $order_ref ) : '—' ); ?>
							<?php endif; ?>
						</td>
						<td data-title="<?php esc_attr_e( 'Scope', 'eu-withdrawal-compliance' ); ?>">
							<?php echo esc_html( $scope_label ); ?>
						</td>
						<td data-title="<?php esc_attr_e( 'Status', 'eu-withdrawal-compliance' ); ?>">

							<span class="ayudawp-euw-request-status ayudawp-euw-request-status--<?php echo esc_attr( sanitize_html_class( $status ) ); ?>">
								<?php echo esc_html( ayudawp_euw_customer_status_label( $status ) ); ?>
							</span>

							<span class="ayudawp-euw-request-detail">
								<?php if ( 'pending' === $status ) : ?>
									<?php esc_html_e( 'Awaiting review against the legal deadlines and conditions.', 'eu-withdrawal-compliance' ); ?>
								<?php elseif ( $resolved ) : ?>
									<?php
									printf(
										esc_html( ayudawp_euw_customer_resolved_on_text( $status ) ),
										esc_html( wp_date( $date_format, $resolved ) )
									);
									?>
								<?php endif; ?>

								<?php if ( '' !== $comment ) : ?>
									<span class="ayudawp-euw-request-note">
										<span class="ayudawp-euw-request-note-label"><?php esc_html_e( 'Note from the shop', 'eu-withdrawal-compliance' ); ?></span>
										<?php
										// Written by whoever manages requests, who may lack unfiltered_html
										// (or be the admin of one site of a network), and this screen can be
										// rendered by a page builder that runs shortcodes once more. Escaped
										// as text; only the paragraphs and line breaks the shop typed are
										// added back, as spans, because this sits inside a table cell that
										// themes style as inline text.
										echo wp_kses(
											ayudawp_euw_text_paragraphs_inline( esc_html( ayudawp_euw_inert_brackets( $comment ) ) ),
											array(
												'span' => array( 'class' => true ),
												'br'   => array(),
											)
										);
										?>
									</span>
								<?php endif; ?>

								<?php if ( '' !== $hash ) : ?>
									<span class="ayudawp-euw-request-hash">
										<?php
										printf(
											/* translators: %s: SHA-256 acknowledgement code. */
											esc_html__( 'Receipt code: %s', 'eu-withdrawal-compliance' ),
											esc_html( $hash )
										);
										?>
									</span>
								<?php endif; ?>
							</span>

							<?php
							$row_action = ayudawp_euw_account_request_action( $request_id, $status, $order_id, $order_ref, $is_partial, $latest_id );

							if ( ! empty( $row_action ) ) :
								?>
								<a class="ayudawp-euw-button ayudawp-euw-button--secondary" href="<?php echo esc_url( $row_action['url'] ); ?>">
									<?php echo esc_html( $row_action['label'] ); ?>
								</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</section>
	<?php

	return true;
}

/**
 * URL where a customer can follow their requests, for the plugin's emails.
 *
 * Empty unless the address belongs to an account, WooCommerce provides the My
 * Account screen and the request itself will actually be listed there. Pointing
 * someone at a screen that turns out to be empty is worse than not mentioning
 * it: a request sent as a guest is not attributed to any account, even when the
 * address happens to have one.
 *
 * @param string $email      Customer email address.
 * @param int    $request_id Optional request this email is about.
 * @return string
 */
function ayudawp_euw_get_customer_requests_url( $email, $request_id = 0 ) {

	$url = ayudawp_euw_get_requests_list_url();

	if ( '' === $url || ! ayudawp_euw_show_account_status() || ! is_email( $email ) ) {
		return '';
	}

	$user = get_user_by( 'email', $email );

	if ( ! $user ) {
		return '';
	}

	if ( $request_id && ! ayudawp_euw_request_belongs_to_user( $request_id, $user->ID ) ) {
		return '';
	}

	return $url;
}

/**
 * Whether a request is attributed to a user, by the same rules as the account list.
 *
 * @param int $request_id Request ID.
 * @param int $user_id    User ID.
 * @return bool
 */
function ayudawp_euw_request_belongs_to_user( $request_id, $user_id ) {

	$request_id = absint( $request_id );
	$user_id    = absint( $user_id );

	if ( ! $request_id || ! $user_id ) {
		return false;
	}

	if ( absint( get_post_meta( $request_id, '_ayudawp_euw_user_id', true ) ) === $user_id ) {
		return true;
	}

	$order_id = absint( get_post_meta( $request_id, '_ayudawp_euw_wc_order_id', true ) );

	if ( ! $order_id || ! function_exists( 'wc_get_order' ) ) {
		return false;
	}

	$order = wc_get_order( $order_id );

	return ( $order && method_exists( $order, 'get_customer_id' ) && absint( $order->get_customer_id() ) === $user_id );
}

/**
 * A rejected request of the current customer that a new one may contest.
 *
 * Contesting is offered from My Account, and the ID travels in the address and
 * then in a hidden field, so it is checked every time it is read: the request
 * must exist, be rejected and belong to the account. When the order of the new
 * request is known, it must be the same one.
 *
 * @param int $request_id  Request ID.
 * @param int $wc_order_id Optional. WooCommerce order the new request is for.
 * @return array Empty when it cannot be contested; otherwise 'id', 'order' (as
 *               the request stores it), 'sent' and 'rejected' (dates in the
 *               site's format), 'scope' and 'wc_order_id'.
 */
function ayudawp_euw_get_contestable_request( $request_id, $wc_order_id = 0 ) {

	$request_id = absint( $request_id );
	$user_id    = get_current_user_id();

	if ( ! $request_id || ! $user_id || 'ayudawp_withdrawal' !== get_post_type( $request_id ) ) {
		return array();
	}

	if ( 'rejected' !== get_post_meta( $request_id, '_ayudawp_euw_status', true ) ) {
		return array();
	}

	if ( ! ayudawp_euw_request_belongs_to_user( $request_id, $user_id ) ) {
		return array();
	}

	$linked_order = absint( get_post_meta( $request_id, '_ayudawp_euw_wc_order_id', true ) );

	if ( ! $linked_order || ( $wc_order_id && absint( $wc_order_id ) !== $linked_order ) ) {
		return array();
	}

	$date_format = get_option( 'date_format' );
	$sent        = (string) get_post_meta( $request_id, '_ayudawp_euw_submitted_at', true );
	$sent        = '' !== $sent ? strtotime( $sent . ' UTC' ) : get_post_time( 'U', true, $request_id );
	$rejected    = (string) get_post_meta( $request_id, '_ayudawp_euw_status_changed_at', true );
	$rejected    = '' !== $rejected ? strtotime( $rejected . ' UTC' ) : 0;

	return array(
		'id'          => $request_id,
		'order'       => (string) get_post_meta( $request_id, '_ayudawp_euw_order', true ),
		'sent'        => $sent ? wp_date( $date_format, $sent ) : '—',
		'rejected'    => $rejected ? wp_date( $date_format, $rejected ) : '—',
		'scope'       => ( 'partial' === get_post_meta( $request_id, '_ayudawp_euw_scope', true ) ) ? 'partial' : 'full',
		'wc_order_id' => $linked_order,
	);
}

/**
 * Build the locked pre-fill set from a verified order reference in My Account.
 *
 * Called only after ayudawp_euw_get_prefill_order_id() has validated the
 * per-order nonce, so we know the visit came from the plugin's own "Withdraw
 * from contract" button. The order must belong to the logged-in customer; a
 * customer must never see another customer's billing data. When the order can
 * be resolved and is owned, name, billing email and order date are taken from
 * it and locked; otherwise only the order reference is pre-filled.
 *
 * @param string $order_ref Verified order reference.
 * @return array Prefill atts for ayudawp_euw_render_form().
 */
function ayudawp_euw_get_order_prefill( $order_ref ) {

	// Without WooCommerce we can't resolve the order; pre-fill just the
	// reference so the customer still has the number filled in.
	if ( ! function_exists( 'wc_get_order' ) ) {
		return array( 'order_id' => $order_ref );
	}

	$order = ayudawp_euw_resolve_wc_order( $order_ref );

	if ( ! $order || ! method_exists( $order, 'get_customer_id' ) ) {
		return array( 'order_id' => $order_ref );
	}

	// Defence in depth: the button only renders on the customer's own orders,
	// but never pre-fill another account's details even if the link is shared.
	if ( (int) $order->get_customer_id() !== get_current_user_id() ) {
		return array( 'order_id' => $order_ref );
	}

	$name = method_exists( $order, 'get_formatted_billing_full_name' )
		? trim( $order->get_formatted_billing_full_name() )
		: '';

	$date = ( method_exists( $order, 'get_date_created' ) && $order->get_date_created() )
		? $order->get_date_created()->date( 'Y-m-d' )
		: '';

	return array(
		'order_id' => $order_ref,
		'email'    => method_exists( $order, 'get_billing_email' ) ? $order->get_billing_email() : '',
		'name'     => $name,
		'date'     => $date,
		'lock'     => true,
	);
}

/**
 * What the withdrawal button has to offer for an order.
 *
 * The decision behind the button of the order actions, kept apart from its
 * markup so that the fallback for visitors without a session asks the very same
 * question and cannot answer differently.
 *
 * @param object      $order           WC_Order instance.
 * @param string|null $existing_status Status of the request already linked to the
 *                                     order, or an empty string when there is
 *                                     none. Null makes this look it up.
 * @return string Empty for nothing, 'new' for a brand-new request, 'contest' for
 *                contesting the rejection of the one that exists.
 */
function ayudawp_euw_get_order_offer( $order, $existing_status = null ) {

	if ( ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
		return '';
	}

	if ( null === $existing_status ) {

		$existing        = ayudawp_euw_get_request_for_order( $order->get_id(), false );
		$existing_status = '';

		if ( $existing ) {
			$existing_status = get_post_meta( $existing, '_ayudawp_euw_status', true );
			$existing_status = $existing_status ? $existing_status : 'pending';
		}
	}

	// Order-status eligibility gates every entry point. The strict-mode deadline
	// and the order holding only excluded products are applied further down, and
	// only to a brand-new request: a rejected one can still be contested past the
	// deadline, since strict mode blocks opening new requests, not re-engaging a
	// process that is already open.
	if ( ! ayudawp_euw_should_show_withdrawal( $order, false ) ) {
		return '';
	}

	if ( '' !== $existing_status ) {

		// A non-rejected request is already open: nothing to offer the customer here.
		// A rejection is the only decision the customer may legitimately contest,
		// and re-submitting the form is their only channel, so we keep the button
		// (relabelled) even past the deadline in strict mode.
		return ( 'rejected' === $existing_status ) ? 'contest' : '';
	}

	// No request yet: a brand-new one is also subject to the strict-mode
	// deadline and to the excluded-products check. Past either, offer nothing.
	return ayudawp_euw_should_show_withdrawal( $order ) ? 'new' : '';
}

/**
 * Add a "Withdraw" action button to each order in My Account orders list.
 *
 * WooCommerce prints these actions on the order-received page and on the
 * order-tracking page too, where the visitor may have no session at all.
 *
 * @param array  $actions Order actions.
 * @param object $order   WC_Order.
 * @return array
 */
function ayudawp_euw_add_order_action( $actions, $order ) {

	if ( ! function_exists( 'wc_get_account_endpoint_url' ) ) {
		return $actions;
	}

	// Reporting a request that exists is not the same as offering a new one, so
	// this runs before the order-status gate of ayudawp_euw_get_order_offer(): an
	// order that has since moved to a status which offers nothing (refunded,
	// cancelled) is exactly when the customer comes looking for what happened to
	// their request. An open request used to leave this slot empty, so the button
	// simply vanished from the row and left no trace anywhere in the account. The
	// lookup skips its fallback query, so rows without a request cost nothing: the
	// mirror it reads has been written on every linked request since 1.4.0.
	$existing        = ayudawp_euw_get_request_for_order( $order->get_id(), false );
	$existing_status = '';

	if ( $existing ) {

		$existing_status = get_post_meta( $existing, '_ayudawp_euw_status', true );
		$existing_status = $existing_status ? $existing_status : 'pending';

		// The chip links to the customer's list in My Account, which a visitor
		// without a session cannot open (order-received page of a guest checkout,
		// order-tracking page), so it is not worth printing for one.
		if ( is_user_logged_in() && ayudawp_euw_show_account_status() ) {
			$actions['ayudawp_euw_status'] = array(
				'url'  => ayudawp_euw_get_requests_list_url(),
				'name' => sprintf(
					/* translators: %s: withdrawal status, e.g. "Submitted". */
					__( 'Withdrawal: %s', 'eu-withdrawal-compliance' ),
					ayudawp_euw_customer_status_label( $existing_status )
				),
			);
		}
	}

	$offer = ayudawp_euw_get_order_offer( $order, $existing_status );

	if ( '' === $offer ) {
		return $actions;
	}

	if ( 'contest' === $offer ) {

		$button_label = __( 'Contest the rejection', 'eu-withdrawal-compliance' );
		/* translators: %s: order number. */
		$aria_template = __( 'Contest the rejection of the withdrawal request for order %s', 'eu-withdrawal-compliance' );

	} else {

		// Short label because this button shares a narrow column with "View" and
		// wrapped badly on several themes. The literal wording the directive
		// suggests stays where it belongs: the footer link and the transactional
		// emails, which are the permanent withdrawal function, plus the aria-label
		// here, so assistive technology still announces the full sentence. This
		// button is only a shortcut that pre-fills the form; nothing is withdrawn
		// until the "Confirm withdrawal" button of Article 11a(3).
		$button_label = __( 'Withdraw from order', 'eu-withdrawal-compliance' );
		/* translators: %s: order number. */
		$aria_template = __( 'Withdraw from contract for order %s', 'eu-withdrawal-compliance' );
	}

	$order_ref = method_exists( $order, 'get_order_number' ) ? $order->get_order_number() : $order->get_id();

	// The My Account form needs a session. On the order-received page of a guest
	// checkout and on the order-tracking page this button used to lead to the
	// login screen, a dead end for someone with no account, so a visitor gets the
	// public form instead: the same link the order emails carry.
	$url = is_user_logged_in()
		? ayudawp_euw_get_prefill_endpoint_url( $order_ref, ( 'contest' === $offer ) ? array( 'contest' => $existing ) : array() )
		: ayudawp_euw_get_public_form_url( $order );

	if ( '' === $url ) {
		return $actions;
	}

	$actions['ayudawp_euw'] = array(
		'url'        => $url,
		'name'       => $button_label,
		// Without this, the WooCommerce template builds the label itself and reads
		// out "Withdraw from order order number 396" (templates/myaccount/orders.php,
		// lines 78-84 in 11.1.0).
		'aria-label' => sprintf( $aria_template, $order_ref ),
	);

	return $actions;
}

/**
 * Build the signed My Account form URL that pre-fills a given order.
 *
 * The nonce is created against the specific order reference and verified by
 * ayudawp_euw_get_prefill_order_id(), so only links the plugin generated itself
 * unlock the locked pre-fill of the customer's own order details.
 *
 * @param string $order_ref Order number as shown to the customer.
 * @param array  $extra     Optional. 'contest' => ID of the rejected request
 *                          being contested; 'scope' => 'partial' to preselect
 *                          withdrawing from some products only.
 * @return string Endpoint URL, or an empty string without WooCommerce.
 */
function ayudawp_euw_get_prefill_endpoint_url( $order_ref, $extra = array() ) {

	if ( ! function_exists( 'wc_get_account_endpoint_url' ) ) {
		return '';
	}

	// add_query_arg() does not encode its values. Left raw, a "&" in the order
	// number split the parameter and the nonce no longer matched it, and a "#"
	// cut the URL short. The nonce is still created on the raw reference: PHP
	// decodes the value before ayudawp_euw_get_prefill_order_id() verifies it.
	$args = array(
		'order_id' => rawurlencode( (string) $order_ref ),
		'_wpnonce' => wp_create_nonce( 'ayudawp_euw_prefill_' . $order_ref ),
	);

	// Which rejected request is being contested, checked again against the
	// account and the order when the form reads it (ayudawp_euw_get_prefill_extras()).
	if ( ! empty( $extra['contest'] ) ) {
		$args['contest'] = absint( $extra['contest'] );
	}

	if ( isset( $extra['scope'] ) && 'partial' === $extra['scope'] ) {
		$args['scope'] = 'partial';
	}

	// Straight to the form: below the list of requests it was a scroll away.
	return add_query_arg( $args, wc_get_account_endpoint_url( 'withdrawal' ) ) . '#ayudawp-euw-form';
}

/**
 * URL of the public withdrawal page, with the order number filled in.
 *
 * Translation-aware: on a multilingual site it is the page in the language of
 * the visitor. With an order given, its displayed number travels as `order_id`
 * and the form opens with the reference already typed. It needs no session and
 * no nonce (see ayudawp_euw_prefill_from_query() for why that is safe), which is
 * what lets it serve the order emails and the order button shown to visitors
 * without a session alike.
 *
 * @param object|null $order Optional WC_Order whose number pre-fills the form.
 * @return string Page URL, or an empty string when no withdrawal page is configured
 *                or the page is not published yet.
 */
function ayudawp_euw_get_public_form_url( $order = null ) {

	$url = ayudawp_euw_get_page_url();

	if ( '' === $url ) {
		return '';
	}

	// Append order_id so the form can be pre-filled. Use the displayed order
	// number when available (Sequential Order Numbers and similar plugins) so
	// the customer sees in the form the same reference shown in their receipt.
	// Encoded by hand: add_query_arg() leaves a "#" or "&" in the number raw.
	if ( is_object( $order ) && method_exists( $order, 'get_id' ) ) {
		$order_ref = method_exists( $order, 'get_order_number' ) ? $order->get_order_number() : $order->get_id();
		$url       = add_query_arg( 'order_id', rawurlencode( (string) $order_ref ), $url );
	}

	return $url;
}

/**
 * URL of the customer's own list of withdrawal requests.
 *
 * @return string My Account endpoint URL, or an empty string without WooCommerce.
 */
function ayudawp_euw_get_requests_list_url() {

	if ( ! function_exists( 'wc_get_account_endpoint_url' ) ) {
		return '';
	}

	return wc_get_account_endpoint_url( 'withdrawal' ) . '#ayudawp-euw-requests';
}

/**
 * Whether the customer-facing status of a request is shown in My Account.
 *
 * @return bool
 */
function ayudawp_euw_show_account_status() {

	return 'yes' === get_option( 'ayudawp_euw_account_status_enabled', 'yes' );
}

/**
 * Customer-facing label for a withdrawal status.
 *
 * Deliberately not the wording of the admin column. On the customer's orders
 * table the order status cell of the same row can already read "Completed"
 * (delivered) while the withdrawal is completed too, and the two meanings side
 * by side read as a contradiction, so the last step reads "Processed". Not
 * "Refund issued": marking a request as completed refunds nothing, and the
 * plugin cannot know whether the shop has refunded the order. "Not accepted"
 * over "Rejected" for the same reason as "Processed": it is a decision the
 * customer may still contest, not a verdict.
 *
 * @param string $status Stored status.
 * @return string Translated label.
 */
function ayudawp_euw_customer_status_label( $status ) {

	$labels = array(
		'pending'   => _x( 'Submitted', 'withdrawal request status shown to the customer', 'eu-withdrawal-compliance' ),
		'accepted'  => _x( 'Accepted', 'withdrawal request status', 'eu-withdrawal-compliance' ),
		'rejected'  => _x( 'Not accepted', 'withdrawal request status shown to the customer', 'eu-withdrawal-compliance' ),
		'completed' => _x( 'Processed', 'withdrawal request status shown to the customer', 'eu-withdrawal-compliance' ),
	);

	return isset( $labels[ $status ] ) ? $labels[ $status ] : $labels['pending'];
}
add_filter( 'woocommerce_my_account_my_orders_actions', 'ayudawp_euw_add_order_action', 10, 2 );

/**
 * Tell a visitor without a session how to withdraw when there is no form to open.
 *
 * Only for a visitor with no session, on an order that would get the button,
 * and only when there is no withdrawal page to send them to, because none is
 * configured or it is not published yet: the button then has nowhere to go, and
 * without this line the visitor would be left without a way to withdraw.
 * The address is the contact address of the Annex I.B model form
 * (ayudawp_euw_annex_b_get_trader_data()): the trader email, else the first
 * notification recipient, else the site admin email. It is only ever shown to
 * someone who already holds the key or the billing email of that order.
 *
 * @param object $order WC_Order instance.
 */
function ayudawp_euw_render_guest_contact( $order ) {

	if ( is_user_logged_in() || ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
		return;
	}

	// The button already takes the visitor to the public form whenever there is one.
	if ( '' !== ayudawp_euw_get_public_form_url( $order ) ) {
		return;
	}

	if ( '' === ayudawp_euw_get_order_offer( $order ) ) {
		return;
	}

	$trader = ayudawp_euw_annex_b_get_trader_data();
	$email  = isset( $trader['email'] ) ? sanitize_email( $trader['email'] ) : '';

	if ( '' === $email || ! is_email( $email ) ) {
		return;
	}

	printf(
		'<p class="ayudawp-euw-guest-contact">%s</p>',
		wp_kses(
			sprintf(
				/* translators: %s: contact email address of the shop, as a link. */
				__( 'To withdraw from this order, write to us at %s.', 'eu-withdrawal-compliance' ),
				'<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>'
			),
			array( 'a' => array( 'href' => array() ) )
		)
	);
}
add_action( 'woocommerce_order_details_after_order_table', 'ayudawp_euw_render_guest_contact' );

/**
 * Read and verify the prefill order reference from the current request.
 *
 * The nonce is created in ayudawp_euw_add_order_action() against the
 * specific order reference, so only links generated by the plugin itself
 * trigger the prefill. Returns an empty string when the nonce is missing
 * or invalid.
 *
 * @return string Validated order reference, or empty string.
 */
function ayudawp_euw_get_prefill_order_id() {

	if ( ! isset( $_GET['_wpnonce'], $_GET['order_id'] ) ) {
		return '';
	}

	$order_id = sanitize_text_field( wp_unslash( $_GET['order_id'] ) );
	$nonce    = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );

	if ( ! wp_verify_nonce( $nonce, 'ayudawp_euw_prefill_' . $order_id ) ) {
		return '';
	}

	return $order_id;
}

/**
 * The extras of a signed pre-fill link, once its nonce is checked again.
 *
 * @param string $order_ref Order reference the link was signed for.
 * @return array 'contest' and 'scope' when they apply; empty otherwise.
 */
function ayudawp_euw_get_prefill_extras( $order_ref ) {

	if ( '' === (string) $order_ref || ! isset( $_GET['_wpnonce'] ) ) {
		return array();
	}

	$nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );

	if ( ! wp_verify_nonce( $nonce, 'ayudawp_euw_prefill_' . $order_ref ) ) {
		return array();
	}

	$order    = function_exists( 'ayudawp_euw_resolve_wc_order' ) ? ayudawp_euw_resolve_wc_order( $order_ref ) : false;
	$order_id = ( $order && method_exists( $order, 'get_id' ) ) ? absint( $order->get_id() ) : 0;
	$extras   = array();

	if ( $order_id && isset( $_GET['contest'] ) ) {
		$contested = ayudawp_euw_get_contestable_request( absint( wp_unslash( $_GET['contest'] ) ), $order_id );

		if ( ! empty( $contested ) ) {
			$extras['contest'] = $contested['id'];
			$extras['scope']   = $contested['scope'];
		}
	}

	if ( empty( $extras ) && isset( $_GET['scope'] ) && 'partial' === sanitize_key( wp_unslash( $_GET['scope'] ) ) ) {
		$extras['scope'] = 'partial';
	}

	return $extras;
}

/**
 * Pre-fill the order number on the shortcode-rendered form.
 *
 * Two kinds of link land on a shortcode page:
 *
 *   1. The nonce-signed My Account "Withdraw from contract" link. We honour it
 *      first via ayudawp_euw_get_prefill_order_id(), which validates the
 *      per-order nonce. (The same nonce gates the locked personal-data pre-fill
 *      on the My Account endpoint, handled separately in
 *      ayudawp_euw_get_order_prefill(); this filter only ever sets order_id.)
 *   2. The "Withdraw from contract here" link in the transactional emails,
 *      which carries a bare ?order_id and no nonce. An email link cannot hold a
 *      valid nonce — nonces are tied to a user session and expire within hours,
 *      an email is neither bound to a session nor short-lived — so requiring one
 *      here simply meant the email never pre-filled anything.
 *
 * Pre-filling only the order number is safe without a nonce: it is not secret
 * (it is printed in the customer's own receipt), it lands in a plain editable
 * text field, it triggers no state change, and the real gate runs on submit,
 * where the order number and email are validated together against the database.
 * Personal data is never pre-filled through this filter.
 *
 * @param array $atts Shortcode atts.
 * @return array
 */
function ayudawp_euw_prefill_from_query( $atts ) {

	$order_id = ayudawp_euw_get_prefill_order_id();

	// Fallback: accept a bare ?order_id (e.g. from the transactional email link).
	if ( '' === $order_id && isset( $_GET['order_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- pre-fills a non-secret, editable field; the submission is validated server-side.
		$order_id = sanitize_text_field( wp_unslash( $_GET['order_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- same read as the line above: pre-fills a non-secret, editable field, and the submission is validated server-side.
	}

	if ( '' !== $order_id ) {
		$atts['order_id'] = $order_id;
	}

	return $atts;
}
add_filter( 'shortcode_atts_ayudawp_withdrawal_form', 'ayudawp_euw_prefill_from_query' );

/**
 * Find the most recent withdrawal request linked to a WC order.
 *
 * Returns 0 if none exists.
 *
 * @param int  $wc_order_id WC order ID.
 * @param bool $deep        Whether to fall back to a meta query when the order
 *                          carries no link. Worth it on the admin column, which
 *                          reports on a handful of orders and should never miss
 *                          one; skipped on customer-facing rows, where it would
 *                          add a query for every order that has no request.
 * @return int Withdrawal CPT ID or 0.
 */
function ayudawp_euw_get_request_for_order( $wc_order_id, $deep = true ) {

	$wc_order_id = absint( $wc_order_id );

	if ( ! $wc_order_id ) {
		return 0;
	}

	// Fast path. The link is mirrored on the order itself when the request is
	// registered (see ayudawp_euw_add_wc_order_note), and orders on a listing
	// screen are already loaded, so this resolves from cache instead of running
	// a meta query per row. Entries deleted since fall through to the query.
	if ( function_exists( 'wc_get_order' ) ) {

		$order = wc_get_order( $wc_order_id );

		if ( $order && method_exists( $order, 'get_meta' ) ) {

			$mirrored = absint( $order->get_meta( '_ayudawp_euw_request_id' ) );

			if ( $mirrored && 'ayudawp_withdrawal' === get_post_type( $mirrored ) ) {
				return $mirrored;
			}
		}
	}

	if ( ! $deep ) {
		return 0;
	}

	$query = new WP_Query(
		array(
			'post_type'              => 'ayudawp_withdrawal',
			'post_status'            => 'any',
			'posts_per_page'         => 1,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Single-row lookup limited to one row, on a meta key indexed by WordPress (`wp_postmeta.meta_key`). Used to paint the "Withdrawal" column on the orders screen, where alternatives would require a custom table or per-order shadow option.
			'meta_query'             => array(
				array(
					'key'   => '_ayudawp_euw_wc_order_id',
					'value' => $wc_order_id,
				),
			),
		)
	);

	if ( empty( $query->posts ) ) {
		return 0;
	}

	return (int) $query->posts[0];
}

/**
 * Add the "Service start" and "Withdrawal" columns to the WC orders screen (legacy + HPOS).
 *
 * "Service start" goes right before "Withdrawal" and only while the early-start
 * consent (Type B) is switched on, because it answers what that consent is for.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function ayudawp_euw_add_orders_column( $columns ) {

	$new        = array();
	$with_start = ayudawp_euw_consent_is_enabled( 'b' );

	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;

		// Insert after the order status column for both legacy and HPOS.
		if ( 'order_status' === $key ) {

			if ( $with_start ) {
				$new['ayudawp_euw_service_start'] = __( 'Service start', 'eu-withdrawal-compliance' );
			}

			$new['ayudawp_euw_withdrawal'] = __( 'Withdrawal', 'eu-withdrawal-compliance' );
		}
	}

	// If neither table has an order_status column, append at the end.
	if ( ! isset( $new['ayudawp_euw_withdrawal'] ) ) {

		if ( $with_start ) {
			$new['ayudawp_euw_service_start'] = __( 'Service start', 'eu-withdrawal-compliance' );
		}

		$new['ayudawp_euw_withdrawal'] = __( 'Withdrawal', 'eu-withdrawal-compliance' );
	}

	return $new;
}
add_filter( 'manage_edit-shop_order_columns', 'ayudawp_euw_add_orders_column' );
add_filter( 'manage_woocommerce_page_wc-orders_columns', 'ayudawp_euw_add_orders_column' );

/**
 * Render the "Withdrawal" and "Service start" columns for legacy CPT-based orders.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function ayudawp_euw_render_orders_column_legacy( $column, $post_id ) {

	if ( 'ayudawp_euw_service_start' === $column ) {
		echo wp_kses_post( ayudawp_euw_service_start_html( wc_get_order( $post_id ) ) );
		return;
	}

	if ( 'ayudawp_euw_withdrawal' !== $column ) {
		return;
	}

	echo wp_kses_post( ayudawp_euw_orders_column_html( $post_id ) );
}
add_action( 'manage_shop_order_posts_custom_column', 'ayudawp_euw_render_orders_column_legacy', 10, 2 );

/**
 * Render the "Withdrawal" and "Service start" columns for HPOS orders.
 *
 * @param string $column Column key.
 * @param object $order  WC_Order instance.
 */
function ayudawp_euw_render_orders_column_hpos( $column, $order ) {

	if ( 'ayudawp_euw_service_start' === $column ) {
		echo wp_kses_post( ayudawp_euw_service_start_html( $order ) );
		return;
	}

	if ( 'ayudawp_euw_withdrawal' !== $column ) {
		return;
	}

	$order_id = is_object( $order ) && method_exists( $order, 'get_id' ) ? $order->get_id() : 0;

	echo wp_kses_post( ayudawp_euw_orders_column_html( $order_id ) );
}
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'ayudawp_euw_render_orders_column_hpos', 10, 2 );

/**
 * Whether the orders list was asked to show only the orders with a withdrawal request.
 *
 * The filter travels in the URL of a GET form, so it carries a nonce of its own,
 * checked before the value is read. A link kept for longer than the nonce lives
 * simply shows every order again.
 *
 * @return bool
 */
function ayudawp_euw_orders_filter_requested() {

	if ( ! isset( $_GET['_ayudawp_euw_filter_nonce'] ) || ! is_string( $_GET['_ayudawp_euw_filter_nonce'] ) ) {
		return false;
	}

	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_ayudawp_euw_filter_nonce'] ) ), 'ayudawp_euw_orders_filter' ) ) {
		return false;
	}

	return isset( $_GET['ayudawp_euw_withdrawal'] ) && is_string( $_GET['ayudawp_euw_withdrawal'] )
		&& 'with' === sanitize_key( wp_unslash( $_GET['ayudawp_euw_withdrawal'] ) );
}

/**
 * The IDs of the orders that have a withdrawal request, from the requests themselves.
 *
 * Read from the requests and not from the link mirrored on each order, which
 * requests registered before it existed do not have. Requests in the trash do
 * not count. Two columns with one prepared query: a shop may have thousands of
 * requests.
 *
 * @return int[]|null Order IDs, or null when the query failed.
 */
function ayudawp_euw_order_ids_with_request() {

	global $wpdb;

	$values = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one meta value of many requests, for one screen load; WP_Query would load every request and its meta.
		$wpdb->prepare(
			"SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status NOT IN ( %s, %s )",
			'_ayudawp_euw_wc_order_id',
			'ayudawp_withdrawal',
			'trash',
			'auto-draft'
		)
	);

	// A failed query comes back as an empty array (see ayudawp_euw_notes_query_ran()).
	if ( empty( $wpdb->ready ) || '' !== $wpdb->last_error || ! is_array( $values ) ) {
		return null;
	}

	return array_values( array_filter( array_map( 'absint', $values ) ) );
}

/**
 * Restrict a list of order IDs, as the list table received it, to the orders with a request.
 *
 * @param mixed $current IDs the query already asks for (another filter, the
 *                       search), or empty when it asks for none.
 * @return int[]|null IDs to ask for, with a 0 when none is left so the list
 *                    comes out empty; null to leave the query as it was.
 */
function ayudawp_euw_orders_filter_ids( $current ) {

	$ids = ayudawp_euw_order_ids_with_request();

	// Not read: every order is listed, with its column, rather than an empty
	// list that says no order has a request.
	if ( null === $ids ) {
		return null;
	}

	$current = array_filter( array_map( 'absint', (array) $current ) );

	if ( ! empty( $current ) ) {
		$ids = array_intersect( $ids, $current );
	}

	$ids = array_values( $ids );

	return empty( $ids ) ? array( 0 ) : $ids;
}

/**
 * The "With a withdrawal request" filter of the orders list.
 */
function ayudawp_euw_render_orders_filter() {

	$current = ayudawp_euw_orders_filter_requested() ? 'with' : '';

	?>
	<label class="screen-reader-text" for="ayudawp-euw-filter-withdrawal"><?php esc_html_e( 'Filter by withdrawal request', 'eu-withdrawal-compliance' ); ?></label>
	<select name="ayudawp_euw_withdrawal" id="ayudawp-euw-filter-withdrawal">
		<option value=""><?php esc_html_e( 'All orders, with or without withdrawal', 'eu-withdrawal-compliance' ); ?></option>
		<option value="with" <?php selected( 'with', $current ); ?>><?php esc_html_e( 'With a withdrawal request', 'eu-withdrawal-compliance' ); ?></option>
	</select>
	<?php
	wp_nonce_field( 'ayudawp_euw_orders_filter', '_ayudawp_euw_filter_nonce', false );
}

/**
 * Print the filter above the orders list (HPOS).
 *
 * @param string $order_type Order type of the list.
 * @param string $which      top or bottom.
 */
function ayudawp_euw_render_orders_filter_hpos( $order_type, $which ) {

	if ( 'shop_order' === $order_type && 'top' === $which ) {
		ayudawp_euw_render_orders_filter();
	}
}
add_action( 'woocommerce_order_list_table_restrict_manage_orders', 'ayudawp_euw_render_orders_filter_hpos', 10, 2 );

/**
 * Print the filter above the orders list (orders stored as posts).
 *
 * @param string $post_type Post type of the list.
 * @param string $which     top or bottom.
 */
function ayudawp_euw_render_orders_filter_legacy( $post_type, $which ) {

	if ( 'shop_order' === $post_type && 'top' === $which ) {
		ayudawp_euw_render_orders_filter();
	}
}
add_action( 'restrict_manage_posts', 'ayudawp_euw_render_orders_filter_legacy', 20, 2 );

/**
 * Apply the filter to the orders list (HPOS).
 *
 * @param array $args Query arguments of the list table.
 * @return array
 */
function ayudawp_euw_filter_hpos_orders_query( $args ) {

	if ( ! is_array( $args ) || ! ayudawp_euw_orders_filter_requested() ) {
		return $args;
	}

	$ids = ayudawp_euw_orders_filter_ids( isset( $args['id'] ) ? $args['id'] : array() );

	if ( null !== $ids ) {
		$args['id'] = $ids;
	}

	return $args;
}
add_filter( 'woocommerce_order_list_table_prepare_items_query_args', 'ayudawp_euw_filter_hpos_orders_query' );

/**
 * Apply the filter to the orders list (orders stored as posts).
 *
 * On pre_get_posts, which runs after WooCommerce has turned a search into a
 * list of IDs (parse_query), so both narrow the list.
 *
 * @param WP_Query $query Query being prepared.
 */
function ayudawp_euw_filter_legacy_orders_query( $query ) {

	global $pagenow;

	if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
		return;
	}

	if ( 'shop_order' !== $query->get( 'post_type' ) || ! ayudawp_euw_orders_filter_requested() ) {
		return;
	}

	$ids = ayudawp_euw_orders_filter_ids( $query->get( 'post__in' ) );

	if ( null !== $ids ) {
		$query->set( 'post__in', $ids );
	}
}
add_action( 'pre_get_posts', 'ayudawp_euw_filter_legacy_orders_query' );

/**
 * Build the HTML shown inside the "Withdrawal" column for an order.
 *
 * @param int $wc_order_id WC order ID.
 * @return string Already-escaped HTML.
 */
function ayudawp_euw_orders_column_html( $wc_order_id ) {

	$cpt_id = ayudawp_euw_get_request_for_order( $wc_order_id );

	if ( ! $cpt_id ) {
		return '<span class="ayudawp-euw-status ayudawp-euw-status-empty" aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'No withdrawal request', 'eu-withdrawal-compliance' ) . '</span>';
	}

	$status = get_post_meta( $cpt_id, '_ayudawp_euw_status', true );
	$status = $status ? $status : 'pending';

	$labels = array(
		'pending'   => _x( 'Pending', 'withdrawal request status', 'eu-withdrawal-compliance' ),
		'accepted'  => _x( 'Accepted', 'withdrawal request status', 'eu-withdrawal-compliance' ),
		'rejected'  => _x( 'Rejected', 'withdrawal request status', 'eu-withdrawal-compliance' ),
		'completed' => _x( 'Completed', 'withdrawal request status', 'eu-withdrawal-compliance' ),
	);

	$label    = isset( $labels[ $status ] ) ? $labels[ $status ] : $labels['pending'];
	$class    = 'ayudawp-euw-status-' . sanitize_html_class( $status );
	$edit_url = get_edit_post_link( $cpt_id );

	return sprintf(
		'<a href="%1$s" class="ayudawp-euw-status %2$s">%3$s</a>',
		esc_url( $edit_url ),
		esc_attr( $class ),
		esc_html( $label )
	);
}

/**
 * Where an order stands on the start of a service before the withdrawal period ends.
 *
 * Advisory only: it does not look at public holidays or weekends and it changes
 * no order. The period is counted from the day the contract was made, never from
 * completion and never by the deadline basis setting, because for a service it
 * runs from the contract (Art. 9(2)(a) of Directive 2011/83/EU).
 *
 * @param mixed $order WC_Order instance.
 * @return array{state:string, deadline:int} State is 'early' (the customer asked
 *         for the service to start early), 'wait' (the period is still running),
 *         'over' (it has ended) or '' (nothing to say). Deadline is a Unix
 *         timestamp, set only for 'wait' and 'over'.
 */
function ayudawp_euw_get_service_start_info( $order ) {

	$none = array(
		'state'    => '',
		'deadline' => 0,
	);

	if ( ! $order instanceof WC_Order ) {
		return $none;
	}

	if ( in_array( $order->get_status(), array( 'cancelled', 'refunded', 'failed', 'checkout-draft', 'trash' ), true ) ) {
		return $none;
	}

	// The record of the consent comes first: it needs no lines and no dates.
	if ( 'yes' === (string) $order->get_meta( '_ayudawp_euw_consent_b_accepted' ) ) {
		return array(
			'state'    => 'early',
			'deadline' => 0,
		);
	}

	$has_record = '' !== (string) $order->get_meta( '_ayudawp_euw_consent_b_accepted' )
		|| '' !== (string) $order->get_meta( '_ayudawp_euw_consent_b_text' )
		|| '' !== (string) $order->get_meta( '_ayudawp_euw_consent_b_timestamp' );

	if ( ! $has_record && empty( ayudawp_euw_order_consent_lines( $order, 'b' ) ) ) {
		return $none;
	}

	$created = $order->get_date_created();

	if ( ! $created ) {
		return $none;
	}

	$option_grace = (int) get_option( 'ayudawp_euw_grace_days', 0 );

	/** This filter is documented in includes/functions-woocommerce.php */
	$grace_days = (int) apply_filters( 'ayudawp_euw_grace_days', $option_grace );

	// Count in the time zone of the site, so "the day it ends" is the shop's day.
	$day      = ( new DateTimeImmutable( '@' . $created->getTimestamp() ) )->setTimezone( wp_timezone() );
	$days     = max( 0, 14 + $grace_days );
	$deadline = $day->modify( '+' . $days . ' days' )->setTime( 23, 59, 59 )->getTimestamp();

	return array(
		'state'    => time() > $deadline ? 'over' : 'wait',
		'deadline' => $deadline,
	);
}

/**
 * Build the HTML shown inside the "Service start" column for an order.
 *
 * @param mixed $order WC_Order instance.
 * @return string Already-escaped HTML.
 */
function ayudawp_euw_service_start_html( $order ) {

	$info = ayudawp_euw_get_service_start_info( $order );

	if ( 'early' === $info['state'] ) {
		return '<span class="ayudawp-euw-status ayudawp-euw-status-accepted">' . esc_html__( 'Early start requested', 'eu-withdrawal-compliance' ) . '</span>';
	}

	if ( 'wait' === $info['state'] ) {
		return '<span class="ayudawp-euw-status ayudawp-euw-status-rejected">' . esc_html(
			sprintf(
				/* translators: %s: date on which the withdrawal period ends. */
				__( 'Wait, period ends on %s', 'eu-withdrawal-compliance' ),
				wp_date( get_option( 'date_format', 'F j, Y' ), $info['deadline'] )
			)
		) . '</span>';
	}

	if ( 'over' === $info['state'] ) {
		return '<span class="ayudawp-euw-status ayudawp-euw-status-accepted">' . esc_html__( 'Period over', 'eu-withdrawal-compliance' ) . '</span>';
	}

	return '<span class="ayudawp-euw-status ayudawp-euw-status-empty" aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'Not applicable', 'eu-withdrawal-compliance' ) . '</span>';
}
