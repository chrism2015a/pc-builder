<?php
/**
 * Plugin settings storage (single option array).
 *
 * @package PC_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PCB_Settings {

	const OPTION = 'pcb_settings';

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'currency'          => 'USD',
			'currency_symbol'   => '$',
			'tax_rate'          => 0,
			'builder_title'     => __( 'Build Your Custom PC', 'pc-builder' ),
			'submit_label'      => __( 'Add Build to Cart', 'pc-builder' ),
			'success_message'   => __( 'Your custom PC build was added to the cart!', 'pc-builder' ),
			'require_all_steps' => 1,
			'allow_quantity'    => 1,
			'stock_mode'        => 'hide', // hide | disable | warn.
			'woocommerce'       => array(
				'enabled'        => 0,
				'product_id'     => 0,
				'price_modifier' => 'replace', // replace | add.
			),
		);
	}

	/**
	 * Get all settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( self::defaults(), $saved );
	}

	/**
	 * Get a single setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : $default;
	}

	/**
	 * Persist settings.
	 *
	 * @param array $values Settings to save.
	 * @return void
	 */
	public static function save( $values ) {
		update_option( self::OPTION, array_merge( self::all(), $values ) );
	}

	/**
	 * Format a price using the configured currency symbol.
	 *
	 * @param float $amount Raw amount.
	 * @return string
	 */
	public static function format_price( $amount ) {
		$symbol = self::get( 'currency_symbol', '$' );
		return $symbol . number_format( (float) $amount, 2 );
	}

	/**
	 * Init hook placeholder (settings have no hooks of their own).
	 *
	 * @return void
	 */
	public static function init() {}
}