<?php
/**
 * Compatibility: TemplateMela Core "Product Price Filter" widget (Avanam / TemplateMela themes).
 *
 * That widget builds its price ranges from the base-currency lookup table and reads
 * ?min_price / ?max_price itself. When a non-base currency is shown we render the same
 * widget (same markup and classes) with ranges in the shopper's currency, and turn the
 * min/max query variables it stores back into base-currency values.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFOJCC_Compat_TemplateMela {

	const WIDGET = 'tmcore-wp-widget-product-price-filter';

	public static function init() {
		if ( ! class_exists( '\TemplateMelaCore\Woo\Product_Query' ) ) {
			return;
		}
		add_filter( 'widget_display_callback', array( __CLASS__, 'widget' ), 10, 3 );
		add_action( 'woocommerce_product_query', array( __CLASS__, 'query_vars' ), 20 );
	}

	/** The theme copies ?min_price / ?max_price into the query; those are in the shown currency. */
	public static function query_vars( $q ) {
		if ( ! AFOJCC_Context::is_converting() ) {
			return;
		}
		$min = $q->get( 'min_price' );
		$max = $q->get( 'max_price' );
		if ( '' !== $min && null !== $min && is_numeric( $min ) ) {
			$q->set( 'min_price', floor( AFOJCC_Converter::to_base( (float) $min ) ) );
		}
		if ( '' !== $max && null !== $max && is_numeric( $max ) && (float) $max < PHP_INT_MAX ) {
			$q->set( 'max_price', ceil( AFOJCC_Converter::to_base( (float) $max ) ) );
		}
	}

	public static function widget( $instance, $widget, $args ) {
		if ( ! is_object( $widget ) || self::WIDGET !== $widget->id_base || ! AFOJCC_Context::is_converting() ) {
			return $instance;
		}
		foreach ( array( 'get_min_max_prices', 'get_filtered_product_count', 'get_current_page_url', 'widget_start', 'widget_end', 'get_value' ) as $method ) {
			if ( ! method_exists( $widget, $method ) ) {
				return $instance; // Theme changed: keep its own output.
			}
		}
		$render = function ( $args, $instance ) {
			// Read-only use of the public shop price filter.
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			if ( ! is_shop() && ! is_product_taxonomy() ) {
				return;
			}
			if ( ! \TemplateMelaCore\Woo\Product_Query::is_main_query_has_post() && ! isset( $_GET['min_price'] ) && ! isset( $_GET['max_price'] ) ) {
				return;
			}
			$min_price = isset( $_GET['min_price'] ) ? (float) sanitize_text_field( wp_unslash( $_GET['min_price'] ) ) : '';
			$max_price = isset( $_GET['max_price'] ) ? (float) sanitize_text_field( wp_unslash( $_GET['max_price'] ) ) : '';
			// phpcs:enable

			$prices = $this->get_min_max_prices();
			$min    = ! empty( $prices->min_price ) ? floor( (float) AFOJCC_Converter::convert( (float) $prices->min_price ) ) : 0;
			$max    = ! empty( $prices->max_price ) ? ceil( (float) AFOJCC_Converter::convert( (float) $prices->max_price ) ) : 0;
			if ( $min === $max ) {
				return;
			}
			if ( wc_tax_enabled() && 'incl' === get_option( 'woocommerce_tax_display_shop' ) && ! wc_prices_include_tax() ) {
				$class_max = $max;
				foreach ( array_merge( array( '' ), WC_Tax::get_tax_classes() ) as $tax_class ) {
					$tax_rates = WC_Tax::get_rates( $tax_class );
					if ( $tax_rates ) {
						$class_max = $max + WC_Tax::get_tax_total( WC_Tax::calc_exclusive_tax( $max, $tax_rates ) );
					}
				}
				$max = $class_max;
			}

			// Same steps as the theme, but in the shown currency; counts use base values.
			$count         = function ( $from, $to ) {
				return $this->get_filtered_product_count( floor( AFOJCC_Converter::to_base( $from ) ), ceil( AFOJCC_Converter::to_base( $to ) ) );
			};
			$link          = $this->get_current_page_url();
			$link_no_price = remove_query_arg( array( 'min_price', 'max_price' ), $link );
			$steps         = (int) apply_filters( 'afojcc_templatemela_price_filter_steps', 5 );
			$step_value    = max( 10, $max / max( 1, $steps ) );
			$step_value    = max( 10, round( $step_value, -1 ) );
			$links         = array(
				array(
					'href'       => $link_no_price,
					'title'      => esc_html__( 'All', 'afojet-currency-converter' ),
					'item_class' => ( empty( $min_price ) && empty( $max_price ) ) ? 'chosen' : '',
				),
			);
			$need_more     = false;
			$step_max      = 0;
			$i             = 0;
			for ( ; $i < $steps; $i++ ) {
				$step_min = $step_value * $i;
				$step_max = $step_value * ( $i + 1 );
				if ( $step_max > $max ) {
					$need_more = true;
					break;
				}
				if ( $count( $step_min, $step_max ) <= 0 ) {
					continue;
				}
				$chosen  = ( '' !== $min_price && '' !== $max_price && $min_price >= $step_min && $max_price <= $step_max );
				$links[] = array(
					'href'       => add_query_arg(
						array(
							'min_price' => $step_min,
							'max_price' => $step_max,
							'filtering' => '1',
						),
						$link
					),
					'title'      => wc_format_price_range( $step_min, $step_max ),
					'item_class' => $chosen ? 'chosen' : '',
				);
			}
			if ( $max > $step_max ) {
				$need_more = true;
			}
			if ( $need_more ) {
				$step_min = $step_value * $i;
				if ( $count( $step_min, $max ) > 0 ) {
					$links[] = array(
						'href'       => add_query_arg(
							array(
								'min_price' => $step_min,
								'max_price' => $max,
								'filtering' => '1',
							),
							$link
						),
						'title'      => wc_price( $step_min ) . ' +',
						'item_class' => ( '' !== $min_price && $min_price >= $step_min ) ? 'chosen' : '',
					);
				}
			}

			$this->widget_start( $args, $instance );
			$class = 'tmcore-product-price-filter show-display-' . $this->get_value( $instance, 'display_type' ) . ' list-style-' . $this->get_value( $instance, 'list_style' ) . ' single-choice';
			echo '<ul class="' . esc_attr( $class ) . '">';
			foreach ( $links as $l ) {
				echo '<li class="' . esc_attr( $l['item_class'] ) . '"><a href="' . esc_url( $l['href'] ) . '" class="filter-link">' . wp_kses_post( $l['title'] ) . '</a></li>';
			}
			echo '</ul>';
			$this->widget_end( $args, $instance );
		};

		try {
			$bound = \Closure::bind( $render, $widget, get_class( $widget ) );
			$bound( $args, $instance );
			return false; // We printed the widget.
		} catch ( \Throwable $e ) {
			return $instance; // Theme changed: fall back to its own output.
		}
	}
}
