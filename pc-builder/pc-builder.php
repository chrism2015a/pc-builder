<?php
/**
 * Plugin Name:       PC Builder
 * Plugin URI:        https://github.com/chrism2015a/pc-builder
 * Description:        Lets customers build custom PCs step by step with a compatible component catalog, live pricing and a build summary they can send to cart or email.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            chrism2015a
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pc-builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PC_BUILDER_VERSION', '1.0.0' );
define( 'PC_BUILDER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PC_BUILDER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once PC_BUILDER_PLUGIN_DIR . 'includes/class-pcb-settings.php';
require_once PC_BUILDER_PLUGIN_DIR . 'includes/class-pcb-components.php';
require_once PC_BUILDER_PLUGIN_DIR . 'includes/class-pcb-compatibility.php';
require_once PC_BUILDER_PLUGIN_DIR . 'includes/class-pcb-builder.php';
require_once PC_BUILDER_PLUGIN_DIR . 'includes/class-pcb-shortcodes.php';
require_once PC_BUILDER_PLUGIN_DIR . 'includes/class-pcb-ajax.php';
require_once PC_BUILDER_PLUGIN_DIR . 'includes/class-pcb-admin.php';

/**
 * Seed the starter component catalog on first activation.
 */
function pcb_activate() {
	PCB_Components::seed_catalog();
}
register_activation_hook( __FILE__, 'pcb_activate' );

/**
 * Bootstrap the plugin.
 */
function pcb_init() {
	PCB_Settings::init();
	PCB_Components::init();
	PCB_Builder::init();
	PCB_Shortcodes::init();
	PCB_Ajax::init();
	PCB_Admin::init();
}
add_action( 'plugins_loaded', 'pcb_init' );