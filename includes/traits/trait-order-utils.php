<?php

defined( 'ABSPATH' ) || exit;

/**
 * Order Utils Trait
 *
 * Provides utility methods for order handling.
 */
trait Lekkapay_Order_Utils {

	/**
	 * Convert amount to minor units (cents).
	 *
	 * @param WC_Order $order Order object.
	 * @return int
	 */
	protected function amount_in_minor( $order ) {
		$currency = $order->get_currency();
		$amount = (float) $order->get_total();

		// Convert to minor units based on currency
		$minor_units = $this->get_currency_minor_units( $currency );
		
		return (int) round( $amount * pow( 10, $minor_units ) );
	}

	/**
	 * Get minor units for currency.
	 *
	 * @param string $currency Currency code.
	 * @return int
	 */
	protected function get_currency_minor_units( $currency ) {
		// Most currencies use 2 decimal places
		$minor_units = 2;

		// Zero decimal currencies
		$zero_decimal = [ 'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' ];
		if ( in_array( $currency, $zero_decimal, true ) ) {
			$minor_units = 0;
		}

		// Three decimal currencies
		$three_decimal = [ 'BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND' ];
		if ( in_array( $currency, $three_decimal, true ) ) {
			$minor_units = 3;
		}

		return $minor_units;
	}

	/**
	 * Get customer data from order.
	 *
	 * @param WC_Order $order Order object.
	 * @return array
	 */
	protected function get_customer_data( $order ) {
		$customer_data = [
			'name'  => $order->get_formatted_billing_full_name(),
			'email' => $order->get_billing_email(),
		];

		// Add phone if available
		$phone = $order->get_billing_phone();
		if ( ! empty( $phone ) ) {
			$customer_data['phone'] = $phone;
		}

		return $customer_data;
	}

	/**
	 * Get billing address data from order.
	 *
	 * @param WC_Order $order Order object.
	 * @return array
	 */
	protected function get_billing_address( $order ) {
		return [
			'address_line_1' => $order->get_billing_address_1(),
			'address_line_2' => $order->get_billing_address_2(),
			'city'           => $order->get_billing_city(),
			'state'          => $order->get_billing_state(),
			'postal_code'    => $order->get_billing_postcode(),
			'country'        => $order->get_billing_country(),
		];
	}

	/**
	 * Get order line items.
	 *
	 * @param WC_Order $order Order object.
	 * @return array
	 */
	protected function get_order_line_items( $order ) {
		$line_items = [];

		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}

			$line_items[] = [
				'name'        => $item->get_name(),
				'description' => $product->get_short_description(),
				'quantity'    => $item->get_quantity(),
				'unit_price'  => (float) $order->get_item_subtotal( $item, false, false ),
				'total_price' => (float) $order->get_line_subtotal( $item, false, false ),
				'sku'         => $product->get_sku(),
			];
		}

		// Add shipping as line item if present
		$shipping_total = $order->get_shipping_total();
		if ( $shipping_total > 0 ) {
			$line_items[] = [
				'name'        => __( 'Shipping', 'woocommerce-lekkapay' ),
				'description' => $order->get_shipping_method(),
				'quantity'    => 1,
				'unit_price'  => (float) $shipping_total,
				'total_price' => (float) $shipping_total,
				'sku'         => 'SHIPPING',
			];
		}

		// Add tax as line item if present
		$tax_total = $order->get_total_tax();
		if ( $tax_total > 0 ) {
			$line_items[] = [
				'name'        => __( 'Tax', 'woocommerce-lekkapay' ),
				'description' => __( 'Tax', 'woocommerce-lekkapay' ),
				'quantity'    => 1,
				'unit_price'  => (float) $tax_total,
				'total_price' => (float) $tax_total,
				'sku'         => 'TAX',
			];
		}

		return $line_items;
	}

	/**
	 * Check if order contains subscription products.
	 *
	 * @param WC_Order $order Order object.
	 * @return bool
	 */
	protected function order_contains_subscription( $order ) {
		if ( ! class_exists( 'WC_Subscriptions_Order' ) ) {
			return false;
		}

		return WC_Subscriptions_Order::order_contains_subscription( $order );
	}

	/**
	 * Get customer IP address.
	 *
	 * @return string
	 */
	protected function get_customer_ip() {
		return WC_Geolocation::get_ip_address();
	}

	/**
	 * Generate unique reference for order.
	 *
	 * @param WC_Order $order Order object.
	 * @param string   $suffix Optional suffix.
	 * @return string
	 */
	protected function generate_order_reference( $order, $suffix = '' ) {
		$prefix    = $this->get_order_reference_prefix();
		$reference = $prefix . '-' . $order->get_id();

		if ( ! empty( $suffix ) ) {
			$reference .= '-' . $suffix;
		}

		return $reference;
	}

	/**
	 * Get the order reference prefix based on shop name.
	 *
	 * @return string
	 */
	protected function get_order_reference_prefix() {
		$site_name = get_bloginfo( 'name' );

		if ( empty( $site_name ) ) {
			return 'WC';
		}

		// Take the first word and sanitize it
		$words = preg_split( '/\s+/', $site_name );
		$prefix = $words[0] ?? 'WC';

		// Remove non-alphanumeric characters and limit length
		$prefix = preg_replace( '/[^a-zA-Z0-9]/', '', $prefix );
		$prefix = substr( $prefix, 0, 15 );

		return ! empty( $prefix ) ? $prefix : 'WC';
	}

	/**
	 * Validate order for payment.
	 *
	 * @param WC_Order $order Order object.
	 * @return bool|WP_Error
	 */
	protected function validate_order_for_payment( $order ) {
		if ( ! $order ) {
			return new WP_Error( 'invalid_order', __( 'Order not found', 'woocommerce-lekkapay' ) );
		}

		if ( $order->get_total() <= 0 ) {
			return new WP_Error( 'zero_amount', __( 'Order total must be greater than zero', 'woocommerce-lekkapay' ) );
		}

		$email = $order->get_billing_email();
		if ( empty( $email ) || ! is_email( $email ) ) {
			return new WP_Error( 'invalid_email', __( 'Valid email address is required', 'woocommerce-lekkapay' ) );
		}

		return true;
	}

	/**
	 * Update order status with note.
	 *
	 * @param WC_Order $order  Order object.
	 * @param string   $status New status.
	 * @param string   $note   Status note.
	 */
	protected function update_order_status( $order, $status, $note = '' ) {
		if ( $order->get_status() === $status ) {
			if ( ! empty( $note ) ) {
				$order->add_order_note( $note );
			}
			return;
		}

		$order->update_status( $status, $note );
	}

	/**
	 * Add payment method details to order.
	 *
	 * @param WC_Order $order   Order object.
	 * @param string   $method  Payment method.
	 * @param array    $details Payment method details.
	 */
	protected function add_payment_method_details( $order, $method, $details = [] ) {
		$order->update_meta_data( '_lekkapay_payment_method', $method );
		
		if ( ! empty( $details ) ) {
			$order->update_meta_data( '_lekkapay_payment_details', $details );
		}

		$order->save();
	}
}