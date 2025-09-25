<?php

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * LekkaPay payment method integration for WooCommerce Blocks.
 */
final class WC_Gateway_Lekkapay_Blocks_Support extends AbstractPaymentMethodType {

	/**
	 * The gateway instance.
	 *
	 * @var WC_Gateway_Lekkapay
	 */
	private $gateway;

	/**
	 * Payment method name/id/slug.
	 *
	 * @var string
	 */
	protected $name = 'lekkapay';

	/**
	 * Initializes the payment method type.
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_lekkapay_settings', [] );
		$gateways       = WC()->payment_gateways->payment_gateways();
		$this->gateway  = $gateways[ $this->name ];
	}

	/**
	 * Returns if this payment method should be active. If false, the scripts will not be enqueued.
	 *
	 * @return boolean
	 */
	public function is_active() {
		return $this->gateway->is_available();
	}

	/**
	 * Returns an array of scripts/handles to be registered for this payment method.
	 *
	 * @return array
	 */
	public function get_payment_method_script_handles() {
		$script_path       = '/assets/js/frontend/blocks.js';
		$script_asset_path = WC_LEKKAPAY_PLUGIN_PATH . 'assets/js/frontend/blocks.asset.php';
		$script_asset      = file_exists( $script_asset_path )
			? require( $script_asset_path )
			: array(
				'dependencies' => array(
					'wc-blocks-registry',
					'wc-settings',
					'wp-element',
					'wp-html-entities',
					'wp-i18n',
				),
				'version'      => WC_LEKKAPAY_VERSION,
			);
		$script_url        = WC_LEKKAPAY_PLUGIN_URL . $script_path;

		wp_register_script(
			'wc-lekkapay-blocks',
			$script_url,
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);

		// Register and enqueue styles
		wp_register_style(
			'wc-lekkapay-blocks',
			WC_LEKKAPAY_PLUGIN_URL . 'assets/css/blocks.css',
			[],
			WC_LEKKAPAY_VERSION
		);
		wp_enqueue_style( 'wc-lekkapay-blocks' );

		// Localize script with payment method data
		wp_localize_script(
			'wc-lekkapay-blocks',
			'wc_lekkapay_params',
			array(
				'title'            => $this->get_setting( 'title' ),
				'description'      => $this->get_setting( 'description' ),
				'logo_url'         => WC_LEKKAPAY_PLUGIN_URL . 'assets/img/icon-lekkapay.png',
				'show_logo'        => $this->get_setting( 'show_logo', 'yes' ),
				'show_payment_icons' => $this->get_setting( 'show_payment_icons', 'yes' ),
				'payment_icons'    => $this->get_payment_icons(),
				'feature_texts'    => $this->get_feature_texts(),
			)
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'wc-lekkapay-blocks', 'woocommerce-lekkapay', WC_LEKKAPAY_PLUGIN_PATH . 'languages/' );
		}

