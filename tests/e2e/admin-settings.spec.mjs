import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { wp, login } from './helpers.mjs';

const PAGE = '/wp-admin/options-general.php?page=twsep-settings';

test.describe( 'settings screen', () => {
	test.beforeAll( () => {
		wp( 'option', 'delete', 'twsep_settings' );
		try {
			wp( 'user', 'delete', 'twsep_sub', '--yes' );
		} catch {}
		wp( 'user', 'create', 'twsep_sub', 'twsep_sub@example.org', '--role=subscriber', '--user_pass=password' );
	} );

	test.afterAll( () => {
		wp( 'user', 'delete', 'twsep_sub', '--yes' );
		wp( 'option', 'delete', 'twsep_settings' );
	} );

	test( 'admin can save settings and values are sanitized', async ( { page } ) => {
		await login( page );
		await page.goto( PAGE );
		await expect( page.locator( 'h1' ) ).toHaveText( 'SEO Enhancer Plus' );

		await page.fill( '#twsep_news_publication_name', 'E2E <b>Gazette</b>' );
		await page.fill( '#twsep_news_language', 'hr' );
		await page.check( '#twsep_news_article_schema_enabled' );
		await Promise.all( [ page.waitForNavigation(), page.click( '#submit' ) ] );

		await expect( page.locator( '#setting-error-settings_updated' ) ).toBeVisible();
		await expect( page.locator( '#twsep_news_publication_name' ) ).toHaveValue( 'E2E Gazette' );
		await expect( page.locator( '#twsep_news_language' ) ).toHaveValue( 'hr' );
		await expect( page.locator( '#twsep_news_article_schema_enabled' ) ).toBeChecked();
		const diagnostics = page.locator( 'table[aria-label="News sitemap diagnostics"]' );
		await expect( diagnostics ).toBeVisible();
		await expect( diagnostics ).toContainText( 'E2E Gazette (hr)' );
		await expect( diagnostics ).toContainText( '300 s' );

		const stored = JSON.parse( wp( 'option', 'get', 'twsep_settings', '--format=json' ) );
		expect( stored.news_publication_name ).toBe( 'E2E Gazette' );
		expect( stored.news_article_schema_enabled ).toBe( true );
	} );

	test( 'settings screen has no WCAG A/AA axe violations', async ( { page } ) => {
		await login( page );
		await page.goto( PAGE );
		const results = await new AxeBuilder( { page } )
			.include( '#wpbody-content .wrap' )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa' ] )
			.analyze();
		expect( results.violations.map( ( v ) => `${ v.id }: ${ v.help }` ) ).toEqual( [] );
	} );

	test( 'subscriber cannot access the screen', async ( { page } ) => {
		await login( page, 'twsep_sub', 'password' );
		const res = await page.goto( PAGE );
		expect( res.status() ).toBe( 403 );
		await expect( page.locator( 'body' ) ).not.toContainText( 'Publication name' );
	} );

	test( 'saving without a valid nonce is rejected', async ( { page } ) => {
		await login( page );
		await page.goto( PAGE );
		const res = await page.request.post( '/wp-admin/options.php', {
			form: {
				option_page: 'twsep_settings_group',
				action: 'update',
				_wpnonce: 'invalid',
				'twsep_settings[news_publication_name]': 'Hacked',
			},
			maxRedirects: 0,
		} );
		expect( res.status() ).toBeGreaterThanOrEqual( 400 );
		expect( wp( 'option', 'get', 'twsep_settings', '--format=json' ) ).not.toContain( 'Hacked' );
	} );
} );
