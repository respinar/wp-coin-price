<?php
/**
 * Database upgrades and legacy migration.
 *
 * @package CoinPrice
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Coin_Price_Install
 */
class Coin_Price_Install {

	const DB_VERSION        = '2.1';
	const DB_VERSION_OPTION = 'coin_price_db_version';

	/**
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( self::DB_VERSION === get_option( self::DB_VERSION_OPTION ) ) {
			return;
		}

		Coin_Price_Types::instance()->maybe_create_table();
		Coin_Price_Prices::instance()->maybe_create_table();
		Coin_Price_Prices::instance()->migrate_legacy_history();
		self::migrate_legacy_options();

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * @return void
	 */
	public static function activate() {
		self::maybe_upgrade();

		if ( false === get_option( 'coin_price_currency' ) ) {
			add_option( 'coin_price_currency', __( 'تومان', 'coin-price' ) );
		}
	}

	/**
	 * Move old option-based coins into the new tables.
	 *
	 * @return void
	 */
	private static function migrate_legacy_options() {
		$items = get_option( 'coin_price_items', array() );
		if ( ! is_array( $items ) || empty( $items ) ) {
			return;
		}

		$types  = Coin_Price_Types::instance();
		$prices = Coin_Price_Prices::instance();

		foreach ( $items as $index => $item ) {
			if ( empty( $item['id'] ) || empty( $item['name'] ) ) {
				continue;
			}

			if ( $types->get_by_id( $item['id'] ) ) {
				continue;
			}

			$row = $types->sanitize(
				array(
					'id'         => $item['id'],
					'name'       => $item['name'],
					'enabled'    => ! empty( $item['enabled'] ),
					'sort_order' => isset( $item['sort'] ) ? (int) $item['sort'] : $index,
					'created_at' => ! empty( $item['updated_at'] ) ? gmdate( 'Y-m-d H:i:s', (int) $item['updated_at'] ) : gmdate( 'Y-m-d H:i:s' ),
				)
			);

			if ( is_wp_error( $row ) ) {
				continue;
			}

			$types->save( $row );

			if ( isset( $item['buy_price'], $item['sell_price'] ) && $prices->count_list( $item['id'] ) === 0 ) {
				$price = $prices->sanitize(
					array(
						'coin_id'       => $item['id'],
						'buy_price'     => $item['buy_price'],
						'sell_price'    => $item['sell_price'],
						'recorded_date' => ! empty( $item['updated_at'] ) ? wp_date( 'Y-m-d', (int) $item['updated_at'] ) : wp_date( 'Y-m-d' ),
						'recorded_time' => ! empty( $item['updated_at'] ) ? wp_date( 'H:i', (int) $item['updated_at'] ) : wp_date( 'H:i' ),
					)
				);

				if ( ! is_wp_error( $price ) ) {
					$prices->save( $price );
				}
			}
		}
	}
}
