<?php
/**
 * Plugin Name:       Afojet New Post Alerts
 * Plugin URI:        https://wordpress.org/plugins/afojet-new-post-alerts/
 * Description:       Let readers subscribe to your blog on WhatsApp and send them your new posts with one click, through the official WhatsApp Cloud API or the Afojet WhatsApp API.
 * Version:           1.1.1
 * Author:            Afojet Infotech
 * Author URI:        https://www.afojet.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       afojet-new-post-alerts
 * Domain Path:       /languages
 * Requires at least: 6.2
 * Requires PHP:      7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AFPP_VERSION', '1.1.1' );
define( 'AFPP_DB_VERSION', '3' );
define( 'AFPP_FILE', __FILE__ );
define( 'AFPP_PATH', plugin_dir_path( __FILE__ ) );
define( 'AFPP_URL', plugin_dir_url( __FILE__ ) );
define( 'AFPP_PRO_URL', 'https://www.afojet.com/product/afojet-new-post-alerts-pro' );
define( 'AFPP_SUPPORT_URL', 'https://www.afojet.com/support' );

require_once AFPP_PATH . 'includes/class-afpp-settings.php';
require_once AFPP_PATH . 'includes/class-afpp-db.php';
require_once AFPP_PATH . 'includes/class-afpp-whatsapp.php';
require_once AFPP_PATH . 'includes/class-afpp-countries.php';
require_once AFPP_PATH . 'includes/class-afpp-privacy.php';
require_once AFPP_PATH . 'includes/class-afpp-providers.php';
require_once AFPP_PATH . 'includes/class-afpp-subscribers.php';
require_once AFPP_PATH . 'includes/class-afpp-broadcast.php';
require_once AFPP_PATH . 'includes/class-afpp-subscribe-form.php';
require_once AFPP_PATH . 'includes/class-afpp-webhook.php';
require_once AFPP_PATH . 'includes/class-afpp-admin.php';
require_once AFPP_PATH . 'includes/class-afpp-guide.php';
require_once AFPP_PATH . 'includes/class-afpp-template-maker.php';
require_once AFPP_PATH . 'includes/class-afpp-promo.php';

/**
 * Main plugin bootstrap.
 */
final class AFPP_Plugin {

	/** True when the Pro add-on is installed, active and licensed. Pro sets this through the filter. */
	public static function is_pro() {
		return (bool) apply_filters( 'afpp_is_pro', false );
	}

	/** Plugin version plus file time, so browsers load the new file after every update. */
	public static function asset_version( $relative ) {
		$file = AFPP_PATH . $relative;
		return AFPP_VERSION . ( file_exists( $file ) ? '.' . filemtime( $file ) : '' );
	}

	public static function boot() {
		AFPP_DB::maybe_upgrade();
		AFPP_Broadcast::instance();
		AFPP_Subscribe_Form::instance();
		AFPP_Webhook::instance();
		new AFPP_Privacy();

		if ( is_admin() ) {
			AFPP_Admin::instance();
			new AFPP_Template_Maker();
			new AFPP_Promo();
		}

		do_action( 'afpp_loaded' );
	}

	public static function activate() {
		AFPP_DB::install();
		AFPP_Settings::ensure_webhook_token();
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( AFPP_Broadcast::CRON );
	}
}

add_action( 'plugins_loaded', array( 'AFPP_Plugin', 'boot' ), 10 );
register_activation_hook( __FILE__, array( 'AFPP_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'AFPP_Plugin', 'deactivate' ) );
