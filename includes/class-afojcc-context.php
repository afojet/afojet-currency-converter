<?php
/**
 * Works out which currency the current visitor sees, and handles switching.
 *
 * Conversion only happens on storefront requests. Admin screens, cron, WP-CLI, gateway
 * callbacks (?wc-api=) and non-Store-API REST requests always use the base currency,
 * so refunds, webhooks and reports keep working with each order's own currency.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFOJCC_Context {

	const COOKIE = 'afojcc_currency';
	const PARAM  = 'afojcc_currency';

	private static $selected = null;
	private static $frontend = null;
	private static $switched = false;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'handle_switch' ), 5 );
		add_action( 'wp_loaded', array( __CLASS__, 'sync_cart' ), 30 );
	}

	public static function is_frontend() {
		if ( null !== self::$frontend ) {
			return self::$frontend;
		}
		$front = true;
		$uri   = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		// Read-only checks of the request type; nothing is saved here.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron() || isset( $_GET['wc-api'] ) ) {
			$front = false;
		} elseif ( is_admin() && ! wp_doing_ajax() ) {
			$front = false;
		} elseif ( wp_doing_ajax() ) {
			// admin-ajax calls made from wp-admin screens (e.g. editing an order) stay in base currency.
			$referer = wp_get_raw_referer();
			$front   = ! ( $referer && false !== strpos( $referer, '/wp-admin/' ) );
		} else {
			$route = isset( $_GET['rest_route'] ) ? sanitize_text_field( wp_unslash( $_GET['rest_route'] ) ) : '';
			$rest  = '/' . trim( rest_get_url_prefix(), '/' ) . '/';
			if ( '' !== $route || false !== strpos( $uri, $rest ) ) {
				// Only the Store API (cart & checkout blocks, product blocks) is storefront.
				$front = ( false !== strpos( $route . $uri, '/wc/store' ) );
			}
		}
		// phpcs:enable
		self::$frontend = (bool) apply_filters( 'afojcc_is_frontend', $front );
		return self::$frontend;
	}

	/** A code is usable when it is enabled and has a rate. */
	public static function is_valid( $code ) {
		return is_string( $code ) && AFOJCC_Settings::is_enabled( $code ) && AFOJCC_Rates::rate( $code ) > 0;
	}

	/** Visitor's chosen currency (ignores request type). */
	public static function selected() {
		if ( null !== self::$selected ) {
			return self::$selected;
		}
		$base = AFOJCC_Settings::base();
		$code = isset( $_COOKIE[ self::COOKIE ] ) ? AFOJCC_Settings::sanitize_code( sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) ) : '';
		if ( ! self::is_valid( $code ) ) {
			// First visit (or stale cookie): add-ons may pick a default, e.g. by country.
			$code = (string) apply_filters( 'afojcc_default_currency', $base );
			if ( ! self::is_valid( $code ) ) {
				$code = $base;
			}
		}
		self::$selected = $code;
		return $code;
	}

	/** Currency used for this request. */
	public static function current() {
		$base = AFOJCC_Settings::base();
		if ( ! did_action( 'afojcc_loaded' ) || ! self::is_frontend() ) {
			return $base;
		}
		$code = (string) apply_filters( 'afojcc_current_currency', self::selected() );
		return self::is_valid( $code ) ? $code : $base;
	}

	public static function is_converting() {
		return self::current() !== AFOJCC_Settings::base();
	}

	public static function set( $code ) {
		if ( ! self::is_valid( $code ) ) {
			return false;
		}
		self::$selected = $code;
		self::$switched = true;
		if ( ! headers_sent() ) {
			$days = max( 1, (int) AFOJCC_Settings::get( 'remember_days', 30 ) );
			wc_setcookie( self::COOKIE, $code, time() + $days * DAY_IN_SECONDS, is_ssl() );
		}
		$_COOKIE[ self::COOKIE ] = $code;
		do_action( 'afojcc_currency_switched', $code );
		return true;
	}

	/** ?afojcc_currency=USD on any storefront URL switches currency, then redirects to the clean URL. */
	public static function handle_switch() {
		// A visitor's display-currency choice from a public link: it only sets a cookie for that
		// visitor, the value is checked against the enabled currencies, and cached pages cannot carry nonces.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET[ self::PARAM ] ) || ! self::is_frontend() || wp_doing_ajax() ) {
			return;
		}
		$code = AFOJCC_Settings::sanitize_code( sanitize_text_field( wp_unslash( $_GET[ self::PARAM ] ) ) );
		// phpcs:enable
		self::set( $code );
	}

	/** Recalculate cart totals when the currency changed, then drop the switch parameter from the URL. */
	public static function sync_cart() {
		if ( ! self::is_frontend() || ! function_exists( 'WC' ) ) {
			return;
		}
		$wc      = WC();
		$current = self::current();
		if ( $wc->session && $wc->cart && ! $wc->cart->is_empty() && $wc->session->get( 'afojcc_cart_currency' ) !== $current ) {
			$wc->session->set( 'afojcc_cart_currency', $current );
			$wc->cart->calculate_totals();
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only checks whether the switch parameter is present.
		if ( self::$switched && isset( $_GET[ self::PARAM ] ) && 'GET' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) && ! headers_sent() ) {
			$url = remove_query_arg( self::PARAM );
			wp_safe_redirect( $url ? $url : home_url( '/' ) );
			exit;
		}
	}

	/** Link that switches to $code. An active price filter is re-expressed in the new currency. */
	public static function switch_url( $code ) {
		$args = array( self::PARAM => rawurlencode( $code ) );
		// Read-only: carries the shop's price filter over to the switch link.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		foreach ( array( 'min_price', 'max_price' ) as $k ) {
			$raw = isset( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : '';
			if ( is_numeric( $raw ) ) {
				$from_rate = AFOJCC_Rates::rate( self::current() );
				$to_rate   = AFOJCC_Rates::rate( $code );
				if ( $from_rate > 0 && $to_rate > 0 && $from_rate !== $to_rate ) {
					$v          = round( (float) $raw / $from_rate * $to_rate, 4 );
					$args[ $k ] = (string) ( 'min_price' === $k ? floor( $v ) : ceil( $v ) );
				}
			}
		}
		// phpcs:enable
		return add_query_arg( $args );
	}
}
