<?php
/**
 * The Events Calendar template for events built with the block editor.
 *
 * Same as the default template, with the hero rendered above the content.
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

	if ( $eptec_is_recurring ) {
		$this->template( 'single-event/recurring-description' );
	}

	$this->template( 'single-event/content' );
	$this->template( 'single-event/comments' );
	$this->template( 'single-event/footer' );
	?>
</div>