		return [ 'wc-lekkapay-blocks' ];
	}

	/**
	 * Returns an array of key=>value pairs of data made available to the payment methods script.
	 *
	 * @return array
	 */
	public function get_payment_method_data() {
		return [
			'title'            => $this->get_setting( 'title' ),
			'description'      => $this->get_setting( 'description' ),
			'supports'         => array_filter( $this->gateway->supports, [ $this->gateway, 'supports' ] ),
			'logo_url'         => WC_LEKKAPAY_PLUGIN_URL . 'assets/img/icon-lekkapay.png',
			'show_logo'        => $this->get_setting( 'show_logo', 'yes' ),
			'show_payment_icons' => $this->get_setting( 'show_payment_icons', 'yes' ),
			'payment_icons'    => $this->get_payment_icons(),
			'feature_texts'    => $this->get_feature_texts(),
		];
	}

	/**
	 * Get payment method icons for display in blocks checkout.
	 *
	 * @return array
	 */
	private function get_payment_icons() {
		// Check if payment icons should be shown at all
		if ( 'no' === $this->get_setting( 'show_payment_icons', 'yes' ) ) {
			return [];
		}

		$base_url = WC_LEKKAPAY_PLUGIN_URL . 'assets/img/payment-icons/';

		// Define available icons with their metadata
		$available_icons = [
			'card'        => [
				'url'   => $base_url . 'card.svg',
				'alt'   => __( 'Credit/Debit Cards', 'woocommerce-lekkapay' ),
				'title' => __( 'Visa, Mastercard, American Express', 'woocommerce-lekkapay' ),
			],
			'eft'         => [
				'url'   => $base_url . 'eft.svg',
				'alt'   => __( 'EFT Bank Transfer', 'woocommerce-lekkapay' ),
				'title' => __( 'Electronic Funds Transfer', 'woocommerce-lekkapay' ),
			],
			'instant_eft' => [
				'url'   => $base_url . 'eft.svg',
				'alt'   => __( 'Instant EFT', 'woocommerce-lekkapay' ),
				'title' => __( 'OZOW, NIBBS Instant EFT', 'woocommerce-lekkapay' ),
			],
			'voucher'     => [
				'url'   => $base_url . 'voucher.svg',
				'alt'   => __( 'Voucher Payments', 'woocommerce-lekkapay' ),
				'title' => __( 'Voucher Systems', 'woocommerce-lekkapay' ),
			],
			'crypto'      => [
				'url'   => $base_url . 'crypto.svg',
				'alt'   => __( 'Cryptocurrency', 'woocommerce-lekkapay' ),
				'title' => __( 'Bitcoin, Ethereum', 'woocommerce-lekkapay' ),
			],
			'mpesa'       => [
				'url'   => $base_url . 'mobile.svg',
				'alt'   => __( 'M-Pesa', 'woocommerce-lekkapay' ),
				'title' => __( 'Mobile Money', 'woocommerce-lekkapay' ),
			],
		];

		// Get specifically selected block payment icons first
		$block_icons = $this->get_setting( 'block_payment_icons', [] );
		if ( ! empty( $block_icons ) && is_array( $block_icons ) ) {
			$icons = [];
			foreach ( $block_icons as $method ) {
				if ( isset( $available_icons[ $method ] ) ) {
					$icons[] = $available_icons[ $method ];
				}
			}
			return $icons;
		}

		// Fallback to enabled payment methods
		$enabled_methods = $this->get_setting( 'payment_methods', [] );
		if ( ! empty( $enabled_methods ) && is_array( $enabled_methods ) ) {
			$icons = [];
			foreach ( $enabled_methods as $method ) {
				if ( isset( $available_icons[ $method ] ) ) {
					$icons[] = $available_icons[ $method ];
				}
			}
			return $icons;
		}

		// Otherwise show the most common payment methods
		return [
			$available_icons['card'],
			$available_icons['eft'],
			$available_icons['crypto'],
			$available_icons['voucher'],
		];
	}

	/**
	 * Get feature texts for display in blocks checkout.
	 *
	 * @return array
	 */
	private function get_feature_texts() {
		$feature_texts = [];

		$text_1 = $this->get_setting( 'block_feature_text_1', __( '🔒 Secure Payment', 'woocommerce-lekkapay' ) );
		if ( ! empty( trim( $text_1 ) ) ) {
			$feature_texts[] = $text_1;
		}

		$text_2 = $this->get_setting( 'block_feature_text_2', __( '⚡ Instant Processing', 'woocommerce-lekkapay' ) );
		if ( ! empty( trim( $text_2 ) ) ) {
			$feature_texts[] = $text_2;
		}

		$text_3 = $this->get_setting( 'block_feature_text_3', __( '💳 Multiple Methods', 'woocommerce-lekkapay' ) );
		if ( ! empty( trim( $text_3 ) ) ) {
			$feature_texts[] = $text_3;
		}

		return $feature_texts;
	}
}