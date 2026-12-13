import { test, expect } from '@playwright/test';
import { wp, parseXml } from './helpers.mjs';

test.describe( 'news sitemap endpoint', () => {
	let postId;

	test.beforeAll( () => {
		wp( 'option', 'delete', 'twsep_settings' );
		postId = wp( 'post', 'create', '--post_status=publish', '--post_title=E2E Breaking & News <b>Desk</b>', '--porcelain' );
	} );

	test.afterAll( () => {
		wp( 'post', 'delete', postId, '--force' );
	} );

	test( 'serves 200, correct headers and well-formed news XML', async ( { page, request } ) => {
		const res = await request.get( '/news-sitemap.xml', { maxRedirects: 0 } );
		expect( res.status() ).toBe( 200 );
		expect( res.headers()[ 'content-type' ] ).toBe( 'application/xml; charset=UTF-8' );
		expect( res.headers()[ 'x-robots-tag' ] ).toBe( 'noindex, follow' );
		expect( res.headers()[ 'cache-control' ] ).toBe( 'public, max-age=300, s-maxage=300' );
		expect( res.headers()[ 'x-litespeed-cache-control' ] ).toBe( 'public,max-age=300' );

		const body = await res.text();
		expect( body.startsWith( '<?xml version="1.0" encoding="UTF-8"?>' ) ).toBe( true );
		expect( body ).toContain( 'xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"' );

		await page.goto( '/' );
		const parsed = await parseXml( page, body );
		expect( parsed.error ).toBeNull();
		expect( parsed.root ).toBe( 'urlset' );
		expect( parsed.ns ).toBe( 'http://www.sitemaps.org/schemas/sitemap/0.9' );

		const entry = parsed.urls.find( ( u ) => u.title === 'E2E Breaking & News Desk' );
		expect( entry, 'new post is listed' ).toBeTruthy();
		expect( entry.name.length ).toBeGreaterThan( 0 );
		expect( entry.language ).toMatch( /^([a-z]{2,3}|zh-cn|zh-tw)$/ );
		expect( entry.date ).toMatch( /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/ );
	} );

	test( 'query-string fallback and unknown slug 404', async ( { request } ) => {
		const fallback = await request.get( '/?twsep_sitemap=news' );
		expect( fallback.status() ).toBe( 200 );
		expect( fallback.headers()[ 'content-type' ] ).toContain( 'application/xml' );

		const missing = await request.get( '/?twsep_sitemap=nope' );
		expect( missing.status() ).toBe( 404 );
	} );

	test( 'robots.txt advertises the sitemap and core sitemap index is untouched', async ( { request, baseURL } ) => {
		const robots = await ( await request.get( '/robots.txt' ) ).text();
		expect( robots ).toContain( `Sitemap: ${ baseURL }/news-sitemap.xml` );

		const core = await request.get( '/wp-sitemap.xml' );
		expect( core.status() ).toBe( 200 );
	} );
} );
