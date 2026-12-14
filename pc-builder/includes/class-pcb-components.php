<?php
/**
 * Component catalog stored as a custom post type "pcb_component".
 *
 * @package PC_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PCB_Components {

	const POST_TYPE = 'pcb_component';
	const NONCE     = 'pcb_component_meta';

	/**
	 * Register post type, taxonomies and meta boxes.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'init', array( __CLASS__, 'register_taxonomy' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_meta' ), 10, 2 );
	}

	/**
	 * Component catalog post type.
	 *
	 * @return void
	 */
	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'PC Components', 'pc-builder' ),
					'singular_name' => __( 'PC Component', 'pc-builder' ),
					'add_new_item'  => __( 'Add New Component', 'pc-builder' ),
					'edit_item'     => __( 'Edit Component', 'pc-builder' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'pcb-builder',
				'menu_icon'    => 'dashicons-desktop',
				'supports'     => array( 'title', 'editor', 'thumbnail' ),
				'capability_type' => 'post',
			)
		);
	}

	/**
	 * Category taxonomy (case, cpu, motherboard, gpu, ram, storage, psu, cooling, case-fans, os).
	 *
	 * @return void
	 */
	public static function register_taxonomy() {
		register_taxonomy(
			'pcb_category',
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Component Categories', 'pc-builder' ),
					'singular_name' => __( 'Component Category', 'pc-builder' ),
				),
				'hierarchical' => true,
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => false,
			)
		);
	}

	/**
	 * Meta boxes for price, stock and compatibility attributes.
	 *
	 * @return void
	 */
	public static function add_meta_boxes() {
		add_meta_box(
			'pcb_component_details',
			__( 'Component Details', 'pc-builder' ),
			array( __CLASS__, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Render the details meta box.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_meta_box( $post ) {
		wp_nonce_field( self::NONCE, 'pcb_meta_nonce' );

		$price      = get_post_meta( $post->ID, '_pcb_price', true );
		$sku        = get_post_meta( $post->ID, '_pcb_sku', true );
		$stock      = get_post_meta( $post->ID, '_pcb_stock', true );
		$image_url  = get_post_meta( $post->ID, '_pcb_image_url', true );
		$socket     = get_post_meta( $post->ID, '_pcb_socket', true );
		$ram_type   = get_post_meta( $post->ID, '_pcb_ram_type', true );
		$form       = get_post_meta( $post->ID, '_pcb_form_factor', true );
		$wattage    = get_post_meta( $post->ID, '_pcb_wattage', true );
		$specs      = get_post_meta( $post->ID, '_pcb_specs', true );

		$ram_types = array( 'DDR3', 'DDR4', 'DDR5' );
		$form_factors = array( 'ATX', 'Micro-ATX', 'Mini-ITX', 'E-ATX' );
		?>
		<table class="form-table">
			<tr>
				<th><label for="pcb_price"><?php esc_html_e( 'Price', 'pc-builder' ); ?></label></th>
				<td><input type="number" step="0.01" min="0" name="pcb_price" id="pcb_price" value="<?php echo esc_attr( $price ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="pcb_sku"><?php esc_html_e( 'SKU', 'pc-builder' ); ?></label></th>
				<td><input type="text" name="pcb_sku" id="pcb_sku" value="<?php echo esc_attr( $sku ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><label for="pcb_stock"><?php esc_html_e( 'Stock quantity', 'pc-builder' ); ?></label></th>
				<td><input type="number" min="0" name="pcb_stock" id="pcb_stock" value="<?php echo esc_attr( $stock ); ?>" class="small-text" /></td>
			</tr>
			<tr>
				<th><label for="pcb_image_url"><?php esc_html_e( 'Image URL (optional)', 'pc-builder' ); ?></label></th>
				<td><input type="url" name="pcb_image_url" id="pcb_image_url" value="<?php echo esc_attr( $image_url ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Leave empty to use featured image', 'pc-builder' ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="pcb_socket"><?php esc_html_e( 'CPU socket (CPUs & motherboards)', 'pc-builder' ); ?></label></th>
				<td>
					<input type="text" name="pcb_socket" id="pcb_socket" value="<?php echo esc_attr( $socket ); ?>" class="regular-text" placeholder="e.g. LGA1700, AM5" list="pcb_socket_list" />
					<datalist id="pcb_socket_list">
						<option value="LGA1200"></option>
						<option value="LGA1700"></option>
						<option value="AM4"></option>
						<option value="AM5"></option>
					</datalist>
				</td>
			</tr>
			<tr>
				<th><label for="pcb_ram_type"><?php esc_html_e( 'Memory type (motherboards & RAM)', 'pc-builder' ); ?></label></th>
				<td>
					<select name="pcb_ram_type" id="pcb_ram_type">
						<option value=""><?php esc_html_e( '—', 'pc-builder' ); ?></option>
						<?php foreach ( $ram_types as $rt ) : ?>
							<option value="<?php echo esc_attr( $rt ); ?>" <?php selected( $ram_type, $rt ); ?>><?php echo esc_html( $rt ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="pcb_form_factor"><?php esc_html_e( 'Form factor (cases, motherboards, PSUs)', 'pc-builder' ); ?></label></th>
				<td>
					<select name="pcb_form_factor" id="pcb_form_factor">
						<option value=""><?php esc_html_e( '—', 'pc-builder' ); ?></option>
						<?php foreach ( $form_factors as $ff ) : ?>
							<option value="<?php echo esc_attr( $ff ); ?>" <?php selected( $form, $ff ); ?>><?php echo esc_html( $ff ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="pcb_wattage"><?php esc_html_e( 'Wattage (PSUs)', 'pc-builder' ); ?></label></th>
				<td><input type="number" min="0" name="pcb_wattage" id="pcb_wattage" value="<?php echo esc_attr( $wattage ); ?>" class="small-text" /></td>
			</tr>
			<tr>
				<th><label for="pcb_specs"><?php esc_html_e( 'Specs (one per line, "Label: value")', 'pc-builder' ); ?></label></th>
				<td><textarea name="pcb_specs" id="pcb_specs" rows="4" class="large-text"><?php echo esc_textarea( $specs ); ?></textarea></td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save meta box values.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public static function save_meta( $post_id, $post ) {
		if ( ! isset( $_POST['pcb_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pcb_meta_nonce'] ) ), self::NONCE ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$text_fields = array(
			'pcb_price'     => '_pcb_price',
			'pcb_sku'       => '_pcb_sku',
			'pcb_stock'     => '_pcb_stock',
			'pcb_image_url' => '_pcb_image_url',
			'pcb_socket'    => '_pcb_socket',
			'pcb_ram_type'  => '_pcb_ram_type',
			'pcb_form_factor' => '_pcb_form_factor',
			'pcb_wattage'   => '_pcb_wattage',
			'pcb_specs'     => '_pcb_specs',
		);

		foreach ( $text_fields as $field => $meta_key ) {
			if ( isset( $_POST[ $field ] ) ) {
				update_post_meta( $post_id, $meta_key, sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) );
			}
		}
	}

	/**
	 * Get components of a category as arrays for the frontend.
	 *
	 * @param string $category Category slug.
	 * @return array
	 */
	public static function get_by_category( $category ) {
		$query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'posts_per_page' => -1,
				'post_status'    => 'publish',
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => 'pcb_category',
						'field'    => 'slug',
						'terms'    => sanitize_title( $category ),
					),
				),
			)
		);

		$items = array();
		foreach ( $query->posts as $post ) {
			$items[] = self::to_array( $post );
		}
		wp_reset_postdata();

		return $items;
	}

	/**
	 * Convert a component post to a frontend-safe array.
	 *
	 * @param WP_Post $post Component post.
	 * @return array
	 */
	public static function to_array( $post ) {
		$specs_raw = get_post_meta( $post->ID, '_pcb_specs', true );
		$specs     = array();
		foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $specs_raw ) ) ) as $line ) {
			if ( false !== strpos( $line, ':' ) ) {
				list( $k, $v ) = array_map( 'trim', explode( ':', $line, 2 ) );
				$specs[ $k ] = $v;
			}
		}

		$thumbnail = get_the_post_thumbnail_url( $post, 'medium' );
		$image     = get_post_meta( $post->ID, '_pcb_image_url', true );

		return array(
			'id'          => $post->ID,
			'name'        => get_the_title( $post ),
			'category'    => get_post_meta( $post->ID, '_pcb_category', true ) ? '' : '',
			'price'       => (float) get_post_meta( $post->ID, '_pcb_price', true ),
			'sku'         => get_post_meta( $post->ID, '_pcb_sku', true ),
			'stock'       => '' === get_post_meta( $post->ID, '_pcb_stock', true ) ? null : (int) get_post_meta( $post->ID, '_pcb_stock', true ),
			'image'       => $image ? $image : $thumbnail,
			'description' => wp_strip_all_tags( apply_filters( 'the_content', $post->post_content ) ),
			'socket'      => get_post_meta( $post->ID, '_pcb_socket', true ),
			'ram_type'    => get_post_meta( $post->ID, '_pcb_ram_type', true ),
			'form_factor' => get_post_meta( $post->ID, '_pcb_form_factor', true ),
			'wattage'     => (int) get_post_meta( $post->ID, '_pcb_wattage', true ),
			'specs'       => $specs,
		);
	}

	/**
	 * Seed a small starter catalog so the builder works out of the box.
	 *
	 * @return void
	 */
	public static function seed_catalog() {
		if ( get_option( 'pcb_seeded' ) ) {
			return;
		}

		$categories = array(
			'cpu'         => array( 'label' => __( 'Processors', 'pc-builder' ), 'socket' => '' ),
			'motherboard' => array( 'label' => __( 'Motherboards', 'pc-builder' ), 'socket' => '' ),
			'gpu'         => array( 'label' => __( 'Graphics Cards', 'pc-builder' ), 'socket' => '' ),
			'ram'         => array( 'label' => __( 'Memory', 'pc-builder' ), 'ram_type' => '' ),
			'storage'     => array( 'label' => __( 'Storage', 'pc-builder' ), 'socket' => '' ),
			'psu'         => array( 'label' => __( 'Power Supplies', 'pc-builder' ), 'wattage' => 0 ),
			'case'        => array( 'label' => __( 'Cases', 'pc-builder' ), 'form_factor' => '' ),
			'cooling'     => array( 'label' => __( 'Cooling', 'pc-builder' ), 'socket' => '' ),
			'os'          => array( 'label' => __( 'Operating System', 'pc-builder' ), 'socket' => '' ),
		);

		$cat_ids = array();
		foreach ( $categories as $slug => $cat ) {
			$term = wp_insert_term( $cat['label'], 'pcb_category', array( 'slug' => $slug ) );
			if ( ! is_wp_error( $term ) ) {
				$cat_ids[ $slug ] = (int) $term['term_id'];
			}
		}

		$items = array(
			array( 'cpu', 'Intel Core i5-12400F', 179.00, array( 'socket' => 'LGA1700', 'Cores' => '6', 'Threads' => '12', 'Base clock' => '2.5 GHz' ) ),
			array( 'cpu', 'Intel Core i7-12700K', 319.00, array( 'socket' => 'LGA1700', 'Cores' => '12', 'Threads' => '20', 'Base clock' => '3.6 GHz' ) ),
			array( 'cpu', 'AMD Ryzen 5 5600X', 199.00, array( 'socket' => 'AM4', 'Cores' => '6', 'Threads' => '12', 'Base clock' => '3.7 GHz' ) ),
			array( 'cpu', 'AMD Ryzen 7 7800X3D', 349.00, array( 'socket' => 'AM5', 'Cores' => '8', 'Threads' => '16', 'Base clock' => '4.2 GHz' ) ),
			array( 'motherboard', 'MSI PRO B660M-A', 129.00, array( 'socket' => 'LGA1700', 'ram_type' => 'DDR4', 'form_factor' => 'Micro-ATX' ) ),
			array( 'motherboard', 'ASUS ROG STRIX B650-A', 229.00, array( 'socket' => 'AM5', 'ram_type' => 'DDR5', 'form_factor' => 'ATX' ) ),
			array( 'gpu', 'NVIDIA RTX 4060', 299.00, array( 'VRAM' => '8 GB GDDR6' ) ),
			array( 'gpu', 'NVIDIA RTX 4070 Super', 599.00, array( 'VRAM' => '12 GB GDDR6X' ) ),
			array( 'gpu', 'AMD RX 7800 XT', 499.00, array( 'VRAM' => '16 GB GDDR6' ) ),
			array( 'ram', 'Corsair Vengeance 16GB DDR4-3200', 49.00, array( 'ram_type' => 'DDR4', 'Capacity' => '16 GB' ) ),
			array( 'ram', 'G.Skill Trident Z5 32GB DDR5-6000', 119.00, array( 'ram_type' => 'DDR5', 'Capacity' => '32 GB' ) ),
			array( 'storage', 'Samsung 970 EVO Plus 1TB NVMe', 89.00, array( 'Interface' => 'NVMe', 'Capacity' => '1 TB' ) ),
			array( 'storage', 'Seagate Barracuda 2TB HDD', 54.00, array( 'Interface' => 'SATA', 'Capacity' => '2 TB' ) ),
			array( 'psu', 'Corsair RM750e 750W', 94.00, array( 'wattage' => 750, 'Efficiency' => '80+ Gold' ) ),
			array( 'psu', 'be quiet! Pure Power 12 M 550W', 84.00, array( 'wattage' => 550, 'Efficiency' => '80+ Gold' ) ),
			array( 'case', 'Fractal Design Focus 2', 79.00, array( 'form_factor' => 'ATX', 'Side panel' => 'Tempered glass' ) ),
			array( 'case', 'NZXT H5 Flow', 89.00, array( 'form_factor' => 'ATX', 'Side panel' => 'Tempered glass' ) ),
			array( 'cooling', 'Cooler Master Hyper 212', 34.00, array( 'Type' => 'Air', 'Socket' => 'Universal' ) ),
			array( 'cooling', 'Arctic Liquid Freezer II 240', 99.00, array( 'Type' => 'AIO Liquid', 'Radiator' => '240 mm' ) ),
			array( 'os', 'Windows 11 Home', 119.00, array( 'Type' => 'Retail box' ) ),
		);

		foreach ( $items as $item ) {
			list( $cat, $title, $price, $meta ) = $item;
			$post_id = wp_insert_post(
				array(
					'post_type'   => self::POST_TYPE,
					'post_status' => 'publish',
					'post_title'  => $title,
				)
			);
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				continue;
			}
			if ( isset( $cat_ids[ $cat ] ) ) {
				wp_set_object_terms( $post_id, array( $cat_ids[ $cat ] ), 'pcb_category' );
			}
			update_post_meta( $post_id, '_pcb_price', $price );
			update_post_meta( $post_id, '_pcb_stock', 10 );
			foreach ( $meta as $k => $v ) {
				update_post_meta( $post_id, '_pcb_' . $k, $v );
			}
			$lines = array();
			foreach ( $meta as $k => $v ) {
				$lines[] = ucfirst( str_replace( '_', ' ', $k ) ) . ': ' . $v;
			}
			update_post_meta( $post_id, '_pcb_specs', implode( "\n", $lines ) );
		}

		update_option( 'pcb_seeded', 1 );
	}
}