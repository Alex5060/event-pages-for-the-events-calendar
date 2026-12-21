<?php
/**
 * Plugin Name:       Event Pages for The Events Calendar
 * Plugin URI:        https://github.com/Alex5060/event-pages-for-the-events-calendar
 * Description:       A cleaner single event page for The Events Calendar: a hero header and an event details sidebar.
 * Version:           1.2.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  the-events-calendar
 * Author:            Alex5060
 * Author URI:        https://github.com/Alex5060
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       event-pages-for-the-events-calendar
 * Domain Path:       /languages
 *
 * @package Event_Pages_For_TEC
 */

defined( 'ABSPATH' ) || exit;

define( 'EPTEC_VERSION', '1.2.1' );
define( 'EPTEC_MIN_TEC_VERSION', '6.0' );
define( 'EPTEC_FILE', __FILE__ );
define( 'EPTEC_PATH', plugin_dir_path( __FILE__ ) );
define( 'EPTEC_URL', plugin_dir_url( __FILE__ ) );

/**
 * Tells whether a supported version of The Events Calendar is active.
 *
 * @return bool
 */
function eptec_has_supported_tec() {
	return class_exists( 'Tribe__Events__Main' )
		&& defined( 'Tribe__Events__Main::VERSION' )
		&& version_compare( Tribe__Events__Main::VERSION, EPTEC_MIN_TEC_VERSION, '>=' );
}

/**
 * Loads the plugin once The Events Calendar is available.
 */
function eptec_boot() {
	if ( ! eptec_has_supported_tec() ) {
		if ( is_admin() ) {
			add_action( 'admin_notices', 'eptec_dependency_notice' );
		}

		return;
	}

	require_once EPTEC_PATH . 'includes/functions.php';
	require_once EPTEC_PATH . 'includes/class-settings.php';
	require_once EPTEC_PATH . 'includes/class-event-hero.php';
	require_once EPTEC_PATH . 'includes/class-sidebar.php';

	EPTEC_Event_Hero::instance();
	EPTEC_Sidebar::instance();

	if ( is_admin() ) {
		require_once EPTEC_PATH . 'includes/class-settings-page.php';
		EPTEC_Settings_Page::instance();
	}
}
add_action( 'plugins_loaded', 'eptec_boot', 20 );

/**
 * Loads the bundled translations.
 *
 * Translations from translate.wordpress.org are loaded automatically and take
 * precedence; the bundled files only matter for installs outside the
 * WordPress.org directory.
 */
function eptec_load_textdomain() {
	load_plugin_textdomain(
		'event-pages-for-the-events-calendar',
		false,
		dirname( plugin_basename( EPTEC_FILE ) ) . '/languages'
	);
}
add_action( 'init', 'eptec_load_textdomain' );

/**
 * Explains why the plugin is inactive instead of deactivating it.
 */
function eptec_dependency_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p>%s</p></div>',
		esc_html(
			sprintf(
				/* translators: %s: minimum version of The Events Calendar, e.g. 6.0. */
				__( 'Event Pages for The Events Calendar is installed, but stays inactive until The Events Calendar %s or later is installed and activated.', 'event-pages-for-the-events-calendar' ),
				EPTEC_MIN_TEC_VERSION
			)
		)
	);
}
