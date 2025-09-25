<?php

defined( 'ABSPATH' ) || exit;

/**
 * LekkaPay Logger Class
 *
 * Handles logging for the LekkaPay gateway with masking of sensitive data.
 */
class Lekkapay_Logger {

	/**
	 * Logger instance.
	 *
	 * @var WC_Logger
	 */
	private static $logger;

	/**
	 * Log source.
	 *
	 * @var string
	 */
	const LOG_SOURCE = 'lekkapay';

	/**
	 * Sensitive fields to mask in logs.
	 *
	 * @var array
	 */
	private static $sensitive_fields = [
		'secret_key',
		'private_key',
		'password',
		'token',
		'authorization',
		'authentication',
		'card_number',
		'cvv',
		'cvc',
		'pan',
		'account_number',
		'routing_number',
		'sort_code',
	];

	/**
	 * Get logger instance.
	 *
	 * @return WC_Logger
	 */
	private static function get_logger() {
		if ( null === self::$logger ) {
			self::$logger = wc_get_logger();
		}

		return self::$logger;
	}

	/**
	 * Log debug message.
	 *
	 * @param string $message Message to log.
	 * @param array  $context Additional context.
	 * @param bool   $debug_mode Whether debug mode is enabled.
	 */
	public static function debug( $message, $context = [], $debug_mode = false ) {
		if ( ! $debug_mode ) {
			return;
		}

		self::log( 'debug', $message, $context );
	}

	/**
	 * Log info message.
	 *
	 * @param string $message Message to log.
	 * @param array  $context Additional context.
	 */
	public static function info( $message, $context = [] ) {
		self::log( 'info', $message, $context );
	}

	/**
	 * Log warning message.
	 *
	 * @param string $message Message to log.
	 * @param array  $context Additional context.
	 */
	public static function warning( $message, $context = [] ) {
		self::log( 'warning', $message, $context );
	}

	/**
	 * Log error message.
	 *
	 * @param string $message Message to log.
	 * @param array  $context Additional context.
	 */
	public static function error( $message, $context = [] ) {
		self::log( 'error', $message, $context );
	}

	/**
	 * Log message with specified level.
	 *
	 * @param string $level   Log level.
	 * @param string $message Message to log.
	 * @param array  $context Additional context.
	 */
	private static function log( $level, $message, $context = [] ) {
		$logger = self::get_logger();

		// Sanitize context
		if ( ! empty( $context ) ) {
			$context = self::sanitize_data( $context );
			$message .= ' Context: ' . wp_json_encode( $context );
		}

		$logger->log( $level, $message, [ 'source' => self::LOG_SOURCE ] );
	}

	/**
	 * Sanitize data by masking sensitive information.
	 *
	 * @param mixed $data Data to sanitize.
	 * @return mixed
	 */
	public static function sanitize_data( $data ) {
		if ( is_array( $data ) ) {
			$sanitized = [];
			foreach ( $data as $key => $value ) {
				$sanitized[ $key ] = self::is_sensitive_field( $key ) 
					? self::mask_value( $value ) 
					: self::sanitize_data( $value );
			}
			return $sanitized;
		}

		if ( is_object( $data ) ) {
			$sanitized = [];
			foreach ( get_object_vars( $data ) as $key => $value ) {
				$sanitized[ $key ] = self::is_sensitive_field( $key ) 
					? self::mask_value( $value ) 
					: self::sanitize_data( $value );
			}
			return $sanitized;
		}

		return $data;
	}

	/**
	 * Check if a field is sensitive.
	 *
	 * @param string $field_name Field name to check.
	 * @return bool
	 */
	private static function is_sensitive_field( $field_name ) {
		$field_name = strtolower( $field_name );
		
		foreach ( self::$sensitive_fields as $sensitive_field ) {
			if ( strpos( $field_name, $sensitive_field ) !== false ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Mask sensitive value.
	 *
	 * @param mixed $value Value to mask.
	 * @return string
	 */
	private static function mask_value( $value ) {
		if ( empty( $value ) ) {
			return '[EMPTY]';
		}

		$value = (string) $value;
		$length = strlen( $value );

		if ( $length <= 4 ) {
			return str_repeat( '*', $length );
		}

		// Show first 2 and last 2 characters
		return substr( $value, 0, 2 ) . str_repeat( '*', $length - 4 ) . substr( $value, -2 );
	}

	/**
	 * Log API request details.
	 *
	 * @param string $method HTTP method.
	 * @param string $url    Request URL.
	 * @param array  $headers Request headers.
	 * @param array  $body   Request body.
	 * @param bool   $debug_mode Whether debug mode is enabled.
	 */
	public static function log_api_request( $method, $url, $headers = [], $body = [], $debug_mode = false ) {
		if ( ! $debug_mode ) {
			return;
		}

		$context = [
			'method' => $method,
			'url'    => $url,
			'headers' => $headers,
			'body'   => $body,
		];

		self::debug( 'API Request', $context, $debug_mode );
	}

	/**
	 * Log API response details.
	 *
	 * @param int    $status_code Response status code.
	 * @param array  $headers     Response headers.
	 * @param mixed  $body        Response body.
	 * @param bool   $debug_mode  Whether debug mode is enabled.
	 */
	public static function log_api_response( $status_code, $headers = [], $body = null, $debug_mode = false ) {
		if ( ! $debug_mode ) {
			return;
		}

		$context = [
			'status_code' => $status_code,
			'headers'     => $headers,
			'body'        => $body,
		];

		self::debug( 'API Response', $context, $debug_mode );
	}
}