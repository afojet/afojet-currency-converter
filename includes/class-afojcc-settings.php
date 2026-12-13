<?php
/**
 * Settings storage and helpers.
 *
 * Rates are "units of the currency per 1 unit of the store's base currency".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFOJCC_Settings {

	const OPTION = 'afojcc_settings';

	private static $cache = null;

	public static function defaults() {
		return array(
			'currencies'        => array(), // List of rows: code, manual_rate, decimals (+ extra keys from add-ons).
			'switcher_style'    => 'dropdown',
			'switcher_label'    => 'code_symbol',
			'floating'          => 0,
			'floating_position' => 'bottom-left',
			'show_on_product'   => 0,
			'checkout_mode'     => 'customer', // customer | base.
			'remember_days'     => 30,
		);
	}

	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$cache;
	}

	public static function get( $key, $fallback = null ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	public static function update( array $settings ) {
		update_option( self::OPTION, $settings );
		self::$cache = null;
		do_action( 'afojcc_settings_updated', $settings );
	}

	/** The store's real currency, read straight from the option (never filtered). */
	public static function base() {
		return strtoupper( (string) get_option( 'woocommerce_currency', 'USD' ) );
	}

	/** Extra currency rows keyed by code (base currency and duplicates removed). */
	public static function rows() {
		$rows = array();
		$base = self::base();
		foreach ( (array) self::get( 'currencies', array() ) as $row ) {
			if ( empty( $row['code'] ) || $row['code'] === $base || isset( $rows[ $row['code'] ] ) ) {
				continue;
			}
			$rows[ $row['code'] ] = wp_parse_args(
				$row,
				array(
					'manual_rate' => '',
					'decimals'    => '',
				)
			);
		}
		return $rows;
	}

	public static function row( $code ) {
		$rows = self::rows();
		return isset( $rows[ $code ] ) ? $rows[ $code ] : null;
	}

	/** Base currency first, then the extra currencies. */
	public static function codes() {
		return array_merge( array( self::base() ), array_keys( self::rows() ) );
	}

	public static function is_enabled( $code ) {
		return in_array( $code, self::codes(), true );
	}

	public static function currency_name( $code ) {
		$names = get_woocommerce_currencies();
		return isset( $names[ $code ] ) ? $names[ $code ] : $code;
	}

	public static function sanitize_code( $code ) {
		$code = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) $code ) );
		return ( 3 === strlen( $code ) && array_key_exists( $code, get_woocommerce_currencies() ) ) ? $code : '';
	}

	public static function pro_active() {
		return defined( 'AFOJCCPRO_VERSION' ) || defined( 'ACCPRO_VERSION' );
	}
}
