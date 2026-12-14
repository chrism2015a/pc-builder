<?php
/**
 * Builder configuration: step definitions and per-step catalog.
 *
 * @package PC_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PCB_Builder {

	/**
	 * Steps shown in the wizard, in order.
	 *
	 * @return array
	 */
	public static function steps() {
		$steps = array(
			array(
				'slug'        => 'case',
				'label'       => __( 'Case', 'pc-builder' ),
				'icon'        => 'desktop',
				'description' => __( 'Pick the chassis that will hold your build.', 'pc-builder' ),
			),
			array(
				'slug'        => 'cpu',
				'label'       => __( 'Processor', 'pc-builder' ),
				'icon'        => 'cpu',
				'description' => __( 'The brain of your PC. Choose your platform here.', 'pc-builder' ),
			),
			array(
				'slug'        => 'motherboard',
				'label'       => __( 'Motherboard', 'pc-builder' ),
				'icon'        => 'layout',
				'description' => __( 'Must match your CPU socket and memory type.', 'pc-builder' ),
			),
			array(
				'slug'        => 'ram',
				'label'       => __( 'Memory', 'pc-builder' ),
				'icon'        => 'memory',
				'description' => __( 'RAM type must match your motherboard.', 'pc-builder' ),
			),
			array(
				'slug'        => 'gpu',
				'label'       => __( 'Graphics Card', 'pc-builder' ),
				'icon'        => 'video',
				'description' => __( 'Optional, but recommended for gaming and creative work.', 'pc-builder' ),
			),
			array(
				'slug'        => 'storage',
				'label'       => __( 'Storage', 'pc-builder' ),
				'icon'        => 'hard-drive',
				'description' => __( 'NVMe SSDs are fastest; add an HDD for bulk storage.', 'pc-builder' ),
			),
			array(
				'slug'        => 'psu',
				'label'       => __( 'Power Supply', 'pc-builder' ),
				'icon'        => 'power',
				'description' => __( 'Enough wattage for your components, with headroom.', 'pc-builder' ),
			),
			array(
				'slug'        => 'cooling',
				'label'       => __( 'Cooling', 'pc-builder' ),
				'icon'        => 'snow',
				'description' => __( 'Air or liquid cooling to keep things quiet and cool.', 'pc-builder' ),
			),
			array(
				'slug'        => 'os',
				'label'       => __( 'Operating System', 'pc-builder' ),
				'icon'        => 'windows',
				'description' => __( 'Windows license for your new machine.', 'pc-builder' ),
			),
		);

		/**
		 * Filter the builder steps.
		 *
		 * @param array $steps Step definitions.
		 */
		return apply_filters( 'pcb_builder_steps', $steps );
	}

	/**
	 * Load the catalog for one step.
	 *
	 * @param string $step_slug Step slug (component category).
	 * @return array
	 */
	public static function catalog_for_step( $step_slug ) {
		$items = PCB_Components::get_by_category( $step_slug );

		$stock_mode = PCB_Settings::get( 'stock_mode', 'hide' );
		if ( 'hide' === $stock_mode ) {
			$items = array_values(
				array_filter(
					$items,
					function ( $item ) {
						return null === $item['stock'] || $item['stock'] > 0;
					}
				)
			);
		}

		return $items;
	}

	/**
	 * Enqueue frontend assets.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'register_admin_assets' ) );
	}

	/**
	 * Register (not enqueue) frontend assets.
	 *
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style( 'pc-builder', PC_BUILDER_PLUGIN_URL . 'assets/css/pc-builder.css', array(), PC_BUILDER_VERSION );
		wp_register_script( 'pc-builder', PC_BUILDER_PLUGIN_URL . 'assets/js/pc-builder.js', array(), PC_BUILDER_VERSION, true );
		wp_localize_script(
			'pc-builder',
			'pcbData',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'pcb_ajax' ),
				'steps'    => array_values( self::steps() ),
				'settings' => array(
					'currencySymbol' => PCB_Settings::get( 'currency_symbol', '$' ),
					'submitLabel'    => PCB_Settings::get( 'submit_label', __( 'Add Build to Cart', 'pc-builder' ) ),
					'requireAll'     => (bool) PCB_Settings::get( 'require_all_steps', 1 ),
					'allowQuantity'  => (bool) PCB_Settings::get( 'allow_quantity', 1 ),
					'stockMode'      => PCB_Settings::get( 'stock_mode', 'hide' ),
				),
				'i18n'     => array(
					'subtotal'   => __( 'Subtotal', 'pc-builder' ),
					'tax'        => __( 'Tax', 'pc-builder' ),
					'total'      => __( 'Total', 'pc-builder' ),
					'empty'      => __( 'No components available in this category yet.', 'pc-builder' ),
					'select'     => __( 'Select', 'pc-builder' ),
					'selected'   => __( 'Selected', 'pc-builder' ),
					'outOfStock' => __( 'Out of stock', 'pc-builder' ),
					'lowStock'   => __( 'Only %s left', 'pc-builder' ),
					'review'     => __( 'Review your build', 'pc-builder' ),
					'errors'     => __( 'Please fix the compatibility issues before continuing.', 'pc-builder' ),
					'quantity'   => __( 'Quantity', 'pc-builder' ),
				),
			)
		);
	}

	/**
	 * Save the current user's build (or session build for guests).
	 *
	 * @param array $build Items keyed by category.
	 * @return void
	 */
	public static function save_build( $build ) {
		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), '_pcb_build', $build );
			return;
		}
		// Guests: store in PHP session if available.
		if ( ! session_id() && ( php_sapi_name() !== 'cli' ) && headers_sent() === false ) {
			@session_start();
		}
		if ( isset( $_SESSION ) ) {
			$_SESSION['pcb_build'] = $build;
		}
	}

	/**
	 * Get the saved build for the current user/session.
	 *
	 * @return array
	 */
	public static function get_saved_build() {
		if ( is_user_logged_in() ) {
			$build = get_user_meta( get_current_user_id(), '_pcb_build', true );
			return is_array( $build ) ? $build : array();
		}
		if ( ! session_id() && ( php_sapi_name() !== 'cli' ) && headers_sent() === false ) {
			@session_start();
		}
		if ( isset( $_SESSION['pcb_build'] ) && is_array( $_SESSION['pcb_build'] ) ) {
			return $_SESSION['pcb_build'];
		}
		return array();
	}

	/**
	 * Enqueue admin assets on plugin screens only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function register_admin_assets( $hook ) {
		if ( false === strpos( $hook, 'pcb' ) ) {
			return;
		}
		wp_enqueue_style( 'pc-builder-admin', PC_BUILDER_PLUGIN_URL . 'assets/css/pc-builder.css', array(), PC_BUILDER_VERSION );
	}
}