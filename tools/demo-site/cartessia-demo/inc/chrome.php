<?php
/**
 * Site chrome: header and footer template parts and the templates that use
 * them (front page, blog index, single article).
 *
 * Each is written to the active block theme as a database template, but only
 * while the theme's own file is still in use (or the part is one this plugin
 * wrote before), so an owner's Site Editor changes are never overwritten.
 *
 * @package CartessiaDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Write a template or template part for the active theme, guarded.
 *
 * @param string $type    'wp_template' or 'wp_template_part'.
 * @param string $slug    Template slug.
 * @param string $title   Title shown in the Site Editor.
 * @param string $content Block markup.
 * @param string $area    Template part area (header/footer), parts only.
 * @return bool Whether it was written.
 */
function cartessia_demo_write_template( $type, $slug, $title, $content, $area = '' ) {
	if ( ! wp_is_block_theme() ) {
		return false;
	}
	$theme    = get_stylesheet();
	$existing = get_block_template( $theme . '//' . $slug, $type );

	if ( $existing && 'custom' === $existing->source && ! empty( $existing->wp_id ) ) {
		// Ours from an earlier build: update it. Someone else's edit: leave it.
		if ( ! get_post_meta( $existing->wp_id, '_cartessia_demo', true ) ) {
			return false;
		}
		wp_update_post(
			array(
				'ID'           => $existing->wp_id,
				'post_content' => wp_slash( $content ),
			)
		);
		return true;
	}

	$post_id = wp_insert_post(
		array(
			'post_type'    => $type,
			'post_status'  => 'publish',
			'post_name'    => $slug,
			'post_title'   => $title,
			'post_content' => wp_slash( $content ),
		)
	);
	if ( ! $post_id || is_wp_error( $post_id ) ) {
		return false;
	}
	wp_set_object_terms( $post_id, $theme, 'wp_theme' );
	if ( 'wp_template_part' === $type && $area ) {
		wp_set_object_terms( $post_id, $area, 'wp_template_part_area' );
	}
	update_post_meta( $post_id, '_cartessia_demo', 1 );
	return true;
}

/**
 * Whether the active Cartessia has the 1.1.0 blocks and settings (quantity,
 * card swatches, Wishlist Link, Customizer and date together). Until the
 * site runs 1.1.0, the demo builds the 1.0 pages.
 *
 * @return bool
 */
function cartessia_demo_has_110() {
	return defined( 'CARTESSIA_VERSION' ) && version_compare( CARTESSIA_VERSION, '1.1.0', '>=' );
}

/**
 * The header: wordmark, a centred section menu, the mini cart and one button.
 *
 * @return string
 */
function cartessia_demo_header_markup() {
	$public = cartessia_demo_is_public();
	$home   = home_url( '/' );
	$links  = array(
		array( 'Blocks', $home . '#blocks' ),
		array( 'Why it matters', $home . '#why' ),
		array( 'Shop', get_permalink( wc_get_page_id( 'shop' ) ) ),
	);
	if ( $public ) {
		// Named after the posts page, so the menu matches if it is renamed.
		$posts_page = (int) get_option( 'page_for_posts' );
		$label      = $posts_page ? wp_strip_all_tags( get_the_title( $posts_page ) ) : '';
		$links[]    = array( '' !== $label ? $label : 'Articles', cartessia_demo_articles_url() );
	}
	$nav = '';
	foreach ( $links as $link ) {
		$nav .= '<li><a href="' . esc_url( $link[1] ) . '">' . esc_html( $link[0] ) . '</a></li>';
	}

	return cartessia_demo_group(
		// WordPress adds its own "Skip to content" link for block themes.
		cartessia_demo_html( '<a class="cd-wordmark" href="' . esc_url( $home ) . '">' . cartessia_demo_logo_svg( 34 ) . '<span>Cartessia</span></a>' )
		. cartessia_demo_html( '<nav class="cd-nav" aria-label="Main"><ul>' . $nav . '</ul></nav>' )
		. cartessia_demo_group(
			( cartessia_demo_has_110() ? cartessia_demo_block( 'cartessia/wishlist-link', array( 'preset' => 'icon-count', 'className' => 'cd-wishlist-link' ) ) : '' )
			. cartessia_demo_block( 'woocommerce/mini-cart', array( 'className' => 'cd-minicart' ) )
			. cartessia_demo_html( '<a class="cd-btn cd-btn--primary" href="' . esc_url( CARTESSIA_DEMO_WPORG ) . '">Get it free</a>' ),
			array( 'class' => 'cd-header__actions' )
		),
		array( 'class' => 'cd-header cd-wrap' )
	);
}

