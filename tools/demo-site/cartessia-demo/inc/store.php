<?php
/**
 * The demo store: settings, attributes with swatch colours, three products.
 *
 * Idempotent: products are found again by SKU and attributes by slug, so
 * "Build everything" can run any number of times. WooCommerce CRUD only.
 *
 * @package CartessiaDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Store options for a quiet demo: no onboarding, no tracking, no accounts.
 *
 * @return void
 */
function cartessia_demo_store_settings() {
	$options = array(
		'woocommerce_coming_soon'                   => 'no',
		'woocommerce_store_pages_only'              => 'no',
		'woocommerce_onboarding_profile'            => array( 'skipped' => true ),
		'woocommerce_task_list_hidden'              => 'yes',
		'woocommerce_task_list_complete'            => 'yes',
		'woocommerce_show_marketplace_suggestions'  => 'no',
		'woocommerce_allow_tracking'                => 'no',
		'woocommerce_feature_order_attribution_enabled' => 'no',
		'woocommerce_currency'                      => 'USD',
		'woocommerce_default_country'               => 'US:CA',
		'woocommerce_enable_reviews'                => 'no',
		'woocommerce_enable_myaccount_registration' => 'no',
		'woocommerce_enable_checkout_login_reminder' => 'no',
		'default_comment_status'                    => 'closed',
		'default_ping_status'                       => 'closed',
		'users_can_register'                        => 0,
	);
	foreach ( $options as $name => $value ) {
		update_option( $name, $value );
	}
	// The public site keeps a name its owner chose; a fresh install's default
	// name is replaced on both targets.
	if ( ! cartessia_demo_is_public() || in_array( get_option( 'blogname' ), array( '', 'My Blog', 'My WordPress Website', 'My WordPress Site' ), true ) ) {
		update_option( 'blogname', cartessia_demo_is_public() ? 'Cartessia' : 'Cartessia demo store' );
		update_option( 'blogdescription', 'Accessible product blocks for WooCommerce' );
	}
}

/**
 * Create (or find) the Color and Size attributes and their terms.
 *
 * @return array<string,array{id:int,taxonomy:string,terms:array<string,int>}>
 */
function cartessia_demo_attributes() {
	$definitions = array(
		'color' => array(
			'label' => 'Color',
			'terms' => array(
				'Black' => '#1F2933',
				'Sky'   => '#38BDF8',
				'Sand'  => '#D9C4A1',
			),
		),
		'size'  => array(
			'label' => 'Size',
			'terms' => array(
				'S' => '',
				'M' => '',
				'L' => '',
			),
		),
	);

	$out = array();
	foreach ( $definitions as $slug => $def ) {
		$attribute_id = wc_attribute_taxonomy_id_by_name( $slug );
		if ( ! $attribute_id ) {
			$attribute_id = wc_create_attribute(
				array(
					'name'         => $def['label'],
					'slug'         => $slug,
					'type'         => 'select',
					'order_by'     => 'menu_order',
					'has_archives' => false,
				)
			);
		}
		$taxonomy = wc_attribute_taxonomy_name( $slug );

		// Older WooCommerce registers the taxonomy only on the next request.
		if ( ! taxonomy_exists( $taxonomy ) ) {
			register_taxonomy(
				$taxonomy,
				array( 'product' ),
				array(
					'hierarchical' => false,
					'label'        => $def['label'],
					'rewrite'      => false,
				)
			);
		}

		$out[ $slug ] = array(
			'id'       => is_wp_error( $attribute_id ) ? 0 : (int) $attribute_id,
			'taxonomy' => $taxonomy,
			'terms'    => array(),
		);

		$order = 0;
		foreach ( $def['terms'] as $name => $hex ) {
			$term = term_exists( $name, $taxonomy );
			if ( ! $term ) {
				$term = wp_insert_term( $name, $taxonomy );
			}
			if ( is_wp_error( $term ) ) {
				continue;
			}
			$term_id = (int) ( is_array( $term ) ? $term['term_id'] : $term );
			if ( '' !== $hex ) {
				update_term_meta( $term_id, 'cartessia_swatch_color', $hex );
			}
			update_term_meta( $term_id, 'order', $order++ );
			$out[ $slug ]['terms'][ $name ] = $term_id;
		}
	}
	delete_transient( 'wc_attribute_taxonomies' );
	return $out;
}

