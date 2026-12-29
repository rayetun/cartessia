/**
 * Wishlist Link — Interactivity API view module.
 *
 * Reads the shared wishlist state and announces the count when it changes
 * because of something the shopper did (not when the saved list first loads).
 */

import { store, getElement, getConfig } from '@wordpress/interactivity';
import { registerWishlist } from '../../shared/wishlist-interactivity';

const state = registerWishlist();

store( 'cartessia', {
	callbacks: {
		watchWishlistCount() {
			const { ref } = getElement();
			const count = state.wishlistCount;
			const ready = state.wishlistReady;
			if ( ! ref ) {
				return;
			}
			// Until the saved list has loaded, just remember the number.
			if ( ref.dataset.cartessiaArmed !== '1' ) {
				ref.dataset.cartessiaPrev = String( count );
				if ( ready ) {
					ref.dataset.cartessiaArmed = '1';
				}
				return;
			}
			if ( String( count ) === ref.dataset.cartessiaPrev ) {
				return;
			}
			ref.dataset.cartessiaPrev = String( count );
			// With more than one link on the page (header and footer), only the
			// first speaks, so the change isn't heard twice.
			if ( document.querySelector( '.cartessia-wll' ) !== ref ) {
				return;
			}
			const status = ref.querySelector( '.cartessia-wll__status' );
			const cfg = getConfig( 'cartessia' );
			if ( status && cfg.i18n.wishlistNow ) {
				status.textContent = cfg.i18n.wishlistNow.replace(
					'%s',
					state.wishlistItemsText
				);
			}
		},
	},
} );
