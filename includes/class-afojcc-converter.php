<?php
/**
 * Converts prices on the storefront: products, variations, shipping, coupons,
 * and WooCommerce's price filters (classic widget, shop query and Store API / blocks).
 *
 * Prices are stored in the base currency and converted when read, so admin screens
 * and the database never see converted values.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFOJCC_Converter {

	/** Saved $_GET price values while the shop query runs with base-currency values. */
	private static $saved_get = null;

	public static function init() {
		add_filter( 'woocommerce_currency', array( __CLASS__, 'filter_currency' ), 9999 );
		add_filter( 'wc_get_price_decimals', array( __CLASS__, 'filter_decimals' ), 9999 );

		// Product and variation prices.
		$props = array( 'price', 'regular_price', 'sale_price' );
		foreach ( $props as $prop ) {
			add_filter( 'woocommerce_product_get_' . $prop, array( __CLASS__, 'filter_product_' . $prop ), 9999, 2 );
			add_filter( 'woocommerce_product_variation_get_' . $prop, array( __CLASS__, 'filter_product_' . $prop ), 9999, 2 );
			add_filter( 'woocommerce_variation_prices_' . $prop, array( __CLASS__, 'filter_variation_' . $prop ), 9999, 3 );
		}
		add_filter( 'woocommerce_get_variation_prices_hash', array( __CLASS__, 'variation_hash' ), 9999 );

		// Shipping.
		add_filter( 'woocommerce_cart_shipping_packages', array( __CLASS__, 'tag_packages' ), 9999 );
		add_filter( 'woocommerce_package_rates', array( __CLASS__, 'convert_package_rates' ), 9999 );
		add_filter( 'woocommerce_shipping_free_shipping_instance_option', array( __CLASS__, 'free_shipping_min' ), 9999, 2 );

		// Coupons.
		add_filter( 'woocommerce_coupon_get_amount', array( __CLASS__, 'coupon_amount' ), 9999, 2 );
		add_filter( 'woocommerce_coupon_get_minimum_amount', array( __CLASS__, 'coupon_limit' ), 9999 );
		add_filter( 'woocommerce_coupon_get_maximum_amount', array( __CLASS__, 'coupon_limit' ), 9999 );

		// Cart hash changes with the currency so mini-cart fragments refresh.
		add_filter( 'woocommerce_cart_hash', array( __CLASS__, 'cart_hash' ), 9999 );

		// Price filters.
		add_filter( 'woocommerce_price_filter_widget_min_amount', array( __CLASS__, 'widget_min' ), 9999 );
		add_filter( 'woocommerce_price_filter_widget_max_amount', array( __CLASS__, 'widget_max' ), 9999 );
		add_filter( 'posts_clauses', array( __CLASS__, 'price_query_to_base' ), 9, 2 );
		add_filter( 'posts_clauses', array( __CLASS__, 'price_query_restore' ), 11, 2 );
		add_filter( 'rest_request_before_callbacks', array( __CLASS__, 'store_api_request' ), 10, 3 );
		add_filter( 'rest_request_after_callbacks', array( __CLASS__, 'store_api_response' ), 10, 3 );
	}

	/* ---------- Core maths ---------- */

	/** Base amount → current currency (no rounding). */
	public static function convert( $amount, $code = null ) {
		if ( '' === $amount || null === $amount || ! is_numeric( $amount ) ) {
			return $amount;
		}
		$code = $code ? $code : AFOJCC_Context::current();
		if ( AFOJCC_Settings::base() === $code ) {
			return $amount;
		}
		$rate = AFOJCC_Rates::rate( $code );
		return $rate > 0 ? (float) $amount * $rate : $amount;
	}

	/** Current currency amount → base. */
	public static function to_base( $amount, $code = null ) {
		if ( ! is_numeric( $amount ) ) {
			return $amount;
		}
		$code = $code ? $code : AFOJCC_Context::current();
		$rate = AFOJCC_Rates::rate( $code );
		return ( AFOJCC_Settings::base() === $code || $rate <= 0 ) ? (float) $amount : (float) $amount / $rate;
	}

	public static function decimals( $code ) {
		$row = AFOJCC_Settings::row( $code );
		if ( $row && '' !== $row['decimals'] && is_numeric( $row['decimals'] ) ) {
			return max( 0, min( 4, (int) $row['decimals'] ) );
		}
		return (int) get_option( 'woocommerce_price_num_decimals', 2 );
	}

	/** Converted, rounded product price. Add-ons can round differently or use a fixed price. */
	public static function product_price( $value, $product, $prop ) {
		if ( '' === $value || null === $value || ! is_numeric( $value ) || ! AFOJCC_Context::is_converting() ) {
			return $value;
		}
		// A price set at runtime (set_price by another plugin) is usually already converted.
		if ( is_object( $product ) && method_exists( $product, 'get_changes' ) && array_key_exists( $prop, $product->get_changes() )
			&& apply_filters( 'afojcc_skip_runtime_prices', true, $product, $prop ) ) {
			return $value;
		}
		$code      = AFOJCC_Context::current();
		$converted = self::convert( $value, $code );
		$rounded   = round( (float) $converted, self::decimals( $code ) );
		$rounded   = apply_filters( 'afojcc_round_price', $rounded, (float) $converted, $code );
		return apply_filters( 'afojcc_product_price', $rounded, $value, $product, $prop, $code );
	}

	/* ---------- Filters ---------- */

	public static function filter_currency( $currency ) {
		return AFOJCC_Context::is_converting() ? AFOJCC_Context::current() : $currency;
	}

	public static function filter_decimals( $decimals ) {
		return AFOJCC_Context::is_converting() ? self::decimals( AFOJCC_Context::current() ) : $decimals;
	}

	public static function filter_product_price( $value, $product ) {
		return self::product_price( $value, $product, 'price' );
	}

	public static function filter_product_regular_price( $value, $product ) {
		return self::product_price( $value, $product, 'regular_price' );
	}

	public static function filter_product_sale_price( $value, $product ) {
		return self::product_price( $value, $product, 'sale_price' );
	}

	public static function filter_variation_price( $value, $variation ) {
		return self::product_price( $value, $variation, 'price' );
	}

	public static function filter_variation_regular_price( $value, $variation ) {
		return self::product_price( $value, $variation, 'regular_price' );
	}

	public static function filter_variation_sale_price( $value, $variation ) {
		return self::product_price( $value, $variation, 'sale_price' );
	}

	public static function variation_hash( $hash ) {
		if ( AFOJCC_Context::is_converting() ) {
			$code   = AFOJCC_Context::current();
			$hash[] = 'afojcc:' . $code . ':' . AFOJCC_Rates::rate( $code );
		}
		return $hash;
	}

	/** Different currency → different package hash, so cached shipping rates are not reused. */
	public static function tag_packages( $packages ) {
		foreach ( $packages as $i => $package ) {
			$packages[ $i ]['afojcc_currency'] = AFOJCC_Context::current();
		}
		return $packages;
	}

	public static function convert_package_rates( $rates ) {
		if ( ! AFOJCC_Context::is_converting() ) {
			return $rates;
		}
		foreach ( $rates as $rate ) {
			if ( ! $rate instanceof WC_Shipping_Rate ) {
				continue;
			}
			$rate->set_cost( (string) self::convert( $rate->get_cost() ) );
			$taxes = array();
			foreach ( (array) $rate->get_taxes() as $k => $tax ) {
				$taxes[ $k ] = self::convert( $tax );
			}
			$rate->set_taxes( $taxes );
		}
		return $rates;
	}

	public static function free_shipping_min( $value, $key ) {
		return ( 'min_amount' === $key && AFOJCC_Context::is_converting() ) ? self::convert( $value ) : $value;
	}

	public static function coupon_amount( $amount, $coupon ) {
		if ( AFOJCC_Context::is_converting() && is_object( $coupon ) && $coupon->is_type( array( 'fixed_cart', 'fixed_product' ) ) ) {
			return self::convert( $amount );
		}
		return $amount;
	}

	public static function coupon_limit( $amount ) {
		return AFOJCC_Context::is_converting() ? self::convert( $amount ) : $amount;
	}

	public static function cart_hash( $hash ) {
		return AFOJCC_Context::is_converting() ? md5( $hash . AFOJCC_Context::current() ) : $hash;
	}

	/* ---------- Price filters ---------- */

	/** Classic "Filter products by price" widget: show the slider range in the selected currency. */
	public static function widget_min( $amount ) {
		return AFOJCC_Context::is_converting() ? floor( (float) self::convert( $amount ) ) : $amount;
	}

	public static function widget_max( $amount ) {
		return AFOJCC_Context::is_converting() ? ceil( (float) self::convert( $amount ) ) : $amount;
	}

	/**
	 * Shop query: WooCommerce compares ?min_price / ?max_price against base-currency prices.
	 * Swap in base values just around WC's own posts_clauses callback (priority 10), then restore,
	 * so the widget still shows what the shopper typed.
	 */
	public static function price_query_to_base( $clauses, $query ) {
		// Read-only use of the public shop price filter.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( null !== self::$saved_get || ! AFOJCC_Context::is_converting() || ( ! isset( $_GET['min_price'] ) && ! isset( $_GET['max_price'] ) ) ) {
			return $clauses;
		}
		self::$saved_get = array();
		foreach ( array( 'min_price', 'max_price' ) as $k ) {
			$raw = isset( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : '';
			if ( is_numeric( $raw ) ) {
				self::$saved_get[ $k ] = wp_slash( $raw );
				$base                  = self::to_base( (float) $raw );
				$_GET[ $k ]            = (string) ( 'min_price' === $k ? floor( $base ) : ceil( $base ) );
			}
		}
		// phpcs:enable
		return $clauses;
	}

	public static function price_query_restore( $clauses ) {
		if ( null !== self::$saved_get ) {
			foreach ( self::$saved_get as $k => $v ) {
				$_GET[ $k ] = $v;
			}
			self::$saved_get = null;
		}
		return $clauses;
	}

	private static function is_store_products_route( WP_REST_Request $request, $collection_data = false ) {
		$route = $request->get_route();
		$re    = $collection_data ? '#^/wc/store(/v\d+)?/products/collection-data/?$#' : '#^/wc/store(/v\d+)?/products/?$#';
		return (bool) preg_match( $re, $route );
	}

	/** Store API (product blocks): min_price / max_price arrive in minor units of the shown currency. */
	public static function store_api_request( $response, $handler, $request ) {
		if ( ! AFOJCC_Context::is_converting() || ! ( $request instanceof WP_REST_Request ) ) {
			return $response;
		}
		if ( ! self::is_store_products_route( $request ) && ! self::is_store_products_route( $request, true ) ) {
			return $response;
		}
		$rate = AFOJCC_Rates::rate( AFOJCC_Context::current() );
		if ( $rate <= 0 ) {
			return $response;
		}
		foreach ( array( 'min_price', 'max_price' ) as $k ) {
			$v = $request->get_param( $k );
			if ( null !== $v && '' !== $v && is_numeric( $v ) ) {
				$base = (float) $v / $rate;
				$request->set_param( $k, (string) (int) ( 'min_price' === $k ? floor( $base ) : ceil( $base ) ) );
			}
		}
		return $response;
	}

	/** Store API collection data: price_range comes from the base-price lookup table. */
	public static function store_api_response( $response, $handler, $request ) {
		if ( ! AFOJCC_Context::is_converting() || ! ( $request instanceof WP_REST_Request ) || ! self::is_store_products_route( $request, true ) ) {
			return $response;
		}
		if ( ! ( $response instanceof WP_REST_Response ) ) {
			return $response;
		}
		$data = $response->get_data();
		if ( is_array( $data ) && ! empty( $data['price_range'] ) ) {
			$range = (array) $data['price_range'];
			$rate  = AFOJCC_Rates::rate( AFOJCC_Context::current() );
			if ( isset( $range['min_price'] ) && is_numeric( $range['min_price'] ) ) {
				$range['min_price'] = (string) (int) floor( (float) $range['min_price'] * $rate );
			}
			if ( isset( $range['max_price'] ) && is_numeric( $range['max_price'] ) ) {
				$range['max_price'] = (string) (int) ceil( (float) $range['max_price'] * $rate );
			}
			$data['price_range'] = (object) $range;
			$response->set_data( $data );
		}
		return $response;
	}
}
