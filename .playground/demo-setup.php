<?php
/**
 * Cartessia demo store setup for WordPress Playground.
 *
 * Runs once inside the Live Preview / demo blueprint (see build-blueprint.mjs):
 * creates the Color + Size attributes with swatch colours, three demo products,
 * and a "Cartessia demo" page showing every block. Uses WooCommerce CRUD only.
 *
 * Not part of the plugin: this folder is excluded from SVN by .distignore.
 */

require_once '/wordpress/wp-load.php';

// Store settings: skip onboarding, open the store, pretty permalinks.
update_option( 'blogname', 'Cartessia demo store' );
update_option( 'blogdescription', 'Accessible product blocks for WooCommerce' );
update_option( 'permalink_structure', '/%postname%/' );
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_store_pages_only', 'no' );
update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true ) );
update_option( 'woocommerce_task_list_hidden', 'yes' );
update_option( 'woocommerce_task_list_complete', 'yes' );
update_option( 'woocommerce_show_marketplace_suggestions', 'no' );
update_option( 'woocommerce_allow_tracking', 'no' );
update_option( 'woocommerce_currency', 'USD' );
update_option( 'woocommerce_default_country', 'US:CA' );

// Product attributes and their terms. A hex value becomes the swatch colour.
$cartessia_attributes = array(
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

$cartessia_tax = array();
foreach ( $cartessia_attributes as $slug => $def ) {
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

	// The taxonomy is only registered on the next request; register it now so terms can be added.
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

	$cartessia_tax[ $slug ] = array(
		'id'       => (int) $attribute_id,
		'taxonomy' => $taxonomy,
		'terms'    => array(),
	);

	foreach ( $def['terms'] as $name => $hex ) {
		$term = term_exists( $name, $taxonomy );
		if ( ! $term ) {
			$term = wp_insert_term( $name, $taxonomy );
		}
		$term_id = (int) ( is_array( $term ) ? $term['term_id'] : $term );
		if ( '' !== $hex ) {
			update_term_meta( $term_id, 'cartessia_swatch_color', $hex );
		}
		$cartessia_tax[ $slug ]['terms'][ $name ] = $term_id;
	}
}
delete_transient( 'wc_attribute_taxonomies' );

/**
 * Attach an image from the demo media folder to a post.
 *
 * @param string $file    Filename inside the media folder written by the blueprint.
 * @param int    $post_id Parent post.
 * @return int Attachment ID, or 0.
 */
function cartessia_demo_image( $file, $post_id ) {
	$path = '/wordpress/wp-content/uploads/cartessia-demo/' . $file;
	if ( ! file_exists( $path ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$attachment_id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/png',
			'post_title'     => preg_replace( '/\.[^.]+$/', '', $file ),
			'post_status'    => 'inherit',
		),
		$path,
		$post_id
	);
	if ( $attachment_id && ! is_wp_error( $attachment_id ) ) {
		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $path ) );
		return (int) $attachment_id;
	}
	return 0;
}

// Variable product: colour + size swatches, Quick View, Wishlist.
$tee = new WC_Product_Variable();
$tee->set_name( 'Aurora Knit Tee' );
$tee->set_status( 'publish' );
$tee->set_short_description( 'Heavyweight organic cotton with a relaxed fit. Choose a colour and size using only your keyboard.' );
$tee->set_description( 'A soft, heavyweight tee in organic cotton. Every swatch on this page is a real radio button: Tab to the group, use the arrow keys to choose, and your screen reader announces the selection.' );
$tee_attributes = array();
foreach ( array( 'color', 'size' ) as $position => $slug ) {
	$attribute = new WC_Product_Attribute();
	$attribute->set_id( $cartessia_tax[ $slug ]['id'] );
	$attribute->set_name( $cartessia_tax[ $slug ]['taxonomy'] );
	$attribute->set_options( array_values( $cartessia_tax[ $slug ]['terms'] ) );
	$attribute->set_position( $position );
	$attribute->set_visible( true );
	$attribute->set_variation( true );
	$tee_attributes[] = $attribute;
}
$tee->set_attributes( $tee_attributes );
$tee_id = $tee->save();

$tee_images = array();
foreach ( $cartessia_tax['color']['terms'] as $color_name => $color_id ) {
	$tee_images[ $color_name ] = cartessia_demo_image( 'tee-' . strtolower( $color_name ) . '.png', $tee_id );
	foreach ( $cartessia_tax['size']['terms'] as $size_name => $size_id ) {
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $tee_id );
		$variation->set_attributes(
			array(
				'pa_color' => get_term( $color_id )->slug,
				'pa_size'  => get_term( $size_id )->slug,
			)
		);
		$variation->set_regular_price( '64' );
		$variation->set_sale_price( '49' );
		$variation->set_stock_status( 'instock' );
		if ( $tee_images[ $color_name ] ) {
			$variation->set_image_id( $tee_images[ $color_name ] );
		}
		$variation->save();
	}
}
$tee = wc_get_product( $tee_id );
if ( ! empty( $tee_images['Sky'] ) ) {
	$tee->set_image_id( $tee_images['Sky'] );
	$tee->set_gallery_image_ids( array_values( array_filter( array( $tee_images['Black'], $tee_images['Sand'] ) ) ) );
}
$tee->save();
WC_Product_Variable::sync( $tee_id );

