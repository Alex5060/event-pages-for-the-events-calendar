<?php
/**
 * Plugin settings: schema, defaults, sanitizing and front-end helpers.
 *
 * @package Event_Pages_For_TEC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads and sanitizes the plugin settings, stored in one versioned option.
 *
 * The settings only change defaults: every filter of the plugin still runs
 * after them and has the last word.
 */
class EPTEC_Settings {

	const OPTION         = 'eptec_settings';
	const SCHEMA_VERSION = 1;

	/**
	 * Settings read during this request.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $cache = null;

	/**
	 * Device keys, from the widest to the narrowest screen.
	 *
	 * @return string[]
	 */
	public static function devices() {
		return array( 'desktop', 'tablet', 'mobile' );
	}

	/**
	 * Device labels.
	 *
	 * @return array<string, string>
	 */
	public static function device_labels() {
		return array(
			'desktop' => __( 'Desktop', 'event-pages-for-the-events-calendar' ),
			'tablet'  => __( 'Tablet', 'event-pages-for-the-events-calendar' ),
			'mobile'  => __( 'Mobile', 'event-pages-for-the-events-calendar' ),
		);
	}

	/**
	 * Hero elements that can be hidden. The title and the status are always shown.
	 *
	 * @return array<string, string>
	 */
	public static function hero_elements() {
		return array(
			'terms'    => __( 'Categories', 'event-pages-for-the-events-calendar' ),
			'date'     => __( 'Date and time', 'event-pages-for-the-events-calendar' ),
			'venue'    => __( 'Venue and address', 'event-pages-for-the-events-calendar' ),
			'cost'     => __( 'Price badge', 'event-pages-for-the-events-calendar' ),
			'calendar' => __( '"Add to calendar" links', 'event-pages-for-the-events-calendar' ),
		);
	}

	/**
	 * Sidebar sections managed by the settings, in default order.
	 *
	 * @return array<string, string>
	 */
	public static function sidebar_sections() {
		$sections = array(
			'datetime'  => __( 'Date and time, with "Add to calendar"', 'event-pages-for-the-events-calendar' ),
			'venue'     => __( 'Venue', 'event-pages-for-the-events-calendar' ),
			'price'     => __( 'Price', 'event-pages-for-the-events-calendar' ),
			'tickets'   => __( 'RSVP and tickets (Event Tickets)', 'event-pages-for-the-events-calendar' ),
			'website'   => __( 'Website', 'event-pages-for-the-events-calendar' ),
			'organizer' => __( 'Organizer', 'event-pages-for-the-events-calendar' ),
			'free'      => __( 'Free zone (synced pattern)', 'event-pages-for-the-events-calendar' ),
		);

		// Only listed when Event Tickets is active.
		if ( ! EPTEC_Sidebar::has_event_tickets() ) {
			unset( $sections['tickets'] );
		}

		return $sections;
	}

	/**
	 * Default settings: the behavior of the plugin before the settings page.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		$all = self::devices();

		return array(
			'version' => self::SCHEMA_VERSION,
			'hero'    => array(
				'enabled'  => true,
				'elements' => array(
					'terms'    => $all,
					'date'     => $all,
					'venue'    => $all,
					'cost'     => $all,
					'calendar' => array(),
				),
			),
			'sidebar' => array(
				'enabled'         => true,
				'position'        => 'right',
				'mobile_position' => 'before',
				'order'           => array_keys( self::sidebar_sections() ),
				'sections'        => array_fill_keys( array_keys( self::sidebar_sections() ), $all ),
				'free_pattern'    => 0,
			),
		);
	}

	/**
	 * Returns the settings, merged with the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get() {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = self::sanitize( is_array( $stored ) ? $stored : array() );
		}

		return self::$cache;
	}

	/**
	 * Forgets the settings read during this request.
	 */
	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Sanitizes settings coming from the form or the database.
	 *
	 * Missing keys take their default value, except device lists: an absent
	 * list means every box was unchecked, as browsers do not send them.
	 *
	 * @param mixed $input Raw settings.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$from_db  = ! isset( $input['_form'] );
		$hero_in  = isset( $input['hero'] ) && is_array( $input['hero'] ) ? $input['hero'] : array();
		$side_in  = isset( $input['sidebar'] ) && is_array( $input['sidebar'] ) ? $input['sidebar'] : array();
		$output   = $defaults;

