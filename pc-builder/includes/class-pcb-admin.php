<?php
/**
 * Admin menu, settings page and builds overview.
 *
 * @package PC_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PCB_Admin {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_order_post_type' ) );
	}

	/**
	 * Register the order-capture post type (fallback when WooCommerce is off).
	 *
	 * @return void
	 */
	public static function register_order_post_type() {
		register_post_type(
			'pcb_order',
			array(
				'labels'       => array(
					'name'          => __( 'PC Builds', 'pc-builder' ),
					'singular_name' => __( 'PC Build', 'pc-builder' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'pcb-builder',
				'menu_icon'    => 'dashicons-clipboard',
				'supports'     => array( 'title' ),
				'capability_type' => 'post',
			)
		);
	}

	/**
	 * Admin menu pages.
	 *
	 * @return void
	 */
	public static function menu() {
		add_menu_page(
			__( 'PC Builder', 'pc-builder' ),
			__( 'PC Builder', 'pc-builder' ),
			'manage_options',
			'pcb-builder',
			array( __CLASS__, 'render_settings_page' ),
			'dashicons-desktop',
			59
		);
		add_submenu_page(
			'pcb-builder',
			__( 'PC Builder Settings', 'pc-builder' ),
			__( 'Settings', 'pc-builder' ),
			'manage_options',
			'pcb-builder',
			array( __CLASS__, 'render_settings_page' )
		);
		add_submenu_page(
			'pcb-builder',
			__( 'Builder Preview', 'pc-builder' ),
			__( 'Preview Builder', 'pc-builder' ),
			'read',
			'pcb-builder-preview',
			array( __CLASS__, 'render_preview_page' )
		);
	}

	/**
	 * Register the settings option.
	 *
	 * @return void
	 */
	public static function register_settings() {
		register_setting( 'pcb_settings_group', 'pcb_settings', array( 'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ) ) );
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		$clean = PCB_Settings::defaults();

		$clean['currency']        = isset( $input['currency'] ) ? sanitize_text_field( $input['currency'] ) : $clean['currency'];
		$clean['currency_symbol'] = isset( $input['currency_symbol'] ) ? sanitize_text_field( $input['currency_symbol'] ) : $clean['currency_symbol'];
		$clean['tax_rate']        = isset( $input['tax_rate'] ) ? max( 0, min( 100, (float) $input['tax_rate'] ) ) : 0;
		$clean['builder_title']   = isset( $input['builder_title'] ) ? sanitize_text_field( $input['builder_title'] ) : $clean['builder_title'];
		$clean['submit_label']    = isset( $input['submit_label'] ) ? sanitize_text_field( $input['submit_label'] ) : $clean['submit_label'];
		$clean['success_message'] = isset( $input['success_message'] ) ? sanitize_text_field( $input['success_message'] ) : $clean['success_message'];
		$clean['require_all_steps'] = empty( $input['require_all_steps'] ) ? 0 : 1;
		$clean['allow_quantity']  = empty( $input['allow_quantity'] ) ? 0 : 1;

		$stock_modes = array( 'hide', 'disable', 'warn' );
		$clean['stock_mode'] = isset( $input['stock_mode'] ) && in_array( $input['stock_mode'], $stock_modes, true ) ? $input['stock_mode'] : 'hide';

		$clean['woocommerce']['enabled']        = empty( $input['woocommerce']['enabled'] ) ? 0 : 1;
		$clean['woocommerce']['product_id']     = isset( $input['woocommerce']['product_id'] ) ? absint( $input['woocommerce']['product_id'] ) : 0;
		$clean['woocommerce']['price_modifier'] = isset( $input['woocommerce']['price_modifier'] ) && 'add' === $input['woocommerce']['price_modifier'] ? 'add' : 'replace';

		return $clean;
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = PCB_Settings::all();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'PC Builder Settings', 'pc-builder' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'pcb_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="pcb_builder_title"><?php esc_html_e( 'Builder title', 'pc-builder' ); ?></label></th>
						<td><input type="text" id="pcb_builder_title" name="pcb_settings[builder_title]" value="<?php echo esc_attr( $s['builder_title'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="pcb_submit_label"><?php esc_html_e( 'Submit button label', 'pc-builder' ); ?></label></th>
						<td><input type="text" id="pcb_submit_label" name="pcb_settings[submit_label]" value="<?php echo esc_attr( $s['submit_label'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="pcb_success_message"><?php esc_html_e( 'Success message', 'pc-builder' ); ?></label></th>
						<td><input type="text" id="pcb_success_message" name="pcb_settings[success_message]" value="<?php echo esc_attr( $s['success_message'] ); ?>" class="large-text" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="pcb_currency_symbol"><?php esc_html_e( 'Currency symbol', 'pc-builder' ); ?></label></th>
						<td><input type="text" id="pcb_currency_symbol" name="pcb_settings[currency_symbol]" value="<?php echo esc_attr( $s['currency_symbol'] ); ?>" size="6" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="pcb_tax_rate"><?php esc_html_e( 'Tax rate (%)', 'pc-builder' ); ?></label></th>
						<td><input type="number" step="0.01" min="0" max="100" id="pcb_tax_rate" name="pcb_settings[tax_rate]" value="<?php echo esc_attr( $s['tax_rate'] ); ?>" size="6" /></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Options', 'pc-builder' ); ?></th>
						<td>
							<label><input type="checkbox" name="pcb_settings[require_all_steps]" value="1" <?php checked( $s['require_all_steps'], 1 ); ?> /> <?php esc_html_e( 'Require every step to be completed', 'pc-builder' ); ?></label><br />
							<label><input type="checkbox" name="pcb_settings[allow_quantity]" value="1" <?php checked( $s['allow_quantity'], 1 ); ?> /> <?php esc_html_e( 'Allow quantities greater than one', 'pc-builder' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="pcb_stock_mode"><?php esc_html_e( 'Out-of-stock components', 'pc-builder' ); ?></label></th>
						<td>
							<select id="pcb_stock_mode" name="pcb_settings[stock_mode]">
								<option value="hide" <?php selected( $s['stock_mode'], 'hide' ); ?>><?php esc_html_e( 'Hide them', 'pc-builder' ); ?></option>
								<option value="disable" <?php selected( $s['stock_mode'], 'disable' ); ?>><?php esc_html_e( 'Show but disable', 'pc-builder' ); ?></option>
								<option value="warn" <?php selected( $s['stock_mode'], 'warn' ); ?>><?php esc_html_e( 'Show with a warning', 'pc-builder' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row" colspan="2"><h2><?php esc_html_e( 'WooCommerce integration', 'pc-builder' ); ?></h2></th>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable', 'pc-builder' ); ?></th>
						<td><label><input type="checkbox" name="pcb_settings[woocommerce][enabled]" value="1" <?php checked( $s['woocommerce']['enabled'], 1 ); ?> /> <?php esc_html_e( 'Add finished builds to the WooCommerce cart', 'pc-builder' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><label for="pcb_woo_product"><?php esc_html_e( 'Cart product ID', 'pc-builder' ); ?></label></th>
						<td>
							<input type="number" min="0" id="pcb_woo_product" name="pcb_settings[woocommerce][product_id]" value="<?php echo esc_attr( $s['woocommerce']['product_id'] ); ?>" size="6" />
							<p class="description"><?php esc_html_e( 'ID of a simple product used to represent a custom build in the cart.', 'pc-builder' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render an embedded preview of the builder.
	 *
	 * @return void
	 */
	public static function render_preview_page() {
		if ( ! current_user_can( 'read' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'PC Builder Preview', 'pc-builder' ); ?></h1>
			<p><?php esc_html_e( 'This is how the builder looks on the frontend. Use the shortcode [pc_builder] on any page or post.', 'pc-builder' ); ?></p>
			<?php echo do_shortcode( '[pc_builder]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<?php
	}
}