<?php
/**
 * Données, rendu et intégration TEC du hero.
 *
 * @package Alex_TEC_Components
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gère le composant hero d'un événement.
 */
class Alex_TEC_Event_Hero {

	/**
	 * Instance partagée.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Retourne l'instance partagée.
	 *
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Branche les assets et l'override ciblé.
	 */
	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'tribe_template_file', array( $this, 'filter_template_file' ), 20, 3 );
	}

	/**
	 * Charge le CSS uniquement sur une fiche événement.
	 */
	public function enqueue_assets() {
		if ( is_singular( 'tribe_events' ) ) {
			wp_enqueue_style(
				'alex-tec-single-event-hero',
				ALEX_TEC_COMPONENTS_URL . 'modules/single-event-hero/assets/single-event-hero.css',
				array(),
				ALEX_TEC_COMPONENTS_VERSION
			);
		}
	}

	/**
	 * Remplace le template TEC par défaut, sans prendre le pas sur un thème.
	 *
	 * @param string          $file Chemin sélectionné par TEC.
	 * @param string[]        $name Segments du nom de template.
	 * @param Tribe__Template $template Moteur TEC.
	 * @return string
	 */
	public function filter_template_file( $file, $name, $template ) {
		unset( $template );

		$template_name = implode( '/', (array) $name );

		if ( 'single-event-blocks' !== $template_name ) {
			return $file;
		}

		$normalized_file       = wp_normalize_path( $file );
		$themes_directory_path = wp_normalize_path( get_theme_root() ) . '/';

		if ( 0 === strpos( $normalized_file, $themes_directory_path ) ) {
			return $file;
		}

		$override = __DIR__ . '/../tec-templates/single-event-blocks.php';
		return is_readable( $override ) ? $override : $file;
	}

	/**
	 * Retourne les données nécessaires au hero.
	 *
	 * @param int|null $event_id Identifiant de l'événement.
	 * @return array<string, string>
	 */
	public function get_data( $event_id = null ) {
		$event_id = $event_id ? absint( $event_id ) : get_the_ID();

		if ( ! $event_id ) {
			return array();
		}

		$venue = $this->get_venue_data( $event_id );
		$data  = array(
			'title'      => get_the_title( $event_id ),
			'date_line'  => $this->get_date_line( $event_id ),
			'venue_name' => $venue['name'],
			'address'    => $venue['address'],
			'cost'       => $this->get_cost_label( $event_id ),
		);

		/**
		 * Filtre les données neutres du hero.
		 *
		 * @param array<string, string> $data Données du composant.
		 * @param int                   $event_id Identifiant de l'événement.
		 */
		$data = apply_filters( 'alex_tec_event_hero_data', $data, $event_id );

		/**
		 * Filtre historique conservé pour CLAIR.
		 *
		 * @param array<string, string> $data Données du composant.
		 * @param int                   $event_id Identifiant de l'événement.
		 */
		return apply_filters( 'clair_event_hero_data', $data, $event_id );
	}

	/**
	 * Affiche le composant.
	 *
	 * @param int|null $event_id Identifiant de l'événement.
	 */
	public function render( $event_id = null ) {
		$event_hero = $this->get_data( $event_id );

		if ( ! $event_hero ) {
			return;
		}

		require __DIR__ . '/../views/hero.php';
	}

	/**
	 * Normalise le prix.
	 *
	 * @param int $event_id Identifiant.
	 * @return string
	 */
	private function get_cost_label( $event_id ) {
		$cost = function_exists( 'tribe_get_cost' ) ? tribe_get_cost( $event_id, true ) : '';

		if ( '' === $cost || null === $cost ) {
			return '';
		}

		$normalized = trim( wp_strip_all_tags( (string) $cost ) );
		$digits     = preg_replace( '/[^\d.,]/', '', $normalized );

		if ( '' === $digits ) {
			return $normalized;
		}

		return (float) str_replace( ',', '.', $digits ) <= 0.0001
			? __( 'Gratuit', 'alex-tec-components' )
			: $normalized;
	}

	/**
	 * Retourne la date et les heures sur une ligne.
	 *
	 * @param int $event_id Identifiant.
	 * @return string
	 */
	private function get_date_line( $event_id ) {
		if ( ! function_exists( 'tribe_get_start_date' ) ) {
			return '';
		}

		$date       = tribe_get_start_date( $event_id, false, get_option( 'date_format' ) );
		$start_time = tribe_get_start_date( $event_id, false, get_option( 'time_format' ) );
		$end_time   = function_exists( 'tribe_get_end_date' )
			? tribe_get_end_date( $event_id, false, get_option( 'time_format' ) )
			: '';
		$time       = $start_time;

		if ( $start_time && $end_time && $start_time !== $end_time ) {
			$time = $start_time . ' – ' . $end_time;
		}

		return $time ? trim( $date . ' · ' . $time ) : $date;
	}

	/**
	 * Retourne le nom et l'adresse du lieu.
	 *
	 * @param int $event_id Identifiant.
	 * @return array{name:string,address:string}
	 */
	private function get_venue_data( $event_id ) {
		$venue_id = (int) get_post_meta( $event_id, '_EventVenueID', true );

		if ( ! $venue_id && function_exists( 'tribe_get_venue_id' ) ) {
			$venue_id = (int) tribe_get_venue_id( $event_id );
		}

		$name    = $venue_id ? get_the_title( $venue_id ) : '';
		$street  = $venue_id ? (string) get_post_meta( $venue_id, '_VenueAddress', true ) : '';
		$zip     = $venue_id ? (string) get_post_meta( $venue_id, '_VenueZip', true ) : '';
		$city    = $venue_id ? (string) get_post_meta( $venue_id, '_VenueCity', true ) : '';
		$country = $venue_id ? (string) get_post_meta( $venue_id, '_VenueCountry', true ) : '';
		$address = implode(
			', ',
			array_filter(
				array(
					trim( $street ),
					trim( $zip . ' ' . $city ),
					trim( $country ),
				)
			)
		);

		if ( ! $address ) {
			$fallback_city = function_exists( 'tribe_get_city' ) ? (string) tribe_get_city( $event_id ) : '';
			$address       = $name;

			if ( $fallback_city && false === stripos( $address, $fallback_city ) ) {
				$address = trim( $address . ', ' . $fallback_city, ', ' );
			}
		}

		return array(
			'name'    => $name,
			'address' => $address,
		);
	}
}
