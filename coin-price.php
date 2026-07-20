<?php
/**
 * Plugin Name:       Coin Price
 * Plugin URI:        https://github.com/example/coin-price
 * Description:       مدیریت انواع سکه، ثبت قیمت با تاریخ و ساعت، و نمایش جدول و نمودار در سایت.
 * Version:           2.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Hamid
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       coin-price
 *
 * @package CoinPrice
 */

defined( 'ABSPATH' ) || exit;

define( 'COIN_PRICE_VERSION', '2.0.0' );
define( 'COIN_PRICE_FILE', __FILE__ );
define( 'COIN_PRICE_PATH', plugin_dir_path( __FILE__ ) );
define( 'COIN_PRICE_URL', plugin_dir_url( __FILE__ ) );

require_once COIN_PRICE_PATH . 'includes/class-coin-install.php';
require_once COIN_PRICE_PATH . 'includes/class-coin-types.php';
require_once COIN_PRICE_PATH . 'includes/class-coin-prices.php';
require_once COIN_PRICE_PATH . 'includes/class-coin-price-data.php';
require_once COIN_PRICE_PATH . 'includes/class-coin-price-admin.php';
require_once COIN_PRICE_PATH . 'includes/class-coin-price-frontend.php';

/**
 * Bootstrap plugin.
 */
function coin_price_init() {
	Coin_Price_Install::maybe_upgrade();
	Coin_Price_Data::instance();
	Coin_Price_Types::instance();
	Coin_Price_Prices::instance();
	Coin_Price_Admin::instance();
	Coin_Price_Frontend::instance();
}
add_action( 'plugins_loaded', 'coin_price_init' );

register_activation_hook( __FILE__, array( 'Coin_Price_Install', 'activate' ) );
