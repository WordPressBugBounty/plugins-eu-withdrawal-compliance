<?php
/**
 * Confirmation of the checkout consents, for the customer.
 *
 * Since the Omnibus Directive, the exceptions that rest on a checkout consent
 * need the trader to confirm that consent on a durable medium: Article 8(7)(b)
 * of Directive 2011/83/EU, which Article 16(m)(iii) makes a condition of the
 * digital-content exception (TRLGDCU 98.7.b and 103.m 3.º in Spain). Without
 * it, a customer who withdraws owes nothing for the content (Article
 * 14(4)(b)(iii); TRLGDCU 108.5.b 3.º).
 *
 * The consents are stored on the order at checkout (functions-checkout-consent.php)
 * with the exact text shown and the moment they were given. This module sends
 * them back to the customer: in the WooCommerce order emails, and on the order
 * screens of My Account and the thank-you page.
 *
 * It does not hang off the withdrawal notice. An order that holds only
 * excluded products gets no withdrawal notice, and those orders (digital
 * content only) are the ones that need this confirmation the most.
 *
 * @package AyudaWP_EU_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The consents the customer accepted on an order, as stored at checkout.
 *
 * A declined consent is left out: there is nothing to confirm, and the shop
 * cannot rely on it. The text is the snapshot taken when the order was placed,
 * in the language of that checkout, never the current setting.
 *
 * @param WC_Order|mixed $order Order.
 * @return array<int, array{type: string, label: string, text: string, time: int}> Accepted consents, A first.
 */
function ayudawp_euw_get_accepted_consents( $order ) {

	if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
		return array();
	}

	$labels = array(
		'a' => __( 'Digital content', 'eu-withdrawal-compliance' ),
		'b' => __( 'Service started within the withdrawal period', 'eu-withdrawal-compliance' ),
	);

	$consents = array();

	foreach ( $labels as $type => $label ) {

		if ( 'yes' !== $order->get_meta( '_ayudawp_euw_consent_' . $type . '_accepted', true ) ) {
			continue;
		}

		$text = $order->get_meta( '_ayudawp_euw_consent_' . $type . '_text', true );

		if ( ! is_string( $text ) || '' === trim( $text ) ) {
			continue;
		}

		// Written with gmdate( 'c' ), so strtotime() reads it as UTC.
		$stamp = $order->get_meta( '_ayudawp_euw_consent_' . $type . '_timestamp', true );
		$time  = is_string( $stamp ) ? strtotime( $stamp ) : false;

		// Kept since 2.5.1; older orders have no list and show none.
		$products = $order->get_meta( '_ayudawp_euw_consent_' . $type . '_products', true );

		$consents[] = array(
			'type'     => $type,
			'label'    => $label,
			'text'     => $text,
			'time'     => ( false === $time ) ? 0 : (int) $time,
			'products' => is_array( $products ) ? array_values( array_filter( array_map( 'strval', $products ) ) ) : array(),
		);
	}

	return $consents;
}

/**
 * Every checkout consent recorded on an order, given or not.
 *
 * For the shop's screens: the order and the withdrawal request show what was
 * asked, what the customer answered and when. A consent never asked leaves no
 * meta and is left out.
 *
 * @param WC_Order|mixed $order Order.
 * @return array<int, array> Each with type, label, given (bool), text, timestamp
 *                           (as stored), products, ip, forwarded, ua and where
 *                           ('order_pay' for the order payment page, empty for
 *                           the checkout).
 */
function ayudawp_euw_get_order_consent_records( $order ) {

	if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
		return array();
	}

	$labels = array(
		'a' => __( 'Digital content', 'eu-withdrawal-compliance' ),
		'b' => __( 'Service started within the withdrawal period', 'eu-withdrawal-compliance' ),
	);

	$records = array();

	foreach ( $labels as $type => $label ) {

		$prefix   = '_ayudawp_euw_consent_' . $type . '_';
		$accepted = (string) $order->get_meta( $prefix . 'accepted', true );
		$text     = (string) $order->get_meta( $prefix . 'text', true );
		$stamp    = (string) $order->get_meta( $prefix . 'timestamp', true );

		if ( '' === $accepted && '' === $text && '' === $stamp ) {
			continue;
		}

		$products = $order->get_meta( $prefix . 'products', true );

		$records[] = array(
			'type'      => $type,
			'label'     => $label,
			'given'     => ( 'yes' === $accepted ),
			'text'      => $text,
			'timestamp' => $stamp,
			'products'  => is_array( $products ) ? array_values( array_filter( array_map( 'strval', $products ) ) ) : array(),
			'ip'        => (string) $order->get_meta( $prefix . 'ip', true ),
			'forwarded' => (string) $order->get_meta( $prefix . 'ip_forwarded', true ),
			'ua'        => (string) $order->get_meta( $prefix . 'ua', true ),
			'where'     => (string) $order->get_meta( $prefix . 'where', true ),
		);
	}

	return $records;
}

