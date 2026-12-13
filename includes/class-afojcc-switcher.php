<?php
/**
 * Currency switcher: [afojet_currency_switcher] shortcode, classic widget, floating switcher,
 * and an optional switcher under the price on product pages.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFOJCC_Switcher {

	public static function init() {
		add_shortcode( 'afojet_currency_switcher', array( __CLASS__, 'shortcode' ) );
		add_action( 'widgets_init', array( __CLASS__, 'register_widget' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_footer', array( __CLASS__, 'floating' ) );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'product_page' ), 11 );
	}

	public static function register_widget() {
		require_once AFOJCC_PATH . 'includes/class-afojcc-switcher-widget.php';
		register_widget( 'AFOJCC_Switcher_Widget' );
	}

	public static function assets() {
		wp_register_style( 'afojcc-switcher', AFOJCC_URL . 'assets/css/switcher.css', array(), AFOJCC_VERSION );
		wp_register_script( 'afojcc-switcher', AFOJCC_URL . 'assets/js/switcher.js', array(), AFOJCC_VERSION, true );
	}

	public static function label( $code, $format = null ) {
		$format = $format ? $format : (string) AFOJCC_Settings::get( 'switcher_label', 'code_symbol' );
		$symbol = html_entity_decode( get_woocommerce_currency_symbol( $code ), ENT_QUOTES, 'UTF-8' );
		switch ( $format ) {
			case 'code':
				return $code;
			case 'name':
				return AFOJCC_Settings::currency_name( $code );
			case 'name_code':
				return AFOJCC_Settings::currency_name( $code ) . ' (' . $code . ')';
			default:
				return $code . ' (' . $symbol . ')';
		}
	}

	/** Usable currencies: base + extras that have a rate. */
	public static function options() {
		$out = array();
		foreach ( AFOJCC_Settings::codes() as $code ) {
			if ( AFOJCC_Context::is_valid( $code ) ) {
				$out[] = $code;
			}
		}
		return $out;
	}

	public static function render( array $args = array() ) {
		$args  = wp_parse_args(
			$args,
			array(
				'style' => AFOJCC_Settings::get( 'switcher_style', 'dropdown' ),
				'label'    => '',
				'class'    => '',
				'noscript' => true,
			)
		);
		$codes = self::options();
		if ( count( $codes ) < 2 ) {
			return '';
		}
		wp_enqueue_style( 'afojcc-switcher' );
		wp_enqueue_script( 'afojcc-switcher' );

		$current = AFOJCC_Context::selected();
		$format  = $args['label'] ? $args['label'] : null;
		ob_start();
		echo '<div class="afojcc-switcher afojcc-switcher--' . esc_attr( sanitize_html_class( $args['style'] ) ) . ' ' . esc_attr( $args['class'] ) . '">';
		if ( 'list' === $args['style'] ) {
			echo '<ul class="afojcc-switcher__list">';
			foreach ( $codes as $code ) {
				$active = $code === $current;
				printf(
					'<li><a href="%1$s" class="afojcc-switch-link%2$s" data-afojcc-currency="%3$s" rel="nofollow"%4$s>%5$s</a></li>',
					esc_url( AFOJCC_Context::switch_url( $code ) ),
					$active ? ' is-active' : '',
					esc_attr( $code ),
					$active ? ' aria-current="true"' : '',
					esc_html( self::label( $code, $format ) )
				);
			}
			echo '</ul>';
		} else {
			$id = 'afojcc-switcher-' . wp_unique_id();
			echo '<label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html__( 'Currency', 'afojet-currency-converter' ) . '</label>';
			echo '<select id="' . esc_attr( $id ) . '" class="afojcc-switcher__select">';
			foreach ( $codes as $code ) {
				printf(
					'<option value="%1$s" data-url="%2$s"%3$s>%4$s</option>',
					esc_attr( $code ),
					esc_url( AFOJCC_Context::switch_url( $code ) ),
					selected( $code, $current, false ),
					esc_html( self::label( $code, $format ) )
				);
			}
			echo '</select>';
			if ( $args['noscript'] ) {
				self::print_noscript( $codes );
			}
		}
		do_action( 'afojcc_switcher_after', $args );
		echo '</div>';
		return (string) ob_get_clean();
	}

	/**
	 * Tags and attributes the switcher markup may contain.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		return array(
			'div'      => array( 'class' => true ),
			'ul'       => array( 'class' => true ),
			'li'       => array( 'class' => true ),
			'a'        => array(
				'href'                 => true,
				'class'                => true,
				'rel'                  => true,
				'target'               => true,
				'aria-current'         => true,
				'data-afojcc-currency' => true,
			),
			'label'    => array(
				'class' => true,
				'for'   => true,
			),
			'select'   => array(
				'id'    => true,
				'class' => true,
			),
			'option'   => array(
				'value'    => true,
				'data-url' => true,
				'selected' => true,
			),
			'noscript' => array(),
			'span'     => array( 'class' => true ),
			'small'    => array( 'class' => true ),
		);
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'style' => '',
				'label' => '',
			),
			$atts,
			'afojet_currency_switcher'
		);
		return self::render( array_filter( $atts ) );
	}

	/**
	 * Prints the no-JavaScript fallback links for the dropdown switcher.
	 *
	 * @param string[] $codes Currency codes.
	 */
	public static function print_noscript( array $codes ) {
		echo '<noscript><span class="afojcc-switcher__noscript">';
		foreach ( $codes as $code ) {
			echo '<a href="' . esc_url( AFOJCC_Context::switch_url( $code ) ) . '" rel="nofollow">' . esc_html( $code ) . '</a> ';
		}
		echo '</span></noscript>';
	}

	/**
	 * Prints a switcher through wp_kses().
	 *
	 * Since WordPress 7.2, wp_kses() is built on the HTML API and stops at any NOSCRIPT tag,
	 * dropping everything after it (including the switcher's closing DIV, which broke block
	 * theme layouts). So the markup is filtered without the NOSCRIPT fallback, and the
	 * fallback, escaped on its own, is printed right after it.
	 *
	 * @param array $args Arguments for render().
	 */
	public static function display( array $args = array() ) {
		$args['noscript'] = false;
		$html             = self::render( $args );
		if ( '' === $html ) {
			return;
		}
		echo wp_kses( $html, self::allowed_html() );
		$style = isset( $args['style'] ) ? $args['style'] : AFOJCC_Settings::get( 'switcher_style', 'dropdown' );
		if ( 'list' !== $style ) {
			self::print_noscript( self::options() );
		}
	}

	public static function floating() {
		if ( ! AFOJCC_Settings::get( 'floating' ) || is_admin() ) {
			return;
		}
		$pos = in_array( AFOJCC_Settings::get( 'floating_position' ), array( 'bottom-left', 'bottom-right' ), true ) ? AFOJCC_Settings::get( 'floating_position' ) : 'bottom-left';
		self::display( array( 'class' => 'afojcc-switcher--floating afojcc-switcher--' . $pos ) );
	}

	public static function product_page() {
		if ( AFOJCC_Settings::get( 'show_on_product' ) ) {
			self::display( array( 'class' => 'afojcc-switcher--product' ) );
		}
	}
}
