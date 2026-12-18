<?php
/**
 * Plugin Name:       EHS Safe Pass Booking Funnel
 * Description:       Mobile-first Safe Pass booking funnel (location → date → extras → checkout) that uses the existing WooCommerce Safe Pass products, basket and checkout. Add the shortcode [ehs_safe_pass_booking] to a page.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            EHS International
 * Text Domain:       ehs-spb
 */

defined( 'ABSPATH' ) || exit;

define( 'EHS_SPB_VERSION', '1.0.0' );
define( 'EHS_SPB_FILE', __FILE__ );
define( 'EHS_SPB_DIR', plugin_dir_path( __FILE__ ) );
define( 'EHS_SPB_URL', plugin_dir_url( __FILE__ ) );

require_once EHS_SPB_DIR . 'includes/class-ehs-spb-catalogue.php';
require_once EHS_SPB_DIR . 'includes/class-ehs-spb.php';

add_action( 'plugins_loaded', array( 'EHS_SPB', 'init' ) );
