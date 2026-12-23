<?php
/**
 * Admin: detail and status metaboxes plus status transition lifecycle.
 *
 * @package AyudaWP_EU_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add metabox with full request details.
 */
function ayudawp_euw_register_metabox() {

	add_meta_box(
		'ayudawp_euw_details',
		__( 'Withdrawal request details', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_metabox_content',
		'ayudawp_withdrawal',
		'normal',
		'high'
	);

	add_meta_box(
		'ayudawp_euw_status',
		__( 'Status', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_metabox_status',
		'ayudawp_withdrawal',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'ayudawp_euw_register_metabox' );

/**
 * Say which rejected request this one contests, with a link to it.
 *
 * @param int $post_id Withdrawal request ID.
 */
function ayudawp_euw_render_metabox_contest_notice( $post_id ) {

	$contested = absint( get_post_meta( $post_id, '_ayudawp_euw_contests', true ) );

	if ( ! $contested || 'ayudawp_withdrawal' !== get_post_type( $contested ) ) {
		return;
	}

	$changed = (string) get_post_meta( $contested, '_ayudawp_euw_status_changed_at', true );
	$link    = get_edit_post_link( $contested );
	$label   = sprintf(
		/* translators: %d: ID of the withdrawal request. */
		__( 'request #%d', 'eu-withdrawal-compliance' ),
		$contested
	);

	echo '<div class="notice notice-info inline"><p>';

	printf(
		/* translators: 1: the earlier request, as a link, 2: date it was rejected. */
		esc_html__( 'The customer contests the rejection of %1$s, decided on %2$s.', 'eu-withdrawal-compliance' ),
		$link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $label ) . '</a>' : esc_html( $label ),
		esc_html( '' !== $changed ? ayudawp_euw_format_datetime( $changed ) : '—' )
	);

	echo '</p></div>';
}

/**
 * Render the details metabox.
 *
 * @param WP_Post $post Current post.
 */
function ayudawp_euw_metabox_content( $post ) {

	ayudawp_euw_render_metabox_unverified_notice( (int) $post->ID );

	ayudawp_euw_render_metabox_contest_notice( (int) $post->ID );

	$fields = array(
		'name'         => array(
			'label' => __( 'Customer name', 'eu-withdrawal-compliance' ),
			'meta'  => '_ayudawp_euw_name',
		),
		'email'        => array(
			'label' => __( 'Email', 'eu-withdrawal-compliance' ),
			'meta'  => '_ayudawp_euw_email',
		),
		'order'        => array(
			'label' => __( 'Order number', 'eu-withdrawal-compliance' ),
			'meta'  => '_ayudawp_euw_order',
		),
		'order_date'   => array(
			'label' => __( 'Order date', 'eu-withdrawal-compliance' ),
			'meta'  => '_ayudawp_euw_order_date',
		),
		'scope'        => array(
			'label' => __( 'Scope', 'eu-withdrawal-compliance' ),
			'meta'  => '_ayudawp_euw_scope',
		),
		'submitted_at' => array(
			'label' => __( 'Submitted', 'eu-withdrawal-compliance' ),
			'meta'  => '_ayudawp_euw_submitted_at',
		),
		'changed_at'   => array(
			'label' => __( 'Status changed', 'eu-withdrawal-compliance' ),
			'meta'  => '_ayudawp_euw_status_changed_at',
		),
		'receipt_hash' => array(
			'label' => __( 'Receipt hash (SHA-256)', 'eu-withdrawal-compliance' ),
			'meta'  => '_ayudawp_euw_receipt_hash',
		),
		'ip'           => array(
			'label' => __( 'IP address', 'eu-withdrawal-compliance' ),
			'meta'  => '_ayudawp_euw_ip',
		),
		'ip_forwarded' => array(
			'label' => __( 'Forwarded IP (declared by a proxy header, not verified)', 'eu-withdrawal-compliance' ),
			'meta'  => '_ayudawp_euw_ip_forwarded',
		),
		'user_agent'   => array(
			'label' => __( 'User agent', 'eu-withdrawal-compliance' ),
			'meta'  => '_ayudawp_euw_user_agent',
		),
	);

	echo '<table class="ayudawp-euw-meta-table"><tbody>';

	foreach ( $fields as $key => $field ) {
		$value = get_post_meta( $post->ID, $field['meta'], true );

		if ( 'scope' === $key ) {
			$value = ( 'partial' === $value )
				? __( 'Partial', 'eu-withdrawal-compliance' )
				: __( 'Full', 'eu-withdrawal-compliance' );
		}

		// Dates in the site's format and time zone; the stored UTC value stays
		// in the datetime attribute and in the CSV export.
		if ( in_array( $key, array( 'submitted_at', 'changed_at' ), true ) ) {

			if ( '' === $value ) {
				echo '<tr><th scope="row">' . esc_html( $field['label'] ) . '</th><td>—</td></tr>';
				continue;
			}

			printf(
				'<tr><th scope="row">%1$s</th><td><time datetime="%2$s">%3$s</time></td></tr>',
				esc_html( $field['label'] ),
				esc_attr( gmdate( 'c', (int) strtotime( $value . ' UTC' ) ) ),
				esc_html( ayudawp_euw_format_datetime( $value ) )
			);
			continue;
		}

		if ( 'order_date' === $key ) {
			$value = ayudawp_euw_format_order_date( $value );
		}

		// Only stored when a proxy header declared another address.
		if ( 'ip_forwarded' === $key && '' === $value ) {
			continue;
		}

		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html( $field['label'] ),
			esc_html( $value )
		);
	}

	echo '</tbody></table>';

	$excluded_items = get_post_meta( $post->ID, '_ayudawp_euw_excluded_items', true );

	if ( is_array( $excluded_items ) && ! empty( $excluded_items ) ) {
		echo '<h4>' . esc_html__( 'Article 16 exclusions detected in this order', 'eu-withdrawal-compliance' ) . '</h4>';
		echo '<ul class="ayudawp-euw-excluded-items">';
		foreach ( $excluded_items as $item ) {
			$name     = isset( $item['name'] ) ? (string) $item['name'] : '';
			$quantity = isset( $item['quantity'] ) ? (int) $item['quantity'] : 1;
			printf(
				'<li>%1$s × %2$d</li>',
				esc_html( $name ),
				esc_html( $quantity )
			);
		}
		echo '</ul>';
		echo '<p class="description">' . esc_html__( 'These items were flagged as excluded from the right of withdrawal at the time the request was submitted. Review manually before accepting or rejecting; a partial withdrawal over the rest of the order may still be valid.', 'eu-withdrawal-compliance' ) . '</p>';
	}

	ayudawp_euw_render_metabox_digital_supply( (int) $post->ID );

	echo '<h4>' . esc_html__( 'Additional information', 'eu-withdrawal-compliance' ) . '</h4>';
	echo '<div class="ayudawp-euw-details">';
	// Plain text typed by the customer. Requests stored up to 2.4.2 can hold real
	// tags (kses turned "< div" into "<div>" on save), so the content is always
	// escaped here and only the paragraphs and line breaks are added back.
	echo wp_kses( wpautop( esc_html( $post->post_content ) ), array( 'p' => array(), 'br' => array() ) );
	echo '</div>';

	ayudawp_euw_render_metabox_checkout_consents( (int) $post->ID );

	ayudawp_euw_render_metabox_consumer_declaration( (int) $post->ID );

	ayudawp_euw_render_metabox_marks( (int) $post->ID );
}

/**
 * Where the supply of the digital content of the order stands.
 *
 * The exception for digital content needs the supply to have begun, and the
 * request screen is where the shop decides. Shown only for a request linked to a
 * verified order that has digital content. The data is read from the order now,
 * so it can differ from what it was when the request was sent. No IP address is
 * shown: the consents section below has the full record.
 *
 * @param int $post_id Withdrawal CPT ID.
 */
function ayudawp_euw_render_metabox_digital_supply( $post_id ) {

	$wc_order_id = absint( get_post_meta( $post_id, '_ayudawp_euw_wc_order_id', true ) );

	if ( ! $wc_order_id || ! function_exists( 'wc_get_order' ) ) {
		return;
	}

	$order = wc_get_order( $wc_order_id );

	if ( ! $order instanceof WC_Order ) {
		return;
	}

	$rows = ayudawp_euw_get_order_digital_supply( $order );

	if ( empty( $rows ) ) {
		return;
	}

	$paid_on = '';
	$date    = method_exists( $order, 'get_date_paid' ) ? $order->get_date_paid() : null;

	if ( is_object( $date ) && method_exists( $date, 'getTimestamp' ) && $date->getTimestamp() > 0 ) {
		$paid_on = ayudawp_euw_format_datetime( gmdate( 'Y-m-d H:i:s', (int) $date->getTimestamp() ) );
	}

	echo '<h4>' . esc_html__( 'Supply of digital content', 'eu-withdrawal-compliance' ) . '</h4>';
	echo '<table class="widefat striped ayudawp-euw-supply"><thead><tr>';
	echo '<th scope="col">' . esc_html__( 'Product', 'eu-withdrawal-compliance' ) . '</th>';
	echo '<th scope="col">' . esc_html__( 'Supply started', 'eu-withdrawal-compliance' ) . '</th>';
	echo '<th scope="col">' . esc_html__( 'Details', 'eu-withdrawal-compliance' ) . '</th>';
	echo '</tr></thead><tbody>';

	foreach ( $rows as $row ) {

		$count = (int) $row['count'];

		if ( ! $row['downloadable'] ) {

			$detail = __( 'No files to download, so WooCommerce does not record the access.', 'eu-withdrawal-compliance' );

			if ( '' !== $paid_on ) {
				/* translators: %s: date and time the order was paid. */
				$detail .= ' ' . sprintf( __( 'Order paid on %s.', 'eu-withdrawal-compliance' ), $paid_on );
			} elseif ( ! ayudawp_euw_order_is_paid( $order ) ) {
				$detail .= ' ' . __( 'The order has not been paid.', 'eu-withdrawal-compliance' );
			}
		} elseif ( $count > 0 && (int) $row['first'] > 0 ) {

			$detail = sprintf(
				/* translators: 1: number of downloads, 2: date and time of the first one. */
				_n( 'Downloaded %1$s time. First download: %2$s', 'Downloaded %1$s times. First download: %2$s', $count, 'eu-withdrawal-compliance' ),
				number_format_i18n( $count ),
				ayudawp_euw_format_datetime( gmdate( 'Y-m-d H:i:s', (int) $row['first'] ) )
			);
		} elseif ( $count > 0 ) {

			$detail = sprintf(
				/* translators: %s: number of downloads. */
				_n( 'Downloaded %s time. WooCommerce has no date for the first download.', 'Downloaded %s times. WooCommerce has no date for the first download.', $count, 'eu-withdrawal-compliance' ),
				number_format_i18n( $count )
			);
		} else {
			$detail = __( 'Not downloaded yet.', 'eu-withdrawal-compliance' );
		}

		printf(
			'<tr><td>%1$s</td><td>%2$s</td><td>%3$s</td></tr>',
			esc_html( sprintf( '%1$s × %2$d', $row['name'], (int) $row['quantity'] ) ),
			esc_html(
				$row['started']
					? _x( 'Yes', 'supply of digital content has started', 'eu-withdrawal-compliance' )
					: _x( 'No', 'supply of digital content has started', 'eu-withdrawal-compliance' )
			),
			esc_html( $detail )
		);
	}

	echo '</tbody></table>';
	echo '<p class="description">' . esc_html__( 'Current data from the order, which may have changed since the request was sent. The exception also needs the consent to digital content given at checkout.', 'eu-withdrawal-compliance' ) . '</p>';
}

/**
 * The marks of a request: what the shop may want to check before deciding.
 *
 * Saved when the request was sent and never shown to the customer: a company
 * in the billing address of the order, and a request sent after the approximate
 * withdrawal period. Neither one blocks the request.
 *
 * @param int $post_id Withdrawal CPT ID.
 */
function ayudawp_euw_render_metabox_marks( $post_id ) {

	$company = (string) get_post_meta( $post_id, '_ayudawp_euw_billing_company', true );

	if ( '' !== $company ) {
		?>
		<div class="ayudawp-euw-mark-box">
			<p><span class="ayudawp-euw-mark ayudawp-euw-mark-company"><?php esc_html_e( 'Company in billing', 'eu-withdrawal-compliance' ); ?></span></p>
			<p><?php echo esc_html( ayudawp_euw_company_mark_line( $company ) ); ?></p>
			<p class="description"><?php esc_html_e( 'For your information only. It does not block the request, and the customer does not see it.', 'eu-withdrawal-compliance' ); ?></p>
		</div>
		<?php
	}

	$late = ayudawp_euw_get_late_mark( $post_id );

	if ( empty( $late ) ) {
		return;
	}
	?>
	<div class="ayudawp-euw-mark-box">
		<p><span class="ayudawp-euw-mark ayudawp-euw-mark-late"><?php esc_html_e( 'Check deadline', 'eu-withdrawal-compliance' ); ?></span></p>
		<p><?php echo esc_html( ayudawp_euw_late_mark_line( $late ) ); ?></p>
		<p class="description">
			<?php
			$base_date = wp_date( (string) get_option( 'date_format' ), $late['base'] );

			if ( 'completion_date' === $late['basis'] ) {
				/* translators: %s: date. */
				echo esc_html( sprintf( __( 'Counted from the date the order was completed: %s.', 'eu-withdrawal-compliance' ), $base_date ) );
			} elseif ( 'order_date_fallback' === $late['basis'] ) {
				/* translators: %s: date. */
				echo esc_html( sprintf( __( 'The order has no completion date, so the period was counted from the date the order was placed: %s.', 'eu-withdrawal-compliance' ), $base_date ) );
			} else {
				/* translators: %s: date. */
				echo esc_html( sprintf( __( 'Counted from the date the order was placed: %s.', 'eu-withdrawal-compliance' ), $base_date ) );
			}

			if ( $late['grace'] > 0 ) {
				echo ' ' . esc_html(
					sprintf(
						/* translators: %d: number of days. */
						_n( 'It includes the %d extra day set in the deadline settings.', 'It includes the %d extra days set in the deadline settings.', $late['grace'], 'eu-withdrawal-compliance' ),
						$late['grace']
					)
				);
			}
			?>
		</p>
		<p class="description"><?php esc_html_e( 'For goods, the period starts when the customer receives them, which may be later. Check it before deciding.', 'eu-withdrawal-compliance' ); ?></p>
	</div>
	<?php
}

/**
 * The deadline mark saved on a request, checked.
 *
 * @param int $post_id Withdrawal CPT ID.
 * @return array{deadline:int, base:int, basis:string, grace:int}|array Empty when the request has none.
 */
function ayudawp_euw_get_late_mark( $post_id ) {

	$late = get_post_meta( $post_id, '_ayudawp_euw_late', true );

	if ( ! is_array( $late ) || empty( $late['deadline'] ) ) {
		return array();
	}

	return array(
		'deadline' => (int) $late['deadline'],
		'base'     => isset( $late['base'] ) ? (int) $late['base'] : 0,
		'basis'    => isset( $late['basis'] ) ? sanitize_key( $late['basis'] ) : 'order_date',
		'grace'    => isset( $late['grace'] ) ? max( 0, (int) $late['grace'] ) : 0,
	);
}

/**
 * "Submitted after the withdrawal period, which ended on <date>."
 *
 * @param array $late From ayudawp_euw_get_late_mark().
 * @return string Plain text, not escaped.
 */
function ayudawp_euw_late_mark_line( $late ) {

	return sprintf(
		/* translators: %s: date. */
		__( 'Submitted after the withdrawal period, which ended on %s.', 'eu-withdrawal-compliance' ),
		wp_date( (string) get_option( 'date_format' ), (int) $late['deadline'] )
	);
}

/**
 * "The order's billing address has a company: <name>."
 *
 * @param string $company Company name.
 * @return string Plain text, not escaped.
 */
function ayudawp_euw_company_mark_line( $company ) {

	return sprintf(
		/* translators: %s: company name in the billing address of the order. */
		__( 'The order\'s billing address has a company: %s.', 'eu-withdrawal-compliance' ),
		$company
	);
}

/**
 * Render a warning when the request was registered without a matching order.
 *
 * Shown at the top of the details metabox so the admin sees, before anything
 * else, that this request must be verified manually against the shop records
 * (the "Accept unmatched requests" setting registered it as unverified, or the
 * order it names has no billing email to check against).
 *
 * @param int $post_id Withdrawal CPT ID.
 */
function ayudawp_euw_render_metabox_unverified_notice( $post_id ) {

	$reason = (string) get_post_meta( $post_id, '_ayudawp_euw_unverified', true );

	if ( '' === $reason ) {
		return;
	}

	echo '<div class="notice notice-warning inline ayudawp-euw-unverified-notice"><p>';
	echo '<strong>' . esc_html__( 'Unverified request.', 'eu-withdrawal-compliance' ) . '</strong> ';

	if ( 'email_mismatch' === $reason ) {

		$hint     = absint( get_post_meta( $post_id, '_ayudawp_euw_unverified_order_hint', true ) );
		$edit_url = ayudawp_euw_get_hint_order_edit_url( $hint );

		if ( '' !== $edit_url ) {
			printf(
				wp_kses(
					/* translators: 1: order edit URL, 2: WooCommerce order number, as the shop shows it. */
					__( 'The reference matches <a href="%1$s">order #%2$s</a>, but its billing email differs from the address submitted.', 'eu-withdrawal-compliance' ),
					array( 'a' => array( 'href' => array() ) )
				),
				esc_url( $edit_url ),
				esc_html( ayudawp_euw_get_hint_order_number( $hint ) )
			);
		} else {
			esc_html_e( 'The reference matches an existing order, but its billing email differs from the address submitted.', 'eu-withdrawal-compliance' );
		}
	} elseif ( 'order_without_email' === $reason ) {

		// The hint is stored only when the order date the customer typed matched the
		// order's, so without one the date tells the admin why no order is suggested.
		$hint     = absint( get_post_meta( $post_id, '_ayudawp_euw_unverified_order_hint', true ) );
		$edit_url = ayudawp_euw_get_hint_order_edit_url( $hint );
		$has_date = '' !== trim( (string) get_post_meta( $post_id, '_ayudawp_euw_order_date', true ) );

		if ( '' !== $edit_url ) {
			printf(
				wp_kses(
					/* translators: 1: order edit URL, 2: WooCommerce order number, as the shop shows it. */
					__( 'The reference matches <a href="%1$s">order #%2$s</a>, which has no billing email to check against. The order date the customer gave matches it, give or take a day.', 'eu-withdrawal-compliance' ),
					array( 'a' => array( 'href' => array() ) )
				),
				esc_url( $edit_url ),
				esc_html( ayudawp_euw_get_hint_order_number( $hint ) )
			);
		} elseif ( $hint ) {
			esc_html_e( 'The reference matches an order with no billing email to check against, and the order date the customer gave matches it, give or take a day.', 'eu-withdrawal-compliance' );
		} elseif ( $has_date ) {
			esc_html_e( 'The reference matches an order with no billing email to check against. The order date the customer gave does not match it, so no order is suggested.', 'eu-withdrawal-compliance' );
		} else {
			esc_html_e( 'The reference matches an order with no billing email to check against. The customer gave no order date, so no order is suggested.', 'eu-withdrawal-compliance' );
		}
	} else {
		esc_html_e( 'No order was found for the reference provided. It may be a typo or a purchase made outside WooCommerce.', 'eu-withdrawal-compliance' );
	}

	echo ' ' . esc_html__( 'Verify it manually against your records before accepting or rejecting.', 'eu-withdrawal-compliance' );
	echo '</p></div>';
}

/**
 * Edit URL of the order stored as the admin-only hint of an unverified request.
 *
 * @param int $order_id WooCommerce order ID kept as the hint, or 0.
 * @return string Edit URL, or an empty string when there is no hint, WooCommerce
 *                is not active or the order no longer exists.
 */
function ayudawp_euw_get_hint_order_edit_url( $order_id ) {

	$order_id = absint( $order_id );

	if ( ! $order_id || ! function_exists( 'wc_get_order' ) ) {
		return '';
	}

	$hint_order = wc_get_order( $order_id );

	if ( ! $hint_order ) {
		return '';
	}

	return method_exists( $hint_order, 'get_edit_order_url' )
		? (string) $hint_order->get_edit_order_url()
		: admin_url( 'post.php?post=' . $order_id . '&action=edit' );
}

/**
 * The order number the shop shows for a suggested order.
 *
 * The notice names the order the way the shop and the customer know it, which
 * a sequential-numbering plugin can make differ from the ID; the link keeps
 * the ID. Falls back to the ID when the order cannot be loaded.
 *
 * @param int $order_id WooCommerce order ID.
 * @return string Order number, not escaped.
 */
function ayudawp_euw_get_hint_order_number( $order_id ) {

	$order_id = absint( $order_id );
	$order    = ( $order_id && function_exists( 'wc_get_order' ) ) ? wc_get_order( $order_id ) : false;

	if ( $order && method_exists( $order, 'get_order_number' ) ) {
		$number = (string) $order->get_order_number();
		if ( '' !== $number ) {
			return $number;
		}
	}

	return (string) $order_id;
}

/**
 * Render the captured checkout consents stored on the linked WC order.
 *
 * Outputs a clean table for each consent type that was active when the
 * order was placed, including the exact text shown to the customer, the
 * accepted/declined state, timestamp, IP and user agent. Skips silently
 * when there is no WC order linked or no consent meta to display so the
 * metabox stays compact for requests where the section does not apply.
 *
 * @param int $post_id Withdrawal CPT ID.
 */
function ayudawp_euw_render_metabox_checkout_consents( $post_id ) {

	$wc_order_id = absint( get_post_meta( $post_id, '_ayudawp_euw_wc_order_id', true ) );

	if ( ! $wc_order_id || ! function_exists( 'wc_get_order' ) ) {
		return;
	}

	$order = wc_get_order( $wc_order_id );

	if ( ! $order instanceof WC_Order ) {
		return;
	}

	$types = array(
		'a' => __( 'Type A — Digital content (Art. 16(m))', 'eu-withdrawal-compliance' ),
		'b' => __( 'Type B — Service started early (Art. 14(3))', 'eu-withdrawal-compliance' ),
	);

	$rendered_any = false;
	ob_start();

	foreach ( $types as $type => $label ) {

		$accepted  = (string) $order->get_meta( '_ayudawp_euw_consent_' . $type . '_accepted' );
		$text      = (string) $order->get_meta( '_ayudawp_euw_consent_' . $type . '_text' );
		$timestamp = (string) $order->get_meta( '_ayudawp_euw_consent_' . $type . '_timestamp' );
		$ip        = (string) $order->get_meta( '_ayudawp_euw_consent_' . $type . '_ip' );
		$forwarded = (string) $order->get_meta( '_ayudawp_euw_consent_' . $type . '_ip_forwarded' );
		$ua        = (string) $order->get_meta( '_ayudawp_euw_consent_' . $type . '_ua' );

		if ( '' === $accepted && '' === $text && '' === $timestamp ) {
			continue;
		}

		$rendered_any = true;

		$accepted_label = ( 'yes' === $accepted )
			? _x( 'Given', 'checkout consent state', 'eu-withdrawal-compliance' )
			: _x( 'Not given', 'checkout consent state', 'eu-withdrawal-compliance' );

		?>
		<h5><?php echo esc_html( $label ); ?></h5>
		<table class="ayudawp-euw-meta-table">
			<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Status', 'eu-withdrawal-compliance' ); ?></th>
					<td><?php echo esc_html( $accepted_label ); ?></td>
				</tr>
				<?php if ( 'order_pay' === (string) $order->get_meta( '_ayudawp_euw_consent_' . $type . '_where' ) ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Where', 'eu-withdrawal-compliance' ); ?></th>
						<td><?php esc_html_e( 'On the order payment page', 'eu-withdrawal-compliance' ); ?></td>
					</tr>
				<?php endif; ?>
				<?php
				$covers = $order->get_meta( '_ayudawp_euw_consent_' . $type . '_products', true );

				if ( is_array( $covers ) && ! empty( $covers ) ) :
					?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Covers', 'eu-withdrawal-compliance' ); ?></th>
						<td><?php echo esc_html( wp_sprintf( '%l', array_map( 'strval', $covers ) ) ); ?></td>
					</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Text shown at checkout', 'eu-withdrawal-compliance' ); ?></th>
					<?php // Written in the settings, maybe by a subsite administrator: filtered with the short list of the checkout. ?>
					<td><?php echo wp_kses( $text, ayudawp_euw_consent_allowed_html() ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Date and time', 'eu-withdrawal-compliance' ); ?></th>
					<td><?php echo esc_html( '' !== $timestamp ? ayudawp_euw_format_datetime( $timestamp ) : '—' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'IP address', 'eu-withdrawal-compliance' ); ?></th>
					<td><?php echo esc_html( $ip ); ?></td>
				</tr>
				<?php if ( '' !== $forwarded ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Forwarded IP (declared by a proxy header, not verified)', 'eu-withdrawal-compliance' ); ?></th>
						<td><?php echo esc_html( $forwarded ); ?></td>
					</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'User agent', 'eu-withdrawal-compliance' ); ?></th>
					<td><?php echo esc_html( $ua ); ?></td>
				</tr>
			</tbody>
		</table>
		<?php
	}

	$buffer = ob_get_clean();

	if ( ! $rendered_any ) {
		return;
	}

	echo '<h4>' . esc_html__( 'Checkout consents', 'eu-withdrawal-compliance' ) . '</h4>';
	echo wp_kses_post( $buffer );
	echo '<p class="description">' . esc_html__( 'Snapshot of the consent text exactly as shown to the customer at checkout, together with timestamp, IP and user agent. Use as durable proof if the customer later contests the request.', 'eu-withdrawal-compliance' ) . '</p>';
}

/**
 * Render the B2B consumer self-declaration captured with the request, if any.
 *
 * Shows the exact wording the customer agreed to and the timestamp, as durable
 * proof that they declared having bought as a consumer. Outputs nothing when the
 * declaration was not part of the request (the option was off at submission).
 *
 * @param int $post_id Withdrawal CPT ID.
 */
function ayudawp_euw_render_metabox_consumer_declaration( $post_id ) {

	if ( '1' !== (string) get_post_meta( $post_id, '_ayudawp_euw_consumer', true ) ) {
		return;
	}

	$text = (string) get_post_meta( $post_id, '_ayudawp_euw_consumer_text', true );
	$when = (string) get_post_meta( $post_id, '_ayudawp_euw_consumer_at', true );

	echo '<h4>' . esc_html__( 'Consumer self-declaration', 'eu-withdrawal-compliance' ) . '</h4>';
	echo '<table class="ayudawp-euw-meta-table"><tbody>';

	printf(
		'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
		esc_html__( 'Declared', 'eu-withdrawal-compliance' ),
		esc_html__( 'The customer confirmed they bought as a consumer.', 'eu-withdrawal-compliance' )
	);

	if ( '' !== trim( $text ) ) {
		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'Statement shown', 'eu-withdrawal-compliance' ),
			esc_html( $text )
		);
	}

	printf(
		'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
		esc_html__( 'Date and time', 'eu-withdrawal-compliance' ),
		esc_html( '' !== $when ? ayudawp_euw_format_datetime( $when ) : '—' )
	);

	echo '</tbody></table>';
}

/**
 * Render the status metabox with a save button.
 *
 * @param WP_Post $post Current post.
 */
function ayudawp_euw_metabox_status( $post ) {

	wp_nonce_field( 'ayudawp_euw_save_status', 'ayudawp_euw_status_nonce' );

	$status = get_post_meta( $post->ID, '_ayudawp_euw_status', true );
	$status = $status ? $status : 'pending';

	$statuses = array(
		'pending'   => _x( 'Pending', 'withdrawal request status', 'eu-withdrawal-compliance' ),
		'accepted'  => _x( 'Accepted', 'withdrawal request status', 'eu-withdrawal-compliance' ),
		'rejected'  => _x( 'Rejected', 'withdrawal request status', 'eu-withdrawal-compliance' ),
		'completed' => _x( 'Completed', 'withdrawal request status', 'eu-withdrawal-compliance' ),
	);

	$changed_at = (string) get_post_meta( $post->ID, '_ayudawp_euw_status_changed_at', true );
	$last_reply = (string) get_post_meta( $post->ID, '_ayudawp_euw_status_comment', true );
	$unverified = '' !== (string) get_post_meta( $post->ID, '_ayudawp_euw_unverified', true );

	// The last reply, read-only. The comment field below is always empty, so
	// without this nobody could tell what the customer had been told.
	echo '<div class="ayudawp-euw-last-reply">';
	echo '<p><strong>' . esc_html__( 'Last reply to the customer', 'eu-withdrawal-compliance' ) . '</strong>';

	if ( $unverified ) {
		echo ' <span class="ayudawp-euw-status ayudawp-euw-status-unverified">' . esc_html__( 'Unverified', 'eu-withdrawal-compliance' ) . '</span>';
	}

	echo '</p>';

	if ( '' === $changed_at ) {
		echo '<p class="description">' . esc_html__( 'No reply sent yet.', 'eu-withdrawal-compliance' ) . '</p>';
	} else {
		printf(
			'<p><span class="ayudawp-euw-status ayudawp-euw-status-%1$s">%2$s</span> <span class="ayudawp-euw-last-reply-date">%3$s</span></p>',
			esc_attr( sanitize_html_class( $status ) ),
			esc_html( isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status ),
			esc_html( ayudawp_euw_format_datetime( $changed_at ) )
		);

		if ( '' !== $last_reply ) {
			// Written by whoever manages requests, who may lack unfiltered_html:
			// text, with only its paragraphs and line breaks added back.
			echo '<div class="ayudawp-euw-last-reply-text">' . wp_kses( wpautop( esc_html( $last_reply ) ), array( 'p' => array(), 'br' => array() ) ) . '</div>';
		} else {
			echo '<p class="description">' . esc_html__( 'Sent without a comment.', 'eu-withdrawal-compliance' ) . '</p>';
		}
	}

	echo '</div>';

	echo '<p>';
	echo '<label for="ayudawp_euw_status_field"><strong>' . esc_html__( 'Set status', 'eu-withdrawal-compliance' ) . '</strong></label><br>';
	echo '<select name="ayudawp_euw_status_field" id="ayudawp_euw_status_field" style="width:100%" data-current="' . esc_attr( $status ) . '">';

	foreach ( $statuses as $key => $label ) {
		printf(
			'<option value="%1$s" %2$s>%3$s</option>',
			esc_attr( $key ),
			selected( $status, $key, false ),
			esc_html( $label )
		);
	}

	echo '</select>';
	echo '</p>';
	echo '<p class="description">' . esc_html__( 'Track the internal handling state of this request.', 'eu-withdrawal-compliance' ) . '</p>';

	// Accepting a request that matched no order changes nothing in WooCommerce,
	// and the decision goes to an address nobody has verified. Said before the
	// click, shown when "Accepted" is chosen (assets/js/request-status.js).
	if ( $unverified ) {
		$typed_email = (string) get_post_meta( $post->ID, '_ayudawp_euw_email', true );

		echo '<div class="ayudawp-euw-unverified-accept notice notice-warning inline"' . ( 'accepted' === $status ? '' : ' hidden' ) . '>';
		echo '<p>' . esc_html__( 'This request is not linked to a verified order.', 'eu-withdrawal-compliance' ) . '</p>';
		echo '<p>' . esc_html__( 'Accepting it does not change any order in WooCommerce.', 'eu-withdrawal-compliance' ) . '</p>';
		echo '<p>';
		printf(
			/* translators: %s: email address the customer typed in the form. */
			esc_html__( 'The decision will be emailed to the address the customer typed: %s', 'eu-withdrawal-compliance' ),
			'<strong>' . esc_html( '' !== $typed_email ? $typed_email : '—' ) . '</strong>'
		);
		echo '</p></div>';
	} else {
		ayudawp_euw_render_status_order_reminder( (int) $post->ID, $status );
	}

	// A comment typed with the status unchanged, sent back by the save below.
	$kept_key = 'ayudawp_euw_kept_comment_' . get_current_user_id() . '_' . $post->ID;
	$kept     = (string) get_transient( $kept_key );

	if ( '' !== $kept ) {
		delete_transient( $kept_key );
	}

	echo '<p>';
	echo '<label for="ayudawp_euw_status_comment"><strong>' . esc_html( '' !== $changed_at ? __( 'New comment', 'eu-withdrawal-compliance' ) : __( 'Comments for the customer', 'eu-withdrawal-compliance' ) ) . '</strong></label><br>';
	echo '<textarea name="ayudawp_euw_status_comment" id="ayudawp_euw_status_comment" rows="4" style="width:100%" placeholder="' . esc_attr__( 'Will be included in the email sent to the customer when the status changes.', 'eu-withdrawal-compliance' ) . '">' . esc_textarea( $kept ) . '</textarea>';
	echo '</p>';
	echo '<p class="ayudawp-euw-same-status-warning notice notice-warning inline" hidden>' . esc_html__( 'The status has not changed, so this comment will not be sent or saved. Change the status to send it.', 'eu-withdrawal-compliance' ) . '</p>';
	echo '<p class="description">' . esc_html__( 'Required when rejecting a request, optional when marking as completed. Sent in the email, added to the order note and shown to the customer in My Account next to the status.', 'eu-withdrawal-compliance' ) . '</p>';
}

/**
 * Reminder that accepting or completing a request does not touch the order.
 *
 * Shown in the status box of a request linked to a verified order, while
 * "Accepted" is chosen and, when the saved status was not "Completed" yet, also
 * while "Completed" is (assets/js/request-status.js). Nothing is done to the
 * order: the shop does it from WooCommerce.
 *
 * @param int    $post_id Withdrawal CPT ID.
 * @param string $status  Saved status of the request.
 */
function ayudawp_euw_render_status_order_reminder( $post_id, $status ) {

	$wc_order_id = absint( get_post_meta( $post_id, '_ayudawp_euw_wc_order_id', true ) );

	if ( ! $wc_order_id || ! function_exists( 'wc_get_order' ) ) {
		return;
	}

	$order = wc_get_order( $wc_order_id );

	if ( ! $order ) {
		return;
	}

	echo '<div class="ayudawp-euw-order-reminder notice notice-info inline"' . ( 'accepted' === $status ? '' : ' hidden' ) . '>';
	echo '<p>' . esc_html__( 'This changes the request, not the order. In WooCommerce you may still need to:', 'eu-withdrawal-compliance' ) . '</p>';
	echo '<ul>';
	echo '<li>' . esc_html__( 'Change or cancel the order.', 'eu-withdrawal-compliance' ) . '</li>';
	echo '<li>' . esc_html__( 'Refund the customer from the order.', 'eu-withdrawal-compliance' ) . '</li>';
	echo '<li>' . esc_html__( 'Put the returned products back in stock.', 'eu-withdrawal-compliance' ) . '</li>';
	echo '<li>' . esc_html__( 'Remove access to downloads, courses or memberships.', 'eu-withdrawal-compliance' ) . '</li>';
	echo '</ul>';

	if ( current_user_can( 'edit_shop_orders' ) ) {

		$edit_url = ayudawp_euw_get_hint_order_edit_url( $wc_order_id );

		if ( '' !== $edit_url ) {
			printf(
				'<p><a href="%1$s">%2$s</a></p>',
				esc_url( $edit_url ),
				esc_html(
					sprintf(
						/* translators: %s: WooCommerce order number, as the shop shows it. */
						__( 'Open order #%s', 'eu-withdrawal-compliance' ),
						ayudawp_euw_get_hint_order_number( $wc_order_id )
					)
				)
			);
		}
	}

	echo '</div>';
}

/**
 * Save status changes from the metabox.
 *
 * Detects status transitions and triggers side effects: linked WC order note
 * and a customer email. The free-form admin comment goes to the customer email
 * and the order note, and the latest one is kept in _ayudawp_euw_status_comment:
 * My Account shows it next to the status and the personal data exporter
 * includes it. Only the latest is kept; the order notes are the history.
 *
 * @param int $post_id Post ID.
 */
function ayudawp_euw_save_status( $post_id ) {

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! isset( $_POST['ayudawp_euw_status_nonce'] )
		|| ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['ayudawp_euw_status_nonce'] ) ),
			'ayudawp_euw_save_status'
		)
	) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( get_post_type( $post_id ) !== 'ayudawp_withdrawal' ) {
		return;
	}

	if ( ! isset( $_POST['ayudawp_euw_status_field'] ) ) {
		return;
	}

	$new_status = sanitize_key( wp_unslash( $_POST['ayudawp_euw_status_field'] ) );
	$allowed    = array( 'pending', 'accepted', 'rejected', 'completed' );

	if ( ! in_array( $new_status, $allowed, true ) ) {
		return;
	}

	$comment = isset( $_POST['ayudawp_euw_status_comment'] )
		? sanitize_textarea_field( wp_unslash( $_POST['ayudawp_euw_status_comment'] ) )
		: '';

	$old_status = get_post_meta( $post_id, '_ayudawp_euw_status', true );
	$old_status = $old_status ? $old_status : 'pending';

	// Reject without a comment is not allowed: the customer must be told why.
	if ( 'rejected' === $new_status && '' === $comment && 'rejected' !== $old_status ) {
		set_transient(
			'ayudawp_euw_status_error_' . get_current_user_id(),
			__( 'A comment is required when rejecting a withdrawal request. Status not changed.', 'eu-withdrawal-compliance' ),
			60
		);
		return;
	}

	// A comment only goes out with a change of status, as part of its email. With
	// the same status it used to vanish without a word: now it is kept for the
	// field and the screen says why it was not sent.
	if ( $new_status === $old_status ) {

		if ( '' !== trim( $comment ) ) {
			set_transient( 'ayudawp_euw_kept_comment_' . get_current_user_id() . '_' . $post_id, $comment, 10 * MINUTE_IN_SECONDS );
			set_transient(
				'ayudawp_euw_status_error_' . get_current_user_id(),
				array(
					'type'    => 'warning',
					'message' => __( 'The status has not changed, so the comment was not sent or saved. It is still in the field: change the status to send it.', 'eu-withdrawal-compliance' ),
				),
				60
			);
		}

		return;
	}

	update_post_meta( $post_id, '_ayudawp_euw_status', $new_status );

	ayudawp_euw_handle_status_transition( $post_id, $new_status, $comment );
}
add_action( 'save_post_ayudawp_withdrawal', 'ayudawp_euw_save_status' );

