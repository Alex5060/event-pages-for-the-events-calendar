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

$alex_tec_event_id     = $this->get( 'post_id' );
$alex_tec_is_recurring = ! empty( $alex_tec_event_id )
	&& function_exists( 'tribe_is_recurring_event' )
	&& tribe_is_recurring_event( $alex_tec_event_id );
?>
<div id="tribe-events-content" class="tribe-events-single tribe-blocks-editor">
	<?php
	$this->template( 'single-event/notices' );
	alex_tec_components_render_event_hero( $alex_tec_event_id );

	if ( $alex_tec_is_recurring ) {
		$this->template( 'single-event/recurring-description' );
	}

	$this->template( 'single-event/content' );
	$this->template( 'single-event/comments' );
	$this->template( 'single-event/footer' );
	?>
</div>
