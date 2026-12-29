<?php
/**
 * The landing page: a hero with a real product, one band per block, why it
 * matters, the blog (public site only) and the closing call to action.
 *
 * Every product control on the page is the real Cartessia block running on
 * WooCommerce. demo.js only fills the caption strips and swaps the hero image.
 *
 * @package CartessiaDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keyboard hints as a list.
 *
 * @param array<int,string> $items Hint HTML.
 * @return string
 */
function cartessia_demo_keys( $items ) {
	$li = '';
	foreach ( $items as $item ) {
		$li .= '<li>' . $item . '</li>';
	}
	return cartessia_demo_html( '<ul class="cd-keys">' . $li . '</ul>' );
}

/**
 * A product picture with name and price, as plain HTML.
 *
 * @param int    $image_id   Attachment.
 * @param string $name       Product name.
 * @param string $price_html Price HTML.
 * @param array  $swap       Optional colour slug => image URL map for demo.js.
 * @return string
 */
function cartessia_demo_media( $image_id, $name, $price_html, $swap = array() ) {
	$img  = $image_id ? wp_get_attachment_image( $image_id, 'large', false, array( 'class' => 'cd-media__img', 'loading' => 'lazy' ) ) : '';
	$data = $swap ? ' data-cd-swap="' . esc_attr( wp_json_encode( $swap ) ) . '"' : '';
	return cartessia_demo_html(
		'<div class="cd-media"' . $data . '>' . $img . '<p class="cd-media__name">' . esc_html( $name ) . ' <span class="cd-price">' . $price_html . '</span></p></div>'
	);
}

/**
 * One block's band: copy on one side, the live block on the other.
 *
 * @param array $args { id, tone (paper|surface|ink), title, copy (HTML blocks), stage (blocks), flip }.
 * @return string
 */
function cartessia_demo_band( $args ) {
	$copy  = cartessia_demo_group(
		cartessia_demo_h( $args['title'], 3, 'cd-band__title', $args['id'] ) . $args['copy'],
		array( 'class' => 'cd-band__copy' )
	);
	$stage = cartessia_demo_group( $args['stage'], array( 'class' => 'cd-stage' ) );
	return cartessia_demo_group(
		cartessia_demo_group( $copy . $stage, array( 'class' => 'cd-wrap cd-band__grid' . ( ! empty( $args['flip'] ) ? ' is-flipped' : '' ) ) ),
		array(
			'tag'   => 'section',
			'class' => 'cd-band cd-tone-' . $args['tone'],
		)
	);
}

/**
 * Build the landing page markup.
 *
 * @param array $ids Product IDs from cartessia_demo_products().
 * @return string
 */