/**
 * "Accepted on <date> at <time>", in the shop's time zone and formats.
 *
 * The time zone abbreviation goes with it, because the customer may live in
 * another one and the email is kept as proof.
 *
 * @param int $time Unix timestamp. 0 when the order did not record one.
 * @return string Line to print, or an empty string.
 */
function ayudawp_euw_consent_time_line( $time ) {

	if ( $time <= 0 ) {
		return '';
	}

	return sprintf(
		/* translators: 1: date, 2: time with its time zone, both in the shop's formats. */
		__( 'Accepted on %1$s at %2$s', 'eu-withdrawal-compliance' ),
		wp_date( (string) get_option( 'date_format' ), $time ),
		wp_date( trim( (string) get_option( 'time_format' ) . ' T' ), $time )
	);
}

/**
 * The consent text between quotation marks, not escaped.
 *
 * The quotation marks are translatable, so each language uses its own. Every
 * caller escapes the result where it prints it: with wp_kses() and
 * ayudawp_euw_consent_allowed_html() in HTML, because the text is written in
 * the settings by whoever manages the plugin, who on a network is the
 * administrator of a subsite and has no unfiltered_html; and with wp_kses()
 * and no allowed tags in plain text.
 *
 * @param string $text Stored consent text.
 * @return string Quoted text, not escaped.
 */
function ayudawp_euw_consent_quote( $text ) {

	return sprintf(
		/* translators: %s: text of a consent checkbox, as the customer accepted it. Use the quotation marks of your language. */
		_x( '“%s”', 'consent text in quotation marks', 'eu-withdrawal-compliance' ),
		$text
	);
}

/**
 * WooCommerce emails that carry the confirmation.
 *
 * A fixed list, not the statuses ticked in "Show withdrawal option for": the
 * confirmation is owed for every order with an accepted consent, whatever the
 * shop decided about the withdrawal button. These are the emails a customer
 * gets for a placed order, so one of them always goes out.
 *
 * @return array<int, string> Email IDs.
 */
function ayudawp_euw_get_consent_email_ids() {

	$email_ids = array(
		'customer_on_hold_order',
		'customer_processing_order',
		'customer_completed_order',
		'customer_invoice',
	);

	/**
	 * Filter the WooCommerce emails that confirm the checkout consents.
	 *
	 * @param array $email_ids Email IDs.
	 */
	return (array) apply_filters( 'ayudawp_euw_consent_email_ids', $email_ids );
}

/**
 * Print the confirmation of the consents in a WooCommerce email.
 *
 * Before the withdrawal notice (priority 20), right after the order table.
 *
 * @param object $order         WC_Order instance.
 * @param bool   $sent_to_admin Whether the email is going to the admin.
 * @param bool   $plain_text    Whether the email is plain text.
 * @param object $email         WC_Email instance.
 */
