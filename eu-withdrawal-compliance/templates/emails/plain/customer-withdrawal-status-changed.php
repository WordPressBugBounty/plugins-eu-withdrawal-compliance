<?php
/**
 * Plain-text version of emails/customer-withdrawal-status-changed.php.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/plain/customer-withdrawal-status-changed.php.
 *
 * $plain_body already carries the lines of the email, prepared for WooCommerce's plain-text
 * pipeline (see ayudawp_euw_wc_plain_text()): print it as it is.
 *
 * @package AyudaWP_EUW_Withdrawal\Templates\Emails\Plain
 * @version 2.5.0
 *
 * @var array     $d                  What the email says.
 * @var string    $plain_body         The lines of the email.
 * @var string    $email_heading      Email heading.
 * @var string    $additional_content Text below the body, from the email settings.
 * @var \WC_Email $email              Email object.
 */

defined( 'ABSPATH' ) || exit;

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html( wp_strip_all_tags( $email_heading ) );
echo "\n=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

echo wp_kses( $plain_body, array() ); // Entity-encoded plain text, no tags.

echo "\n\n----------------------------------------\n\n";

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) );
	echo "\n\n----------------------------------------\n\n";
}

/** This filter is documented in woocommerce/templates/emails/plain/customer-completed-order.php */
echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own email hook, documented in WooCommerce.
