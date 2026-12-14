=== PC Builder ===
Contributors: chrism2015a
Tags: pc builder, custom pc, components, woocommerce, configurator
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let customers build custom PCs step by step with a compatible component catalog, live pricing and compatibility checks.

== Description ==

PC Builder turns any WordPress page into a guided custom-PC configurator:

* Step-by-step wizard: case, CPU, motherboard, RAM, GPU, storage, PSU, cooling and OS.
* Component catalog managed in wp-admin (custom post type with price, stock, SKU, specs and images).
* Compatibility engine: CPU socket vs motherboard, RAM type vs motherboard, case form factor vs motherboard, and a rough PSU wattage estimate with warnings.
* Live pricing with subtotal, optional tax rate and quantity support.
* Optional WooCommerce integration: add the finished build to the cart via a placeholder product, with the full build attached as cart meta.
* Without WooCommerce, submissions are captured as "PC Build" entries in wp-admin for follow-up.
* Two shortcodes: `[pc_builder]` for the wizard and `[pc_build_summary]` to show a saved build.
* Stock handling modes: hide, disable, or show with a warning.
* Guest builds persist via PHP session; logged-in users' builds persist as user meta.
* Fully translatable (text domain `pc-builder`) and responsive.

== Installation ==

1. Upload the `pc-builder` folder to `/wp-content/plugins/`.
2. Activate the plugin through the 'Plugins' screen.
3. The starter catalog is seeded on activation. Edit or replace components under "PC Builder".
4. Add the shortcode `[pc_builder]` to any page or post.
5. Optionally configure WooCommerce integration and other options under "PC Builder → Settings".

== Frequently Asked Questions ==

= Does it work with WooCommerce? =

Yes, optionally. Enable it in settings and point it at a simple product that represents a custom build. The build details are attached to the cart item as meta.

= Can I change the steps? =

Yes, via the `pcb_builder_steps` filter, or by adding components in the categories the wizard uses (case, cpu, motherboard, ram, gpu, storage, psu, cooling, os).

== Changelog ==

= 1.0.0 =
* Initial release: component catalog, step wizard, compatibility checks, live pricing, WooCommerce integration, admin settings and starter catalog.