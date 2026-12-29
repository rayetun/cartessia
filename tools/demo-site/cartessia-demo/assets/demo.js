/**
 * Cartessia demo site: caption strips, image swap, preset picker, copy button.
 *
 * Nothing here changes how Cartessia's blocks work. The caption strips only
 * observe: they read the focused control's name, role and state, and copy
 * whatever the blocks' own live regions announce. The strips themselves are
 * aria-hidden, so a screen-reader user never hears anything twice.
 */
( function () {
	'use strict';

	const MAX_LINES = 4;

	/* ---------- Accessible name, role and state (a small approximation) ---------- */

	function textOf( el ) {
		return ( el ? el.textContent : '' ).replace( /\s+/g, ' ' ).trim();
	}

	function nameOf( el ) {
		const label = el.getAttribute( 'aria-label' );
		if ( label ) {
			return label.trim();
		}
		const by = el.getAttribute( 'aria-labelledby' );
		if ( by ) {
			return by
				.split( /\s+/ )
				.map( ( id ) => textOf( document.getElementById( id ) ) )
				.join( ' ' )
				.trim();
		}
		if ( el.id ) {
			const forLabel = document.querySelector( 'label[for="' + CSS.escape( el.id ) + '"]' );
			if ( forLabel ) {
				return textOf( forLabel );
			}
		}
		const wrapLabel = el.closest( 'label' );
		if ( wrapLabel ) {
			return textOf( wrapLabel );
		}
		if ( 'SELECT' === el.tagName ) {
			return '';
		}
		// Prefer visible text, but fall back to screen-reader-only text.
		return textOf( el );
	}

	function roleOf( el ) {
		const role = el.getAttribute( 'role' );
		if ( role ) {
			return {
				radio: 'radio button',
				gridcell: '',
				button: 'button',
			}[ role ] ?? role;
		}
		switch ( el.tagName ) {
			case 'A':
				return 'link';
			case 'BUTTON':
				return el.hasAttribute( 'aria-pressed' ) ? 'toggle button' : 'button';
			case 'SELECT':
				return 'combo box';
			case 'TEXTAREA':
				return 'edit text';
			case 'INPUT': {
				const type = ( el.getAttribute( 'type' ) || 'text' ).toLowerCase();
				return (
					{
						checkbox: 'check box',
						radio: 'radio button',
						number: 'spin button',
						submit: 'button',
						button: 'button',
					}[ type ] || 'edit text'
				);
			}
			default:
				return '';
		}
	}

	function stateOf( el ) {
		const parts = [];
		const role = el.getAttribute( 'role' );
		if ( 'radio' === role ) {
			parts.push( 'true' === el.getAttribute( 'aria-checked' ) ? 'checked' : 'not checked' );
			const group = el.closest( '[role="radiogroup"]' );
			if ( group ) {
				const radios = Array.from( group.querySelectorAll( '[role="radio"]' ) );
				parts.push( radios.indexOf( el ) + 1 + ' of ' + radios.length );
			}
		}
		if ( el.hasAttribute( 'aria-pressed' ) ) {
			parts.push( 'true' === el.getAttribute( 'aria-pressed' ) ? 'pressed' : 'not pressed' );
		}
		if ( 'gridcell' === role && 'true' === el.getAttribute( 'aria-selected' ) ) {
			parts.push( 'selected' );
		}
		if ( 'true' === el.getAttribute( 'aria-disabled' ) && 'gridcell' !== role ) {
			parts.push( 'unavailable' );
		}
		if ( 'true' === el.getAttribute( 'aria-expanded' ) ) {
			parts.push( 'expanded' );
		} else if ( 'false' === el.getAttribute( 'aria-expanded' ) ) {
			parts.push( 'collapsed' );
		}
		if ( 'INPUT' === el.tagName || 'TEXTAREA' === el.tagName ) {
			if ( el.value ) {
				parts.push( el.value );
			} else {
				parts.push( 'blank' );
			}
		}
		if ( 'SELECT' === el.tagName && el.selectedOptions[ 0 ] ) {
			parts.push( textOf( el.selectedOptions[ 0 ] ) );
		}
		return parts;
	}

	/** Where focus entered a new group, say the group first, as readers do. */
	function contextOf( el, previous ) {
		const group = el.closest( '[role="radiogroup"], [role="grid"], dialog' );
		if ( ! group || ( previous && group.contains( previous ) ) ) {
			return '';
		}
		if ( 'DIALOG' === group.tagName ) {
			return nameOf( group ) + ', dialog';
		}
		if ( 'grid' === group.getAttribute( 'role' ) ) {
			return nameOf( group ) + ', table';
		}
		return nameOf( group ) + ', grouping';
	}

	function describe( el, previous ) {
		const bits = [];
		const ctx = contextOf( el, previous );
		if ( ctx ) {
			bits.push( ctx );
		}
		const name = nameOf( el );
		const role = roleOf( el );
		if ( name ) {
			bits.push( name );
		}
		if ( role ) {
			bits.push( role );
		}
		return bits.concat( stateOf( el ) ).filter( Boolean ).join( ', ' );
	}

	/* ---------- Caption strips ---------- */

	function say( readout, text, live ) {
		if ( ! readout || ! text ) {
			return;
		}
		const list = readout.querySelector( '.cd-readout__lines' );
		const hint = list.querySelector( '.cd-readout__hint' );
		if ( hint ) {
			hint.remove();
		}
		const last = list.lastElementChild;
		if ( last && last.textContent === text ) {
			return;
		}
		const li = document.createElement( 'li' );
		li.textContent = text;
		if ( live ) {
			li.className = 'is-live';
		}
		list.append( li );
		while ( list.children.length > MAX_LINES ) {
			list.firstElementChild.remove();
		}
	}

	function setUpStage( stage ) {
		const readout = stage.querySelector( '[data-cd-readout]' );
		if ( ! readout ) {
			return;
		}
		let previous = null;

		stage.addEventListener( 'focusin', ( event ) => {
			const el = event.target;
			if ( readout.contains( el ) ) {
				return;
			}
			say( readout, describe( el, previous ), false );
			previous = el;
		} );

		// State changes on the focused control (a toggle pressed, a radio
		// chosen with the mouse) are spoken by screen readers too.
		stage.addEventListener( 'click', ( event ) => {
			const el = event.target.closest( '[aria-pressed], [role="radio"]' );
			if ( el && stage.contains( el ) ) {
				window.setTimeout( () => say( readout, describe( el, el ), false ), 60 );
			}
		} );

		// Mirror every live region inside the stage, dialogs included.
		const regions = stage.querySelectorAll( '[aria-live], [role="status"], [role="alert"]' );
		regions.forEach( ( region ) => {
			new MutationObserver( () => {
				const text = textOf( region );
				if ( text ) {
					say( readout, text, true );
				}
			} ).observe( region, { childList: true, characterData: true, subtree: true } );
		} );
	}

	/* ---------- Product image follows the colour swatch ---------- */

	function setUpSwap( stage ) {
		const holder = stage.querySelector( '[data-cd-swap]' );
		if ( ! holder ) {
			return;
		}
		let map = {};
		try {
			map = JSON.parse( holder.getAttribute( 'data-cd-swap' ) || '{}' );
		} catch ( e ) {
			return;
		}
		const img = holder.querySelector( 'img' );
		if ( ! img ) {
			return;
		}
		const show = ( value ) => {
			if ( map[ value ] && img.getAttribute( 'src' ) !== map[ value ] ) {
				img.removeAttribute( 'srcset' );
				img.removeAttribute( 'sizes' );
				img.src = map[ value ];
				img.alt = img.alt.replace( /\b(Black|Sky|Sand)\b/, value.charAt( 0 ).toUpperCase() + value.slice( 1 ) );
			}
		};
		new MutationObserver( ( mutations ) => {
			mutations.forEach( ( m ) => {
				const el = m.target;
				if ( 'true' === el.getAttribute( 'aria-checked' ) && el.closest( '[data-cartessia-attr$="pa_color"]' ) ) {
					show( el.getAttribute( 'data-cartessia-value' ) );
				}
			} );
		} ).observe( stage, { attributes: true, attributeFilter: [ 'aria-checked' ], subtree: true } );

		// The hero's real variation form, when WooCommerce picks a colour.
		const form = stage.querySelector( 'form.variations_form' );
		if ( form ) {
			form.addEventListener( 'change', ( event ) => {
				if ( event.target.name && /pa_color$/.test( event.target.name ) ) {
					show( event.target.value );
				}
			} );
		}
	}

	/* ---------- Preset picker for the swatches band ---------- */

	function setUpPresets( group ) {
		const stage = group.closest( '.cd-stage' );
		const radios = Array.from( group.querySelectorAll( '[role="radio"]' ) );
		const choose = ( radio, focus ) => {
			radios.forEach( ( r ) => {
				const on = r === radio;
				r.setAttribute( 'aria-checked', on ? 'true' : 'false' );
				r.tabIndex = on ? 0 : -1;
			} );
			if ( focus ) {
				radio.focus();
			}
			const swatches = stage && stage.querySelector( '.cartessia-swatches' );
			if ( swatches ) {
				swatches.className = swatches.className.replace( /\bis-preset-\S+/, 'is-preset-' + radio.dataset.value );
			}
		};
		radios.forEach( ( radio, index ) => {
			radio.addEventListener( 'click', () => choose( radio, false ) );
			radio.addEventListener( 'keydown', ( event ) => {
				let next = null;
				if ( 'ArrowRight' === event.key || 'ArrowDown' === event.key ) {
					next = radios[ ( index + 1 ) % radios.length ];
				} else if ( 'ArrowLeft' === event.key || 'ArrowUp' === event.key ) {
					next = radios[ ( index - 1 + radios.length ) % radios.length ];
				} else if ( ' ' === event.key || 'Enter' === event.key ) {
					event.preventDefault();
					choose( radio, false );
					return;
				}
				if ( next ) {
					event.preventDefault();
					choose( next, true );
				}
			} );
		} );
	}

	/* ---------- Copy the install command ---------- */

	function setUpCopy( button ) {
		const source = document.getElementById( button.dataset.cdCopy );
		const status = button.parentElement.querySelector( '[data-cd-copy-status]' );
		button.addEventListener( 'click', async () => {
			try {
				await navigator.clipboard.writeText( textOf( source ) );
				button.textContent = 'Copied';
				if ( status ) {
					status.textContent = 'Command copied to the clipboard.';
				}
			} catch ( e ) {
				// Clipboard blocked: select the text so it can be copied by hand.
				const range = document.createRange();
				range.selectNodeContents( source );
				const selection = window.getSelection();
				selection.removeAllRanges();
				selection.addRange( range );
				if ( status ) {
					status.textContent = 'Command selected. Press Control C or Command C to copy it.';
				}
			}
			window.setTimeout( () => {
				button.textContent = 'Copy command';
			}, 2500 );
		} );
	}

	/* ---------- "On this page": mark the section being read ---------- */

	function setUpToc( toc ) {
		const links = Array.from( toc.querySelectorAll( 'a[href^="#"]' ) );
		const targets = links
			.map( ( a ) => document.getElementById( decodeURIComponent( a.hash.slice( 1 ) ) ) )
			.filter( Boolean );
		if ( ! targets.length || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		const mark = ( id ) => {
			links.forEach( ( a ) => {
				if ( a.hash.slice( 1 ) === id ) {
					a.setAttribute( 'aria-current', 'true' );
				} else {
					a.removeAttribute( 'aria-current' );
				}
			} );
		};
		// The current section is the last heading that has passed the top third.
		const update = () => {
			const line = window.innerHeight / 3;
			let current = null;
			targets.forEach( ( h ) => {
				if ( h.getBoundingClientRect().top <= line ) {
					current = h;
				}
			} );
			mark( current ? current.id : '' );
		};
		const observer = new IntersectionObserver( update, { rootMargin: '0px 0px -66% 0px' } );
		targets.forEach( ( h ) => observer.observe( h ) );
		update();
	}

	function init() {
		document.querySelectorAll( '.cd-stage' ).forEach( ( stage ) => {
			setUpStage( stage );
			setUpSwap( stage );
		} );
		document.querySelectorAll( '[data-cd-presets]' ).forEach( setUpPresets );
		document.querySelectorAll( '[data-cd-copy]' ).forEach( setUpCopy );
		document.querySelectorAll( '.cd-toc' ).forEach( setUpToc );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