function cartessia_demo_landing_markup( $ids ) {
	$public  = cartessia_demo_is_public();
	$tee     = wc_get_product( $ids['tee'] );
	$mug     = wc_get_product( $ids['mug'] );
	$bouquet = wc_get_product( $ids['bouquet'] );
	$kbd     = static function ( $key ) {
		return '<kbd>' . esc_html( $key ) . '</kbd>';
	};

	$swap = array();
	foreach ( array( 'black', 'sky', 'sand' ) as $color ) {
		if ( ! empty( $ids['images'][ $color ] ) ) {
			$swap[ $color ] = wp_get_attachment_image_url( $ids['images'][ $color ], 'large' );
		}
	}

	// ---- Hero: the headline and a product you can use straight away. ----
	$cta = $public
		? array(
			array(
				'text' => 'Get Cartessia free',
				'url'  => CARTESSIA_DEMO_WPORG,
			),
			array(
				'text'  => 'Try it in the editor',
				'url'   => CARTESSIA_DEMO_PREVIEW,
				'style' => 'outline',
			),
		)
		: array(
			array(
				'text' => 'Edit this page',
				'url'  => admin_url( 'post.php?post=%PAGE_ID%&action=edit' ),
			),
			array(
				'text'  => 'See the live demo',
				'url'   => CARTESSIA_DEMO_SITE,
				'style' => 'outline',
			),
		);

	$hero_copy = cartessia_demo_group(
		cartessia_demo_h( 'Accessible product blocks for WooCommerce', 1, 'cd-hero__title' )
		. cartessia_demo_p( 'Five blocks your customers can use with a keyboard or a screen reader: variation swatches, quick view, a product customizer, a delivery date picker and a wishlist. Free on WordPress.org and built to WCAG&nbsp;2.2&nbsp;AA.', 'cd-lead' )
		. cartessia_demo_buttons( $cta, 'cd-cta' )
		. cartessia_demo_p(
			( $public ? 'The product on this page is real WooCommerce with Cartessia. ' : 'Everything on this page is the real plugin, and you can edit it. ' )
			. 'Press ' . $kbd( 'Tab' ) . ' to move between controls and the arrow keys to choose. The strip underneath shows what a screen reader says.',
			'cd-hero__try'
		),
		array( 'class' => 'cd-hero__copy' )
	);

	$hero_product = cartessia_demo_block(
		'woocommerce/single-product',
		array(
			'productId' => $ids['tee'],
			'className' => 'cd-product',
		),
		'<div class="wp-block-woocommerce-single-product cd-product">'
		. cartessia_demo_html( '<div class="cd-product__media" data-cd-swap="' . esc_attr( wp_json_encode( $swap ) ) . '">' . wp_get_attachment_image( $ids['images']['sky'], 'large', false, array( 'class' => 'cd-product__img' ) ) . '</div>' )
		. cartessia_demo_group(
			cartessia_demo_block(
				'post-title',
				array(
					'level'  => 2,
					'isLink' => false,
				)
			)
			. cartessia_demo_block( 'woocommerce/product-price', array( 'isDescendentOfSingleProductBlock' => true ) )
			. cartessia_demo_block( 'woocommerce/add-to-cart-form', array( 'isDescendentOfSingleProductBlock' => true ) )
			. cartessia_demo_block(
				'cartessia/wishlist',
				array(
					'productId' => $ids['tee'],
					'preset'    => 'text',
				)
			),
			array( 'class' => 'cd-product__summary' )
		)
		. '</div>'
	);

	$hero_stage = cartessia_demo_group(
		$hero_product . cartessia_demo_html( cartessia_demo_readout( 'Press Tab to start. Each line appears as you move through the product.', true ) ),
		array( 'class' => 'cd-stage cd-stage--hero' )
	);

	$hero = cartessia_demo_group(
		cartessia_demo_group( $hero_copy . $hero_stage, array( 'class' => 'cd-wrap cd-hero__grid' ) )
		. cartessia_demo_html(
			'<ul class="cd-facts cd-wrap" aria-label="At a glance">'
			. '<li><strong>5</strong> blocks</li>'
			. '<li><strong>WCAG 2.2 AA</strong> tested with axe</li>'
			. '<li><strong>No jQuery</strong> needed</li>'
			. '<li><strong>Free</strong> and GPL</li>'
			. '</ul>'
		),
		array(
			'tag'   => 'section',
			'class' => 'cd-hero',
		)
	);

	// ---- The blocks. ----
	$intro = cartessia_demo_group(
		cartessia_demo_group(
			cartessia_demo_h( 'Five blocks, each one keyboard first', 2, 'cd-section-title', 'blocks' )
			. cartessia_demo_p( 'Each band below is the real block. Use it the way a customer would, and watch the caption strip to hear what a screen reader says.' )
			. cartessia_demo_html(
				'<nav aria-label="The blocks"><ul class="cd-jump">'
				. '<li><a href="#swatches">Variation swatches</a></li>'
				. '<li><a href="#quick-view">Quick view</a></li>'
				. '<li><a href="#customizer">Product customizer</a></li>'
				. '<li><a href="#delivery-date">Delivery date picker</a></li>'
				. '<li><a href="#wishlist">Wishlist</a></li>'
				. '</ul></nav>'
			),
			array( 'class' => 'cd-wrap cd-section-head' )
		),
		array(
			'tag'   => 'section',
			'class' => 'cd-intro cd-tone-paper',
		)
	);

	$swatches = cartessia_demo_band(
		array(
			'id'    => 'swatches',
			'tone'  => 'paper',
			'title' => 'Variation swatches',
			'copy'  => cartessia_demo_p( 'Colour, image and button swatches for variable products. Every swatch is a real radio button with a name, so nobody has to guess what a coloured circle means.' )
				. cartessia_demo_p( 'Four presets: Rounded, Square, Circle and Bordered. On product pages they replace the dropdowns automatically, like on the <a href="' . esc_url( get_permalink( $ids['tee'] ) ) . '">Aurora Knit Tee</a> page.' )
				. ( cartessia_demo_has_110() ? cartessia_demo_p( 'In a product grid, each card gets its colours too. Choosing one shows that tee, as in the <a href="' . esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ) . '">shop</a>.' ) : '' )
				. cartessia_demo_keys( array( $kbd( 'Tab' ) . ' reaches a group', $kbd( '←' ) . $kbd( '→' ) . ' choose a swatch' ) ),
			'stage' => cartessia_demo_media( $ids['images']['sky'], $tee->get_name(), $tee->get_price_html(), $swap )
				. cartessia_demo_html(
					'<div class="cd-presets"><span class="cd-presets__label" id="cd-preset-label">Preset</span>'
					. '<div class="cd-chips" role="radiogroup" aria-labelledby="cd-preset-label" data-cd-presets>'
					. '<button type="button" class="cd-chip" role="radio" aria-checked="true" tabindex="0" data-value="rounded">Rounded</button>'
					. '<button type="button" class="cd-chip" role="radio" aria-checked="false" tabindex="-1" data-value="square">Square</button>'
					. '<button type="button" class="cd-chip" role="radio" aria-checked="false" tabindex="-1" data-value="circle">Circle</button>'
					. '<button type="button" class="cd-chip" role="radio" aria-checked="false" tabindex="-1" data-value="bordered">Bordered</button>'
					. '</div></div>'
				)
				. cartessia_demo_block(
					'cartessia/swatches',
					array(
						'productId' => $ids['tee'],
						'preset'    => 'rounded',
					)
				)
				. cartessia_demo_html( cartessia_demo_readout( 'Tab into the colours, then use the arrow keys.' ) ),
		)
	);

	$quick_view = cartessia_demo_band(
		array(
			'id'    => 'quick-view',
			'tone'  => 'ink',
			'title' => 'Quick view',
			'flip'  => true,
			'copy'  => cartessia_demo_p( 'Product details in a native dialog. Focus moves into it, ' . $kbd( 'Esc' ) . ' closes it, and focus goes back to the button you started from.' )
				. cartessia_demo_p( cartessia_demo_has_110() ? 'Three layouts: Centered, Side and Compact. Swatches, a quantity field and add to cart work inside the dialog.' : 'Three layouts: Centered, Side and Compact. Swatches and add to cart work inside the dialog.' )
				. cartessia_demo_keys( array( $kbd( 'Enter' ) . ' opens', $kbd( 'Esc' ) . ' closes and returns focus' ) ),
			'stage' => cartessia_demo_media( $ids['images']['black'], $tee->get_name(), $tee->get_price_html() )
				. cartessia_demo_block(
					'cartessia/quick-view',
					array(
						'productId'    => $ids['tee'],
						'preset'       => 'centered',
						'showQuantity' => cartessia_demo_has_110(),
					)
				)
				. cartessia_demo_html( cartessia_demo_readout( 'Press Enter on Quick view, then Esc to close it.' ) ),
		)
	);

	$customizer = cartessia_demo_band(
		array(
			'id'    => 'customizer',
			'tone'  => 'surface',
			'title' => 'Product customizer',
			'copy'  => cartessia_demo_p( 'Engraving, monograms and paid add-ons. The running total is announced whenever it changes. Prices are checked again on the server, so nobody can lower them in the browser.' )
				. cartessia_demo_p( cartessia_demo_has_110() ? 'What the customer chose appears in the cart, at checkout and on the order. It works on variable products too, and the total follows the chosen variation.' : 'What the customer chose appears in the cart, at checkout and on the order.' )
				. cartessia_demo_keys( array( $kbd( 'Tab' ) . ' to the field and type', $kbd( '←' ) . $kbd( '→' ) . ' pick a gift option' ) ),
			'stage' => cartessia_demo_media( $ids['images']['mug'], $mug->get_name(), $mug->get_price_html() )
				. cartessia_demo_block(
					'cartessia/customizer',
					array(
						'productId'       => $ids['mug'],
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
						'showQuantity'    => cartessia_demo_has_110(),
					)
				)
				. cartessia_demo_html( cartessia_demo_readout( 'Type an engraving or pick a gift option.' ) ),
		)
	);

	$delivery = cartessia_demo_band(
		array(
			'id'    => 'delivery-date',
			'tone'  => 'paper',
			'title' => 'Delivery date picker',
			'flip'  => true,
			'copy'  => cartessia_demo_p( 'A calendar grid for choosing a delivery day. Unavailable dates say so, instead of ignoring the click. Lead time and blocked weekdays are enforced on the server as well.' )
				. cartessia_demo_p( 'Here: two days of lead time, no Sunday deliveries, and a 60-day window. Three layouts: Popover, Inline and Compact, with a native date field when JavaScript is off.' )
				. ( cartessia_demo_has_110() ? cartessia_demo_p( 'With the product customizer on the same page, one button adds both. Try it on the <a href="' . esc_url( get_permalink( $ids['bouquet'] ) ) . '">Wildflower Bouquet</a> page: write a card message, choose a day, then add it to your cart.' ) : '' )
				. cartessia_demo_keys(
					array(
						$kbd( '←' ) . $kbd( '→' ) . $kbd( '↑' ) . $kbd( '↓' ) . ' move by day and week',
						$kbd( 'Page Up' ) . $kbd( 'Page Down' ) . ' change month',
						$kbd( 'Enter' ) . ' chooses the date',
					)
				),
			'stage' => cartessia_demo_media( $ids['images']['bouquet'], $bouquet->get_name(), $bouquet->get_price_html() )
				. cartessia_demo_block(
					'cartessia/delivery-date',
					array(
						'productId'        => $ids['bouquet'],
						'preset'           => 'inline',
						'minLeadDays'      => 2,
						'maxDays'          => 60,
						'disabledWeekdays' => array( 0 ),
						'showQuantity'     => cartessia_demo_has_110(),
					)
				)
				. cartessia_demo_html( cartessia_demo_readout( 'Tab into the calendar, then use the arrow keys.' ) ),
		)
	);

	$wishlist = cartessia_demo_band(
		array(
			'id'    => 'wishlist',
			'tone'  => 'surface',
			'title' => 'Wishlist',
			'copy'  => cartessia_demo_p( 'A save button that tells assistive technology whether the product is saved. The label changes to “Remove from wishlist” and the heart fills, so the state never depends on colour.' )
				. cartessia_demo_p( 'Guests save in the browser; signed-in customers keep their list across devices. These three buttons and the one at the top of the page share one list.' )
				. ( cartessia_demo_has_110() ? cartessia_demo_p( 'The heart in the header is the Wishlist Link block. It shows how many products are saved, and screen readers hear the new count when it changes.' ) : '' ),
			'stage' => cartessia_demo_html( '<p class="cd-media__name">' . esc_html( $tee->get_name() ) . '</p>' )
				. cartessia_demo_group(
					cartessia_demo_group(
						cartessia_demo_block(
							'cartessia/wishlist',
							array(
								'productId' => $ids['tee'],
								'preset'    => 'heart',
							)
						) . cartessia_demo_html( '<span class="cd-hint">Heart</span>' ),
						array( 'class' => 'cd-wl-preset' )
					)
					. cartessia_demo_group(
						cartessia_demo_block(
							'cartessia/wishlist',
							array(
								'productId' => $ids['tee'],
								'preset'    => 'outline',
							)
						) . cartessia_demo_html( '<span class="cd-hint">Outline</span>' ),
						array( 'class' => 'cd-wl-preset' )
					)
					. cartessia_demo_group(
						cartessia_demo_block(
							'cartessia/wishlist',
							array(
								'productId' => $ids['tee'],
								'preset'    => 'text',
							)
						) . cartessia_demo_html( '<span class="cd-hint">Text</span>' ),
						array( 'class' => 'cd-wl-preset' )
					),
					array( 'class' => 'cd-wl-presets' )
				)
				. cartessia_demo_h( 'Saved products', 4, 'cd-wl-title' )
				. cartessia_demo_block( 'cartessia/wishlist-items', array( 'columns' => 2 ) )
				. cartessia_demo_html( cartessia_demo_readout( 'Press any of the three buttons.' ) ),
		)
	);

	// ---- Why it matters: a dated sequence, so it is set as one. ----
	$why = cartessia_demo_group(
		cartessia_demo_group(
			cartessia_demo_group(
				cartessia_demo_h( 'Accessibility became a legal question for online stores in 2025', 2, 'cd-section-title', 'why' )
				. cartessia_demo_p( 'Overlay widgets don’t prevent lawsuits: 1,416 companies using them were sued in 2025. Cartessia takes the other route and renders correct markup in the first place.' )
				. cartessia_demo_p( 'No plugin makes a whole site compliant on its own. Cartessia covers the parts of the shopping flow it renders.', 'cd-note' ),
				array( 'class' => 'cd-why__intro' )
			)
			. cartessia_demo_html(
				'<ol class="cd-timeline">'
				. '<li><time datetime="2025-06-28">28 June 2025</time><p>The European Accessibility Act takes effect. It covers online stores selling to people in the EU, wherever the business is based. Only microenterprises with fewer than 10 staff and under €2 million turnover are exempt.</p></li>'
				. '<li><time datetime="2025-07">July 2025</time><p>French regulators send formal notices to large retailers.</p></li>'
				. '<li><time datetime="2025-11">November 2025</time><p>The first lawsuits under the Act are filed in France.</p></li>'
				. '<li><time datetime="2025">All of 2025</time><p>In the US, 3,117 web accessibility lawsuits reach federal court, 27% more than in 2024. About 70% target online stores, and most defendants earn under $25 million a year.</p></li>'
				. '</ol>'
				. '<p class="cd-sources">Sources: <a href="https://www.siteimprove.com/blog/european-accessibility-act-e-commerce/">Siteimprove</a>, <a href="https://www.levelaccess.com/compliance-overview/european-accessibility-act-eaa/">Level Access on the EAA</a>, <a href="https://www.levelaccess.com/blog/2024-u-s-web-accessibility-litigation-key-trends-and-strategies-for-mitigating-risk/">Level Access on US litigation</a>, <a href="https://blog.usablenet.com/ada-web-lawsuit-trends-2026">UsableNet</a>.</p>'
			),
			array( 'class' => 'cd-wrap cd-why__grid' )
		),
		array(
			'tag'   => 'section',
			'class' => 'cd-why cd-tone-paper',
		)
	);

	// ---- Blog (public site only). ----
	$blog = '';
	if ( $public ) {
		$blog = cartessia_demo_group(
			cartessia_demo_group(
				cartessia_demo_html( '<div class="cd-section-head cd-section-head--row"><div><h2 class="cd-section-title" id="blog">Articles</h2><p>Plugins we have tested, checks you can run yourself, and what the law asks of online stores.</p></div><a class="cd-more" href="' . esc_url( cartessia_demo_articles_url() ) . '">All articles</a></div>' )
				. cartessia_demo_block( 'cartessia-demo/latest' ),
				array( 'class' => 'cd-wrap' )
			),
			array(
				'tag'   => 'section',
				'class' => 'cd-blog cd-tone-surface',
			)
		);
	}

	return $hero . $intro . $swatches . $quick_view . $customizer . $delivery . $wishlist . $why . $blog . cartessia_demo_cta_markup();
}

