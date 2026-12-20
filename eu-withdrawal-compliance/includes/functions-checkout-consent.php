<?php
/**
 * Double-consent checkboxes at the WooCommerce checkout.
 *
 * Implements the two checkout-time consents required to apply specific
 * exceptions to the EU right of withdrawal:
 *
 * - Type A (mandatory): Article 16(m) of Directive 2011/83/EU. Required for
 *   digital content supplied on a non-tangible medium so the consumer
 *   acknowledges losing the withdrawal right upon starting access.
 * - Type B (optional): Article 14(3) of Directive 2011/83/EU. Lets the
 *   trader charge a pro-rated amount when the service starts within the
 *   14-day window at the consumer's explicit request.
 *
 * Whether each checkbox shows up at the checkout is decided per cart: the
 * module inspects each item, honours direct flags on the product and falls
 * back to category-level inheritance via the same helpers used by the
 * Article 16 exclusions module.
 *
 * All consent metadata (text snapshot, accepted/declined, timestamp, IP and
 * user agent) is persisted on the WC order through the HPOS-safe meta API so
 * the trader can later prove the consent in case of a dispute.
 *
 * @package AyudaWP_EU_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * The file declares its functions unconditionally and registers every WC
 * hook at require time. WooCommerce loads alphabetically after this plugin,
 * so `class_exists( 'WooCommerce' )` is not yet true on load — guarding the
 * whole file with it would skip every `add_action()` call below. The
 * individual callbacks check WC at call time when they need to.
 */

/**
 * Default text for the Type A consent checkbox (Art. 16(m), digital content).
 *
 * @return string
 */
function ayudawp_euw_consent_a_default_text() {

	return __( 'I expressly request immediate access to the digital content and acknowledge that, as soon as I start accessing, viewing or downloading it, I lose the 14-day right of withdrawal under Article 16(m) of Directive 2011/83/EU (Art. 103.m TRLGDCU in Spain).', 'eu-withdrawal-compliance' );
}

/**
 * Default text for the Type B consent checkbox (Art. 14(3), prorated service).
 *
 * @return string
 */
function ayudawp_euw_consent_b_default_text() {

	// Since the Omnibus Directive, the express request has to come with the
	// acknowledgement that the right is lost once the service is fully provided
	// (Art. 8(8) and 16(a); TRLGDCU 98.8 and 103.a). The pro-rata payment is
	// Art. 14(3) (TRLGDCU 108.4; 108.3 is about digital content).
	return __( 'I expressly request that the service starts within the 14-day withdrawal period. I understand that if I withdraw before it ends, I will have to pay for the part of the service already provided up to the date of my withdrawal request, and that once the service has been fully provided I will no longer have the right of withdrawal, under Articles 8(8), 14(3) and 16(a) of Directive 2011/83/EU (Arts. 98.8, 103.a and 108.4 TRLGDCU in Spain).', 'eu-withdrawal-compliance' );
}

/**
 * Default note under the Type B checkbox when it is optional.
 *
 * @return string
 */
function ayudawp_euw_consent_b_note_default_text() {
	return __( 'If you do not tick it, the service will start once the 14-day withdrawal period has ended.', 'eu-withdrawal-compliance' );
}

/**
 * The note under the Type B checkbox, or an empty string when it is off.
 *
 * Only for an optional checkbox: a mandatory one leaves no choice to explain.
 *
 * @param WC_Order|null $order The order being paid on the order payment page; null at the checkout.
 * @return string Plain text, not escaped.
 */
function ayudawp_euw_consent_b_note( $order = null ) {

	if ( 'yes' !== get_option( 'ayudawp_euw_consent_b_note_enabled', 'no' ) || ayudawp_euw_consent_is_required( 'b', $order ) ) {
		return '';
	}

	$stored = trim( (string) get_option( 'ayudawp_euw_consent_b_note_text', '' ) );

	return '' !== $stored ? $stored : ayudawp_euw_consent_b_note_default_text();
}

