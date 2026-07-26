<?php
/**
 * Admin panel: coin types and prices.
 *
 * @package CoinPrice
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Coin_Price_Admin
 */
class Coin_Price_Admin {

	const PAGE_TYPES    = 'coin-price';
	const PAGE_PRICES   = 'coin-price-prices';
	const PAGE_SETTINGS = 'coin-price-settings';

	/**
	 * @var self|null
	 */
	private static $instance = null;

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
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_coin_type_save', array( $this, 'handle_type_save' ) );
		add_action( 'admin_post_coin_type_delete', array( $this, 'handle_type_delete' ) );
		add_action( 'admin_post_coin_price_record_save', array( $this, 'handle_price_save' ) );
		add_action( 'admin_post_coin_price_bulk_save', array( $this, 'handle_bulk_save' ) );
		add_action( 'admin_post_coin_price_record_delete', array( $this, 'handle_price_delete' ) );
		add_action( 'admin_post_coin_price_settings_save', array( $this, 'handle_settings_save' ) );
		add_action( 'wp_ajax_coin_type_reorder', array( $this, 'handle_type_reorder' ) );
	}

	/**
	 * @return void
	 */
	public function register_menu() {
		add_menu_page(
			__( 'قیمت سکه', 'coin-price' ),
			__( 'قیمت سکه', 'coin-price' ),
			'manage_options',
			self::PAGE_TYPES,
			array( $this, 'render_types_page' ),
			'dashicons-chart-line',
			58
		);

		// Remove WordPress auto-created submenu so we can control exact order.
		remove_submenu_page( self::PAGE_TYPES, self::PAGE_TYPES );

		add_submenu_page(
			self::PAGE_TYPES,
			__( 'افزودن قیمت', 'coin-price' ),
			__( 'افزودن قیمت', 'coin-price' ),
			'manage_options',
			self::PAGE_PRICES,
			array( $this, 'render_prices_page' ),
			10
		);

		add_submenu_page(
			self::PAGE_TYPES,
			__( 'سکه‌ها', 'coin-price' ),
			__( 'سکه‌ها', 'coin-price' ),
			'manage_options',
			self::PAGE_TYPES,
			array( $this, 'render_types_page' ),
			20
		);

		add_submenu_page(
			self::PAGE_TYPES,
			__( 'تنظیمات', 'coin-price' ),
			__( 'تنظیمات', 'coin-price' ),
			'manage_options',
			self::PAGE_SETTINGS,
			array( $this, 'render_settings_page' ),
			30
		);
	}

	/**
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$is_types     = 'toplevel_page_' . self::PAGE_TYPES === $hook || self::PAGE_TYPES === $current_page;
		$is_prices    = 'coin-price_page_' . self::PAGE_PRICES === $hook || self::PAGE_PRICES === $current_page;
		$is_settings  = 'coin-price_page_' . self::PAGE_SETTINGS === $hook || self::PAGE_SETTINGS === $current_page;

		if ( ! $is_types && ! $is_prices && ! $is_settings ) {
			return;
		}

		wp_enqueue_style(
			'coin-price-admin',
			COIN_PRICE_URL . 'assets/css/admin.css',
			array(),
			COIN_PRICE_VERSION
		);

		if ( $is_types ) {
			wp_enqueue_media();
			wp_enqueue_script( 'jquery-ui-sortable' );
			wp_enqueue_script(
				'coin-price-admin-types',
				COIN_PRICE_URL . 'assets/js/admin-types.js',
				array( 'jquery', 'jquery-ui-sortable' ),
				COIN_PRICE_VERSION,
				true
			);

			wp_localize_script(
				'coin-price-admin-types',
				'coinPriceAdmin',
				array(
					'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
					'nonce'        => wp_create_nonce( 'coin_type_reorder' ),
					'selectImage'  => __( 'انتخاب تصویر سکه', 'coin-price' ),
					'changeImage'  => __( 'تغییر تصویر', 'coin-price' ),
					'removeImage'  => __( 'حذف تصویر', 'coin-price' ),
				)
			);
		} elseif ( $is_prices ) {
			$prices_script = COIN_PRICE_PATH . 'assets/js/admin-prices.js';
			wp_enqueue_script(
				'coin-price-admin-prices',
				COIN_PRICE_URL . 'assets/js/admin-prices.js',
				array(),
				file_exists( $prices_script ) ? (string) filemtime( $prices_script ) : COIN_PRICE_VERSION,
				true
			);
		}
	}

	/**
	 * @return void
	 */
	public function render_types_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'coin-price' ) );
		}

		$types    = Coin_Price_Types::instance();
		$items    = $types->get_all();
		$edit_id  = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$editing  = $edit_id ? $types->get_by_id( $edit_id ) : null;
		$message  = isset( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		include COIN_PRICE_PATH . 'templates/admin-types.php';
	}

	/**
	 * @return void
	 */
	public function render_prices_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'coin-price' ) );
		}

		$types     = Coin_Price_Types::instance()->get_all();
		$prices    = Coin_Price_Prices::instance();
		$filter    = isset( $_GET['coin_id'] ) ? sanitize_key( wp_unslash( $_GET['coin_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit_id   = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$editing   = $edit_id ? $prices->get_by_id( $edit_id ) : null;
		$message   = isset( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$saved_count = isset( $_GET['count'] ) ? absint( $_GET['count'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page      = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$per_page  = 30;
		$offset    = ( $page - 1 ) * $per_page;
		$history   = $prices->get_history_matrix( $filter, $per_page, $offset );
		$total     = $prices->count_history_matrix( $filter );
		$max_pages = (int) ceil( $total / $per_page );

		$latest_prices = $prices->get_latest_for_all_coins();

		include COIN_PRICE_PATH . 'templates/admin-prices.php';
	}

	/**
	 * @return void
	 */
	public function handle_type_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'coin-price' ) );
		}

		check_admin_referer( 'coin_type_save', 'coin_type_nonce' );

		$types = Coin_Price_Types::instance();
		$row   = $types->sanitize( $_POST );

		if ( is_wp_error( $row ) ) {
			$this->redirect_types(
				'error',
				array( 'error' => rawurlencode( $row->get_error_message() ) )
			);
		}

		$types->save( $row );
		$this->redirect_types( 'saved' );
	}

	/**
	 * @return void
	 */
	public function handle_type_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'coin-price' ) );
		}

		$id = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		check_admin_referer( 'coin_type_delete_' . $id );

		if ( $id ) {
			Coin_Price_Types::instance()->delete( $id );
		}

		$this->redirect_types( 'deleted' );
	}

	/**
	 * @return void
	 */
	public function handle_bulk_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'coin-price' ) );
		}

		check_admin_referer( 'coin_price_bulk_save', 'coin_price_bulk_nonce' );

		$prices   = Coin_Price_Prices::instance();
		$entries  = $prices->sanitize_bulk( $_POST['prices'] ?? array() );

		if ( is_wp_error( $entries ) ) {
			$this->redirect_prices(
				'error',
				array( 'error' => rawurlencode( $entries->get_error_message() ) )
			);
		}

		$result = $prices->save_bulk( $entries );

		if ( is_wp_error( $result ) ) {
			$this->redirect_prices(
				'error',
				array( 'error' => rawurlencode( $result->get_error_message() ) )
			);
		}

		$this->redirect_prices(
			'bulk_saved',
			array( 'count' => (int) $result )
		);
	}

	/**
	 * @return void
	 */
	public function handle_price_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'coin-price' ) );
		}

		check_admin_referer( 'coin_price_record_save', 'coin_price_record_nonce' );

		$prices = Coin_Price_Prices::instance();
		$row    = $prices->sanitize( $_POST );

		if ( is_wp_error( $row ) ) {
			$this->redirect_prices(
				'error',
				array(
					'error'   => rawurlencode( $row->get_error_message() ),
					'coin_id' => isset( $_POST['coin_id'] ) ? sanitize_key( wp_unslash( $_POST['coin_id'] ) ) : '',
				)
			);
		}

		$prices->save( $row );
		$this->redirect_prices(
			'saved',
			array( 'coin_id' => $row['coin_id'] )
		);
	}

	/**
	 * @return void
	 */
	public function handle_price_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'coin-price' ) );
		}

		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		check_admin_referer( 'coin_price_record_delete_' . $id );

		$filter = isset( $_GET['coin_id'] ) ? sanitize_key( wp_unslash( $_GET['coin_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $id ) {
			Coin_Price_Prices::instance()->delete( $id );
		}

		$this->redirect_prices( 'deleted', array( 'coin_id' => $filter ) );
	}

	/**
	 * @return void
	 */
	public function handle_type_reorder() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
		}

		check_ajax_referer( 'coin_type_reorder', 'nonce' );

		$ids = isset( $_POST['order'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['order'] ) ) : array();
		Coin_Price_Types::instance()->reorder( $ids );

		wp_send_json_success();
	}

	/**
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'coin-price' ) );
		}

		$message = isset( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		include COIN_PRICE_PATH . 'templates/admin-settings.php';
	}

	/**
	 * @return void
	 */
	public function handle_settings_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'coin-price' ) );
		}

		check_admin_referer( 'coin_price_settings_save', 'coin_price_settings_nonce' );

		$currency = isset( $_POST['currency'] ) ? sanitize_text_field( wp_unslash( $_POST['currency'] ) ) : '';
		if ( '' !== $currency ) {
			update_option( 'coin_price_currency', $currency );
		}

		$this->redirect_settings( 'saved' );
	}

	/**
	 * @param string               $message Message key.
	 * @param array<string, mixed> $extra Extra query args.
	 * @return void
	 */
	private function redirect_types( $message, $extra = array() ) {
		wp_safe_redirect(
			add_query_arg(
				array_merge(
					array(
						'page'    => self::PAGE_TYPES,
						'message' => $message,
					),
					$extra
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * @param string               $message Message key.
	 * @param array<string, mixed> $extra Extra query args.
	 * @return void
	 */
	private function redirect_settings( $message, $extra = array() ) {
		wp_safe_redirect(
			add_query_arg(
				array_merge(
					array(
						'page'    => self::PAGE_SETTINGS,
						'message' => $message,
					),
					$extra
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * @param string               $message Message key.
	 * @param array<string, mixed> $extra Extra query args.
	 * @return void
	 */
	private function redirect_prices( $message, $extra = array() ) {
		wp_safe_redirect(
			add_query_arg(
				array_merge(
					array(
						'page'    => self::PAGE_PRICES,
						'message' => $message,
					),
					$extra
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
