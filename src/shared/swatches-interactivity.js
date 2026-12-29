/**
 * Shared swatch interactivity.
 *
 * Registers the swatch radio-group behaviour into the shared "cartessia" store.
 * Imported by both the Swatches block and the Quick View block, so swatches
 * behave identically on a product page and inside a Quick View dialog.
 */

import { store, getElement, getContext, getConfig } from '@wordpress/interactivity';

/**
 * Update selection state within a group without touching the native <select>.
 *
 * @param {HTMLElement} radio The chosen role="radio" button.
 * @return {HTMLElement|null} The group element, or null.
 */
function markChecked( radio ) {
	const group = radio.closest( '[role="radiogroup"]' );
	if ( ! group ) {
		return null;
	}

	const radios = Array.from( group.querySelectorAll( '[role="radio"]' ) );
	radios.forEach( ( node ) => {
		const isChosen = node === radio;
		node.setAttribute( 'aria-checked', isChosen ? 'true' : 'false' );
		node.setAttribute( 'tabindex', isChosen ? '0' : '-1' );
	} );

	return group;
}

/**
 * Find the native WooCommerce variation <select> that a swatch group drives.
 *
 * Looks only inside the variation form of the same product, so a Quick View
 * dialog on a product page (or two products on one page) never drives the
 * wrong dropdown. Swatches inside a dialog drive no select at all: the dialog
 * reads its own selection when adding to the cart.
 *
 * @param {HTMLElement} group The radiogroup (carries data-cartessia-attr).
 * @return {HTMLSelectElement|null} The select, or null.
 */
function findNativeSelect( group ) {
	const attrName = group.getAttribute( 'data-cartessia-attr' );
	if (
		! attrName ||
		group.closest( 'dialog' ) ||
		group.closest( '[data-cartessia-card]' )
	) {
		return null;
	}
	const selector = 'select[name="' + CSS.escape( attrName ) + '"]';
	const root = group.closest( '[data-cartessia-product]' );
	const productId = root ? root.getAttribute( 'data-cartessia-product' ) : '';
	if ( productId ) {
		const form = document.querySelector(
			'form.variations_form[data-product_id="' + CSS.escape( productId ) + '"]'
		);
		if ( form ) {
			return form.querySelector( selector );
		}
	}
	const nearby = group.closest( 'form.variations_form' );
	return nearby ? nearby.querySelector( selector ) : null;
}

/**
 * Drive WooCommerce's native variation <select> from the swatch selection.
 *
 * @param {HTMLElement} group The radiogroup (carries data-cartessia-attr).
 * @param {HTMLElement} radio The chosen radio (carries data-cartessia-value).
 */
function mirrorToNativeSelect( group, radio ) {
	const select = findNativeSelect( group );
	if ( ! select ) {
		return;
	}

	select.value = radio.getAttribute( 'data-cartessia-value' );
	select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
}

/**
 * The "<name>, selected" announcement, translated.
 *
 * @param {HTMLElement} radio The chosen radio.
 * @return {string} Announcement text, or '' when the radio has no name.
 */
function selectedText( radio ) {
	const label = radio.textContent.trim();
	if ( ! label ) {
		return '';
	}
	const i18n = ( getConfig( 'cartessia' ) || {} ).i18n || {};
	return ( i18n.swatchSelected || '%s, selected' ).replace( '%s', label );
}

/**
 * Announce in this swatch set's own live region (one per instance, so two
 * swatch sets on a page don't both speak).
 *
 * @param {string} text Announcement.
 */
function announce( text ) {
	const context = getContext();
	if ( context && text ) {
		context.announcement = text;
	}
}

/**
 * On a product card: show the chosen variation's image and point the card's
 * links at the product page with that option already chosen.
 *
 * @param {HTMLElement} root  The card swatches (carries data-cartessia-card).
 * @param {HTMLElement} group The radiogroup.
 * @param {HTMLElement} radio The chosen radio.
 */
