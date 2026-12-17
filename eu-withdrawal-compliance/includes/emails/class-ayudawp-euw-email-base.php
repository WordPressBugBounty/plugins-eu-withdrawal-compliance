<?php
/**
 * Common part of the three WooCommerce emails of the plugin.
 *
 * Loaded by ayudawp_euw_register_wc_emails() once WC_Email exists.
 *
 * @package AyudaWP_EUW_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base class: what the three emails share.
 *
 * - No "enabled" field. The acknowledgement of receipt cannot be switched off
 *   (Article 11a(4) of Directive 2011/83/EU), and the other two are sent under
 *   the plugin's own rules, so a second switch would only contradict them.
 * - The text of the email is composed by functions-emails.php and arrives here
 *   as an array; the templates only paint it.
 * - No setup_locale() or restore_locale(): the text is composed in the language
 *   the plugin already chose for it (the customer's, or the shop's).
 */
abstract class AyudaWP_EUW_Email_Base extends WC_Email {

	/**
	 * What the email says (see the data builders in functions-emails.php).
	 *
	 * @var array
	 */
	public $euw_data = array();

	/**
	 * The type that the ayudawp_euw_email_subject filter receives.
	 *
	 * @var string
	 */
	protected $euw_type = '';

	/**
	 * The context that the ayudawp_euw_email_subject filter receives.
	 *
	 * @var array
	 */
	protected $euw_context = array();

	/**
	 * Whether the placeholders are being filled for the HTML additional content.
	 *
	 * @var bool
	 */
	protected $euw_html_placeholders = false;

	/**
	 * Constructor. The subclass sets id, title, description and templates first.
	 */
	public function __construct() {

		$this->template_base = AYUDAWP_EUW_DIR . 'templates/';

		// Older WooCommerce has no such property; setting it there is a dynamic
		// property on PHP 8.2+.
		if ( property_exists( $this, 'email_group' ) ) {
			$this->email_group = 'order-changes';
		}

		$this->placeholders = array_merge(
			array(
				'{order_number}' => '',
			),
			(array) $this->placeholders
		);

		parent::__construct();

		$this->placeholders['{site_title}'] = str_replace( '&', '&amp;', ayudawp_euw_get_site_name() );
	}

	/**
	 * The site name with its entities resolved, through the plugin's own reader
	 * (it is the one WPML and Polylang translate).
	 *
	 * @return string
	 */
	public function get_blogname() {

		$name = ayudawp_euw_get_site_name();

		return $this->euw_html_placeholders ? $this->html_placeholder( $name ) : $name;
	}

