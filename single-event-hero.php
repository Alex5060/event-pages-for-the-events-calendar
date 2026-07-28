<?php
/**
 * Bootstrap du hero d'événement.
 *
 * @package Alex_TEC_Components
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-event-hero.php';

Alex_TEC_Event_Hero::instance();

/**
 * API publique du composant.
 *
 * @param int|null $event_id Identifiant de l'événement.
 */
function alex_tec_components_render_event_hero( $event_id = null ) {
	Alex_TEC_Event_Hero::instance()->render( $event_id );
}

/**
 * Enregistre l'ancienne API après le chargement du thème.
 *
 * Le délai évite une collision avec une ancienne version du thème CLAIR qui
 * déclare encore elle-même cette fonction.
 */
function alex_tec_components_register_legacy_hero_function() {
	if ( function_exists( 'clair_render_event_hero' ) ) {
		return;
	}

	/**
	 * Compatibilité avec l'ancien override du thème CLAIR.
	 *
	 * @param int|null $event_id Identifiant de l'événement.
	 */
	function clair_render_event_hero( $event_id = null ) {
		alex_tec_components_render_event_hero( $event_id );
	}
}
add_action( 'after_setup_theme', 'alex_tec_components_register_legacy_hero_function', 20 );
