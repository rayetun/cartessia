/**
 * Live Product Customizer — Interactivity API view module.
 *
 * Computes the running total as the shopper types custom text or picks a priced
 * option, updates it visually, and announces it through a polite live region —
 * the dynamic-price announcement most add-on plugins miss. Adds to the cart with
 * the custom data through a signed admin-ajax request (prices are recomputed
 * server-side from the signed config).
 */

import { store, getElement, getContext, getConfig } from '@wordpress/interactivity';
import { ajaxPost, notifyCartChanged } from '../../shared/requests';
import { registerQuantityActions, readQuantity } from '../../shared/quantity';
import {
	readChosenVariation,
	watchProductForm,
	variationFields,
	focusFirstChoice,
} from '../../shared/product-form';

registerQuantityActions();

/**
 * Format a number as a WooCommerce-style price string.
 *
 * @param {number} amount   The amount.
 * @param {Object} currency Currency format from the shared config.
 * @return {string} Formatted price.
 */
function formatPrice( amount, currency ) {
	const negative = amount < 0;
	const abs = Math.abs( amount );
	const fixed = abs.toFixed( currency.decimals );
	const parts = fixed.split( '.' );
	parts[ 0 ] = parts[ 0 ].replace(
		/\B(?=(\d{3})+(?!\d))/g,
		currency.thousandSep
	);
	const num =
		parts.length > 1 ? parts[ 0 ] + currency.decimalSep + parts[ 1 ] : parts[ 0 ];
	const sym = currency.symbol;
	let out;
	switch ( currency.position ) {
		case 'right':
			out = num + sym;
			break;
		case 'right_space':
			out = num + ' ' + sym;
			break;
		case 'left_space':
			out = sym + ' ' + num;
			break;
		default:
			out = sym + num;
	}
	return ( negative ? '-' : '' ) + out;
}

/**
 * Recompute the running total into the block context and announce it.
 *
 * @param {Object} context The block context.
 */
function recompute( context ) {
	const cfg = getConfig( 'cartessia' );
	// A variable product with no variation chosen yet shows its price range.
	if ( ! context.hasBase ) {
		context.totalText = context.rangeText;
		return;
	}
	const total =
		context.base +
		( context.textActive ? context.textPrice : 0 ) +
		context.optionPrice;
	context.totalText = formatPrice( total, cfg.currency );
	context.announce = cfg.i18n.totalIs.replace( '%s', context.totalText );
}

/**
 * Update option radio selection within its group.
 *
 * @param {HTMLElement} radio Chosen option button.
 * @return {HTMLElement|null} The group.
 */
function markOption( radio ) {
	const group = radio.closest( '[role="radiogroup"]' );
	if ( ! group ) {
		return null;
	}
	group.querySelectorAll( '[role="radio"]' ).forEach( ( node ) => {
		const chosen = node === radio;
		node.setAttribute( 'aria-checked', chosen ? 'true' : 'false' );
		node.setAttribute( 'tabindex', chosen ? '0' : '-1' );
	} );
	return group;
}

/**
 * Find a sibling option at an offset, wrapping around.
 *
 * @param {HTMLElement} current Current option.
 * @param {number}      delta   +1 or -1.
 * @return {HTMLElement|null}
 */
function siblingOption( current, delta ) {
	const group = current.closest( '[role="radiogroup"]' );
	if ( ! group ) {
		return null;
	}
	const radios = Array.from( group.querySelectorAll( '[role="radio"]' ) );
	const index = radios.indexOf( current );
	if ( index === -1 ) {
		return null;
	}
	return radios[ ( index + delta + radios.length ) % radios.length ];
}

/**
 * Apply an option button's price/index to context and recompute.
 *
 * @param {HTMLElement} radio   The option.
 * @param {Object}      context Block context.
 */
function applyOption( radio, context ) {
	markOption( radio );
	context.optionPrice = parseFloat( radio.getAttribute( 'data-cartessia-price' ) ) || 0;
	context.optionIndex = parseInt( radio.getAttribute( 'data-cartessia-index' ), 10 );
	recompute( context );
}

/**
 * The product's variations, from the block's data attribute.
 *
 * @param {HTMLElement} wrapper Block wrapper.
 * @return {Array} Variations.
 */
function variationsOf( wrapper ) {
	try {
		return JSON.parse(
			wrapper.getAttribute( 'data-cartessia-variations' ) || '[]'
		);
	} catch ( e ) {
		return [];
	}
}

/**
 * The Delivery Date Picker for the same product on this page, if any.
 *
 * @param {string} productId Product ID.
 * @return {HTMLElement|null} Its wrapper.
 */
