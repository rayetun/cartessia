<?php
/**
 * The build: one entry point for the Live Preview blueprint and the Tools
 * screen on the public site.
 *
 * @package CartessiaDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build the demo.
 *
 * @param bool $everything True: settings, products, pages, chrome, articles.
 *                         False: pages, chrome and articles only (products,
 *                         settings and anything visitors touched stay as is).
 * @return array<string,mixed> What was done, for the Tools screen.
 */
function cartessia_demo_build( $everything = true ) {
	if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'Cartessia' ) ) {
		return array( 'error' => 'WooCommerce and Cartessia must both be active.' );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions
	}

	// runPHP in Playground has no user; content with markup needs one.
	if ( ! current_user_can( 'unfiltered_html' ) ) {
		$admins = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		if ( $admins ) {
			wp_set_current_user( (int) $admins[0] );
		}
	}

	if ( $everything ) {
		cartessia_demo_store_settings();
		$ids = cartessia_demo_products();
	} else {
		$ids = cartessia_demo_product_ids();
	}

	$page_id = cartessia_demo_landing_page( $ids );
	cartessia_demo_chrome();
	$articles = cartessia_demo_is_public() ? cartessia_demo_articles() : 0;

	// The default content a fresh install ships with has no place here.
	foreach ( array( 'sample-page' ) as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			wp_delete_post( $page->ID, true );
		}
	}
	$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $hello ) {
		wp_delete_post( $hello->ID, true );
	}

	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/%postname%/' );
	flush_rewrite_rules();
	wp_cache_flush();

	update_option( 'cartessia_demo_built', time(), false );

	return array(
		'page'     => $page_id,
		'products' => $ids,
		'articles' => $articles,
	);
}
