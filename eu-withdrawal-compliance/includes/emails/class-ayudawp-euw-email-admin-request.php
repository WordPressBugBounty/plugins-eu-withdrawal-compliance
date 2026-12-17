<?php
/**
 * WooCommerce email: a new withdrawal request, for the shop.
 *
 * @package AyudaWP_EUW_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notification to the shop when a customer submits a withdrawal request.
 */
class AyudaWP_EUW_Email_Admin_Request extends AyudaWP_EUW_Email_Base {

	/**
	 * Whether the request could not be verified against an order.
	 *
	 * @var bool
	 */
	protected $unverified = false;

	/**
	 * Constructor.
	 */
	public function __construct() {

		$this->id             = 'ayudawp_euw_admin_request';
		$this->customer_email = false;
		$this->title          = __( 'New withdrawal request', 'eu-withdrawal-compliance' );
		$this->description    = __( 'Sent to the shop when a customer submits a withdrawal request. The recipients are the notification addresses set in Withdrawals → Settings.', 'eu-withdrawal-compliance' );
		$this->template_html  = 'emails/admin-withdrawal-notification.php';
		$this->template_plain = 'emails/plain/admin-withdrawal-notification.php';
		$this->euw_type       = 'admin_notification';

		parent::__construct();
	}

	/**
	 * Default subject. Reuses the strings the plain-text email has always had.
	 *
	 * @return string
	 */
	public function get_default_subject() {

		if ( $this->unverified ) {
			/* translators: 1: site name, 2: order number. */
			return sprintf( __( '[%1$s] New withdrawal request (unverified) — order %2$s', 'eu-withdrawal-compliance' ), '{site_title}', '{order_number}' );
		}

		/* translators: 1: site name, 2: order number. */
		return sprintf( __( '[%1$s] New withdrawal request — order %2$s', 'eu-withdrawal-compliance' ), '{site_title}', '{order_number}' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'New withdrawal request', 'eu-withdrawal-compliance' );
	}

	/**
	 * Send it.
	 *
	 * @param string[] $to   Recipients.
	 * @param array    $data Data from ayudawp_euw_admin_email_data().
	 * @return bool Whether wp_mail() accepted it.
	 */
	public function trigger( $to, $data ) {

		$this->euw_data    = (array) $data;
		$this->unverified  = ! empty( $data['is_unverified'] );
		$this->euw_context = array(
			'request_id' => (int) $data['post_id'],
			'order'      => $data['order'],
		);
		$this->object      = (object) array(
			'request_id' => (int) $data['post_id'],
		);
		$this->recipient   = implode( ', ', (array) $to );

		$this->set_placeholder_values( $data['site_name'], $data['order'] );

		return $this->dispatch();
	}

	/**
	 * Headers: the customer can be answered straight from the notification.
	 *
	 * @return string
	 */
	public function get_headers() {

		$header = 'Content-Type: ' . $this->get_content_type() . "\r\n";

		if ( ! empty( $this->euw_data['raw'] ) ) {

			$reply_to = ayudawp_euw_admin_reply_to_header( $this->euw_data['raw']['name'], $this->euw_data['raw']['email'] );

			if ( '' !== $reply_to ) {
				$header .= $reply_to . "\r\n";
			}
		}

		/** This filter is documented in woocommerce/includes/emails/class-wc-email.php */
		return apply_filters( 'woocommerce_email_headers', $header, $this->id, $this->object, $this ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own email hook, documented in WooCommerce.
	}

	/**
	 * Example for the preview.
	 *
	 * @return array
	 */
	protected function get_sample_data() {

		$this->unverified = false;

		return ayudawp_euw_admin_email_data( 0, 'Jane Doe', 'customer@example.com', '1234', 'partial', __( 'Printed field guide', 'eu-withdrawal-compliance' ), array(), 0 );
	}

	/**
	 * Plain-text lines (after the ayudawp_euw_admin_email_lines filter).
	 *
	 * @param array $data The email data.
	 * @return array
	 */
	protected function get_plain_lines( $data ) {
		return ayudawp_euw_admin_plain_lines( $data );
	}
}
