<?php
/**
 * Shop email: a new withdrawal request (HTML).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/admin-withdrawal-notification.php.
 *
 * Every text in $d is plain text: escape it for HTML here, never print it as is.
 *
 * @package AyudaWP_EUW_Withdrawal\Templates\Emails
 * @version 2.5.0
 *
 * @var array     $d                  What the email says (see ayudawp_euw_admin_email_data()).
 * @var string    $email_heading      Email heading.
 * @var string    $additional_content Text below the body, from the email settings.
 * @var bool      $sent_to_admin      Always true here.
 * @var bool      $plain_text         Always false here.
 * @var \WC_Email $email              Email object.
 */

defined( 'ABSPATH' ) || exit;

$ayudawp_euw_cell = 'text-align:left;vertical-align:top;';

/** This action is documented in woocommerce/templates/emails/customer-completed-order.php */
do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own email hook, documented in WooCommerce.
?>

<p><?php esc_html_e( 'A new withdrawal request has just been submitted.', 'eu-withdrawal-compliance' ); ?></p>

<table class="td" cellspacing="0" cellpadding="6" border="1" style="width:100%;margin-bottom:18px;">
	<tbody>
		<tr>
			<th class="td" scope="row" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>width:30%;"><?php esc_html_e( 'Customer', 'eu-withdrawal-compliance' ); ?></th>
			<td class="td" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php echo esc_html( $d['name'] ); ?></td>
		</tr>
		<tr>
			<th class="td" scope="row" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php esc_html_e( 'Email', 'eu-withdrawal-compliance' ); ?></th>
			<td class="td" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php echo esc_html( $d['email'] ); ?></td>
		</tr>
		<tr>
			<th class="td" scope="row" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php esc_html_e( 'Order', 'eu-withdrawal-compliance' ); ?></th>
			<td class="td" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php echo esc_html( $d['order'] ); ?></td>
		</tr>
		<tr>
			<th class="td" scope="row" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php esc_html_e( 'Scope', 'eu-withdrawal-compliance' ); ?></th>
			<td class="td" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php echo esc_html( $d['scope_label'] ); ?></td>
		</tr>
		<tr>
			<th class="td" scope="row" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php esc_html_e( 'Details:', 'eu-withdrawal-compliance' ); ?></th>
			<td class="td" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php echo wp_kses( nl2br( esc_html( $d['details'] ) ), array( 'br' => array() ) ); ?></td>
		</tr>
	</tbody>
</table>

<?php if ( ! empty( $d['unverified'] ) ) : ?>
<div style="padding:12px 14px;margin-bottom:18px;border:1px solid #e5e5e5;">
	<?php foreach ( $d['unverified'] as $ayudawp_euw_index => $ayudawp_euw_line ) : ?>
	<p style="margin:0 0 6px;<?php echo 0 === $ayudawp_euw_index ? 'font-weight:bold;' : ''; ?>"><?php echo esc_html( $ayudawp_euw_line ); ?></p>
	<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ( ! empty( $d['excluded'] ) ) : ?>
<div style="padding:12px 14px;margin-bottom:18px;border:1px solid #e5e5e5;">
	<p style="margin:0 0 6px;font-weight:bold;"><?php echo esc_html( $d['excluded']['title'] ); ?></p>
	<ul style="margin:0 0 6px;">
		<?php foreach ( $d['excluded']['items'] as $ayudawp_euw_item ) : ?>
		<li><?php echo esc_html( sprintf( '%s × %d', $ayudawp_euw_item['name'], (int) $ayudawp_euw_item['quantity'] ) ); ?></li>
		<?php endforeach; ?>
	</ul>
	<p style="margin:0;"><?php echo esc_html( $d['excluded']['note'] ); ?></p>
</div>
<?php endif; ?>

<?php if ( ! empty( $d['late'] ) ) : ?>
<div style="padding:12px 14px;margin-bottom:18px;border:1px solid #e5e5e5;">
	<?php foreach ( $d['late'] as $ayudawp_euw_index => $ayudawp_euw_line ) : ?>
	<p style="margin:0 0 6px;<?php echo 0 === $ayudawp_euw_index ? 'font-weight:bold;' : ''; ?>"><?php echo esc_html( $ayudawp_euw_line ); ?></p>
	<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ( ! empty( $d['company'] ) ) : ?>
<div style="padding:12px 14px;margin-bottom:18px;border:1px solid #e5e5e5;">
	<?php foreach ( $d['company'] as $ayudawp_euw_index => $ayudawp_euw_line ) : ?>
	<p style="margin:0 0 6px;<?php echo 0 === $ayudawp_euw_index ? 'font-weight:bold;' : ''; ?>"><?php echo esc_html( $ayudawp_euw_line ); ?></p>
	<?php endforeach; ?>
</div>
<?php endif; ?>

<p><a href="<?php echo esc_url( $d['edit_link'] ); ?>"><?php esc_html_e( 'View in admin:', 'eu-withdrawal-compliance' ); ?></a></p>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

/** This action is documented in woocommerce/templates/emails/customer-completed-order.php */
do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own email hook, documented in WooCommerce.
