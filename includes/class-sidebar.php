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
		}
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
		/**
		 * Filters whether the sidebar is shown.
		 *
		 * @param bool $enabled  Default true.
		 * @param int  $event_id Event ID.
		 */
		return (bool) apply_filters( 'eptec_sidebar_enabled', true, $event_id );
	}

	/**
	 * Returns the sections of the sidebar, in display order.
	 *
	 * @param int $event_id Event ID.
	 * @return array<string, array{label:string,block?:string,attrs?:array<string, mixed>,callback?:callable}>
	 */
	public function get_sections( $event_id ) {
		$sections = array(
			'datetime'  => array(
				'label' => __( 'Date and time', 'event-pages-for-the-events-calendar' ),
				'block' => 'tribe/event-datetime',
			),
			'links'     => array(
				'label' => __( 'Add to calendar', 'event-pages-for-the-events-calendar' ),
				'block' => 'tribe/event-links',
			),
			'venue'     => array(
				'label' => __( 'Venue', 'event-pages-for-the-events-calendar' ),
				'block' => 'tribe/event-venue',
			),
			'price'     => array(
				'label' => __( 'Price', 'event-pages-for-the-events-calendar' ),
				'block' => 'tribe/event-price',
			),
			'website'   => array(
				'label' => __( 'Website', 'event-pages-for-the-events-calendar' ),
				'block' => 'tribe/event-website',
			),
			'organizer' => array(
				'label' => __( 'Organizer', 'event-pages-for-the-events-calendar' ),
				'block' => 'tribe/event-organizer',
			),
		);

		/**
		 * Filters the sidebar sections, in display order.
		 *
		 * Remove a key to hide a section, reorder the array to change the
		 * order, or add a section with either a `block` (name and optional
		 * `attrs`) or a `callback` receiving the event ID and returning HTML.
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
		 * @param string $position `right` (default) or `left`.
		 * @param int    $event_id Event ID.
		 */
		$position = 'left' === apply_filters( 'eptec_sidebar_position', 'right', $event_id ) ? 'left' : 'right';

		/**
		 * Filters where the sidebar goes on small screens.
		 *
		 * @param string $position `before` the content (default) or `after` it.
		 * @param int    $event_id Event ID.
		 */
		$mobile = 'after' === apply_filters( 'eptec_sidebar_mobile_position', 'before', $event_id ) ? 'after' : 'before';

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

		if ( ! $event_id || ! $this->is_enabled( $event_id ) ) {
			return '';
		}

		$html      = '';
		$displayed = array();

		$this->rendering = true;

		foreach ( $this->get_sections( $event_id ) as $id => $section ) {
			$section = (array) $section;
			$content = '';

			if ( ! empty( $section['callback'] ) && is_callable( $section['callback'] ) ) {
				$content = (string) call_user_func( $section['callback'], $event_id );
			} elseif ( ! empty( $section['block'] ) && WP_Block_Type_Registry::get_instance()->is_registered( $section['block'] ) ) {
				$content = render_block(
					array(
						'blockName'    => (string) $section['block'],
						'attrs'        => isset( $section['attrs'] ) ? (array) $section['attrs'] : array(),
						'innerBlocks'  => array(),
						'innerHTML'    => '',
						'innerContent' => array(),
					)
				);
			}

			if ( ! $this->has_visible_content( $content ) ) {
				continue;
			}

			if ( ! empty( $section['block'] ) ) {
				$displayed[] = (string) $section['block'];
			}

			$html .= sprintf(
				'<section class="%1$s" aria-label="%2$s">%3$s</section>',
				esc_attr( 'eptec-sidebar__section eptec-sidebar__section--' . sanitize_html_class( (string) $id ) ),
				esc_attr( isset( $section['label'] ) ? (string) $section['label'] : (string) $id ),
				$content
			);
		}

		$this->rendering                     = false;
		$this->displayed_blocks[ $event_id ] = $displayed;

		return $html;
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

		if ( empty( $this->displayed_blocks[ $event_id ] ) ) {
			return $block_content;
		}

		return in_array( $block['blockName'], $this->displayed_blocks[ $event_id ], true ) ? '' : $block_content;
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
