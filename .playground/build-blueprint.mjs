// Builds .wordpress-org/blueprints/blueprint.json — the WordPress Playground
// blueprint behind the plugin directory's Live Preview button and the demo.
//
//   node .playground/build-blueprint.mjs            → production blueprint
//   node .playground/build-blueprint.mjs --no-media → skip product images (local smoke test)
//   node .playground/build-blueprint.mjs --out=path → write somewhere else
//
// The setup logic lives in demo-setup.php so it stays readable; this script
// embeds it as a runPHP step.

import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname( fileURLToPath( import.meta.url ) );
const root = resolve( here, '..' );
const args = process.argv.slice( 2 );
const noMedia = args.includes( '--no-media' );
const outArg = args.find( ( a ) => a.startsWith( '--out=' ) );
const out = outArg
	? resolve( outArg.slice( 6 ) )
	: join( root, '.wordpress-org', 'blueprints', 'blueprint.json' );

const MEDIA_URL = 'https://raw.githubusercontent.com/rayetun/cartessia/main/.playground/media/';
const MEDIA_DIR = '/wordpress/wp-content/uploads/cartessia-demo';
const media = [ 'tee-black.png', 'tee-sky.png', 'tee-sand.png', 'mug.png', 'bouquet.png' ];

const steps = [
	{
		step: 'installPlugin',
		pluginData: { resource: 'wordpress.org/plugins', slug: 'woocommerce' },
		options: { activate: true },
	},
	{
		step: 'installPlugin',
		pluginData: { resource: 'wordpress.org/plugins', slug: 'cartessia' },
		options: { activate: true },
	},
];

if ( ! noMedia ) {
	steps.push( { step: 'mkdir', path: MEDIA_DIR } );
	for ( const file of media ) {
		steps.push( {
			step: 'writeFile',
			path: `${ MEDIA_DIR }/${ file }`,
			data: { resource: 'url', url: MEDIA_URL + file },
		} );
	}
}

steps.push( {
	step: 'runPHP',
	code: readFileSync( join( here, 'demo-setup.php' ), 'utf8' ),
} );

const blueprint = {
	$schema: 'https://playground.wordpress.net/blueprint-schema.json',
	meta: {
		title: 'Cartessia demo store',
		description: 'WooCommerce with every Cartessia block on one page: swatches, quick view, customizer, delivery date and wishlist.',
		author: 'rayetun',
		categories: [ 'WooCommerce', 'Accessibility' ],
	},
	landingPage: '/',
	preferredVersions: { php: '8.3', wp: 'latest' },
	features: { networking: true },
	login: true,
	steps,
};

mkdirSync( dirname( out ), { recursive: true } );
writeFileSync( out, JSON.stringify( blueprint, null, '\t' ) + '\n' );
console.log( `Wrote ${ out } (${ steps.length } steps${ noMedia ? ', no media' : '' })` );
