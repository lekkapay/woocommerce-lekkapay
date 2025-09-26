<?php

defined( 'ABSPATH' ) || exit;

/**
 * LekkaPay Webhook Handler
 *
 * Handles incoming webhook notifications from LekkaPay.
 */
class Lekkapay_Webhook_Handler {

	/**
	 * Gateway instance.
	 *
	 * @var WC_Gateway_Lekkapay
	 */
	private $gateway;

	/**
	 * Constructor.
	 *
	 * @param WC_Gateway_Lekkapay $gateway Gateway instance.
	 */
	public function __construct( $gateway ) {
		$this->gateway = $gateway;
	}

	/**
	 * Handle webhook notification.
	 */
	public function handle() {
		$raw_body = file_get_contents( 'php://input' );
		$headers = $this->get_request_headers();

		Lekkapay_Logger::debug( 'Webhook received', [
			'headers' => $headers,
			'body'    => $raw_body,
		], $this->gateway->debug_enabled() );

		if ( empty( $raw_body ) ) {
			Lekkapay_Logger::error( 'Empty webhook body received' );
			$this->send_response( 400, 'Empty body' );
			return;
		}

		$payload = json_decode( $raw_body, true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			Lekkapay_Logger::error( 'Invalid JSON in webhook payload', [ 'body' => $raw_body ] );
			$this->send_response( 400, 'Invalid JSON' );
			return;
		}

		// Verify webhook signature if secret is configured
		if ( ! $this->verify_signature( $raw_body, $headers ) ) {
			Lekkapay_Logger::error( 'Webhook signature verification failed' );
			$this->send_response( 401, 'Signature verification failed' );
			return;
		}

		// Process the webhook
		$result = $this->process_webhook( $payload );

		if ( $result ) {
			$this->send_response( 200, 'OK' );
		} else {
			$this->send_response( 400, 'Processing failed' );
		}
	}

	/**
	 * Process webhook payload.
	 *
	 * @param array $payload Webhook payload.
	 * @return bool
	 */
	private function process_webhook( $payload ) {
		$event_type = $payload['event'] ?? $payload['type'] ?? '';
		$payment_data = $payload['data'] ?? $payload;

		Lekkapay_Logger::info( 'Processing webhook', [
			'event_type' => $event_type,
			'data'       => $payment_data,
		] );

		switch ( $event_type ) {
			case 'payment.succeeded':
			case 'payment.completed':
				return $this->handle_payment_success( $payment_data );

			case 'payment.failed':
				return $this->handle_payment_failed( $payment_data );

			case 'payment.cancelled':
			case 'payment.canceled':
				return $this->handle_payment_cancelled( $payment_data );

			case 'payment.refunded':
				return $this->handle_refund( $payment_data );

			default:
				// If no event type, try to process based on status
				$status = $payment_data['order']['status'] ??
						  $payment_data['tran']['result'] ??
						  $payment_data['status'] ?? '';
				return $this->handle_payment_status( $payment_data, $status );
		}
	}

