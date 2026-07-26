<?php
/**
 * Frontend display via shortcode.
 *
 * @package CoinPrice
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Coin_Price_Frontend
 */
class Coin_Price_Frontend {

	/**
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * @var int
	 */
	private static $chart_instance = 0;

	/**
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_shortcode( 'gold_coin_prices', array( $this, 'render_shortcode' ) );
		add_shortcode( 'coin_prices', array( $this, 'render_shortcode' ) );
		add_shortcode( 'gold_coin_chart', array( $this, 'render_chart_shortcode' ) );
		add_shortcode( 'coin_price_chart', array( $this, 'render_chart_shortcode' ) );
		add_shortcode( 'gold_coin_charts', array( $this, 'render_all_charts_shortcode' ) );
		add_shortcode( 'coin_price_charts', array( $this, 'render_all_charts_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	/**
	 * @return void
	 */
	public function register_assets() {
		$frontend_style = COIN_PRICE_PATH . 'assets/css/frontend.css';
		$chart_script   = COIN_PRICE_PATH . 'assets/js/chart.js';

		/**
		 * Filter whether to register / enqueue the plugin frontend stylesheet.
		 *
		 * @since 1.0.0
		 * @param bool $enqueue Whether to load the built-in frontend CSS. Default true.
		 */
		if ( apply_filters( 'coin_price_enqueue_styles', true ) ) {
			wp_register_style(
				'coin-price-frontend',
				COIN_PRICE_URL . 'assets/css/frontend.css',
				array(),
				file_exists( $frontend_style ) ? (string) filemtime( $frontend_style ) : COIN_PRICE_VERSION
			);
		}

		/**
		 * Filter whether to register / enqueue the plugin chart script bundle.
		 *
		 * @since 1.0.0
		 * @param bool $enqueue Whether to load the built-in JS assets. Default true.
		 */
		if ( apply_filters( 'coin_price_enqueue_scripts', true ) ) {
			wp_register_script(
				'chartjs',
				COIN_PRICE_URL . 'assets/js/chart.umd.min.js',
				array(),
				'4.4.9',
				true
			);

			wp_register_script(
				'coin-price-chart',
				COIN_PRICE_URL . 'assets/js/chart.js',
				array( 'chartjs' ),
				file_exists( $chart_script ) ? (string) filemtime( $chart_script ) : COIN_PRICE_VERSION,
				true
			);
		}
	}

