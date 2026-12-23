<?php
/**
 * Plugin Name:       EU Withdrawal and Legal Guarantee Compliance
 * Plugin URI:        https://servicios.ayudawp.com
 * Description:       Free EU consumer-rights toolkit: withdrawal function (Directive 2023/2673) and the harmonised legal guarantee notice (Directive 2024/825), checkout consents, Annex I.B model form, Article 16 exclusions, SHA-256 proof, native GDPR integration.
 * Version:           2.6.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Fernando Tellado
 * Author URI:        https://tellado.es
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       eu-withdrawal-compliance
 * WC requires at least: 7.0
 * WC tested up to:   11.4
 *
 * @package AyudaWP_EU_Withdrawal
 */

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'AYUDAWP_EUW_VERSION', '2.6.1' );
define( 'AYUDAWP_EUW_FILE', __FILE__ );
define( 'AYUDAWP_EUW_DIR', plugin_dir_path( __FILE__ ) );
define( 'AYUDAWP_EUW_URL', plugin_dir_url( __FILE__ ) );
define( 'AYUDAWP_EUW_BASENAME', plugin_basename( __FILE__ ) );

// Load core files.
require_once AYUDAWP_EUW_DIR . 'includes/functions-multilang.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-cpt.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-form.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-shortcode.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-handler.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-emails.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-claim.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-admin.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-assets.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-settings.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-woocommerce.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-notes-cleanup.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-emails-wc.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-exclusions.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-checkout-consent.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-order-pay-consent.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-consent-confirmation.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-annex-b.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-guarantee.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-guarantee-checkout.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-guarantee-emails.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-footer-link.php';
require_once AYUDAWP_EUW_DIR . 'includes/functions-privacy.php';
require_once AYUDAWP_EUW_DIR . 'includes/class-ayudawp-euw-promo-banner.php';

/**
 * Activation hook: schedule cleanup task and create default page.
 */
