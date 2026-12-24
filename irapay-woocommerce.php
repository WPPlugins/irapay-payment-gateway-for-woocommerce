<?php
/**
 * Plugin Name:       Irapay Payment Gateway for WooCommerce
 * Plugin URI:        https://irapay.id/p/docs
 * Description:       Accept QRIS and Indonesian Virtual Account payments in WooCommerce via Irapay (PT Inkrova Creative Industries) with HMAC-SHA256 webhook verification and API re-check.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            PT Inkrova Creative Industries
 * Author URI:        https://irapay.id
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       irapay-payment-gateway-for-woocommerce
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * WC tested up to:   9.6
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IRAPAY_WC_VERSION', '1.0.0' );
define( 'IRAPAY_WC_PLUGIN_FILE', __FILE__ );
define( 'IRAPAY_WC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'IRAPAY_WC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Declare compatibility with WooCommerce HPOS (Custom Order Tables) and Cart/Checkout Blocks.
add_action( 'before_woocommerce_init', 'irapay_wc_declare_compatibility' );
function irapay_wc_declare_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', IRAPAY_WC_PLUGIN_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', IRAPAY_WC_PLUGIN_FILE, true );
	}
}

// Add quick "Settings" link on the WordPress Plugins screen.
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'irapay_wc_action_links' );
function irapay_wc_action_links( $links ) {
	$settings_url = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=irapay' );
	$plugin_links = array(
		'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'irapay-payment-gateway-for-woocommerce' ) . '</a>',
		'<a href="https://irapay.id/p/docs" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Docs', 'irapay-payment-gateway-for-woocommerce' ) . '</a>',
	);
	return array_merge( $plugin_links, $links );
}

add_action( 'plugins_loaded', 'irapay_wc_init_gateway', 11 );
function irapay_wc_init_gateway() {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
	}

	class Irapay_WC_Gateway extends WC_Payment_Gateway {

		/** @var string */
		public $base_url = 'https://app.irapay.id';

		/** @var string */
		public $project_slug = '';

		/** @var string */
		public $api_key = '';

		/** @var string */
		public $webhook_secret = '';

		/** @var bool */
		public $qris_only = false;

		public function __construct() {
			$this->id                 = 'irapay';
			$this->has_fields         = false;
			$this->method_title       = __( 'Irapay (QRIS & Virtual Account)', 'irapay-payment-gateway-for-woocommerce' );
			$this->method_description = __( 'Accept instant QRIS and Indonesian Virtual Account payments via Irapay (PT Inkrova Creative Industries).', 'irapay-payment-gateway-for-woocommerce' );
			$this->supports           = array( 'products' );

			$this->init_form_fields();
			$this->init_settings();

			$this->title          = $this->get_option( 'title', __( 'QRIS & Virtual Account (Irapay)', 'irapay-payment-gateway-for-woocommerce' ) );
			$this->description    = $this->get_option( 'description', __( 'Pay instantly using QRIS (GoPay, OVO, DANA, ShopeePay, Mobile Banking) or Indonesian Bank Virtual Account.', 'irapay-payment-gateway-for-woocommerce' ) );
			$this->base_url       = untrailingslashit( esc_url_raw( $this->get_option( 'base_url', 'https://app.irapay.id' ) ) );
			$this->project_slug   = sanitize_title( $this->get_option( 'project_slug', '' ) );
			$this->api_key        = sanitize_text_field( $this->get_option( 'api_key', '' ) );
			$this->webhook_secret = sanitize_text_field( $this->get_option( 'webhook_secret', '' ) );
			$this->qris_only      = 'yes' === $this->get_option( 'qris_only', 'no' );

			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
			add_action( 'woocommerce_api_irapay_wc_gateway', array( $this, 'handle_webhook' ) );
			// Backwards-compatible webhook endpoint slug from v1.0.0 initial release.
			add_action( 'woocommerce_api_wc_gateway_irapay', array( $this, 'handle_webhook' ) );
		}

		public function init_form_fields() {
			$webhook_url = add_query_arg( 'wc-api', 'irapay_wc_gateway', home_url( '/' ) );

			$this->form_fields = array(
				'enabled'        => array(
					'title'   => __( 'Enable/Disable', 'irapay-payment-gateway-for-woocommerce' ),
					'type'    => 'checkbox',
					'label'   => __( 'Enable Irapay Payment Gateway', 'irapay-payment-gateway-for-woocommerce' ),
					'default' => 'yes',
				),
				'title'          => array(
					'title'       => __( 'Title', 'irapay-payment-gateway-for-woocommerce' ),
					'type'        => 'text',
					'description' => __( 'Payment method title displayed to customers during checkout.', 'irapay-payment-gateway-for-woocommerce' ),
					'default'     => __( 'QRIS & Virtual Account (Irapay)', 'irapay-payment-gateway-for-woocommerce' ),
					'desc_tip'    => true,
				),
				'description'    => array(
					'title'   => __( 'Description', 'irapay-payment-gateway-for-woocommerce' ),
					'type'    => 'textarea',
					'default' => __( 'Pay automatically via QRIS or Indonesian Bank Virtual Account.', 'irapay-payment-gateway-for-woocommerce' ),
				),
				'base_url'       => array(
					'title'       => __( 'Irapay Base URL', 'irapay-payment-gateway-for-woocommerce' ),
					'type'        => 'url',
					'description' => __( 'Default: https://app.irapay.id', 'irapay-payment-gateway-for-woocommerce' ),
					'default'     => 'https://app.irapay.id',
				),
				'project_slug'   => array(
					'title'       => __( 'Project Slug', 'irapay-payment-gateway-for-woocommerce' ),
					'type'        => 'text',
					'description' => __( 'Your project slug from the Irapay Merchant Dashboard (e.g., my-store).', 'irapay-payment-gateway-for-woocommerce' ),
					'default'     => '',
				),
				'api_key'        => array(
					'title'       => __( 'Project API Key (X-Api-Key)', 'irapay-payment-gateway-for-woocommerce' ),
					'type'        => 'password',
					'description' => __( 'API Key generated in your Irapay Merchant Dashboard.', 'irapay-payment-gateway-for-woocommerce' ),
					'default'     => '',
				),
				'webhook_secret' => array(
					'title'       => __( 'Webhook Secret', 'irapay-payment-gateway-for-woocommerce' ),
					'type'        => 'password',
					'description' => sprintf(
						/* translators: %s: Webhook URL */
						__( 'Enter your project Webhook Secret. Set this Webhook URL in your Irapay Dashboard: %s', 'irapay-payment-gateway-for-woocommerce' ),
						'<code>' . esc_html( $webhook_url ) . '</code>'
					),
					'default'     => '',
				),
				'qris_only'      => array(
					'title'   => __( 'QRIS Only', 'irapay-payment-gateway-for-woocommerce' ),
					'type'    => 'checkbox',
					'label'   => __( 'Restrict hosted checkout page to QRIS payments only', 'irapay-payment-gateway-for-woocommerce' ),
					'default' => 'no',
				),
			);
		}

		public function process_payment( $order_id ) {
			$order = wc_get_order( absint( $order_id ) );
			if ( ! $order ) {
				wc_add_notice( __( 'Order not found.', 'irapay-payment-gateway-for-woocommerce' ), 'error' );
				return array( 'result' => 'fail' );
			}

			if ( empty( $this->project_slug ) || empty( $this->api_key ) ) {
				wc_add_notice( __( 'Irapay payment gateway is not configured yet. Please contact the store administrator.', 'irapay-payment-gateway-for-woocommerce' ), 'error' );
				return array( 'result' => 'fail' );
			}

			$amount   = (int) round( (float) $order->get_total() );
			$endpoint = $this->base_url . '/api/v2/create-payment-link';
			$payload  = array(
				'slug'         => $this->project_slug,
				'order_id'     => (string) $order->get_id(),
				'amount'       => $amount,
				'qris_only'    => $this->qris_only,
				'redirect_url' => esc_url_raw( $this->get_return_url( $order ) ),
			);

			$response = wp_remote_post(
				$endpoint,
				array(
					'headers' => array(
						'Content-Type' => 'application/json',
						'X-Api-Key'    => $this->api_key,
					),
					'body'    => wp_json_encode( $payload ),
					'timeout' => 20,
				)
			);

			if ( is_wp_error( $response ) ) {
				wc_add_notice(
					sprintf(
						/* translators: %s: error message */
						__( 'Unable to reach Irapay payment server: %s', 'irapay-payment-gateway-for-woocommerce' ),
						esc_html( $response->get_error_message() )
					),
					'error'
				);
				return array( 'result' => 'fail' );
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$data = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( 200 !== $code || ! is_array( $data ) || empty( $data['payment_url'] ) || empty( $data['txn_id'] ) ) {
				$msg = ( is_array( $data ) && ! empty( $data['message'] ) )
					? sanitize_text_field( $data['message'] )
					: __( 'Failed to create Irapay payment link.', 'irapay-payment-gateway-for-woocommerce' );
				wc_add_notice( 'Irapay: ' . esc_html( $msg ), 'error' );
				return array( 'result' => 'fail' );
			}

			$txn_id = sanitize_text_field( $data['txn_id'] );
			$order->update_meta_data( '_irapay_txn_id', $txn_id );
			$order->update_status(
				'on-hold',
				sprintf(
					/* translators: %s: Irapay transaction ID */
					__( 'Awaiting payment via Irapay (Txn ID: %s).', 'irapay-payment-gateway-for-woocommerce' ),
					$txn_id
				)
			);
			$order->save();

			if ( WC()->cart ) {
				WC()->cart->empty_cart();
			}

			return array(
				'result'   => 'success',
				'redirect' => esc_url_raw( $data['payment_url'] ),
			);
		}

		public function handle_webhook() {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$raw_body  = file_get_contents( 'php://input' );
			$x_secret  = isset( $_SERVER['HTTP_X_SECRET'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_SECRET'] ) ) : '';
			$timestamp = isset( $_SERVER['HTTP_X_IRAPAY_TIMESTAMP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_IRAPAY_TIMESTAMP'] ) ) : '';
			$signature = isset( $_SERVER['HTTP_X_IRAPAY_SIGNATURE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_IRAPAY_SIGNATURE'] ) ) : '';

			// 1. Validate HMAC-SHA256 signature with 5-minute replay window (or fallback shared secret header).
			$valid_auth = false;
			if ( ! empty( $signature ) && ! empty( $timestamp ) && ! empty( $this->webhook_secret ) ) {
				if ( ctype_digit( $timestamp ) && abs( time() - (int) $timestamp ) <= 300 ) {
					$expected   = 'sha256=' . hash_hmac( 'sha256', $timestamp . '.' . $raw_body, $this->webhook_secret );
					$valid_auth = hash_equals( $expected, $signature );
				}
			} elseif ( ! empty( $x_secret ) && ! empty( $this->webhook_secret ) ) {
				$valid_auth = hash_equals( $this->webhook_secret, $x_secret );
			}

			if ( ! $valid_auth ) {
				wp_send_json_error( array( 'message' => 'Unauthorized webhook signature' ), 401 );
			}

			$payload = json_decode( $raw_body, true );
			if ( ! is_array( $payload ) || empty( $payload['txn_id'] ) || empty( $payload['order_id'] ) ) {
				wp_send_json_error( array( 'message' => 'Invalid payload' ), 400 );
			}

			$order = wc_get_order( absint( $payload['order_id'] ) );
			if ( ! $order ) {
				wp_send_json_error( array( 'message' => 'Order not found' ), 404 );
			}

			if ( $order->is_paid() ) {
				wp_send_json_success( array( 'message' => 'Already paid' ), 200 );
			}

			// 2. Server-to-server status verification against Irapay API v2.
			$txn_id     = sanitize_text_field( $payload['txn_id'] );
			$status_url = sprintf(
				'%s/api/v2/transaction-status/%s/%s',
				$this->base_url,
				rawurlencode( $this->project_slug ),
				rawurlencode( $txn_id )
			);

			$check_resp = wp_remote_get( $status_url, array(
				'timeout' => 15,
				'headers' => array( 'X-Api-Key' => $this->api_key ),
			) );
			if ( is_wp_error( $check_resp ) || 200 !== (int) wp_remote_retrieve_response_code( $check_resp ) ) {
				wp_send_json_error( array( 'message' => 'Failed to verify transaction status with Irapay API' ), 502 );
			}

			$verified     = json_decode( wp_remote_retrieve_body( $check_resp ), true );
			$order_amount = (int) round( (float) $order->get_total() );

			// 3. Strictly verify status, order_id, and amount against WooCommerce order.
			if (
				is_array( $verified ) &&
				isset( $verified['status'], $verified['order_id'], $verified['amount'], $verified['txn_id'] ) &&
				'completed' === $verified['status'] &&
				(string) $order->get_id() === (string) $verified['order_id'] &&
				$order_amount === (int) $verified['amount']
			) {
				$verified_txn = sanitize_text_field( $verified['txn_id'] );
				$is_sandbox   = ! empty( $verified['is_sandbox'] ) ? __( 'Yes', 'irapay-payment-gateway-for-woocommerce' ) : __( 'No', 'irapay-payment-gateway-for-woocommerce' );

				$order->payment_complete( $verified_txn );
				$order->add_order_note(
					sprintf(
						/* translators: 1: Transaction ID, 2: Sandbox mode Yes/No */
						__( 'Irapay payment verified as completed (Txn ID: %1$s, Sandbox: %2$s).', 'irapay-payment-gateway-for-woocommerce' ),
						$verified_txn,
						$is_sandbox
					)
				);
				wp_send_json_success( array( 'message' => 'OK' ), 200 );
			}

			wp_send_json_error( array( 'message' => 'Verification mismatch' ), 400 );
		}
	}

	add_filter( 'woocommerce_payment_gateways', 'irapay_wc_register_gateway' );
}

function irapay_wc_register_gateway( $methods ) {
	$methods[] = 'Irapay_WC_Gateway';
	return $methods;
}

// Register WooCommerce Checkout Blocks support when available.
add_action( 'woocommerce_blocks_loaded', 'irapay_wc_register_blocks_support' );
function irapay_wc_register_blocks_support() {
	if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
		return;
	}
	require_once IRAPAY_WC_PLUGIN_DIR . 'includes/class-irapay-wc-blocks.php';
	add_action(
		'woocommerce_blocks_payment_method_type_registration',
		function ( \Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $registry ) {
			$registry->register( new Irapay_WC_Blocks_Support() );
		}
	);
}
