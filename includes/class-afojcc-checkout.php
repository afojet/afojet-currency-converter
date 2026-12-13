<?php
/**
 * Checkout currency.
 *
 * "customer": the shopper pays in the currency they picked.
 * "base":     prices are shown converted while browsing, but checkout switches to the base
 *             currency, so every payment method the store already uses keeps working.
 * Add-ons can pick a different checkout currency through the afojcc_checkout_target filter.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFOJCC_Checkout {

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_switch' ), 5 );
	}

	public static function maybe_switch() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) {
			return;
		}
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}
		$current = AFOJCC_Context::current();
		$target  = 'base' === AFOJCC_Settings::get( 'checkout_mode' ) ? AFOJCC_Settings::base() : '';
		$target  = (string) apply_filters( 'afojcc_checkout_target', $target, $current );
		if ( '' === $target || $target === $current || ! AFOJCC_Context::is_valid( $target ) ) {
			return;
		}

		AFOJCC_Context::set( $target );
		if ( WC()->session ) {
			WC()->session->set( 'afojcc_cart_currency', $target );
		}
		WC()->cart->calculate_totals();
		wc_add_notice(
			/* translators: 1: new currency, 2: old currency */
			sprintf( __( 'Checkout is in %1$s, so your cart has been converted from %2$s.', 'afojet-currency-converter' ), $target, $current ),
			'notice'
		);
	}
}
