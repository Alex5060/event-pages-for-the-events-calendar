<?php
/**
 * Single event hero view.
 *
 * Override by copying this file to
 * `your-theme/event-pages-for-the-events-calendar/hero.php`.
 *
 * @var array<string, mixed> $event_hero Hero data, see EPTEC_Event_Hero::get_data().
 *
 * @package Event_Pages_For_TEC
 */

defined( 'ABSPATH' ) || exit;
?>
<header class="<?php echo esc_attr( 'wp-block-group alignfull eptec-hero eptec-hero--event' . ( $event_hero['status'] ? ' eptec-hero--' . sanitize_html_class( $event_hero['status'] ) : '' ) ); ?>">
	<div class="eptec-hero__inner">
		<div class="eptec-event-hero__row">
			<div class="eptec-event-hero__main">
				<?php if ( $event_hero['status_label'] ) : ?>
					<p class="eptec-event-hero__status">
						<span class="<?php echo esc_attr( 'eptec-badge eptec-badge--status eptec-badge--' . sanitize_html_class( $event_hero['status'] ) ); ?>">
							<?php echo esc_html( $event_hero['status_label'] ); ?>
						</span>
					</p>
				<?php endif; ?>

				<h1 class="wp-block-heading"><?php echo esc_html( $event_hero['title'] ); ?></h1>

				<?php if ( ! empty( $event_hero['terms'] ) ) : ?>
					<div class="<?php echo esc_attr( 'eptec-event-hero__terms' . eptec_hero_visibility_class( $event_hero, 'terms' ) ); ?>">
						<?php foreach ( (array) $event_hero['terms'] as $eptec_group ) : ?>
							<ul
								class="<?php echo esc_attr( 'eptec-event-hero__term-list eptec-event-hero__term-list--' . sanitize_html_class( $eptec_group['taxonomy'] ) ); ?>"
								aria-label="<?php echo esc_attr( $eptec_group['label'] ); ?>"
							>
								<?php foreach ( $eptec_group['items'] as $eptec_term ) : ?>
									<li>
										<?php if ( $eptec_term['url'] ) : ?>
											<a class="eptec-badge eptec-badge--term" href="<?php echo esc_url( $eptec_term['url'] ); ?>">
												<?php echo esc_html( $eptec_term['name'] ); ?>
											</a>
										<?php else : ?>
											<span class="eptec-badge eptec-badge--term">
												<?php echo esc_html( $eptec_term['name'] ); ?>
											</span>
										<?php endif; ?>
									</li>
								<?php endforeach; ?>

								<?php if ( ! empty( $eptec_group['hidden'] ) ) : ?>
									<li>
										<span class="eptec-badge eptec-badge--more">
											<?php
											echo esc_html(
												sprintf(
													/* translators: %d: number of terms that are not displayed. */
													_n( '+%d more', '+%d more', (int) $eptec_group['hidden'], 'event-pages-for-the-events-calendar' ),
													(int) $eptec_group['hidden']
												)
											);
											?>
										</span>
									</li>
								<?php endif; ?>
							</ul>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<div class="eptec-event-hero__lines">
					<?php if ( $event_hero['date_line'] ) : ?>
						<div class="<?php echo esc_attr( 'eptec-event-hero__date' . eptec_hero_visibility_class( $event_hero, 'date' ) ); ?>">
							<?php echo esc_html( $event_hero['date_line'] ); ?>
						</div>
					<?php endif; ?>

					<?php if ( $event_hero['venue_name'] ) : ?>
						<div class="<?php echo esc_attr( 'eptec-event-hero__venue' . eptec_hero_visibility_class( $event_hero, 'venue' ) ); ?>">
							<?php echo esc_html( $event_hero['venue_name'] ); ?>
						</div>
					<?php endif; ?>

					<?php if ( $event_hero['address'] ) : ?>
						<div class="<?php echo esc_attr( 'eptec-event-hero__address' . eptec_hero_visibility_class( $event_hero, 'venue' ) ); ?>">
							<?php echo esc_html( $event_hero['address'] ); ?>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( $event_hero['status_reason'] ) : ?>
					<p class="eptec-event-hero__status-reason">
						<?php echo esc_html( $event_hero['status_reason'] ); ?>
					</p>
				<?php endif; ?>

				<?php if ( ! empty( $event_hero['calendar_links'] ) ) : ?>
					<p class="<?php echo esc_attr( 'eptec-event-hero__calendar' . eptec_hero_visibility_class( $event_hero, 'calendar' ) ); ?>">
						<span class="eptec-event-hero__calendar-label"><?php esc_html_e( 'Add to calendar:', 'event-pages-for-the-events-calendar' ); ?></span>
						<?php foreach ( (array) $event_hero['calendar_links'] as $eptec_link ) : ?>
							<a class="eptec-event-hero__calendar-link" href="<?php echo esc_url( $eptec_link['url'] ); ?>" rel="nofollow">
								<?php echo esc_html( $eptec_link['label'] ); ?>
							</a>
						<?php endforeach; ?>
					</p>
				<?php endif; ?>
			</div>

			<?php if ( $event_hero['cost'] ) : ?>
				<div class="<?php echo esc_attr( 'eptec-event-hero__price' . eptec_hero_visibility_class( $event_hero, 'cost' ) ); ?>">
					<span class="eptec-badge eptec-badge--price">
						<?php echo esc_html( $event_hero['cost'] ); ?>
					</span>
				</div>
			<?php endif; ?>
		</div>
	</div>
</header>
