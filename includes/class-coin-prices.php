<?php
/**
 * Price records linked to coin types.
 *
 * @package CoinPrice
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Coin_Price_Prices
 */
class Coin_Price_Prices {

	const DB_VERSION = '2.0';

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
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * @return string
	 */
	public function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'coin_prices';
	}

	/**
	 * @return string
	 */
	public function legacy_table_name() {
		global $wpdb;
		return $wpdb->prefix . 'coin_price_history';
	}

	/**
	 * @return void
	 */
	public function maybe_create_table() {
		global $wpdb;

		$table   = $this->table_name();
		$charset = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			coin_id varchar(36) NOT NULL,
			buy_price decimal(20,2) NOT NULL,
			sell_price decimal(20,2) NOT NULL,
			change_amount decimal(20,2) NOT NULL DEFAULT 0,
			change_percent decimal(10,4) NOT NULL DEFAULT 0,
			recorded_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY coin_id (coin_id),
			KEY recorded_at (recorded_at)
		) {$charset};";

		dbDelta( $sql );
	}

	/**
	 * Copy rows from legacy history table if present.
	 *
	 * @return void
	 */
	public function migrate_legacy_history() {
		global $wpdb;

		$legacy = $this->legacy_table_name();
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $legacy ) );

		if ( $legacy === $exists && $this->count_all() === 0 ) {
			$wpdb->query(
				'INSERT INTO ' . $this->table_name() . ' (coin_id, buy_price, sell_price, change_amount, change_percent, recorded_at)
				SELECT coin_id, buy_price, sell_price, change_amount, change_percent, recorded_at FROM ' . $legacy
			);
		}
	}

	/**
	 * @return int
	 */
	public function count_all() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $this->table_name() );
	}

	/**
	 * @param array<string, mixed> $input Raw input.
	 * @return array<string, mixed>|WP_Error
	 */
	public function sanitize( $input ) {
		$coin_id = isset( $input['coin_id'] ) ? sanitize_key( $input['coin_id'] ) : '';
		if ( '' === $coin_id || ! Coin_Price_Types::instance()->get_by_id( $coin_id ) ) {
			return new WP_Error( 'coin_price_coin', __( 'لطفاً یک نوع سکه انتخاب کنید.', 'coin-price' ) );
		}

		$buy  = $this->sanitize_amount( $input['buy_price'] ?? '' );
		$sell = $this->sanitize_amount( $input['sell_price'] ?? '' );
		if ( null === $buy || null === $sell ) {
			return new WP_Error( 'coin_price_amount', __( 'قیمت خرید و فروش باید عدد معتبر باشد.', 'coin-price' ) );
		}

		$recorded_at = $this->resolve_recorded_at( $input );

		if ( is_wp_error( $recorded_at ) ) {
			return $recorded_at;
		}

		$row = array(
			'id'          => ! empty( $input['id'] ) ? absint( $input['id'] ) : 0,
			'coin_id'     => $coin_id,
			'buy_price'   => $buy,
			'sell_price'  => $sell,
			'recorded_at' => $recorded_at,
		);

		$previous = $this->get_previous_for_coin( $coin_id, $recorded_at, $row['id'] );
		if ( $previous ) {
			$change         = $sell - (float) $previous['sell_price'];
			$base           = (float) $previous['sell_price'];
			$change_percent = 0.0 !== $base ? ( $change / $base ) * 100 : 0.0;
		} else {
			$change         = 0.0;
			$change_percent = 0.0;
		}

		$row['change_amount']  = $change;
		$row['change_percent'] = $change_percent;

		return $row;
	}

	/**
	 * @param array<string, mixed> $row Sanitized row.
	 * @return int|false
	 */
	public function save( $row ) {
		global $wpdb;

		$data = array(
			'coin_id'        => $row['coin_id'],
			'buy_price'      => $row['buy_price'],
			'sell_price'     => $row['sell_price'],
			'change_amount'  => $row['change_amount'],
			'change_percent' => $row['change_percent'],
			'recorded_at'    => $row['recorded_at'],
		);

		if ( ! empty( $row['id'] ) ) {
			$result = $wpdb->update(
				$this->table_name(),
				$data,
				array( 'id' => (int) $row['id'] ),
				array( '%s', '%f', '%f', '%f', '%f', '%s' ),
				array( '%d' )
			);
			$this->recalculate_changes_for_coin( $row['coin_id'] );
			return (int) $row['id'];
		}

		$wpdb->insert(
			$this->table_name(),
			$data,
			array( '%s', '%f', '%f', '%f', '%f', '%s' )
		);

		$this->recalculate_changes_for_coin( $row['coin_id'] );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Save multiple price rows at once with the same timestamp.
	 *
	 * @param array<int, array<string, mixed>> $entries Sanitized rows without id.
	 * @param string|null                      $recorded_at GMT mysql datetime.
	 * @return int|WP_Error Number saved or error.
	 */
	public function save_bulk( $entries, $recorded_at = null ) {
		if ( empty( $entries ) ) {
			return new WP_Error( 'coin_price_bulk_empty', __( 'حداقل یک قیمت وارد کنید.', 'coin-price' ) );
		}

		$recorded_at = $recorded_at ?: gmdate( 'Y-m-d H:i:s' );
		$saved       = 0;

		foreach ( $entries as $entry ) {
			$entry['id']          = 0;
			$entry['recorded_at'] = $recorded_at;

			$previous = $this->get_previous_for_coin( $entry['coin_id'], $recorded_at, 0 );
			if ( $previous ) {
				$sell                           = (float) $entry['sell_price'];
				$base                           = (float) $previous['sell_price'];
				$entry['change_amount']         = $sell - $base;
				$entry['change_percent']        = 0.0 !== $base ? ( $entry['change_amount'] / $base ) * 100 : 0.0;
			} else {
				$entry['change_amount']  = 0.0;
				$entry['change_percent'] = 0.0;
			}

			$this->save( $entry );
			++$saved;
		}

		return $saved;
	}

	/**
	 * Sanitize one bulk form row.
	 *
	 * @param string               $coin_id Coin id.
	 * @param array<string, mixed> $data Buy/sell values.
	 * @return array<string, mixed>|null Null when row is empty.
	 */
	public function sanitize_bulk_row( $coin_id, $data ) {
		$coin_id = sanitize_key( $coin_id );
		if ( '' === $coin_id || ! Coin_Price_Types::instance()->get_by_id( $coin_id ) ) {
			return null;
		}

		$buy_raw  = $data['buy'] ?? $data['buy_price'] ?? '';
		$sell_raw = $data['sell'] ?? $data['sell_price'] ?? '';

		if ( '' === (string) $buy_raw && '' === (string) $sell_raw ) {
			return null;
		}

		$buy  = $this->sanitize_amount( $buy_raw );
		$sell = $this->sanitize_amount( $sell_raw );

		if ( null === $buy || null === $sell ) {
			return null;
		}

		return array(
			'id'          => 0,
			'coin_id'     => $coin_id,
			'buy_price'   => $buy,
			'sell_price'  => $sell,
			'recorded_at' => gmdate( 'Y-m-d H:i:s' ),
		);
	}

	/**
	 * @param array<string, mixed> $raw_prices prices[coin_id][buy|sell] from POST.
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	public function sanitize_bulk( $raw_prices ) {
		if ( ! is_array( $raw_prices ) ) {
			return new WP_Error( 'coin_price_bulk_empty', __( 'حداقل یک قیمت وارد کنید.', 'coin-price' ) );
		}

		$entries = array();

		foreach ( $raw_prices as $coin_id => $data ) {
			if ( ! is_array( $data ) ) {
				continue;
			}

			$row = $this->sanitize_bulk_row( (string) $coin_id, $data );
			if ( $row ) {
				$entries[] = $row;
			}
		}

		if ( empty( $entries ) ) {
			return new WP_Error( 'coin_price_bulk_empty', __( 'حداقل یک قیمت معتبر وارد کنید.', 'coin-price' ) );
		}

		return $entries;
	}

	/**
	 * @param int $id Price id.
	 * @return bool
	 */
	public function delete( $id ) {
		global $wpdb;

		$row = $this->get_by_id( $id );
		if ( ! $row ) {
			return false;
		}

		$deleted = (bool) $wpdb->delete(
			$this->table_name(),
			array( 'id' => (int) $id ),
			array( '%d' )
		);

		if ( $deleted ) {
			$this->recalculate_changes_for_coin( $row['coin_id'] );
		}

		return $deleted;
	}

	/**
	 * @param string $coin_id Coin id.
	 * @return void
	 */
	public function delete_for_coin( $coin_id ) {
		global $wpdb;

		$wpdb->delete(
			$this->table_name(),
			array( 'coin_id' => sanitize_key( $coin_id ) ),
			array( '%s' )
		);
	}

	/**
	 * @param int $id Price id.
	 * @return array<string, mixed>|null
	 */
	public function get_by_id( $id ) {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . $this->table_name() . ' WHERE id = %d',
				(int) $id
			),
			ARRAY_A
		);

		return $row ? $this->normalize_row( $row ) : null;
	}

	/**
	 * @param string $coin_id Optional filter.
	 * @param int    $limit Limit.
	 * @param int    $offset Offset.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_list( $coin_id = '', $limit = 50, $offset = 0 ) {
		global $wpdb;

		$sql    = 'SELECT p.*, t.name AS coin_name FROM ' . $this->table_name() . ' p
			LEFT JOIN ' . Coin_Price_Types::instance()->table_name() . ' t ON t.id = p.coin_id';
		$params = array();

		if ( $coin_id ) {
			$sql     .= ' WHERE p.coin_id = %s';
			$params[] = sanitize_key( $coin_id );
		}

		$sql     .= ' ORDER BY p.recorded_at DESC, p.id DESC LIMIT %d OFFSET %d';
		$params[] = (int) $limit;
		$params[] = (int) $offset;

		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );

		return is_array( $rows ) ? array_map( array( $this, 'normalize_row' ), $rows ) : array();
	}

	/**
	 * @param string $coin_id Optional filter.
	 * @return int
	 */
	public function count_list( $coin_id = '' ) {
		global $wpdb;

		if ( $coin_id ) {
			return (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM ' . $this->table_name() . ' WHERE coin_id = %s',
					sanitize_key( $coin_id )
				)
			);
		}

		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $this->table_name() );
	}

	/**
	 * Get history grouped by recorded date/time for a coin-column table.
	 *
	 * @param string $coin_id Optional filter.
	 * @param int    $limit Limit.
	 * @param int    $offset Offset.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_history_matrix( $coin_id = '', $limit = 30, $offset = 0 ) {
		global $wpdb;

		$params = array();
		$where  = '';

		if ( $coin_id ) {
			$where    = ' WHERE coin_id = %s';
			$params[] = sanitize_key( $coin_id );
		}

		$params[] = (int) $limit;
		$params[] = (int) $offset;

		$recorded_times = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT DISTINCT recorded_at FROM ' . $this->table_name() . $where . ' ORDER BY recorded_at DESC LIMIT %d OFFSET %d',
				$params
			)
		);

		if ( empty( $recorded_times ) || ! is_array( $recorded_times ) ) {
			return array();
		}

		$time_placeholders = implode( ', ', array_fill( 0, count( $recorded_times ), '%s' ) );
		$row_params        = $recorded_times;
		$row_where         = ' WHERE p.recorded_at IN (' . $time_placeholders . ')';

		if ( $coin_id ) {
			$row_where    .= ' AND p.coin_id = %s';
			$row_params[] = sanitize_key( $coin_id );
		}

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT p.*, t.name AS coin_name FROM ' . $this->table_name() . ' p
				LEFT JOIN ' . Coin_Price_Types::instance()->table_name() . ' t ON t.id = p.coin_id' .
				$row_where .
				' ORDER BY p.recorded_at DESC, p.coin_id ASC, p.id DESC',
				$row_params
			),
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$matrix = array();
		foreach ( $recorded_times as $recorded_at ) {
			$timestamp = strtotime( $recorded_at . ' UTC' );
			$matrix[ $recorded_at ] = array(
				'recorded_at' => $recorded_at,
				'timestamp'   => $timestamp,
				'prices'      => array(),
			);
		}

		foreach ( $rows as $row ) {
			$price = $this->normalize_row( $row );
			if ( isset( $matrix[ $price['recorded_at'] ]['prices'][ $price['coin_id'] ] ) ) {
				continue;
			}

			$matrix[ $price['recorded_at'] ]['prices'][ $price['coin_id'] ] = $price;
		}

		return array_values( $matrix );
	}

	/**
	 * Count distinct date/time rows for the history matrix.
	 *
	 * @param string $coin_id Optional filter.
	 * @return int
	 */
	public function count_history_matrix( $coin_id = '' ) {
		global $wpdb;

		if ( $coin_id ) {
			return (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(DISTINCT recorded_at) FROM ' . $this->table_name() . ' WHERE coin_id = %s',
					sanitize_key( $coin_id )
				)
			);
		}

		return (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT recorded_at) FROM ' . $this->table_name() );
	}

	/**
	 * @param string $coin_id Coin id.
	 * @return array<string, mixed>|null
	 */
	public function get_latest_for_coin( $coin_id ) {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . $this->table_name() . '
				WHERE coin_id = %s
				ORDER BY recorded_at DESC, id DESC
				LIMIT 1',
				sanitize_key( $coin_id )
			),
			ARRAY_A
		);

		return $row ? $this->normalize_row( $row ) : null;
	}

	/**
	 * @param string $coin_id Coin id.
	 * @param string $period Period slug.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_series( $coin_id, $period = 'month' ) {
		global $wpdb;

		$since = $this->get_period_start( $period );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . $this->table_name() . '
				WHERE coin_id = %s AND recorded_at >= %s
				ORDER BY recorded_at ASC, id ASC',
				sanitize_key( $coin_id ),
				gmdate( 'Y-m-d H:i:s', $since )
			),
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$points = array_map( array( $this, 'normalize_row' ), $rows );

		if ( 'year' === $period ) {
			$points = $this->downsample_daily( $points );
		}

		return $points;
	}

	/**
	 * @param string $period Period slug.
	 * @return int
	 */
	public function get_period_start( $period ) {
		$now = time();

		switch ( $this->sanitize_period( $period ) ) {
			case 'day':
				return $now - DAY_IN_SECONDS;
			case 'week':
				return $now - 7 * DAY_IN_SECONDS;
			case 'year':
				return $now - 365 * DAY_IN_SECONDS;
			default:
				return $now - 30 * DAY_IN_SECONDS;
		}
	}

	/**
	 * @return array<string, string>
	 */
	public function get_period_labels() {
		return array(
			'day'   => __( '۲۴ ساعت', 'coin-price' ),
			'week'  => __( 'هفته', 'coin-price' ),
			'month' => __( 'ماه', 'coin-price' ),
			'year'  => __( 'سال', 'coin-price' ),
		);
	}

	/**
	 * @param mixed $period Period value.
	 * @return string
	 */
	public function sanitize_period( $period ) {
		$period = sanitize_key( $period );
		return in_array( $period, array( 'day', 'week', 'month', 'year' ), true ) ? $period : 'month';
	}

	/**
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			'coin-price/v1',
			'/history/(?P<coin_id>[a-zA-Z0-9-]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'rest_get_history' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'period' => array(
						'default'           => 'month',
						'sanitize_callback' => array( $this, 'sanitize_period' ),
					),
				),
			)
		);
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_get_history( WP_REST_Request $request ) {
		$coin_id = sanitize_key( $request->get_param( 'coin_id' ) );
		$coin    = Coin_Price_Types::instance()->get_by_id( $coin_id );

		if ( ! $coin || empty( $coin['enabled'] ) ) {
			return new WP_Error( 'coin_price_not_found', __( 'سکه یافت نشد.', 'coin-price' ), array( 'status' => 404 ) );
		}

		$period = $this->sanitize_period( $request->get_param( 'period' ) );
		$points = $this->get_series( $coin_id, $period );

		$payload = array();
		foreach ( $points as $point ) {
			$payload[] = array(
				'timestamp'      => $point['timestamp'],
				'recorded_at'    => $point['recorded_at'],
				'buy_price'      => $point['buy_price'],
				'sell_price'     => $point['sell_price'],
				'change'         => $point['change_amount'],
				'change_percent' => $point['change_percent'],
			);
		}

		return rest_ensure_response(
			array(
				'coin_id'   => $coin_id,
				'coin_name' => $coin['name'],
				'period'    => $period,
				'points'    => $payload,
			)
		);
	}

	/**
	 * @param string $coin_id Coin id.
	 * @param string $before Recorded at (GMT mysql).
	 * @param int    $exclude_id Exclude price id.
	 * @return array<string, mixed>|null
	 */
	public function get_previous_for_coin( $coin_id, $before, $exclude_id = 0 ) {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . $this->table_name() . '
				WHERE coin_id = %s AND recorded_at < %s AND id != %d
				ORDER BY recorded_at DESC, id DESC
				LIMIT 1',
				sanitize_key( $coin_id ),
				$before,
				(int) $exclude_id
			),
			ARRAY_A
		);

		return $row ? $this->normalize_row( $row ) : null;
	}

	/**
	 * @param string $coin_id Coin id.
	 * @return void
	 */
	private function recalculate_changes_for_coin( $coin_id ) {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, sell_price FROM ' . $this->table_name() . '
				WHERE coin_id = %s
				ORDER BY recorded_at ASC, id ASC',
				sanitize_key( $coin_id )
			),
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return;
		}

		$previous_sell = null;
		foreach ( $rows as $row ) {
			$sell = (float) $row['sell_price'];
			if ( null === $previous_sell ) {
				$change         = 0.0;
				$change_percent = 0.0;
			} else {
				$change         = $sell - $previous_sell;
				$change_percent = 0.0 !== $previous_sell ? ( $change / $previous_sell ) * 100 : 0.0;
			}

			$wpdb->update(
				$this->table_name(),
				array(
					'change_amount'  => $change,
					'change_percent' => $change_percent,
				),
				array( 'id' => (int) $row['id'] ),
				array( '%f', '%f' ),
				array( '%d' )
			);

			$previous_sell = $sell;
		}
	}

	/**
	 * @param array<int, array<string, mixed>> $points Points.
	 * @return array<int, array<string, mixed>>
	 */
	private function downsample_daily( $points ) {
		$by_day = array();
		foreach ( $points as $point ) {
			$day            = gmdate( 'Y-m-d', (int) $point['timestamp'] );
			$by_day[ $day ] = $point;
		}
		return array_values( $by_day );
	}

	/**
	 * @param mixed $value Input value.
	 * @return float|null
	 */
	private function sanitize_amount( $value ) {
		if ( is_string( $value ) ) {
			$value = str_replace( array( ',', '،', ' ' ), '', $value );
		}
		if ( ! is_numeric( $value ) || (float) $value < 0 ) {
			return null;
		}
		return (float) $value;
	}

	/**
	 * @param array<string, mixed> $input Raw input.
	 * @return string|WP_Error GMT mysql datetime.
	 */
	private function resolve_recorded_at( $input ) {
		if ( ! empty( $input['id'] ) ) {
			$existing = $this->get_by_id( (int) $input['id'] );
			if ( $existing && empty( $input['recorded_date'] ) && empty( $input['recorded_time'] ) ) {
				return $existing['recorded_at'];
			}
		}

		$date = isset( $input['recorded_date'] ) ? (string) $input['recorded_date'] : '';
		$time = isset( $input['recorded_time'] ) ? (string) $input['recorded_time'] : '';

		if ( '' === $date && '' === $time ) {
			return gmdate( 'Y-m-d H:i:s' );
		}

		return $this->parse_recorded_at( $date, $time );
	}

	/**
	 * @param mixed $date Date string.
	 * @param mixed $time Time string.
	 * @return string|WP_Error GMT mysql datetime.
	 */
	private function parse_recorded_at( $date, $time ) {
		$date = sanitize_text_field( wp_unslash( (string) $date ) );
		$time = sanitize_text_field( wp_unslash( (string) $time ) );

		if ( '' === $date ) {
			$date = wp_date( 'Y-m-d' );
		}
		if ( '' === $time ) {
			$time = wp_date( 'H:i' );
		}

		$datetime = date_create_from_format( 'Y-m-d H:i', $date . ' ' . $time, wp_timezone() );
		if ( ! $datetime ) {
			return new WP_Error( 'coin_price_datetime', __( 'تاریخ یا ساعت نامعتبر است.', 'coin-price' ) );
		}

		return gmdate( 'Y-m-d H:i:s', $datetime->getTimestamp() );
	}

	/**
	 * @param array<string, mixed> $row Db row.
	 * @return array<string, mixed>
	 */
	private function normalize_row( $row ) {
		$timestamp = strtotime( $row['recorded_at'] . ' UTC' );

		return array(
			'id'             => (int) $row['id'],
			'coin_id'        => $row['coin_id'],
			'coin_name'      => $row['coin_name'] ?? '',
			'buy_price'      => (float) $row['buy_price'],
			'sell_price'     => (float) $row['sell_price'],
			'change_amount'  => (float) $row['change_amount'],
			'change_percent' => (float) $row['change_percent'],
			'change'         => (float) $row['change_amount'],
			'recorded_at'    => $row['recorded_at'],
			'timestamp'      => $timestamp,
			'recorded_date'  => wp_date( 'Y-m-d', $timestamp ),
			'recorded_time'  => wp_date( 'H:i', $timestamp ),
		);
	}
}