	/**
	 * Handle successful payment.
	 *
	 * @param array $payment_data Payment data.
	 * @return bool
	 */
	private function handle_payment_success( $payment_data ) {
		$order_id = $this->extract_order_id( $payment_data );
		$transaction_id = $payment_data['tran']['id'] ??
						  $payment_data['transaction_id'] ??
						  $payment_data['payment_id'] ??
						  $payment_data['id'] ?? '';

		if ( ! $order_id ) {
			Lekkapay_Logger::error( 'No order ID found in webhook data', [ 'data' => $payment_data ] );
			return false;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			Lekkapay_Logger::error( 'Order not found', [ 'order_id' => $order_id ] );
			return false;
		}

		// Check if already processed
		if ( $order->is_paid() && $order->get_transaction_id() === $transaction_id ) {
			Lekkapay_Logger::info( 'Payment already processed', [ 'order_id' => $order_id ] );
			return true;
		}

		// Perform retrieve verification for additional security
		if ( ! $this->verify_payment_with_retrieve( $order, $transaction_id, $payment_data ) ) {
			$order->add_order_note(
				sprintf(
					__( 'LekkaPay payment verification failed: Could not verify transaction %s via retrieve API. Payment rejected for security.', 'woocommerce-lekkapay' ),
					$transaction_id
				)
			);
			Lekkapay_Logger::error( 'Webhook payment verification failed via retrieve API' );
			return false;
		}

		// Set transaction ID and mark as paid
		if ( ! empty( $transaction_id ) ) {
			$order->set_transaction_id( $transaction_id );
		}

		// Add payment method details
		$payment_method = $payment_data['tran']['card_brand'] ??
						  $payment_data['payment_method'] ?? '';
		if ( ! empty( $payment_method ) ) {
			$order->update_meta_data( '_lekkapay_payment_method', strtolower( $payment_method ) );

			// Store payment type for refund/void operations - use payment method mapping, not transaction type
			$payment_type = $this->map_payment_method_to_type( $payment_method );
			$order->update_meta_data( '_lekkapay_payment_type', $payment_type );
		}

		// Add card details if available from tokenVaultResponse
		if ( isset( $payment_data['tokenVaultResponse']['truncated_pan'] ) ) {
			$card_details = [
				'last4' => substr( $payment_data['tokenVaultResponse']['truncated_pan'], -4 ),
				'brand' => strtolower( $payment_data['tran']['card_brand'] ?? 'card' ),
			];
			$order->update_meta_data( '_lekkapay_card_details', $card_details );
		} elseif ( isset( $payment_data['card'] ) ) {
			// Fallback to old card structure
			$card_details = [
				'last4' => $payment_data['card']['last4'] ?? '',
				'brand' => $payment_data['card']['brand'] ?? '',
				'exp_month' => $payment_data['card']['exp_month'] ?? '',
				'exp_year' => $payment_data['card']['exp_year'] ?? '',
			];
			$order->update_meta_data( '_lekkapay_card_details', $card_details );
		}

		$order->add_order_note(
			sprintf(
				__( 'Payment completed via LekkaPay. Transaction ID: %s', 'woocommerce-lekkapay' ),
				$transaction_id
			)
		);

		$order->payment_complete( $transaction_id );

		// Handle tokenization
		$this->handle_tokenization( $order, $payment_data );

		Lekkapay_Logger::info( 'Payment completed successfully', [
			'order_id'       => $order_id,
			'transaction_id' => $transaction_id,
		] );

		return true;
	}

	/**
	 * Handle failed payment.
	 *
	 * @param array $payment_data Payment data.
	 * @return bool
	 */
	private function handle_payment_failed( $payment_data ) {
		$order_id = $this->extract_order_id( $payment_data );
		$failure_reason = $payment_data['failure_reason'] ?? $payment_data['decline_reason'] ?? '';

		if ( ! $order_id ) {
			Lekkapay_Logger::error( 'No order ID found in webhook data', [ 'data' => $payment_data ] );
			return false;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			Lekkapay_Logger::error( 'Order not found', [ 'order_id' => $order_id ] );
			return false;
		}

		$note = __( 'Payment failed via LekkaPay.', 'woocommerce-lekkapay' );
		if ( ! empty( $failure_reason ) ) {
			$note .= ' ' . sprintf( __( 'Reason: %s', 'woocommerce-lekkapay' ), $failure_reason );
		}

		$order->update_status( 'failed', $note );

		Lekkapay_Logger::info( 'Payment failed', [
			'order_id' => $order_id,
			'reason'   => $failure_reason,
		] );

		return true;
	}

	/**
	 * Handle cancelled payment.
	 *
	 * @param array $payment_data Payment data.
	 * @return bool
	 */
	private function handle_payment_cancelled( $payment_data ) {
		$order_id = $this->extract_order_id( $payment_data );

		if ( ! $order_id ) {
			Lekkapay_Logger::error( 'No order ID found in webhook data', [ 'data' => $payment_data ] );
			return false;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			Lekkapay_Logger::error( 'Order not found', [ 'order_id' => $order_id ] );
			return false;
		}

		$order->update_status( 'cancelled', __( 'Payment cancelled by customer via LekkaPay.', 'woocommerce-lekkapay' ) );

		Lekkapay_Logger::info( 'Payment cancelled', [ 'order_id' => $order_id ] );

		return true;
	}

