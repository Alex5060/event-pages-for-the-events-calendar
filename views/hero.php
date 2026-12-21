<?php
/**
 * Single event hero view.
 *
 * Override by copying this file to
 * `your-theme/alex-tec-components/single-event-hero/hero.php`.
 *
 * @var array<string, mixed> $event_hero Hero data, see Alex_TEC_Event_Hero::get_data().
 *
 * @package Alex_TEC_Components
 */

defined( 'ABSPATH' ) || exit;
?>
<header class="<?php echo esc_attr( 'wp-block-group alignfull alex-tec-hero alex-tec-hero--event' . ( $event_hero['status'] ? ' alex-tec-hero--' . sanitize_html_class( $event_hero['status'] ) : '' ) ); ?>">
	<div class="alex-tec-hero__inner">
		<div class="alex-tec-event-hero__row">
			<div class="alex-tec-event-hero__main">
				<?php if ( $event_hero['status_label'] ) : ?>
					<p class="alex-tec-event-hero__status">
						<span class="<?php echo esc_attr( 'alex-tec-badge alex-tec-badge--status alex-tec-badge--' . sanitize_html_class( $event_hero['status'] ) ); ?>">
							<?php echo esc_html( $event_hero['status_label'] ); ?>
						</span>
					</p>
				<?php endif; ?>

				<h1 class="wp-block-heading"><?php echo esc_html( $event_hero['title'] ); ?></h1>

				<?php if ( ! empty( $event_hero['terms'] ) ) : ?>
					<div class="alex-tec-event-hero__terms">
						<?php foreach ( (array) $event_hero['terms'] as $alex_tec_group ) : ?>
							<ul
								class="<?php echo esc_attr( 'alex-tec-event-hero__term-list alex-tec-event-hero__term-list--' . sanitize_html_class( $alex_tec_group['taxonomy'] ) ); ?>"
								aria-label="<?php echo esc_attr( $alex_tec_group['label'] ); ?>"
							>
								<?php foreach ( $alex_tec_group['items'] as $alex_tec_term ) : ?>
									<li>
										<?php if ( $alex_tec_term['url'] ) : ?>
											<a class="alex-tec-badge alex-tec-badge--term" href="<?php echo esc_url( $alex_tec_term['url'] ); ?>">
												<?php echo esc_html( $alex_tec_term['name'] ); ?>
											</a>
										<?php else : ?>
											<span class="alex-tec-badge alex-tec-badge--term">
												<?php echo esc_html( $alex_tec_term['name'] ); ?>
											</span>
										<?php endif; ?>
									</li>
								<?php endforeach; ?>

								<?php if ( ! empty( $alex_tec_group['hidden'] ) ) : ?>
									<li>
										<span class="alex-tec-badge alex-tec-badge--more">
											<?php
											echo esc_html(
												sprintf(
													/* translators: %d: number of terms that are not displayed. */
													_n( '+%d more', '+%d more', (int) $alex_tec_group['hidden'], 'alex-tec-components' ),
													(int) $alex_tec_group['hidden']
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

				<div class="alex-tec-event-hero__lines">
					<?php if ( $event_hero['date_line'] ) : ?>
						<div class="alex-tec-event-hero__date">
							<?php echo esc_html( $event_hero['date_line'] ); ?>
						</div>
					<?php endif; ?>

					<?php if ( $event_hero['venue_name'] ) : ?>
						<div class="alex-tec-event-hero__venue">
							<?php echo esc_html( $event_hero['venue_name'] ); ?>
						</div>
					<?php endif; ?>

					<?php if ( $event_hero['address'] ) : ?>
						<div class="alex-tec-event-hero__address">
							<?php echo esc_html( $event_hero['address'] ); ?>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( $event_hero['status_reason'] ) : ?>
					<p class="alex-tec-event-hero__status-reason">
						<?php echo esc_html( $event_hero['status_reason'] ); ?>
					</p>
				<?php endif; ?>

				<?php if ( ! empty( $event_hero['calendar_links'] ) ) : ?>
					<p class="alex-tec-event-hero__calendar">
						<span class="alex-tec-event-hero__calendar-label"><?php esc_html_e( 'Add to calendar:', 'alex-tec-components' ); ?></span>
						<?php foreach ( (array) $event_hero['calendar_links'] as $alex_tec_link ) : ?>
							<a class="alex-tec-event-hero__calendar-link" href="<?php echo esc_url( $alex_tec_link['url'] ); ?>" rel="nofollow">
								<?php echo esc_html( $alex_tec_link['label'] ); ?>
							</a>
						<?php endforeach; ?>
					</p>
				<?php endif; ?>
			</div>

			<?php if ( $event_hero['cost'] ) : ?>
				<div class="alex-tec-event-hero__price">
					<span class="alex-tec-badge alex-tec-badge--price">
						<?php echo esc_html( $event_hero['cost'] ); ?>
					</span>
				</div>
			<?php endif; ?>
		</div>
	</div>
</header>
