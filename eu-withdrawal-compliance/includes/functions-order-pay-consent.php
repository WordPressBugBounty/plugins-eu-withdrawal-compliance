<?php
/**
 * The checkout consents on the order payment page.
 *
 * Some orders reach payment without going through the checkout, so the
 * checkboxes of functions-checkout-consent.php were never shown:
 *
 * - An order placed by an AI agent through UCP (WooCommerce 11.4). The agent
 *   creates the order through the Store API and the customer pays it on the
 *   order payment page, which the agent links to.
 * - An order created in the admin and sent to the customer to pay.
 *
 * For those, the page asks for the consents that apply to the order's lines,
 * validates them before WooCommerce charges the order from that page and records
 * them with the same keys as the checkout. An order that already holds a record
 * of a consent (a failed payment retried from a checkout order) is not asked again.
 *
 * WooCommerce verifies the order key, that the order needs payment and that the
 * visitor may pay it before it prints the page (WC_Shortcode_Checkout::order_pay())
 * and before woocommerce_before_pay_action (WC_Form_Handler::pay_action()), and
 * it does not charge while an error notice is pending.
 *
 * Not covered: the Store API route that pays an existing order without this page
 * (POST /wc/store/v1/checkout/{id}, for headless stores or an agent). As with the
 * block checkout, nothing is asked or recorded there, so the customer keeps the
 * right of withdrawal on the order's digital content.
 *
 * @package AyudaWP_EU_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether an order already holds a record of a consent type, given or not.
 *
 * A record means the customer was asked: at the checkout, or on an earlier
 * visit to the order payment page.
 *
 * @param WC_Order $order Order.
 * @param string   $type  Consent type: 'a' or 'b'.
 * @return bool
 */
function ayudawp_euw_order_consent_recorded( $order, $type ) {

	return '' !== (string) $order->get_meta( '_ayudawp_euw_consent_' . $type . '_accepted', true );
}

/**
 * Whether a consent type has to be asked on the order payment page.
 *
 * The same rule as the checkout (enabled in the settings and on the matching
 * withdrawal status, through the same filter), applied to the order's lines,
 * and never for a consent the order already recorded. That last condition is
 * not filterable: asking again would overwrite the proof of the first answer.
 *
 * @param WC_Order|mixed $order Order.
 * @param string         $type  Consent type: 'a' or 'b'.
 * @return bool
 */
function ayudawp_euw_order_pay_consent_applies( $order, $type ) {

	// Only a regular order: other order types use that page for other things
	// (WooCommerce Subscriptions changes the payment method of a subscription
	// there, and never runs woocommerce_before_pay_action for it).
	if ( ! $order instanceof WC_Order || 'shop_order' !== $order->get_type() || ( 'a' !== $type && 'b' !== $type ) ) {
		return false;
	}

	$applies = ayudawp_euw_consent_is_enabled( $type ) && ayudawp_euw_order_requires_consent( $order, $type );

	/** This filter is documented in includes/functions-checkout-consent.php */
	$applies = (bool) apply_filters( 'ayudawp_euw_consent_applies', $applies, $type, $order );

	return $applies && ! ayudawp_euw_order_consent_recorded( $order, $type );
}

/**
 * The consent types to ask on the order payment page for an order.
 *
 * @param WC_Order|mixed $order Order.
 * @return array<int, string> 'a', 'b', both or none.
 */
function ayudawp_euw_order_pay_consent_types( $order ) {

	$types = array();

	foreach ( array( 'a', 'b' ) as $type ) {
		if ( ayudawp_euw_order_pay_consent_applies( $order, $type ) ) {
			$types[] = $type;
		}
	}

	return $types;
}

/**
 * The order shown on the order payment page of this request, if any.
 *
 * @return WC_Order|null
 */
function ayudawp_euw_order_pay_page_order() {

	global $wp;

	if ( ! function_exists( 'wc_get_order' ) || ! is_object( $wp ) || empty( $wp->query_vars['order-pay'] ) ) {
		return null;
	}

	$order = wc_get_order( absint( $wp->query_vars['order-pay'] ) );

	return $order instanceof WC_Order ? $order : null;
}

/**
 * Whether a field of the order payment form just sent is ticked.
 *
 * Checks the nonce of that form itself, as WooCommerce does (the field of the
 * form, or _wpnonce): without a valid one, nothing counts as ticked.
 *
 * @param string $field Name of the posted field.
 * @return bool
 */
function ayudawp_euw_order_pay_posted( $field ) {

	$nonce = '';

	foreach ( array( 'woocommerce-pay-nonce', '_wpnonce' ) as $nonce_field ) {
		if ( isset( $_REQUEST[ $nonce_field ] ) && is_string( $_REQUEST[ $nonce_field ] ) ) {
			$nonce = sanitize_text_field( wp_unslash( $_REQUEST[ $nonce_field ] ) );
			break;
		}
	}

	if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'woocommerce-pay' ) ) {
		return false;
	}

	return ! empty( $_POST[ $field ] );
}

/**
 * Whether the customer ticked a consent in the order payment form just sent.
 *
 * Also serves to tick the box again when the page is printed back with an error.
 *
 * @param string $type Consent type: 'a' or 'b'.
 * @return bool
 */
function ayudawp_euw_order_pay_consent_ticked( $type ) {

	return ayudawp_euw_order_pay_posted( 'ayudawp_euw_consent_' . $type );
}

