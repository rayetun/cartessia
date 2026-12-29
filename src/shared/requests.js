/**
 * Shared request helpers.
 *
 * Every nonce Cartessia uses is printed into the page's store config. On a
 * page served from a full-page cache those nonces can be a day or more old,
 * and WordPress rejects them. These helpers keep add-to-cart working there:
 *
 * - Store API calls remember the fresh `Nonce` header WooCommerce sends back,
 *   and on a 401/403 fetch a new one and retry once.
 * - admin-ajax calls retry once after asking the server for fresh nonces.
 *
 * The server still checks every nonce; nothing here weakens that check.
 */

import { getConfig } from '@wordpress/interactivity';

let storeNonce = null;
const ajaxNonces = {};

const cfg = () => getConfig( 'cartessia' );

/**
 * Keep the newest Store API nonce from a response.
 *
 * @param {Response} response Fetch response.
 */
function rememberNonce( response ) {
	const fresh = response.headers && response.headers.get( 'Nonce' );
	if ( fresh ) {
		storeNonce = fresh;
	}
}

/**
 * Call the WooCommerce Store API.
 *
 * @param {string} path    Path below wc/store/v1/, e.g. "cart/add-item".
 * @param {Object} options fetch() options. A plain-object `body` is sent as JSON.
 * @return {Promise<Response>} The response.
 */
export async function storeApiFetch( path, options = {} ) {
	const config = cfg();
	const send = async () => {
		const headers = Object.assign( {}, options.headers || {}, {
			Nonce: storeNonce || config.nonce,
		} );
		let body = options.body;
		if ( body && 'object' === typeof body && ! ( body instanceof FormData ) ) {
			headers[ 'Content-Type' ] = 'application/json';
			body = JSON.stringify( body );
		}
		const response = await fetch( config.storeApiRoot + path, {
			...options,
			headers,
			body,
			credentials: 'same-origin',
		} );
		rememberNonce( response );
		return response;
	};

	let response = await send();
	const isWrite = options.method && 'GET' !== options.method;
	if ( isWrite && ( 401 === response.status || 403 === response.status ) ) {
		// A stale nonce from a cached page: ask for the cart (which returns
		// a fresh nonce) and try once more.
		const refresh = await fetch( config.storeApiRoot + 'cart', {
			credentials: 'same-origin',
		} );
		rememberNonce( refresh );
		response = await send();
	}
	return response;
}

/**
 * Ask the server for fresh admin-ajax nonces.
 *
 * @return {Promise<boolean>} Whether fresh nonces arrived.
 */
async function refreshAjaxNonces() {
	const body = new URLSearchParams();
	body.set( 'action', 'cartessia_nonces' );
	try {
		const response = await fetch( cfg().ajaxUrl, {
			method: 'POST',
			body,
			credentials: 'same-origin',
		} );
		const data = await response.json();
		if ( data && data.success && data.data ) {
			Object.assign( ajaxNonces, data.data );
			return true;
		}
	} catch ( e ) {
		// Fall through: the caller reports the original failure.
	}
	return false;
}

/**
 * POST to admin-ajax with a Cartessia nonce, retrying once with a fresh nonce.
 *
 * @param {string} action   The wp_ajax action.
 * @param {string} nonceKey Config key of the nonce, e.g. "deliveryNonce".
 * @param {Object} fields   Other form fields.
 * @return {Promise<Object|null>} Decoded JSON, or null if it wasn't JSON.
 */
export async function ajaxPost( action, nonceKey, fields = {} ) {
	const send = async () => {
		const body = new URLSearchParams();
		body.set( 'action', action );
		body.set( 'nonce', ajaxNonces[ nonceKey ] || cfg()[ nonceKey ] );
		Object.keys( fields ).forEach( ( key ) => {
			if ( undefined !== fields[ key ] && null !== fields[ key ] ) {
				body.set( key, fields[ key ] );
			}
		} );
		return fetch( cfg().ajaxUrl, {
			method: 'POST',
			body,
			credentials: 'same-origin',
		} );
	};

	let response = await send();
	// check_ajax_referer() answers a bad nonce with 403 and "-1".
	if ( 403 === response.status && ( await refreshAjaxNonces() ) ) {
		response = await send();
	}
	try {
		return await response.json();
	} catch ( e ) {
		return null;
	}
}

/**
 * The human-readable message from an error response, as plain text.
 *
 * WooCommerce error messages can contain HTML entities or tags, so they are
 * parsed as text before being placed in a live region.
 *
 * @param {Response} response Failed response.
 * @param {string}   fallback Message to use when none is given.
 * @return {Promise<string>} The message.
 */
export async function errorMessage( response, fallback ) {
	try {
		const data = await response.json();
		if ( data && data.message ) {
			const doc = new window.DOMParser().parseFromString(
				String( data.message ),
				'text/html'
			);
			const text = ( doc.body.textContent || '' ).trim();
			if ( text ) {
				return text;
			}
		}
	} catch ( e ) {
		// Not JSON: use the fallback.
	}
	return fallback;
}

/**
 * Tell cart and mini-cart blocks that the cart changed.
 *
 * WooCommerce's mini cart (block and Interactivity API versions alike) listens
 * for this document event and reloads the cart; classic themes refresh their
 * cart fragments on the jQuery event. WooCommerce's own cart store is private,
 * so the event is the supported way in.
 */
export function notifyCartChanged() {
	document.body.dispatchEvent(
		new CustomEvent( 'wc-blocks_added_to_cart', { bubbles: true } )
	);
	if ( window.jQuery ) {
		window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
	}
}
