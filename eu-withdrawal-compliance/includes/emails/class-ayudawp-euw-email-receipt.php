<?php
/**
 * WooCommerce email: acknowledgement of receipt of a withdrawal request.
 *
 * @package AyudaWP_EUW_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The durable-medium acknowledgement of Article 11a(4) of Directive 2011/83/EU.
 */
class AyudaWP_EUW_Email_Receipt extends AyudaWP_EUW_Email_Base {

	/**
	 * Constructor.
	 */
	public function __construct() {

		$this->id             = 'ayudawp_euw_receipt';
		$this->customer_email = true;
		$this->title          = __( 'Withdrawal request received', 'eu-withdrawal-compliance' );
		$this->description    = __( 'Sent to the customer when they submit a withdrawal request. It is the acknowledgement of receipt required by EU consumer law, so it is always sent and cannot be turned off.', 'eu-withdrawal-compliance' );
		$this->template_html  = 'emails/customer-withdrawal-received.php';
		$this->template_plain = 'emails/plain/customer-withdrawal-received.php';
		$this->euw_type       = 'customer_receipt';

		parent::__construct();
	}

	/**
	 * The acknowledgement is a legal duty: no switch, and no filter turns it off.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return true;
	}

	/**
	 * Default subject. Reuses the string the plain-text email has always had.
	 *
	 * @return string
	 */
	public function get_default_subject() {

		return sprintf(
			/* translators: %s: site name. */
			__( '[%s] We received your withdrawal request', 'eu-withdrawal-compliance' ),
			'{site_title}'
		);
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'We received your withdrawal request', 'eu-withdrawal-compliance' );
	}

	/**
	 * Send it.
	 *
	 * @param string $to   Customer email.
	 * @param array  $data Data from ayudawp_euw_receipt_email_data(), plus "claim".
	 * @return bool Whether wp_mail() accepted it.
	 */
	public function trigger( $to, $data ) {

		$this->euw_data    = (array) $data;
		$this->euw_context = array(
			'request_id' => (int) $data['request_id'],
			'order'      => $data['order'],
		);
		$this->object      = (object) array(
			'request_id' => (int) $data['request_id'],
		);
		$this->recipient   = $to;

		$this->set_placeholder_values( $data['site_name'], $data['order'] );

		return $this->dispatch();
	}

	/**
	 * Example for the preview.
	 *
	 * @return array
	 */
	protected function get_sample_data() {

		$data = ayudawp_euw_receipt_email_data(
			'customer@example.com',
			'Jane Doe',
			'1234',
			'partial',
			hash( 'sha256', 'example' ),
			gmdate( 'Y-m-d H:i:s' ),
			__( 'Printed field guide', 'eu-withdrawal-compliance' ),
			gmdate( 'Y-m-d', time() - 3 * DAY_IN_SECONDS ),
			0
		);

		$data['claim'] = array(
			'url'     => home_url( '/' ),
			'expires' => wp_date( get_option( 'date_format' ), time() + 30 * DAY_IN_SECONDS ),
		);

		return $data;
	}

	/**
	 * Plain-text lines.
	 *
	 * @param array $data The email data.
	 * @return array
	 */
	protected function get_plain_lines( $data ) {
		return ayudawp_euw_receipt_plain_lines( $data );
	}
}