/**
 * Show the metabox validation error after a redirect-after-save.
 */
function ayudawp_euw_status_admin_notice() {

	$key     = 'ayudawp_euw_status_error_' . get_current_user_id();
	$message = get_transient( $key );

	if ( ! $message ) {
		return;
	}

	delete_transient( $key );

	$type = 'error';

	if ( is_array( $message ) ) {
		$type    = ( isset( $message['type'] ) && 'warning' === $message['type'] ) ? 'warning' : 'error';
		$message = isset( $message['message'] ) ? (string) $message['message'] : '';
	}

	if ( '' === $message ) {
		return;
	}

	printf(
		'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
		esc_attr( $type ),
		esc_html( $message )
	);
}
add_action( 'admin_notices', 'ayudawp_euw_status_admin_notice' );

/**
 * React to a status change: write a note on the linked WC order and email the customer.
 *
 * @param int    $post_id    Withdrawal CPT ID.
 * @param string $new_status Target status.
 * @param string $comment    Optional admin comment to forward to the customer.
 */
function ayudawp_euw_handle_status_transition( $post_id, $new_status, $comment = '' ) {

	// Record when the request was acted upon. This is only reached on a real
	// transition (both the metabox and the bulk action guard against no-ops),
	// so it doubles as the resolution timestamp once the status is final.
	update_post_meta( $post_id, '_ayudawp_euw_status_changed_at', current_time( 'mysql', true ) );

	// Keep the note that goes out with the status email. It is already customer
	// facing, and the account screen shows it next to the status so a rejection
	// is not a decision without a reason there either.
	if ( '' !== $comment ) {
		// Slashed: update_metadata() runs wp_unslash() (wp-includes/meta.php:222 in 7.1.5).
		update_post_meta( $post_id, '_ayudawp_euw_status_comment', wp_slash( $comment ) );
	} else {
		delete_post_meta( $post_id, '_ayudawp_euw_status_comment' );
	}

	$wc_order_id = absint( get_post_meta( $post_id, '_ayudawp_euw_wc_order_id', true ) );

	if ( $wc_order_id ) {
		ayudawp_euw_add_status_order_note( $wc_order_id, $post_id, $new_status, $comment );
	}

	if ( in_array( $new_status, array( 'accepted', 'rejected', 'completed' ), true ) ) {

		$email = get_post_meta( $post_id, '_ayudawp_euw_email', true );
		$name  = get_post_meta( $post_id, '_ayudawp_euw_name', true );
		$order = get_post_meta( $post_id, '_ayudawp_euw_order', true );

		if ( $email && is_email( $email ) ) {
			ayudawp_euw_send_status_email( $email, $name, $order, $new_status, $comment, $post_id );
		}
	}

	/**
	 * Fires after a withdrawal request status changes.
	 *
	 * @param int    $post_id    Withdrawal CPT ID.
	 * @param string $new_status New status.
	 * @param string $comment    Admin comment.
	 */
	do_action( 'ayudawp_euw_after_status_change', $post_id, $new_status, $comment );
}