function ayudawp_euw_activate() {

	// Read before anything below stores the version: a brand-new install is the
	// one without it.
	$stored_version = get_option( 'ayudawp_euw_version' );
	$is_new_install = ! $stored_version;

	// A site that had another version and is activated now: the plugin was
	// replaced by hand, or updated while deactivated. Its upgrade routine has
	// more to do than this hook (seed the Permissions from the roles that saw the
	// requests, drop the stored default texts, announce the guarantee notice), and
	// it only runs while the stored version differs, so this hook leaves the
	// version alone for it to run on the next request, which is the redirect that
	// follows the activation. Reactivating the same version changes nothing.
	$is_upgrade = is_string( $stored_version ) && '' !== $stored_version && AYUDAWP_EUW_VERSION !== $stored_version;

	// A brand-new install starts with the harmonised guarantee notice already
	// switched on: it is mandatory from 27 September 2026 for anyone selling
	// goods in the EU, and nobody installing a compliance plugin today wants it
	// off. Sites updating from an earlier version get it off plus a notice
	// instead (see the upgrade routine below), because switching it on for them
	// would change their checkout without anyone asking for it.
	if ( $is_new_install ) {
		update_option( 'ayudawp_euw_guarantee_enabled', 'yes' );
	}

	// Register the CPT and the WooCommerce My Account "withdrawal" endpoint
	// BEFORE flushing rewrite rules. Both register on the `init` hook
	// during normal page loads, but `init` does not run during activation
	// hooks, so we have to call them explicitly here. Otherwise the flush
	// would persist a rewrite ruleset without our endpoint, leading to a
	// 404 on /my-account/withdrawal/.
	ayudawp_euw_register_cpt();
	ayudawp_euw_register_wc_endpoint();
	flush_rewrite_rules();

	// Scope the request CPT to the administrator by granting the dedicated
	// capabilities. On a fresh install only the administrator gets them; the
	// admin opts other roles in from the Permissions section. A site that comes
	// from another version is seeded from the roles that could see the requests
	// before, as its upgrade routine does: seeding it empty here marked the
	// Permissions as set up, and the routine then had nothing left to seed.
	ayudawp_euw_setup_capabilities( $is_upgrade );

	// Activating a new install, a reinstall or the same version stores the version
	// just below, and the upgrade routine then sees nothing to do, so the
	// order-note clean-up has to be queued here, before that (on a site that
	// comes from another version the routine queues it too, and a second queue
	// leaves the pending pass as it is). Only queued: WP-Cron runs it a few seconds at a time
	// (includes/functions-notes-cleanup.php), so activating takes no longer on a
	// shop with millions of comments.
	// It is not tied to $is_new_install: "no stored version" does not mean "no old
	// notes". Deleting the plugin removes the version (uninstall.php) and leaves
	// the order notes, so a reinstall looks brand new and is not; the same goes for
	// the "Activate" link after replacing the plugin by hand or updating it while
	// it was deactivated. The routine counts a site without a version as an old one
	// and skips one that already holds 2.4.4 or later. On a truly new install it is
	// one pass over the notes, in the background.
	ayudawp_euw_maybe_escape_stored_order_notes( $stored_version );

	// Track the version we just installed so subsequent updates can detect
	// schema changes that require another flush_rewrite_rules() pass. Not on a
	// site that comes from another version: see $is_upgrade above.
	if ( ! $is_upgrade ) {
		update_option( 'ayudawp_euw_version', AYUDAWP_EUW_VERSION );
	}

	// Trigger the welcome notice on the next admin page load.
	set_transient( 'ayudawp_euw_just_activated', 1, MINUTE_IN_SECONDS );

	// Create the withdrawal page if it does not exist yet.
	$page_id = (int) get_option( 'ayudawp_euw_page_id', 0 );

	if ( ! $page_id || ! get_post( $page_id ) ) {

		$h2_right = __( 'Your 14-day right of withdrawal', 'eu-withdrawal-compliance' );
		$p_right  = __( 'You have 14 days to withdraw from your purchase, without giving any reason and without penalty: for goods, from the day you receive them; for services and digital content, from the day the contract was concluded. This right comes from Directive 2011/83/EU on consumer rights and from the law that transposes it in your country. Its Article 11a, added by Directive (EU) 2023/2673, is what requires shops to offer this online withdrawal function.', 'eu-withdrawal-compliance' );

		$h2_how = __( 'How to exercise it', 'eu-withdrawal-compliance' );
		$p_how  = __( 'Fill in the form below. You will receive an automatic confirmation by email once your request is registered. The refund will be processed within the legal deadline that applies to your purchase.', 'eu-withdrawal-compliance' );

		$h2_excl = __( 'When the right of withdrawal does not apply', 'eu-withdrawal-compliance' );
		$p_excl  = __( 'EU Directive 2011/83/EU lists several categories of goods and services excluded from the 14-day right of withdrawal. The sections below cover the cases that may apply to this shop — remove the ones you do not sell.', 'eu-withdrawal-compliance' );

		$h3_digital = __( 'Digital content downloaded with your express consent', 'eu-withdrawal-compliance' );
		$p_digital  = __( 'When you purchase digital content (downloadable files, streamed videos, online courses with immediate access, software licences, etc.) and expressly request its immediate supply, acknowledging that you lose the withdrawal right by doing so, the 14-day withdrawal period no longer applies — Art. 16(m) of Directive 2011/83/EU. The express consent is collected at checkout.', 'eu-withdrawal-compliance' );

		$h3_service = __( 'Services started during the withdrawal period at your request', 'eu-withdrawal-compliance' );
		$p_service  = __( 'When you ask us to start providing a service before the 14-day withdrawal period has expired, you may still withdraw, but you owe us a pro-rated amount for the work already performed — Art. 14(3) of Directive 2011/83/EU. Your express request is collected at checkout.', 'eu-withdrawal-compliance' );

		$h3_goods = __( 'Custom-made, perishable, hygiene-sealed or sealed media items', 'eu-withdrawal-compliance' );
		$p_goods  = __( 'Items made to your specifications or clearly personalised, goods likely to deteriorate or expire rapidly (perishables), items sealed for hygiene or health protection and unsealed after delivery, and sealed audio, video or software recordings unsealed after delivery are excluded from the right of withdrawal — Art. 16(a), (c), (d), (e), (i) of Directive 2011/83/EU.', 'eu-withdrawal-compliance' );

		$h3_dated = __( 'Dated accommodation, rentals, catering or leisure services', 'eu-withdrawal-compliance' );
		$p_dated  = __( 'Services tied to a specific date or period of performance — accommodation other than for residential purpose (hotels, vacation rentals), vehicle rental, transport of goods, catering and leisure services such as event tickets — are excluded from the right of withdrawal — Art. 16(l) of Directive 2011/83/EU.', 'eu-withdrawal-compliance' );

		$h2_fin = __( 'Financial services contracts concluded at a distance', 'eu-withdrawal-compliance' );
		$p_fin  = __( 'Credit, insurance, payment and investment services contracted at a distance follow their own withdrawal rules, set out in Chapter IIIa of Directive 2011/83/EU, also added by Directive (EU) 2023/2673. Their withdrawal period is 14 calendar days, or 30 for life insurance and personal pension contracts, counted from the day the contract is concluded or from the day you receive its terms and conditions, if that is later.', 'eu-withdrawal-compliance' );

		// A new install gets the page as a draft, so the sample text can be
		// reviewed before customers see it, and the dashboard notice stays until
		// the page is published. The content itself carries no "sample template,
		// review before publishing" paragraph: that warning used to travel as the
		// first block and went live whenever nobody remembered to delete it. It
		// is shown in the dashboard instead, next to the page selector in
		// Settings, for as long as the page stays untouched.
		$blocks = array(
			sprintf( "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">%s</h2>\n<!-- /wp:heading -->", esc_html( $h2_right ) ),
			sprintf( "<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->", esc_html( $p_right ) ),
			sprintf( "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">%s</h2>\n<!-- /wp:heading -->", esc_html( $h2_how ) ),
			sprintf( "<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->", esc_html( $p_how ) ),
			sprintf( "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">%s</h2>\n<!-- /wp:heading -->", esc_html( $h2_excl ) ),
			sprintf( "<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->", esc_html( $p_excl ) ),
			sprintf( "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">%s</h3>\n<!-- /wp:heading -->", esc_html( $h3_digital ) ),
			sprintf( "<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->", esc_html( $p_digital ) ),
			sprintf( "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">%s</h3>\n<!-- /wp:heading -->", esc_html( $h3_service ) ),
			sprintf( "<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->", esc_html( $p_service ) ),
			sprintf( "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">%s</h3>\n<!-- /wp:heading -->", esc_html( $h3_goods ) ),
			sprintf( "<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->", esc_html( $p_goods ) ),
			sprintf( "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">%s</h3>\n<!-- /wp:heading -->", esc_html( $h3_dated ) ),
			sprintf( "<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->", esc_html( $p_dated ) ),
			sprintf( "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">%s</h2>\n<!-- /wp:heading -->", esc_html( $h2_fin ) ),
			sprintf( "<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->", esc_html( $p_fin ) ),
			'<!-- wp:shortcode -->[ayudawp_withdrawal_form]<!-- /wp:shortcode -->',
		);

		$content = implode( "\n\n", $blocks );

		$new_page_id = wp_insert_post(
			array(
				'post_title'   => __( 'Right of withdrawal', 'eu-withdrawal-compliance' ),
				'post_content' => $content,
				'post_status'  => $is_new_install ? 'draft' : 'publish',
				'post_type'    => 'page',
				'post_author'  => get_current_user_id(),
			),
			true
		);

		if ( ! is_wp_error( $new_page_id ) ) {
			update_option( 'ayudawp_euw_page_id', $new_page_id );

			// Remember which page the plugin wrote, so Settings can tell the
			// bundled template apart from a page the trader has written. The
			// hash is of the content as stored, after any filter on the way in,
			// and is only read on the settings screen. Read raw, as get_post()
			// gives it there: the default display context runs the content
			// through the "post_content" filter, and a third-party callback on
			// it would leave a hash that never matches.
			update_option( 'ayudawp_euw_page_created_id', $new_page_id );
			update_option( 'ayudawp_euw_page_created_hash', md5( (string) get_post_field( 'post_content', $new_page_id, 'raw' ) ), false );
		}
	}
}
register_activation_hook( __FILE__, 'ayudawp_euw_activate' );

/**
 * Deactivation hook.
 */
function ayudawp_euw_deactivate() {
	flush_rewrite_rules();

	// A pending clean-up of order notes keeps its place in its option; the
	// activation schedules it again (ayudawp_euw_maybe_escape_stored_order_notes()).
	ayudawp_euw_unschedule_notes_cleanup();
}
register_deactivation_hook( __FILE__, 'ayudawp_euw_deactivate' );

/**
 * Whether this site had the plugin before the current run.
 *
 * The upgrade routine also runs where the plugin was never installed: on each
 * subsite of a network activation, because register_activation_hook() only runs
 * on the site where the network admin clicked, and anywhere the plugin is
 * switched on without its activation hook. Those sites store no version. Neither
 * did 1.0.0, so a site without one still counts as a previous install when it
 * already holds withdrawal requests.
 *
 * @param mixed $stored_version The ayudawp_euw_version option read before this run.
 * @return bool
 */
function ayudawp_euw_had_previous_install( $stored_version ) {

	if ( is_string( $stored_version ) && '' !== $stored_version ) {
		return true;
	}

	// Every status: "any" leaves out the trash (and auto-drafts), and a site whose
	// requests are all in the trash had the plugin before all the same.
	$existing = get_posts(
		array(
			'post_type'     => 'ayudawp_withdrawal',
			'post_status'   => array_values( get_post_stati() ),
			'numberposts'   => 1,
			'fields'        => 'ids',
			'no_found_rows' => true,
		)
	);

	return ! empty( $existing );
}

/**
 * Upgrade routine: runs once after the plugin version changes.
 *
 * Runs at init priority 100 (after add_rewrite_endpoint registers our
 * endpoint at default priority 10), so the new ruleset includes
 * /my-account/withdrawal/. Only triggers when the stored version differs
 * from the running version, so we never pay the cost on regular requests.
 *
 * Without the flush, users updating from 1.0.0 (where the activation hook
 * flushed before the endpoint was registered) would keep getting a 404
 * on the My Account withdrawal endpoint until they manually re-saved
 * the Permalinks settings page.
 */
function ayudawp_euw_maybe_flush_rewrite_rules() {

	// The version this site had before this run: the clean-up below depends on it,
	// and it is overwritten at the end.
	$stored_version = get_option( 'ayudawp_euw_version' );

	if ( AYUDAWP_EUW_VERSION === $stored_version ) {
		return;
	}

	flush_rewrite_rules();

	// Set up the scoped CPT capabilities on upgrade. The first run seeds the
	// Permissions option from the roles that could see requests before (those
	// with edit_others_posts), so an existing site keeps its current access
	// until the admin tightens it from the Permissions section. Only a site that
	// had the plugin before is seeded: a subsite of a network activation reaches
	// this routine without ever having had it (the activation hook runs on the
	// main site only), and seeding there gave its editors the requests.
	ayudawp_euw_setup_capabilities( ayudawp_euw_had_previous_install( $stored_version ) );

	// Drop the settings that merely store a bundled default text, so those
	// texts go back to following the language of each visitor. Installs
	// updating from 2.1.1 or earlier stored them the first time the settings
	// page was saved, because the editors used to pre-fill each field.
	ayudawp_euw_clear_stored_default_texts();

	// Neutralise the "< tag" sequences that order notes written up to 2.4.2 kept
	// and WooCommerce printed as markup on the order screen. Idempotent, and only
	// for a site that comes from before 2.4.4. Only queued for WP-Cron: up to
	// 2.4.5 it ran here, and on a shop with millions of comments this request took
	// minutes while every request arriving meanwhile started another pass.
	ayudawp_euw_maybe_escape_stored_order_notes( $stored_version );

	// The guarantee notice module arrives switched off on an existing shop, and
	// announces itself in the dashboard: it prints an official full-page notice
	// right above the place-order button, which is not a change to make on
	// someone's checkout while they are not looking. `false` tells an install
	// that never saw the option apart from one that switched it off on purpose.
	if ( false === get_option( 'ayudawp_euw_guarantee_enabled', false ) ) {
		update_option( 'ayudawp_euw_guarantee_enabled', 'no' );
		update_option( 'ayudawp_euw_guarantee_announce', 'yes' );
	}

	update_option( 'ayudawp_euw_version', AYUDAWP_EUW_VERSION );
}
add_action( 'init', 'ayudawp_euw_maybe_flush_rewrite_rules', 100 );

/**
 * Declare WooCommerce HPOS compatibility.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				__FILE__,
				true
			);
		}
	}
);

/**
 * Resolve the URL of the settings page.
 *
 * @return string
 */
function ayudawp_euw_get_settings_url() {

	return admin_url( 'edit.php?post_type=ayudawp_withdrawal&page=ayudawp-euw-settings' );
}

/**
 * Add quick links (Settings, Withdrawals) to the plugin row in Plugins screen.
 *
 * @param array $links Existing action links.
 * @return array
 */
function ayudawp_euw_plugin_action_links( $links ) {

	$custom = array(
		'settings'    => sprintf(
			'<a href="%s">%s</a>',
			esc_url( ayudawp_euw_get_settings_url() ),
			esc_html__( 'Settings', 'eu-withdrawal-compliance' )
		),
		'withdrawals' => sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'edit.php?post_type=ayudawp_withdrawal' ) ),
			esc_html__( 'Withdrawals', 'eu-withdrawal-compliance' )
		),
	);

	return array_merge( $custom, $links );
}
add_filter( 'plugin_action_links_' . AYUDAWP_EUW_BASENAME, 'ayudawp_euw_plugin_action_links' );

/**
 * Show a one-time admin notice right after the plugin is activated.
 */
function ayudawp_euw_activation_notice() {

	if ( ! get_transient( 'ayudawp_euw_just_activated' ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	delete_transient( 'ayudawp_euw_just_activated' );

	$page_id   = (int) get_option( 'ayudawp_euw_page_id', 0 );
	$page      = $page_id ? get_post( $page_id ) : null;
	$page_edit = $page ? get_edit_post_link( $page_id ) : '';

	// A new install creates the page as a draft, so the notice has to say that
	// customers cannot reach the form yet. Only for the draft the plugin wrote:
	// a reactivation finding some other unpublished page did not create it.
	$page_unpublished = $page
		&& 'draft' === $page->post_status
		&& $page_id === absint( get_option( 'ayudawp_euw_page_created_id', 0 ) );
	?>
	<div class="notice notice-success is-dismissible">
		<p>
			<strong><?php esc_html_e( 'EU Withdrawal and Legal Guarantee Compliance is active.', 'eu-withdrawal-compliance' ); ?></strong>
		</p>
		<p>
			<?php
			if ( $page_unpublished ) {
				esc_html_e( 'A "Right of withdrawal" page with a sample legal template was created as a draft. Review the text with your legal advisor and publish it: until then customers cannot reach the withdrawal form, and the links to it stay hidden. Then link the page from your footer and configure the notification email.', 'eu-withdrawal-compliance' );
			} else {
				esc_html_e( 'A "Right of withdrawal" page with a sample legal template was created automatically. Review the text, link the page from your footer and configure the notification email.', 'eu-withdrawal-compliance' );
			}
			?>
		</p>
		<p>
			<a href="<?php echo esc_url( ayudawp_euw_get_settings_url() ); ?>" class="button button-primary">
				<?php esc_html_e( 'Open settings', 'eu-withdrawal-compliance' ); ?>
			</a>
			<?php if ( $page_edit ) : ?>
				<a href="<?php echo esc_url( $page_edit ); ?>" class="button">
					<?php
					if ( $page_unpublished ) {
						esc_html_e( 'Review and publish the page', 'eu-withdrawal-compliance' );
					} else {
						esc_html_e( 'Edit withdrawal page', 'eu-withdrawal-compliance' );
					}
					?>
				</a>
			<?php endif; ?>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'ayudawp_euw_activation_notice' );
