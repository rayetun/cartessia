<?php
/**
 * The guard: keeps the public demo safe to use for real.
 *
 * - Every email WordPress or WooCommerce tries to send is held, and only a
 *   count is kept (never addresses or content).
 * - Checkout is turned off: the page explains that, and the Store API and
 *   classic checkout refuse to place an order. Carts work normally.
 * - Comments, reviews and registration stay closed (set in store.php).
 *
 * Visitors' carts and guest wishlists live in their own session and browser,
 * so there is nothing shared to reset each night.
 *
 * @package CartessiaDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hold every email and count it.
 *
 * @param null|bool $return Short-circuit value.
 * @return bool
 */
function cartessia_demo_hold_mail( $return ) {
	update_option( 'cartessia_demo_mail_held', (int) get_option( 'cartessia_demo_mail_held', 0 ) + 1, false );
	return true;
}
add_filter( 'pre_wp_mail', 'cartessia_demo_hold_mail', 99 );

/** The wording shown where checkout would be. */
function cartessia_demo_checkout_message() {
	return 'This is a demo store, so checkout is turned off. Everything up to this point works like a real store, including the delivery date and engraving in your cart.';
}

/**
 * Replace the Checkout block with a short explanation.
 *
 * @param string $content Rendered block.
 * @param array  $block   Parsed block.
 * @return string
 */
function cartessia_demo_checkout_block( $content, $block ) {
	return '<div class="cd-notice" role="note"><h2>Checkout is turned off</h2><p>' . esc_html( cartessia_demo_checkout_message() ) . '</p>'
		. '<p><a class="cd-btn cd-btn--primary" href="' . esc_url( wc_get_cart_url() ) . '">Back to your cart</a></p></div>';
}
add_filter( 'render_block_woocommerce/checkout', 'cartessia_demo_checkout_block', 10, 2 );

/**
 * Refuse to place orders through the Store API.
 *
 * @param mixed           $result  Response so far.
 * @param WP_REST_Server  $server  Server.
 * @param WP_REST_Request $request Request.
 * @return mixed
 */
function cartessia_demo_block_store_checkout( $result, $server, $request ) {
	$route = $request->get_route();
	if ( 'POST' === $request->get_method() && preg_match( '#^/wc/store(/v\d+)?/checkout#', $route ) ) {
		return new WP_Error( 'cartessia_demo_checkout_off', cartessia_demo_checkout_message(), array( 'status' => 403 ) );
	}
	return $result;
}
add_filter( 'rest_pre_dispatch', 'cartessia_demo_block_store_checkout', 10, 3 );

/** Refuse classic (shortcode) checkout too. */
function cartessia_demo_block_classic_checkout() {
	wc_add_notice( cartessia_demo_checkout_message(), 'error' );
}
add_action( 'woocommerce_checkout_process', 'cartessia_demo_block_classic_checkout' );
