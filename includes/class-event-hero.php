<?php
/**
 * Data, rendering and The Events Calendar integration of the hero.
 *
 * @package Event_Pages_For_TEC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles the hero header of a single event.
 */
class EPTEC_Event_Hero {

	const STYLE_HANDLE = 'eptec-hero';

	/**
	 * Shared instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * IDs of the events whose hero has been rendered during this request.
	 *
	 * @var array<int, true>
	 */
	private $rendered = array();

	/**
	 * Returns the shared instance.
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
	 * Registers the hooks.
	 */
	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'tribe_template_file', array( $this, 'filter_template_file' ), 20, 3 );
		add_filter( 'render_block_tribe/event-datetime', array( $this, 'filter_datetime_block' ), 10, 2 );
	}

	/**
	 * Enqueues the stylesheet on single events only.
	 */
	public function enqueue_assets() {
		if ( ! is_singular( 'tribe_events' ) ) {
			return;
		}

		// Also holds the badge styles, used by the sidebar when the hero is off.
		wp_enqueue_style(
			self::STYLE_HANDLE,
			EPTEC_URL . 'assets/css/hero.css',
			array(),
			EPTEC_VERSION
		);

		wp_register_style( 'eptec-visibility', false, array(), EPTEC_VERSION );
		wp_enqueue_style( 'eptec-visibility' );
		wp_add_inline_style( 'eptec-visibility', EPTEC_Settings::visibility_css() );
	}

	/**
	 * Tells whether the hero is shown for an event.
	 *
	 * @param int $event_id Event ID.
	 * @return bool
	 */
	public function is_enabled( $event_id ) {
		$settings = EPTEC_Settings::get();

		/**
		 * Filters whether the hero is shown.
		 *
		 * @param bool $enabled  Default from the settings, true.
		 * @param int  $event_id Event ID.
		 */
		return (bool) apply_filters( 'eptec_hero_enabled', ! empty( $settings['hero']['enabled'] ), (int) $event_id );
	}

	/**
	 * Replaces The Events Calendar default block template, never a theme one.
	 *
	 * @param string          $file     Path selected by The Events Calendar.
	 * @param string[]        $name     Template name segments.
	 * @param Tribe__Template $template Template engine.
	 * @return string
	 */
	public function filter_template_file( $file, $name, $template ) {
		unset( $template );

		$template_name = implode( '/', (array) $name );

		if ( 'single-event-blocks' !== $template_name ) {
			return $file;
		}

		$event_id = (int) get_queried_object_id();

		if ( $event_id && ! $this->is_enabled( $event_id ) && ! EPTEC_Sidebar::instance()->is_enabled( $event_id ) ) {
			return $file;
		}

		$normalized_file       = wp_normalize_path( $file );
		$themes_directory_path = wp_normalize_path( get_theme_root() ) . '/';

		if ( 0 === strpos( $normalized_file, $themes_directory_path ) ) {
			return $file;
		}

		$override = EPTEC_PATH . 'tec-templates/single-event-blocks.php';
		return is_readable( $override ) ? $override : $file;
	}

	/**
	 * Hides the "Event Date Time" block, which repeats the hero information.
	 *
	 * @param string               $block_content Rendered block.
	 * @param array<string, mixed> $block         Parsed block.
	 * @return string
	 */
	public function filter_datetime_block( $block_content, $block ) {
		unset( $block );

		$event_id = (int) get_the_ID();

		if ( ! $event_id || empty( $this->rendered[ $event_id ] ) ) {
			return $block_content;
		}

		// The sidebar shows the block on purpose.
		if ( class_exists( 'EPTEC_Sidebar' ) && EPTEC_Sidebar::instance()->is_rendering() ) {
			return $block_content;
		}

		// A date hidden on some screens in the hero stays in the content.
		$hide = ! array_diff( EPTEC_Settings::devices(), EPTEC_Settings::hero_devices( 'date' ) );

		/**
		 * Filters whether the "Event Date Time" block is hidden below the hero.
		 *
		 * @param bool $hide     Default true, false when the settings hide the
		 *                       hero date on some screens.
		 * @param int  $event_id Event ID.
		 */
		return apply_filters( 'eptec_hide_datetime_block', $hide, $event_id ) ? '' : $block_content;
	}

	/**
	 * Returns the data displayed by the hero.
	 *
	 * @param int|null $event_id Event ID.
	 * @return array<string, mixed>
	 */
	public function get_data( $event_id = null ) {
		$event_id = $event_id ? absint( $event_id ) : (int) get_the_ID();

		if ( ! $event_id ) {
			return array();
		}

		$venue  = $this->get_venue_data( $event_id );
		$status = $this->get_status( $event_id );
		$data   = array(
			'event_id'       => $event_id,
			'title'          => get_the_title( $event_id ),
			'status'         => $status['status'],
			'status_label'   => $status['label'],
			'status_reason'  => $status['reason'],
			'date_line'      => $this->get_date_line( $event_id ),
			'venue_name'     => $venue['name'],
			'address'        => $venue['address'],
			'cost'           => $this->get_cost_label( $event_id ),
			'terms'          => $this->get_term_groups( $event_id ),
			'calendar_links' => array(),
		);

		// A canceled event keeps what identifies it, not what invites to attend.
		if ( 'canceled' === $data['status'] ) {
			$data['cost'] = '';
		}

		// A postponed event has no new date yet: the current one is obsolete.
		if ( 'postponed' === $data['status'] && $data['date_line'] ) {
			$data['date_line'] = sprintf(
				/* translators: %s: original date and time of the event. */
				__( 'Originally scheduled for %s', 'event-pages-for-the-events-calendar' ),
				$data['date_line']
			);
		}

		if ( ! in_array( $data['status'], array( 'canceled', 'postponed', 'ended' ), true ) ) {
			$data['calendar_links'] = $this->get_calendar_links( $event_id );
		}

		// Elements hidden on every screen are not rendered at all.
		$data['visibility'] = array();

		foreach ( array_keys( EPTEC_Settings::hero_elements() ) as $element ) {
			$devices = EPTEC_Settings::hero_devices( $element );

			$data['visibility'][ $element ] = EPTEC_Settings::visibility_classes( $devices );

			if ( $devices || 'calendar' === $element ) {
				continue;
			}

			switch ( $element ) {
				case 'terms':
					$data['terms'] = array();
					break;
				case 'date':
					$data['date_line'] = '';
					break;
				case 'venue':
					$data['venue_name'] = '';
					$data['address']    = '';
					break;
				case 'cost':
					$data['cost'] = '';
					break;
			}
		}

		/**
		 * Filters the hero data.
		 *
		 * @param array<string, mixed> $data {
		 *     @type int    $event_id   Event ID.
		 *     @type string $title      Event title.
		 *     @type string $status     Empty for a normal upcoming event, or
		 *                              `ongoing`, `ended`, `canceled`, `postponed`.
		 *     @type string $status_label  Status badge label.
		 *     @type string $status_reason Reason given in The Events Calendar.
		 *     @type string $date_line  Date and time range.
		 *     @type string $venue_name Venue name.
		 *     @type string $address    Venue address.
		 *     @type string $cost       Cost label.
		 *     @type array  $terms      Term groups, see get_term_groups().
		 *     @type array  $calendar_links "Add to calendar" links (label, url).
		 *     @type array  $visibility CSS classes hiding each element on some
		 *                              screens, keyed by `terms`, `date`,
		 *                              `venue`, `cost`, `calendar`.
		 * }
		 * @param int                  $event_id Event ID.
		 */
		return (array) apply_filters( 'eptec_hero_data', $data, $event_id );
	}

	/**
	 * Renders the hero.
	 *
	 * @param int|null $event_id Event ID.
	 */
	public function render( $event_id = null ) {
		$event_hero = $this->get_data( $event_id );

		if ( ! $event_hero ) {
			return;
		}

		$event_hero = wp_parse_args(
			$event_hero,
			array(
				'event_id'       => 0,
				'title'          => '',
				'status'         => '',
				'status_label'   => '',
				'status_reason'  => '',
				'date_line'      => '',
				'venue_name'     => '',
				'address'        => '',
				'cost'           => '',
				'terms'          => array(),
				'calendar_links' => array(),
				'visibility'     => array(),
			)
		);

		if ( ! $this->is_enabled( (int) $event_hero['event_id'] ) ) {
			return;
		}

		$this->rendered[ (int) $event_hero['event_id'] ] = true;

		ob_start();
		require eptec_locate_view( 'hero' );
		$html = (string) ob_get_clean();

		/**
		 * Filters the rendered HTML of the hero.
		 *
		 * @param string               $html       Rendered HTML.
		 * @param array<string, mixed> $event_hero Hero data.
		 */
		echo apply_filters( 'eptec_hero_html', $html, $event_hero ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The view escapes its output.
	}

	/**
	 * Returns the status shown as a badge.
	 *
	 * Normal upcoming events have no badge. Canceled and postponed come from
	 * The Events Calendar event status; ongoing and ended from the dates.
	 *
	 * @param int $event_id Event ID.
	 * @return array{status:string,label:string,reason:string}
	 */
	public function get_status( $event_id ) {
		$event  = function_exists( 'tribe_get_event' ) ? tribe_get_event( $event_id ) : null;
		$status = '';
		$reason = '';

		if ( $event instanceof WP_Post ) {
			$tec_status = isset( $event->event_status ) ? (string) $event->event_status : '';

			if ( in_array( $tec_status, array( 'canceled', 'postponed' ), true ) ) {
				$status = $tec_status;
				$reason = isset( $event->event_status_reason ) ? trim( wp_strip_all_tags( (string) $event->event_status_reason ) ) : '';
			} elseif ( isset( $event->dates->start_utc, $event->dates->end_utc ) ) {
				$now = time();

				if ( $event->dates->end_utc->getTimestamp() < $now ) {
					$status = 'ended';
				} elseif ( $event->dates->start_utc->getTimestamp() <= $now ) {
					$status = 'ongoing';
				}
			}
		}

		/**
		 * Filters the hero status.
		 *
		 * @param string $status   Empty, `ongoing`, `ended`, `canceled` or `postponed`.
		 * @param int    $event_id Event ID.
		 */
		$status = (string) apply_filters( 'eptec_hero_status', $status, $event_id );

		return array(
			'status' => $status,
			'label'  => $this->get_status_label( $status ),
			'reason' => $reason,
		);
	}

	/**
	 * Returns the label of a status.
	 *
	 * Canceled and postponed use The Events Calendar labels, so a site that
	 * customized them gets the same wording in the hero.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	private function get_status_label( $status ) {
		switch ( $status ) {
			case 'canceled':
				return $this->get_tec_status_label( 'get_canceled_label', __( 'Canceled', 'event-pages-for-the-events-calendar' ) );
			case 'postponed':
				return $this->get_tec_status_label( 'get_postponed_label', __( 'Postponed', 'event-pages-for-the-events-calendar' ) );
			case 'ongoing':
				return __( 'Happening now', 'event-pages-for-the-events-calendar' );
			case 'ended':
				return __( 'Ended', 'event-pages-for-the-events-calendar' );
			default:
				return '';
		}
	}

	/**
	 * Returns a status label from The Events Calendar, or a fallback.
	 *
	 * @param string $method   Method of Tribe\Events\Event_Status\Status_Labels.
	 * @param string $fallback Label used when The Events Calendar has none.
	 * @return string
	 */
	private function get_tec_status_label( $method, $fallback ) {
		$class = 'Tribe\\Events\\Event_Status\\Status_Labels';

		if ( function_exists( 'tribe' ) && class_exists( $class ) && method_exists( $class, $method ) ) {
			try {
				$label = (string) tribe( $class )->$method();

				if ( '' !== $label ) {
					return $label;
				}
			} catch ( Throwable $e ) {
				unset( $e );
			}
		}

		return $fallback;
	}

	/**
	 * Returns the "Add to calendar" links, off by default.
	 *
	 * @param int $event_id Event ID.
	 * @return array<int, array{label:string,url:string}>
	 */
	private function get_calendar_links( $event_id ) {
		$show = (bool) EPTEC_Settings::hero_devices( 'calendar' );

		/**
		 * Filters whether the hero shows "Add to calendar" links.
		 *
		 * @param bool $show     Default from the settings, false.
		 * @param int  $event_id Event ID.
		 */
		if ( ! apply_filters( 'eptec_hero_show_calendar_links', $show, $event_id ) ) {
			return array();
		}

		$links = array();

		if ( function_exists( 'tribe_get_gcal_link' ) ) {
			$links[] = array(
				'label' => __( 'Google Calendar', 'event-pages-for-the-events-calendar' ),
				'url'   => (string) tribe_get_gcal_link( $event_id ),
			);
		}

		if ( function_exists( 'tribe_get_single_ical_link' ) ) {
			$links[] = array(
				'label' => __( 'iCalendar', 'event-pages-for-the-events-calendar' ),
				'url'   => (string) tribe_get_single_ical_link( $event_id ),
			);
		}

		return array_values(
			array_filter(
				$links,
				static function ( $link ) {
					return '' !== $link['url'];
				}
			)
		);
	}

	/**
	 * Returns the terms to display as badges, grouped by taxonomy.
	 *
	 * @param int $event_id Event ID.
	 * @return array<int, array{taxonomy:string,label:string,items:array<int, array{name:string,slug:string,url:string}>,hidden:int}>
	 */
	private function get_term_groups( $event_id ) {
		/**
		 * Filters the taxonomies displayed as badges, in display order.
		 *
		 * Any taxonomy attached to events can be used, e.g.
		 * `array( 'tribe_events_cat', 'post_tag' )`. Return an empty array to
		 * hide the badges.
		 *
		 * @param string[] $taxonomies Default `array( 'tribe_events_cat' )`.
		 * @param int      $event_id   Event ID.
		 */
		$taxonomies = (array) apply_filters( 'eptec_hero_taxonomies', array( 'tribe_events_cat' ), $event_id );

		/**
		 * Filters whether badges link to their term archive.
		 *
		 * @param bool $link     Default true.
		 * @param int  $event_id Event ID.
		 */
		$link = (bool) apply_filters( 'eptec_hero_link_terms', true, $event_id );

		/**
		 * Filters the maximum number of badges per taxonomy (0 = no limit).
		 *
		 * @param int $max      Default 0.
		 * @param int $event_id Event ID.
		 */
		$max    = max( 0, (int) apply_filters( 'eptec_hero_max_terms', 0, $event_id ) );
		$groups = array();

		foreach ( array_unique( array_map( 'sanitize_key', $taxonomies ) ) as $taxonomy ) {
			if ( ! taxonomy_exists( $taxonomy ) || ! is_object_in_taxonomy( 'tribe_events', $taxonomy ) ) {
				continue;
			}

			$taxonomy_object = get_taxonomy( $taxonomy );

			if ( ! $taxonomy_object || ! $taxonomy_object->public ) {
				continue;
			}

			$terms = get_the_terms( $event_id, $taxonomy );

			if ( ! $terms || is_wp_error( $terms ) ) {
				continue;
			}

			$hidden = 0;

			if ( $max && count( $terms ) > $max ) {
				$hidden = count( $terms ) - $max;
				$terms  = array_slice( $terms, 0, $max );
			}

			$items = array();

			foreach ( $terms as $term ) {
				$url = $link ? get_term_link( $term ) : '';

				$items[] = array(
					'name' => $term->name,
					'slug' => $term->slug,
					'url'  => is_wp_error( $url ) ? '' : (string) $url,
				);
			}

			$groups[] = array(
				'taxonomy' => $taxonomy,
				'label'    => $taxonomy_object->labels->name,
				'items'    => $items,
				'hidden'   => $hidden,
			);
		}

		return $groups;
	}

	/**
	 * Returns a readable cost label, "Free" for a zero cost.
	 *
	 * @param int $event_id Event ID.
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
			? __( 'Free', 'event-pages-for-the-events-calendar' )
			: $normalized;
	}

	/**
	 * Returns the date and time range on one line.
	 *
	 * @param int $event_id Event ID.
	 * @return string
	 */
	private function get_date_line( $event_id ) {
		if ( ! function_exists( 'tribe_get_start_date' ) ) {
			return '';
		}

		$date = tribe_get_start_date( $event_id, false, get_option( 'date_format' ) );

		if ( function_exists( 'tribe_event_is_all_day' ) && tribe_event_is_all_day( $event_id ) ) {
			return (string) $date;
		}

		$start_time = tribe_get_start_date( $event_id, false, get_option( 'time_format' ) );
		$end_time   = function_exists( 'tribe_get_end_date' )
			? tribe_get_end_date( $event_id, false, get_option( 'time_format' ) )
			: '';
		$time       = $start_time;

		if ( $start_time && $end_time && $start_time !== $end_time ) {
			$time = $start_time . ' – ' . $end_time;
		}

		return $time ? trim( $date . ' · ' . $time ) : (string) $date;
	}

	/**
	 * Returns the venue name and address.
	 *
	 * @param int $event_id Event ID.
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
