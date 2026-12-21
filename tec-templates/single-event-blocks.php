<?php
/**
 * The Events Calendar template for events built with the block editor.
 *
 * Same as the default template, with the hero above the content and the
 * event details sidebar next to it.
 *
 * @version 4.7
 * @package Event_Pages_For_TEC
 */

defined( 'ABSPATH' ) || exit;

$eptec_event_id     = $this->get( 'post_id' );
$eptec_is_recurring = ! empty( $eptec_event_id )
	&& function_exists( 'tribe_is_recurring_event' )
	&& tribe_is_recurring_event( $eptec_event_id );
?>
<div id="tribe-events-content" class="tribe-events-single tribe-blocks-editor">
	<?php
	$this->template( 'single-event/notices' );
	eptec_render_event_hero( $eptec_event_id );

	// Rendered before the content, so the blocks it shows are hidden there.
	$eptec_sidebar = EPTEC_Sidebar::instance()->render_sections( $eptec_event_id );

	if ( $eptec_sidebar ) :
		?>
		<div class="<?php echo esc_attr( implode( ' ', EPTEC_Sidebar::instance()->get_layout_classes( $eptec_event_id ) ) ); ?>">
			<aside class="eptec-sidebar" aria-label="<?php esc_attr_e( 'Event details', 'event-pages-for-the-events-calendar' ); ?>">
				<?php echo $eptec_sidebar; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Blocks rendered by The Events Calendar. ?>
			</aside>
			<div class="eptec-layout__main">
				<?php
				if ( $eptec_is_recurring ) {
					$this->template( 'single-event/recurring-description' );
				}

				$this->template( 'single-event/content' );
				$this->template( 'single-event/comments' );
				?>
			</div>
		</div>
		<?php
	else :
		if ( $eptec_is_recurring ) {
			$this->template( 'single-event/recurring-description' );
		}

		$this->template( 'single-event/content' );
		$this->template( 'single-event/comments' );
	endif;

	$this->template( 'single-event/footer' );
	?>
</div>
