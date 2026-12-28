// Real screenshots of Cartessia running in the local Playground demo store.
// Writes raw-*.png next to this script; frame.html then frames them.
import puppeteer from 'puppeteer-core';
import { mkdirSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const BASE = 'http://127.0.0.1:9400';
const OUT = join( dirname( fileURLToPath( import.meta.url ) ), 'raw' );
mkdirSync( OUT, { recursive: true } );
const only = process.argv.slice( 2 );
const want = ( n ) => ! only.length || only.includes( String( n ) );
const sleep = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );

const browser = await puppeteer.launch( {
	executablePath: 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
	headless: true,
	args: [ '--no-sandbox', '--hide-scrollbars' ],
} );
const page = await browser.newPage();
page.setDefaultTimeout( 300000 );
page.setDefaultNavigationTimeout( 300000 );
await page.setViewport( { width: 1280, height: 800, deviceScaleFactor: 2 } );

const hideAdminBar = () =>
	page.addStyleTag( { content: '#wpadminbar,.wp-block-navigation,.wp-block-woocommerce-breadcrumbs{display:none!important}html{margin-top:0!important}' } );
async function go( path, { front = true } = {} ) {
	await page.goto( BASE + path, { waitUntil: 'domcontentloaded' } );
	if ( front ) await hideAdminBar();
	await page.waitForNetworkIdle( { idleTime: 800, timeout: 60000 } ).catch( () => {} );
	await sleep( 800 );
}
async function shotEl( selector, file, pad = 24 ) {
	const el = await page.$( selector );
	if ( ! el ) throw new Error( `missing ${ selector }` );
	await el.evaluate( ( e ) => e.scrollIntoView( { block: 'center' } ) );
	await sleep( 300 );
	const b = await el.boundingBox();
	const scrollY = await page.evaluate( () => window.scrollY );
	b.y += scrollY;
	await page.screenshot( {
		path: join( OUT, file ),
		clip: { x: Math.max( 0, b.x - pad ), y: Math.max( 0, b.y - pad ), width: b.width + pad * 2, height: b.height + pad * 2 },
	} );
}
async function run( n, label, fn ) {
	if ( ! want( n ) ) return;
	try {
		await fn();
		console.log( `ok   ${ n } ${ label }` );
	} catch ( e ) {
		console.log( `FAIL ${ n } ${ label }: ${ e.message }` );
	}
}

// Log in (the CLI sets the session cookie on the first request) and look up IDs.
await go( '/' );
const ids = await page.evaluate( async () => {
	const nonce = await ( await fetch( '/wp-admin/admin-ajax.php?action=rest-nonce' ) ).text();
	const products = await ( await fetch( '/wp-json/wc/store/v1/products?per_page=20' ) ).json();
	const find = ( name ) => products.find( ( p ) => p.name === name )?.id;
	const pages = await ( await fetch( '/wp-json/wp/v2/pages?slug=cartessia-demo', { headers: { 'X-WP-Nonce': nonce } } ) ).json();
	return { tee: find( 'Aurora Knit Tee' ), mug: find( 'Engraved Stoneware Mug' ), bouquet: find( 'Wildflower Bouquet' ), demo: pages[ 0 ]?.id, nonce };
} );
console.log( 'ids', JSON.stringify( { ...ids, nonce: '…' } ) );

// Preset pages, created through the REST API.
const mk = ( slug, title, content ) =>
	page.evaluate(
		async ( slug, title, content, nonce ) => {
			const existing = await ( await fetch( `/wp-json/wp/v2/pages?slug=${ slug }`, { headers: { 'X-WP-Nonce': nonce } } ) ).json();
			if ( existing.length ) return existing[ 0 ].id;
			const r = await fetch( '/wp-json/wp/v2/pages', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
				body: JSON.stringify( { slug, title, content, status: 'publish' } ),
			} );
			return ( await r.json() ).id;
		},
		slug, title, content, ids.nonce
	);
await mk( 'qv-presets', 'Quick View presets',
	`<!-- wp:cartessia/quick-view {"productId":${ ids.tee },"preset":"side"} /--><!-- wp:cartessia/quick-view {"productId":${ ids.tee },"preset":"compact"} /-->` );
await mk( 'dp-presets', 'Delivery presets',
	`<!-- wp:heading --><h2 class="wp-block-heading">Popover</h2><!-- /wp:heading --><!-- wp:cartessia/delivery-date {"productId":${ ids.bouquet },"preset":"popover"} /-->` +
	`<!-- wp:heading --><h2 class="wp-block-heading">Compact</h2><!-- /wp:heading --><!-- wp:cartessia/delivery-date {"productId":${ ids.bouquet },"preset":"compact"} /-->` );