	/**
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'title'       => __( 'قیمت سکه طلا', 'coin-price' ),
				'show_change' => 'yes',
				'show_time'   => 'yes',
				'show_image'  => 'yes',
				'show_specs'  => 'yes',
			),
			$atts,
			'gold_coin_prices'
		);

		$items = Coin_Price_Data::instance()->get_visible_with_prices();
		if ( empty( $items ) ) {
			return '';
		}

		if ( apply_filters( 'coin_price_enqueue_styles', true ) ) {
			wp_enqueue_style( 'coin-price-frontend' );
		}
		if ( apply_filters( 'coin_price_enqueue_scripts', true ) ) {
			wp_enqueue_script( 'coin-price-chart' );
		}

		foreach ( $items as $index => $item ) {
			$chart_id = $this->next_chart_id();

			$items[ $index ]['chart_id']          = $chart_id;
			$items[ $index ]['chart_config_json'] = wp_json_encode( $this->build_chart_config( $chart_id, $item['id'], 'month' ) );
		}

		$show_change = 'yes' === $atts['show_change'];
		$show_time   = 'yes' === $atts['show_time'];
		$show_image  = 'yes' === $atts['show_image'];
		$show_specs  = 'yes' === $atts['show_specs'];
		$title       = sanitize_text_field( $atts['title'] );
		$currency    = Coin_Price_Data::get_currency();

		ob_start();
		include COIN_PRICE_PATH . 'templates/prices-table.php';
		return (string) ob_get_clean();
	}

	/**
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_chart_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'coin'   => '',
				'title'  => '',
				'period' => 'month',
				'height' => '320',
			),
			$atts,
			'gold_coin_chart'
		);

		$data  = Coin_Price_Data::instance();
		$coins = Coin_Price_Types::instance()->get_enabled();
		if ( empty( $coins ) ) {
			return '';
		}

		$selected = $data->resolve_coin( $atts['coin'] );
		if ( ! $selected ) {
			$selected = $coins[0];
		}

		$period = Coin_Price_Prices::instance()->sanitize_period( $atts['period'] );
		$height = max( 200, (int) $atts['height'] );
		$title  = sanitize_text_field( $atts['title'] );
		if ( '' === $title ) {
			$title = $selected['name'];
		}

		$chart_id = $this->next_chart_id();

		if ( apply_filters( 'coin_price_enqueue_styles', true ) ) {
			wp_enqueue_style( 'coin-price-frontend' );
		}
		if ( apply_filters( 'coin_price_enqueue_scripts', true ) ) {
			wp_enqueue_script( 'coin-price-chart' );
		}

		$chart_coins       = $coins;
		$chart_coin_id     = $selected['id'];
		$chart_period      = $period;
		$chart_height      = $height;
		$chart_title       = $title;
		$chart_config_json = wp_json_encode( $this->build_chart_config( $chart_id, $selected['id'], $period ) );

		ob_start();
		include COIN_PRICE_PATH . 'templates/chart.php';
		return (string) ob_get_clean();
	}

	/**
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_all_charts_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'title'   => __( 'نمودار قیمت سکه‌ها', 'coin-price' ),
				'period'  => 'month',
				'height'  => '260',
				'columns' => '2',
			),
			$atts,
			'gold_coin_charts'
		);

		$coins = Coin_Price_Types::instance()->get_enabled();
		if ( empty( $coins ) ) {
			return '';
		}

		$period  = Coin_Price_Prices::instance()->sanitize_period( $atts['period'] );
		$height  = max( 180, (int) $atts['height'] );
		$columns = max( 1, min( 3, (int) $atts['columns'] ) );
		$title   = sanitize_text_field( $atts['title'] );
		$group_id = 'coin-price-charts-group-' . $this->next_chart_id();

		if ( apply_filters( 'coin_price_enqueue_styles', true ) ) {
			wp_enqueue_style( 'coin-price-frontend' );
		}
		if ( apply_filters( 'coin_price_enqueue_scripts', true ) ) {
			wp_enqueue_script( 'coin-price-chart' );
		}

		$chart_items = array();
		foreach ( $coins as $coin ) {
			$chart_id = $this->next_chart_id();
			$chart_items[] = array(
				'id'     => $chart_id,
				'coin'   => $coin,
				'config' => $this->build_chart_config( $chart_id, $coin['id'], $period ),
			);
		}

		$charts_group_period = $period;
		$charts_group_title  = $title;
		$charts_group_height = $height;
		$charts_group_columns = $columns;

		ob_start();
		include COIN_PRICE_PATH . 'templates/charts-all.php';
		return (string) ob_get_clean();
	}

	/**
	 * @return string
	 */
	private function next_chart_id() {
		self::$chart_instance++;
		return 'coin-price-chart-' . self::$chart_instance;
	}

	/**
	 * @param string $chart_id Chart element id.
	 * @param string $coin_id  Coin id.
	 * @param string $period   Period slug.
	 * @return array<string, mixed>
	 */
	private function build_chart_config( $chart_id, $coin_id, $period ) {
		return array(
			'chartId'  => $chart_id,
			'coinId'   => $coin_id,
			'period'   => Coin_Price_Prices::instance()->sanitize_period( $period ),
			'restBase' => rest_url( 'coin-price/v1/history/' ),
			'labels'   => array(
				'buy'      => __( 'خرید', 'coin-price' ),
				'sell'     => __( 'فروش', 'coin-price' ),
				'noData'   => __( 'برای این بازه قیمتی ثبت نشده است.', 'coin-price' ),
				'currency' => Coin_Price_Data::get_currency(),
			),
		);
	}
}
