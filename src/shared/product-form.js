/**
 * Read the variation a shopper has chosen in the product's own add-to-cart
 * form, so the Customizer and the Delivery Date Picker can add the right
 * variation.
 *
 * Works with both of WooCommerce's forms:
 * - the classic form (form.variations_form: <select name="attribute_*"> and
 *   input[name="variation_id"]), which Cartessia's swatches drive;
 * - the "Add to Cart + Options" block, which keeps hidden
 *   input[name="attribute_*"] and input[name="variation_id"] in step with its
 *   attribute buttons for exactly this kind of use.
 */

/**
 * The add-to-cart form for a product on this page.
 *
 * @param {number|string} productId Product ID.
 * @return {HTMLFormElement|null} The form, or null.
 */
export function findProductForm( productId ) {
	const id = String( productId );
	const forms = document.querySelectorAll( 'form' );
	for ( const form of forms ) {
		if ( form.closest( 'dialog' ) ) {
			continue;
		}
		if (
			form.getAttribute( 'data-product_id' ) === id ||
			form.querySelector(
				`input[name="product_id"][value="${ id }"], input[name="add-to-cart"][value="${ id }"], button[name="add-to-cart"][value="${ id }"]`
			)
		) {
			return form;
		}
	}
	return null;
}

/**
 * Attribute values chosen in a form, keyed "attribute_pa_color" etc.
 *
 * @param {HTMLFormElement} form The form.
 * @return {Object<string,string>} Chosen values ('' when not chosen yet).
 */
function chosenAttributes( form ) {
	const out = {};
	form.querySelectorAll( '[name^="attribute_"]' ).forEach( ( field ) => {
		out[ field.name ] = field.value || '';
	} );
	return out;
}

/**
 * The chosen variation for a variable product.
 *
 * Matches the chosen attribute values against the product's variations (from
 * Cartessia's own map), so it works even before WooCommerce has filled in its
 * variation_id field.
 *
 * @param {number|string} productId  Product ID.
 * @param {Array}         variations [{ id, attributes, price }].
 * @return {{ variation: Object|null, attributes: Object, complete: boolean, form: HTMLFormElement|null }}
 *   Result.
 */
export function readChosenVariation( productId, variations ) {
	const form = findProductForm( productId );
	if ( ! form ) {
		return { variation: null, attributes: {}, complete: false, form: null };
	}
	const attributes = chosenAttributes( form );
	const names = Object.keys( attributes );
	const complete = names.length > 0 && names.every( ( n ) => attributes[ n ] );
	if ( ! complete ) {
		return { variation: null, attributes, complete: false, form };
	}
	const variation =
		( variations || [] ).find( ( candidate ) =>
			names.every( ( name ) => {
				const value = candidate.attributes[ name ];
				return value === '' || value === undefined || value === attributes[ name ];
			} )
		) || null;
	return { variation, attributes, complete: true, form };
}

/**
 * Call back whenever the shopper may have changed the chosen variation.
 *
 * Neither form fires a native event when its hidden fields update, so this
 * listens for the shopper's own clicks, key presses and changes inside the
 * form and re-reads after the form's scripts have run.
 *
 * @param {number|string} productId Product ID.
 * @param {Function}      callback  Called with no arguments.
 * @return {boolean} Whether a form was found to watch.
 */
export function watchProductForm( productId, callback ) {
	const form = findProductForm( productId );
	if ( ! form ) {
		return false;
	}
	let queued = false;
	const later = () => {
		if ( queued ) {
			return;
		}
		queued = true;
		window.setTimeout( () => {
			queued = false;
			callback();
		}, 50 );
	};
	[ 'change', 'click', 'keyup' ].forEach( ( type ) =>
		form.addEventListener( type, later )
	);
	// A "Clear" link outside the selects, or a reset, also changes the choice.
	form.addEventListener( 'reset', later );
	return true;
}

/**
 * Form fields for a chosen variation, ready for ajaxPost().
 *
 * @param {{ variation: Object|null, attributes: Object }} chosen readChosenVariation() result.
 * @return {Object<string,string>} variation_id plus attributes[...] fields.
 */
export function variationFields( chosen ) {
	const fields = {};
	if ( ! chosen || ! chosen.variation ) {
		return fields;
	}
	fields.variation_id = String( chosen.variation.id );
	Object.keys( chosen.attributes ).forEach( ( name ) => {
		fields[ `attributes[${ name }]` ] = chosen.attributes[ name ];
	} );
	return fields;
}

/**
 * Move focus to the first choice for a product, so a shopper told to "choose
 * an option first" lands where they can: Cartessia's swatches for it (which
 * sit just before the form), else the form's first visible choice.
 *
 * @param {HTMLFormElement|null} form      The product form.
 * @param {string}               productId Product ID.
 */
export function focusFirstChoice( form, productId ) {
	const swatch = productId
		? document.querySelector(
				`.cartessia-swatches[data-cartessia-product="${ productId }"]:not(.is-card) [role="radio"][tabindex="0"]`
		  )
		: null;
	if ( swatch && ! swatch.closest( 'dialog' ) ) {
		swatch.focus();
		return;
	}
	if ( ! form ) {
		return;
	}
	const target = Array.from(
		form.querySelectorAll(
			'select[name^="attribute_"], [role="radio"][tabindex="0"], button:not([type="submit"]), input:not([type="hidden"])'
		)
	).find( ( node ) => ! node.closest( '[hidden]' ) && node.offsetParent !== null );
	if ( target ) {
		target.focus();
	}
}
