<?php

defined( 'ABSPATH' ) || exit;

/**
 * LekkaPay API Client
 *
 * Handles communication with the LekkaPay API.
 */
class Lekkapay_API_Client {

	/**
	 * API environment.
	 *
	 * @var string
	 */
	private $environment;

	/**
	 * API public key.
	 *
	 * @var string
	 */
	private $public_key;

	/**
	 * API secret key.
	 *
	 * @var string
	 */
	private $secret_key;

	/**
	 * Debug mode flag.
	 *
	 * @var bool
	 */
	private $debug_mode;

	/**
	 * API base URLs.
	 *
	 * @var array
	 */
	private $api_urls = [
		'sandbox'    => 'https://hosted.apsdev.co.za/v2',
		'production' => 'https://hosted.lekkapay.com/v2',
	];

	/**
	 * Refund/Void API base URLs.
	 *
	 * @var array
	 */
	private $refund_api_urls = [
		'sandbox'    => 'https://api.apsdev.co.za/v2',
		'production' => 'https://api.lekkapay.com/v2',
	];

	/**
	 * Request timeout in seconds.
	 *
	 * @var int
	 */
	private $timeout = 30;

	/**
	 * Constructor.
	 *
	 * @param string $environment Environment (sandbox/production).
	 * @param string $public_key  API public key.
	 * @param string $secret_key  API secret key.
	 * @param bool   $debug_mode  Debug mode flag.
	 */
	public function __construct( $environment, $public_key, $secret_key, $debug_mode = false ) {
		$this->environment = $environment;
		$this->public_key  = $public_key;
		$this->secret_key  = $secret_key;
		$this->debug_mode  = $debug_mode;
	}

	/**
	 * Create HPP session.
	 *
	 * @param array $payload Session payload.
	 * @return Lekkapay_API_Response
	 */
	public function create_hpp_session( $payload ) {
		$endpoint = '/hpp/sessions';
		$url = $this->get_api_url( $endpoint );

		// Add authentication credentials to the payload as required by API spec
		$payload['authentication'] = [
			'api_key'    => $this->public_key,
			'api_secret' => $this->secret_key,
		];

		return $this->make_request( 'POST', $url, $payload );
	}

	/**
	 * Retrieve payment details.
	 *
	 * @param string $payment_id Payment ID.
	 * @return Lekkapay_API_Response
	 */
	public function retrieve_payment( $payment_id ) {
		$endpoint = "/payments/{$payment_id}";
		$url = $this->get_api_url( $endpoint );

		return $this->make_request( 'GET', $url );
	}

	/**
	 * Retrieve payment details for verification using new API spec.
	 *
	 * @param string $order_id      Original order ID.
	 * @param string $transaction_id Transaction ID from return/webhook.
	 * @param string $payment_type   Payment type (CARD, EFT, etc).
	 * @return Lekkapay_API_Response
	 */
	public function retrieve_payment_verification( $order_id, $transaction_id, $payment_type = 'CARD' ) {
		$url = $this->get_refund_api_url( '/retrieve' );

		$payload = [
			'payment_type'   => strtoupper( $payment_type ),
			'authentication' => [
				'api_key'    => $this->public_key,
				'api_secret' => $this->secret_key,
			],
			'order' => [
				'id' => $order_id,
			],
			'transactionId' => $transaction_id,
		];

		return $this->make_request( 'POST', $url, $payload );
	}

	/**
	 * Process refund using new API specification.
	 *
	 * @param string $order_id       Original order ID.
	 * @param float  $amount         Refund amount.
	 * @param string $currency       Order currency.
	 * @param string $reason         Refund reason.
	 * @param string $payment_method Payment method used (card, eft, etc).
	 * @return Lekkapay_API_Response
	 */
	public function refund( $order_id, $amount, $currency = 'ZAR', $reason = '', $payment_method = 'CARD' ) {
		$url = $this->get_refund_api_url( '/refund' );

		$payload = [
			'payment_type' => strtoupper( $payment_method ),
			'authentication' => [
				'api_key'    => $this->public_key,
				'api_secret' => $this->secret_key,
			],
			'order' => [
				'ID' => $order_id,
				'amount' => round( (float) $amount, 2 ),
				'currency' => strtoupper( $currency ),
			],
		];

		if ( ! empty( $reason ) ) {
			$payload['reason'] = $reason;
		}

		return $this->make_request( 'POST', $url, $payload );
	}