/**
 * The footer: what this is, where to get it, and an honest note.
 *
 * @return string
 */
function cartessia_demo_footer_markup() {
	$public = cartessia_demo_is_public();
	$links  = array(
		array( 'Cartessia on WordPress.org', CARTESSIA_DEMO_WPORG ),
		$public ? array( 'Try it in the editor', CARTESSIA_DEMO_PREVIEW ) : array( 'See the live demo', CARTESSIA_DEMO_SITE ),
		array( 'Source on GitHub', CARTESSIA_DEMO_GITHUB ),
		array( 'Support forum', CARTESSIA_DEMO_SUPPORT ),
	);
	if ( $public ) {
		$links[] = array( 'Blog RSS', home_url( '/feed/' ) );
	}
	$li = '';
	foreach ( $links as $link ) {
		$li .= '<li><a href="' . esc_url( $link[1] ) . '">' . esc_html( $link[0] ) . '</a></li>';
	}

	return cartessia_demo_html(
		'<div class="cd-footer cd-wrap">'
		. '<div class="cd-footer__about"><a class="cd-wordmark" href="' . esc_url( home_url( '/' ) ) . '">' . cartessia_demo_logo_svg( 34 ) . '<span>Cartessia</span></a>'
		. '<p>Accessible product blocks for WooCommerce. Free on WordPress.org, GPL-licensed, made by <a href="https://rayetun.com/">Rayetun</a>.</p></div>'
		. '<ul class="cd-footer__links">' . $li . '</ul>'
		. '<p class="cd-footer__note">This is a demo store: the products and prices are samples and checkout is turned off. The site runs no analytics or trackers.</p>'
		. '</div>'
	);
}

/**
 * A page shell: header part, a main region, footer part.
 *
 * @param string $main  Blocks inside <main>.
 * @param string $class Class on <main>.
 * @return string
 */
function cartessia_demo_shell( $main, $class ) {
	return cartessia_demo_block(
		'template-part',
		array(
			'slug'    => 'header',
			'tagName' => 'header',
		)
	)
	. cartessia_demo_group( $main, array( 'tag' => 'main', 'class' => $class, 'anchor' => 'cd-main' ) )
	. cartessia_demo_block(
		'template-part',
		array(
			'slug'    => 'footer',
			'tagName' => 'footer',
		)
	);
}

/**
 * Write header, footer and the front-page template (plus blog templates on
 * the public site).
 *
 * @return void
 */
function cartessia_demo_chrome() {
	cartessia_demo_write_template( 'wp_template_part', 'header', 'Header', cartessia_demo_header_markup(), 'header' );
	cartessia_demo_write_template( 'wp_template_part', 'footer', 'Footer', cartessia_demo_footer_markup(), 'footer' );
	cartessia_demo_write_template( 'wp_template', 'front-page', 'Cartessia landing', cartessia_demo_shell( cartessia_demo_block( 'post-content', array( 'layout' => array( 'type' => 'default' ) ) ), 'cd-main cd-landing' ) );

	if ( cartessia_demo_has_110() ) {
		cartessia_demo_write_template( 'wp_template', 'archive-product', 'Shop', cartessia_demo_shell( cartessia_demo_shop_markup(), 'cd-main' ) );
		cartessia_demo_write_template( 'wp_template', 'single-product-wildflower-bouquet', 'Wildflower Bouquet', cartessia_demo_shell( cartessia_demo_bouquet_markup(), 'cd-main' ) );
	}

	if ( ! cartessia_demo_is_public() ) {
		return;
	}

	// Blog page: the newest article, then the rest grouped by topic.
	$home = cartessia_demo_group(
		cartessia_demo_block( 'cartessia-demo/journal' ),
		array( 'class' => 'cd-wrap cd-blog-index' )
	);
	cartessia_demo_write_template( 'wp_template', 'home', 'Blog', cartessia_demo_shell( $home, 'cd-main' ) );

	// Article: header, then the text beside an "On this page" rail, then
	// two articles to read next and the closing call to action.
	$single = cartessia_demo_group(
		cartessia_demo_block( 'cartessia-demo/article-head' )
		. cartessia_demo_group(
			cartessia_demo_group( cartessia_demo_block( 'cartessia-demo/toc' ), array( 'tag' => 'aside', 'class' => 'cd-article__rail' ) )
			. cartessia_demo_block( 'post-content', array( 'className' => 'cd-prose', 'layout' => array( 'type' => 'default' ) ) ),
			array( 'class' => 'cd-article__body' )
		)
		. cartessia_demo_block( 'cartessia-demo/related' ),
		array( 'tag' => 'article', 'class' => 'cd-wrap cd-article' )
	)
	. cartessia_demo_cta_markup();
	cartessia_demo_write_template( 'wp_template', 'single', 'Single article', cartessia_demo_shell( $single, 'cd-main' ) );
}

