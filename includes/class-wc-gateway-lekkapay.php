<?php

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce LekkaPay Gateway
 *
 * Main payment gateway class for LekkaPay.
 */
class WC_Gateway_Lekkapay extends WC_Payment_Gateway {

	use Lekkapay_Order_Utils;

	/**
	 * API client instance.
	 *
	 * @var Lekkapay_API_Client
	 */
	private $api_client;

	/**
	 * Webhook handler instance.
	 *
	 * @var Lekkapay_Webhook_Handler
	 */
	private $webhook_handler;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                 = 'lekkapay';
		$this->icon               = WC_LEKKAPAY_PLUGIN_URL . 'assets/img/icon-lekkapay.png';
		$this->has_fields         = false;
		$this->method_title       = __( 'LekkaPay', 'woocommerce-lekkapay' );
		$this->method_description = __( 'Accept payments via LekkaPay\'s Hosted Payment Page - Cards, Instant EFT, Vouchers, Crypto, and more.', 'woocommerce-lekkapay' );

		// Set supported features
		$this->supports = [
			'products',
			'tokenization',
			'subscriptions',
			'subscription_cancellation',
			'subscription_suspension',
			'subscription_reactivation',
			'subscription_amount_changes',
			'subscription_date_changes',
			'multiple_subscriptions',
			'refunds',
		];


		// Set up callback URL (needed for form fields)
		$this->notify_url = WC()->api_request_url( 'WC_Gateway_Lekkapay' );

		// Initialize form fields and settings
		$this->init_form_fields();
		$this->init_settings();

