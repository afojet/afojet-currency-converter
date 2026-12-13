<?php
/**
 * Exchange rates entered by the store owner (one per currency).
 *
 * Rates are "units of the currency per 1 unit of the store's base currency".
 * Add-ons can supply other rates through the afojcc_raw_rate filter.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFOJCC_Rates {

	/** Rate before add-on adjustments (markup). 0 = unknown. */
	public static function raw_rate( $code ) {
		$base = AFOJCC_Settings::base();
		if ( $code === $base ) {
			return 1.0;
		}
		$row = AFOJCC_Settings::row( $code );
		if ( ! $row ) {
			return 0.0;
		}
		$manual = is_numeric( $row['manual_rate'] ) ? max( 0.0, (float) $row['manual_rate'] ) : 0.0;
		return max( 0.0, (float) apply_filters( 'afojcc_raw_rate', $manual, $code, $row ) );
	}

	/** Effective rate used for prices. */
	public static function rate( $code ) {
		$raw = self::raw_rate( $code );
		if ( $raw <= 0 || AFOJCC_Settings::base() === $code ) {
			return $raw;
		}
		return (float) apply_filters( 'afojcc_rate', $raw, $code, AFOJCC_Settings::row( $code ) );
	}

	/** Where a currency's rate comes from, for display (add-ons may say "ExchangeRate-API"). */
	public static function source( $code ) {
		return (string) apply_filters( 'afojcc_rate_source', __( 'Manual', 'afojet-currency-converter' ), $code, AFOJCC_Settings::row( $code ) );
	}
}
