<?php
/**
 * Shortcodes for embedding the builder on pages.
 *
 * @package PC_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PCB_Shortcodes {

	/**
	 * Register shortcodes.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'pc_builder', array( __CLASS__, 'render_builder' ) );
		add_shortcode( 'pc_build_summary', array( __CLASS__, 'render_summary' ) );
	}

	/**
	 * [pc_builder] - the interactive wizard.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_builder( $atts ) {
		$atts = shortcode_atts(
			array(
				'title' => PCB_Settings::get( 'builder_title', __( 'Build Your Custom PC', 'pc-builder' ) ),
			),
			$atts,
			'pc_builder'
		);

		wp_enqueue_style( 'pc-builder' );
		wp_enqueue_script( 'pc-builder' );

		ob_start();
		?>
		<div class="pcb-app" id="pcb-app">
			<h2 class="pcb-title"><?php echo esc_html( $atts['title'] ); ?></h2>
			<div class="pcb-steps-nav" id="pcb-steps-nav" role="tablist" aria-label="<?php esc_attr_e( 'Build steps', 'pc-builder' ); ?>"></div>
			<div class="pcb-step-panel" id="pcb-step-panel"></div>
			<div class="pcb-footer">
				<button type="button" class="pcb-btn pcb-btn-secondary" id="pcb-prev" style="display:none;">&larr; <?php esc_html_e( 'Back', 'pc-builder' ); ?></button>
				<div class="pcb-price-box" id="pcb-price-box"></div>
				<button type="button" class="pcb-btn pcb-btn-primary" id="pcb-next" disabled><?php esc_html_e( 'Next', 'pc-builder' ); ?> &rarr;</button>
			</div>
			<div class="pcb-issues" id="pcb-issues" aria-live="polite"></div>
			<div class="pcb-result" id="pcb-result"></div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * [pc_build_summary] - shows the last saved build for the current user/session.
	 *
	 * @return string
	 */
	public static function render_summary() {
		$build = PCB_Builder::get_saved_build();
		if ( empty( $build['items'] ) ) {
			return '<p class="pcb-summary-empty">' . esc_html__( 'You have not saved a PC build yet.', 'pc-builder' ) . '</p>';
		}

		wp_enqueue_style( 'pc-builder' );

		$total = 0.0;
		foreach ( $build['items'] as $item ) {
			$total += (float) $item['price'] * max( 1, (int) $item['qty'] );
		}

		ob_start();
		?>
		<div class="pcb-summary">
			<h3><?php esc_html_e( 'Your saved PC build', 'pc-builder' ); ?></h3>
			<ul class="pcb-summary-list">
				<?php foreach ( $build['items'] as $item ) : ?>
					<li>
						<span class="pcb-summary-cat"><?php echo esc_html( ucwords( str_replace( '-', ' ', $item['category'] ) ) ); ?>:</span>
						<strong><?php echo esc_html( $item['name'] ); ?></strong>
						<?php if ( (int) $item['qty'] > 1 ) : ?>
							<span class="pcb-summary-qty">x<?php echo esc_html( (int) $item['qty'] ); ?></span>
						<?php endif; ?>
						<span class="pcb-summary-price"><?php echo esc_html( PCB_Settings::format_price( $item['price'] ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="pcb-summary-total">
				<?php esc_html_e( 'Total', 'pc-builder' ); ?>:
				<strong><?php echo esc_html( PCB_Settings::format_price( $total ) ); ?></strong>
			</p>
		</div>
		<?php
		return ob_get_clean();
	}
}