	/**
	 * Process void using new API specification.
	 *
	 * @param string $order_id            Original order ID.
	 * @param string $transaction_id      Target transaction ID to void.
	 * @param string $payment_method      Payment method used (card, eft, etc).
	 * @return Lekkapay_API_Response
	 */
	public function void( $order_id, $transaction_id, $payment_method = 'CARD' ) {
		$url = $this->get_refund_api_url( '/void' );

		$payload = [
			'payment_type' => strtoupper( $payment_method ),
			'authentication' => [
				'api_key'    => $this->public_key,
				'api_secret' => $this->secret_key,
			],
			'order' => [
				'ID' => $order_id,
			],
			'targetTransactionId' => $transaction_id,
		];

		return $this->make_request( 'POST', $url, $payload );
	}

	/**
	 * Charge saved token.
	 *
	 * @param string $token     Payment token.
	 * @param float  $amount    Amount to charge.
	 * @param string $currency  Currency code.
	 * @param string $reference Order reference.
	 * @return Lekkapay_API_Response
	 */
	public function charge_token( $token, $amount, $currency, $reference ) {
		$endpoint = '/payments/token';
		$url = $this->get_api_url( $endpoint );

		$payload = [
			'token'     => $token,
			'amount'    => round( (float) $amount, 2 ),
			'currency'  => $currency,
			'reference' => $reference,
		];

		return $this->make_request( 'POST', $url, $payload );
	}

	/**
	 * Make HTTP request to API.
	 *
	 * @param string $method  HTTP method.
	 * @param string $url     Request URL.
	 * @param array  $payload Request payload.
	 * @return Lekkapay_API_Response
	 */
	private function make_request( $method, $url, $payload = [] ) {
		$headers = $this->get_request_headers();
		$args = [
			'method'  => $method,
			'headers' => $headers,
			'timeout' => $this->timeout,
		];

		if ( ! empty( $payload ) && in_array( $method, [ 'POST', 'PUT', 'PATCH' ], true ) ) {
			$args['body'] = wp_json_encode( $payload );
		}

		Lekkapay_Logger::log_api_request( $method, $url, $headers, $payload, $this->debug_mode );

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			$error_message = $response->get_error_message();
			Lekkapay_Logger::error( 'API Request Error', [ 'error' => $error_message ] );
			return new Lekkapay_API_Response( null, $error_message, true, 0, $this->environment );
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$response_headers = wp_remote_retrieve_headers( $response );
		$body = wp_remote_retrieve_body( $response );

		Lekkapay_Logger::log_api_response( $status_code, $response_headers, $body, $this->debug_mode );

		$decoded_body = json_decode( $body, true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			Lekkapay_Logger::error( 'Invalid JSON response', [ 'body' => $body ] );
			return new Lekkapay_API_Response( null, 'Invalid JSON response', true, $status_code, $this->environment );
		}

		$is_error = $status_code < 200 || $status_code >= 300;

		return new Lekkapay_API_Response( $decoded_body, null, $is_error, $status_code, $this->environment );
	}

	/**
	 * Get API base URL.
	 *
	 * @param string $endpoint API endpoint.
	 * @return string
	 */
	private function get_api_url( $endpoint ) {
		$base_url = $this->api_urls[ $this->environment ] ?? $this->api_urls['sandbox'];
		return $base_url . $endpoint;
	}

	/**
	 * Get refund API base URL.
	 *
	 * @param string $endpoint API endpoint.
	 * @return string
	 */
	private function get_refund_api_url( $endpoint ) {
		$base_url = $this->refund_api_urls[ $this->environment ] ?? $this->refund_api_urls['sandbox'];
		return $base_url . $endpoint;
	}

