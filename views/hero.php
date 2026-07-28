<?php
/**
 * Vue du hero d'événement.
 *
 * @var array<string, string> $event_hero Données préparées.
 *
 * @package Alex_TEC_Components
 */

defined( 'ABSPATH' ) || exit;
?>
<header class="wp-block-group alignfull alex-tec-hero alex-tec-hero--event clair-hero clair-hero--event">
	<div class="alex-tec-hero__inner clair-hero__inner">
		<div class="alex-tec-event-hero__row clair-event-hero__row">
			<div class="alex-tec-event-hero__main clair-event-hero__main">
				<h1 class="wp-block-heading"><?php echo esc_html( $event_hero['title'] ); ?></h1>

				<div class="alex-tec-event-hero__lines clair-event-hero__lines">
					<?php if ( $event_hero['date_line'] ) : ?>
						<div class="alex-tec-event-hero__date clair-event-hero__date">
							<?php echo esc_html( $event_hero['date_line'] ); ?>
						</div>
					<?php endif; ?>

					<?php if ( $event_hero['venue_name'] ) : ?>
						<div class="alex-tec-event-hero__venue clair-event-hero__venue">
							<?php echo esc_html( $event_hero['venue_name'] ); ?>
						</div>
					<?php endif; ?>

					<?php if ( $event_hero['address'] ) : ?>
						<div class="alex-tec-event-hero__address clair-event-hero__address">
							<?php echo esc_html( $event_hero['address'] ); ?>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( $event_hero['cost'] ) : ?>
				<div class="alex-tec-event-hero__price clair-event-hero__price">
					<span class="alex-tec-badge alex-tec-badge--price clair-badge clair-badge--price">
						<?php echo esc_html( $event_hero['cost'] ); ?>
					</span>
				</div>
			<?php endif; ?>
		</div>
	</div>
</header>