await mk( 'wl-presets', 'Wishlist presets',
	`<!-- wp:group {"className":"wl-row","layout":{"type":"flex","flexWrap":"wrap"}} --><div class="wp-block-group wl-row">` +
	`<!-- wp:cartessia/wishlist {"productId":${ ids.tee },"preset":"heart"} /--><!-- wp:cartessia/wishlist {"productId":${ ids.tee },"preset":"outline"} /--><!-- wp:cartessia/wishlist {"productId":${ ids.tee },"preset":"text"} /-->` +
	`<!-- wp:cartessia/wishlist {"productId":${ ids.mug },"preset":"text"} /--></div><!-- /wp:group -->` );

// 1 — swatches replacing the dropdowns on the product page.
await run( 1, 'product page swatches', async () => {
	await go( '/product/aurora-knit-tee/' );
	await page.click( '.cartessia-swatch-group__options .cartessia-swatch[data-cartessia-value="black"], .cartessia-swatch-group__options .cartessia-swatch' );
	await sleep( 600 );
	await page.screenshot( { path: join( OUT, 'raw-1.png' ) } );
} );

// 2 — swatch colour + image fields on the attribute term screen.
await run( 2, 'term edit screen', async () => {
	await go( '/wp-admin/edit-tags.php?taxonomy=pa_color&post_type=product', { front: false } );
	const href = await page.$$eval( '#the-list a.row-title', ( as ) => ( as.find( ( a ) => a.textContent.trim() === 'Sky' ) || as[ 0 ] ).href );
	await page.goto( href, { waitUntil: 'domcontentloaded' } );
	await page.waitForSelector( '#edittag' );
	await page.addStyleTag( { content: '#adminmenumain,#wpadminbar,#screen-meta-links,.notice{display:none!important}#wpcontent{margin-left:0!important}html{padding-top:0!important}' } );
	await sleep( 1500 );
	await shotEl( '#wpbody-content > .wrap', 'raw-2.png', 20 );
} );

// 3 — Quick View, Centered preset, open.
await run( 3, 'quick view centered', async () => {
	await go( '/' );
	await page.$eval( '.cartessia-qv__trigger', ( b ) => b.scrollIntoView( { block: 'center' } ) );
	await page.click( '.cartessia-qv__trigger' );
	await page.waitForFunction( () => document.querySelector( '.cartessia-qv__dialog' )?.open );
	await sleep( 900 );
	await page.screenshot( { path: join( OUT, 'raw-3.png' ) } );
	await page.keyboard.press( 'Escape' );
} );

// 4 — Quick View Side and Compact presets, open (two captures).
await run( 4, 'quick view side + compact', async () => {
	for ( const [ i, file ] of [ [ 0, 'raw-4a.png' ], [ 1, 'raw-4b.png' ] ] ) {
		await go( '/qv-presets/' );
		const triggers = await page.$$( '.cartessia-qv__trigger' );
		await triggers[ i ].click();
		await page.waitForFunction( ( i ) => document.querySelectorAll( '.cartessia-qv__dialog' )[ i ]?.open, {}, i );
		await sleep( 900 );
		await page.screenshot( { path: join( OUT, file ) } );
	}
} );

// 5 — Customizer with engraving and a priced option chosen.
await run( 5, 'customizer', async () => {
	await go( '/' );
	await page.$eval( '.cartessia-cz__text', ( el ) => el.scrollIntoView( { block: 'center' } ) );
	await page.type( '.cartessia-cz__text', 'for Sam' );
	const opts = await page.$$( '.cartessia-cz__option' );
	await opts[ opts.length - 1 ].click();
	await sleep( 900 );
	await shotEl( '.cartessia-cz', 'raw-5.png', 28 );
} );

// 6 — Inline calendar with keyboard focus on a date.
await run( 6, 'delivery inline calendar', async () => {
	await go( '/' );
	await page.waitForSelector( '.cartessia-dp [role="grid"]' );
	await page.$eval( '.cartessia-dp', ( el ) => el.scrollIntoView( { block: 'center' } ) );
	await page.evaluate( () => document.querySelector( '.cartessia-dp [role="grid"] [tabindex="0"]' )?.focus() );
	await page.keyboard.press( 'ArrowRight' );
	await page.keyboard.press( 'ArrowRight' );
	await sleep( 500 );
	await shotEl( '.cartessia-dp', 'raw-6.png', 28 );
} );

