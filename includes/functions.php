<?php
/**
 * Helpers shared by the modules.
 *
 * @package Alex_TEC_Components
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the path of a module view, letting the theme override it.
 *
 * A theme (or child theme) can copy a view to
 * `alex-tec-components/<module>/<view>.php` to replace it.
 *
 * @param string $module Module folder name, e.g. `single-event-hero`.
 * @param string $view   View name without extension, e.g. `hero`.
 * @return string Absolute path of the view to include.
 */
function alex_tec_components_locate_view( $module, $view ) {
	$module   = sanitize_key( $module );
	$view     = sanitize_key( $view );
	$default  = ALEX_TEC_COMPONENTS_PATH . 'modules/' . $module . '/views/' . $view . '.php';
	$override = locate_template( 'alex-tec-components/' . $module . '/' . $view . '.php' );
	$path     = $override ? $override : $default;

	/**
	 * Filters the path of a module view.
	 *
	 * @param string $path    Path that will be included.
	 * @param string $module  Module folder name.
	 * @param string $view    View name.
	 * @param string $default Path of the view shipped with the plugin.
	 */
	$path = (string) apply_filters( 'alex_tec_components_view_path', $path, $module, $view, $default );

	return is_readable( $path ) ? $path : $default;
}
