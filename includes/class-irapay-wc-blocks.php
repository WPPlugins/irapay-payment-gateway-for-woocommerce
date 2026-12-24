<?php
/**
 * WooCommerce Checkout Blocks integration for Irapay Payment Gateway.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class Irapay_WC_Blocks_Support extends AbstractPaymentMethodType {

	/** @var string */
	protected $name = 'irapay';

	public function initialize() {
		$this->settings = get_option( 'woocommerce_irapay_settings', array() );
	}

	public function is_active() {
		return ! empty( $this->settings['enabled'] ) && 'yes' === $this->settings['enabled'];
	}

	public function get_payment_method_script_handles() {
		$script_url = IRAPAY_WC_PLUGIN_URL . 'assets/js/irapay-blocks.js';
		wp_register_script(
			'irapay-wc-blocks',
			$script_url,
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
			IRAPAY_WC_VERSION,
			true
		);
		return array( 'irapay-wc-blocks' );
	}

	public function get_payment_method_data() {
		return array(
			'title'       => ! empty( $this->settings['title'] )
				? sanitize_text_field( $this->settings['title'] )
				: __( 'QRIS & Virtual Account (Irapay)', 'irapay-payment-gateway-for-woocommerce' ),
			'description' => ! empty( $this->settings['description'] )
				? sanitize_textarea_field( $this->settings['description'] )
				: __( 'Pay instantly using QRIS or Indonesian Bank Virtual Account.', 'irapay-payment-gateway-for-woocommerce' ),
			'supports'    => array( 'products' ),
		);
	}
}