/**
 * Whether a product (by ID) requires a given checkout consent type.
 *
 * Both consents are now derived from the canonical withdrawal status set
 * on the product (or inherited from its categories):
 *   - 'a' → required only when the status is 'art16m_digital'.
 *   - 'b' → required only when the status is 'art14_4a_service'.
 *
 * @param int    $product_id Product ID.
 * @param string $type       Consent type: 'a' or 'b'.
 * @return bool
 */
function ayudawp_euw_product_requires_consent( $product_id, $type ) {

	$product_id = absint( $product_id );
	$type       = ( 'a' === $type || 'b' === $type ) ? $type : '';

	if ( ! $product_id || '' === $type || ! function_exists( 'ayudawp_euw_get_product_withdrawal_status' ) ) {
		return false;
	}

	$status = ayudawp_euw_get_product_withdrawal_status( $product_id );

	if ( 'a' === $type ) {
		return 'art16m_digital' === $status;
	}

	return 'art14_4a_service' === $status;
}

/**
 * Whether the current cart contains at least one item requiring a consent type.
 *
 * @param string $type Consent type: 'a' or 'b'.
 * @return bool
 */
function ayudawp_euw_cart_requires_consent( $type ) {

	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return false;
	}

	foreach ( WC()->cart->get_cart() as $cart_item ) {

		$product_id   = isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0;
		$variation_id = isset( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0;

		if ( ayudawp_euw_product_requires_consent( $product_id, $type ) ) {
			return true;
		}

		if ( $variation_id && ayudawp_euw_product_requires_consent( $variation_id, $type ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Names of the products in the cart that a consent type covers.
 *
 * Shown under each checkbox and kept on the order with the consent, so the
 * customer and the shop can tell which purchase each one was about. A product
 * that is in the cart twice (two variations) is named once.
 *
 * @param string $type Consent type: 'a' or 'b'.
 * @return array<int, string> Product names, plain text.
 */
function ayudawp_euw_cart_consent_product_names( $type ) {

	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return array();
	}

	$names = array();

	foreach ( WC()->cart->get_cart() as $cart_item ) {

		$product_id   = isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0;
		$variation_id = isset( $cart_item['variation_id'] ) ? (int) $cart_item['variation_id'] : 0;

		if ( ! ayudawp_euw_product_requires_consent( $product_id, $type ) && ! ( $variation_id && ayudawp_euw_product_requires_consent( $variation_id, $type ) ) ) {
			continue;
		}

		$product = isset( $cart_item['data'] ) && is_object( $cart_item['data'] ) && method_exists( $cart_item['data'], 'get_name' )
			? $cart_item['data']
			: ( function_exists( 'wc_get_product' ) ? wc_get_product( $variation_id ? $variation_id : $product_id ) : null );

		$name = $product ? trim( wp_strip_all_tags( (string) $product->get_name() ) ) : '';

		if ( '' !== $name ) {
			$names[ $name ] = $name;
		}
	}

	return array_values( $names );
}

/**
 * Whether an order holds at least one line requiring a consent type.
 *
 * The order twin of ayudawp_euw_cart_requires_consent(), for the order payment
 * page: there the cart is whatever the customer has now, not what the order
 * holds.
 *
 * @param WC_Order|mixed $order Order.
 * @param string         $type  Consent type: 'a' or 'b'.
 * @return bool
 */
function ayudawp_euw_order_requires_consent( $order, $type ) {

	return array() !== ayudawp_euw_order_consent_lines( $order, $type );
}

/**
 * Names of the products in an order that a consent type covers.
 *
 * The order twin of ayudawp_euw_cart_consent_product_names(): the name of each
 * line as the order keeps it, which is what the order payment page lists.
 *
 * @param WC_Order|mixed $order Order.
 * @param string         $type  Consent type: 'a' or 'b'.
 * @return array<int, string> Product names, plain text.
 */
function ayudawp_euw_order_consent_product_names( $order, $type ) {

	$names = array();

	foreach ( ayudawp_euw_order_consent_lines( $order, $type ) as $item ) {

		$name = trim( wp_strip_all_tags( (string) $item->get_name() ) );

		if ( '' !== $name ) {
			$names[ $name ] = $name;
		}
	}

	return array_values( $names );
}

/**
 * The product lines of an order that a consent type covers.
 *
 * @param WC_Order|mixed $order Order.
 * @param string         $type  Consent type: 'a' or 'b'.
 * @return array<int, WC_Order_Item_Product> Matching lines.
 */
function ayudawp_euw_order_consent_lines( $order, $type ) {

	if ( ! is_object( $order ) || ! method_exists( $order, 'get_items' ) ) {
		return array();
	}

	$lines = array();

	foreach ( $order->get_items( 'line_item' ) as $item ) {

		if ( ! is_object( $item ) || ! method_exists( $item, 'get_product_id' ) ) {
			continue;
		}

		$product_id   = (int) $item->get_product_id();
		$variation_id = method_exists( $item, 'get_variation_id' ) ? (int) $item->get_variation_id() : 0;

		if ( ayudawp_euw_product_requires_consent( $product_id, $type ) || ( $variation_id && ayudawp_euw_product_requires_consent( $variation_id, $type ) ) ) {
			$lines[] = $item;
		}
	}

	return $lines;
}

/**
 * "Applies to: A, B and C", in the language of the screen.
 *
 * @param array<int, string> $names Product names.
 * @return string Plain text, not escaped. Empty without names.
 */
function ayudawp_euw_consent_products_line( $names ) {

	$names = array_values( array_filter( array_map( 'strval', (array) $names ) ) );

	if ( empty( $names ) ) {
		return '';
	}

	return sprintf(
		/* translators: %s: list of product names. */
		__( 'Applies to: %s', 'eu-withdrawal-compliance' ),
		wp_sprintf( '%l', $names )
	);
}

/**
 * Resolve the configured text for a consent type, falling back to the default.
 *
 * @param string $type Consent type: 'a' or 'b'.
 * @return string
 */
function ayudawp_euw_get_consent_text( $type ) {

	$type = ( 'a' === $type || 'b' === $type ) ? $type : '';

	if ( '' === $type ) {
		return '';
	}

	$stored  = (string) get_option( 'ayudawp_euw_consent_' . $type . '_text', '' );
	$default = ( 'a' === $type )
		? ayudawp_euw_consent_a_default_text()
		: ayudawp_euw_consent_b_default_text();

	return '' !== trim( $stored ) ? $stored : $default;
}

/**
 * The markup a consent text may keep, at checkout and wherever its snapshot is printed.
 *
 * The texts are written in the settings, by whoever manages the plugin, who on a
 * network is the administrator of a subsite and has no unfiltered_html.
 * wp_kses_post() keeps div, id and class, and that is enough for a core script
 * (tags-box.js) to run code on the screen of a withdrawal request, which a super
 * admin opens. So every output uses this short list, with no id, class or style.
 *
 * @return array Allowed elements and attributes for wp_kses().
 */
function ayudawp_euw_consent_allowed_html() {

	return array(
		'a'      => array(
			'href'   => array(),
			'target' => array(),
			'rel'    => array(),
		),
		'strong' => array(),
		'em'     => array(),
		'br'     => array(),
	);
}

/**
 * Whether a consent type is globally enabled in settings.
 *
 * @param string $type Consent type: 'a' or 'b'.
 * @return bool
 */
function ayudawp_euw_consent_is_enabled( $type ) {

	$type = ( 'a' === $type || 'b' === $type ) ? $type : '';

	if ( '' === $type ) {
		return false;
	}

	// Enabled by default — opt-out, not opt-in.
	$value = get_option( 'ayudawp_euw_consent_' . $type . '_enabled', 'yes' );

	return 'yes' === $value;
}

/**
 * Whether a consent type applies to the current checkout.
 *
 * Single gate for the three places that have to agree: the checkbox rendered,
 * the validation that demands it and the record written on the order. When they
 * disagree a consent is either shown and never recorded, or demanded and never
 * shown, so they all read this.
 *
 * @param string $type Consent type: 'a' or 'b'.
 * @return bool
 */
function ayudawp_euw_consent_applies( $type ) {

	$applies = ayudawp_euw_consent_is_enabled( $type ) && ayudawp_euw_cart_requires_consent( $type );

	/**
	 * Filters whether a checkout consent applies to the current cart.
	 *
	 * The default answer is "the consent is enabled in settings and the cart
	 * holds at least one product on the matching withdrawal status". Use this to
	 * decide per cart, customer or product what that rule cannot express, for
	 * example asking for the digital-content consent only above a given amount,
	 * or never asking a returning customer twice.
	 *
	 * Also asked on the order payment page, for an order that reaches it without
	 * the consent (created by an AI agent through UCP, or in the admin and sent
	 * to the customer). There the third argument is the order and the default
	 * answer is computed from its lines, not from the cart: read the order, not
	 * WC()->cart. Returning false there pays the order without the consent.
	 *
	 * @param bool          $applies Whether the consent applies.
	 * @param string        $type    Consent type: 'a' (Art. 16(m)) or 'b' (Art. 14(3)).
	 * @param WC_Order|null $order   The order on the order payment page; null at the checkout.
	 */
	return (bool) apply_filters( 'ayudawp_euw_consent_applies', $applies, $type, null );
}

/**
 * Whether a consent type must be ticked before the order can be placed.
 *
 * Type A is always required: the Article 16(m) exception exists only if the
 * consumer expressly consents, so an unticked box means the exception does not
 * apply and the order cannot claim it. Type B is optional by default, because
 * asking for early performance is the consumer's choice, but a shop whose
 * service always starts immediately (live sessions, bookings inside the
 * withdrawal window) can make it a condition of the sale.
 *
 * @param string        $type  Consent type: 'a' or 'b'.
 * @param WC_Order|null $order The order being paid on the order payment page; null at the checkout.
 * @return bool
 */
function ayudawp_euw_consent_is_required( $type, $order = null ) {

	$required = ( 'a' === $type )
		? true
		: ( 'yes' === get_option( 'ayudawp_euw_consent_b_required', 'no' ) );

	/**
	 * Filters whether a checkout consent is mandatory.
	 *
	 * @param bool          $required Whether the consent must be accepted.
	 * @param string        $type     Consent type: 'a' (Art. 16(m)) or 'b' (Art. 14(3)).
	 * @param WC_Order|null $order    The order on the order payment page; null at the checkout.
	 */
	return (bool) apply_filters( 'ayudawp_euw_consent_is_required', $required, $type, $order instanceof WC_Order ? $order : null );
}

/**
 * Error message shown when a required consent is left unticked.
 *
 * @param string $type Consent type: 'a' or 'b'.
 * @return string
 */
function ayudawp_euw_consent_error_message( $type ) {

	if ( 'a' === $type ) {
		return __( 'You must accept the digital content consent required to apply the withdrawal-right exception under Article 16(m) of Directive 2011/83/EU.', 'eu-withdrawal-compliance' );
	}

	return __( 'You must accept the early service start consent under Article 14(3) of Directive 2011/83/EU to place this order.', 'eu-withdrawal-compliance' );
}

/**
 * Where the consent checkboxes go at the checkout, as chosen in the settings.
 *
 * @return string 'button' (next to the Place order button, the default) or 'order_notes'.
 */
function ayudawp_euw_consent_location() {

	return 'order_notes' === get_option( 'ayudawp_euw_consent_location', 'button' ) ? 'order_notes' : 'button';
}

/**
 * Checkout hook that matches the location chosen in the settings.
 *
 * @return string Hook name.
 */
function ayudawp_euw_consent_location_hook() {

	return 'order_notes' === ayudawp_euw_consent_location() ? 'woocommerce_after_order_notes' : 'woocommerce_review_order_before_submit';
}

/**
 * Render the consent checkboxes inside the checkout form.
 *
 * The location is chosen in the settings (see `ayudawp_euw_register_consent_render()`).
 * By default it is the order review panel, next to the Place order button, which
 * every checkout renders. Page builders that split the checkout into modules
 * (Divi) render each module from the full checkout and hide what is not theirs
 * by CSS, and Divi's Shipping module hides `.woocommerce-additional-fields`,
 * which is where `woocommerce_after_order_notes` lands.
 *
 * WooCommerce renders the panel again on every `update_order_review` and the
 * fragment brings the checkbox once (a single hook, so it is not duplicated;
 * it was when the checkbox was attached to several hooks at once), and
 * `assets/js/checkout-consent.js` gives the tick back after `updated_checkout`.
 *
 * The static guard remains as a safety net against a hook that fires more than
 * once in the same request, which is what Divi does.
 */
function ayudawp_euw_checkout_render_consent_fields() {

	static $rendered = false;

	if ( $rendered ) {
		return;
	}

	$types = array_filter( array( 'a', 'b' ), 'ayudawp_euw_consent_applies' );

	if ( empty( $types ) ) {
		return;
	}

	$rendered = true;

	$rows = array();

	foreach ( $types as $type ) {
		$rows[ $type ] = array(
			'required' => ayudawp_euw_consent_is_required( $type ),
			'products' => ayudawp_euw_cart_consent_product_names( $type ),
			'note'     => ( 'b' === $type ) ? ayudawp_euw_consent_b_note() : '',
			'ticked'   => false,
		);
	}

	ayudawp_euw_render_consent_checkboxes( $rows );
}

/**
 * Print the consent checkboxes, at the checkout or on the order payment page.
 *
 * @param array<string, array{required: bool, products: array, note: string, ticked: bool}> $rows
 *        One row per consent type that applies ('a', 'b'), in that order.
 */
function ayudawp_euw_render_consent_checkboxes( $rows ) {

	$allowed_html = ayudawp_euw_consent_allowed_html();

	echo '<div class="ayudawp-euw-checkout-consents">';

	foreach ( $rows as $type => $row ) {

		$required = ! empty( $row['required'] );
		$field_id = 'ayudawp_euw_consent_' . $type;

		$classes = array( 'form-row', 'form-row-wide', 'ayudawp-euw-checkout-consent', 'ayudawp-euw-checkout-consent--' . $type );

		if ( $required ) {
			$classes[] = 'validate-required';
		}
		?>
		<p class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
			<label class="checkbox" for="<?php echo esc_attr( $field_id ); ?>">
				<input type="checkbox"
					id="<?php echo esc_attr( $field_id ); ?>"
					name="<?php echo esc_attr( $field_id ); ?>"
					value="1"
					class="input-checkbox"
					<?php echo esc_attr( $required ? 'required' : '' ); ?><?php checked( ! empty( $row['ticked'] ) ); ?>>
				<span class="ayudawp-euw-checkout-consent__text">
					<?php echo wp_kses( ayudawp_euw_get_consent_text( $type ), $allowed_html ); ?>
					<?php if ( $required ) : ?>
						<span class="required" aria-hidden="true">*</span>
					<?php endif; ?>
				</span>
			</label>
			<?php
			// Product names are written by whoever manages the shop, and this
			// panel is printed by a shortcode or a block: text, with inert brackets.
			$products_line = ayudawp_euw_consent_products_line( isset( $row['products'] ) ? $row['products'] : array() );

			if ( '' !== $products_line ) :
				?>
				<span class="ayudawp-euw-checkout-consent__products"><?php echo esc_html( ayudawp_euw_inert_brackets( $products_line ) ); ?></span>
			<?php endif; ?>
			<?php
			$note = isset( $row['note'] ) ? (string) $row['note'] : '';

			if ( '' !== $note ) :
				?>
				<span class="ayudawp-euw-checkout-consent__note"><?php echo esc_html( ayudawp_euw_inert_brackets( $note ) ); ?></span>
			<?php endif; ?>
		</p>
		<?php
	}

	echo '</div>';
}

/**
 * Hook the consent render at the checkout location.
 *
 * Registered on `wp_loaded` so a theme's functions.php (which loads after every
 * plugin) can still filter the location. Without a filter, both possible hooks
 * are attached and the setting is read only when one of them fires, that is,
 * only at the checkout: reading it on `wp_loaded` would cost a query on every
 * request of a site that never saved the settings and has no persistent object
 * cache. With the filter, the filter wins and receives the hook of the setting;
 * returning an empty string renders nothing.
 */
function ayudawp_euw_register_consent_render() {

	if ( has_filter( 'ayudawp_euw_consent_hook' ) ) {

		/**
		 * Filters the checkout hook where the consent checkboxes are rendered.
		 *
		 * @param string $hook Hook name. Receives the hook of the location chosen in the
		 *                     settings (`woocommerce_review_order_before_submit` or
		 *                     `woocommerce_after_order_notes`). Empty string to render nothing.
		 */
		$hook = (string) apply_filters( 'ayudawp_euw_consent_hook', ayudawp_euw_consent_location_hook() );

		if ( '' === $hook ) {
			return;
		}

		/**
		 * Filters the priority of the consent render on its checkout hook.
		 *
		 * @param int    $priority Hook priority.
		 * @param string $hook     Hook the render is attached to.
		 */
		$priority = (int) apply_filters( 'ayudawp_euw_consent_hook_priority', 10, $hook );

		add_action( $hook, 'ayudawp_euw_checkout_render_consent_fields', $priority );

		return;
	}

	foreach ( array( 'woocommerce_review_order_before_submit', 'woocommerce_after_order_notes' ) as $hook ) {

		/** This filter is documented above. */
		$priority = (int) apply_filters( 'ayudawp_euw_consent_hook_priority', 10, $hook );

		add_action( $hook, 'ayudawp_euw_render_consent_at_location', $priority );
	}
}
add_action( 'wp_loaded', 'ayudawp_euw_register_consent_render' );

/**
 * Render the consent checkboxes only on the hook chosen in the settings.
 */
function ayudawp_euw_render_consent_at_location() {

	if ( current_action() === ayudawp_euw_consent_location_hook() ) {
		ayudawp_euw_checkout_render_consent_fields();
	}
}

/**
 * Reject the checkout submission when the mandatory Type A consent is missing.
 *
 * Hooked to `woocommerce_after_checkout_validation` rather than the earlier
 * `woocommerce_checkout_process`. Both fire during the classic checkout
 * submission, but express gateways that render their own button (WooCommerce
 * PayPal Payments and similar smart buttons) run their pre-popup form check on
 * `woocommerce_after_checkout_validation` only; `woocommerce_checkout_process`
 * fires later, when the order is created after the PayPal window is approved.
 * Validating here makes the missing-consent error block the PayPal popup from
 * opening at all, instead of letting the customer through PayPal and rejecting
 * the order on return (the confusing flow reported with PayPal Payments). The
 * native "Place order" button keeps working, because this hook runs on that
 * submission too.
 */
function ayudawp_euw_checkout_validate_consents() {

	foreach ( array( 'a', 'b' ) as $type ) {

		if ( ! ayudawp_euw_consent_applies( $type ) || ! ayudawp_euw_consent_is_required( $type ) ) {
			continue;
		}

		if ( empty( $_POST[ 'ayudawp_euw_consent_' . $type ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the checkout nonce earlier on the same hook chain.

			wc_add_notice(
				esc_html( ayudawp_euw_consent_error_message( $type ) ),
				'error'
			);
		}
	}
}
add_action( 'woocommerce_after_checkout_validation', 'ayudawp_euw_checkout_validate_consents' );

/**
 * Persist consent metadata on the WC order in an HPOS-safe way.
 *
 * @param WC_Order $order WooCommerce order.
 * @param array    $data  Posted checkout data (unused).
 */
function ayudawp_euw_checkout_save_consents( $order, $data ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found

	if ( ! $order instanceof WC_Order ) {
		return;
	}

	$context = ayudawp_euw_consent_request_context();

	$types = array( 'a', 'b' );

	foreach ( $types as $type ) {

		if ( ! ayudawp_euw_consent_applies( $type ) ) {
			continue;
		}

		$accepted = ! empty( $_POST[ 'ayudawp_euw_consent_' . $type ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the checkout nonce earlier in the request lifecycle.

		ayudawp_euw_write_consent_record( $order, $type, $accepted, ayudawp_euw_cart_consent_product_names( $type ), $context );
	}

	$order->save();
}
add_action( 'woocommerce_checkout_create_order', 'ayudawp_euw_checkout_save_consents', 10, 2 );

/**
 * When and from where the current request gives its consents.
 *
 * Read once per request, so both consents of one order carry the same moment.
 * The IP comes from the plugin's resolver (the connection address, with the
 * address a proxy header declares kept apart and never trusted), and the user
 * agent is stored as proof only, never to decide anything.
 *
 * @return array{timestamp: string, ip: string, forwarded: string, ua: string}
 */
function ayudawp_euw_consent_request_context() {

	return array(
		'timestamp' => gmdate( 'c' ),
		'ip'        => function_exists( 'ayudawp_euw_get_user_ip' ) ? ayudawp_euw_get_user_ip() : '',
		'forwarded' => function_exists( 'ayudawp_euw_get_forwarded_ip' ) ? ayudawp_euw_get_forwarded_ip() : '',
		'ua'        => isset( $_SERVER['HTTP_USER_AGENT'] )
			? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) )
			: '',
	);
}

/**
 * Write the record of one consent on an order, without saving it.
 *
 * The same keys whether the consent was given at the checkout or on the order
 * payment page, so the emails, My account, the admin screens and the digital
 * content exception read both alike. Only a consent given on the order payment
 * page adds where it was given; a record without it comes from the checkout.
 *
 * @param WC_Order $order    Order.
 * @param string   $type     Consent type: 'a' or 'b'.
 * @param bool     $accepted Whether the box was ticked.
 * @param array    $products Names of the products it covers, plain text.
 * @param array    $context  From ayudawp_euw_consent_request_context().
 * @param string   $where    Empty at the checkout, 'order_pay' on the order payment page.
 */
function ayudawp_euw_write_consent_record( $order, $type, $accepted, $products, $context, $where = '' ) {

	$prefix = '_ayudawp_euw_consent_' . $type . '_';

	$order->update_meta_data( $prefix . 'accepted', $accepted ? 'yes' : 'no' );
	$order->update_meta_data( $prefix . 'text', ayudawp_euw_get_consent_text( $type ) );
	$order->update_meta_data( $prefix . 'products', array_values( (array) $products ) );
	$order->update_meta_data( $prefix . 'timestamp', $context['timestamp'] );
	$order->update_meta_data( $prefix . 'ip', $context['ip'] );

	if ( '' !== $context['forwarded'] ) {
		$order->update_meta_data( $prefix . 'ip_forwarded', $context['forwarded'] );
	}
	$order->update_meta_data( $prefix . 'ua', $context['ua'] );

	if ( '' !== $where ) {
		$order->update_meta_data( $prefix . 'where', $where );
	}
}

/**
 * The style of the two lines under a checkbox (the products it covers and the
 * optional note of Type B): too little for a stylesheet of their own.
 *
 * @return string CSS.
 */
function ayudawp_euw_consent_inline_css() {

	return '.ayudawp-euw-checkout-consent .ayudawp-euw-checkout-consent__products,.ayudawp-euw-checkout-consent .ayudawp-euw-checkout-consent__note{display:block;margin-top:.3em;font-size:.9em;opacity:.85}';
}

