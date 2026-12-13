<?php
/**
 * Classic widget wrapper for the currency switcher.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFOJCC_Switcher_Widget extends WP_Widget {

	public function __construct() {
		parent::__construct(
			'afojcc_currency_switcher',
			__( 'Currency Switcher (Afojet)', 'afojet-currency-converter' ),
			array( 'description' => __( 'Lets shoppers pick the currency prices are shown in.', 'afojet-currency-converter' ) )
		);
	}

	public function widget( $args, $instance ) {
		$switcher = array( 'style' => ! empty( $instance['style'] ) ? $instance['style'] : 'dropdown' );
		if ( count( AFOJCC_Switcher::options() ) < 2 ) {
			return;
		}
		echo wp_kses_post( $args['before_widget'] );
		if ( ! empty( $instance['title'] ) ) {
			echo wp_kses_post( $args['before_title'] ) . esc_html( apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base ) ) . wp_kses_post( $args['after_title'] );
		}
		AFOJCC_Switcher::display( $switcher );
		echo wp_kses_post( $args['after_widget'] );
	}

	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : __( 'Currency', 'afojet-currency-converter' );
		$style = isset( $instance['style'] ) ? $instance['style'] : 'dropdown';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'afojet-currency-converter' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'style' ) ); ?>"><?php esc_html_e( 'Style:', 'afojet-currency-converter' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'style' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'style' ) ); ?>">
				<option value="dropdown" <?php selected( $style, 'dropdown' ); ?>><?php esc_html_e( 'Dropdown', 'afojet-currency-converter' ); ?></option>
				<option value="list" <?php selected( $style, 'list' ); ?>><?php esc_html_e( 'List of links', 'afojet-currency-converter' ); ?></option>
			</select>
		</p>
		<?php
		return '';
	}

	public function update( $new_instance, $old_instance ) {
		return array(
			'title' => sanitize_text_field( isset( $new_instance['title'] ) ? $new_instance['title'] : '' ),
			'style' => ( isset( $new_instance['style'] ) && 'list' === $new_instance['style'] ) ? 'list' : 'dropdown',
		);
	}
}