/**
 * The closing call to action, also used under each article.
 *
 * @return string
 */
function cartessia_demo_cta_markup() {
	$public = cartessia_demo_is_public();
	$second = $public
		? '<a class="cd-btn cd-btn--ghost" href="' . esc_url( CARTESSIA_DEMO_PREVIEW ) . '">Open Live Preview</a>'
		: '<a class="cd-btn cd-btn--ghost" href="' . esc_url( CARTESSIA_DEMO_SITE ) . '">See the live demo</a>';

	return cartessia_demo_group(
		cartessia_demo_html(
			'<div class="cd-wrap cd-cta-band__grid">'
			. '<div class="cd-cta-band__mark"><img src="' . esc_url( CARTESSIA_DEMO_URL . 'assets/img/icon.svg' ) . '" alt="" width="160" height="160" loading="lazy" /></div>'
			. '<div class="cd-cta-band__copy">'
			. '<h2 class="cd-cta-band__title" id="get-cartessia">Give every customer the same product page</h2>'
			. '<p>Install Cartessia from WordPress.org, add a block, and pick a preset. It needs WordPress 6.5 or later and WooCommerce.</p>'
			. '<div class="cd-cta-band__actions"><a class="cd-btn cd-btn--light" href="' . esc_url( CARTESSIA_DEMO_WPORG ) . '">Install from WordPress.org</a>' . $second . '</div>'
			. '<div class="cd-cmd"><code id="cd-cmd">wp plugin install cartessia --activate</code><button type="button" class="cd-cmd__copy" data-cd-copy="cd-cmd">Copy command</button><span class="screen-reader-text" role="status" data-cd-copy-status></span></div>'
			. '<ul class="cd-cta-band__facts"><li>Free and GPL, with every accessibility feature included</li><li>No tracking and no account</li><li>WCAG 2.2 AA, checked with axe on every block</li></ul>'
			. '</div></div>'
		),
		array(
			'tag'   => 'section',
			'class' => 'cd-cta-band cd-tone-ink',
		)
	);
}

