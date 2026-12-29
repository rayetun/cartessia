<?php
/**
 * Front end: fonts, the site stylesheet, demo.js and a little head markup.
 *
 * @package CartessiaDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue the site's own styles and script.
 *
 * @return void
 */
function cartessia_demo_assets() {
	$ver = static function ( $file ) {
		return CARTESSIA_DEMO_VERSION . '.' . (int) filemtime( CARTESSIA_DEMO_DIR . $file );
	};
	wp_enqueue_style( 'cartessia-demo-site', CARTESSIA_DEMO_URL . 'assets/site.css', array(), $ver( 'assets/site.css' ) );
	wp_add_inline_style(
		'cartessia-demo-site',
		'@font-face{font-family:"Atkinson Hyperlegible Next";font-style:normal;font-display:swap;font-weight:200 800;src:url("' . esc_url( CARTESSIA_DEMO_URL . 'assets/fonts/atkinson-next.woff2' ) . '") format("woff2");}'
		. '@font-face{font-family:"Atkinson Hyperlegible Mono";font-style:normal;font-display:swap;font-weight:200 800;src:url("' . esc_url( CARTESSIA_DEMO_URL . 'assets/fonts/atkinson-mono.woff2' ) . '") format("woff2");}'
	);
	wp_enqueue_script( 'cartessia-demo-site', CARTESSIA_DEMO_URL . 'assets/demo.js', array(), $ver( 'assets/demo.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
}
add_action( 'wp_enqueue_scripts', 'cartessia_demo_assets', 20 );

/**
 * Mark pages so the stylesheet can tell the landing page from the rest.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function cartessia_demo_body_class( $classes ) {
	$classes[] = 'cd-site';
	if ( is_front_page() ) {
		$classes[] = 'cd-is-landing';
	}
	return $classes;
}
add_filter( 'body_class', 'cartessia_demo_body_class' );

/**
 * Preload the text face, set the browser colour, and describe the page.
 *
 * @return void
 */
function cartessia_demo_head() {
	echo '<link rel="preload" href="' . esc_url( CARTESSIA_DEMO_URL . 'assets/fonts/atkinson-next.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	echo '<meta name="theme-color" content="#f2f6f5">' . "\n";
	if ( ! cartessia_demo_is_public() ) {
		return;
	}
	if ( is_front_page() ) {
		$title = 'Cartessia: accessible product blocks for WooCommerce';
		$desc  = 'Free WooCommerce blocks your customers can use with a keyboard or screen reader: variation swatches, quick view, a product customizer, a delivery date picker and a wishlist.';
		$image = CARTESSIA_DEMO_URL . 'assets/img/og.png';
		$type  = 'website';
	} elseif ( is_singular( 'post' ) ) {
		$title = get_the_title();
		$desc  = get_the_excerpt();
		$image = get_the_post_thumbnail_url( null, 'large' );
		$type  = 'article';
	} else {
		return;
	}
	echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( is_front_page() ? home_url( '/' ) : get_permalink() ) . '">' . "\n";
	if ( $image ) {
		echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";

	if ( is_singular( 'post' ) ) {
		$data = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'BlogPosting',
			'headline'      => get_the_title(),
			'description'   => $desc,
			'datePublished' => get_the_date( 'c' ),
			'dateModified'  => get_the_modified_date( 'c' ),
			'author'        => array(
				'@type' => 'Organization',
				'name'  => 'Rayetun',
				'url'   => 'https://rayetun.com/',
			),
			'mainEntityOfPage' => get_permalink(),
		);
		if ( $image ) {
			$data['image'] = $image;
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}
}
add_action( 'wp_head', 'cartessia_demo_head', 1 );

/** No emoji script or order-attribution tracking on the demo. */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
add_filter( 'woocommerce_order_attribution_tracking_enabled', '__return_false' );