		// Get settings values
		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );
		$this->enabled     = $this->get_option( 'enabled' );

		// Initialize API client
		$this->init_api_client();

		// Initialize webhook handler
		$this->webhook_handler = new Lekkapay_Webhook_Handler( $this );

		// Hooks
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, [ $this, 'process_admin_options' ] );
		add_action( 'woocommerce_api_wc_gateway_lekkapay', [ $this, 'handle_webhook' ] );
		add_action( 'woocommerce_thankyou_' . $this->id, [ $this, 'thankyou_page' ] );

		// Subscription hooks
		add_action( 'woocommerce_scheduled_subscription_payment_' . $this->id, [ $this, 'scheduled_subscription_payment' ], 10, 2 );
		add_action( 'wcs_resubscribe_order_created', [ $this, 'delete_resubscribe_meta' ], 10 );
		add_action( 'woocommerce_subscription_failing_payment_method_updated_' . $this->id, [ $this, 'update_failing_payment_method' ], 10, 2 );

	}

	/**
	 * Initialize form fields for admin settings.
	 */
	public function init_form_fields() {
		$this->form_fields = [
			'enabled' => [
				'title'   => __( 'Enable/Disable', 'woocommerce-lekkapay' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable LekkaPay', 'woocommerce-lekkapay' ),
				'default' => 'no',
			],
			'title' => [
				'title'       => __( 'Title', 'woocommerce-lekkapay' ),
				'type'        => 'text',
				'description' => __( 'This controls the title which the user sees during checkout.', 'woocommerce-lekkapay' ),
				'default'     => __( 'LekkaPay', 'woocommerce-lekkapay' ),
				'desc_tip'    => true,
			],
			'description' => [
				'title'       => __( 'Description', 'woocommerce-lekkapay' ),
				'type'        => 'textarea',
				'description' => __( 'Payment method description that the customer will see on your checkout.', 'woocommerce-lekkapay' ),
				'default'     => __( 'Pay securely via hosted payment page – Cards, Instant EFT, Vouchers, Crypto. You\'ll be redirected to complete payment.', 'woocommerce-lekkapay' ),
				'desc_tip'    => true,
			],
			'environment' => [
				'title'       => __( 'Environment', 'woocommerce-lekkapay' ),
				'type'        => 'select',
				'description' => __( 'Select the environment for processing payments.', 'woocommerce-lekkapay' ),
				'default'     => 'sandbox',
				'options'     => [
					'sandbox'    => __( 'Sandbox', 'woocommerce-lekkapay' ),
					'production' => __( 'Production', 'woocommerce-lekkapay' ),
				],
				'desc_tip'    => true,
			],
			'public_key' => [
				'title'       => __( 'API Key', 'woocommerce-lekkapay' ),
				'type'        => 'text',
				'description' => __( 'Your LekkaPay API key from your merchant dashboard. Format: live_key_xxx or test_key_xxx', 'woocommerce-lekkapay' ),
				'default'     => '',
				'desc_tip'    => true,
			],
			'secret_key' => [
				'title'       => __( 'API Secret', 'woocommerce-lekkapay' ),
				'type'        => 'password',
				'description' => __( 'Your LekkaPay API secret from your merchant dashboard. Format: live_secret_xxx or test_secret_xxx', 'woocommerce-lekkapay' ),
				'default'     => '',
				'desc_tip'    => true,
			],
			'webhook_secret' => [
				'title'       => __( 'Webhook Secret', 'woocommerce-lekkapay' ),
				'type'        => 'password',
				'description' => sprintf(
					__( 'Optional webhook secret for securing webhook notifications. Set your webhook URL to: %s', 'woocommerce-lekkapay' ),
					'<code>' . $this->notify_url . '</code>'
				),
				'default'     => '',
			],
			'statement_descriptor' => [
				'title'       => __( 'Statement Descriptor', 'woocommerce-lekkapay' ),
				'type'        => 'text',
				'description' => __( 'Text that appears on customer\'s bank statement. Maximum 22 characters.', 'woocommerce-lekkapay' ),
				'default'     => substr( get_bloginfo( 'name' ), 0, 22 ),
				'desc_tip'    => true,
				'custom_attributes' => [
					'maxlength' => 22,
				],
			],
			'payment_methods_section' => [
				'title' => __( 'Payment Methods Configuration', 'woocommerce-lekkapay' ),
				'type'  => 'title',
				'description' => __( 'Configure which payment methods are available to customers.', 'woocommerce-lekkapay' ),
			],
			'payment_methods' => [
				'title'       => __( 'Enabled Payment Methods', 'woocommerce-lekkapay' ),
				'type'        => 'multiselect',
				'description' => __( 'Select which payment methods to show to customers. Leave empty to show all available methods.', 'woocommerce-lekkapay' ),
				'options'     => [
					'card'                   => __( 'Credit/Debit Cards', 'woocommerce-lekkapay' ),
					'eft'                    => __( 'Electronic Funds Transfer', 'woocommerce-lekkapay' ),
					'instant_eft'            => __( 'Instant EFT (OZOW/NIBBS)', 'woocommerce-lekkapay' ),
					'voucher'                => __( 'Voucher Payments', 'woocommerce-lekkapay' ),
					'paypal'                 => __( 'PayPal', 'woocommerce-lekkapay' ),
					'apple_pay'              => __( 'Apple Pay', 'woocommerce-lekkapay' ),
					'google_pay'             => __( 'Google Pay', 'woocommerce-lekkapay' ),
					'visa_checkout'          => __( 'Visa Checkout', 'woocommerce-lekkapay' ),
					'mastercard_click2pay'   => __( 'Mastercard Click to Pay', 'woocommerce-lekkapay' ),
					'mpesa'                  => __( 'M-Pesa Mobile Money', 'woocommerce-lekkapay' ),
					'crypto'                 => __( 'Cryptocurrency', 'woocommerce-lekkapay' ),
				],
				'default'     => [],
				'desc_tip'    => true,
			],
			'require_cvv' => [
				'title'       => __( 'Require CVV', 'woocommerce-lekkapay' ),
				'type'        => 'checkbox',
				'label'       => __( 'Require CVV verification for saved payment methods', 'woocommerce-lekkapay' ),
				'default'     => 'yes',
				'desc_tip'    => true,
			],
			'features_section' => [
				'title' => __( 'Checkout Features', 'woocommerce-lekkapay' ),
				'type'  => 'title',
				'description' => __( 'Configure additional checkout page features and customer experience options.', 'woocommerce-lekkapay' ),
			],
			'blocks_display_section' => [
				'title' => __( 'Checkout Block Display', 'woocommerce-lekkapay' ),
				'type'  => 'title',
				'description' => __( 'Customize how LekkaPay appears in WooCommerce checkout blocks.', 'woocommerce-lekkapay' ),
			],
			'show_logo' => [
				'title'       => __( 'Show Logo', 'woocommerce-lekkapay' ),
				'type'        => 'checkbox',
				'label'       => __( 'Display LekkaPay logo in checkout blocks', 'woocommerce-lekkapay' ),
				'default'     => 'yes',
				'desc_tip'    => true,
			],
			'show_payment_icons' => [
				'title'       => __( 'Show Payment Method Icons', 'woocommerce-lekkapay' ),
				'type'        => 'checkbox',
				'label'       => __( 'Display payment method icons in checkout blocks', 'woocommerce-lekkapay' ),
				'default'     => 'yes',
				'desc_tip'    => true,
			],
			'block_payment_icons' => [
				'title'       => __( 'Payment Method Icons', 'woocommerce-lekkapay' ),
				'type'        => 'multiselect',
				'description' => __( 'Select which payment method icons to display in checkout blocks. Leave empty to show icons based on enabled payment methods.', 'woocommerce-lekkapay' ),
				'options'     => [
					'card'        => __( 'Credit/Debit Cards', 'woocommerce-lekkapay' ),
					'eft'         => __( 'Electronic Funds Transfer', 'woocommerce-lekkapay' ),
					'instant_eft' => __( 'Instant EFT (OZOW/NIBBS)', 'woocommerce-lekkapay' ),
					'voucher'     => __( 'Voucher Payments', 'woocommerce-lekkapay' ),
					'crypto'      => __( 'Cryptocurrency', 'woocommerce-lekkapay' ),
					'mpesa'       => __( 'M-Pesa Mobile Money', 'woocommerce-lekkapay' ),
				],
				'default'     => [],
				'desc_tip'    => true,
			],
			'block_feature_text_1' => [
				'title'       => __( 'Feature Text 1', 'woocommerce-lekkapay' ),
				'type'        => 'text',
				'description' => __( 'First feature text shown below payment method description.', 'woocommerce-lekkapay' ),
				'default'     => __( '🔒 Secure Payment', 'woocommerce-lekkapay' ),
				'desc_tip'    => true,
			],
			'block_feature_text_2' => [
				'title'       => __( 'Feature Text 2', 'woocommerce-lekkapay' ),
				'type'        => 'text',
				'description' => __( 'Second feature text shown below payment method description.', 'woocommerce-lekkapay' ),
				'default'     => __( '⚡ Instant Processing', 'woocommerce-lekkapay' ),
				'desc_tip'    => true,
			],
			'block_feature_text_3' => [
				'title'       => __( 'Feature Text 3', 'woocommerce-lekkapay' ),
				'type'        => 'text',
				'description' => __( 'Third feature text shown below payment method description.', 'woocommerce-lekkapay' ),
				'default'     => __( '💳 Multiple Methods', 'woocommerce-lekkapay' ),
				'desc_tip'    => true,
			],
			'session_expiry' => [
				'title'       => __( 'Session Expiry', 'woocommerce-lekkapay' ),
				'type'        => 'select',
				'description' => __( 'How long payment sessions remain valid.', 'woocommerce-lekkapay' ),
				'options'     => [
					'30'  => __( '30 minutes', 'woocommerce-lekkapay' ),
					'60'  => __( '1 hour', 'woocommerce-lekkapay' ),
					'120' => __( '2 hours (default)', 'woocommerce-lekkapay' ),
					'240' => __( '4 hours', 'woocommerce-lekkapay' ),
					'480' => __( '8 hours', 'woocommerce-lekkapay' ),
					'720' => __( '12 hours', 'woocommerce-lekkapay' ),
					'1440' => __( '24 hours (maximum)', 'woocommerce-lekkapay' ),
				],
				'default'     => '120',
				'desc_tip'    => true,
			],
			'refund_section' => [
				'title' => __( 'Refund & Void Settings', 'woocommerce-lekkapay' ),
				'type'  => 'title',
				'description' => __( 'Configure automatic void vs refund logic for same-day transactions. <strong>Note:</strong> Refunds and voids are currently only supported for card transactions.', 'woocommerce-lekkapay' ),
			],
			'auto_void_same_day' => [
				'title'       => __( 'Auto-Void Same Day', 'woocommerce-lekkapay' ),
				'type'        => 'checkbox',
				'label'       => __( 'Automatically void full refunds on the same business day (card transactions only)', 'woocommerce-lekkapay' ),
				'default'     => 'yes',
				'description' => __( 'When enabled, full refunds on the same business day will be voided instead of refunded. Voids are typically faster and have lower fees. Only applies to card transactions.', 'woocommerce-lekkapay' ),
			],
			'void_business_days_only' => [
				'title'       => __( 'Business Days Only', 'woocommerce-lekkapay' ),
				'type'        => 'checkbox',
				'label'       => __( 'Only void on business days (excludes weekends)', 'woocommerce-lekkapay' ),
				'default'     => 'yes',
				'description' => __( 'When enabled, void operations will only be attempted on business days (Monday-Friday).', 'woocommerce-lekkapay' ),
			],
			'advanced_section' => [
				'title' => __( 'Advanced Settings', 'woocommerce-lekkapay' ),
				'type'  => 'title',
				'description' => __( 'Advanced configuration options for developers and debugging.', 'woocommerce-lekkapay' ),
			],
			'debug' => [
				'title'       => __( 'Debug Mode', 'woocommerce-lekkapay' ),
				'type'        => 'checkbox',
				'label'       => __( 'Enable debug mode', 'woocommerce-lekkapay' ),
				'default'     => 'no',
				'description' => sprintf(
					__( 'Log LekkaPay events, such as API requests, inside %s Note: this may log personal information. We recommend using this for debugging purposes only and deleting the logs when finished.', 'woocommerce-lekkapay' ),
					'<code>' . WC_Log_Handler_File::get_log_file_path( 'lekkapay' ) . '</code>'
				),
			],
		];
	}

	/**
	 * Initialize API client.
	 */
	private function init_api_client() {
		$environment = $this->get_option( 'environment', 'sandbox' );
		$public_key  = $this->get_option( 'public_key' );
		$secret_key  = $this->get_option( 'secret_key' );
		$debug_mode  = $this->debug_enabled();

		$this->api_client = new Lekkapay_API_Client( $environment, $public_key, $secret_key, $debug_mode );
	}

	/**
	 * Check if debug mode is enabled.
	 *
	 * @return bool
	 */
	public function debug_enabled() {
		return 'yes' === $this->get_option( 'debug', 'no' );
	}

	/**
	 * Get webhook secret.
	 *
	 * @return string
	 */
	public function get_webhook_secret() {
		return $this->get_option( 'webhook_secret', '' );
	}

	/**
	 * Check if gateway is available for use.
	 *
	 * @return bool
	 */
	public function is_available() {
		if ( ! parent::is_available() ) {
			return false;
		}

		if ( empty( $this->get_option( 'public_key' ) ) || empty( $this->get_option( 'secret_key' ) ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Process payment.
	 *
	 * @param int $order_id Order ID.
	 * @return array
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );

		// Validate order
		$validation_result = $this->validate_order_for_payment( $order );
		if ( is_wp_error( $validation_result ) ) {
			wc_add_notice( $validation_result->get_error_message(), 'error' );
			return [ 'result' => 'failure' ];
		}

		// Check if customer wants to save payment method
		$save_payment_method = ! empty( $_POST[ 'wc-' . $this->id . '-new-payment-method' ] );
		if ( $save_payment_method ) {
			$order->update_meta_data( '_lekkapay_save_payment_method', true );
			$order->save();
		}

		// Check if using saved token
		$token_id = $_POST[ 'wc-' . $this->id . '-payment-token' ] ?? '';
		if ( ! empty( $token_id ) && 'new' !== $token_id ) {
			return $this->process_token_payment( $order, $token_id );
		}

		// Create HPP session
		$payload = $this->build_hpp_payload( $order );
		$response = $this->api_client->create_hpp_session( $payload );

		if ( $response->is_error() ) {
			$error_message = $response->message();
			wc_add_notice( __( 'Payment error: ', 'woocommerce-lekkapay' ) . $error_message, 'error' );
			Lekkapay_Logger::error( 'HPP session creation failed', [
				'order_id' => $order_id,
				'error'    => $error_message,
			] );
			return [ 'result' => 'failure' ];
		}

		$redirect_url = $response->redirect_url();
		if ( empty( $redirect_url ) ) {
			wc_add_notice( __( 'Payment error: No redirect URL received.', 'woocommerce-lekkapay' ), 'error' );
			return [ 'result' => 'failure' ];
		}

		// Update order status
		$this->update_order_status( $order, 'pending', __( 'Awaiting payment via LekkaPay', 'woocommerce-lekkapay' ) );

		// Store session details
		$session_id = $response->transaction_id();
		if ( $session_id ) {
			$order->update_meta_data( '_lekkapay_session_id', $session_id );
		}

		// Store QR code URL if available
		$qr_code_url = $response->qr_code_url();
		if ( $qr_code_url ) {
			$order->update_meta_data( '_lekkapay_qr_code_url', $qr_code_url );
		}

		// Store the order ID for refund/void operations
		$order->update_meta_data( '_lekkapay_original_order_id', $this->generate_order_reference( $order ) );

		// Store payment method for refund/void operations (will be updated via webhook)
		$order->update_meta_data( '_lekkapay_payment_type', 'CARD' ); // Default, updated via webhook

		$order->save();

		// Empty cart
		WC()->cart->empty_cart();

		Lekkapay_Logger::info( 'HPP session created successfully', [
			'order_id'     => $order_id,
			'session_id'   => $session_id,
			'redirect_url' => $redirect_url,
		] );

		return [
			'result'   => 'success',
			'redirect' => $redirect_url,
		];
	}

	/**
	 * Process payment with saved token.
	 *
	 * @param WC_Order $order    Order object.
	 * @param string   $token_id Token ID.
	 * @return array
	 */
	private function process_token_payment( $order, $token_id ) {
		$token = WC_Payment_Tokens::get( $token_id );

		if ( ! $token || $token->get_user_id() !== $order->get_customer_id() ) {
			wc_add_notice( __( 'Invalid payment token.', 'woocommerce-lekkapay' ), 'error' );
			return [ 'result' => 'failure' ];
		}

		$response = $this->api_client->charge_token(
			$token->get_token(),
			$order->get_total(),
			$order->get_currency(),
			$this->generate_order_reference( $order )
		);

		if ( $response->is_error() ) {
			$error_message = $response->message();
			wc_add_notice( __( 'Payment error: ', 'woocommerce-lekkapay' ) . $error_message, 'error' );
			return [ 'result' => 'failure' ];
		}

		$transaction_id = $response->transaction_id();
		$order->set_transaction_id( $transaction_id );
		$order->payment_complete( $transaction_id );

		return [
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		];
	}

	/**
	 * Build HPP session payload.
	 *
	 * @param WC_Order $order Order object.
	 * @return array
	 */
	private function build_hpp_payload( $order ) {
		$payload = [
			'session' => [
				'return_url' => $this->get_return_url( $order ),
				'cancel_url' => wc_get_checkout_url(),
			],
			'order' => [
				'order_id'           => $this->generate_order_reference( $order ),
				'currency'           => $order->get_currency(),
				'total_amount'       => number_format( (float) $order->get_total(), 2, '.', '' ),
				'description'        => sprintf(
					__( 'Order %s from %s', 'woocommerce-lekkapay' ),
					$order->get_order_number(),
					get_bloginfo( 'name' )
				),
				'billing_descriptor' => substr( get_bloginfo( 'name' ), 0, 100 ),
			],
			'customer' => $this->get_enhanced_customer_data( $order ),
		];

		// Add webhook URL if configured
		$webhook_url = $this->notify_url;
		if ( ! empty( $webhook_url ) ) {
			$payload['session']['webhook_url'] = $webhook_url;
		}

		// Add session expiry
		$session_expiry_minutes = $this->get_option( 'session_expiry', '120' );
		$expires_at = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
		$expires_at->add( new DateInterval( 'PT' . (int) $session_expiry_minutes . 'M' ) );
		$payload['session']['expires_at'] = $expires_at->format( 'Y-m-d\TH:i:s\Z' );

		// Add order amounts breakdown
		$tax_amount = $order->get_total_tax();
		if ( $tax_amount > 0 ) {
			$payload['order']['tax_amount'] = number_format( (float) $tax_amount, 2, '.', '' );
		}

		$shipping_amount = $order->get_shipping_total();
		if ( $shipping_amount > 0 ) {
			$payload['order']['shipping_amount'] = number_format( (float) $shipping_amount, 2, '.', '' );
		}

		$discount_amount = $order->get_total_discount();
		if ( $discount_amount > 0 ) {
			$payload['order']['discount_amount'] = number_format( (float) $discount_amount, 2, '.', '' );
		}

		// Add line items according to OpenAPI spec
		$line_items = $this->get_enhanced_order_items( $order );
		if ( ! empty( $line_items ) ) {
			$payload['order']['items'] = $line_items;
		}

		// Add payment configuration
		$payload['payment'] = $this->get_payment_config( $order );

		// Add feature configuration
		$payload['features'] = $this->get_features_config( $order );

		// Add risk data
		$payload['risk'] = $this->get_risk_data( $order );

		return $payload;
	}

	/**
	 * Get enhanced customer data according to OpenAPI spec.
	 *
	 * @param WC_Order $order Order object.
	 * @return array
	 */
	private function get_enhanced_customer_data( $order ) {
		// Required fields according to API spec
		$customer_data = [
			'email'      => $order->get_billing_email(),
			'first_name' => $order->get_billing_first_name() ?: '',
			'last_name'  => $order->get_billing_last_name() ?: '',
		];

		// Add customer ID if available
		$customer_id = $order->get_customer_id();
		if ( $customer_id > 0 ) {
			$customer_data['customer_id'] = 'wc_customer_' . $customer_id;
		}

		// Add phone number
		$phone = $order->get_billing_phone();
		if ( ! empty( $phone ) ) {
			$customer_data['phone'] = $phone;
		}

		// Names are already set as required fields above

		// Add company if available
		$company = $order->get_billing_company();
		if ( ! empty( $company ) ) {
			$customer_data['company'] = $company;
		}

		// Add billing address
		$billing_address = $this->get_enhanced_billing_address( $order );
		if ( ! empty( array_filter( $billing_address ) ) ) {
			$customer_data['billing_address'] = $billing_address;
		}

		// Add shipping address if different and available
		if ( $order->needs_shipping_address() ) {
			$shipping_address = $this->get_enhanced_shipping_address( $order );
			if ( ! empty( array_filter( $shipping_address ) ) ) {
				$customer_data['shipping_address'] = $shipping_address;
			}
		}

		return $customer_data;
	}

	/**
	 * Get enhanced billing address according to OpenAPI spec.
	 *
	 * @param WC_Order $order Order object.
	 * @return array
	 */
	private function get_enhanced_billing_address( $order ) {
		// Required fields according to API spec
		$address = [
			'line1'       => $order->get_billing_address_1() ?: '',
			'city'        => $order->get_billing_city() ?: '',
			'postal_code' => $order->get_billing_postcode() ?: '',
			'country'     => $order->get_billing_country() ?: '',
		];

		// Add optional fields
		$line2 = $order->get_billing_address_2();
		if ( ! empty( $line2 ) ) {
			$address['line2'] = $line2;
		}

		$state = $order->get_billing_state();
		if ( ! empty( $state ) ) {
			$address['state'] = $state;
		}

		return $address;
	}

	/**
	 * Get enhanced shipping address according to OpenAPI spec.
	 *
	 * @param WC_Order $order Order object.
	 * @return array
	 */
	private function get_enhanced_shipping_address( $order ) {
		// Required fields according to API spec
		$address = [
			'line1'       => $order->get_shipping_address_1() ?: '',
			'city'        => $order->get_shipping_city() ?: '',
			'postal_code' => $order->get_shipping_postcode() ?: '',
			'country'     => $order->get_shipping_country() ?: '',
		];

		// Add optional fields
		$line2 = $order->get_shipping_address_2();
		if ( ! empty( $line2 ) ) {
			$address['line2'] = $line2;
		}

		$state = $order->get_shipping_state();
		if ( ! empty( $state ) ) {
			$address['state'] = $state;
		}

		return $address;
	}

	/**
	 * Get enhanced order items according to OpenAPI spec.
	 *
	 * @param WC_Order $order Order object.
	 * @return array
	 */
	private function get_enhanced_order_items( $order ) {
		$items = [];

		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			$item_data = [
				'name'        => $item->get_name(),
				'quantity'    => $item->get_quantity(),
				'unit_price'  => number_format( (float) $order->get_item_subtotal( $item, false, false ), 2, '.', '' ),
				'total_price' => number_format( (float) $order->get_line_subtotal( $item, false, false ), 2, '.', '' ),
			];

			// Add optional fields
			$sku = $product->get_sku();
			if ( ! empty( $sku ) ) {
				$item_data['sku'] = $sku;
			}

			$description = $product->get_short_description();
			if ( ! empty( $description ) ) {
				$item_data['description'] = wp_strip_all_tags( $description );
			}

			// Add category
			$categories = get_the_terms( $product->get_id(), 'product_cat' );
			if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
				$item_data['category'] = $categories[0]->name;
			}

			// Add tax rate
			$tax_class = $item->get_tax_class();
			if ( ! empty( $tax_class ) ) {
				$tax_rates = WC_Tax::get_rates( $tax_class );
				if ( ! empty( $tax_rates ) ) {
					$tax_rate = array_shift( $tax_rates );
					$item_data['tax_rate'] = (float) $tax_rate['rate'] / 100;
				}
			}

			$items[] = $item_data;
		}

		return $items;
	}

	/**
	 * Get payment configuration according to OpenAPI spec.
	 *
	 * @param WC_Order $order Order object.
	 * @return array
	 */
	private function get_payment_config( $order ) {
		$config = [];

		// Add enabled payment methods if configured
		$payment_methods = $this->get_option( 'payment_methods', [] );
		if ( ! empty( $payment_methods ) && is_array( $payment_methods ) ) {
			$config['payment_methods'] = $payment_methods;
		}

		// Check if customer wants to save payment method
		$save_payment_method = $order->get_meta( '_lekkapay_save_payment_method' );
		if ( $save_payment_method ) {
			$config['save_payment_method'] = true;
		}

		// Set CVV requirement
		$require_cvv = $this->get_option( 'require_cvv', 'yes' );
		$config['require_cvv'] = 'yes' === $require_cvv;

		// Set statement descriptor
		$statement_descriptor = $this->get_option( 'statement_descriptor' );
		if ( empty( $statement_descriptor ) ) {
			$statement_descriptor = substr( get_bloginfo( 'name' ), 0, 22 );
		}
		$config['statement_descriptor'] = $statement_descriptor;

		return $config;
	}

	/**
	 * Get features configuration according to OpenAPI spec.
	 *
	 * @param WC_Order $order Order object.
	 * @return array
	 */
	private function get_features_config( $order ) {
		return [
			'save_customer'                => false,
			'allow_customer_login'         => false,
			'require_shipping_address'     => $order->needs_shipping_address(),
			'collect_billing_address'      => false,
			'show_order_summary'           => true,
			'enable_address_autocomplete'  => false,
			'enable_promotions'            => false,
		];
	}

	/**
	 * Get risk data according to OpenAPI spec.
	 *
	 * @param WC_Order $order Order object.
	 * @return array
	 */
	private function get_risk_data( $order ) {
		$risk_data = [];

		// Add customer IP
		$customer_ip = $this->get_customer_ip();
		if ( ! empty( $customer_ip ) ) {
			$risk_data['ip_address'] = $customer_ip;
		}

		// Add user agent if available
		if ( ! empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			$risk_data['user_agent'] = sanitize_text_field( $_SERVER['HTTP_USER_AGENT'] );
		}

		// Add session ID
		if ( WC()->session ) {
			$risk_data['session_id'] = WC()->session->get_session_cookie()[0] ?? '';
		}

		return $risk_data;
	}

	/**
	 * Handle webhook notification.
	 */
	public function handle_webhook() {
		$this->webhook_handler->handle();
	}

	/**
	 * Enqueue admin scripts for better refund error handling.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 */
	public function admin_enqueue_scripts( $hook_suffix ) {
		// Only load on order edit pages
		if ( 'post.php' !== $hook_suffix || get_post_type() !== 'shop_order' ) {
			return;
		}

		// Only enqueue if this order used LekkaPay
		$order = wc_get_order( get_the_ID() );
		if ( ! $order || $order->get_payment_method() !== $this->id ) {
			return;
		}

		wp_enqueue_script(
			'lekkapay-admin-refunds',
			WC_LEKKAPAY_PLUGIN_URL . 'assets/js/admin/order-refunds.js',
			[ 'jquery', 'woocommerce_admin' ],
			WC_LEKKAPAY_VERSION,
			true
		);

		// Localize script with helpful data
		wp_localize_script(
			'lekkapay-admin-refunds',
			'lekkapay_refund_params',
			[
				'gateway_id' => $this->id,
				'gateway_title' => $this->get_title(),
				'messages' => [
					'refund_failed' => __( 'LekkaPay refund failed. Please check the order notes for details.', 'woocommerce-lekkapay' ),
					'connection_error' => __( 'Connection error with LekkaPay. Please try again.', 'woocommerce-lekkapay' ),
					'processing' => __( 'Processing LekkaPay refund...', 'woocommerce-lekkapay' ),
				],
			]
		);
	}


	/**
	 * Process refund - intelligently chooses void or refund based on timing.
	 *
	 * @param int    $order_id Order ID.
	 * @param float  $amount   Refund amount.
	 * @param string $reason   Refund reason.
	 * @return bool|WP_Error
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		// Start output buffering to catch any unexpected output
		ob_start();

		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			ob_end_clean(); // Clean any captured output
			return new WP_Error( 'invalid_order', __( 'Order not found.', 'woocommerce-lekkapay' ) );
		}

		$transaction_id = $order->get_transaction_id();
		$original_order_id = $order->get_meta( '_lekkapay_original_order_id', true );
		
		if ( empty( $transaction_id ) ) {
			ob_end_clean();
			return new WP_Error( 'no_transaction_id', __( 'Transaction ID not found.', 'woocommerce-lekkapay' ) );
		}

		if ( empty( $original_order_id ) ) {
			ob_end_clean();
			return new WP_Error( 'no_original_order_id', __( 'Original order ID not found. This order may have been processed before the refund system was updated.', 'woocommerce-lekkapay' ) );
		}

		if ( is_null( $amount ) ) {
			$amount = $order->get_total();
		}

		// Get payment method
		$payment_method = $order->get_meta( '_lekkapay_payment_type', true );
		if ( empty( $payment_method ) ) {
			$payment_method = $this->determine_payment_method( $order );
		}

		// Check if this is a CARD transaction (required for void/refund operations)
		if ( $payment_method !== 'CARD' ) {
			ob_end_clean();
			return new WP_Error(
				'unsupported_payment_method',
				sprintf(
					__( 'Refunds are currently only supported for card transactions. This transaction used: %s', 'woocommerce-lekkapay' ),
					$payment_method
				)
			);
		}

		// Determine if we should void or refund
		$should_void = $this->should_void_transaction( $order );
		$is_full_refund = ( (float) $amount === (float) $order->get_total() );

		if ( $should_void && $is_full_refund ) {
			// Use void for same business day full refunds
			$response = $this->api_client->void( $original_order_id, $transaction_id, $payment_method );
			$operation_type = 'void';
		} else {
			// Use refund for partial refunds or transactions from previous days
			$response = $this->api_client->refund( $original_order_id, (float) $amount, $order->get_currency(), $reason, $payment_method );
			$operation_type = 'refund';
		}

		if ( $response->is_error() ) {
			$error_message = $response->message();
			
			// If void failed and it was a same-day transaction, try refund as fallback
			if ( $operation_type === 'void' && $is_full_refund ) {
				// Add note about void failure before attempting refund fallback
				$order->add_order_note(
					sprintf(
						__( 'LekkaPay void failed (%s), attempting refund as fallback...', 'woocommerce-lekkapay' ),
						$error_message
					)
				);

				Lekkapay_Logger::info( 'Void failed, attempting refund as fallback', [
					'order_id'       => $order_id,
					'original_error' => $error_message,
				] );

				$response = $this->api_client->refund( $original_order_id, (float) $amount, $order->get_currency(), $reason, $payment_method );
				$operation_type = 'refund';

				if ( $response->is_error() ) {
					$error_message = $response->message();
					// Add note about fallback refund also failing
					$order->add_order_note(
						sprintf(
							__( 'LekkaPay fallback refund also failed: %s', 'woocommerce-lekkapay' ),
							$error_message
						)
					);
				} else {
					// Fallback refund succeeded - add success note
					$order->add_order_note(
						sprintf(
							__( 'LekkaPay refund succeeded as fallback after void failure. Amount: %s', 'woocommerce-lekkapay' ),
							wc_price( $amount, [ 'currency' => $order->get_currency() ] )
						)
					);
					return $this->handle_successful_refund_response( $order, $response, $amount, $operation_type );
				}
			}
			
			// Add order note about the failure
			$order->add_order_note(
				sprintf(
					__( 'LekkaPay %s failed: %s', 'woocommerce-lekkapay' ),
					ucfirst( $operation_type ),
					$error_message
				)
			);

			Lekkapay_Logger::error( ucfirst( $operation_type ) . ' failed', [
				'order_id'         => $order_id,
				'original_order_id' => $original_order_id,
				'transaction_id'   => $transaction_id,
				'amount'           => $amount,
				'payment_method'   => $payment_method,
				'operation'        => $operation_type,
				'error'            => $error_message,
			] );

			// Check for any unexpected output
			$captured_output = ob_get_clean();
			if ( ! empty( $captured_output ) ) {
				Lekkapay_Logger::error( 'Unexpected output during refund processing', [
					'order_id' => $order_id,
					'output' => $captured_output,
				] );
			}

			// Return clean WP_Error for WooCommerce refund handling
			return new WP_Error(
				'lekkapay_refund_failed',
				sprintf(
					/* translators: %1$s: operation type (void/refund), %2$s: error message */
					__( 'LekkaPay %1$s failed: %2$s', 'woocommerce-lekkapay' ),
					$operation_type,
					$error_message
				)
			);
		}

		// Clean any captured output before returning success
		$captured_output = ob_get_clean();
		if ( ! empty( $captured_output ) ) {
			Lekkapay_Logger::error( 'Unexpected output during refund processing (success case)', [
				'order_id' => $order_id,
				'output' => $captured_output,
			] );
		}

		return $this->handle_successful_refund_response( $order, $response, $amount, $operation_type );
	}

	/**
	 * Handle successful refund/void response.
	 *
	 * @param WC_Order              $order         Order object.
	 * @param Lekkapay_API_Response $response      API response.
	 * @param float                 $amount        Refund amount.
	 * @param string                $operation_type Operation type (void/refund).
	 * @return bool
	 */
	private function handle_successful_refund_response( $order, $response, $amount, $operation_type ) {
		$refund_id = $response->transaction_id();
		
		if ( $operation_type === 'void' ) {
			$order->add_order_note(
				sprintf(
					__( 'Payment voided via LekkaPay (same business day cancellation). Void ID: %s', 'woocommerce-lekkapay' ),
					$refund_id ?: 'N/A'
				)
			);
			
			$log_message = 'Payment voided successfully';
		} else {
			$order->add_order_note(
				sprintf(
					__( 'Refund of %s processed via LekkaPay. Refund ID: %s', 'woocommerce-lekkapay' ),
					wc_price( $amount, [ 'currency' => $order->get_currency() ] ),
					$refund_id ?: 'N/A'
				)
			);
			
			$log_message = 'Refund processed successfully';
		}

		Lekkapay_Logger::info( $log_message, [
			'order_id'   => $order->get_id(),
			'amount'     => $amount,
			'refund_id'  => $refund_id,
			'operation'  => $operation_type,
		] );

		return true;
	}

	/**
	 * Determine if transaction should be voided (same business day).
	 *
	 * @param WC_Order $order Order object.
	 * @return bool
	 */
	private function should_void_transaction( $order ) {
		// Check if auto-void is enabled
		$auto_void_enabled = 'yes' === $this->get_option( 'auto_void_same_day', 'yes' );
		if ( ! $auto_void_enabled ) {
			return false;
		}

		$order_date = $order->get_date_created();
		if ( ! $order_date ) {
			return false;
		}

		$now = new DateTime( 'now', new DateTimeZone( 'Africa/Johannesburg' ) );
		$order_date_local = new DateTime( $order_date->format( 'Y-m-d H:i:s' ), new DateTimeZone( 'Africa/Johannesburg' ) );

		// Check if it's the same date
		$same_date = $now->format( 'Y-m-d' ) === $order_date_local->format( 'Y-m-d' );
		if ( ! $same_date ) {
			return false;
		}

		// Check business day restriction if enabled
		$business_days_only = 'yes' === $this->get_option( 'void_business_days_only', 'yes' );
		if ( $business_days_only ) {
			$is_business_day = ! in_array( $now->format( 'N' ), [ '6', '7' ] ); // 6=Saturday, 7=Sunday
			return $is_business_day;
		}
		
		return true;
	}

	/**
	 * Determine payment method from order data.
	 * Note: Currently only CARD transactions support refunds/voids.
	 *
	 * @param WC_Order $order Order object.
	 * @return string
	 */
	private function determine_payment_method( $order ) {
		// Try to get from stored payment method
		$payment_method = $order->get_meta( '_lekkapay_payment_method', true );
		
		// Map common payment methods to API format (CARD transactions only for refunds)
		$card_payment_methods = [
			'card',
			'credit_card',
			'debit_card',
			'visa',
			'mastercard',
			'amex',
			'paypal', // PayPal transactions are often processed as card
		];

		if ( ! empty( $payment_method ) && in_array( strtolower( $payment_method ), $card_payment_methods ) ) {
			return 'CARD';
		}

		// Check if it's a non-card payment method
		$non_card_methods = [ 'eft', 'instant_eft', 'mpesa', 'm-pesa', 'crypto', 'bitcoin', 'voucher' ];
		if ( ! empty( $payment_method ) && in_array( strtolower( $payment_method ), $non_card_methods ) ) {
			// Return the actual method type for proper error messaging
			$method_mapping = [
				'eft'        => 'EFT',
				'instant_eft' => 'EFT',
				'mpesa'      => 'MPESA',
				'm-pesa'     => 'MPESA',
				'crypto'     => 'CRYPTO',
				'bitcoin'    => 'CRYPTO',
				'voucher'    => 'VOUCHER-ZA',
			];
			
			return $method_mapping[ strtolower( $payment_method ) ] ?? 'NON-CARD';
		}

		// Default to CARD if we can't determine the method (most common case)
		return 'CARD';
	}

	/**
	 * Add payment method.
	 *
	 * @return array
	 */
	public function add_payment_method() {
		if ( ! is_user_logged_in() ) {
			wc_add_notice( __( 'You must be logged in to save payment methods.', 'woocommerce-lekkapay' ), 'error' );
			return [ 'result' => 'failure' ];
		}

		// Create a zero-amount order for tokenization
		$order = $this->create_tokenization_order();
		if ( ! $order ) {
			wc_add_notice( __( 'Unable to create tokenization session.', 'woocommerce-lekkapay' ), 'error' );
			return [ 'result' => 'failure' ];
		}

		$order->update_meta_data( '_lekkapay_save_payment_method', true );
		$order->update_meta_data( '_lekkapay_tokenization_only', true );
		$order->save();

		$payload = $this->build_hpp_payload( $order );
		$payload['order']['total_amount'] = '0.00'; // Zero amount for tokenization
		$payload['tokenize_only'] = true;

		$response = $this->api_client->create_hpp_session( $payload );

		if ( $response->is_error() ) {
			$error_message = $response->message();
			wc_add_notice( __( 'Error creating payment method: ', 'woocommerce-lekkapay' ) . $error_message, 'error' );
			return [ 'result' => 'failure' ];
		}

		$redirect_url = $response->redirect_url();
		if ( empty( $redirect_url ) ) {
			wc_add_notice( __( 'Error: No redirect URL received.', 'woocommerce-lekkapay' ), 'error' );
			return [ 'result' => 'failure' ];
		}

		return [
			'result'   => 'success',
			'redirect' => $redirect_url,
		];
	}

	/**
	 * Create order for tokenization purposes.
	 *
	 * @return WC_Order|false
	 */
	private function create_tokenization_order() {
		try {
			$order = wc_create_order();
			$order->set_customer_id( get_current_user_id() );
			$order->set_currency( get_woocommerce_currency() );
			$order->set_total( 0 );
			$order->set_status( 'pending' );
			$order->save();
			
			return $order;
		} catch ( Exception $e ) {
			Lekkapay_Logger::error( 'Failed to create tokenization order', [ 'error' => $e->getMessage() ] );
			return false;
		}
	}

	/**
	 * Scheduled subscription payment.
	 *
	 * @param float    $amount_to_charge Amount to charge.
	 * @param WC_Order $renewal_order    Renewal order.
	 */
	public function scheduled_subscription_payment( $amount_to_charge, $renewal_order ) {
		$subscriptions = wcs_get_subscriptions_for_renewal_order( $renewal_order );
		$subscription = array_shift( $subscriptions );

		if ( ! $subscription ) {
			$renewal_order->update_status( 'failed', __( 'Subscription not found for renewal.', 'woocommerce-lekkapay' ) );
			return;
		}

		$tokens = WC_Payment_Tokens::get_customer_tokens( $subscription->get_customer_id(), $this->id );
		if ( empty( $tokens ) ) {
			$renewal_order->update_status( 'failed', __( 'No saved payment method found.', 'woocommerce-lekkapay' ) );
			return;
		}

		$token = array_shift( $tokens );
		$response = $this->api_client->charge_token(
			$token->get_token(),
			$amount_to_charge,
			$renewal_order->get_currency(),
			$this->generate_order_reference( $renewal_order, 'renewal' )
		);

		if ( $response->is_error() ) {
			$error_message = $response->message();
			$renewal_order->update_status( 'failed', sprintf( __( 'Renewal payment failed: %s', 'woocommerce-lekkapay' ), $error_message ) );
			Lekkapay_Logger::error( 'Subscription renewal failed', [
				'order_id' => $renewal_order->get_id(),
				'error'    => $error_message,
			] );
			return;
		}

		$transaction_id = $response->transaction_id();
		$renewal_order->set_transaction_id( $transaction_id );
		$renewal_order->payment_complete( $transaction_id );

		Lekkapay_Logger::info( 'Subscription renewal successful', [
			'order_id'       => $renewal_order->get_id(),
			'transaction_id' => $transaction_id,
		] );
	}

	/**
	 * Delete resubscribe order meta.
	 *
	 * @param WC_Order $resubscribe_order Resubscribe order.
	 */
	public function delete_resubscribe_meta( $resubscribe_order ) {
		$resubscribe_order->delete_meta_data( '_lekkapay_session_id' );
		$resubscribe_order->save();
	}

	/**
	 * Update failing payment method.
	 *
	 * @param WC_Subscription $subscription Subscription object.
	 * @param WC_Order        $renewal_order Renewal order.
	 */
	public function update_failing_payment_method( $subscription, $renewal_order ) {
		$subscription->update_meta_data( '_lekkapay_failing_payment_method_updated', 'yes' );
		$subscription->save();
	}

	/**
	 * Get saved payment method option HTML.
	 *
	 * @param WC_Payment_Token $token Payment token.
	 * @return string
	 */
	public function get_saved_payment_method_option_html( $token ) {
		$card_type = $token->get_card_type();
		$last_four = $token->get_last4();
		$exp_month = $token->get_expiry_month();
		$exp_year = substr( $token->get_expiry_year(), -2 );

		$html = sprintf(
			'<span class="woocommerce-SavedPaymentMethods-tokenLabel">%s ending in %s (%s/%s)</span>',
			esc_html( ucfirst( $card_type ) ),
			esc_html( $last_four ),
			esc_html( $exp_month ),
			esc_html( $exp_year )
		);

		return $html;
	}

	/**
	 * Output for the order received page.
	 *
	 * @param int $order_id Order ID.
	 */
	public function thankyou_page( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// Perform return URL verification if parameters are present
		$this->handle_return_url_verification( $order );

		// Show payment method
		$payment_method = $order->get_meta( '_lekkapay_payment_method', true );
		if ( ! empty( $payment_method ) ) {
			echo '<p><strong>' . esc_html__( 'Payment Method:', 'woocommerce-lekkapay' ) . '</strong> ' . esc_html( ucfirst( $payment_method ) ) . '</p>';
		}

		// Show card details
		$card_details = $order->get_meta( '_lekkapay_card_details', true );
		if ( ! empty( $card_details ) && ! empty( $card_details['last4'] ) ) {
			echo '<p><strong>' . esc_html__( 'Card:', 'woocommerce-lekkapay' ) . '</strong> ';
			echo esc_html( ucfirst( $card_details['brand'] ?? 'Card' ) ) . ' ending in ' . esc_html( $card_details['last4'] );
			if ( ! empty( $card_details['exp_month'] ) && ! empty( $card_details['exp_year'] ) ) {
				echo ' (' . esc_html( $card_details['exp_month'] . '/' . substr( $card_details['exp_year'], -2 ) ) . ')';
			}
			echo '</p>';
		}

		// Show session information for pending orders
		if ( $order->get_status() === 'pending' ) {
			$session_id = $order->get_meta( '_lekkapay_session_id', true );
			if ( ! empty( $session_id ) ) {
				echo '<div class="woocommerce-info">';
				echo '<p>' . esc_html__( 'Your payment is being processed. You will receive an email confirmation once the payment is complete.', 'woocommerce-lekkapay' ) . '</p>';

				$qr_code_url = $order->get_meta( '_lekkapay_qr_code_url', true );
				if ( ! empty( $qr_code_url ) ) {
					echo '<p>' . esc_html__( 'You can also complete your payment by scanning this QR code with your mobile banking app:', 'woocommerce-lekkapay' ) . '</p>';
					echo '<div style="text-align: center; margin: 20px 0;">';
					echo '<img src="' . esc_url( $qr_code_url ) . '" alt="' . esc_attr__( 'Payment QR Code', 'woocommerce-lekkapay' ) . '" style="max-width: 200px; height: auto;" />';
					echo '</div>';
				}
				echo '</div>';
			}
		}
	}

	/**
	 * Get API client instance.
	 *
	 * @return Lekkapay_API_Client
	 */
	public function get_api_client() {
		return $this->api_client;
	}

	/**
	 * Handle return URL verification after payment.
	 *
	 * @param WC_Order $order Order object.
	 */
	private function handle_return_url_verification( $order ) {
		// Check if we have return URL parameters that need verification
		$transaction_id = sanitize_text_field( $_GET['transactionId'] ?? '' );
		$order_id = sanitize_text_field( $_GET['orderId'] ?? '' );
		$payment_type = sanitize_text_field( $_GET['paymentType'] ?? 'CARD' );
		$result = sanitize_text_field( $_GET['result'] ?? '' );

		// Only proceed if we have return URL parameters and order is still pending
		if ( empty( $transaction_id ) || empty( $order_id ) || $order->get_status() !== 'pending' ) {
			return;
		}

		Lekkapay_Logger::info( 'Processing return URL verification', [
			'order_id'       => $order->get_id(),
			'transaction_id' => $transaction_id,
			'payment_type'   => $payment_type,
			'result'         => $result,
		], $this->debug_enabled() );

		// Verify the order ID matches
		$stored_order_id = $order->get_meta( '_lekkapay_original_order_id', true );
		if ( $stored_order_id !== $order_id ) {
			Lekkapay_Logger::error( 'Return URL verification failed: Order ID mismatch', [
				'expected' => $stored_order_id,
				'received' => $order_id,
			] );
			return;
		}

		// Perform retrieve verification call
		try {
			$response = $this->api_client->retrieve_payment_verification( $order_id, $transaction_id, $payment_type );

			if ( $response->is_error() ) {
				Lekkapay_Logger::error( 'Retrieve verification failed', [
					'error' => $response->get_error_message(),
				] );
				return;
			}

			$payment_data = $response->get_data();

			// Validate retrieve response matches return URL data
			if ( ! $this->validate_retrieve_response( $payment_data, $transaction_id, $order ) ) {
				Lekkapay_Logger::error( 'Retrieve response validation failed' );
				return;
			}

			// Update order with verified payment data
			$this->process_verified_payment( $order, $payment_data, $transaction_id );

		} catch ( Exception $e ) {
			Lekkapay_Logger::error( 'Return URL verification exception', [
				'message' => $e->getMessage(),
			] );
		}
	}

	/**
	 * Validate retrieve response against expected data.
	 *
	 * @param array    $payment_data Retrieve API response data.
	 * @param string   $transaction_id Transaction ID from return URL.
	 * @param WC_Order $order Order object.
	 * @return bool
	 */
	private function validate_retrieve_response( $payment_data, $transaction_id, $order ) {
		// Check if we have transaction data
		if ( empty( $payment_data['tran'] ) || ! is_array( $payment_data['tran'] ) ) {
			return false;
		}

		// Find the matching transaction
		$matching_transaction = null;
		foreach ( $payment_data['tran'] as $transaction ) {
			if ( isset( $transaction['id'] ) && (string) $transaction['id'] === (string) $transaction_id ) {
				$matching_transaction = $transaction;
				break;
			}
		}

		if ( ! $matching_transaction ) {
			Lekkapay_Logger::error( 'No matching transaction found in retrieve response', [
				'looking_for'     => $transaction_id,
				'available_trans' => wp_list_pluck( $payment_data['tran'], 'id' ),
			] );
			return false;
		}

		// Validate transaction result is SUCCESS
		if ( ( $matching_transaction['result'] ?? '' ) !== 'SUCCESS' ) {
			Lekkapay_Logger::info( 'Transaction result is not SUCCESS', [
				'result' => $matching_transaction['result'] ?? 'unknown',
			] );
			return false;
		}

		// Validate order amount matches (convert to same format)
		$expected_amount = number_format( (float) $order->get_total(), 2, '.', '' );
		$received_amount = number_format( (float) ( $matching_transaction['amount'] ?? 0 ), 2, '.', '' );

		if ( $expected_amount !== $received_amount ) {
			Lekkapay_Logger::error( 'Amount mismatch in retrieve response', [
				'expected' => $expected_amount,
				'received' => $received_amount,
			] );
			return false;
		}

		return true;
	}


	/**
	 * Process verified payment and update order.
	 *
	 * @param WC_Order $order Order object.
	 * @param array    $payment_data Retrieve API response data.
	 * @param string   $transaction_id Transaction ID.
	 */
	private function process_verified_payment( $order, $payment_data, $transaction_id ) {
		// Update order with transaction ID
		$order->set_transaction_id( $transaction_id );

		// Store payment method information
		if ( ! empty( $payment_data['tran'] ) ) {
			$transaction = null;
			foreach ( $payment_data['tran'] as $trans ) {
				if ( isset( $trans['id'] ) && (string) $trans['id'] === (string) $transaction_id ) {
					$transaction = $trans;
					break;
				}
			}

			if ( $transaction ) {
				// Store payment method details
				$order->update_meta_data( '_lekkapay_payment_method', strtolower( $transaction['card_brand'] ?? 'card' ) );
				$order->update_meta_data( '_lekkapay_payment_type', $transaction['type'] ?? 'SALE' );

				// Store card details if available
				if ( ! empty( $payment_data['order']['truncatedPan'] ) ) {
					$card_details = [
						'last4' => substr( $payment_data['order']['truncatedPan'], -4 ),
						'brand' => strtolower( $transaction['card_brand'] ?? 'card' ),
					];
					$order->update_meta_data( '_lekkapay_card_details', $card_details );
				}

				// Store token if available
				if ( ! empty( $transaction['token'] ) ) {
					$order->update_meta_data( '_lekkapay_customer_token', $transaction['token'] );
				}
			}
		}

		// Complete the payment
		$order->add_order_note( sprintf(
			__( 'Payment verified via return URL. Transaction ID: %s', 'woocommerce-lekkapay' ),
			$transaction_id
		) );

		$order->payment_complete( $transaction_id );
		$order->save();

		Lekkapay_Logger::info( 'Return URL verification completed successfully', [
			'order_id'       => $order->get_id(),
			'transaction_id' => $transaction_id,
		] );
	}
}