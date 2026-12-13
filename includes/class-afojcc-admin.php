<?php
/**
 * Admin screen: WooCommerce → Currency Converter.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFOJCC_Admin {

	const PAGE = 'afojcc-currency-converter';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'handle_post' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( AFOJCC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'Currency Converter', 'afojet-currency-converter' ), __( 'Currency Converter', 'afojet-currency-converter' ), 'manage_woocommerce', self::PAGE, array( __CLASS__, 'render' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'afojet-currency-converter' ) . '</a>' );
		if ( ! AFOJCC_Settings::pro_active() ) {
			$links[] = '<a href="https://www.afojet.com/product/afojet-currency-converter-pro" target="_blank" rel="noopener" style="font-weight:600">' . esc_html__( 'Go Pro', 'afojet-currency-converter' ) . '</a>';
		}
		return $links;
	}

	public static function assets( $hook ) {
		if ( false === strpos( (string) $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'afojcc-admin', AFOJCC_URL . 'assets/css/admin.css', array(), AFOJCC_VERSION );
		wp_enqueue_script( 'afojcc-admin', AFOJCC_URL . 'assets/js/admin.js', array(), AFOJCC_VERSION, true );
	}

	public static function tabs() {
		return apply_filters(
			'afojcc_admin_tabs',
			array(
				'currencies' => __( 'Currencies', 'afojet-currency-converter' ),
				'switcher'   => __( 'Switcher', 'afojet-currency-converter' ),
				'checkout'   => __( 'Checkout', 'afojet-currency-converter' ),
			)
		);
	}

	public static function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'currencies'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects which tab to display.
		return array_key_exists( $tab, self::tabs() ) ? $tab : 'currencies';
	}

	/**
	 * Extra columns for the currency table (Pro adds markup and rounding).
	 * key => [ label, render( $value, $field_name, $row ), sanitize( $raw ) ].
	 */
	public static function extra_columns() {
		return (array) apply_filters( 'afojcc_currency_columns', array() );
	}

	/* ---------- Saving ---------- */

	public static function handle_post() {
		if ( ! isset( $_POST['afojcc_tab'], $_POST['afojcc_nonce'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to change these settings.', 'afojet-currency-converter' ), 403 );
		}
		$tab = sanitize_key( wp_unslash( $_POST['afojcc_tab'] ) );
		check_admin_referer( 'afojcc_save_' . $tab, 'afojcc_nonce' );
		if ( ! array_key_exists( $tab, self::tabs() ) ) {
			return;
		}

		$settings = AFOJCC_Settings::all();
		$notice   = array(
			'type' => 'success',
			'text' => __( 'Settings saved.', 'afojet-currency-converter' ),
		);

		switch ( $tab ) {
			case 'currencies':
				$rows = isset( $_POST['afojcc']['currencies'] ) && is_array( $_POST['afojcc']['currencies'] )
					? map_deep( wp_unslash( $_POST['afojcc']['currencies'] ), 'sanitize_text_field' )
					: array();

				$settings['currencies'] = self::sanitize_rows( $rows );
				break;

			case 'switcher':
				$style = isset( $_POST['afojcc']['switcher_style'] ) ? sanitize_key( wp_unslash( $_POST['afojcc']['switcher_style'] ) ) : '';
				$label = isset( $_POST['afojcc']['switcher_label'] ) ? sanitize_key( wp_unslash( $_POST['afojcc']['switcher_label'] ) ) : '';
				$pos   = isset( $_POST['afojcc']['floating_position'] ) ? sanitize_key( wp_unslash( $_POST['afojcc']['floating_position'] ) ) : '';
				$days  = isset( $_POST['afojcc']['remember_days'] ) ? absint( wp_unslash( $_POST['afojcc']['remember_days'] ) ) : 30;

				$settings['switcher_style']    = 'list' === $style ? 'list' : 'dropdown';
				$settings['switcher_label']    = in_array( $label, array( 'code_symbol', 'code', 'name', 'name_code' ), true ) ? $label : 'code_symbol';
				$settings['floating']          = empty( $_POST['afojcc']['floating'] ) ? 0 : 1;
				$settings['floating_position'] = 'bottom-right' === $pos ? 'bottom-right' : 'bottom-left';
				$settings['show_on_product']   = empty( $_POST['afojcc']['show_on_product'] ) ? 0 : 1;
				$settings['remember_days']     = max( 1, min( 365, $days ) );
				break;

			case 'checkout':
				$mode = isset( $_POST['afojcc']['checkout_mode'] ) ? sanitize_key( wp_unslash( $_POST['afojcc']['checkout_mode'] ) ) : '';

				$settings['checkout_mode'] = 'base' === $mode ? 'base' : 'customer';
				break;
		}

		/**
		 * Filters the sanitized settings before they are saved.
		 * Add-ons that save their own fields must read and sanitize them themselves.
		 *
		 * @param array  $settings Sanitized settings.
		 * @param string $tab      Tab being saved.
		 */
		$settings = apply_filters( 'afojcc_admin_save_settings', $settings, $tab );

		AFOJCC_Settings::update( is_array( $settings ) ? $settings : AFOJCC_Settings::all() );
		$notice = apply_filters( 'afojcc_admin_after_save', $notice, $tab );

		set_transient( 'afojcc_notice_' . get_current_user_id(), $notice, 60 );
		wp_safe_redirect( self::url( array( 'tab' => $tab ) ) );
		exit;
	}

	/**
	 * Validates currency rows. Every value has already been through sanitize_text_field().
	 *
	 * @param array $rows Rows from the form.
	 * @return array
	 */
	private static function sanitize_rows( array $rows ) {
		$out   = array();
		$seen  = array( AFOJCC_Settings::base() => true );
		$extra = self::extra_columns();
		foreach ( $rows as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$code = AFOJCC_Settings::sanitize_code( isset( $raw['code'] ) ? $raw['code'] : '' );
			if ( '' === $code || isset( $seen[ $code ] ) ) {
				continue;
			}
			$seen[ $code ] = true;
			$manual        = isset( $raw['manual_rate'] ) && is_scalar( $raw['manual_rate'] ) ? str_replace( ',', '.', trim( (string) $raw['manual_rate'] ) ) : '';
			$decimals      = isset( $raw['decimals'] ) && is_scalar( $raw['decimals'] ) ? trim( (string) $raw['decimals'] ) : '';
			$row           = array(
				'code'        => $code,
				'manual_rate' => ( is_numeric( $manual ) && (float) $manual > 0 ) ? (string) (float) $manual : '',
				'decimals'    => ( '' !== $decimals && is_numeric( $decimals ) ) ? (string) max( 0, min( 4, (int) $decimals ) ) : '',
			);
			foreach ( $extra as $key => $col ) {
				$value       = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? sanitize_text_field( (string) $raw[ $key ] ) : '';
				$row[ $key ] = isset( $col['sanitize'] ) && is_callable( $col['sanitize'] ) ? call_user_func( $col['sanitize'], $value ) : $value;
			}
			$out[] = $row;
		}
		return $out;
	}

	/* ---------- Rendering ---------- */

	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$tab    = self::current_tab();
		$notice = get_transient( 'afojcc_notice_' . get_current_user_id() );
		if ( $notice ) {
			delete_transient( 'afojcc_notice_' . get_current_user_id() );
		}
		echo '<div class="wrap afojcc-wrap">';
		echo '<h1>' . esc_html__( 'Afojet Currency Converter', 'afojet-currency-converter' ) . '</h1>';
		if ( is_array( $notice ) && ! empty( $notice['text'] ) ) {
			echo '<div class="notice notice-' . esc_attr( $notice['type'] ) . ' is-dismissible"><p>' . esc_html( $notice['text'] ) . '</p></div>';
		}
		echo '<nav class="nav-tab-wrapper">';
		foreach ( self::tabs() as $id => $label ) {
			echo '<a href="' . esc_url( self::url( array( 'tab' => $id ) ) ) . '" class="nav-tab' . ( $id === $tab ? ' nav-tab-active' : '' ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav><div class="afojcc-tab">';

		$method = 'render_' . $tab;
		if ( method_exists( __CLASS__, $method ) ) {
			self::$method();
		} else {
			do_action( 'afojcc_admin_render_tab_' . $tab );
		}
		echo '</div>';
		if ( ! AFOJCC_Settings::pro_active() ) {
			self::render_pro_box();
		}
		echo '</div>';
	}

	private static function form_open( $tab ) {
		echo '<form method="post" action="">';
		wp_nonce_field( 'afojcc_save_' . $tab, 'afojcc_nonce' );
		echo '<input type="hidden" name="afojcc_tab" value="' . esc_attr( $tab ) . '">';
	}

	public static function rate_text( $code ) {
		$rate = AFOJCC_Rates::rate( $code );
		if ( $rate <= 0 ) {
			return __( 'No rate yet', 'afojet-currency-converter' );
		}
		return '1 ' . AFOJCC_Settings::base() . ' = ' . wc_format_decimal( $rate, 6 ) . ' ' . $code;
	}

	private static function currency_select( $name, $selected ) {
		$base = AFOJCC_Settings::base();
		echo '<select name="' . esc_attr( $name ) . '" class="afojcc-code"><option value="">' . esc_html__( 'Choose a currency…', 'afojet-currency-converter' ) . '</option>';
		foreach ( get_woocommerce_currencies() as $code => $label ) {
			if ( $code === $base ) {
				continue;
			}
			echo '<option value="' . esc_attr( $code ) . '"' . selected( $code, $selected, false ) . '>' . esc_html( $code . ' — ' . $label ) . '</option>';
		}
		echo '</select>';
	}

	private static function row_html( $i, array $row ) {
		$p    = 'afojcc[currencies][' . $i . ']';
		$code = isset( $row['code'] ) ? $row['code'] : '';
		?>
		<tr class="afojcc-row">
			<td><?php self::currency_select( $p . '[code]', $code ); ?></td>
			<td><input type="text" inputmode="decimal" class="small-text" name="<?php echo esc_attr( $p . '[manual_rate]' ); ?>" value="<?php echo esc_attr( isset( $row['manual_rate'] ) ? $row['manual_rate'] : '' ); ?>" placeholder="0.012"></td>
			<td><input type="number" min="0" max="4" class="tiny-text" name="<?php echo esc_attr( $p . '[decimals]' ); ?>" value="<?php echo esc_attr( isset( $row['decimals'] ) ? $row['decimals'] : '' ); ?>" placeholder="<?php echo esc_attr( (string) get_option( 'woocommerce_price_num_decimals', 2 ) ); ?>"></td>
			<?php foreach ( self::extra_columns() as $key => $col ) : ?>
				<td><?php call_user_func( $col['render'], isset( $row[ $key ] ) ? $row[ $key ] : '', $p . '[' . $key . ']', $row ); ?></td>
			<?php endforeach; ?>
			<td class="afojcc-live-rate"><?php echo esc_html( $code ? self::rate_text( $code ) . ' · ' . AFOJCC_Rates::source( $code ) : '—' ); ?></td>
			<td><button type="button" class="button-link afojcc-remove" aria-label="<?php esc_attr_e( 'Remove currency', 'afojet-currency-converter' ); ?>">&times;</button></td>
		</tr>
		<?php
	}

	private static function render_currencies() {
		$base = AFOJCC_Settings::base();
		$rows = array_values( AFOJCC_Settings::rows() );
		self::form_open( 'currencies' );
		?>
		<p>
			<?php
			/* translators: 1: currency code, 2: currency name */
			echo esc_html( sprintf( __( 'Base currency: %1$s (%2$s). Product prices are entered in this currency and converted for shoppers.', 'afojet-currency-converter' ), $base, AFOJCC_Settings::currency_name( $base ) ) );
			?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=general' ) ); ?>"><?php esc_html_e( 'Change', 'afojet-currency-converter' ); ?></a>
		</p>
		<p class="description">
			<?php
			/* translators: %s base currency */
			echo esc_html( sprintf( __( 'Add the currencies you want to offer. For each one, enter how much 1 %s is worth in that currency (e.g. 1 INR = 0.012 USD).', 'afojet-currency-converter' ), $base ) );
			if ( ! AFOJCC_Settings::pro_active() ) {
				echo ' ';
				esc_html_e( 'Update rates yourself when they change, or let Pro update them automatically.', 'afojet-currency-converter' );
			}
			?>
		</p>
		<table class="widefat striped afojcc-currencies">
			<thead><tr>
				<th><?php esc_html_e( 'Currency', 'afojet-currency-converter' ); ?></th>
				<th><?php esc_html_e( 'Exchange rate', 'afojet-currency-converter' ); ?></th>
				<th><?php esc_html_e( 'Decimals', 'afojet-currency-converter' ); ?></th>
				<?php foreach ( self::extra_columns() as $col ) : ?>
					<th><?php echo esc_html( $col['label'] ); ?></th>
				<?php endforeach; ?>
				<th><?php esc_html_e( 'Rate in use', 'afojet-currency-converter' ); ?></th>
				<th></th>
			</tr></thead>
			<tbody>
				<?php
				foreach ( $rows as $i => $row ) {
					self::row_html( $i, $row );
				}
				?>
			</tbody>
		</table>
		<template id="afojcc-row-template"><?php self::row_html( '__i__', array() ); ?></template>
		<p>
			<button type="button" class="button afojcc-add"><?php esc_html_e( '+ Add currency', 'afojet-currency-converter' ); ?></button>
		</p>
		<?php
		submit_button();
		echo '</form>';
	}

	private static function render_switcher() {
		self::form_open( 'switcher' );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Style', 'afojet-currency-converter' ); ?></th>
				<td>
					<select name="afojcc[switcher_style]">
						<option value="dropdown" <?php selected( AFOJCC_Settings::get( 'switcher_style' ), 'dropdown' ); ?>><?php esc_html_e( 'Dropdown', 'afojet-currency-converter' ); ?></option>
						<option value="list" <?php selected( AFOJCC_Settings::get( 'switcher_style' ), 'list' ); ?>><?php esc_html_e( 'List of links', 'afojet-currency-converter' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Label', 'afojet-currency-converter' ); ?></th>
				<td>
					<select name="afojcc[switcher_label]">
						<option value="code_symbol" <?php selected( AFOJCC_Settings::get( 'switcher_label' ), 'code_symbol' ); ?>>USD ($)</option>
						<option value="code" <?php selected( AFOJCC_Settings::get( 'switcher_label' ), 'code' ); ?>>USD</option>
						<option value="name" <?php selected( AFOJCC_Settings::get( 'switcher_label' ), 'name' ); ?>><?php esc_html_e( 'United States (US) dollar', 'afojet-currency-converter' ); ?></option>
						<option value="name_code" <?php selected( AFOJCC_Settings::get( 'switcher_label' ), 'name_code' ); ?>><?php esc_html_e( 'United States (US) dollar (USD)', 'afojet-currency-converter' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Floating switcher', 'afojet-currency-converter' ); ?></th>
				<td>
					<label><input type="checkbox" name="afojcc[floating]" value="1" <?php checked( AFOJCC_Settings::get( 'floating' ) ); ?>> <?php esc_html_e( 'Show a switcher fixed to the corner of every page', 'afojet-currency-converter' ); ?></label><br>
					<select name="afojcc[floating_position]">
						<option value="bottom-left" <?php selected( AFOJCC_Settings::get( 'floating_position' ), 'bottom-left' ); ?>><?php esc_html_e( 'Bottom left', 'afojet-currency-converter' ); ?></option>
						<option value="bottom-right" <?php selected( AFOJCC_Settings::get( 'floating_position' ), 'bottom-right' ); ?>><?php esc_html_e( 'Bottom right', 'afojet-currency-converter' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Product pages', 'afojet-currency-converter' ); ?></th>
				<td><label><input type="checkbox" name="afojcc[show_on_product]" value="1" <?php checked( AFOJCC_Settings::get( 'show_on_product' ) ); ?>> <?php esc_html_e( 'Show a switcher under the product price', 'afojet-currency-converter' ); ?></label></td>
			</tr>
			<tr>
				<th scope="row"><label for="afojcc-remember"><?php esc_html_e( 'Remember choice for', 'afojet-currency-converter' ); ?></label></th>
				<td><input type="number" min="1" max="365" class="small-text" id="afojcc-remember" name="afojcc[remember_days]" value="<?php echo esc_attr( (string) AFOJCC_Settings::get( 'remember_days', 30 ) ); ?>"> <?php esc_html_e( 'days', 'afojet-currency-converter' ); ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Shortcode', 'afojet-currency-converter' ); ?></th>
				<td>
					<code>[afojet_currency_switcher]</code> &nbsp; <code>[afojet_currency_switcher style="list"]</code>
					<p class="description"><?php esc_html_e( 'Or add the "Currency Switcher (Afojet)" widget. The price filter (widget and blocks) follows the selected currency automatically.', 'afojet-currency-converter' ); ?></p>
				</td>
			</tr>
		</table>
		<p class="description"><?php esc_html_e( 'Using a page cache? Exclude the afojcc_currency cookie from caching (or vary the cache by it) so each shopper sees their own currency.', 'afojet-currency-converter' ); ?></p>
		<?php
		submit_button();
		echo '</form>';
	}

	private static function render_checkout() {
		self::form_open( 'checkout' );
		$mode = AFOJCC_Settings::get( 'checkout_mode', 'customer' );
		$base = AFOJCC_Settings::base();
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Checkout currency', 'afojet-currency-converter' ); ?></th>
				<td>
					<label style="display:block;margin-bottom:6px"><input type="radio" name="afojcc[checkout_mode]" value="customer" <?php checked( $mode, 'customer' ); ?>> <?php esc_html_e( 'Shoppers pay in the currency they picked', 'afojet-currency-converter' ); ?></label>
					<label style="display:block"><input type="radio" name="afojcc[checkout_mode]" value="base" <?php checked( $mode, 'base' ); ?>>
						<?php
						/* translators: %s base currency */
						echo esc_html( sprintf( __( 'Show converted prices while browsing, but take payment in %s', 'afojet-currency-converter' ), $base ) );
						?>
					</label>
					<p class="description"><?php esc_html_e( 'Not every payment method accepts every currency: your gateway account, country and settlement settings decide that (for example, Razorpay needs International Payments, Braintree needs a merchant account per currency). If you are unsure, take payment in your base currency.', 'afojet-currency-converter' ); ?></p>
				</td>
			</tr>
			<?php do_action( 'afojcc_admin_checkout_fields' ); ?>
		</table>
		<?php
		submit_button();
		echo '</form>';
	}

	private static function render_pro_box() {
		?>
		<div class="afojcc-pro-box">
			<h2><?php esc_html_e( 'Currency Converter Pro', 'afojet-currency-converter' ); ?></h2>
			<ul>
				<li><?php esc_html_e( 'Automatic exchange rates (4 providers, hourly or daily)', 'afojet-currency-converter' ); ?></li>
				<li><?php esc_html_e( 'Backup provider when one fails', 'afojet-currency-converter' ); ?></li>
				<li><?php esc_html_e( 'Payment methods per currency (PayPal, Stripe, Razorpay…)', 'afojet-currency-converter' ); ?></li>
				<li><?php esc_html_e( 'Exchange-rate markup per currency', 'afojet-currency-converter' ); ?></li>
				<li><?php esc_html_e( 'Currency by visitor country', 'afojet-currency-converter' ); ?></li>
				<li><?php esc_html_e( 'Fixed product prices per currency', 'afojet-currency-converter' ); ?></li>
				<li><?php esc_html_e( 'Smart checkout currency fallback', 'afojet-currency-converter' ); ?></li>
				<li><?php esc_html_e( 'Price rounding (.99, nearest 5/10…)', 'afojet-currency-converter' ); ?></li>
			</ul>
			<a class="button button-primary" href="https://www.afojet.com/product/afojet-currency-converter-pro" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'afojet-currency-converter' ); ?></a>
		</div>
		<?php
	}
}
