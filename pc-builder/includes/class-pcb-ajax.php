<?php
/**
 * AJAX endpoints used by the builder frontend.
 *
 * @package PC_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PCB_Ajax {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_ajax_pcb_get_catalog', array( __CLASS__, 'get_catalog' ) );
		add_action( 'wp_ajax_nopriv_pcb_get_catalog', array( __CLASS__, 'get_catalog' ) );
		add_action( 'wp_ajax_pcb_check_compatibility', array( __CLASS__, 'check_compatibility' ) );
		add_action( 'wp_ajax_nopriv_pcb_check_compatibility', array( __CLASS__, 'check_compatibility' ) );
		add_action( 'wp_ajax_pcb_save_build', array( __CLASS__, 'save_build' ) );
		add_action( 'wp_ajax_nopriv_pcb_save_build', array( __CLASS__, 'save_build' ) );
		add_action( 'wp_ajax_pcb_add_to_cart', array( __CLASS__, 'add_to_cart' ) );
		add_action( 'wp_ajax_nopriv_pcb_add_to_cart', array( __CLASS__, 'add_to_cart' ) );
	}

	/**
	 * Verify the request nonce or send 403 and die.
	 *
	 * @return void
	 */
	private static function verify_nonce() {
		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : '';
		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'pcb_ajax' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please reload the page.', 'pc-builder' ) ), 403 );
		}
	}

	/**
	 * Return the catalog for one step.
	 *
	 * @return void
	 */
	public static function get_catalog() {
		self::verify_nonce();

		$step = isset( $_REQUEST['step'] ) ? sanitize_key( wp_unslash( $_REQUEST['step'] ) ) : '';
		if ( '' === $step ) {
			wp_send_json_error( array( 'message' => __( 'Missing step.', 'pc-builder' ) ), 400 );
		}

		wp_send_json_success(
			array(
				'step'  => $step,
				'items' => PCB_Builder::catalog_for_step( $step ),
			)
		);
	}

	/**
	 * Validate a partial or full build for compatibility issues.
	 *
	 * @return void
	 */
	public static function check_compatibility() {
		self::verify_nonce();

		$raw   = isset( $_REQUEST['build'] ) ? wp_unslash( $_REQUEST['build'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$build = json_decode( $raw, true );
		if ( ! is_array( $build ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid build data.', 'pc-builder' ) ), 400 );
		}

		// Re-hydrate items from the catalog so prices can't be tampered with.
		$clean = array();
		foreach ( $build as $category => $item ) {
			$category = sanitize_key( $category );
			$id       = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
			if ( ! $id ) {
				continue;
			}
			$post = get_post( $id );
			if ( ! $post || PCB_Components::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
				continue;
			}
			$clean[ $category ] = PCB_Components::to_array( $post );
		}

		wp_send_json_success(
			array(
				'issues' => PCB_Compatibility::validate( $clean ),
				'build'  => $clean,
			)
		);
	}

	/**
	 * Persist the build for the current user/session.
	 *
	 * @return void
	 */
	public static function save_build() {
		self::verify_nonce();

		$raw   = isset( $_REQUEST['build'] ) ? wp_unslash( $_REQUEST['build'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$build = json_decode( $raw, true );
		if ( ! is_array( $build ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid build data.', 'pc-builder' ) ), 400 );
		}

		$clean = self::sanitize_build( $build );
		PCB_Builder::save_build( $clean );

		wp_send_json_success( array( 'saved' => true ) );
	}

	/**
	 * Sanitize a client-submitted build to catalog-verified items.
	 *
	 * @param array $build Raw build map.
	 * @return array
	 */
	private static function sanitize_build( $build ) {
		$clean = array();
		foreach ( $build as $category => $item ) {
			$category = sanitize_key( $category );
			$id       = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
			$qty      = isset( $item['qty'] ) ? max( 1, min( 99, absint( $item['qty'] ) ) ) : 1;
			if ( ! $id ) {
				continue;
			}
			$post = get_post( $id );
			if ( ! $post || PCB_Components::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
				continue;
			}
			$data            = PCB_Components::to_array( $post );
			$data['category'] = $category;
			$data['qty']      = $qty;
			$clean[ $category ] = $data;
		}
		return $clean;
	}

	/**
	 * Add the finished build to WooCommerce (or store as an order note fallback).
	 *
	 * @return void
	 */
	public static function add_to_cart() {
		self::verify_nonce();

		$raw   = isset( $_REQUEST['build'] ) ? wp_unslash( $_REQUEST['build'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$build = json_decode( $raw, true );
		if ( ! is_array( $build ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid build data.', 'pc-builder' ) ), 400 );
		}

		$clean = self::sanitize_build( $build );
		if ( empty( $clean ) ) {
			wp_send_json_error( array( 'message' => __( 'Your build is empty.', 'pc-builder' ) ), 400 );
		}

		PCB_Builder::save_build( $clean );

		$woo = PCB_Settings::get( 'woocommerce', array() );
		if ( ! empty( $woo['enabled'] ) && function_exists( 'WC' ) && ! empty( $woo['product_id'] ) ) {
			self::add_to_woocommerce( $clean, $woo );
		} else {
			// Fallback: record a pending "order" post so admins can follow up.
			$post_id = wp_insert_post(
				array(
					'post_type'   => 'pcb_order',
					'post_status' => 'pending',
					'post_title'  => sprintf(
						/* translators: 1: date, 2: user id or guest */
						__( 'Custom PC build %1$s (%2$s)', 'pc-builder' ),
						gi18n_date( 'Y-m-d H:i' ),
						is_user_logged_in() ? (string) get_current_user_id() : __( 'guest', 'pc-builder' )
					),
				)
			);
			if ( $post_id && ! is_wp_error( $post_id ) ) {
				update_post_meta( $post_id, '_pcb_items', $clean );
			}
		}

		/**
		 * Fires after a build has been submitted.
		 *
		 * @param array $clean Sanitized build items.
		 */
		do_action( 'pcb_build_submitted', $clean );

		wp_send_json_success(
			array(
				'message' => PCB_Settings::get( 'success_message', __( 'Your build was submitted!', 'pc-builder' ) ),
			)
		);
	}

	/**
	 * Add the build as a configurable-ish line item via a WooCommerce product.
	 *
	 * @param array $clean Sanitized build.
	 * @param array $woo   WooCommerce settings.
	 * @return void
	 */
	private static function add_to_woocommerce( $clean, $woo ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		$product = wc_get_product( absint( $woo['product_id'] ) );
		if ( ! $product ) {
			return;
		}

		$qty = 1;
		if ( ! empty( $clean ) ) {
			$first = reset( $clean );
			$qty   = isset( $first['qty'] ) ? (int) $first['qty'] : 1;
		}

		WC()->cart->add_to_cart( $product->get_id(), max( 1, $qty ) );

		// Attach the build details as cart item meta on the next matching item.
		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( (int) $cart_item['product_id'] === $product->get_id() ) {
				$summary = array();
				foreach ( $clean as $item ) {
					$summary[] = sprintf( '%s: %s x%d', $item['category'], $item['name'], $item['qty'] );
				}
				WC()->cart->set_cart_item_data( $cart_item_key, '_pcb_build', implode( ' | ', $summary ) );
				break;
			}
		}
	}
}