		$output['hero']['enabled'] = self::sanitize_bool( $hero_in, 'enabled', $defaults['hero']['enabled'], $from_db );

		foreach ( array_keys( self::hero_elements() ) as $element ) {
			$output['hero']['elements'][ $element ] = self::sanitize_devices(
				isset( $hero_in['elements'] ) && is_array( $hero_in['elements'] ) ? $hero_in['elements'] : array(),
				$element,
				$defaults['hero']['elements'][ $element ],
				$from_db
			);
		}

		$output['sidebar']['enabled']         = self::sanitize_bool( $side_in, 'enabled', $defaults['sidebar']['enabled'], $from_db );
		$output['sidebar']['position']        = isset( $side_in['position'] ) && 'left' === $side_in['position'] ? 'left' : 'right';
		$output['sidebar']['mobile_position'] = isset( $side_in['mobile_position'] ) && 'after' === $side_in['mobile_position'] ? 'after' : 'before';
		$output['sidebar']['free_pattern']    = isset( $side_in['free_pattern'] ) ? absint( $side_in['free_pattern'] ) : 0;

		// Order: known sections only, each once, missing ones appended.
		$known = array_keys( self::sidebar_sections() );
		$order = isset( $side_in['order'] ) ? (array) $side_in['order'] : array();

		if ( is_string( $side_in['order'] ?? null ) ) {
			$order = explode( ',', $side_in['order'] );
		}

		$order = array_values( array_unique( array_intersect( array_map( 'sanitize_key', array_map( 'strval', $order ) ), $known ) ) );

		$output['sidebar']['order'] = array_merge( $order, array_values( array_diff( $known, $order ) ) );

		foreach ( $known as $section ) {
			$output['sidebar']['sections'][ $section ] = self::sanitize_devices(
				isset( $side_in['sections'] ) && is_array( $side_in['sections'] ) ? $side_in['sections'] : array(),
				$section,
				$defaults['sidebar']['sections'][ $section ],
				$from_db
			);
		}

