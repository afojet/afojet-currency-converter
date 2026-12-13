<?php
/**
 * Order metadata: the order is created in the shopper's currency (so gateways charge and
 * refund in that currency); we keep the base currency, rate and base-currency totals beside it.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFOJCC_Orders {

	public static function init() {
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'stamp' ), 20 );
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( __CLASS__, 'stamp' ), 20 );
		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'store_base_total_id' ), 20, 3 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'store_base_total' ), 20 );
		add_action( 'woocommerce_create_refund', array( __CLASS__, 'stamp_refund' ), 20, 2 );
		add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'admin_panel' ) );
	}

	/**
	 * Reads the plugin's conversion meta from an order or refund.
	 *
	 * @param WC_Data $order Order or refund.
	 * @param string  $key   Key without prefix, e.g. 'rate'.
	 * @return mixed
	 */
	public static function meta( $order, $key ) {
		return $order->get_meta( '_afojcc_' . $key );
	}

	public static function stamp( $order ) {
		if ( ! $order instanceof WC_Abstract_Order ) {
			return;
		}
		$base     = AFOJCC_Settings::base();
		$currency = $order->get_currency() ? $order->get_currency() : AFOJCC_Context::current();
		$rate     = ( $currency === $base ) ? 1.0 : AFOJCC_Rates::rate( $currency );
		$order->update_meta_data( '_afojcc_base_currency', $base );
		$order->update_meta_data( '_afojcc_rate', (string) $rate );
		$order->update_meta_data( '_afojcc_rate_time', (string) time() );
		$order->update_meta_data( '_afojcc_rate_source', AFOJCC_Rates::source( $currency ) );
		if ( $rate > 0 ) {
			$order->update_meta_data( '_afojcc_base_total', (string) round( (float) $order->get_total() / $rate, wc_get_rounding_precision() ) );
		}
	}

	public static function store_base_total_id( $order_id, $posted = array(), $order = null ) {
		self::store_base_total( $order ? $order : wc_get_order( $order_id ) );
	}

	public static function store_base_total( $order ) {
		if ( ! $order instanceof WC_Abstract_Order ) {
			return;
		}
		$rate = (float) self::meta( $order, 'rate' );
		if ( $rate > 0 ) {
			$order->update_meta_data( '_afojcc_base_total', (string) round( (float) $order->get_total() / $rate, wc_get_rounding_precision() ) );
			$order->save_meta_data();
		}
	}

	/** Refunds are always in the order's currency; record the base-currency value too. */
	public static function stamp_refund( $refund, $args ) {
		$order = $refund ? wc_get_order( $refund->get_parent_id() ) : null;
		if ( ! $order ) {
			return;
		}
		$rate = (float) self::meta( $order, 'rate' );
		if ( $rate > 0 ) {
			$refund->update_meta_data( '_afojcc_rate', (string) $rate );
			$refund->update_meta_data( '_afojcc_base_amount', (string) round( (float) $refund->get_amount() / $rate, wc_get_rounding_precision() ) );
		}
	}

	public static function admin_panel( $order ) {
		$base = (string) self::meta( $order, 'base_currency' );
		$rate = (float) self::meta( $order, 'rate' );
		if ( '' === $base || $rate <= 0 || $order->get_currency() === $base ) {
			return;
		}
		$base_total = (float) self::meta( $order, 'base_total' );
		echo '<p class="form-field form-field-wide afojcc-order-info"><strong>' . esc_html__( 'Currency conversion', 'afojet-currency-converter' ) . '</strong><br>';
		/* translators: 1: base currency, 2: rate, 3: order currency */
		echo esc_html( sprintf( __( 'Rate at checkout: 1 %1$s = %2$s %3$s', 'afojet-currency-converter' ), $base, wc_format_decimal( $rate, 6 ), $order->get_currency() ) ) . '<br>';
		/* translators: %s amount */
		echo wp_kses_post( sprintf( __( 'Total in base currency: %s', 'afojet-currency-converter' ), wc_price( $base_total, array( 'currency' => $base ) ) ) ) . '<br>';
		echo '<em>' . esc_html__( 'Refunds go back in the order currency.', 'afojet-currency-converter' ) . '</em></p>';
	}
}
