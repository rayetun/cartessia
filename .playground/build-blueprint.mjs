// Builds .wordpress-org/blueprints/blueprint.json, the WordPress Playground
// blueprint behind the plugin directory's Live Preview button.
//
//   node .playground/build-blueprint.mjs              → production blueprint
//   node .playground/build-blueprint.mjs --out=path   → write somewhere else
//   node .playground/build-blueprint.mjs --ref=branch → fetch the demo plugin from another git ref
//
// The demo is the same plugin that builds cartessia.rayetun.com
// (tools/demo-site/cartessia-demo). The blueprint fetches its files from
// GitHub with writeFile steps instead of embedding them, so it stays far below
// the plugin directory's 100 KB limit. Those files must be on GitHub at the
// chosen ref before this blueprint is deployed.

import { readdirSync, statSync, writeFileSync, mkdirSync } from 'node:fs';
import { dirname, join, relative, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname( fileURLToPath( import.meta.url ) );
const root = resolve( here, '..' );
const args = process.argv.slice( 2 );
const arg = ( name ) => {
	const found = args.find( ( a ) => a.startsWith( `--${ name }=` ) );
	return found ? found.slice( name.length + 3 ) : null;
};
const out = arg( 'out' ) ? resolve( arg( 'out' ) ) : join( root, '.wordpress-org', 'blueprints', 'blueprint.json' );
const ref = arg( 'ref' ) || 'main';

const DEMO_SRC = join( root, 'tools', 'demo-site', 'cartessia-demo' );
const DEMO_URL = `https://raw.githubusercontent.com/rayetun/cartessia/${ ref }/tools/demo-site/cartessia-demo/`;
const DEMO_DIR = '/wordpress/wp-content/plugins/cartessia-demo';
const LIMIT = 102400;

// Articles belong to the public site only; Live Preview never shows them.
const skip = ( path ) => path.startsWith( 'articles' ) || path.endsWith( '.md' ) || path.split( '/' ).pop().startsWith( '.' );

function walk( dir ) {
	return readdirSync( dir ).flatMap( ( name ) => {
		const full = join( dir, name );
		return statSync( full ).isDirectory() ? walk( full ) : [ full ];
	} );
}

const files = walk( DEMO_SRC )
	.map( ( full ) => relative( DEMO_SRC, full ).split( sep ).join( '/' ) )
	.filter( ( path ) => ! skip( path ) )
	.sort();

const dirs = [ ...new Set( files.map( ( f ) => dirname( f ) ).filter( ( d ) => '.' !== d ) ) ]
	.flatMap( ( d ) => d.split( '/' ).map( ( _, i, parts ) => parts.slice( 0, i + 1 ).join( '/' ) ) )
	.filter( ( d, i, all ) => all.indexOf( d ) === i )
	.sort();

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
	{
		step: 'installTheme',
		themeData: { resource: 'wordpress.org/themes', slug: 'twentytwentyfive' },
		options: { activate: true },
	},
	{ step: 'mkdir', path: DEMO_DIR },
	...dirs.map( ( d ) => ( { step: 'mkdir', path: `${ DEMO_DIR }/${ d }` } ) ),
	...files.map( ( f ) => ( {
		step: 'writeFile',
		path: `${ DEMO_DIR }/${ f }`,
		data: { resource: 'url', url: DEMO_URL + f },
	} ) ),
	{ step: 'activatePlugin', pluginPath: 'cartessia-demo/cartessia-demo.php' },
	{
		step: 'runPHP',
		code: "<?php require '/wordpress/wp-load.php'; cartessia_demo_build( true );",
	},
];

const blueprint = {
	$schema: 'https://playground.wordpress.net/blueprint-schema.json',
	meta: {
		title: 'Cartessia demo store',
		description: 'A WooCommerce store built from Cartessia blocks: variation swatches, quick view, a product customizer, a delivery date picker and a wishlist.',
		author: 'rayetun',
		categories: [ 'WooCommerce', 'Accessibility' ],
	},
	landingPage: '/',
	preferredVersions: { php: '8.3', wp: 'latest' },
	features: { networking: true },
	login: true,
	steps,
};

const json = JSON.stringify( blueprint, null, '\t' ) + '\n';
const bytes = Buffer.byteLength( json );
if ( bytes > LIMIT ) {
	console.error( `Blueprint is ${ bytes } bytes; WordPress.org drops blueprints over ${ LIMIT }.` );
	process.exit( 1 );
}

mkdirSync( dirname( out ), { recursive: true } );
writeFileSync( out, json );
console.log( `Wrote ${ out } (${ steps.length } steps, ${ files.length } demo files, ${ bytes } bytes, ref ${ ref })` );