	/**
	 * Handle refund notification.
	 *
	 * @param array $payment_data Payment data.
	 * @return bool
	 */
	private function handle_refund( $payment_data ) {
		$order_id = $this->extract_order_id( $payment_data );
		$refund_amount = $payment_data['refund_amount'] ?? $payment_data['amount'] ?? 0;
		$refund_id = $payment_data['refund_id'] ?? '';

		if ( ! $order_id ) {
			Lekkapay_Logger::error( 'No order ID found in refund webhook data', [ 'data' => $payment_data ] );
			return false;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			Lekkapay_Logger::error( 'Order not found for refund', [ 'order_id' => $order_id ] );
			return false;
		}

		$note = sprintf(
			__( 'Refund processed via LekkaPay. Amount: %s', 'woocommerce-lekkapay' ),
			wc_price( $refund_amount, [ 'currency' => $order->get_currency() ] )
		);

		if ( ! empty( $refund_id ) ) {
			$note .= ' ' . sprintf( __( 'Refund ID: %s', 'woocommerce-lekkapay' ), $refund_id );
		}

		$order->add_order_note( $note );

		Lekkapay_Logger::info( 'Refund processed', [
			'order_id'      => $order_id,
			'refund_amount' => $refund_amount,
			'refund_id'     => $refund_id,
		] );

		return true;
	}

	/**
	 * Handle payment status based on status field.
	 *
	 * @param array  $payment_data Payment data.
	 * @param string $status       Payment status.
	 * @return bool
	 */
	private function handle_payment_status( $payment_data, $status ) {
		switch ( strtoupper( $status ) ) {
			case 'SUCCESS':
			case 'SUCCEEDED':
			case 'COMPLETED':
			case 'PAID':
				return $this->handle_payment_success( $payment_data );

			case 'FAILED':
			case 'DECLINED':
				return $this->handle_payment_failed( $payment_data );

			case 'CANCELLED':
			case 'CANCELED':
				return $this->handle_payment_cancelled( $payment_data );

			default:
				Lekkapay_Logger::warning( 'Unknown payment status', [
					'status' => $status,
					'data'   => $payment_data,
				] );
				return false;
		}
	}

	/**
	 * Handle payment tokenization.
	 *
	 * @param WC_Order $order        Order object.
	 * @param array    $payment_data Payment data.
	 */
	private function handle_tokenization( $order, $payment_data ) {
		// Check if customer requested to save payment method
		$save_payment_method = $order->get_meta( '_lekkapay_save_payment_method', true );
		
		if ( ! $save_payment_method ) {
			return;
		}

		$payment_token = $payment_data['tokenVaultResponse']['token'] ??
						$payment_data['payment_token'] ??
						$payment_data['token'] ?? '';

		// Extract card data from either tokenVaultResponse or fallback to card structure
		$card_data = [];
		if ( isset( $payment_data['tokenVaultResponse'] ) ) {
			$card_data = [
				'last4' => substr( $payment_data['tokenVaultResponse']['truncated_pan'] ?? '', -4 ),
				'brand' => strtolower( $payment_data['tran']['card_brand'] ?? '' ),
			];
		} else {
			$card_data = $payment_data['card'] ?? [];
		}

		if ( empty( $payment_token ) || empty( array_filter( $card_data ) ) ) {
			return;
		}

		$customer_id = $order->get_customer_id();
		if ( ! $customer_id ) {
			return;
		}

		// Create WooCommerce payment token
		$token = new WC_Payment_Token_CC();
		$token->set_token( $payment_token );
		$token->set_gateway_id( $this->gateway->id );
		$token->set_last4( $card_data['last4'] ?? '' );
		$token->set_expiry_year( $card_data['exp_year'] ?? '' );
		$token->set_expiry_month( $card_data['exp_month'] ?? '' );
		$token->set_card_type( strtolower( $card_data['brand'] ?? '' ) );
		$token->set_user_id( $customer_id );

		if ( $token->save() ) {
			$order->add_order_note( __( 'Payment method saved for future use.', 'woocommerce-lekkapay' ) );
			Lekkapay_Logger::info( 'Payment token saved', [ 'token_id' => $token->get_id() ] );
		}
	}

	/**
	 * Extract order ID from payment data.
	 *
	 * @param array $payment_data Payment data.
	 * @return int|null
	 */
	private function extract_order_id( $payment_data ) {
		// Try various possible fields for order reference
		$reference = $payment_data['order']['id'] ??
					$payment_data['reference'] ??
					$payment_data['order_id'] ??
					$payment_data['merchant_reference'] ??
					$payment_data['external_id'] ?? '';

		if ( empty( $reference ) ) {
			return null;
		}

		// Extract order ID from reference (assuming format: WC-123 or just 123)
		if ( strpos( $reference, 'WC-' ) === 0 ) {
			$order_id = (int) str_replace( 'WC-', '', $reference );
		} else {
			$order_id = (int) $reference;
		}

		return $order_id > 0 ? $order_id : null;
	}