/**
 * Whether WooCommerce is about to refuse the payment for the terms checkbox.
 *
 * WC_Form_Handler::pay_action() checks it after woocommerce_before_pay_action,
 * so a record written on that action would survive a payment that never went
 * ahead. The same test, on the same form.
 *
 * @return bool
 */
function ayudawp_euw_order_pay_terms_refused() {

	return ayudawp_euw_order_pay_posted( 'terms-field' ) && ! ayudawp_euw_order_pay_posted( 'terms' );
}

/**
 * Print the consent checkboxes on the order payment page.
 *
 * Before the Pay button, right after the terms checkbox. WooCommerce prints this
 * page only after checking the order key and that the visitor may pay it.
 */
function ayudawp_euw_order_pay_render_consent_fields() {

	static $rendered = false;

	$order = ayudawp_euw_order_pay_page_order();

	if ( $rendered || null === $order ) {
		return;
	}

	$rendered = ayudawp_euw_order_pay_consent_markup( $order );
}
add_action( 'woocommerce_pay_order_before_submit', 'ayudawp_euw_order_pay_render_consent_fields' );

/**
 * Print the checkboxes that apply to an order being paid.
 *
 * The static guard of the caller stays out of here, so a page builder that
 * fires the hook twice prints them once.
 *
 * @param WC_Order $order Order.
 * @return bool Whether anything was printed.
 */
function ayudawp_euw_order_pay_consent_markup( $order ) {

	if ( ! $order instanceof WC_Order || ! $order->needs_payment() ) {
		return false;
	}

	$types = ayudawp_euw_order_pay_consent_types( $order );

	if ( empty( $types ) ) {
		return false;
	}

	$rows = array();

	foreach ( $types as $type ) {
		$rows[ $type ] = array(
			'required' => ayudawp_euw_consent_is_required( $type, $order ),
			'products' => ayudawp_euw_order_consent_product_names( $order, $type ),
			'note'     => ( 'b' === $type ) ? ayudawp_euw_consent_b_note( $order ) : '',
			'ticked'   => ayudawp_euw_order_pay_consent_ticked( $type ),
		);
	}

	ayudawp_euw_render_consent_checkboxes( $rows );

	return true;
}

/**
 * Refuse the payment when a mandatory consent is left unticked.
 *
 * WooCommerce does not call the payment gateway while an error notice is
 * pending (wc_notice_count( 'error' ) in WC_Form_Handler::pay_action()).
 *
 * @param WC_Order $order The order being paid.
 */
function ayudawp_euw_order_pay_validate_consents( $order ) {

	foreach ( ayudawp_euw_order_pay_consent_types( $order ) as $type ) {

		if ( ayudawp_euw_consent_is_required( $type, $order ) && ! ayudawp_euw_order_pay_consent_ticked( $type ) ) {
			wc_add_notice( esc_html( ayudawp_euw_consent_error_message( $type ) ), 'error' );
		}
	}
}
add_action( 'woocommerce_before_pay_action', 'ayudawp_euw_order_pay_validate_consents', 10 );

/**
 * Record the consents on the order before WooCommerce charges it.
 *
 * Later than the validation, and only when no error is pending (from this plugin
 * or any other) and the terms checkbox, which WooCommerce checks right after this
 * action, is not about to refuse the payment. Then WooCommerce does not charge and
 * the page comes back with the boxes ticked as they were sent.
 *
 * An error the gateway adds afterwards (its validate_fields()) or a declined
 * payment keeps the record, because the customer did tick the box in that
 * submission, as a failed payment keeps it at the checkout. The order is then not
 * asked again.
 *
 * @param WC_Order $order The order being paid.
 */
function ayudawp_euw_order_pay_save_consents( $order ) {

	if ( ! $order instanceof WC_Order || wc_notice_count( 'error' ) > 0 || ayudawp_euw_order_pay_terms_refused() ) {
		return;
	}

	$types = ayudawp_euw_order_pay_consent_types( $order );

	if ( empty( $types ) ) {
		return;
	}

	$context = ayudawp_euw_consent_request_context();

	foreach ( $types as $type ) {
		ayudawp_euw_write_consent_record(
			$order,
			$type,
			ayudawp_euw_order_pay_consent_ticked( $type ),
			ayudawp_euw_order_consent_product_names( $order, $type ),
			$context,
			'order_pay'
		);
	}

	$order->save();
}
add_action( 'woocommerce_before_pay_action', 'ayudawp_euw_order_pay_save_consents', 20 );

/**
 * The style of the lines under each checkbox, on the order payment page.
 *
 * Only the style: the checkout script that ticks the boxes again after an
 * order review refresh has nothing to do here, because this page is never
 * refreshed by AJAX. On every order payment page, without looking at the order:
 * this runs before WooCommerce checks the order key, so a style that depended on
 * the order would tell anyone which order numbers carry digital content.
 */
function ayudawp_euw_enqueue_order_pay_consent_style() {

	if ( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( 'order-pay' ) ) {
		return;
	}

	wp_register_style( 'ayudawp-euw-checkout-consent', false, array(), AYUDAWP_EUW_VERSION );
	wp_enqueue_style( 'ayudawp-euw-checkout-consent' );
	wp_add_inline_style( 'ayudawp-euw-checkout-consent', ayudawp_euw_consent_inline_css() );
}
add_action( 'wp_enqueue_scripts', 'ayudawp_euw_enqueue_order_pay_consent_style' );