	/**
	 * A placeholder value as HTML text.
	 *
	 * The values carry their "&" already encoded for the subject (see
	 * set_placeholder_values()). That layer is undone and the whole value encoded
	 * again, "&" included, so that a "&lt;" the customer typed still reads as typed.
	 *
	 * @param mixed $value Placeholder value.
	 * @return string
	 */
	protected function html_placeholder( $value ) {

		return htmlspecialchars( wp_specialchars_decode( (string) $value, ENT_QUOTES ), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
	}

	/**
	 * The additional content of the HTML email, with the placeholder values as text.
	 *
	 * WooCommerce fills the placeholders in that field too (WC_Email::get_additional_content()),
	 * and the HTML templates print it through wp_kses_post(), as WooCommerce does in
	 * its own. The order reference is typed by the visitor and keeps a raw "<", which
	 * kses before WordPress 7.2 turns into a real tag when a space follows it
	 * ("< img src=x>"). The values are escaped here for this one call; the subject,
	 * the heading and the plain-text version keep them as they were.
	 *
	 * @return string
	 */
	protected function get_html_additional_content() {

		$saved = $this->placeholders;

		foreach ( $this->placeholders as $key => $value ) {
			$this->placeholders[ $key ] = $this->html_placeholder( $value );
		}

		$this->euw_html_placeholders = true;

		$content = $this->get_additional_content();

		$this->euw_html_placeholders = false;
		$this->placeholders          = $saved;

		return $content;
	}

	/**
	 * The generic fields of WooCommerce, without the enable/disable switch.
	 */
	public function init_form_fields() {

		parent::init_form_fields();

		unset( $this->form_fields['enabled'] );
	}

	/**
	 * Whether the email is sent. The acknowledgement overrides this to always.
	 *
	 * @return bool
	 */
	public function is_enabled() {

		/** This filter is documented in woocommerce/includes/emails/class-wc-email.php */
		return (bool) apply_filters( 'woocommerce_email_enabled_' . $this->id, true, $this->object, $this ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own email hook, documented in WooCommerce.
	}

	/**
	 * Fill the placeholders of the subject, heading and extra text.
	 *
	 * WC_Email::send() runs wp_specialchars_decode() on the subject, which would
	 * turn the "&lt;img" a customer typed (kept as text on purpose by
	 * ayudawp_euw_email_text()) into a real "<img" in the subject line. The "&" of
	 * the values is encoded here so that decode gives back what the plain-text
	 * email has always said.
	 *
	 * @param string $site_name Site name.
	 * @param string $order     Order reference, as plain text.
	 */
	protected function set_placeholder_values( $site_name, $order ) {

		$this->placeholders['{site_title}']   = str_replace( '&', '&amp;', (string) $site_name );
		$this->placeholders['{order_number}'] = str_replace( '&', '&amp;', (string) $order );
	}

	/**
	 * The subject, after the plugin's own filter.
	 *
	 * The filter gets the subject as plain text, as in the plain-text email, and
	 * what it returns is encoded again for the decode of WC_Email::send().
	 *
	 * @return string
	 */
	public function get_subject() {

		$subject = ayudawp_euw_email_subject( wp_specialchars_decode( parent::get_subject() ), $this->euw_type, $this->euw_context );

		return str_replace( '&', '&amp;', $subject );
	}

	/**
	 * What to paint: the real data, or an example when WooCommerce previews the email.
	 *
	 * @return array
	 */
	protected function get_data_or_sample() {

		return empty( $this->euw_data ) ? $this->get_sample_data() : $this->euw_data;
	}

	/**
	 * Example data for the preview in WooCommerce's email settings.
	 *
	 * @return array
	 */
	abstract protected function get_sample_data();

	/**
	 * The plain-text lines of this email, for the plain template.
	 *
	 * @param array $data The email data.
	 * @return array
	 */
	abstract protected function get_plain_lines( $data );

	/**
	 * Arguments the HTML template gets besides the common ones.
	 *
	 * @param array $data The email data.
	 * @return array
	 */
	protected function get_template_args( $data ) {

		return array( 'd' => $data );
	}

	/**
	 * Read subject and heading from what the shop saved, not from the first default.
	 *
	 * WC_Settings_API::get_option() keeps the default it was given in $this->settings
	 * the first time a field is empty. The default of the status email depends on
	 * the status, and the one of the shop notification on whether the request is
	 * verified, so the second email of a process would go out with the first one's
	 * wording.
	 */
	protected function forget_cached_defaults() {

		$saved = get_option( $this->get_option_key(), array() );
		$saved = is_array( $saved ) ? $saved : array();

		foreach ( array( 'subject', 'heading' ) as $key ) {
			$this->settings[ $key ] = isset( $saved[ $key ] ) ? $saved[ $key ] : '';
		}
	}

	/**
	 * Send the email to the recipient already set, if there is one.
	 *
	 * @return bool What wp_mail() answered, or false when nothing was sent.
	 */
	protected function dispatch() {

		$this->forget_cached_defaults();

		if ( ! $this->is_enabled() ) {
			return false;
		}

		$recipient = $this->get_recipient();

		if ( '' === $recipient ) {
			return false;
		}

		return (bool) $this->send( $recipient, $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
	}

	/**
	 * HTML version.
	 *
	 * @return string
	 */
	public function get_content_html() {

		$data = $this->get_data_or_sample();

		return wc_get_template_html(
			$this->template_html,
			array_merge(
				$this->get_template_args( $data ),
				array(
					'email_heading'      => $this->get_heading(),
					'additional_content' => $this->get_html_additional_content(),
					'sent_to_admin'      => $this->is_customer_email() ? false : true,
					'plain_text'         => false,
					'email'              => $this,
				)
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Plain-text version.
	 *
	 * @return string
	 */
	public function get_content_plain() {

		$data = $this->get_data_or_sample();

		return wc_get_template_html(
			$this->template_plain,
			array(
				'd'                  => $data,
				'plain_body'         => ayudawp_euw_wc_plain_text( $this->get_plain_lines( $data ) ),
				'email_heading'      => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'      => $this->is_customer_email() ? false : true,
				'plain_text'         => true,
				'email'              => $this,
			),
			'',
			$this->template_base
		);
	}
}
