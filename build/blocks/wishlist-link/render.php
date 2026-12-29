<?php
/**
 * Wishlist Link — block render.
 *
 * A11y contract (WCAG 2.2 AA):
 * - A real link to the wishlist page. Its accessible name always includes the
 *   count ("Wishlist (3 items)"), so the number is not only visual.
 * - The heart icon is decorative; for the icon presets the word "Wishlist" is
 *   visually hidden but still part of the name.
 * - When the count changes after the shopper adds or removes a product, a polite
 *   live region beside the link says the new count. Loading the saved list on
 *   page load is not announced.
 * - aria-current="page" marks the link while on the wishlist page itself.
 * - The count is filled in client-side, so a cached page never shows another
 *   shopper's number.
 *
 * @package Cartessia
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner blocks markup (unused).
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cartessia_page_id = Cartessia_Wishlist::page_id( isset( $attributes['pageId'] ) ? (int) $attributes['pageId'] : 0 );
if ( ! $cartessia_page_id ) {
	return '';
}

$cartessia_allowed_presets = array( 'icon', 'icon-count', 'text' );
$cartessia_preset          = isset( $attributes['preset'] ) ? sanitize_key( $attributes['preset'] ) : 'icon-count';
if ( ! in_array( $cartessia_preset, $cartessia_allowed_presets, true ) ) {
	$cartessia_preset = 'icon-count';
}
$cartessia_label      = ! empty( $attributes['label'] ) ? $attributes['label'] : __( 'Wishlist', 'cartessia' );
$cartessia_show_icon  = 'text' !== $cartessia_preset;
$cartessia_show_count = 'icon' !== $cartessia_preset;
$cartessia_is_current = is_page( $cartessia_page_id );

$cartessia_wrapper = get_block_wrapper_attributes(
	array(
		'class'               => 'cartessia-wll is-preset-' . $cartessia_preset,
		'data-wp-interactive' => 'cartessia',
	)
);
?>
<div <?php echo wp_kses_data( $cartessia_wrapper ); ?> data-wp-watch="callbacks.watchWishlistCount">
	<a
		class="cartessia-wll__link"
		href="<?php echo esc_url( get_permalink( $cartessia_page_id ) ); ?>"
		<?php if ( $cartessia_is_current ) : ?>
			aria-current="page"
		<?php endif; ?>
	>
		<?php if ( $cartessia_show_icon ) : ?>
			<span class="cartessia-wll__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="22" height="22" focusable="false" aria-hidden="true"><path d="M12 20.7 4.1 12.9a4.6 4.6 0 0 1 0-6.5 4.6 4.6 0 0 1 6.5 0l1.4 1.4 1.4-1.4a4.6 4.6 0 0 1 6.5 0 4.6 4.6 0 0 1 0 6.5Z"/></svg>
			</span>
		<?php endif; ?>
		<span class="<?php echo esc_attr( $cartessia_show_icon ? 'screen-reader-text' : 'cartessia-wll__label' ); ?>"><?php echo esc_html( $cartessia_label ); ?></span>
		<?php if ( $cartessia_show_count ) : ?>
			<span class="cartessia-wll__count" aria-hidden="true" hidden data-wp-bind--hidden="!state.wishlistCount" data-wp-text="state.wishlistCount">0</span>
		<?php endif; ?>
		<span class="screen-reader-text" data-wp-text="state.wishlistCountName"></span>
	</a>
	<span class="cartessia-wll__status screen-reader-text" role="status" aria-live="polite"></span>
</div>
<?php
