<?php
/**
 * Customer email: acknowledgement of receipt of a withdrawal request (HTML).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/customer-withdrawal-received.php.
 *
 * Every text in $d is plain text: escape it for HTML here, never print it as is.
 *
 * @package AyudaWP_EUW_Withdrawal\Templates\Emails
 * @version 2.5.0
 *
 * @var array     $d                  What the email says (see ayudawp_euw_receipt_email_data()).
 * @var string    $email_heading      Email heading.
 * @var string    $additional_content Text below the body, from the email settings.
 * @var bool      $sent_to_admin      Always false here.
 * @var bool      $plain_text         Always false here.
 * @var \WC_Email $email              Email object.
 */

defined( 'ABSPATH' ) || exit;

$ayudawp_euw_cell = 'text-align:left;vertical-align:top;';

/** This action is documented in woocommerce/templates/emails/customer-completed-order.php */
do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own email hook, documented in WooCommerce.
?>

<p><?php
	/* translators: %s: customer name. */
	echo esc_html( sprintf( __( 'Hi %s,', 'eu-withdrawal-compliance' ), $d['name'] ) );
?></p>

<p><?php esc_html_e( 'We have received and registered your withdrawal request. This message is your acknowledgement of receipt on a durable medium, as required by EU consumer law. Please keep it as proof.', 'eu-withdrawal-compliance' ); ?></p>

<h2><?php esc_html_e( 'Content of your declaration:', 'eu-withdrawal-compliance' ); ?></h2>

<table class="td" cellspacing="0" cellpadding="6" border="1" style="width:100%;margin-bottom:18px;">
	<tbody>
		<tr>
			<th class="td" scope="row" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>width:38%;"><?php esc_html_e( 'Name', 'eu-withdrawal-compliance' ); ?></th>
			<td class="td" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php echo esc_html( $d['name'] ); ?></td>
		</tr>
		<tr>
			<th class="td" scope="row" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php esc_html_e( 'Order', 'eu-withdrawal-compliance' ); ?></th>
			<td class="td" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php echo esc_html( $d['order'] ); ?></td>
		</tr>
		<?php if ( '' !== $d['date'] ) : ?>
		<tr>
			<th class="td" scope="row" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php esc_html_e( 'Order date', 'eu-withdrawal-compliance' ); ?></th>
			<td class="td" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php echo esc_html( $d['date'] ); ?></td>
		</tr>
		<?php endif; ?>
		<tr>
			<th class="td" scope="row" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php esc_html_e( 'Scope', 'eu-withdrawal-compliance' ); ?></th>
			<td class="td" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php echo esc_html( $d['scope_label'] ); ?></td>
		</tr>
		<?php if ( '' !== $d['details'] ) : ?>
		<tr>
			<th class="td" scope="row" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php esc_html_e( 'Affected products / additional information', 'eu-withdrawal-compliance' ); ?></th>
			<td class="td" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php echo wp_kses( nl2br( esc_html( $d['details'] ) ), array( 'br' => array() ) ); ?></td>
		</tr>
		<?php endif; ?>
		<?php if ( '' !== $d['submitted_display'] ) : ?>
		<tr>
			<th class="td" scope="row" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php esc_html_e( 'Date and time of submission', 'eu-withdrawal-compliance' ); ?></th>
			<td class="td" style="<?php echo esc_attr( $ayudawp_euw_cell ); ?>"><?php echo esc_html( $d['submitted_display'] ); ?></td>
		</tr>
		<?php endif; ?>
	</tbody>
</table>

<?php if ( '' !== $d['hash'] ) : ?>
<div style="padding:12px 14px;margin-bottom:18px;border:1px solid #e5e5e5;">
	<p style="margin:0 0 4px;font-weight:bold;"><?php esc_html_e( 'Receipt verification code (keep this email as proof of submission):', 'eu-withdrawal-compliance' ); ?></p>
	<p style="margin:0;font-family:Menlo,Consolas,monospace;font-size:12px;word-break:break-all;"><?php echo esc_html( $d['hash'] ); ?></p>
</div>
<?php endif; ?>

<?php if ( '' !== $d['legal_note'] ) : ?>
<p><?php echo wp_kses( nl2br( esc_html( $d['legal_note'] ) ), array( 'br' => array() ) ); ?></p>
<?php endif; ?>

<p><?php esc_html_e( 'We will review the request and confirm next steps as soon as possible. If you do not hear from us, please reply to this email.', 'eu-withdrawal-compliance' ); ?></p>

<?php if ( '' !== $d['account_url'] ) : ?>
<p>
	<?php esc_html_e( 'You can also follow your withdrawal requests from your account:', 'eu-withdrawal-compliance' ); ?>
	<a href="<?php echo esc_url( $d['account_url'] ); ?>"><?php echo esc_html( $d['account_url'] ); ?></a>
</p>
<?php endif; ?>

<?php if ( ! empty( $d['claim']['url'] ) ) : ?>
<?php
$ayudawp_euw_button = sanitize_hex_color( (string) get_option( 'woocommerce_email_base_color', '#720eec' ) );
$ayudawp_euw_button = $ayudawp_euw_button ? $ayudawp_euw_button : '#720eec';
?>
<div style="padding:18px 20px;margin-bottom:24px;border:2px dashed #b48ef0;">
	<p style="margin:0 0 6px;font-weight:bold;font-size:15px;"><?php esc_html_e( 'Follow this request from your account', 'eu-withdrawal-compliance' ); ?></p>
	<p style="margin:0 0 14px;"><?php esc_html_e( 'You sent it without logging in. If you have an account in our shop, or create one later, this link adds the request to it so you can follow it from My account.', 'eu-withdrawal-compliance' ); ?></p>
	<p style="margin:0 0 10px;"><a href="<?php echo esc_url( $d['claim']['url'] ); ?>" style="display:inline-block;padding:10px 18px;background:<?php echo esc_attr( $ayudawp_euw_button ); ?>;color:#ffffff;text-decoration:none;border-radius:4px;font-weight:bold;"><?php esc_html_e( 'Add to my account', 'eu-withdrawal-compliance' ); ?></a></p>
	<p style="margin:0;font-size:13px;"><?php
		/* translators: %s: date the link stops working. */
		echo esc_html( sprintf( __( 'The link works once and expires on %s.', 'eu-withdrawal-compliance' ), $d['claim']['expires'] ) );
	?></p>
</div>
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