/**
 * Add the consent box to the WooCommerce order screen, under the items.
 *
 * Only on orders that recorded a checkout consent. The proof used to be visible
 * only from the withdrawal request, so an order without a request kept it out of
 * sight of whoever handles the order.
 *
 * Registered after WooCommerce adds its own boxes (priority 30), so in the same
 * column and priority it lands right under the items.
 *
 * @param string $screen_id       Screen or post type.
 * @param mixed  $post_or_order   WP_Post (legacy storage) or WC_Order (HPOS).
 */
function ayudawp_euw_register_order_consent_box( $screen_id, $post_or_order = null ) {

	if ( ! function_exists( 'wc_get_order' ) || ! function_exists( 'wc_get_page_screen_id' ) ) {
		return;
	}

	$order_screen = wc_get_page_screen_id( 'shop-order' );

	if ( $screen_id !== $order_screen && 'shop_order' !== $screen_id ) {
		return;
	}

	$order = ( $post_or_order instanceof WP_Post ) ? wc_get_order( $post_or_order->ID ) : $post_or_order;

	if ( ! $order instanceof WC_Order || empty( ayudawp_euw_get_order_consent_records( $order ) ) ) {
		return;
	}

	add_meta_box(
		'ayudawp-euw-order-consents',
		__( 'Withdrawal consent', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_render_order_consent_box',
		$order_screen,
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'ayudawp_euw_register_order_consent_box', 40, 2 );

/**
 * Render the consent box of the order screen.
 *
 * @param mixed $post_or_order WP_Post (legacy storage) or WC_Order (HPOS).
 */
function ayudawp_euw_render_order_consent_box( $post_or_order ) {

	$order   = ( $post_or_order instanceof WP_Post ) ? wc_get_order( $post_or_order->ID ) : $post_or_order;
	$records = ayudawp_euw_get_order_consent_records( $order );

	if ( empty( $records ) ) {
		return;
	}
	?>
	<table class="widefat striped ayudawp-euw-order-consents">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Consent', 'eu-withdrawal-compliance' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Covers', 'eu-withdrawal-compliance' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Status', 'eu-withdrawal-compliance' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Date and time', 'eu-withdrawal-compliance' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Text shown to the customer', 'eu-withdrawal-compliance' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $records as $record ) : ?>
				<tr>
					<td><strong><?php echo esc_html( $record['label'] ); ?></strong></td>
					<td><?php echo esc_html( ! empty( $record['products'] ) ? wp_sprintf( '%l', $record['products'] ) : '—' ); ?></td>
					<td>
						<?php
						echo esc_html(
							$record['given']
								? _x( 'Given', 'checkout consent state', 'eu-withdrawal-compliance' )
								: _x( 'Not given', 'checkout consent state', 'eu-withdrawal-compliance' )
						);

						if ( 'order_pay' === $record['where'] ) {
							echo '<br><span class="description">' . esc_html__( 'On the order payment page', 'eu-withdrawal-compliance' ) . '</span>';
						}
						?>
					</td>
					<td><?php echo esc_html( '' !== $record['timestamp'] ? ayudawp_euw_format_datetime( $record['timestamp'] ) : '—' ); ?></td>
					<?php // Written in the settings, maybe by a subsite administrator: filtered with the short list of the checkout. ?>
					<td><?php echo wp_kses( $record['text'], ayudawp_euw_consent_allowed_html() ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<details class="ayudawp-euw-order-consents-tech">
		<summary><?php esc_html_e( 'IP address and browser', 'eu-withdrawal-compliance' ); ?></summary>
		<table class="widefat ayudawp-euw-order-consents">
			<tbody>
				<?php foreach ( $records as $record ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $record['label'] ); ?></th>
						<td>
							<?php
							echo esc_html( sprintf( /* translators: %s: IP address. */ __( 'IP address: %s', 'eu-withdrawal-compliance' ), '' !== $record['ip'] ? $record['ip'] : '—' ) );

							if ( '' !== $record['forwarded'] ) {
								echo '<br>' . esc_html( sprintf( /* translators: %s: IP address declared by a proxy header. */ __( 'Forwarded IP (declared by a proxy header, not verified): %s', 'eu-withdrawal-compliance' ), $record['forwarded'] ) );
							}

							echo '<br>' . esc_html( sprintf( /* translators: %s: browser user agent. */ __( 'Browser: %s', 'eu-withdrawal-compliance' ), '' !== $record['ua'] ? $record['ua'] : '—' ) );
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</details>
	<p class="description"><?php esc_html_e( 'Exactly as the customer saw it at checkout. Keep it as proof if the order is contested.', 'eu-withdrawal-compliance' ); ?></p>
	<?php
}

