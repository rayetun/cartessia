/**
 * Quantity selector shared by Quick View, the Customizer and the Delivery Date
 * Picker (markup: Cartessia_Quantity::markup()).
 *
 * The native number input holds the value. The − / + buttons step it, keep it
 * inside min/max, mark themselves aria-disabled at the limits and announce the
 * new value, which a screen reader would not otherwise hear.
 */

import { store, getElement, getConfig } from '@wordpress/interactivity';

/**
 * Limits of a quantity input.
 *
 * @param {HTMLInputElement} input The input.
 * @return {{min: number, max: number}} max is Infinity when unlimited.
 */
function limits( input ) {
	const min = Math.max( 1, parseInt( input.min, 10 ) || 1 );
	const max = parseInt( input.max, 10 );
	return { min, max: max > 0 ? max : Infinity };
}

/**
 * Clamp a value into the input's limits.
 *
 * @param {HTMLInputElement} input The input.
 * @param {number}           value Wanted value.
 * @return {number} Clamped whole number.
 */
function clamp( input, value ) {
	const { min, max } = limits( input );
	const n = Number.isFinite( value ) ? Math.round( value ) : min;
	return Math.min( max, Math.max( min, n ) );
}

/**
 * Write a value and refresh the step buttons' disabled state.
 *
 * @param {HTMLElement} control The .cartessia-qty wrapper.
 * @param {number}      value   New value (already clamped).
 */
function setValue( control, value ) {
	const input = control.querySelector( '.cartessia-qty__input' );
	if ( ! input ) {
		return;
	}
	input.value = String( value );
	const { min, max } = limits( input );
	control.querySelectorAll( '.cartessia-qty__step' ).forEach( ( button ) => {
		const step = parseInt( button.getAttribute( 'data-cartessia-step' ), 10 );
		const atLimit = step < 0 ? value <= min : value >= max;
		if ( atLimit ) {
			button.setAttribute( 'aria-disabled', 'true' );
		} else {
			button.removeAttribute( 'aria-disabled' );
		}
	} );
}

/**
 * Announce the current value through the control's own live region.
 *
 * @param {HTMLElement} control The .cartessia-qty wrapper.
 * @param {number}      value   Value to announce.
 */
function announce( control, value ) {
	const status = control.querySelector( '.cartessia-qty__status' );
	if ( ! status ) {
		return;
	}
	const cfg = getConfig( 'cartessia' );
	const template = ( cfg.i18n && cfg.i18n.quantityIs ) || '%d';
	status.textContent = template.replace( '%d', String( value ) );
}

/**
 * The quantity chosen inside a block, or 1 when it has no quantity control.
 *
 * @param {HTMLElement} container Block wrapper or dialog.
 * @return {number} A whole number of at least 1.
 */
export function readQuantity( container ) {
	const input =
		container && container.querySelector( '.cartessia-qty__input' );
	if ( ! input ) {
		return 1;
	}
	const value = clamp( input, parseFloat( input.value ) );
	const control = input.closest( '.cartessia-qty' );
	if ( control ) {
		setValue( control, value );
	}
	return value;
}

/**
 * Register the quantity actions on the shared `cartessia` store.
 */
export function registerQuantityActions() {
	store( 'cartessia', {
		actions: {
			quantityStep() {
				const { ref } = getElement();
				const control = ref.closest( '.cartessia-qty' );
				const input =
					control && control.querySelector( '.cartessia-qty__input' );
				if ( ! input || ref.getAttribute( 'aria-disabled' ) === 'true' ) {
					return;
				}
				const step = parseInt( ref.getAttribute( 'data-cartessia-step' ), 10 ) || 0;
				const current = clamp( input, parseFloat( input.value ) );
				const next = clamp( input, current + step );
				setValue( control, next );
				announce( control, next );
			},
			quantityInput() {
				const { ref } = getElement();
				const control = ref.closest( '.cartessia-qty' );
				if ( ! control ) {
					return;
				}
				// Typing is heard as it happens; only fix the value and buttons.
				setValue( control, clamp( ref, parseFloat( ref.value ) ) );
			},
		},
	} );
}
