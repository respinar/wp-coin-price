<?php
/**
 * Frontend: all coin charts with shared period selector.
 *
 * @package CoinPrice
 * @var string                           $group_id
 * @var string                           $charts_group_title
 * @var string                           $charts_group_period
 * @var int                              $charts_group_height
 * @var int                              $charts_group_columns
 * @var array<int, array<string, mixed>> $chart_items
 */

defined( 'ABSPATH' ) || exit;

$period_labels = Coin_Price_Prices::instance()->get_period_labels();
?>
<div
	class="coin-price-charts-group"
	dir="auto"
	data-group-id="<?php echo esc_attr( $group_id ); ?>"
	style="--cp-charts-columns: <?php echo esc_attr( (string) $charts_group_columns ); ?>;"
>
	<div class="coin-price-charts-group__header">
		<?php if ( $charts_group_title ) : ?>
			<h2 class="coin-price-charts-group__title"><?php echo esc_html( $charts_group_title ); ?></h2>
		<?php endif; ?>

		<div class="coin-price-chart__periods" role="group" aria-label="<?php esc_attr_e( 'بازه زمانی', 'coin-price' ); ?>">
			<?php foreach ( $period_labels as $period_key => $period_label ) : ?>
				<button
					type="button"
					class="coin-price-chart__period<?php echo $period_key === $charts_group_period ? ' is-active' : ''; ?>"
					data-group="<?php echo esc_attr( $group_id ); ?>"
					data-period="<?php echo esc_attr( $period_key ); ?>"
				>
					<?php echo esc_html( $period_label ); ?>
				</button>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="coin-price-charts-grid">
		<?php foreach ( $chart_items as $item ) : ?>
			<?php
			$coin                = $item['coin'];
			$chart_id            = $item['id'];
			$chart_config_json   = wp_json_encode( $item['config'] );
			$chart_title         = $coin['name'];
			$chart_height        = $charts_group_height;
			$show_chart_controls = false;
			?>
			<?php include COIN_PRICE_PATH . 'templates/chart.php'; ?>
		<?php endforeach; ?>
	</div>
</div>
