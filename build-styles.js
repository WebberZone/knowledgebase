const { execFileSync } = require( 'node:child_process' );
const { existsSync, writeFileSync } = require( 'node:fs' );
const sass = require( 'sass' );

const groups = [
	[ 'includes/frontend/css', [ 'classic', 'vibrant' ] ],
];

if ( existsSync( 'includes/pro' ) ) {
	groups.push( [
		'includes/pro/frontend/css',
		[ 'boxed', 'compact', 'gradient', 'magazine', 'minimal', 'modern', 'professional' ],
	] );
}

const presets = [];
for ( const [ path, names ] of groups ) {
	for ( const name of names ) {
		const output = `${path}/styles/${name}.css`;
		const { css } = sass.compile( `${path}/scss/skins/${name}.scss`, {
			charset: false,
			sourceMap: false,
		} );
		writeFileSync( output, `${css.trimEnd()}\n` );
		presets.push( output, output.replace( /\.css$/, '.min.css' ) );
	}
}

if ( process.argv.includes( '--assets' ) ) {
	execFileSync( process.execPath, [ 'build-assets.js', ...presets ], {
		stdio: 'inherit',
	} );
}
