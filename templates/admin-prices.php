<?php
/**
 * Admin: bulk price table.
 *
 * @package CoinPrice
 * @var array<int, array<string, mixed>> $types
 * @var array<int, array<string, mixed>> $history
 * @var array<string, array<string, mixed>> $latest_prices
 * @var array<string, mixed>|null        $editing
 * @var string                           $filter
 * @var string                           $message
 * @var int                              $saved_count
 * @var int                              $page
 * @var int                              $max_pages
 * @var int                              $total
 */

defined( 'ABSPATH' ) || exit;

$prices_url = admin_url( 'admin.php?page=coin-price-prices' );
$now_label  = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
$history_columns = array_values(
	array_filter(
		$types,
		static function ( $type ) use ( $filter ) {
			return '' === $filter || $filter === $type['id'];
		}
	)
);
?>
<div class="wrap coin-price-admin coin-price-admin--prices">
	<h1><?php esc_html_e( 'افزودن قیمت', 'coin-price' ); ?></h1>

	<?php if ( 'bulk_saved' === $message ) : ?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				printf(
					/* translators: %d: number of prices saved */
					esc_html__( '%d قیمت با تاریخ و ساعت فعلی ثبت شد.', 'coin-price' ),
					(int) $saved_count
				);
				?>
			</p>
		</div>
	<?php elseif ( 'saved' === $message ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'قیمت به‌روزرسانی شد.', 'coin-price' ); ?></p></div>
	<?php elseif ( 'deleted' === $message ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'قیمت حذف شد.', 'coin-price' ); ?></p></div>
	<?php elseif ( 'error' === $message && ! empty( $_GET['error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-error is-dismissible"><p><?php echo esc_html( rawurldecode( wp_unslash( $_GET['error'] ) ) ); ?></p></div>
	<?php endif; ?>

	<?php
	$currency = Coin_Price_Data::get_currency();
	?>

	<?php if ( empty( $types ) ) : ?>
		<div class="notice notice-warning"><p><?php esc_html_e( 'ابتدا از بخش «انواع سکه» حداقل یک نوع سکه تعریف کنید.', 'coin-price' ); ?></p></div>
	<?php else : ?>
		<div class="coin-price-prices-card">
			<div class="coin-price-admin__list-header">
				<div>
					<h2><?php esc_html_e( 'ثبت و مشاهده قیمت‌ها', 'coin-price' ); ?></h2>
					<p class="description">
						<?php
						printf(
							/* translators: %s: current date/time */
							esc_html__( 'ردیف‌های بالای جدول برای ثبت یکجا هستند. تاریخ و ساعت ثبت: %s', 'coin-price' ),
							esc_html( $now_label )
						);
						?>
					</p>
				</div>
				<form method="get" class="coin-price-admin__filter">
					<input type="hidden" name="page" value="coin-price-prices" />
					<label>
						<span class="screen-reader-text"><?php esc_html_e( 'فیلتر تاریخچه', 'coin-price' ); ?></span>
						<select name="coin_id" onchange="this.form.submit()">
							<option value=""><?php esc_html_e( 'همه سکه‌ها در تاریخچه', 'coin-price' ); ?></option>
							<?php foreach ( $types as $type ) : ?>
								<option value="<?php echo esc_attr( $type['id'] ); ?>" <?php selected( $filter, $type['id'] ); ?>>
									<?php echo esc_html( $type['name'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</label>
				</form>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="coin-price-bulk-form">
				<input type="hidden" name="action" value="coin_price_bulk_save" />
				<?php wp_nonce_field( 'coin_price_bulk_save', 'coin_price_bulk_nonce' ); ?>

				<table class="widefat striped coin-price-admin__table coin-price-prices-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'سکه', 'coin-price' ); ?></th>
							<th><?php echo esc_html( sprintf( /* translators: %s: currency */ __( 'قیمت خرید (%s)', 'coin-price' ), $currency ) ); ?></th>
							<th><?php echo esc_html( sprintf( /* translators: %s: currency */ __( 'قیمت فروش (%s)', 'coin-price' ), $currency ) ); ?></th>
							<th><?php esc_html_e( 'آخرین قیمت ثبت‌شده', 'coin-price' ); ?></th>
						</tr>
					</thead>
					<tbody class="coin-price-bulk-rows">
						<?php foreach ( $types as $type ) : ?>
							<?php
							$latest       = $latest_prices[ $type['id'] ] ?? null;
							$prefill_buy  = $latest ? $latest['buy_price'] : '';
							$prefill_sell = $latest ? $latest['sell_price'] : '';
							?>
							<tr class="coin-price-bulk-row">
								<td class="coin-price-bulk-row__coin">
									<?php if ( ! empty( $type['image_url'] ) ) : ?>
										<img src="<?php echo esc_url( $type['image_url'] ); ?>" alt="" width="36" height="36" class="coin-price-bulk-row__thumb" />
									<?php endif; ?>
									<div>
										<strong><?php echo esc_html( $type['name'] ); ?></strong>
										<?php if ( $specs = Coin_Price_Data::format_specs( $type ) ) : ?>
											<span class="coin-price-bulk-row__specs"><?php echo esc_html( $specs ); ?></span>
										<?php endif; ?>
									</div>
								</td>
								<td>
									<input
										type="text"
										class="regular-text coin-price-input"
										name="prices[<?php echo esc_attr( $type['id'] ); ?>][buy]"
										value=""
										placeholder="<?php echo esc_attr( $prefill_buy ? Coin_Price_Data::format_price( $prefill_buy ) : '' ); ?>"
										inputmode="numeric"
										autocomplete="off"
									/>
								</td>
								<td>
									<input
										type="text"
										class="regular-text coin-price-input"
										name="prices[<?php echo esc_attr( $type['id'] ); ?>][sell]"
										value=""
										placeholder="<?php echo esc_attr( $prefill_sell ? Coin_Price_Data::format_price( $prefill_sell ) : '' ); ?>"
										inputmode="numeric"
										autocomplete="off"
									/>
								</td>
								<td class="coin-price-bulk-row__latest">
									<?php if ( $latest ) : ?>
										<span class="coin-price-latest-buy"><?php echo esc_html( Coin_Price_Data::format_price( $latest['buy_price'] ) ); ?></span>
										/
										<span class="coin-price-latest-sell"><?php echo esc_html( Coin_Price_Data::format_price( $latest['sell_price'] ) ); ?></span>
										<small>
											<?php
											echo esc_html(
												wp_date(
													get_option( 'date_format' ) . ' ' . get_option( 'time_format' ),
													$latest['timestamp']
												)
											);
											?>
										</small>
									<?php else : ?>
										<span class="coin-price-bulk-row__empty">—</span>
									<?php endif; ?>
								</td>
							</tr>
					<?php endforeach; ?>
					<tr class="coin-price-bulk-submit-row">
						<td colspan="4">
							<button type="submit" class="button button-primary button-large">
								<?php esc_html_e( 'ثبت همه قیمت‌ها', 'coin-price' ); ?>
							</button>
							<span class="description"><?php esc_html_e( 'فقط ردیف‌هایی که خرید و فروش پر شده باشند ذخیره می‌شوند.', 'coin-price' ); ?></span>
						</td>
					</tr>
				</tbody>
			</table>
		</form>

		<?php if ( ! empty( $history ) || $editing ) : ?>
			<?php if ( $editing ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="coin-price-inline-edit card">
					<input type="hidden" name="action" value="coin_price_record_save" />
					<?php wp_nonce_field( 'coin_price_record_save', 'coin_price_record_nonce' ); ?>
					<input type="hidden" name="id" value="<?php echo esc_attr( (string) $editing['id'] ); ?>" />
					<input type="hidden" name="coin_id" value="<?php echo esc_attr( $editing['coin_id'] ); ?>" />
					<p>
						<strong><?php esc_html_e( 'ویرایش قیمت:', 'coin-price' ); ?></strong>
						<?php
						$edit_type = Coin_Price_Types::instance()->get_by_id( $editing['coin_id'] );
						echo esc_html( $edit_type ? $edit_type['name'] : $editing['coin_id'] );
						?>
						<label>
							<?php esc_html_e( 'خرید', 'coin-price' ); ?>
							<input type="text" class="coin-price-input" name="buy_price" value="<?php echo esc_attr( Coin_Price_Data::format_price( $editing['buy_price'] ) ); ?>" inputmode="numeric" required />
						</label>
						<label>
							<?php esc_html_e( 'فروش', 'coin-price' ); ?>
							<input type="text" class="coin-price-input" name="sell_price" value="<?php echo esc_attr( Coin_Price_Data::format_price( $editing['sell_price'] ) ); ?>" inputmode="numeric" required />
						</label>
						<button type="submit" class="button button-primary"><?php esc_html_e( 'ذخیره', 'coin-price' ); ?></button>
						<a class="button" href="<?php echo esc_url( add_query_arg( 'coin_id', $filter, $prices_url ) ); ?>"><?php esc_html_e( 'انصراف', 'coin-price' ); ?></a>
					</p>
				</form>
			<?php endif; ?>

			<table class="widefat striped coin-price-admin__table coin-price-history-table">
				<thead>
					<tr>
						<th colspan="<?php echo esc_attr( (string) ( count( $history_columns ) + 1 ) ); ?>"><?php esc_html_e( 'تاریخچه قیمت‌های ثبت‌شده', 'coin-price' ); ?></th>
					</tr>
					<tr>
						<th><?php esc_html_e( 'تاریخ / ساعت', 'coin-price' ); ?></th>
						<?php foreach ( $history_columns as $type ) : ?>
							<th><?php echo esc_html( $type['name'] ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $history as $history_row ) : ?>
						<tr>
							<th scope="row" class="coin-price-history-date">
								<?php
								echo esc_html(
									wp_date(
										get_option( 'date_format' ) . ' ' . get_option( 'time_format' ),
										$history_row['timestamp']
									)
								);
								?>
							</th>
							<?php foreach ( $history_columns as $type ) : ?>
								<?php
								$item = $history_row['prices'][ $type['id'] ] ?? null;
								?>
								<td class="coin-price-history-cell">
									<?php if ( $item ) : ?>
										<?php
										$is_editing_cell = $editing && (int) $editing['id'] === (int) $item['id'];
										$chg             = (float) $item['change_amount'];
										$pct             = (float) $item['change_percent'];
										$cls             = $chg >= 0 ? 'up' : 'down';
										?>
										<?php if ( $is_editing_cell ) : ?>
											<span class="coin-price-history-empty"><?php esc_html_e( 'در حال ویرایش', 'coin-price' ); ?></span>
										<?php else : ?>
											<span class="coin-price-history-prices">
												<span><?php esc_html_e( 'خرید:', 'coin-price' ); ?> <?php echo esc_html( Coin_Price_Data::format_price( $item['buy_price'] ) ); ?></span>
												<span><?php esc_html_e( 'فروش:', 'coin-price' ); ?> <?php echo esc_html( Coin_Price_Data::format_price( $item['sell_price'] ) ); ?></span>
											</span>
											<span class="coin-price-change <?php echo esc_attr( $cls ); ?>">
												<?php echo esc_html( Coin_Price_Data::format_price( $chg ) ); ?>
												(<?php echo esc_html( number_format( $pct, 2 ) ); ?>%)
											</span>
											<span class="coin-price-actions">
												<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'coin-price-prices', 'edit' => $item['id'], 'coin_id' => $filter ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'ویرایش', 'coin-price' ); ?></a>
												|
												<a class="coin-price-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=coin_price_record_delete&id=' . $item['id'] . '&coin_id=' . rawurlencode( $filter ) ), 'coin_price_record_delete_' . $item['id'] ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'این قیمت حذف شود؟', 'coin-price' ) ); ?>');"><?php esc_html_e( 'حذف', 'coin-price' ); ?></a>
											</span>
										<?php endif; ?>
									<?php else : ?>
										<span class="coin-price-history-empty">—</span>
									<?php endif; ?>
								</td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

			<?php if ( $max_pages > 1 ) : ?>
				<div class="tablenav bottom">
					<div class="tablenav-pages">
						<?php
						echo wp_kses_post(
							paginate_links(
								array(
									'base'      => add_query_arg( 'paged', '%#%', $prices_url . ( $filter ? '&coin_id=' . rawurlencode( $filter ) : '' ) ),
									'format'    => '',
									'current'   => $page,
									'total'     => $max_pages,
									'prev_text' => '&laquo;',
									'next_text' => '&raquo;',
								)
							)
						);
						?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
