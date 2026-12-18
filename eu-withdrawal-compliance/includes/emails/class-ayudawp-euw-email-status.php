<?php
/**
 * WooCommerce email: the status of a withdrawal request changed.
 *
 * @package AyudaWP_EUW_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sent to the customer when a request is accepted, rejected or completed.
 */
class AyudaWP_EUW_Email_Status extends AyudaWP_EUW_Email_Base {

	/**
	 * Status the email is about (accepted, rejected or completed).
	 *
	 * @var string
	 */
	protected $status = 'accepted';

	/**
	 * Constructor.
	 */
	public function __construct() {

		$this->id             = 'ayudawp_euw_status';
		$this->customer_email = true;
		$this->title          = __( 'Withdrawal request status', 'eu-withdrawal-compliance' );
		$this->description    = __( 'Sent to the customer when their withdrawal request is accepted, rejected or completed. The text of each status is edited in Withdrawals → Settings; a subject set here applies to the three statuses.', 'eu-withdrawal-compliance' );
		$this->template_html  = 'emails/customer-withdrawal-status-changed.php';
		$this->template_plain = 'emails/plain/customer-withdrawal-status-changed.php';

		parent::__construct();
	}

	/**
	 * Default subject, by status. Reuses the strings the plain-text email has always had.
	 *
	 * @return string
	 */
	public function get_default_subject() {

		switch ( $this->status ) {
			case 'rejected':
				/* translators: %s: site name. */
				return sprintf( __( '[%s] Your withdrawal request has been rejected', 'eu-withdrawal-compliance' ), '{site_title}' );
			case 'completed':
				/* translators: %s: site name. */
				return sprintf( __( '[%s] Your withdrawal request has been processed', 'eu-withdrawal-compliance' ), '{site_title}' );
			default:
				/* translators: %s: site name. */
				return sprintf( __( '[%s] Your withdrawal request has been accepted', 'eu-withdrawal-compliance' ), '{site_title}' );
		}
	}

	/**
	 * Default heading, by status.
	 *
	 * @return string
	 */
	public function get_default_heading() {

		switch ( $this->status ) {
			case 'rejected':
				return __( 'Your withdrawal request has been rejected', 'eu-withdrawal-compliance' );
			case 'completed':
				return __( 'Your withdrawal request has been processed', 'eu-withdrawal-compliance' );
			default:
				return __( 'Your withdrawal request has been accepted', 'eu-withdrawal-compliance' );
		}
	}

	/**
	 * Send it.
	 *
	 * @param string $to   Customer email.
	 * @param array  $data Data from ayudawp_euw_status_email_data().
	 * @return bool Whether wp_mail() accepted it.
	 */
	public function trigger( $to, $data ) {

		$this->euw_data    = (array) $data;
		$this->status      = $data['status'];
		$this->euw_type    = 'status_' . $data['status'];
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

		$this->status   = 'accepted';
		$this->euw_type = 'status_accepted';

		return ayudawp_euw_status_email_data(
			'customer@example.com',
			'Jane Doe',
			'1234',
			'accepted',
			__( 'We will refund the order within the legal deadline.', 'eu-withdrawal-compliance' ),
			0
		);
	}

	/**
	 * Plain-text lines.
	 *
	 * @param array $data The email data.
	 * @return array
	 */
	protected function get_plain_lines( $data ) {
		return ayudawp_euw_status_plain_lines( $data );
	}
}
