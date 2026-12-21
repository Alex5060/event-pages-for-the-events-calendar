<?php
/**
 * Bootstrap of the single event hero module.
 *
 * @package Alex_TEC_Components
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-event-hero.php';

Alex_TEC_Event_Hero::instance();

/**
 * Renders the hero of an event.
 *
 * Public API for themes that provide their own
 * `tribe/events/single-event-blocks.php` template.
 *
 * @param int|null $event_id Event ID, defaults to the current post.
 */
function alex_tec_components_render_event_hero( $event_id = null ) {
	Alex_TEC_Event_Hero::instance()->render( $event_id );
}
