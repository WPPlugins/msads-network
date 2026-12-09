<?php
/**
 * MS Ads unit widget.
 *
 * @package MSAdsNetwork
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "MS Ads unit" widget.
 */
class MSADS_Net_Widget extends WP_Widget {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'msads_net_widget',
			__( 'MS Ads unit', 'msads-network' ),
			array( 'description' => __( 'Shows one MS Ads Network ad unit.', 'msads-network' ) )
		);
	}

	/**
	 * Front-end output.
	 *
	 * @param array $args     Sidebar args.
	 * @param array $instance Widget settings.
	 */
	public function widget( $args, $instance ) {
		$code = isset( $instance['unit'] ) ? $instance['unit'] : '';
		if ( '' === msads_net_clean_code( $code ) ) {
			return;
		}
		// before_widget / after_widget come from the theme's register_sidebar(); the tag is escaped in msads_net_tag().
		echo $args['before_widget'] . msads_net_tag( $code ) . $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- before/after_widget come from the theme; msads_net_tag() escapes its own output.
	}

	/**
	 * Admin form.
	 *
	 * @param array $instance Widget settings.
	 * @return string
	 */
	public function form( $instance ) {
		$v = isset( $instance['unit'] ) ? $instance['unit'] : '';
		echo '<p><label for="' . esc_attr( $this->get_field_id( 'unit' ) ) . '">' . esc_html__( 'Unit code', 'msads-network' ) . '</label> ';
		echo '<input class="widefat" id="' . esc_attr( $this->get_field_id( 'unit' ) ) . '" name="' . esc_attr( $this->get_field_name( 'unit' ) ) . '" value="' . esc_attr( $v ) . '"></p>';
		return '';
	}

	/**
	 * Save.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return array( 'unit' => msads_net_clean_code( isset( $new_instance['unit'] ) ? $new_instance['unit'] : '' ) );
	}
}