	/**
	 * Verify webhook signature.
	 *
	 * @param string $raw_body Raw request body.
	 * @param array  $headers  Request headers.
	 * @return bool
	 */
	private function verify_signature( $raw_body, $headers ) {
		$webhook_secret = $this->gateway->get_webhook_secret();
		
		if ( empty( $webhook_secret ) ) {
			// If no webhook secret is configured, skip verification
			return true;
		}

		$signature = $headers['X-Lekkapay-Signature'] ?? 
					$headers['X-Signature'] ?? 
					$headers['HTTP_X_LEKKAPAY_SIGNATURE'] ?? 
					$headers['HTTP_X_SIGNATURE'] ?? '';

		if ( empty( $signature ) ) {
			return false;
		}

		$expected_signature = hash_hmac( 'sha256', $raw_body, $webhook_secret );

		return hash_equals( $expected_signature, $signature );
	}

	/**
	 * Get request headers.
	 *
	 * @return array
	 */
	private function get_request_headers() {
		$headers = [];
		
		foreach ( $_SERVER as $key => $value ) {
			if ( strpos( $key, 'HTTP_' ) === 0 ) {
				$header = str_replace( ' ', '-', ucwords( str_replace( '_', ' ', strtolower( substr( $key, 5 ) ) ) ) );
				$headers[ $header ] = $value;
			}
		}

		return $headers;
	}

	/**
	 * Send HTTP response.
	 *
	 * @param int    $status_code HTTP status code.
	 * @param string $message     Response message.
	 */
	private function send_response( $status_code, $message = '' ) {
		status_header( $status_code );
		
		if ( ! empty( $message ) ) {
			echo esc_html( $message );
		}

		exit;
	}

	/**
	 * Map payment method to API payment type.
	 *
	 * @param string $payment_method Payment method from webhook.
	 * @return string
	 */
	private function map_payment_method_to_type( $payment_method ) {
		$method_mapping = [
			'card'       => 'CARD',
			'credit_card' => 'CARD',
			'debit_card' => 'CARD',
			'visa'       => 'CARD',
			'mastercard' => 'CARD',
			'amex'       => 'CARD',
			'paypal'     => 'CARD', // PayPal is often processed as card
			'eft'        => 'EFT',
			'instant_eft' => 'EFT',
			'bank_transfer' => 'EFT',
			'mpesa'      => 'MPESA',
			'm-pesa'     => 'MPESA',
			'crypto'     => 'CRYPTO',
			'cryptocurrency' => 'CRYPTO',
			'bitcoin'    => 'CRYPTO',
			'voucher'    => 'VOUCHER-ZA',
			'voucher-za' => 'VOUCHER-ZA',
		];

		$payment_method_lower = strtolower( $payment_method );

		return $method_mapping[ $payment_method_lower ] ?? 'CARD';
	}

