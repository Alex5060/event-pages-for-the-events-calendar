<?php
/**
 * Helper functions.
 *
 * @package Event_Pages_For_TEC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the path of a view, letting the theme override it.
 *
 * A theme (or child theme) can copy a view to
 * `event-pages-for-the-events-calendar/<view>.php` to replace it.
 *
 * @param string $view View name without extension, e.g. `hero`.
 * @return string Absolute path of the view to include.
 */
function eptec_locate_view( $view ) {
	$view     = sanitize_key( $view );
	$default  = EPTEC_PATH . 'views/' . $view . '.php';
	$override = locate_template( 'event-pages-for-the-events-calendar/' . $view . '.php' );
	$path     = $override ? $override : $default;

	/**
	 * Filters the path of a view.
	 *
	 * @param string $path    Path that will be included.
	 * @param string $view    View name.
	 * @param string $default Path of the view shipped with the plugin.
	 */
	$path = (string) apply_filters( 'eptec_view_path', $path, $view, $default );

	return is_readable( $path ) ? $path : $default;
}

/**
 * Renders the hero of an event.
 *
 * Public API for themes that provide their own
 * `tribe/events/single-event-blocks.php` template.
 *
 * @param int|null $event_id Event ID, defaults to the current post.
 */
function eptec_render_event_hero( $event_id = null ) {
	EPTEC_Event_Hero::instance()->render( $event_id );
}

/**
 * Returns the classes hiding a hero element on some screens, with a leading
 * space, for use in a `class` attribute of a hero view.
 *
 * @param array<string, mixed> $event_hero Hero data.
 * @param string               $element    `terms`, `date`, `venue`, `cost` or `calendar`.
 * @return string
 */
function eptec_hero_visibility_class( $event_hero, $element ) {
	$classes = isset( $event_hero['visibility'][ $element ] ) ? trim( (string) $event_hero['visibility'][ $element ] ) : '';

	return '' === $classes ? '' : ' ' . $classes;
}
