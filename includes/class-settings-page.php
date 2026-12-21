<?php
/**
 * Settings page, under the Events menu.
 *
 * @package Event_Pages_For_TEC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers and renders the "Event page" settings screen.
 */
class EPTEC_Settings_Page {

	const SLUG       = 'eptec-settings';
	const GROUP      = 'eptec_settings_group';
	const CAPABILITY = 'manage_options';

	/**
	 * Shared instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Hook suffix of the page.
	 *
	 * @var string
	 */
	private $hook = '';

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
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'admin_menu', array( $this, 'add_page' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( EPTEC_FILE ), array( $this, 'add_action_link' ) );
		add_action( 'update_option_' . EPTEC_Settings::OPTION, array( 'EPTEC_Settings', 'flush' ) );
		add_action( 'add_option_' . EPTEC_Settings::OPTION, array( 'EPTEC_Settings', 'flush' ) );
	}

	/**
	 * Registers the option.
	 */
	public function register_setting() {
		register_setting(
			self::GROUP,
			EPTEC_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'EPTEC_Settings', 'sanitize' ),
				'default'           => EPTEC_Settings::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Adds the page under the Events menu.
	 */
	public function add_page() {
		$this->hook = (string) add_submenu_page(
			'edit.php?post_type=tribe_events',
			__( 'Event page', 'event-pages-for-the-events-calendar' ),
			__( 'Event page', 'event-pages-for-the-events-calendar' ),
			self::CAPABILITY,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * URL of the page.
	 *
	 * @return string
	 */
	public static function url() {
		return add_query_arg(
			array(
				'post_type' => 'tribe_events',
				'page'      => self::SLUG,
			),
			admin_url( 'edit.php' )
		);
	}

	/**
	 * Adds a "Settings" link in the plugin list.
	 *
	 * @param string[] $links Action links.
	 * @return string[]
	 */
	public function add_action_link( $links ) {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( self::url() ), esc_html__( 'Settings', 'event-pages-for-the-events-calendar' ) )
		);

		return $links;
	}

	/**
	 * Enqueues the page script and styles.
	 *
	 * @param string $hook Current admin page.
	 */
	public function enqueue_assets( $hook ) {
		if ( ! $this->hook || $hook !== $this->hook ) {
			return;
		}

		wp_enqueue_style( 'eptec-settings', EPTEC_URL . 'assets/css/settings.css', array(), EPTEC_VERSION );
		wp_enqueue_script( 'eptec-settings', EPTEC_URL . 'assets/js/settings.js', array( 'jquery', 'jquery-ui-sortable' ), EPTEC_VERSION, true );

		$labels = EPTEC_Settings::device_labels();

		wp_add_inline_script(
			'eptec-settings',
			'window.eptecSettings = ' . wp_json_encode(
				array(
					'devices'  => $labels,
					'messages' => $this->gap_messages(),
					'moved'    => array(
						/* translators: %1$s: section name, %2$d: new position, %3$d: number of sections. */
						'position' => __( '%1$s moved to position %2$d of %3$d.', 'event-pages-for-the-events-calendar' ),
					),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Warning messages, with `%s` replaced by a list of devices.
	 *
	 * @return array<string, string>
	 */
	private function gap_messages() {
		return array(
			/* translators: %s: list of devices, e.g. "Mobile" or "Tablet, Mobile". */
			'date'  => __( 'The event date is shown nowhere on: %s.', 'event-pages-for-the-events-calendar' ),
			/* translators: %s: list of devices, e.g. "Mobile" or "Tablet, Mobile". */
			'venue' => __( 'The venue is shown nowhere on: %s.', 'event-pages-for-the-events-calendar' ),
		);
	}

	/**
	 * Renders the page.
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$settings    = EPTEC_Settings::get();
		$devices     = EPTEC_Settings::device_labels();
		$breakpoints = EPTEC_Settings::breakpoints();
		$name        = EPTEC_Settings::OPTION;
		$sections    = EPTEC_Settings::sidebar_sections();
		?>
		<div class="wrap eptec-settings">
			<h1><?php esc_html_e( 'Event page', 'event-pages-for-the-events-calendar' ); ?></h1>
			<p class="eptec-settings__intro">
				<?php esc_html_e( 'Choose what single event pages show. Developers can still adjust everything with the plugin filters, which run after these settings.', 'event-pages-for-the-events-calendar' ); ?>
			</p>

			<?php settings_errors(); ?>

			<div class="eptec-settings__gaps" aria-live="polite">
				<?php $this->render_gaps( EPTEC_Settings::get_gaps( $settings ) ); ?>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( self::GROUP ); ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[_form]" value="1">

				<h2><?php esc_html_e( 'Header (hero)', 'event-pages-for-the-events-calendar' ); ?></h2>
				<p>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[hero][enabled]" value="1" data-eptec-toggle="hero" <?php checked( $settings['hero']['enabled'] ); ?>>
						<?php esc_html_e( 'Show a header with the title, the status and the key information', 'event-pages-for-the-events-calendar' ); ?>
					</label>
				</p>
				<p class="description">
					<?php esc_html_e( 'The title and the status (canceled, postponed, happening now, ended) are always shown.', 'event-pages-for-the-events-calendar' ); ?>
				</p>

				<div class="eptec-settings__group" data-eptec-group="hero">
					<?php
					$this->render_device_table(
						__( 'Header elements', 'event-pages-for-the-events-calendar' ),
						EPTEC_Settings::hero_elements(),
						$settings['hero']['elements'],
						$name . '[hero][elements]',
						'hero',
						false
					);
					?>
				</div>

				<h2><?php esc_html_e( 'Event details sidebar', 'event-pages-for-the-events-calendar' ); ?></h2>
				<p>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[sidebar][enabled]" value="1" data-eptec-toggle="sidebar" <?php checked( $settings['sidebar']['enabled'] ); ?>>
						<?php esc_html_e( 'Show the event details in a column next to the content', 'event-pages-for-the-events-calendar' ); ?>
					</label>
				</p>
				<p class="description">
					<?php esc_html_e( 'The sidebar shows The Events Calendar blocks. A block shown in the sidebar is hidden in the event content.', 'event-pages-for-the-events-calendar' ); ?>
				</p>

				<div class="eptec-settings__group" data-eptec-group="sidebar">
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Position', 'event-pages-for-the-events-calendar' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><?php esc_html_e( 'Position', 'event-pages-for-the-events-calendar' ); ?></legend>
									<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[sidebar][position]" value="right" <?php checked( 'right', $settings['sidebar']['position'] ); ?>> <?php esc_html_e( 'Right', 'event-pages-for-the-events-calendar' ); ?></label><br>
									<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[sidebar][position]" value="left" <?php checked( 'left', $settings['sidebar']['position'] ); ?>> <?php esc_html_e( 'Left', 'event-pages-for-the-events-calendar' ); ?></label>
								</fieldset>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'On tablets and phones', 'event-pages-for-the-events-calendar' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><?php esc_html_e( 'On tablets and phones', 'event-pages-for-the-events-calendar' ); ?></legend>
									<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[sidebar][mobile_position]" value="before" <?php checked( 'before', $settings['sidebar']['mobile_position'] ); ?>> <?php esc_html_e( 'Before the content', 'event-pages-for-the-events-calendar' ); ?></label><br>
									<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[sidebar][mobile_position]" value="after" <?php checked( 'after', $settings['sidebar']['mobile_position'] ); ?>> <?php esc_html_e( 'After the content', 'event-pages-for-the-events-calendar' ); ?></label>
								</fieldset>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="eptec-free-pattern"><?php esc_html_e( 'Free zone', 'event-pages-for-the-events-calendar' ); ?></label></th>
							<td>
								<?php $this->render_pattern_select( (int) $settings['sidebar']['free_pattern'] ); ?>
							</td>
						</tr>
					</table>

					<?php
					$ordered = array();

					foreach ( $settings['sidebar']['order'] as $section_id ) {
						$ordered[ $section_id ] = $sections[ $section_id ];
					}

					$this->render_device_table(
						__( 'Sections', 'event-pages-for-the-events-calendar' ),
						$ordered,
						$settings['sidebar']['sections'],
						$name . '[sidebar][sections]',
						'sidebar',
						true
					);
					?>
					<p class="description eptec-settings__sort-help">
						<?php esc_html_e( 'Drag the sections, or use the arrow buttons, to change their order.', 'event-pages-for-the-events-calendar' ); ?>
					</p>
				</div>

				<p class="description eptec-settings__breakpoints">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %1$d: largest width of a phone screen, %2$d: largest width of a tablet screen, in pixels. */
							__( 'Mobile: screens up to %1$d px wide. Tablet: up to %2$d px. Desktop: wider. The sidebar goes above or below the content on tablets and phones.', 'event-pages-for-the-events-calendar' ),
							$breakpoints['mobile'],
							$breakpoints['tablet']
						)
					);
					?>
				</p>

				<span class="screen-reader-text" aria-live="polite" data-eptec-announce></span>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Renders the warnings about information shown nowhere.
	 *
	 * @param array<string, string[]> $gaps Devices keyed by `date` and `venue`.
	 */
	private function render_gaps( array $gaps ) {
		$messages = $this->gap_messages();
		$labels   = EPTEC_Settings::device_labels();

		foreach ( $gaps as $key => $devices ) {
			$names = array();

			foreach ( $devices as $device ) {
				$names[] = $labels[ $device ];
			}

			printf(
				'<div class="notice notice-warning inline"><p>%s</p></div>',
				esc_html( sprintf( $messages[ $key ], implode( ', ', $names ) ) )
			);
		}
	}

	/**
	 * Renders a table with one row per item and one checkbox per device.
	 *
	 * @param string                  $caption  Table caption.
	 * @param array<string, string>   $items    Labels keyed by item ID, in display order.
	 * @param array<string, string[]> $values   Visible devices keyed by item ID.
	 * @param string                  $name     Field name prefix.
	 * @param string                  $group    `hero` or `sidebar`.
	 * @param bool                    $sortable Whether rows can be reordered.
	 */
	private function render_device_table( $caption, array $items, array $values, $name, $group, $sortable ) {
		$devices = EPTEC_Settings::device_labels();
		$order   = EPTEC_Settings::OPTION . '[sidebar][order][]';
		?>
		<table class="widefat striped eptec-settings__table<?php echo $sortable ? ' eptec-settings__table--sortable' : ''; ?>">
			<caption><?php echo esc_html( $caption ); ?></caption>
			<thead>
				<tr>
					<?php if ( $sortable ) : ?>
						<td class="eptec-settings__handle-col"><span class="screen-reader-text"><?php esc_html_e( 'Order', 'event-pages-for-the-events-calendar' ); ?></span></td>
					<?php endif; ?>
					<th scope="col"><?php esc_html_e( 'Element', 'event-pages-for-the-events-calendar' ); ?></th>
					<?php foreach ( $devices as $device_label ) : ?>
						<th scope="col" class="eptec-settings__device"><?php echo esc_html( $device_label ); ?></th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $items as $item_id => $item_label ) : ?>
					<?php $visible = isset( $values[ $item_id ] ) ? (array) $values[ $item_id ] : array(); ?>
					<tr data-eptec-item="<?php echo esc_attr( $group . ':' . $item_id ); ?>">
						<?php if ( $sortable ) : ?>
							<td class="eptec-settings__handle-col">
								<span class="eptec-settings__handle dashicons dashicons-menu" aria-hidden="true"></span>
								<input type="hidden" name="<?php echo esc_attr( $order ); ?>" value="<?php echo esc_attr( $item_id ); ?>">
							</td>
						<?php endif; ?>
						<th scope="row">
							<div class="eptec-settings__row-label">
							<span class="eptec-settings__label"><?php echo esc_html( $item_label ); ?></span>
							<?php if ( $sortable ) : ?>
								<span class="eptec-settings__move">
									<button type="button" class="button-link" data-eptec-move="up">
										<span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span>
										<span class="screen-reader-text">
											<?php
											/* translators: %s: section name. */
											echo esc_html( sprintf( __( 'Move %s up', 'event-pages-for-the-events-calendar' ), $item_label ) );
											?>
										</span>
									</button>
									<button type="button" class="button-link" data-eptec-move="down">
										<span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
										<span class="screen-reader-text">
											<?php
											/* translators: %s: section name. */
											echo esc_html( sprintf( __( 'Move %s down', 'event-pages-for-the-events-calendar' ), $item_label ) );
											?>
										</span>
									</button>
								</span>
							<?php endif; ?>
							</div>
						</th>
						<?php foreach ( $devices as $device => $device_label ) : ?>
							<td class="eptec-settings__device">
								<label>
									<input
										type="checkbox"
										name="<?php echo esc_attr( $name . '[' . $item_id . '][]' ); ?>"
										value="<?php echo esc_attr( $device ); ?>"
										data-eptec-device="<?php echo esc_attr( $device ); ?>"
										<?php checked( in_array( $device, $visible, true ) ); ?>
									>
									<span class="screen-reader-text">
										<?php
										/* translators: %1$s: element name, %2$s: device name. */
										echo esc_html( sprintf( __( '%1$s on %2$s', 'event-pages-for-the-events-calendar' ), $item_label, $device_label ) );
										?>
									</span>
								</label>
							</td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Renders the list of synced patterns.
	 *
	 * @param int $selected Selected pattern ID.
	 */
	private function render_pattern_select( $selected ) {
		$patterns = get_posts(
			array(
				'post_type'      => 'wp_block',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		$name     = EPTEC_Settings::OPTION . '[sidebar][free_pattern]';
		?>
		<select id="eptec-free-pattern" name="<?php echo esc_attr( $name ); ?>">
			<option value="0"><?php esc_html_e( '— None —', 'event-pages-for-the-events-calendar' ); ?></option>
			<?php foreach ( $patterns as $pattern ) : ?>
				<?php
				if ( 'unsynced' === get_post_meta( $pattern->ID, 'wp_pattern_sync_status', true ) ) {
					continue;
				}
				?>
				<option value="<?php echo esc_attr( (string) $pattern->ID ); ?>" <?php selected( $selected, $pattern->ID ); ?>>
					<?php echo esc_html( $pattern->post_title ? $pattern->post_title : '#' . $pattern->ID ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			<?php esc_html_e( 'A synced pattern shown in the sidebar of every event: a donation button, a contact, a newsletter form...', 'event-pages-for-the-events-calendar' ); ?>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=wp_block' ) ); ?>"><?php esc_html_e( 'Manage patterns', 'event-pages-for-the-events-calendar' ); ?></a>
		</p>
		<?php
	}
}