// Simple product for the Live Product Customizer.
$mug = new WC_Product_Simple();
$mug->set_name( 'Engraved Stoneware Mug' );
$mug->set_status( 'publish' );
$mug->set_regular_price( '20' );
$mug->set_short_description( 'Hand-glazed stoneware, engraved with your own words.' );
$mug_id = $mug->save();
$mug_image = cartessia_demo_image( 'mug.png', $mug_id );
if ( $mug_image ) {
	$mug->set_image_id( $mug_image );
	$mug->save();
}

// Simple product for the Delivery Date Picker.
$bouquet = new WC_Product_Simple();
$bouquet->set_name( 'Wildflower Bouquet' );
$bouquet->set_status( 'publish' );
$bouquet->set_regular_price( '38' );
$bouquet->set_short_description( 'Seasonal stems, hand-tied and delivered on the day you choose.' );
$bouquet_id = $bouquet->save();
$bouquet_image = cartessia_demo_image( 'bouquet.png', $bouquet_id );
if ( $bouquet_image ) {
	$bouquet->set_image_id( $bouquet_image );
	$bouquet->save();
}

// The showcase page: every block, with keyboard instructions.
$customizer = wp_json_encode(
	array(
		'productId'       => $mug_id,
		'textLabel'       => 'Engraving',
		'textPlaceholder' => 'Up to 30 characters',
		'textPrice'       => 4,
		'textMaxLength'   => 30,
		'optionsEnabled'  => true,
		'optionsLabel'    => 'Gift options',
		'options'         => array(
			array(
				'label' => 'Gift wrap',
				'price' => 6,
			),
			array(
				'label' => 'Gift box',
				'price' => 12,
			),
		),
	)
);

$content = '<!-- wp:paragraph --><p>Every block on this page is the real Cartessia plugin running on WooCommerce. Try it without a mouse: <strong>Tab</strong> moves between controls, the <strong>arrow keys</strong> choose, and <strong>Enter</strong> or <strong>Space</strong> acts. Turn on a screen reader to hear each change announced.</p><!-- /wp:paragraph -->'
	. '<!-- wp:heading --><h2 class="wp-block-heading">Variation Swatches</h2><!-- /wp:heading -->'
	. '<!-- wp:paragraph --><p>Colour and size as accessible radio groups. They also replace the dropdowns on the <a href="' . esc_url( get_permalink( $tee_id ) ) . '">product page</a> automatically.</p><!-- /wp:paragraph -->'
	. '<!-- wp:cartessia/swatches {"productId":' . $tee_id . '} /-->'
	. '<!-- wp:heading --><h2 class="wp-block-heading">Quick View</h2><!-- /wp:heading -->'
	. '<!-- wp:paragraph --><p>Opens in a native dialog. Focus moves in, Escape closes it, and focus returns to the button.</p><!-- /wp:paragraph -->'
	. '<!-- wp:cartessia/quick-view {"productId":' . $tee_id . '} /-->'
	. '<!-- wp:heading --><h2 class="wp-block-heading">Live Product Customizer</h2><!-- /wp:heading -->'
	. '<!-- wp:paragraph --><p>Add engraving and gift options. The total updates and is announced each time it changes.</p><!-- /wp:paragraph -->'
	. '<!-- wp:cartessia/customizer ' . $customizer . ' /-->'
	. '<!-- wp:heading --><h2 class="wp-block-heading">Delivery Date Picker</h2><!-- /wp:heading -->'
	. '<!-- wp:paragraph --><p>A calendar you can operate from the keyboard. Sundays and dates inside the two-day lead time are unavailable, and say so.</p><!-- /wp:paragraph -->'
	. '<!-- wp:cartessia/delivery-date {"productId":' . $bouquet_id . ',"preset":"inline"} /-->'
	. '<!-- wp:heading --><h2 class="wp-block-heading">Wishlist</h2><!-- /wp:heading -->'
	. '<!-- wp:paragraph --><p>The button tells assistive technology whether the product is saved. Saved items appear below.</p><!-- /wp:paragraph -->'
	. '<!-- wp:cartessia/wishlist {"productId":' . $tee_id . ',"preset":"text"} /-->'
	. '<!-- wp:cartessia/wishlist {"productId":' . $mug_id . ',"preset":"text"} /-->'
	. '<!-- wp:cartessia/wishlist-items /-->';

$page_id = wp_insert_post(
	array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Cartessia demo',
		'post_name'    => 'cartessia-demo',
		'post_content' => $content,
	)
);

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $page_id );
flush_rewrite_rules();