	/**
	 * Get request headers.
	 *
	 * @return array
	 */
	private function get_request_headers() {
		return [
			'Content-Type' => 'application/json',
			'User-Agent'   => 'WooCommerce-LekkaPay/' . WC_LEKKAPAY_VERSION,
		];
	}
}

/**
 * LekkaPay API Response Class
 *
 * Represents an API response from LekkaPay.
 */
class Lekkapay_API_Response {

	/**
	 * Response data.
	 *
	 * @var array|null
	 */
	private $data;

	/**
	 * Error message.
	 *
	 * @var string|null
	 */
	private $error_message;

	/**
	 * Whether response is an error.
	 *
	 * @var bool
	 */
	private $is_error;

	/**
	 * HTTP status code.
	 *
	 * @var int
	 */
	private $status_code;

	/**
	 * API environment.
	 *
	 * @var string
	 */
	private $environment;

	/**
	 * Constructor.
	 *
	 * @param array|null  $data         Response data.
	 * @param string|null $error_message Error message.
	 * @param bool        $is_error     Whether response is an error.
	 * @param int         $status_code  HTTP status code.
	 * @param string      $environment  API environment.
	 */
	public function __construct( $data, $error_message = null, $is_error = false, $status_code = 200, $environment = 'sandbox' ) {
		$this->data = $data;
		$this->error_message = $error_message;
		$this->is_error = $is_error;
		$this->status_code = $status_code;
		$this->environment = $environment;
	}

