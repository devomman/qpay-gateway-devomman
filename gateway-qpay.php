<?php
/**
 * Plugin Name: Qpay Gateway by Devomman
 * Plugin URI: https://qpayi.com/products/qpay-payment-gateway/
 * Description: Receive payments using the Qatar Qpay payments provider.
 * Author: Devomman
 * Author URI: https://github.com/omman/
 * Version: 1.2.9
 * Requires at least: 4.7
 * Requires PHP: 7.0
 * Requires Plugins: woocommerce
 * WC requires at least: 3.0
 * WC tested up to: 9.4
 *
 * Copyright (c) 2015 WooThemes
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

add_action( 'before_woocommerce_init', 'woocommerce_qpay_declare_feature_compatibility' );
add_action( 'plugins_loaded', 'woocommerce_qpay_init', 0 );
add_action( 'init', 'woocommerce_qpay_load_textdomain', 0 );

/**
 * Load translations after WordPress has set the locale.
 *
 * WordPress 6.7 warns when load_plugin_textdomain() runs before init.
 *
 * @return void
 */
function woocommerce_qpay_load_textdomain() {
	load_plugin_textdomain( 'woocommerce-gateway-qpay', false, trailingslashit( dirname( plugin_basename( __FILE__ ) ) ) );
}

/**
 * Tell WooCommerce which features this gateway supports.
 *
 * Orders are read through WC_Order, which works with High-Performance Order
 * Storage. Checkout blocks are not supported: payment is posted from the
 * classic receipt page.
 *
 * @return void
 */
function woocommerce_qpay_declare_feature_compatibility() {
	if ( ! class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		return;
	}

	\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, false );
}

/**
 * Initialize the gateway.
 *
 * @since 1.0.0
 * @return void
 */
function woocommerce_qpay_init() {

	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
	}

	require_once plugin_dir_path( __FILE__ ) . 'classes/class-wc-gateway-qpay.php';

	add_filter( 'woocommerce_payment_gateways', 'woocommerce_qpay_add_gateway' );

} // End woocommerce_qpay_init()

/**
 * Add the gateway to WooCommerce
 *
 * @since 1.0.0
 * @param array $methods Payment gateway class names.
 * @return array
 */
function woocommerce_qpay_add_gateway( $methods ) {
	$methods[] = 'WC_Gateway_Qpay';
	return $methods;
} // End woocommerce_qpay_add_gateway()
