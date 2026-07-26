<?php
/**
 * Coin type definitions (name, image, specs).
 *
 * @package CoinPrice
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Coin_Price_Types
 */
class Coin_Price_Types {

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
	 * @return string
	 */
	public function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'coin_types';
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
			id varchar(36) NOT NULL,
			name varchar(255) NOT NULL,
			image_id bigint(20) unsigned NOT NULL DEFAULT 0,
			weight decimal(10,3) DEFAULT NULL,
			mint_year varchar(20) NOT NULL DEFAULT '',
			coin_type varchar(100) NOT NULL DEFAULT '',
			enabled tinyint(1) NOT NULL DEFAULT 1,
			sort_order int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY sort_order (sort_order),
			KEY enabled (enabled)
		) {$charset};";

		dbDelta( $sql );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function get_all() {
		global $wpdb;

		$rows = $wpdb->get_results(
			'SELECT * FROM ' . $this->table_name() . ' ORDER BY sort_order ASC, name ASC',
			ARRAY_A
		);

		return is_array( $rows ) ? array_map( array( $this, 'normalize_row' ), $rows ) : array();
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function get_enabled() {
		global $wpdb;

		$rows = $wpdb->get_results(
			'SELECT * FROM ' . $this->table_name() . ' WHERE enabled = 1 ORDER BY sort_order ASC, name ASC',
			ARRAY_A
		);

		return is_array( $rows ) ? array_map( array( $this, 'normalize_row' ), $rows ) : array();
	}

	/**
	 * @param string $id Coin type id.
	 * @return array<string, mixed>|null
	 */
	public function get_by_id( $id ) {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . $this->table_name() . ' WHERE id = %s',
				sanitize_key( $id )
			),
			ARRAY_A
		);

		return $row ? $this->normalize_row( $row ) : null;
	}

	/**
	 * @param string $value Id or name.
	 * @return array<string, mixed>|null
	 */
	public function resolve( $value ) {
		$value = sanitize_text_field( $value );
		if ( '' === $value ) {
			return null;
		}

		$by_id = $this->get_by_id( $value );
		if ( $by_id ) {
			return $by_id;
		}

		$value_lower = mb_strtolower( $value );
		foreach ( $this->get_enabled() as $row ) {
			if ( mb_strtolower( $row['name'] ) === $value_lower ) {
				return $row;
			}
		}

		return null;
	}

	/**
	 * @param array<string, mixed> $input Raw input.
	 * @return array<string, mixed>|WP_Error
	 */
	public function sanitize( $input ) {
		$name = isset( $input['name'] ) ? sanitize_text_field( wp_unslash( $input['name'] ) ) : '';
		if ( '' === $name ) {
			return new WP_Error( 'coin_type_name', __( 'نام سکه الزامی است.', 'coin-price' ) );
		}

		$weight = null;
		if ( isset( $input['weight'] ) && '' !== (string) $input['weight'] ) {
			$weight_raw = str_replace( array( ',', '،', ' ' ), '', (string) wp_unslash( $input['weight'] ) );
			if ( ! is_numeric( $weight_raw ) || (float) $weight_raw < 0 ) {
				return new WP_Error( 'coin_type_weight', __( 'وزن باید یک عدد معتبر باشد.', 'coin-price' ) );
			}
			$weight = (float) $weight_raw;
		}

		$now = time();

		return array(
			'id'         => ! empty( $input['id'] ) ? sanitize_key( $input['id'] ) : wp_generate_uuid4(),
			'name'       => $name,
			'image_id'   => isset( $input['image_id'] ) ? absint( $input['image_id'] ) : 0,
			'weight'     => $weight,
			'mint_year'  => isset( $input['mint_year'] ) ? sanitize_text_field( wp_unslash( $input['mint_year'] ) ) : '',
			'coin_type'  => isset( $input['coin_type'] ) ? sanitize_text_field( wp_unslash( $input['coin_type'] ) ) : '',
			'enabled'    => ! empty( $input['enabled'] ),
			'sort_order' => isset( $input['sort_order'] ) ? (int) $input['sort_order'] : 0,
			'created_at' => ! empty( $input['created_at'] ) ? $input['created_at'] : gmdate( 'Y-m-d H:i:s', $now ),
			'updated_at' => gmdate( 'Y-m-d H:i:s', $now ),
		);
	}

	/**
	 * @param array<string, mixed> $row Sanitized row.
	 * @return bool|WP_Error
	 */
	public function save( $row ) {
		global $wpdb;

		$existing = $this->get_by_id( $row['id'] );
		if ( $existing ) {
			$row['created_at'] = $existing['created_at'];
		}

		$data = array(
			'id'         => $row['id'],
			'name'       => $row['name'],
			'image_id'   => (int) $row['image_id'],
			'mint_year'  => $row['mint_year'],
			'coin_type'  => $row['coin_type'],
			'enabled'    => $row['enabled'] ? 1 : 0,
			'sort_order' => (int) $row['sort_order'],
			'created_at' => $row['created_at'],
			'updated_at' => $row['updated_at'],
		);
		$format = array( '%s', '%s', '%d', '%s', '%s', '%d', '%d', '%s', '%s' );

		if ( null === $row['weight'] ) {
			$data['weight'] = null;
			$format[]       = '%s';
		} else {
			$data['weight'] = (float) $row['weight'];
			$format[]       = '%f';
		}

		$result = $wpdb->replace( $this->table_name(), $data, $format );

		if ( false !== $result ) {
			Coin_Price_Prices::instance()->clear_price_cache();
		}

		return false !== $result;
	}

	/**
	 * @param string $id Coin type id.
	 * @return bool
	 */
	public function delete( $id ) {
		global $wpdb;

		Coin_Price_Prices::instance()->delete_for_coin( $id );

		$deleted = (bool) $wpdb->delete(
			$this->table_name(),
			array( 'id' => sanitize_key( $id ) ),
			array( '%s' )
		);

		if ( $deleted ) {
			Coin_Price_Prices::instance()->clear_price_cache();
		}

		return $deleted;
	}

	/**
	 * @param array<int, string> $ordered_ids Ordered ids.
	 * @return void
	 */
	public function reorder( $ordered_ids ) {
		global $wpdb;

		$sort = 0;
		foreach ( $ordered_ids as $id ) {
			$wpdb->update(
				$this->table_name(),
				array( 'sort_order' => $sort++ ),
				array( 'id' => sanitize_key( $id ) ),
				array( '%d' ),
				array( '%s' )
			);
		}

		Coin_Price_Prices::instance()->clear_price_cache();
	}

	/**
	 * @param array<string, mixed> $row Db row.
	 * @return array<string, mixed>
	 */
	private function normalize_row( $row ) {
		return array(
			'id'         => $row['id'],
			'name'       => $row['name'],
			'image_id'   => (int) $row['image_id'],
			'image_url'  => (int) $row['image_id'] ? wp_get_attachment_image_url( (int) $row['image_id'], 'thumbnail' ) : '',
			'weight'     => null !== $row['weight'] ? (float) $row['weight'] : null,
			'mint_year'  => $row['mint_year'],
			'coin_type'  => $row['coin_type'],
			'enabled'    => (bool) $row['enabled'],
			'sort_order' => (int) $row['sort_order'],
			'created_at' => $row['created_at'],
			'updated_at' => $row['updated_at'],
		);
	}
}