/**
 * Create or update the landing page and make it the front page.
 *
 * @param array $ids Product IDs.
 * @return int Page ID.
 */
function cartessia_demo_landing_page( $ids ) {
	$page    = get_page_by_path( 'cartessia-demo' );
	$page_id = $page ? $page->ID : wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Cartessia demo',
			'post_name'   => 'cartessia-demo',
		)
	);
	$content = str_replace( '%PAGE_ID%', (string) $page_id, cartessia_demo_landing_markup( $ids ) );
	wp_update_post(
		array(
			'ID'           => $page_id,
			'post_title'   => 'Cartessia demo',
			'post_content' => wp_slash( $content ),
			'post_excerpt' => 'Accessible WooCommerce blocks you can try with a keyboard: variation swatches, quick view, a product customizer, a delivery date picker and a wishlist.',
		)
	);
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $page_id );

	if ( cartessia_demo_is_public() ) {
		// Keep whatever page the owner has set as the posts page (renamed or
		// moved); create "Article" only when there is none.
		$blog_id = (int) get_option( 'page_for_posts' );
		if ( ! $blog_id || 'page' !== get_post_type( $blog_id ) ) {
			$blog    = get_page_by_path( 'articles' );
			$blog_id = $blog ? $blog->ID : wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => 'Articles',
					'post_name'   => 'articles',
				)
			);
		}
		update_option( 'page_for_posts', $blog_id );
	}
	return (int) $page_id;
}