/**
 * Shop and category pages: a product grid whose cards carry colour swatches.
 *
 * @return string
 */
function cartessia_demo_shop_markup() {
	$card = cartessia_demo_block( 'woocommerce/product-image', array( 'isDescendentOfQueryLoop' => true ) )
		. cartessia_demo_block(
			'post-title',
			array(
				'level'                    => 2,
				'isLink'                   => true,
				'className'                => 'cd-card__title',
				'__woocommerceNamespace'   => 'woocommerce/product-collection/product-title',
			)
		)
		. cartessia_demo_block( 'woocommerce/product-price', array( 'isDescendentOfQueryLoop' => true ) )
		. cartessia_demo_block(
			'cartessia/swatches',
			array(
				'size'       => 'small',
				'showLabels' => false,
			)
		)
		. cartessia_demo_block( 'woocommerce/product-button', array( 'isDescendentOfQueryLoop' => true ) );

	$collection = cartessia_demo_block(
		'woocommerce/product-collection',
		array(
			'queryId'       => 1,
			'query'         => array(
				'perPage'                   => 12,
				'pages'                     => 0,
				'offset'                    => 0,
				'postType'                  => 'product',
				'order'                     => 'asc',
				'orderBy'                   => 'title',
				'search'                    => '',
				'exclude'                   => array(),
				'inherit'                   => true,
				'taxQuery'                  => array(),
				'isProductCollectionBlock'  => true,
				'woocommerceOnSale'         => false,
				'woocommerceStockStatus'    => array( 'instock', 'outofstock', 'onbackorder' ),
				'woocommerceAttributes'     => array(),
				'woocommerceHandPickedProducts' => array(),
			),
			'tagName'       => 'div',
			'displayLayout' => array(
				'type'    => 'flex',
				'columns' => 3,
			),
			'collection'    => 'woocommerce/product-collection/product-catalog',
			'className'     => 'cd-shop__grid',
		),
		'<div class="wp-block-woocommerce-product-collection cd-shop__grid">'
		. cartessia_demo_block( 'woocommerce/product-template', array(), $card )
		. '</div>'
	);

	return cartessia_demo_group(
		cartessia_demo_block( 'query-title', array( 'type' => 'archive', 'showPrefix' => false, 'className' => 'cd-section-title' ) )
		. cartessia_demo_p( 'Choose a colour on a card to see that tee. The link then opens it with the colour already chosen.', 'cd-shop__intro' )
		. $collection,
		array( 'class' => 'cd-wrap cd-shop' )
	);
}

/**
 * The bouquet's page: a card message and a delivery day, added to the cart
 * together with the Customizer's one button.
 *
 * @return string
 */
function cartessia_demo_bouquet_markup() {
	$summary = cartessia_demo_block( 'post-title', array( 'level' => 1 ) )
		. cartessia_demo_block( 'woocommerce/product-price', array( 'isDescendentOfSingleProductTemplate' => true ) )
		. cartessia_demo_block( 'post-excerpt' )
		. cartessia_demo_block(
			'cartessia/customizer',
			array(
				'textLabel'       => 'Card message',
				'textPlaceholder' => 'Up to 60 characters',
				'textPrice'       => 0,
				'textMaxLength'   => 60,
				'optionsEnabled'  => true,
				'optionsLabel'    => 'Extras',
				'options'         => array(
					array(
						'label' => 'Glass vase',
						'price' => 12,
					),
				),
				'showQuantity'    => true,
			)
		)
		. cartessia_demo_block(
			'cartessia/delivery-date',
			array(
				'preset'           => 'inline',
				'minLeadDays'      => 2,
				'maxDays'          => 60,
				'disabledWeekdays' => array( 0 ),
			)
		)
		. cartessia_demo_p( 'The card message, the vase and the delivery day go into your cart together, as one item.', 'cd-note' )
		. cartessia_demo_block( 'cartessia/wishlist', array( 'preset' => 'text' ) );

	return cartessia_demo_group(
		cartessia_demo_group(
			cartessia_demo_block( 'post-featured-image', array( 'className' => 'cd-pdp__media' ) )
			. cartessia_demo_group( $summary, array( 'class' => 'cd-pdp__summary' ) ),
			array( 'class' => 'cd-pdp' )
		),
		array( 'class' => 'cd-wrap cd-pdp-wrap' )
	);
}
