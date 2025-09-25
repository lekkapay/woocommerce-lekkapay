<?php
/**
 * Plugin Name: WooCommerce LekkaPay Gateway
 * Plugin URI: https://github.com/lekkapay/woocommerce-lekkapay
 * Description: Accept payments via LekkaPay's Hosted Payment Page - Cards, Instant EFT, Vouchers, Crypto, and more.
 * Version: 1.0.2
 * Author: LekkaPay
 * Author URI: https://lekkapay.com
 * Text Domain: woocommerce-lekkapay
 * Domain Path: /languages
 * Requires at least: 6.3
 * Tested up to: 6.4
 * Requires PHP: 8.0
 * WC requires at least: 8.0
 * WC tested up to: 8.5
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WC_LEKKAPAY_VERSION' ) ) {
	define( 'WC_LEKKAPAY_VERSION', '1.0.2' );
}

if ( ! defined( 'WC_LEKKAPAY_PLUGIN_FILE' ) ) {
	define( 'WC_LEKKAPAY_PLUGIN_FILE', __FILE__ );
}

if ( ! defined( 'WC_LEKKAPAY_PLUGIN_URL' ) ) {
	define( 'WC_LEKKAPAY_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

if ( ! defined( 'WC_LEKKAPAY_PLUGIN_PATH' ) ) {
	define( 'WC_LEKKAPAY_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
}

/**
 * Initialize the LekkaPay gateway plugin.
 */
function wc_lekkapay_init() {
	// Check if WooCommerce is active
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		add_action( 'admin_notices', 'wc_lekkapay_missing_wc_notice' );
		return;
	}

	// Load plugin text domain
	load_plugin_textdomain( 'woocommerce-lekkapay', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );

	// Include required files
	require_once WC_LEKKAPAY_PLUGIN_PATH . 'includes/class-lekkapay-logger.php';
	require_once WC_LEKKAPAY_PLUGIN_PATH . 'includes/class-lekkapay-api-client.php';
	require_once WC_LEKKAPAY_PLUGIN_PATH . 'includes/class-lekkapay-webhook-handler.php';
	require_once WC_LEKKAPAY_PLUGIN_PATH . 'includes/traits/trait-order-utils.php';
	require_once WC_LEKKAPAY_PLUGIN_PATH . 'includes/class-wc-gateway-lekkapay.php';

	// Add the gateway to WooCommerce
	add_filter( 'woocommerce_payment_gateways', 'wc_lekkapay_add_gateway' );

	// Declare HPOS compatibility
	add_action( 'before_woocommerce_init', function() {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	} );
}

/**
 * Add LekkaPay gateway to WooCommerce.
 *
 * @param array $gateways Array of payment gateways.
 * @return array
 */
function wc_lekkapay_add_gateway( $gateways ) {
	$gateways[] = 'WC_Gateway_Lekkapay';
	return $gateways;
}

/**
 * Add WooCommerce Blocks support.
 */
function wc_lekkapay_woocommerce_block_support() {
	if ( class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
		require_once dirname( __FILE__ ) . '/includes/class-wc-lekkapay-blocks-support.php';
		add_action(
			'woocommerce_blocks_payment_method_type_registration',
			function( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
				$payment_method_registry->register( new WC_Gateway_Lekkapay_Blocks_Support() );
			}
		);
	}
}
add_action( 'woocommerce_blocks_loaded', 'wc_lekkapay_woocommerce_block_support' );

/**
 * Display notice if WooCommerce is not active.
 */
function wc_lekkapay_missing_wc_notice() {
	echo '<div class="error"><p><strong>' . 
		esc_html__( 'LekkaPay Gateway requires WooCommerce to be installed and active.', 'woocommerce-lekkapay' ) . 
		'</strong></p></div>';
}

/**
 * Plugin activation hook.
 */
function wc_lekkapay_activate() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die( __( 'Please install and activate WooCommerce before activating LekkaPay Gateway.', 'woocommerce-lekkapay' ) );
	}
}

register_activation_hook( __FILE__, 'wc_lekkapay_activate' );

// Initialize the plugin
add_action( 'plugins_loaded', 'wc_lekkapay_init' );