function updateCard( root, group, radio ) {
	const card =
		root.closest(
			'.wc-block-product, li.product, .wp-block-post, .product, li'
		) || root.parentElement;
	if ( ! card ) {
		return;
	}
	const value = radio.getAttribute( 'data-cartessia-value' );
	const attr = group.getAttribute( 'data-cartessia-attr' );

	let images = {};
	try {
		images = JSON.parse( root.getAttribute( 'data-cartessia-images' ) || '{}' );
	} catch ( e ) {
		images = {};
	}
	const img = card.querySelector( 'img' );
	if ( img ) {
		if ( ! img.dataset.cartessiaSrc ) {
			img.dataset.cartessiaSrc = img.getAttribute( 'src' ) || '';
			img.dataset.cartessiaSrcset = img.getAttribute( 'srcset' ) || '';
		}
		const chosen = images[ value ];
		img.setAttribute( 'src', chosen ? chosen.src : img.dataset.cartessiaSrc );
		const srcset = chosen ? chosen.srcset : img.dataset.cartessiaSrcset;
		if ( srcset ) {
			img.setAttribute( 'srcset', srcset );
		} else {
			img.removeAttribute( 'srcset' );
		}
	}

	const base = root.getAttribute( 'data-cartessia-link' );
	if ( base && attr ) {
		card.querySelectorAll( 'a[href]' ).forEach( ( link ) => {
			let url;
			try {
				url = new URL( link.href, window.location.href );
			} catch ( e ) {
				return;
			}
			const target = new URL( base, window.location.href );
			if ( url.origin + url.pathname !== target.origin + target.pathname ) {
				return;
			}
			url.searchParams.set( attr, value );
			link.href = url.toString();
		} );
	}
}

/**
 * Select a swatch from user action: update state and drive the native select
 * (or, on a product card, the card's image and links).
 *
 * @param {HTMLElement} radio The chosen role="radio" button.
 */
function selectRadio( radio ) {
	const group = markChecked( radio );
	if ( ! group ) {
		return;
	}
	const card = group.closest( '[data-cartessia-card]' );
	if ( card ) {
		updateCard( card, group, radio );
		return;
	}
	mirrorToNativeSelect( group, radio );
}

/**
 * Find the radio at a given offset within its group, wrapping around.
 *
 * @param {HTMLElement} current The current radio.
 * @param {number}      delta   +1 (next) or -1 (previous).
 * @return {HTMLElement|null} The target radio.
 */
function siblingRadio( current, delta ) {
	const group = current.closest( '[role="radiogroup"]' );
	if ( ! group ) {
		return null;
	}
	const radios = Array.from( group.querySelectorAll( '[role="radio"]' ) );
	const index = radios.indexOf( current );
	if ( index === -1 ) {
		return null;
	}
	const next = ( index + delta + radios.length ) % radios.length;
	return radios[ next ];
}

let registered = false;

/**
 * Register swatch state, callbacks, and actions on the shared store (once).
 */
export function registerSwatchActions() {
	if ( registered ) {
		return;
	}
	registered = true;

	store( 'cartessia', {
		callbacks: {
			/**
			 * On hydration: hide the native variation dropdowns the swatches now
			 * drive, and reflect any value WooCommerce has preselected. With no
			 * JavaScript this never runs, so the dropdowns stay usable.
			 */
			initSwatches() {
				const { ref } = getElement();
				const groups = ref.querySelectorAll( '[role="radiogroup"]' );

				groups.forEach( ( group ) => {
					const select = findNativeSelect( group );
					if ( ! select ) {
						return;
					}

					const row = select.closest( 'tr' );
					if ( row ) {
						row.hidden = true;
					} else {
						select.style.display = 'none';
					}

					if ( select.value ) {
						const chosen = group.querySelector(
							'[data-cartessia-value="' +
								CSS.escape( select.value ) +
								'"]'
						);
						if ( chosen ) {
							markChecked( chosen );
						}
					}
				} );
			},
		},
		actions: {
			selectSwatch() {
				const { ref } = getElement();
				selectRadio( ref );
				announce( selectedText( ref ) );
			},
			onKeydown( event ) {
				const { ref } = getElement();
				let target = null;

				switch ( event.key ) {
					case 'ArrowRight':
					case 'ArrowDown':
						target = siblingRadio( ref, 1 );
						break;
					case 'ArrowLeft':
					case 'ArrowUp':
						target = siblingRadio( ref, -1 );
						break;
					case ' ':
					case 'Enter':
						event.preventDefault();
						selectRadio( ref );
						announce( selectedText( ref ) );
						return;
					default:
						return;
				}

				if ( target ) {
					event.preventDefault();
					selectRadio( target );
					target.focus();
					announce( selectedText( target ) );
				}
			},
		},
	} );
}
