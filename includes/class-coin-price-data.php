<?php
/**
 * Shared helpers and frontend data assembly.
 *
 * @package CoinPrice
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Coin_Price_Data
 */
class Coin_Price_Data {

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
	 * Enabled coin types with their latest price.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_visible_with_prices() {
		$cache_key = 'coin_price_visible';
		$cached    = get_transient( $cache_key );
		if ( false !== $cached ) {
			return $cached;
		}

		$items      = array();
		$prices     = Coin_Price_Prices::instance();
		$latest_map   = $prices->get_latest_for_all_coins();
		$previous_map = $prices->get_previous_for_all_coins( array_keys( $latest_map ), $latest_map );

		foreach ( Coin_Price_Types::instance()->get_enabled() as $type ) {
			$latest = $latest_map[ $type['id'] ] ?? null;
			if ( ! $latest ) {
				continue;
			}

			$previous            = $previous_map[ $type['id'] ] ?? null;
			$buy_change          = $previous ? (float) $latest['buy_price'] - (float) $previous['buy_price'] : 0.0;
			$sell_change         = $previous ? (float) $latest['sell_price'] - (float) $previous['sell_price'] : 0.0;
			$buy_change_percent  = $previous && 0.0 !== (float) $previous['buy_price'] ? ( $buy_change / (float) $previous['buy_price'] ) * 100 : 0.0;
			$sell_change_percent = $previous && 0.0 !== (float) $previous['sell_price'] ? ( $sell_change / (float) $previous['sell_price'] ) * 100 : 0.0;

			$items[] = array_merge(
				$type,
				array(
					'buy_price'           => $latest['buy_price'],
					'sell_price'          => $latest['sell_price'],
					'buy_change'          => $buy_change,
					'buy_change_percent'  => $buy_change_percent,
					'sell_change'         => $sell_change,
					'sell_change_percent' => $sell_change_percent,
					'change'              => $sell_change,
					'change_percent'      => $sell_change_percent,
					'updated_at'          => $latest['timestamp'],
					'recorded_at'         => $latest['recorded_at'],
				)
			);
		}

		set_transient( $cache_key, $items, HOUR_IN_SECONDS );
		return $items;
	}

	/**
	 * @param string $value Coin id or name.
	 * @return array<string, mixed>|null
	 */
	public function resolve_coin( $value ) {
		return Coin_Price_Types::instance()->resolve( $value );
	}

	/**
	 * @return string
	 */
	public static function get_currency() {
		return apply_filters( 'coin_price_currency', get_option( 'coin_price_currency', __( 'تومان', 'coin-price' ) ) );
	}

	/**
	 * @param float $amount Amount.
	 * @return string
	 */
	public static function format_price( $amount ) {
		$formatted = number_format( (float) $amount, 0, '.', ',' );
		return apply_filters( 'coin_price_format_price', $formatted, $amount );
	}

	/**
	 * @param array<string, mixed>|null $type Coin type.
	 * @return string
	 */
	public static function format_specs( $type ) {
		if ( ! $type ) {
			return '';
		}

		$parts = array();

		if ( ! empty( $type['coin_type'] ) ) {
			$parts[] = $type['coin_type'];
		}
		if ( null !== $type['weight'] && $type['weight'] > 0 ) {
			$parts[] = sprintf(
				/* translators: %s: weight in grams */
				__( '%s گرم', 'coin-price' ),
				number_format( (float) $type['weight'], 3, '.', '' )
			);
		}
		if ( ! empty( $type['mint_year'] ) ) {
			$parts[] = sprintf(
				/* translators: %s: mint year */
				__( 'سال %s', 'coin-price' ),
				$type['mint_year']
			);
		}

		return implode( ' · ', $parts );
	}
}
