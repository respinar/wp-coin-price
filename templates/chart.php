<?php
/**
 * Frontend price chart.
 *
 * @package CoinPrice
 * @var string                           $chart_id
 * @var string                           $chart_title
 * @var int                              $chart_height
 * @var string                           $chart_coin_id
 * @var string                           $chart_period
 * @var array<int, array<string, mixed>> $chart_coins
 * @var bool                             $show_chart_controls Optional. Show coin/period controls.
 */

defined( 'ABSPATH' ) || exit;

if ( ! isset( $show_chart_controls ) ) {
	$show_chart_controls = true;
}

$period_labels = Coin_Price_Prices::instance()->get_period_labels();
?>
<div class="coin-price-chart-wrap<?php echo $show_chart_controls ? '' : ' coin-price-chart-wrap--compact'; ?>" dir="auto" data-chart-root="<?php echo esc_attr( $chart_id ); ?>" data-config="<?php echo esc_attr( $chart_config_json ); ?>">
	<div class="coin-price-chart__header">
		<h2 class="coin-price-chart__title"><?php echo esc_html( $chart_title ); ?></h2>

		<?php if ( $show_chart_controls ) : ?>
			<div class="coin-price-chart__controls">
				<?php if ( count( $chart_coins ) > 1 ) : ?>
					<label class="coin-price-chart__control">
						<span class="screen-reader-text"><?php esc_html_e( 'انتخاب سکه', 'coin-price' ); ?></span>
						<select class="coin-price-chart__coin-select" data-chart="<?php echo esc_attr( $chart_id ); ?>">
							<?php foreach ( $chart_coins as $coin ) : ?>
								<option value="<?php echo esc_attr( $coin['id'] ); ?>" <?php selected( $coin['id'], $chart_coin_id ); ?>>
									<?php echo esc_html( $coin['name'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endif; ?>

				<div class="coin-price-chart__periods" role="group" aria-label="<?php esc_attr_e( 'بازه زمانی', 'coin-price' ); ?>">
					<?php foreach ( $period_labels as $period_key => $period_label ) : ?>
						<button
							type="button"
							class="coin-price-chart__period<?php echo $period_key === $chart_period ? ' is-active' : ''; ?>"
							data-chart="<?php echo esc_attr( $chart_id ); ?>"
							data-period="<?php echo esc_attr( $period_key ); ?>"
						>
							<?php echo esc_html( $period_label ); ?>
						</button>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>

	<div class="coin-price-chart__canvas-wrap" style="position: relative; height: <?php echo esc_attr( (string) $chart_height ); ?>px;">
		<canvas id="<?php echo esc_attr( $chart_id ); ?>" aria-label="<?php echo esc_attr( $chart_title ); ?>"></canvas>
	</div>

	<p class="coin-price-chart__empty" hidden><?php esc_html_e( 'برای این بازه قیمتی ثبت نشده است.', 'coin-price' ); ?></p>
</div>
