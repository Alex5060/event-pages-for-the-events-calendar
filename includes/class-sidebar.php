<?php
/**
 * Event details sidebar built from The Events Calendar blocks.
 *
 * @package Event_Pages_For_TEC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the sidebar next to the event content.
 *
 * Each section shows a The Events Calendar block (rendered on the server with
 * the attributes of the section) or the output of a callback. A block shown
 * in the sidebar is hidden in the event content to avoid duplicates.
 */
class EPTEC_Sidebar {

	const STYLE_HANDLE = 'eptec-layout';

	/**
	 * Shared instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Whether the sidebar is being rendered.
	 *
	 * @var bool
	 */
	private $rendering = false;

	/**
	 * Block names shown in the sidebar, per event ID.
	 *
	 * @var array<int, string[]>
	 */
	private $displayed_blocks = array();

	/**
	 * Block names the sidebar rendered, shown or empty, per event ID.
	 *
	 * @var array<int, string[]>
	 */
	private $managed_blocks = array();

	/**
	 * Parsed blocks of the event content, per event ID.
	 *
	 * @var array<int, array<int, array<string, mixed>>>
	 */
	private $parsed_content = array();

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
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_free_zone_assets' ), 1 );
		add_filter( 'render_block', array( $this, 'filter_content_block' ), 10, 2 );
	}

	/**
	 * Enqueues the layout stylesheet on single events.
	 */
	public function enqueue_assets() {
		if ( is_singular( 'tribe_events' ) ) {
			wp_enqueue_style(
				self::STYLE_HANDLE,
				EPTEC_URL . 'assets/css/layout.css',
				array(),
				EPTEC_VERSION
			);

			wp_add_inline_style( self::STYLE_HANDLE, $this->stacked_css() );
		}
	}

	/**
	 * CSS placing the sidebar above or below the content on tablets and phones.
	 *
	 * @return string
	 */
	public function stacked_css() {
		$breakpoints = EPTEC_Settings::breakpoints();

		return sprintf(
			'@media (max-width:%dpx){' .
			'.eptec-layout{grid-template-columns:minmax(0,1fr)}' .
			'.eptec-layout>.eptec-sidebar,.eptec-layout>.eptec-layout__main{grid-row:auto;grid-column:1}' .
			'.eptec-layout--mobile-after>.eptec-sidebar{order:2}' .
			'}',
			$breakpoints['tablet']
		);
	}

	/**
	 * Tells whether the sidebar is being rendered.
	 *
	 * @return bool
	 */
	public function is_rendering() {
		return $this->rendering;
	}

	/**
	 * Tells whether the sidebar is enabled for an event.
	 *
	 * @param int $event_id Event ID.
	 * @return bool
	 */
	public function is_enabled( $event_id ) {
		$settings = EPTEC_Settings::get();

		/**
		 * Filters whether the sidebar is shown.
		 *
		 * @param bool $enabled  Default from the settings, true.
		 * @param int  $event_id Event ID.
		 */
		return (bool) apply_filters( 'eptec_sidebar_enabled', ! empty( $settings['sidebar']['enabled'] ), $event_id );
	}

	/**
	 * Returns the sections of the sidebar, in display order.
	 *
	 * @param int $event_id Event ID.
	 * @return array<string, array{label:string,block?:string,blocks?:string[],attrs?:array<string, mixed>,instances?:callable,callback?:callable,condition?:callable}>
	 */
	public function get_sections( $event_id ) {
		$sections = array(
			'datetime'  => array(
				'label'  => __( 'Date and time', 'event-pages-for-the-events-calendar' ),
				'blocks' => array( 'tribe/event-datetime', 'tribe/event-links' ),
			),
			'venue'     => array(
				'label' => __( 'Venue', 'event-pages-for-the-events-calendar' ),
				'block' => 'tribe/event-venue',
			),
			'price'     => array(
				'label' => __( 'Price', 'event-pages-for-the-events-calendar' ),
				'block' => 'tribe/event-price',
			),
			'tickets'   => array(
				'label'     => __( 'RSVP and tickets', 'event-pages-for-the-events-calendar' ),
				'blocks'    => array( 'tribe/rsvp', 'tribe/tickets' ),
				'condition' => array( $this, 'prepare_tickets' ),
			),
			'website'   => array(
				'label'     => __( 'Website', 'event-pages-for-the-events-calendar' ),
				'block'     => 'tribe/event-website',
				'instances' => array( $this, 'default_website_instances' ),
			),
			'organizer' => array(
				'label'     => __( 'Organizer', 'event-pages-for-the-events-calendar' ),
				'block'     => 'tribe/event-organizer',
				'instances' => array( $this, 'default_organizer_instances' ),
			),
			'free'      => array(
				'label'    => __( 'More information', 'event-pages-for-the-events-calendar' ),
				'callback' => array( $this, 'render_free_zone' ),
			),
		);

		if ( ! self::has_event_tickets() ) {
			unset( $sections['tickets'] );
		}

		$sections = $this->apply_settings( $sections );

		// Without the hero, the status (canceled, postponed...) opens the sidebar.
		if ( ! EPTEC_Event_Hero::instance()->is_enabled( $event_id ) ) {
			$sections = array(
				'status' => array(
					'label'    => __( 'Status', 'event-pages-for-the-events-calendar' ),
					'callback' => array( $this, 'render_status' ),
				),
			) + $sections;
		}

		/**
		 * Filters the sidebar sections, in display order.
		 *
		 * Remove a key to hide a section, reorder the array to change the
		 * order, or add a section with either a `block` (or several in
		 * `blocks`, shown in the same card) or a `callback` receiving the
		 * event ID and returning HTML.
		 *
		 * A `block` section renders each occurrence of the block found in the
		 * event content, with the attributes saved there (button text, chosen
		 * organizer...). When the content has none, it renders the attribute
		 * sets returned by the optional `instances` callback, or the block once
		 * with its defaults. `attrs`, when given, override those attributes.
		 *
		 * `condition`, when given, is called with the event ID: the section is
		 * skipped when it returns false.
		 *
		 * The sections arrive ordered and filtered by the settings. `devices`
		 * lists the screens a section is shown on (`desktop`, `tablet`,
		 * `mobile`); without it, a section is shown everywhere.
		 *
		 * @param array<string, array> $sections Sections keyed by ID.
		 * @param int                  $event_id Event ID.
		 */
		return (array) apply_filters( 'eptec_sidebar_sections', $sections, $event_id );
	}

	/**
	 * Returns the CSS classes of the layout wrapper.
	 *
	 * @param int $event_id Event ID.
	 * @return string[]
	 */
	public function get_layout_classes( $event_id ) {
		/**
		 * Filters the side of the sidebar on wide screens.
		 *
		 * @param string $position `right` or `left`, default from the settings.
		 * @param int    $event_id Event ID.
		 */
		$settings = EPTEC_Settings::get();
		$position = 'left' === apply_filters( 'eptec_sidebar_position', $settings['sidebar']['position'], $event_id ) ? 'left' : 'right';

		/**
		 * Filters where the sidebar goes on small screens.
		 *
		 * @param string $position `before` or `after` the content, default
		 *                         from the settings.
		 * @param int    $event_id Event ID.
		 */
		$mobile = 'after' === apply_filters( 'eptec_sidebar_mobile_position', $settings['sidebar']['mobile_position'], $event_id ) ? 'after' : 'before';

		return array(
			'eptec-layout',
			'eptec-layout--sidebar-' . $position,
			'eptec-layout--mobile-' . $mobile,
		);
	}

	/**
	 * Renders the sidebar sections.
	 *
	 * Must run before the event content, so the blocks it shows are known
	 * when the content is rendered.
	 *
	 * @param int $event_id Event ID.
	 * @return string Sections HTML, empty when there is nothing to show.
	 */
	public function render_sections( $event_id ) {
		$event_id = absint( $event_id );

		// Nothing hidden in the content until this render says otherwise.
		unset( $this->displayed_blocks[ $event_id ], $this->managed_blocks[ $event_id ] );

		if ( ! $event_id || ! $this->is_enabled( $event_id ) ) {
			return '';
		}

		$html      = '';
		$displayed = array();
		$managed   = array();

		// Parse the content once per render, never from an earlier one.
		unset( $this->parsed_content[ $event_id ] );

		$this->rendering = true;

		foreach ( $this->get_sections( $event_id ) as $id => $section ) {
			$section = (array) $section;
			$content = '';

			$shown = array();

			if ( ! empty( $section['condition'] ) && is_callable( $section['condition'] ) && ! call_user_func( $section['condition'], $event_id ) ) {
				continue;
			}

			if ( ! empty( $section['callback'] ) && is_callable( $section['callback'] ) ) {
				$content = (string) call_user_func( $section['callback'], $event_id );
			} else {
				foreach ( $this->get_section_blocks( $section ) as $block_name ) {
					if ( ! WP_Block_Type_Registry::get_instance()->is_registered( $block_name ) ) {
						continue;
					}

					$managed[] = $block_name;

					$block_html = '';

					foreach ( $this->get_block_instances( $event_id, $section, $block_name ) as $attrs ) {
						$block_html .= render_block(
							array(
								'blockName'    => $block_name,
								'attrs'        => $attrs,
								'innerBlocks'  => array(),
								'innerHTML'    => '',
								'innerContent' => array(),
							)
						);
					}

					if ( $this->has_visible_content( $block_html ) ) {
						$content .= $block_html;
						$shown[]  = $block_name;
					}
				}
			}

			if ( ! $this->has_visible_content( $content ) ) {
				continue;
			}

			$displayed = array_merge( $displayed, $shown );

			$classes = 'eptec-sidebar__section eptec-sidebar__section--' . sanitize_html_class( (string) $id );

			if ( isset( $section['devices'] ) ) {
				$classes = trim( $classes . ' ' . EPTEC_Settings::visibility_classes( (array) $section['devices'] ) );
			}

			$html .= sprintf(
				'<section class="%1$s" aria-label="%2$s">%3$s</section>',
				esc_attr( $classes ),
				esc_attr( isset( $section['label'] ) ? (string) $section['label'] : (string) $id ),
				$content
			);
		}

		$this->rendering                     = false;
		$this->displayed_blocks[ $event_id ] = $displayed;
		$this->managed_blocks[ $event_id ]   = array_values( array_unique( $managed ) );

		return $html;
	}

	/**
	 * Orders the sections and sets their devices from the settings.
	 *
	 * Sections hidden on every screen are removed, so their blocks stay in
	 * the event content.
	 *
	 * @param array<string, array<string, mixed>> $sections Sections keyed by ID.
	 * @return array<string, array<string, mixed>>
	 */
	private function apply_settings( array $sections ) {
		$settings = EPTEC_Settings::get();
		$ordered  = array();

		foreach ( $settings['sidebar']['order'] as $id ) {
			if ( isset( $sections[ $id ] ) ) {
				$ordered[ $id ] = $sections[ $id ];
			}
		}

		$ordered += $sections;

		foreach ( $ordered as $id => $section ) {
			if ( ! isset( $settings['sidebar']['sections'][ $id ] ) ) {
				continue;
			}

			$devices = $settings['sidebar']['sections'][ $id ];

			if ( ! $devices ) {
				unset( $ordered[ $id ] );
				continue;
			}

			$ordered[ $id ]['devices'] = $devices;
		}

		return $ordered;
	}

	/**
	 * Returns the published synced pattern of the free zone, or 0.
	 *
	 * @return int
	 */
	public function get_free_pattern_id() {
		$settings   = EPTEC_Settings::get();
		$pattern_id = (int) $settings['sidebar']['free_pattern'];

		/**
		 * Filters the synced pattern shown in the free zone of the sidebar.
		 *
		 * @param int $pattern_id Pattern (wp_block post) ID, 0 for none.
		 */
		$pattern_id = absint( apply_filters( 'eptec_sidebar_free_pattern', $pattern_id ) );

		if ( ! $pattern_id || 'wp_block' !== get_post_type( $pattern_id ) || 'publish' !== get_post_status( $pattern_id ) ) {
			return 0;
		}

		return $pattern_id;
	}

	/**
	 * Loads the styles and scripts of the free zone blocks in the page head.
	 *
	 * Block plugins often load their assets only for blocks found in the
	 * post content, which the pattern is not part of. Registered block
	 * assets are enqueued here, and Spectra builds its CSS for the pattern.
	 */
	public function enqueue_free_zone_assets() {
		if ( ! is_singular( 'tribe_events' ) ) {
			return;
		}

		$event_id   = (int) get_queried_object_id();
		$pattern_id = $this->get_free_pattern_id();

		if ( ! $pattern_id || ! $event_id || ! $this->is_enabled( $event_id ) || ! EPTEC_Settings::section_devices( 'free' ) ) {
			return;
		}

		$this->enqueue_block_assets( parse_blocks( (string) get_post_field( 'post_content', $pattern_id ) ), array( $pattern_id => true ) );

		// Spectra generates its CSS per post, from the blocks of its content.
		if ( class_exists( 'UAGB_Post_Assets' ) ) {
			$assets = new UAGB_Post_Assets( $pattern_id );
			$assets->enqueue_scripts();
		}

		/**
		 * Fires when the free zone assets are loaded, for block plugins that
		 * need the pattern ID to load theirs.
		 *
		 * @param int $pattern_id Pattern (wp_block post) ID.
		 * @param int $event_id   Event ID.
		 */
		do_action( 'eptec_enqueue_free_zone_assets', $pattern_id, $event_id );
	}

	/**
	 * Enqueues the registered assets of blocks, nested patterns included.
	 *
	 * @param array<int, array<string, mixed>> $blocks Parsed blocks.
	 * @param array<int, true>                 $seen   Patterns already visited.
	 */
	private function enqueue_block_assets( array $blocks, array $seen ) {
		$registry = WP_Block_Type_Registry::get_instance();

		foreach ( $blocks as $block ) {
			$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';

			if ( $name && $registry->is_registered( $name ) ) {
				$type = $registry->get_registered( $name );

				foreach ( array( 'style_handles', 'view_style_handles' ) as $property ) {
					foreach ( isset( $type->$property ) ? (array) $type->$property : array() as $handle ) {
						wp_enqueue_style( $handle );
					}
				}

				foreach ( array( 'script_handles', 'view_script_handles' ) as $property ) {
					foreach ( isset( $type->$property ) ? (array) $type->$property : array() as $handle ) {
						wp_enqueue_script( $handle );
					}
				}
			}

			if ( 'core/block' === $name && ! empty( $block['attrs']['ref'] ) ) {
				$ref = absint( $block['attrs']['ref'] );

				if ( $ref && empty( $seen[ $ref ] ) ) {
					$seen[ $ref ] = true;
					$this->enqueue_block_assets( parse_blocks( (string) get_post_field( 'post_content', $ref ) ), $seen );
				}
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				$this->enqueue_block_assets( (array) $block['innerBlocks'], $seen );
			}
		}
	}

	/**
	 * Renders the synced pattern chosen as free zone.
	 *
	 * @param int $event_id Event ID.
	 * @return string
	 */
	public function render_free_zone( $event_id ) {
		unset( $event_id );

		$pattern_id = $this->get_free_pattern_id();

		if ( ! $pattern_id ) {
			return '';
		}

		return render_block(
			array(
				'blockName'    => 'core/block',
				'attrs'        => array( 'ref' => $pattern_id ),
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
	}

	/**
	 * Tells whether Event Tickets is active.
	 *
	 * @return bool
	 */
	public static function has_event_tickets() {
		return class_exists( 'Tribe__Tickets__Main' ) && class_exists( 'Tribe__Tickets__Tickets' );
	}

	/**
	 * Condition of the tickets section: the event has RSVPs or tickets, and
	 * is built with blocks.
	 *
	 * Events made with the classic editor get their forms from Event Tickets
	 * in the content, so the sidebar leaves them there. The blocks read the
	 * event from the Event Tickets template, set here.
	 *
	 * @param int $event_id Event ID.
	 * @return bool
	 */
	public function prepare_tickets( $event_id ) {
		if ( ! self::has_event_tickets() || ! has_blocks( $event_id ) ) {
			return false;
		}

		$tickets = Tribe__Tickets__Tickets::get_event_tickets( $event_id );

		if ( empty( $tickets ) ) {
			return false;
		}

		if ( function_exists( 'tribe' ) ) {
			try {
				tribe( 'tickets.editor.template' )->add_template_globals(
					array(
						'post_id' => $event_id,
						'post'    => get_post( $event_id ),
					)
				);
			} catch ( Throwable $e ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Renders the status badge and reason, used when the hero is off.
	 *
	 * @param int $event_id Event ID.
	 * @return string
	 */
	public function render_status( $event_id ) {
		$status = EPTEC_Event_Hero::instance()->get_status( $event_id );

		if ( '' === $status['status'] || '' === $status['label'] ) {
			return '';
		}

		$html = sprintf(
			'<p class="eptec-sidebar__status"><span class="%1$s">%2$s</span></p>',
			esc_attr( 'eptec-badge eptec-badge--status eptec-badge--' . sanitize_html_class( $status['status'] ) ),
			esc_html( $status['label'] )
		);

		if ( '' !== $status['reason'] ) {
			$html .= sprintf( '<p class="eptec-sidebar__status-reason">%s</p>', esc_html( $status['reason'] ) );
		}

		return $html;
	}

	/**
	 * Returns the block names of a section.
	 *
	 * @param array<string, mixed> $section Section.
	 * @return string[]
	 */
	private function get_section_blocks( array $section ) {
		if ( ! empty( $section['blocks'] ) ) {
			return array_values( array_filter( array_map( 'strval', (array) $section['blocks'] ) ) );
		}

		return ! empty( $section['block'] ) ? array( (string) $section['block'] ) : array();
	}

	/**
	 * Returns the attribute sets to render for a block of a section.
	 *
	 * `attrs` and `instances` apply to every block of the section, or to one
	 * block when keyed by its name.
	 *
	 * @param int                  $event_id   Event ID.
	 * @param array<string, mixed> $section    Section.
	 * @param string               $block_name Block name.
	 * @return array<int, array<string, mixed>>
	 */
	private function get_block_instances( $event_id, array $section, $block_name ) {
		$overrides = $this->get_block_setting( $section, 'attrs', $block_name );
		$overrides = is_array( $overrides ) ? $overrides : array();
		$instances = $this->get_block_setting( $section, 'instances', $block_name );
		$found     = $this->find_blocks( $this->get_parsed_content( $event_id ), $block_name );
		$sets      = array();

		if ( $found ) {
			foreach ( $found as $block ) {
				$sets[] = isset( $block['attrs'] ) ? (array) $block['attrs'] : array();
			}
		} elseif ( is_callable( $instances ) ) {
			$sets = (array) call_user_func( $instances, $event_id );
		} else {
			$sets = array( array() );
		}

		$result = array();

		foreach ( $sets as $attrs ) {
			$result[] = array_merge( (array) $attrs, $overrides );
		}

		return $result;
	}

	/**
	 * Returns a section setting for one of its blocks.
	 *
	 * @param array<string, mixed> $section    Section.
	 * @param string               $key        `attrs` or `instances`.
	 * @param string               $block_name Block name.
	 * @return mixed
	 */
	private function get_block_setting( array $section, $key, $block_name ) {
		if ( ! isset( $section[ $key ] ) ) {
			return null;
		}

		$value = $section[ $key ];

		// Keyed by block name.
		if ( is_array( $value ) && ! is_callable( $value ) && isset( $value[ $block_name ] ) && false !== strpos( $block_name, '/' ) ) {
			return $value[ $block_name ];
		}

		if ( is_array( $value ) && ! is_callable( $value ) ) {
			foreach ( array_keys( $value ) as $k ) {
				if ( is_string( $k ) && false !== strpos( $k, '/' ) ) {
					return null; // Keyed by other blocks only.
				}
			}
		}

		return $value;
	}

	/**
	 * Returns the parsed blocks of the event content.
	 *
	 * @param int $event_id Event ID.
	 * @return array<int, array<string, mixed>>
	 */
	private function get_parsed_content( $event_id ) {
		if ( ! isset( $this->parsed_content[ $event_id ] ) ) {
			$this->parsed_content[ $event_id ] = parse_blocks( (string) get_post_field( 'post_content', $event_id ) );
		}

		return $this->parsed_content[ $event_id ];
	}

	/**
	 * Finds the occurrences of a block, nested blocks included.
	 *
	 * @param array<int, array<string, mixed>> $blocks Parsed blocks.
	 * @param string                           $name   Block name.
	 * @return array<int, array<string, mixed>>
	 */
	private function find_blocks( array $blocks, $name ) {
		$found = array();

		foreach ( $blocks as $block ) {
			if ( isset( $block['blockName'] ) && $name === $block['blockName'] ) {
				$found[] = $block;
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				$found = array_merge( $found, $this->find_blocks( (array) $block['innerBlocks'], $name ) );
			}
		}

		return $found;
	}

	/**
	 * Website button when the content has no website block: a neutral label
	 * instead of the block editor placeholder.
	 *
	 * @param int $event_id Event ID.
	 * @return array<int, array<string, mixed>>
	 */
	public function default_website_instances( $event_id ) {
		unset( $event_id );

		return array(
			array( 'urlLabel' => __( 'Event website', 'event-pages-for-the-events-calendar' ) ),
		);
	}

	/**
	 * One organizer block per organizer of the event, when the content has none.
	 *
	 * @param int $event_id Event ID.
	 * @return array<int, array<string, mixed>>
	 */
	public function default_organizer_instances( $event_id ) {
		if ( ! function_exists( 'tribe_get_organizer_ids' ) ) {
			return array();
		}

		$instances = array();

		foreach ( (array) tribe_get_organizer_ids( $event_id ) as $organizer_id ) {
			if ( $organizer_id ) {
				$instances[] = array( 'organizer' => (int) $organizer_id );
			}
		}

		return $instances;
	}

	/**
	 * Hides in the event content the blocks already shown in the sidebar.
	 *
	 * @param string               $block_content Rendered block.
	 * @param array<string, mixed> $block         Parsed block.
	 * @return string
	 */
	public function filter_content_block( $block_content, $block ) {
		if ( $this->rendering || empty( $block['blockName'] ) ) {
			return $block_content;
		}

		$event_id = (int) get_the_ID();

		if ( ! empty( $this->displayed_blocks[ $event_id ] ) && in_array( $block['blockName'], $this->displayed_blocks[ $event_id ], true ) ) {
			return '';
		}

		// A block the sidebar handles but found empty, such as the venue
		// block of an event without venue, would only leave an empty frame.
		if ( ! empty( $this->managed_blocks[ $event_id ] ) && in_array( $block['blockName'], $this->managed_blocks[ $event_id ], true ) && ! $this->has_visible_content( $block_content ) ) {
			return '';
		}

		return $block_content;
	}

	/**
	 * Tells whether rendered HTML shows something.
	 *
	 * @param string $html Rendered HTML.
	 * @return bool
	 */
	private function has_visible_content( $html ) {
		if ( '' !== trim( wp_strip_all_tags( $html ) ) ) {
			return true;
		}

		return (bool) preg_match( '/<(img|iframe|svg|video|object|a\s)/i', $html );
	}
}
