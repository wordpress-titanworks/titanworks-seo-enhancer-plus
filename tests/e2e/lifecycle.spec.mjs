import { test, expect } from '@playwright/test';
import { wp, SLUG } from './helpers.mjs';

// Uses `--skip-delete` because the plugin directory is a bind mount of the source tree.
test.describe.serial( 'activation, deactivation and uninstall', () => {
	test.afterAll( () => {
		try {
			wp( 'plugin', 'activate', SLUG );
		} catch {}
	} );

	test( 'deactivation removes the route; reactivation restores it', async ( { request } ) => {
		wp( 'plugin', 'deactivate', SLUG );
		expect( ( await request.get( '/news-sitemap.xml' ) ).status() ).toBe( 404 );

		wp( 'plugin', 'activate', SLUG );
		const res = await request.get( '/news-sitemap.xml' );
		expect( res.status() ).toBe( 200 );
		expect( res.headers()[ 'content-type' ] ).toContain( 'application/xml' );
	} );

	test( 'uninstall removes options and transients', async ( { request } ) => {
		wp( 'option', 'update', 'twsep_settings', '{"news_publication_name":"X"}', '--format=json' );
		await request.get( '/news-sitemap.xml' ); // populate cache transient
		expect( wp( 'option', 'list', '--search=*twsep*', '--format=count' ) ).not.toBe( '0' );

		wp( 'plugin', 'deactivate', SLUG );
		wp( 'plugin', 'uninstall', SLUG, '--skip-delete' );

		expect( wp( 'option', 'list', '--search=*twsep*', '--format=count' ) ).toBe( '0' );
		expect( ( await request.get( '/news-sitemap.xml' ) ).status() ).toBe( 404 );

		wp( 'plugin', 'activate', SLUG );
		expect( ( await request.get( '/news-sitemap.xml' ) ).status() ).toBe( 200 );
	} );
} );
