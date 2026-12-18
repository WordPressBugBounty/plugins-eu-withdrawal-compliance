<?php
/**
 * Admin: custom columns for the withdrawal CPT listing.
 *
 * @package AyudaWP_EU_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add custom columns to the withdrawal listing.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function ayudawp_euw_admin_columns( $columns ) {

	$new = array(
		'cb'                   => $columns['cb'] ?? '',
		'title'                => __( 'Reference', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_customer' => __( 'Customer', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_email'    => __( 'Email', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_order'    => __( 'Order', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_scope'    => __( 'Scope', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_status'   => __( 'Status', 'eu-withdrawal-compliance' ),
		'date'                 => __( 'Date', 'eu-withdrawal-compliance' ),
	);

	return $new;
}
add_filter( 'manage_ayudawp_withdrawal_posts_columns', 'ayudawp_euw_admin_columns' );

/**
 * Render values for each custom column.
 *
 * @param string $column Column key.
 * @param int    $post_id Post ID.
 */
function ayudawp_euw_admin_column_content( $column, $post_id ) {

	switch ( $column ) {
		case 'ayudawp_euw_customer':
			echo esc_html( get_post_meta( $post_id, '_ayudawp_euw_name', true ) );

			$company = (string) get_post_meta( $post_id, '_ayudawp_euw_billing_company', true );

			if ( '' !== $company ) {
				echo '<br><span class="ayudawp-euw-company">' . esc_html( $company ) . '</span>';
			}
			break;

		case 'ayudawp_euw_email':
			$email = (string) get_post_meta( $post_id, '_ayudawp_euw_email', true );
			if ( '' !== $email ) {
				printf(
					'<a href="%1$s">%2$s</a>',
					esc_url( ayudawp_euw_mailto_url( $email ) ),
					esc_html( $email )
				);
			}
			break;

		case 'ayudawp_euw_order':
			$order   = get_post_meta( $post_id, '_ayudawp_euw_order', true );
			$wc_id   = absint( get_post_meta( $post_id, '_ayudawp_euw_wc_order_id', true ) );

			if ( $wc_id && function_exists( 'wc_get_order' ) ) {
				$wc_order = wc_get_order( $wc_id );
				if ( $wc_order ) {
					$edit_url = method_exists( $wc_order, 'get_edit_order_url' )
						? $wc_order->get_edit_order_url()
						: admin_url( 'post.php?post=' . $wc_id . '&action=edit' );
					printf(
						'<a href="%1$s">%2$s</a>',
						esc_url( $edit_url ),
						esc_html( $order )
					);
					break;
				}
			}

			echo esc_html( $order );

			// Unmatched requests carry no order link; flag them so the admin
			// spots at a glance which rows need manual verification.
			if ( '' !== (string) get_post_meta( $post_id, '_ayudawp_euw_unverified', true ) ) {
				printf(
					' <span class="ayudawp-euw-status ayudawp-euw-status-unverified">%s</span>',
					esc_html__( 'Unverified', 'eu-withdrawal-compliance' )
				);
			}
			break;

		case 'ayudawp_euw_scope':
			$scope = get_post_meta( $post_id, '_ayudawp_euw_scope', true );
			echo esc_html(
				'partial' === $scope
					? __( 'Partial', 'eu-withdrawal-compliance' )
					: __( 'Full', 'eu-withdrawal-compliance' )
			);
			break;

		case 'ayudawp_euw_status':
			$status = get_post_meta( $post_id, '_ayudawp_euw_status', true );
			$labels = array(
				'pending'   => _x( 'Pending', 'withdrawal request status', 'eu-withdrawal-compliance' ),
				'accepted'  => _x( 'Accepted', 'withdrawal request status', 'eu-withdrawal-compliance' ),
				'rejected'  => _x( 'Rejected', 'withdrawal request status', 'eu-withdrawal-compliance' ),
				'completed' => _x( 'Completed', 'withdrawal request status', 'eu-withdrawal-compliance' ),
			);

			$label = isset( $labels[ $status ] ) ? $labels[ $status ] : _x( 'Pending', 'withdrawal request status', 'eu-withdrawal-compliance' );
			$class = 'ayudawp-euw-status-' . sanitize_html_class( $status ? $status : 'pending' );

			printf(
				'<span class="ayudawp-euw-status %1$s">%2$s</span>',
				esc_attr( $class ),
				esc_html( $label )
			);

			// Marks: a border and no fill, so they do not read as a status. The
			// title repeats the line of the request screen.
			$marks   = array();
			$company = (string) get_post_meta( $post_id, '_ayudawp_euw_billing_company', true );
			$late    = ayudawp_euw_get_late_mark( $post_id );

			if ( '' !== $company ) {
				$marks[] = sprintf(
					'<span class="ayudawp-euw-mark ayudawp-euw-mark-company" title="%1$s">%2$s</span>',
					esc_attr( ayudawp_euw_company_mark_line( $company ) ),
					esc_html__( 'Company in billing', 'eu-withdrawal-compliance' )
				);
			}

			if ( ! empty( $late ) ) {
				$marks[] = sprintf(
					'<span class="ayudawp-euw-mark ayudawp-euw-mark-late" title="%1$s">%2$s</span>',
					esc_attr( ayudawp_euw_late_mark_line( $late ) ),
					esc_html__( 'Check deadline', 'eu-withdrawal-compliance' )
				);
			}

			if ( ! empty( $marks ) ) {
				echo wp_kses(
					'<span class="ayudawp-euw-marks">' . implode( ' ', $marks ) . '</span>',
					array(
						'span' => array(
							'class' => true,
							'title' => true,
						),
					)
				);
			}
			break;
	}
}
add_action( 'manage_ayudawp_withdrawal_posts_custom_column', 'ayudawp_euw_admin_column_content', 10, 2 );