	/**
	 * Check if response is an error.
	 *
	 * @return bool
	 */
	public function is_error() {
		// First check if it was marked as HTTP error
		if ( $this->is_error ) {
			return true;
		}

		// Check LekkaPay specific error conditions in response body
		if ( $this->data && is_array( $this->data ) ) {
			// Check response code - should be "00" or "0" for success
			if ( isset( $this->data['response']['code'] ) ) {
				$code = (string) $this->data['response']['code'];
				if ( $code !== '00' && $code !== '0' ) {
					// Debug log for response code error detection
					if ( function_exists( 'Lekkapay_Logger' ) ) {
						Lekkapay_Logger::debug( 'API error detected - response code', [
							'code' => $code,
							'expected' => '00 or 0',
						] );
					}
					return true;
				}
			}

			// Check transaction result - should be "SUCCESS" for success
			if ( isset( $this->data['tran']['result'] ) ) {
				$result = strtoupper( $this->data['tran']['result'] );
				if ( $result === 'ERROR' || $result === 'FAILED' ) {
					// Debug log for transaction result error detection
					if ( function_exists( 'Lekkapay_Logger' ) ) {
						Lekkapay_Logger::debug( 'API error detected - transaction result', [
							'result' => $result,
						] );
					}
					return true;
				}
			}

			// Check order status - should not be error states
			if ( isset( $this->data['order']['status'] ) ) {
				$status = strtoupper( $this->data['order']['status'] );
				if ( in_array( $status, [ 'INVALID_REQUEST', 'ERROR', 'FAILED' ], true ) ) {
					// Debug log for order status error detection
					if ( function_exists( 'Lekkapay_Logger' ) ) {
						Lekkapay_Logger::debug( 'API error detected - order status', [
							'status' => $status,
						] );
					}
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Get error message.
	 *
	 * @return string
	 */
	public function get_error_message() {
		if ( $this->error_message ) {
			return $this->error_message;
		}

		if ( $this->is_error() && $this->data ) {
			// Handle LekkaPay response format
			if ( isset( $this->data['response']['text'] ) ) {
				return $this->data['response']['text'];
			}

			// Handle OpenAPI spec error format
			if ( isset( $this->data['error']['message'] ) ) {
				$error_message = $this->data['error']['message'];

				// Add detail messages if available
				if ( isset( $this->data['error']['details'] ) && is_array( $this->data['error']['details'] ) ) {
					$details = [];
					foreach ( $this->data['error']['details'] as $detail ) {
						if ( isset( $detail['message'] ) ) {
							$details[] = $detail['message'];
						}
					}
					if ( ! empty( $details ) ) {
						$error_message .= ': ' . implode( ', ', $details );
					}
				}

				return $error_message;
			}

			// Legacy error format support
			if ( isset( $this->data['message'] ) ) {
				return $this->data['message'];
			}

			if ( isset( $this->data['error'] ) ) {
				return is_array( $this->data['error'] )
					? wp_json_encode( $this->data['error'] )
					: $this->data['error'];
			}
		}

		return $this->is_error() ? __( 'Unknown error occurred', 'woocommerce-lekkapay' ) : '';
	}

	/**
	 * Get error message (legacy method).
	 *
	 * @return string
	 */
	public function message() {
		return $this->get_error_message();
	}

	/**
	 * Get redirect URL from HPP session response.
	 *
	 * @return string|null
	 */
	public function redirect_url() {
		if ( $this->is_error || ! $this->data ) {
			return null;
		}

		// According to OpenAPI spec, checkout_url is in urls.checkout_url
		if ( isset( $this->data['urls']['checkout_url'] ) ) {
			$checkout_url = $this->data['urls']['checkout_url'];
			// If it's a relative URL, prepend the base URL
			if ( strpos( $checkout_url, '/' ) === 0 ) {
				// Get base URL from the API environment
				$api_urls = [
					'sandbox'    => 'https://hosted.apsdev.co.za',
					'production' => 'https://hosted.lekkapay.com',
				];
				$base_url = $api_urls[ $this->environment ?? 'sandbox' ] ?? $api_urls['sandbox'];
				return $base_url . $checkout_url;
			}
			return $checkout_url;
		}

		// Fallback to legacy fields
		return $this->data['redirect_url'] ?? $this->data['session_url'] ?? null;
	}

	/**
	 * Get transaction ID.
	 *
	 * @return string|null
	 */
	public function transaction_id() {
		if ( $this->is_error || ! $this->data ) {
			return null;
		}

		// According to OpenAPI spec, the session ID is in the 'id' field
		return $this->data['id'] ?? $this->data['transaction_id'] ?? $this->data['payment_id'] ?? null;
	}

	/**
	 * Get payment status.
	 *
	 * @return string|null
	 */
	public function status() {
		if ( $this->is_error || ! $this->data ) {
			return null;
		}

		return $this->data['status'] ?? null;
	}

	/**
	 * Get payment token for tokenization.
	 *
	 * @return string|null
	 */
	public function payment_token() {
		if ( $this->is_error || ! $this->data ) {
			return null;
		}

		return $this->data['payment_token'] ?? $this->data['token'] ?? null;
	}

	/**
	 * Get card details for tokenization.
	 *
	 * @return array|null
	 */
	public function card_details() {
		if ( $this->is_error || ! $this->data ) {
			return null;
		}

		return $this->data['card'] ?? null;
	}

	/**
	 * Get raw response data.
	 *
	 * @return array|null
	 */
	public function get_data() {
		return $this->data;
	}

	/**
	 * Get QR code URL from HPP session response.
	 *
	 * @return string|null
	 */
	public function qr_code_url() {
		if ( $this->is_error || ! $this->data ) {
			return null;
		}

		// According to OpenAPI spec, QR code URL is in urls.qr_code
		if ( isset( $this->data['urls']['qr_code'] ) ) {
			$qr_code_url = $this->data['urls']['qr_code'];
			// If it's a relative URL, prepend the base URL
			if ( strpos( $qr_code_url, '/' ) === 0 ) {
				$api_urls = [
					'sandbox'    => 'https://hosted.apsdev.co.za',
					'production' => 'https://hosted.lekkapay.com',
				];
				$base_url = $api_urls[ $this->environment ?? 'sandbox' ] ?? $api_urls['sandbox'];
				return $base_url . $qr_code_url;
			}
			return $qr_code_url;
		}

		return null;
	}

	/**
	 * Get HTTP status code.
	 *
	 * @return int
	 */
	public function get_status_code() {
		return $this->status_code;
	}
}