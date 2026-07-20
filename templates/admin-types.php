<?php
/**
 * Admin: coin types.
 *
 * @package CoinPrice
 * @var array<int, array<string, mixed>> $items
 * @var array<string, mixed>|null        $editing
 * @var string                           $message
 */

defined( 'ABSPATH' ) || exit;

$is_edit = ! empty( $editing );
$form    = $editing ?: array(
	'id'         => '',
	'name'       => '',
	'image_id'   => 0,
	'image_url'  => '',
	'weight'     => '',
	'mint_year'  => '',
	'coin_type'  => '',
	'enabled'    => true,
	'sort_order' => count( $items ),
);
?>
<div class="wrap coin-price-admin">
	<h1><?php esc_html_e( 'انواع سکه', 'coin-price' ); ?></h1>

	<?php if ( 'saved' === $message ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'نوع سکه ذخیره شد.', 'coin-price' ); ?></p></div>
	<?php elseif ( 'deleted' === $message ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'نوع سکه حذف شد.', 'coin-price' ); ?></p></div>
	<?php elseif ( 'error' === $message && ! empty( $_GET['error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-error is-dismissible"><p><?php echo esc_html( rawurldecode( wp_unslash( $_GET['error'] ) ) ); ?></p></div>
	<?php endif; ?>

	<div class="coin-price-admin__grid">
		<div class="coin-price-admin__form card">
			<h2><?php echo $is_edit ? esc_html__( 'ویرایش نوع سکه', 'coin-price' ) : esc_html__( 'افزودن نوع سکه', 'coin-price' ); ?></h2>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="coin_type_save" />
				<?php wp_nonce_field( 'coin_type_save', 'coin_type_nonce' ); ?>
				<?php if ( ! empty( $form['id'] ) ) : ?>
					<input type="hidden" name="id" value="<?php echo esc_attr( $form['id'] ); ?>" />
				<?php endif; ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="coin_name"><?php esc_html_e( 'نام سکه', 'coin-price' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="coin_name" name="name" value="<?php echo esc_attr( $form['name'] ); ?>" placeholder="<?php esc_attr_e( 'مثال: سکه تمام امامی', 'coin-price' ); ?>" required />
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'تصویر', 'coin-price' ); ?></th>
						<td>
							<div class="coin-price-image-field">
								<input type="hidden" id="coin_image_id" name="image_id" value="<?php echo esc_attr( (string) $form['image_id'] ); ?>" />
								<div class="coin-price-image-field__preview">
									<?php if ( ! empty( $form['image_url'] ) ) : ?>
										<img src="<?php echo esc_url( $form['image_url'] ); ?>" alt="" />
									<?php endif; ?>
								</div>
								<p>
									<button type="button" class="button coin-price-image-field__select"><?php esc_html_e( 'انتخاب تصویر', 'coin-price' ); ?></button>
									<button type="button" class="button coin-price-image-field__remove" <?php echo empty( $form['image_id'] ) ? 'style="display:none"' : ''; ?>><?php esc_html_e( 'حذف تصویر', 'coin-price' ); ?></button>
								</p>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="coin_type"><?php esc_html_e( 'نوع', 'coin-price' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="coin_type" name="coin_type" value="<?php echo esc_attr( $form['coin_type'] ); ?>" placeholder="<?php esc_attr_e( 'مثال: امامی، بهار آزادی', 'coin-price' ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="coin_weight"><?php esc_html_e( 'وزن (گرم)', 'coin-price' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="coin_weight" name="weight" value="<?php echo esc_attr( null !== $form['weight'] && '' !== $form['weight'] ? $form['weight'] : '' ); ?>" inputmode="decimal" placeholder="<?php esc_attr_e( 'مثال: 8.133', 'coin-price' ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="coin_mint_year"><?php esc_html_e( 'سال ضرب', 'coin-price' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="coin_mint_year" name="mint_year" value="<?php echo esc_attr( $form['mint_year'] ); ?>" placeholder="<?php esc_attr_e( 'مثال: 1403', 'coin-price' ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'نمایش در سایت', 'coin-price' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $form['enabled'] ) ); ?> />
								<?php esc_html_e( 'این سکه برای بازدیدکنندگان نمایش داده شود', 'coin-price' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<p class="submit">
					<button type="submit" class="button button-primary"><?php echo $is_edit ? esc_html__( 'به‌روزرسانی', 'coin-price' ) : esc_html__( 'افزودن', 'coin-price' ); ?></button>
					<?php if ( $is_edit ) : ?>
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=coin-price' ) ); ?>"><?php esc_html_e( 'انصراف', 'coin-price' ); ?></a>
					<?php endif; ?>
				</p>
			</form>

			<p class="description">
				<?php esc_html_e( 'شورت‌کدها:', 'coin-price' ); ?><br />
				<code>[gold_coin_prices]</code><br />
				<code>[gold_coin_charts]</code><br />
				<?php if ( ! empty( $form['id'] ) ) : ?>
					<code>[gold_coin_chart coin="<?php echo esc_attr( $form['id'] ); ?>"]</code>
				<?php endif; ?>
			</p>
		</div>

		<div class="coin-price-admin__list card">
			<h2><?php esc_html_e( 'لیست انواع سکه', 'coin-price' ); ?></h2>
			<p class="description"><?php esc_html_e( 'برای تغییر ترتیب، ردیف‌ها را بکشید.', 'coin-price' ); ?></p>

			<?php if ( empty( $items ) ) : ?>
				<p><?php esc_html_e( 'هنوز نوع سکه‌ای ثبت نشده است.', 'coin-price' ); ?></p>
			<?php else : ?>
				<table class="widefat striped coin-price-admin__table">
					<thead>
						<tr>
							<th class="col-handle"></th>
							<th><?php esc_html_e( 'تصویر', 'coin-price' ); ?></th>
							<th><?php esc_html_e( 'نام', 'coin-price' ); ?></th>
							<th><?php esc_html_e( 'مشخصات', 'coin-price' ); ?></th>
							<th><?php esc_html_e( 'وضعیت', 'coin-price' ); ?></th>
							<th><?php esc_html_e( 'عملیات', 'coin-price' ); ?></th>
						</tr>
					</thead>
					<tbody id="coin-type-sortable">
						<?php foreach ( $items as $item ) : ?>
							<tr data-id="<?php echo esc_attr( $item['id'] ); ?>">
								<td class="col-handle"><span class="dashicons dashicons-menu" aria-hidden="true"></span></td>
								<td class="coin-price-admin__thumb">
									<?php if ( ! empty( $item['image_url'] ) ) : ?>
										<img src="<?php echo esc_url( $item['image_url'] ); ?>" alt="" width="48" height="48" />
									<?php else : ?>
										<span class="coin-price-admin__no-image">—</span>
									<?php endif; ?>
								</td>
								<td><strong><?php echo esc_html( $item['name'] ); ?></strong></td>
								<td><?php echo esc_html( Coin_Price_Data::format_specs( $item ) ); ?></td>
								<td>
									<?php if ( ! empty( $item['enabled'] ) ) : ?>
										<span class="coin-price-badge coin-price-badge--on"><?php esc_html_e( 'فعال', 'coin-price' ); ?></span>
									<?php else : ?>
										<span class="coin-price-badge coin-price-badge--off"><?php esc_html_e( 'غیرفعال', 'coin-price' ); ?></span>
									<?php endif; ?>
								</td>
								<td class="coin-price-actions">
									<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'coin-price', 'edit' => $item['id'] ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'ویرایش', 'coin-price' ); ?></a>
									|
									<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'coin-price-prices', 'coin_id' => $item['id'] ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'قیمت‌ها', 'coin-price' ); ?></a>
									|
									<a class="coin-price-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=coin_type_delete&id=' . $item['id'] ), 'coin_type_delete_' . $item['id'] ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'این نوع سکه و تمام قیمت‌های آن حذف شود؟', 'coin-price' ) ); ?>');"><?php esc_html_e( 'حذف', 'coin-price' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</div>
</div>