// 7 — Popover layout, open and moved to next month.
await run( 7, 'delivery popover', async () => {
	await go( '/dp-presets/' );
	await page.waitForSelector( '.cartessia-dp__toggle:not([hidden])' );
	await page.click( '.cartessia-dp__toggle' );
	await sleep( 700 );
	await page.evaluate( () => document.querySelector( '.cartessia-dp__calendar [role="grid"] [tabindex="0"]' )?.focus() );
	await page.keyboard.press( 'PageDown' );
	await sleep( 500 );
	await page.keyboard.press( 'ArrowLeft' );
	await page.keyboard.press( 'ArrowLeft' );
	await page.mouse.move( 2, 2 );
	await sleep( 700 );
	const stillOpen = await page.evaluate( () => ! document.querySelector( '.cartessia-dp__calendar' ).hidden );
	if ( ! stillOpen ) throw new Error( 'popover closed' );
	const box = await page.evaluate( () => {
		const dp = document.querySelector( '.cartessia-dp' );
		const head = dp.previousElementSibling;
		( head || dp ).scrollIntoView( { block: 'start' } );
		window.scrollBy( 0, -40 );
		const cal = dp.querySelector( '.cartessia-dp__calendar' );
		const rs = [ dp, cal, head ].filter( Boolean ).map( ( e ) => e.getBoundingClientRect() );
		const top = Math.min( ...rs.map( ( r ) => r.top ) ), left = Math.min( ...rs.map( ( r ) => r.left ) );
		const right = Math.max( cal.getBoundingClientRect().right, dp.querySelector( '.cartessia-dp__toggle' ).getBoundingClientRect().right ) + 260;
		const bottom = Math.max( ...rs.map( ( r ) => r.bottom ) );
		return { x: left - 32, y: top + window.scrollY - 28, width: right - left + 64, height: bottom - top + 40 };
	} );
	await page.screenshot( { path: join( OUT, 'raw-7.png' ), clip: box } );
} );

// 8 — Wishlist button presets, one saved.
await run( 8, 'wishlist presets', async () => {
	await go( '/wl-presets/' );
	await page.addStyleTag( { content: '.wl-row{gap:2rem!important;align-items:center}' } );
	const buttons = await page.$$( '.cartessia-wl' );
	await buttons[ 0 ].click(); // tee saved: heart, outline and text all show it
	await sleep( 700 );
	await shotEl( '.wl-row', 'raw-8.png', 32 );
} );

// 9 — Wishlist display block listing saved products.
await run( 9, 'wishlist items', async () => {
	await go( '/' );
	const saved = await page.$$eval( '.cartessia-wl', ( bs ) => bs.map( ( b ) => b.getAttribute( 'aria-pressed' ) ) );
	const buttons = await page.$$( '.cartessia-wl' );
	for ( let i = 0; i < buttons.length; i++ ) if ( saved[ i ] !== 'true' ) await buttons[ i ].click();
	await page.waitForFunction( () => document.querySelectorAll( '.cartessia-wl-items__card' ).length >= 2 );
	await sleep( 1500 );
	await page.$eval( '.cartessia-wl-items', ( el ) => el.scrollIntoView( { block: 'center' } ) );
	await sleep( 400 );
	await page.screenshot( { path: join( OUT, 'raw-9.png' ) } );
} );

// 10 — Block editor: a Cartessia block selected with its settings open.
await run( 10, 'editor inspector', async () => {
	await page.setViewport( { width: 1440, height: 900, deviceScaleFactor: 2 } );
	await page.goto( `${ BASE }/wp-admin/post.php?post=${ ids.demo }&action=edit`, { waitUntil: 'domcontentloaded' } );
	await page.waitForFunction( () => window.wp?.data?.select( 'core/block-editor' )?.getBlocks().length > 0 );
	await page.waitForFunction( () => { const f = document.querySelector( 'iframe[name="editor-canvas"]' ); return f?.contentDocument?.querySelector( '[data-type="cartessia/swatches"] .cartessia-swatch, [data-type="cartessia/swatches"]' ); }, { timeout: 300000 } );
	await sleep( 4000 );
	await page.evaluate( () => {
		const { dispatch, select } = window.wp.data;
		dispatch( 'core/preferences' ).set( 'core/edit-post', 'welcomeGuide', false );
		dispatch( 'core/preferences' ).set( 'core', 'fixedToolbar', false );
		const flat = ( blocks ) => blocks.flatMap( ( b ) => [ b, ...flat( b.innerBlocks ) ] );
		const target = flat( select( 'core/block-editor' ).getBlocks() ).find( ( b ) => b.name === 'cartessia/swatches' );
		dispatch( 'core/block-editor' ).selectBlock( target.clientId );
		( dispatch( 'core/edit-post' ).openGeneralSidebar || dispatch( 'core/interface' ).enableComplementaryArea )( 'edit-post/block' );
	} );
	await sleep( 3000 );
	await page.evaluate( () => { const f = document.querySelector( 'iframe[name="editor-canvas"]' ); f?.contentDocument?.querySelector( '[data-type="cartessia/swatches"]' )?.scrollIntoView( { block: 'center' } ); } );
	await sleep( 3000 );
	await page.screenshot( { path: join( OUT, 'raw-10.png' ) } );
} );

await browser.close();