		return $output;
	}

	/**
	 * Sanitizes a checkbox.
	 *
	 * @param array<string, mixed> $input   Input group.
	 * @param string               $key     Key.
	 * @param bool                 $default Default value.
	 * @param bool                 $from_db Whether the input comes from the database.
	 * @return bool
	 */
	private static function sanitize_bool( array $input, $key, $default, $from_db ) {
		if ( ! array_key_exists( $key, $input ) ) {
			return $from_db ? $default : false;
		}

		return (bool) $input[ $key ];
	}

	/**
	 * Sanitizes a device list.
	 *
	 * @param array<string, mixed> $input   Input group.
	 * @param string               $key     Key.
	 * @param string[]             $default Default devices.
	 * @param bool                 $from_db Whether the input comes from the database.
	 * @return string[]
	 */
	private static function sanitize_devices( array $input, $key, array $default, $from_db ) {
		if ( ! array_key_exists( $key, $input ) ) {
			return $from_db ? $default : array();
		}

		$devices = array_map( 'strval', (array) $input[ $key ] );

		// Keep the canonical order.
		return array_values( array_intersect( self::devices(), $devices ) );
	}

	/**
	 * Devices on which a hero element is visible.
	 *
	 * @param string $element Element key.
	 * @return string[]
	 */
	public static function hero_devices( $element ) {
		$settings = self::get();

		return isset( $settings['hero']['elements'][ $element ] ) ? $settings['hero']['elements'][ $element ] : self::devices();
	}

	/**
	 * Devices on which a sidebar section is visible. Sections the settings do
	 * not know (added by a filter) are visible everywhere.
	 *
	 * @param string $section Section ID.
	 * @return string[]
	 */
	public static function section_devices( $section ) {
		$settings = self::get();

		return isset( $settings['sidebar']['sections'][ $section ] ) ? $settings['sidebar']['sections'][ $section ] : self::devices();
	}

	/**
	 * CSS classes hiding an element on the devices it is not shown on.
	 *
	 * @param string[] $devices Devices where the element is visible.
	 * @return string Space-separated classes, empty when visible everywhere.
	 */
	public static function visibility_classes( array $devices ) {
		$classes = array();

		foreach ( array_diff( self::devices(), $devices ) as $device ) {
			$classes[] = 'eptec-hide-' . $device;
		}

		return implode( ' ', $classes );
	}

	/**
	 * Breakpoints, in pixels: the largest width of mobile and tablet screens.
	 *
	 * Astra's breakpoints are used when the theme is active.
	 *
	 * @return array{mobile:int,tablet:int}
	 */
	public static function breakpoints() {
		$breakpoints = array(
			'mobile' => 600,
			'tablet' => 1024,
		);

		if ( function_exists( 'astra_get_mobile_breakpoint' ) && function_exists( 'astra_get_tablet_breakpoint' ) ) {
			$breakpoints = array(
				'mobile' => (int) astra_get_mobile_breakpoint(),
				'tablet' => (int) astra_get_tablet_breakpoint(),
			);
		}

		/**
		 * Filters the breakpoints used by the per-device visibility and the
		 * single-column layout.
		 *
		 * @param array{mobile:int,tablet:int} $breakpoints Largest width, in
		 *                                                  pixels, of mobile
		 *                                                  and tablet screens.
		 */
		$breakpoints = (array) apply_filters( 'eptec_breakpoints', $breakpoints );

		$mobile = isset( $breakpoints['mobile'] ) ? max( 1, (int) $breakpoints['mobile'] ) : 600;
		$tablet = isset( $breakpoints['tablet'] ) ? max( $mobile + 1, (int) $breakpoints['tablet'] ) : max( $mobile + 1, 1024 );

		return array(
			'mobile' => $mobile,
			'tablet' => $tablet,
		);
	}

	/**
	 * CSS of the per-device visibility classes.
	 *
	 * @return string
	 */
	public static function visibility_css() {
		$breakpoints = self::breakpoints();

		return sprintf(
			'@media (max-width:%1$dpx){.eptec-hide-mobile{display:none!important}}' .
			'@media (min-width:%2$dpx) and (max-width:%3$dpx){.eptec-hide-tablet{display:none!important}}' .
			'@media (min-width:%4$dpx){.eptec-hide-desktop{display:none!important}}',
			$breakpoints['mobile'],
			$breakpoints['mobile'] + 1,
			$breakpoints['tablet'],
			$breakpoints['tablet'] + 1
		);
	}

	/**
	 * Devices on which the date, then the venue, are visible nowhere.
	 *
	 * The status needs no check: it is always shown, in the hero or, when the
	 * hero is off, at the top of the sidebar.
	 *
	 * @param array<string, mixed>|null $settings Settings, the saved ones by default.
	 * @return array<string, string[]> Devices keyed by `date` and `venue`.
	 */
	public static function get_gaps( $settings = null ) {
		$settings = null === $settings ? self::get() : $settings;

		// Both off: The Events Calendar page is left as it is.
		if ( empty( $settings['hero']['enabled'] ) && empty( $settings['sidebar']['enabled'] ) ) {
			return array();
		}

		$checks = array(
			'date'  => array( 'date', 'datetime' ),
			'venue' => array( 'venue', 'venue' ),
		);
		$gaps     = array();

		foreach ( $checks as $key => $pair ) {
			list( $hero_element, $section ) = $pair;

			$visible = array();

			if ( ! empty( $settings['hero']['enabled'] ) ) {
				$visible = array_merge( $visible, (array) $settings['hero']['elements'][ $hero_element ] );
			}

			if ( ! empty( $settings['sidebar']['enabled'] ) ) {
				$visible = array_merge( $visible, (array) $settings['sidebar']['sections'][ $section ] );
			}

			$missing = array_values( array_diff( self::devices(), $visible ) );

			if ( $missing ) {
				$gaps[ $key ] = $missing;
			}
		}

		return $gaps;
	}
}