/**
 * Import one of the demo images from the plugin's assets folder, once.
 *
 * @param string $file    File in assets/img.
 * @param string $alt     Alt text.
 * @param int    $post_id Parent post.
 * @return int Attachment ID, or 0.
 */
function cartessia_demo_image( $file, $alt, $post_id = 0 ) {
	$source = CARTESSIA_DEMO_DIR . 'assets/img/' . $file;
	if ( ! file_exists( $source ) ) {
		return 0;
	}
	$key      = 'cartessia-demo-' . md5_file( $source );
	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => '_cartessia_demo_key', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'         => 'ids',
			'posts_per_page' => 1,
		)
	);
	if ( $existing ) {
		update_post_meta( $existing[0], '_wp_attachment_image_alt', $alt );
		return (int) $existing[0];
	}

	$uploads = wp_upload_dir();
	$dir     = trailingslashit( $uploads['basedir'] ) . 'cartessia-demo';
	wp_mkdir_p( $dir );
	$target = $dir . '/' . $file;
	copy( $source, $target );

	require_once ABSPATH . 'wp-admin/includes/image.php';
	$type          = wp_check_filetype( $file );
	$attachment_id = wp_insert_attachment(
		array(
			'post_mime_type' => $type['type'] ? $type['type'] : 'image/png',
			'post_title'     => preg_replace( '/\.[^.]+$/', '', $file ),
			'post_status'    => 'inherit',
		),
		$target,
		$post_id
	);
	if ( ! $attachment_id || is_wp_error( $attachment_id ) ) {
		return 0;
	}
	wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $target ) );
	update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );
	update_post_meta( $attachment_id, '_cartessia_demo_key', $key );
	return (int) $attachment_id;
}

/**
 * Find a product by SKU, or start a new one of the given class.
 *
 * @param string $sku   SKU.
 * @param string $class Product class for a new product.
 * @return WC_Product
 */
function cartessia_demo_product( $sku, $class ) {
	$id = wc_get_product_id_by_sku( $sku );
	if ( $id ) {
		$product = wc_get_product( $id );
		if ( $product instanceof $class ) {
			return $product;
		}
	}
	$product = new $class();
	$product->set_sku( $sku );
	return $product;
}

/**
 * Create the three demo products and return their IDs and images.
 *
 * @return array{tee:int,mug:int,bouquet:int,images:array<string,int>}
 */
