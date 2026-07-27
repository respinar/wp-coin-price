<?php
/**
 * Frontend prices list.
 *
 * @package CoinPrice
 * @var array<int, array<string, mixed>> $items
 * @var string                           $title
 * @var bool                             $show_change
 * @var bool                             $show_time
 * @var bool                             $show_image
 * @var bool                             $show_specs
 */

defined( 'ABSPATH' ) || exit;

$latest = 0;
foreach ( $items as $item ) {
	if ( ! empty( $item['updated_at'] ) && $item['updated_at'] > $latest ) {
		$latest = (int) $item['updated_at'];
	}
}

$grid_cols = $show_image
	? '60px minmax(0, 1.5fr) 1fr 1fr 60px'
	: 'minmax(0, 1.5fr) 1fr 1fr 60px';
?>
<div class="coin-price-table-wrap" dir="auto">
	<?php if ( $title ) : ?>
		<h2 class="coin-price-table__title"><?php echo esc_html( $title ); ?></h2>
	<?php endif; ?>

	<?php if ( $show_time && $latest ) : ?>
		<p class="coin-price-table__updated">
			<?php
			printf(
				/* translators: %s: formatted date/time */
				esc_html__( 'آخرین به‌روزرسانی: %s', 'coin-price' ),
				esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $latest ) )
			);
			?>
		</p>
	<?php endif; ?>

	<div class="coin-price-list" role="table" style="--cp-cols: <?php echo esc_attr( $grid_cols ); ?>;">
		<div class="coin-price-list__header" role="row">
			<?php if ( $show_image ) : ?>
				<div role="columnheader"><?php esc_html_e( 'تصویر', 'coin-price' ); ?></div>
			<?php endif; ?>
			<div role="columnheader"><?php esc_html_e( 'سکه', 'coin-price' ); ?></div>
			<div role="columnheader"><?php echo esc_html( sprintf( /* translators: %s: currency */ __( 'خرید (%s)', 'coin-price' ), $currency ) ); ?></div>
			<div role="columnheader"><?php echo esc_html( sprintf( /* translators: %s: currency */ __( 'فروش (%s)', 'coin-price' ), $currency ) ); ?></div>
			<div role="columnheader" class="coin-price-table__chart-head">
				<span class="coin-price-sr-only"><?php esc_html_e( 'نمودار', 'coin-price' ); ?></span>
			</div>
		</div>

		<?php foreach ( $items as $item ) : ?>
			<div class="coin-price-item" role="rowgroup">
				<?php
				$buy_change  = (float) ( $item['buy_change'] ?? 0 );
				$sell_change = (float) ( $item['sell_change'] ?? 0 );
				$buy_pct     = (float) ( $item['buy_change_percent'] ?? 0 );
				$sell_pct    = (float) ( $item['sell_change_percent'] ?? 0 );
				$buy_cls     = $buy_change >= 0 ? 'is-up' : 'is-down';
				$sell_cls    = $sell_change >= 0 ? 'is-up' : 'is-down';
				$specs       = Coin_Price_Data::format_specs( $item );
				?>
				<div class="coin-price-row" role="row">
					<?php if ( $show_image ) : ?>
						<div class="coin-price-table__image" role="cell" data-label="<?php esc_attr_e( 'تصویر', 'coin-price' ); ?>">
							<?php if ( ! empty( $item['image_url'] ) ) : ?>
								<img src="<?php echo esc_url( $item['image_url'] ); ?>" alt="<?php echo esc_attr( $item['name'] ); ?>" width="48" height="48" loading="lazy" />
							<?php else : ?>
								<span class="coin-price-table__no-image">—</span>
							<?php endif; ?>
						</div>
					<?php endif; ?>
						<div class="coin-price-table__name" role="cell" data-label="<?php esc_attr_e( 'سکه', 'coin-price' ); ?>">
							<strong><?php echo esc_html( $item['name'] ); ?></strong>
							<?php if ( $show_specs && $specs ) : ?>
								<span class="coin-price-table__specs"><?php echo esc_html( $specs ); ?></span>
							<?php endif; ?>
						</div>
						<div class="coin-price-table__buy" role="cell" data-label="<?php esc_attr_e( 'خرید', 'coin-price' ); ?>">
							<span class="coin-price-table__price-stack">
								<span class="coin-price-table__price"><?php echo esc_html( Coin_Price_Data::format_price( $item['buy_price'] ) ); ?></span>
								<span class="coin-price-table__currency"><?php echo esc_html( $currency ); ?></span>
								<?php if ( $show_change ) : ?>
									<span class="coin-price-table__price-change <?php echo esc_attr( $buy_cls ); ?>">
										<span class="coin-price-table__arrow" aria-hidden="true"></span>
										<?php echo esc_html( number_format( $buy_pct, 2 ) ); ?>%
									</span>
								<?php endif; ?>
							</span>
						</div>
						<div class="coin-price-table__sell" role="cell" data-label="<?php esc_attr_e( 'فروش', 'coin-price' ); ?>">
							<span class="coin-price-table__price-stack">
								<span class="coin-price-table__price"><?php echo esc_html( Coin_Price_Data::format_price( $item['sell_price'] ) ); ?></span>
								<span class="coin-price-table__currency"><?php echo esc_html( $currency ); ?></span>
								<?php if ( $show_change ) : ?>
									<span class="coin-price-table__price-change <?php echo esc_attr( $sell_cls ); ?>">
										<span class="coin-price-table__arrow" aria-hidden="true"></span>
										<?php echo esc_html( number_format( $sell_pct, 2 ) ); ?>%
									</span>
								<?php endif; ?>
							</span>
						</div>
						<div class="coin-price-table__chart-action" role="cell" data-label="<?php esc_attr_e( 'نمودار', 'coin-price' ); ?>">
							<button
								type="button"
								class="coin-price-table__chart-toggle"
								aria-expanded="false"
								aria-controls="<?php echo esc_attr( $item['chart_id'] ); ?>-row"
								data-chart-toggle="<?php echo esc_attr( $item['chart_id'] ); ?>-row"
							>
								<svg class="coin-price-table__chart-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
									<path d="M4 19h16M7 16l4-4 3 3 5-7M7 16V8m4 4V5m3 10V9m5-1v8" />
								</svg>
								<span class="coin-price-sr-only">
									<?php
									printf(
										/* translators: %s: coin name */
										esc_html__( 'نمایش نمودار %s', 'coin-price' ),
										esc_html( $item['name'] )
									);
									?>
								</span>
							</button>
						</div>
					</div>
					<div id="<?php echo esc_attr( $item['chart_id'] ); ?>-row" class="coin-price-table__chart-row" role="row" hidden>
						<div role="cell">
							<div class="coin-price-table__chart-inner">
								<?php
								$chart_id            = $item['chart_id'];
								$chart_title         = $item['name'];
								$chart_height        = 300;
								$chart_coin_id       = $item['id'];
								$chart_period        = 'month';
								$chart_coins         = array( $item );
								$chart_config_json   = $item['chart_config_json'];
								$show_chart_controls = true;

								include COIN_PRICE_PATH . 'templates/chart.php';
								?>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>