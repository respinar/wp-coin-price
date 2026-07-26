<?php
/**
 * Admin: settings page.
 *
 * @package CoinPrice
 * @var string $message
 */

defined( 'ABSPATH' ) || exit;

$currency = Coin_Price_Data::get_currency();
?>
<div class="wrap coin-price-admin">
	<h1><?php esc_html_e( 'تنظیمات', 'coin-price' ); ?></h1>

	<?php if ( 'saved' === $message ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'تنظیمات ذخیره شد.', 'coin-price' ); ?></p></div>
	<?php elseif ( 'error' === $message && ! empty( $_GET['error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-error is-dismissible"><p><?php echo esc_html( rawurldecode( wp_unslash( $_GET['error'] ) ) ); ?></p></div>
	<?php endif; ?>

	<div class="card">
		<h2><?php esc_html_e( 'تنظیمات عمومی', 'coin-price' ); ?></h2>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="coin_price_settings_save" />
			<?php wp_nonce_field( 'coin_price_settings_save', 'coin_price_settings_nonce' ); ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="coin_price_currency"><?php esc_html_e( 'واحد پول', 'coin-price' ); ?></label></th>
					<td>
						<input type="text" id="coin_price_currency" name="currency" value="<?php echo esc_attr( $currency ); ?>" class="regular-text" />
						<p class="description"><?php esc_html_e( 'مثال: تومان، ریال، دلار', 'coin-price' ); ?></p>
					</td>
				</tr>
			</table>

			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'ذخیره تغییرات', 'coin-price' ); ?></button>
			</p>
		</form>
	</div>
</div>