	/**
	 * Verify webhook payment data using retrieve API call.
	 *
	 * @param WC_Order $order Order object.
	 * @param string   $transaction_id Transaction ID from webhook.
	 * @param array    $webhook_data Original webhook data.
	 * @return bool
	 */
	private function verify_payment_with_retrieve( $order, $transaction_id, $webhook_data ) {
		// Get stored order reference
		$stored_order_id = $order->get_meta( '_lekkapay_original_order_id', true );
		if ( empty( $stored_order_id ) ) {
			$order->add_order_note(
				__( 'LekkaPay verification failed: No original order ID stored for verification', 'woocommerce-lekkapay' )
			);
			Lekkapay_Logger::error( 'No stored order ID for retrieve verification' );
			return false;
		}

		// Determine payment type from webhook data - use payment method, not transaction type
		$payment_method = $webhook_data['tran']['card_brand'] ??
						  $webhook_data['payment_method'] ?? 'card';
		// Always map the payment method to get the correct type (CARD, not SALE)
		$payment_type = $this->map_payment_method_to_type( $payment_method );

		try {
			// Create API client instance (use gateway's instance)
			$api_client = $this->gateway->get_api_client();

			Lekkapay_Logger::debug( 'Attempting retrieve verification', [
				'stored_order_id' => $stored_order_id,
				'transaction_id' => $transaction_id,
				'payment_type' => $payment_type,
				'payment_method' => $payment_method,
			], $this->gateway->debug_enabled() );

			// Perform retrieve verification
			$response = $api_client->retrieve_payment_verification( $stored_order_id, $transaction_id, $payment_type );

			if ( $response->is_error() ) {
				$error_message = $response->get_error_message();
				$order->add_order_note(
					sprintf(
						__( 'LekkaPay verification failed: Retrieve API call failed - %s', 'woocommerce-lekkapay' ),
						$error_message
					)
				);
				Lekkapay_Logger::error( 'Retrieve verification API call failed', [
					'error' => $error_message,
				] );
				return false;
			}

			$retrieve_data = $response->get_data();

			// Validate the retrieve response matches webhook data
			if ( ! $this->validate_webhook_against_retrieve( $webhook_data, $retrieve_data, $transaction_id, $order ) ) {
				$order->add_order_note(
					sprintf(
						__( 'LekkaPay verification failed: Transaction data mismatch between webhook and retrieve API for transaction %s', 'woocommerce-lekkapay' ),
						$transaction_id
					)
				);
				Lekkapay_Logger::error( 'Webhook data validation against retrieve response failed' );
				return false;
			}

			Lekkapay_Logger::info( 'Webhook verification successful via retrieve API', [
				'transaction_id' => $transaction_id,
				'order_id' => $order->get_id(),
			] );

			return true;

		} catch ( Exception $e ) {
			$order->add_order_note(
				sprintf(
					__( 'LekkaPay verification failed: System error during retrieve verification - %s', 'woocommerce-lekkapay' ),
					$e->getMessage()
				)
			);
			Lekkapay_Logger::error( 'Webhook retrieve verification exception', [
				'message' => $e->getMessage(),
				'transaction_id' => $transaction_id,
			] );
			return false;
		}
	}

	/**
	 * Validate webhook data against retrieve API response.
	 *
	 * @param array    $webhook_data Webhook payment data.
	 * @param array    $retrieve_data Retrieve API response data.
	 * @param string   $transaction_id Transaction ID.
	 * @param WC_Order $order Order object.
	 * @return bool
	 */
	private function validate_webhook_against_retrieve( $webhook_data, $retrieve_data, $transaction_id, $order ) {
		// Check if we have transaction data in retrieve response
		if ( empty( $retrieve_data['tran'] ) || ! is_array( $retrieve_data['tran'] ) ) {
			Lekkapay_Logger::error( 'No transaction data in retrieve response' );
			return false;
		}

		// Find matching transaction in retrieve response
		$matching_transaction = null;
		foreach ( $retrieve_data['tran'] as $transaction ) {
			if ( isset( $transaction['id'] ) && (string) $transaction['id'] === (string) $transaction_id ) {
				$matching_transaction = $transaction;
				break;
			}
		}

		if ( ! $matching_transaction ) {
			Lekkapay_Logger::error( 'Transaction not found in retrieve response', [
				'looking_for' => $transaction_id,
				'available' => wp_list_pluck( $retrieve_data['tran'], 'id' ),
			] );
			return false;
		}

		// Validate transaction is successful
		if ( ( $matching_transaction['result'] ?? '' ) !== 'SUCCESS' ) {
			Lekkapay_Logger::error( 'Transaction result is not SUCCESS in retrieve response', [
				'result' => $matching_transaction['result'] ?? 'unknown',
			] );
			return false;
		}

		// Validate order amount matches
		$expected_amount = number_format( (float) $order->get_total(), 2, '.', '' );
		$retrieve_amount = number_format( (float) ( $matching_transaction['amount'] ?? 0 ), 2, '.', '' );

		if ( $expected_amount !== $retrieve_amount ) {
			Lekkapay_Logger::error( 'Amount mismatch between webhook and retrieve', [
				'expected' => $expected_amount,
				'retrieve_amount' => $retrieve_amount,
			] );
			return false;
		}

		// Validate total captured amount if available
		if ( isset( $retrieve_data['totalCapturedAmount'] ) ) {
			$total_captured = number_format( (float) $retrieve_data['totalCapturedAmount'], 2, '.', '' );
			if ( $expected_amount !== $total_captured ) {
				Lekkapay_Logger::error( 'Total captured amount mismatch', [
					'expected' => $expected_amount,
					'total_captured' => $total_captured,
				] );
				return false;
			}
		}

		return true;
	}
}