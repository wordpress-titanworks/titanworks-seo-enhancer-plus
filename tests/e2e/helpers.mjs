import { execFileSync } from 'node:child_process';

export const SLUG = 'titanworks-seo-enhancer-plus';

/** Run a WP-CLI command in the wp-env development container. */
export function wp( ...args ) {
	return execFileSync( 'npx', [ 'wp-env', 'run', 'cli', 'wp', ...args ], {
		encoding: 'utf8',
		stdio: [ 'ignore', 'pipe', 'pipe' ],
	} ).trim();
}

export async function login( page, user = 'admin', pass = 'password' ) {
	await page.context().clearCookies();
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', user );
	await page.fill( '#user_pass', pass );
	await Promise.all( [ page.waitForURL( /\/wp-admin\//, { waitUntil: 'domcontentloaded' } ), page.click( '#wp-submit' ) ] );
}

/** Parse XML in the browser and return root info + parser errors. */
export async function parseXml( page, xml ) {
	return page.evaluate( ( source ) => {
		const doc = new DOMParser().parseFromString( source, 'application/xml' );
		const error = doc.getElementsByTagName( 'parsererror' )[ 0 ];
		const NEWS = 'http://www.google.com/schemas/sitemap-news/0.9';
		const urls = [ ...doc.documentElement.getElementsByTagNameNS( 'http://www.sitemaps.org/schemas/sitemap/0.9', 'url' ) ].map( ( url ) => ( {
			loc: url.getElementsByTagNameNS( 'http://www.sitemaps.org/schemas/sitemap/0.9', 'loc' )[ 0 ]?.textContent,
			name: url.getElementsByTagNameNS( NEWS, 'name' )[ 0 ]?.textContent,
			language: url.getElementsByTagNameNS( NEWS, 'language' )[ 0 ]?.textContent,
			date: url.getElementsByTagNameNS( NEWS, 'publication_date' )[ 0 ]?.textContent,
			title: url.getElementsByTagNameNS( NEWS, 'title' )[ 0 ]?.textContent,
		} ) );
		return {
			error: error ? error.textContent : null,
			root: doc.documentElement.localName,
			ns: doc.documentElement.namespaceURI,
			urls,
		};
	}, xml );
}
