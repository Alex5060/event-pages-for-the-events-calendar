<?php
/**
 * The Events Calendar template for events built with the block editor.
 *
 * Same as the default template, with the hero rendered above the content.
 *
 * @version 4.7
 * @package Alex_TEC_Components
 */

defined( 'ABSPATH' ) || exit;

$event_id     = $this->get( 'post_id' );
$is_recurring = ! empty( $event_id )
	&& function_exists( 'tribe_is_recurring_event' )
	&& tribe_is_recurring_event( $event_id );
?>
<div id="tribe-events-content" class="tribe-events-single tribe-blocks-editor">
	<?php
	$this->template( 'single-event/notices' );
	alex_tec_components_render_event_hero( $event_id );

	if ( $is_recurring ) {
		$this->template( 'single-event/recurring-description' );
	}

	$this->template( 'single-event/content' );
	$this->template( 'single-event/comments' );
	$this->template( 'single-event/footer' );
	?>
</div>