function ayudawp_euw_email_consent_confirmation( $order, $sent_to_admin, $plain_text, $email ) {

	if ( $sent_to_admin ) {
		return;
	}

	$email_id = isset( $email->id ) ? $email->id : '';

	if ( ! in_array( $email_id, ayudawp_euw_get_consent_email_ids(), true ) ) {
		return;
	}

	$consents = ayudawp_euw_get_accepted_consents( $order );

	if ( empty( $consents ) ) {
		return;
	}

	if ( $plain_text ) {

		// wp_kses() with no allowed tags, not esc_html(): see the same choice in
		// ayudawp_euw_inject_email_notice().
		echo "\n\n----------\n";
		echo wp_kses( __( 'Confirmation of your consent', 'eu-withdrawal-compliance' ), array() ) . "\n";
		echo wp_kses( __( 'Please keep this email. It confirms what you agreed to when you placed this order.', 'eu-withdrawal-compliance' ), array() ) . "\n";

		foreach ( $consents as $consent ) {
			echo "\n" . wp_kses( $consent['label'], array() ) . "\n";

			$products_line = ayudawp_euw_consent_products_line( $consent['products'] );

			if ( '' !== $products_line ) {
				echo wp_kses( $products_line, array() ) . "\n";
			}

			echo wp_kses( ayudawp_euw_consent_quote( $consent['text'] ), array() ) . "\n";

			$time_line = ayudawp_euw_consent_time_line( $consent['time'] );

			if ( '' !== $time_line ) {
				echo wp_kses( $time_line, array() ) . "\n";
			}
		}

		return;
	}

	?>
	<div style="margin: 0 0 24px;">
		<h2><?php esc_html_e( 'Confirmation of your consent', 'eu-withdrawal-compliance' ); ?></h2>
		<p><?php esc_html_e( 'Please keep this email. It confirms what you agreed to when you placed this order.', 'eu-withdrawal-compliance' ); ?></p>
		<?php foreach ( $consents as $consent ) : ?>
			<p style="margin-bottom: 4px;"><strong><?php echo esc_html( $consent['label'] ); ?></strong></p>
			<?php $products_line = ayudawp_euw_consent_products_line( $consent['products'] ); ?>
			<?php if ( '' !== $products_line ) : ?>
				<p style="margin-bottom: 4px;"><?php echo esc_html( $products_line ); ?></p>
			<?php endif; ?>
			<p style="margin-bottom: 6px; font-style: italic;"><?php echo wp_kses( ayudawp_euw_consent_quote( $consent['text'] ), ayudawp_euw_consent_allowed_html() ); ?></p>
			<?php $time_line = ayudawp_euw_consent_time_line( $consent['time'] ); ?>
			<?php if ( '' !== $time_line ) : ?>
				<p style="margin-bottom: 18px; color: #636363;"><?php echo esc_html( $time_line ); ?></p>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
	<?php
}
add_action( 'woocommerce_email_after_order_table', 'ayudawp_euw_email_consent_confirmation', 15, 4 );

/**
 * The state of the checkout consents, in the new order email of the shop.
 *
 * The shop gets the new order email before any request exists, so what the
 * customer agreed to is there from the first moment. A short summary, with no
 * consent text, IP or user agent: the full record is on the order screen
 * (ayudawp_euw_render_metabox_checkout_consents() shows the same for a request).
 *
 * @param object $order         WC_Order instance.
 * @param bool   $sent_to_admin Whether the email is going to the admin.
 * @param bool   $plain_text    Whether the email is plain text.
 * @param object $email         WC_Email instance.
 */