function cartessia_demo_products() {
	$tax = cartessia_demo_attributes();

	$images = array(
		'black'   => cartessia_demo_image( 'tee-black.png', 'Aurora Knit Tee in Black' ),
		'sky'     => cartessia_demo_image( 'tee-sky.png', 'Aurora Knit Tee in Sky' ),
		'sand'    => cartessia_demo_image( 'tee-sand.png', 'Aurora Knit Tee in Sand' ),
		'mug'     => cartessia_demo_image( 'mug.png', 'Stoneware mug with an engraved message' ),
		'bouquet' => cartessia_demo_image( 'bouquet.png', 'Hand-tied bouquet of pink, yellow, violet and white flowers in kraft paper' ),
	);

	// Variable product: colour and size swatches, Quick View, Wishlist.
	$tee = cartessia_demo_product( 'CD-TEE', 'WC_Product_Variable' );
	$tee->set_name( 'Aurora Knit Tee' );
	$tee->set_slug( 'aurora-knit-tee' );
	$tee->set_status( 'publish' );
	$tee->set_short_description( 'Heavyweight organic cotton with a relaxed fit. Choose a colour and size using only your keyboard.' );
	$tee->set_description( 'A soft, heavyweight tee in organic cotton. Every swatch on this page is a real radio button: Tab to the group, use the arrow keys to choose, and your screen reader announces the selection.' );
	$attributes = array();
	foreach ( array( 'color', 'size' ) as $position => $slug ) {
		$attribute = new WC_Product_Attribute();
		$attribute->set_id( $tax[ $slug ]['id'] );
		$attribute->set_name( $tax[ $slug ]['taxonomy'] );
		$attribute->set_options( array_values( $tax[ $slug ]['terms'] ) );
		$attribute->set_position( $position );
		$attribute->set_visible( true );
		$attribute->set_variation( true );
		$attributes[] = $attribute;
	}
	$tee->set_attributes( $attributes );
	if ( $images['sky'] ) {
		$tee->set_image_id( $images['sky'] );
		$tee->set_gallery_image_ids( array_values( array_filter( array( $images['black'], $images['sand'] ) ) ) );
	}
	$tee_id = $tee->save();

	// One variation per colour and size; reuse existing ones on a rebuild.
	$existing = array();
	foreach ( $tee->get_children() as $child_id ) {
		$child = wc_get_product( $child_id );
		if ( $child ) {
			$existing[ implode( '|', $child->get_attributes() ) ] = $child;
		}
	}
	foreach ( $tax['color']['terms'] as $color_name => $color_id ) {
		foreach ( $tax['size']['terms'] as $size_name => $size_id ) {
			$attrs = array(
				'pa_color' => get_term( $color_id )->slug,
				'pa_size'  => get_term( $size_id )->slug,
			);
			$key       = implode( '|', $attrs );
			$variation = isset( $existing[ $key ] ) ? $existing[ $key ] : new WC_Product_Variation();
			$variation->set_parent_id( $tee_id );
			$variation->set_attributes( $attrs );
			$variation->set_regular_price( '64' );
			$variation->set_sale_price( '49' );
			$variation->set_stock_status( 'instock' );
			$image = $images[ strtolower( $color_name ) ];
			if ( $image ) {
				$variation->set_image_id( $image );
			}
			$variation->save();
		}
	}
	WC_Product_Variable::sync( $tee_id );

	// Simple product for the Live Product Customizer.
	$mug = cartessia_demo_product( 'CD-MUG', 'WC_Product_Simple' );
	$mug->set_name( 'Engraved Stoneware Mug' );
	$mug->set_slug( 'engraved-stoneware-mug' );
	$mug->set_status( 'publish' );
	$mug->set_regular_price( '20' );
	$mug->set_short_description( 'Hand-glazed stoneware, engraved with your own words.' );
	if ( $images['mug'] ) {
		$mug->set_image_id( $images['mug'] );
	}
	$mug_id = $mug->save();

	// Simple product for the Delivery Date Picker.
	$bouquet = cartessia_demo_product( 'CD-BOUQUET', 'WC_Product_Simple' );
	$bouquet->set_name( 'Wildflower Bouquet' );
	$bouquet->set_slug( 'wildflower-bouquet' );
	$bouquet->set_status( 'publish' );
	$bouquet->set_regular_price( '38' );
	$bouquet->set_short_description( 'Seasonal stems, hand-tied and delivered on the day you choose.' );
	if ( $images['bouquet'] ) {
		$bouquet->set_image_id( $images['bouquet'] );
	}
	$bouquet_id = $bouquet->save();

	$ids = array(
		'tee'     => (int) $tee_id,
		'mug'     => (int) $mug_id,
		'bouquet' => (int) $bouquet_id,
		'images'  => $images,
	);
	update_option( 'cartessia_demo_products', $ids, false );
	return $ids;
}

/**
 * The product IDs from the last build (or a fresh build if there is none).
 *
 * @return array{tee:int,mug:int,bouquet:int,images:array<string,int>}
 */
function cartessia_demo_product_ids() {
	$ids = get_option( 'cartessia_demo_products' );
	if ( is_array( $ids ) && ! empty( $ids['tee'] ) && wc_get_product( $ids['tee'] ) ) {
		return $ids;
	}
	return cartessia_demo_products();
}
