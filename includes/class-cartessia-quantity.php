<?php
/**
 * Quantity selector shared by Quick View, the Customizer and the Delivery Date
 * Picker.
 *
 * A11y contract (WCAG 2.2 AA):
 * - The value holder is a native <input type="number"> with a real <label>, so
 *   typing, arrow keys and screen readers work without any script.
 * - The − and + buttons have text names ("Decrease quantity", "Increase
 *   quantity") and announce the new value through a polite live region, because
 *   a value changed by a separate button is not announced on its own.
 * - The buttons are aria-disabled (not removed) at the limits, so focus is not
 *   lost when the value reaches the minimum or maximum.
 *
 * The server clamps the requested quantity again; WooCommerce still checks stock
 * when the item is added.
 *
 * @package Cartessia
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the quantity control and reads it back from a request.
 */
final class Cartessia_Quantity {

	/**
	 * Largest quantity a shopper may pick for a product (0 = no limit).
	 *
	 * @param WC_Product $product Product (or variable parent).
	 * @return int
	 */
	public static function max_for( $product ) {
		$max = (int) $product->get_max_purchase_quantity();
		return $max > 0 ? $max : 0;
	}

	/**
	 * Whether the control should show for a product at all.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public static function applies_to( $product ) {
		return $product instanceof WC_Product && ! $product->is_sold_individually() && 1 !== self::max_for( $product );
	}

	/**
	 * Print the quantity control.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $uid     Unique prefix for IDs.
	 * @return void
	 */
	public static function render( $product, $uid ) {
		if ( ! self::applies_to( $product ) ) {
			return;
		}
		$id  = $uid . '-qty';
		$max = self::max_for( $product );
		?>
		<div class="cartessia-qty">
			<label class="cartessia-qty__label" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Quantity', 'cartessia' ); ?></label>
			<div class="cartessia-qty__control">
				<button type="button" class="cartessia-qty__step" data-cartessia-step="-1" aria-controls="<?php echo esc_attr( $id ); ?>" aria-disabled="true" data-wp-on--click="actions.quantityStep">
					<span class="screen-reader-text"><?php esc_html_e( 'Decrease quantity', 'cartessia' ); ?></span><span aria-hidden="true">&minus;</span>
				</button>
				<input
					type="number"
					class="cartessia-qty__input"
					id="<?php echo esc_attr( $id ); ?>"
					value="1"
					min="1"
					<?php if ( $max > 0 ) : ?>
						max="<?php echo esc_attr( (string) $max ); ?>"
					<?php endif; ?>
					step="1"
					inputmode="numeric"
					data-wp-on--change="actions.quantityInput"
				/>
				<button type="button" class="cartessia-qty__step" data-cartessia-step="1" aria-controls="<?php echo esc_attr( $id ); ?>" data-wp-on--click="actions.quantityStep">
					<span class="screen-reader-text"><?php esc_html_e( 'Increase quantity', 'cartessia' ); ?></span><span aria-hidden="true">+</span>
				</button>
			</div>
			<span class="cartessia-qty__status screen-reader-text" role="status" aria-live="polite"></span>
		</div>
		<?php
	}

	/**
	 * Read and clamp the posted quantity for a product.
	 *
	 * Called from AJAX handlers that have already verified their nonce.
	 *
	 * @param WC_Product $product Product being added.
	 * @return int At least 1, at most the product's purchase limit.
	 */
	public static function from_request( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the calling handler verified its nonce.
		$quantity = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 1;
		$quantity = max( 1, $quantity );
		if ( $product->is_sold_individually() ) {
			return 1;
		}
		$max = self::max_for( $product );
		return $max > 0 ? min( $quantity, $max ) : $quantity;
	}
}
