<?php
/**
 * Customer email: the status of a withdrawal request changed (HTML).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/customer-withdrawal-status-changed.php.
 *
 * Every text in $d is plain text: escape it for HTML here, never print it as is.
 *
 * @package AyudaWP_EUW_Withdrawal\Templates\Emails
 * @version 2.5.0
 *
 * @var array     $d                  What the email says (see ayudawp_euw_status_email_data()).
 * @var string    $email_heading      Email heading.
 * @var string    $additional_content Text below the body, from the email settings.
 * @var bool      $sent_to_admin      Always false here.
 * @var bool      $plain_text         Always false here.
 * @var \WC_Email $email              Email object.
 */

defined( 'ABSPATH' ) || exit;

$ayudawp_euw_paragraphs = array(
	'p'  => array(),
	'br' => array(),
);

/** This action is documented in woocommerce/templates/emails/customer-completed-order.php */
do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own email hook, documented in WooCommerce.
?>

<p><?php
	/* translators: %s: customer name. */
	echo esc_html( sprintf( __( 'Hi %s,', 'eu-withdrawal-compliance' ), $d['name'] ) );
?></p>

<?php echo wp_kses( wpautop( esc_html( $d['body'] ) ), $ayudawp_euw_paragraphs ); ?>

<p><strong><?php esc_html_e( 'Order', 'eu-withdrawal-compliance' ); ?>:</strong> <?php echo esc_html( $d['order'] ); ?></p>

<?php if ( '' !== $d['comment'] ) : ?>
<p><strong><?php esc_html_e( 'Additional information from our team:', 'eu-withdrawal-compliance' ); ?></strong></p>
<?php echo wp_kses( wpautop( esc_html( $d['comment'] ) ), $ayudawp_euw_paragraphs ); ?>
<?php endif; ?>

<?php if ( '' !== $d['account_url'] ) : ?>
<p>
	<?php esc_html_e( 'You can also follow your withdrawal requests from your account:', 'eu-withdrawal-compliance' ); ?>
	<a href="<?php echo esc_url( $d['account_url'] ); ?>"><?php echo esc_html( $d['account_url'] ); ?></a>
</p>
<?php endif; ?>

<p><?php
	/* translators: %s: site name. */
	echo esc_html( sprintf( __( 'Thanks, the %s team', 'eu-withdrawal-compliance' ), $d['site_name'] ) );
?></p>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

/** This action is documented in woocommerce/templates/emails/customer-completed-order.php */
do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own email hook, documented in WooCommerce.