function ayudawp_euw_email_consent_summary_for_shop( $order, $sent_to_admin, $plain_text, $email ) {

	if ( ! $sent_to_admin ) {
		return;
	}

	if ( ! is_object( $email ) || ! isset( $email->id ) || 'new_order' !== $email->id ) {
		return;
	}

	$records = ayudawp_euw_get_order_consent_records( $order );

	if ( empty( $records ) ) {
		return;
	}

	$lines = array();

	foreach ( $records as $record ) {

		$products_line = ayudawp_euw_consent_products_line( $record['products'] );
		$stamp         = ayudawp_euw_format_datetime( $record['timestamp'] );

		if ( ! $record['given'] ) {
			/* translators: %s: name of a checkout consent. */
			$state = sprintf( __( '%s: not given', 'eu-withdrawal-compliance' ), $record['label'] );
		} elseif ( '' !== $stamp ) {
			/* translators: 1: name of a checkout consent, 2: date and time it was given. */
			$state = sprintf( __( '%1$s: given on %2$s', 'eu-withdrawal-compliance' ), $record['label'], $stamp );
		} else {
			/* translators: %s: name of a checkout consent. */
			$state = sprintf( __( '%s: given', 'eu-withdrawal-compliance' ), $record['label'] );
		}

		$note = '';

		if ( 'b' === $record['type'] && ! $record['given'] ) {
			$note = __( 'The customer has not asked for the service to start before the withdrawal period ends.', 'eu-withdrawal-compliance' );
		}

		$lines[] = array(
			'state'    => $state,
			'products' => $products_line,
			'note'     => $note,
		);
	}

	if ( $plain_text ) {

		// wp_kses() with no allowed tags, not esc_html(): see the same choice in
		// ayudawp_euw_inject_email_notice().
		echo "\n\n----------\n";
		echo wp_kses( __( 'Withdrawal consent', 'eu-withdrawal-compliance' ), array() ) . "\n";

		foreach ( $lines as $line ) {
			echo "\n" . wp_kses( $line['state'], array() ) . "\n";

			if ( '' !== $line['products'] ) {
				echo wp_kses( $line['products'], array() ) . "\n";
			}

			if ( '' !== $line['note'] ) {
				echo wp_kses( $line['note'], array() ) . "\n";
			}
		}

		echo "\n" . wp_kses( __( 'The full record, with the text the customer saw, is on the order screen.', 'eu-withdrawal-compliance' ), array() ) . "\n";

		return;
	}

	?>
	<div style="margin: 0 0 24px;">
		<h2><?php esc_html_e( 'Withdrawal consent', 'eu-withdrawal-compliance' ); ?></h2>
		<?php foreach ( $lines as $line ) : ?>
			<p style="margin-bottom: 4px;"><strong><?php echo esc_html( $line['state'] ); ?></strong></p>
			<?php if ( '' !== $line['products'] ) : ?>
				<p style="margin-bottom: 4px;"><?php echo esc_html( $line['products'] ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== $line['note'] ) : ?>
				<p style="margin-bottom: 4px;"><?php echo esc_html( $line['note'] ); ?></p>
			<?php endif; ?>
		<?php endforeach; ?>
		<p style="margin-bottom: 18px; color: #636363;"><?php esc_html_e( 'The full record, with the text the customer saw, is on the order screen.', 'eu-withdrawal-compliance' ); ?></p>
	</div>
	<?php
}
add_action( 'woocommerce_email_after_order_table', 'ayudawp_euw_email_consent_summary_for_shop', 15, 4 );

/**
 * Print the confirmation of the consents on the order screens of the shop.
 *
 * The order view in My Account and the thank-you page, classic and block
 * (the Order Confirmation block fires the same hook). WooCommerce only shows
 * those screens to the owner of the order, or to whoever holds its order key.
 *
 * @param WC_Order|mixed $order Order.
 */
function ayudawp_euw_account_consent_confirmation( $order ) {

	$consents = ayudawp_euw_get_accepted_consents( $order );

	if ( empty( $consents ) ) {
		return;
	}

	// Enqueued here so the stylesheet only loads where there is something to
	// show; WordPress prints a late style in the footer.
	wp_enqueue_style(
		'ayudawp-euw-consent-confirmation',
		AYUDAWP_EUW_URL . 'assets/css/consent-confirmation.css',
		array(),
		AYUDAWP_EUW_VERSION
	);

	?>
	<section class="ayudawp-euw-consents">
		<h2 class="ayudawp-euw-consents__title"><?php esc_html_e( 'Confirmation of your consent', 'eu-withdrawal-compliance' ); ?></h2>
		<p class="ayudawp-euw-consents__intro"><?php esc_html_e( 'What you agreed to when you placed this order. We also sent it to you by email.', 'eu-withdrawal-compliance' ); ?></p>
		<div class="ayudawp-euw-consents__list">
			<?php foreach ( $consents as $consent ) : ?>
				<div class="ayudawp-euw-consents__item">
					<p class="ayudawp-euw-consents__label"><?php echo esc_html( $consent['label'] ); ?></p>
					<?php $products_line = ayudawp_euw_consent_products_line( $consent['products'] ); ?>
					<?php if ( '' !== $products_line ) : ?>
						<p class="ayudawp-euw-consents__products"><?php echo esc_html( ayudawp_euw_inert_brackets( $products_line ) ); ?></p>
					<?php endif; ?>
					<p class="ayudawp-euw-consents__text"><?php echo wp_kses( ayudawp_euw_consent_quote( $consent['text'] ), ayudawp_euw_consent_allowed_html() ); ?></p>
					<?php $time_line = ayudawp_euw_consent_time_line( $consent['time'] ); ?>
					<?php if ( '' !== $time_line ) : ?>
						<p class="ayudawp-euw-consents__time"><?php echo esc_html( $time_line ); ?></p>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}
add_action( 'woocommerce_order_details_after_order_table', 'ayudawp_euw_account_consent_confirmation', 5 );