function deliveryFor( productId ) {
	return document.querySelector(
		`.cartessia-dp[data-cartessia-product="${ productId }"]`
	);
}

store( 'cartessia', {
	callbacks: {
		initCustomizer() {
			const { ref } = getElement();
			const context = getContext();
			if ( 'variable' !== ref.getAttribute( 'data-cartessia-type' ) ) {
				return;
			}
			const productId = ref.getAttribute( 'data-cartessia-product' );
			const variations = variationsOf( ref );
			const update = () => {
				const { variation } = readChosenVariation( productId, variations );
				const had = context.hasBase ? context.base : null;
				if ( variation ) {
					context.hasBase = true;
					context.base = Number( variation.price ) || 0;
				} else {
					context.hasBase = false;
				}
				// Say the total only when the shopper's choice changed it.
				if ( context.hasBase && had !== context.base ) {
					recompute( context );
				} else if ( ! context.hasBase ) {
					recompute( context );
				}
			};
			if ( watchProductForm( productId, update ) ) {
				update();
				context.announce = '';
			}
		},
	},
	actions: {
		onCustomizerText( event ) {
			const context = getContext();
			context.textActive = event.target.value.trim().length > 0;
			recompute( context );
		},
		selectCustomizerOption() {
			const { ref } = getElement();
			applyOption( ref, getContext() );
		},
		customizerOptionKeydown( event ) {
			const { ref } = getElement();
			const context = getContext();
			let target = null;

			switch ( event.key ) {
				case 'ArrowRight':
				case 'ArrowDown':
					target = siblingOption( ref, 1 );
					break;
				case 'ArrowLeft':
				case 'ArrowUp':
					target = siblingOption( ref, -1 );
					break;
				case ' ':
				case 'Enter':
					event.preventDefault();
					applyOption( ref, context );
					return;
				default:
					return;
			}

			if ( target ) {
				event.preventDefault();
				applyOption( target, context );
				target.focus();
			}
		},
		async customizerAddToCart() {
			const { ref } = getElement();
			const context = getContext();
			const cfg = getConfig( 'cartessia' );
			const wrapper = ref.closest( '.cartessia-cz' );
			if ( ! wrapper ) {
				return;
			}

			const textField = wrapper.querySelector( '.cartessia-cz__text' );
			const productId = wrapper.getAttribute( 'data-cartessia-product' );

			// A variable product needs a variation chosen in the product form.
			let chosen = null;
			if ( 'variable' === wrapper.getAttribute( 'data-cartessia-type' ) ) {
				chosen = readChosenVariation( productId, variationsOf( wrapper ) );
				if ( ! chosen.variation ) {
					context.announce = cfg.i18n.selectOptions;
					focusFirstChoice( chosen.form, productId );
					return;
				}
			}

			// With a Delivery Date Picker for this product, send its date too.
			let delivery = {};
			const picker = deliveryFor( productId );
			if ( picker ) {
				const native = picker.querySelector( '.cartessia-dp__native' );
				if ( ! native || ! native.value ) {
					context.announce = cfg.i18n.chooseDateFirst;
					// The calendar's current day, else the popover button, else
					// the native date field (whichever is shown).
					const focusable = [
						'td[tabindex="0"]',
						'.cartessia-dp__toggle',
						'.cartessia-dp__native',
					]
						.map( ( selector ) => picker.querySelector( selector ) )
						.find(
							( node ) =>
								node && ! node.hidden && null !== node.offsetParent
						);
					if ( focusable ) {
						focusable.focus();
					}
					return;
				}
				delivery = {
					delivery_rules: picker.getAttribute( 'data-cartessia-rules' ),
					delivery_sig: picker.getAttribute( 'data-cartessia-sig' ),
					delivery_date: native.value,
				};
			}

			try {
				const data = await ajaxPost( 'cartessia_add_custom', 'customizerNonce', {
					...variationFields( chosen ),
					...delivery,
					product_id: wrapper.getAttribute( 'data-cartessia-product' ),
					config: wrapper.getAttribute( 'data-cartessia-config' ),
					sig: wrapper.getAttribute( 'data-cartessia-sig' ),
					text: textField ? textField.value : '',
					option: String( context.optionIndex ),
					quantity: String( readQuantity( wrapper ) ),
				} );
				if ( data && data.success ) {
					context.announce = data.data.message;
					notifyCartChanged();
				} else {
					context.announce =
						( data && data.data && data.data.message ) ||
						cfg.i18n.addToCartError;
				}
			} catch ( e ) {
				context.announce = cfg.i18n.addToCartError;
			}
		},
	},
} );
