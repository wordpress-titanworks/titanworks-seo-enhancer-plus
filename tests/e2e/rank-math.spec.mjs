import { test, expect } from '@playwright/test';
import { wp, login, SLUG } from './helpers.mjs';

const RM = 'seo-by-rank-math';

test.describe.serial( 'with Rank Math active', () => {
	let postId;

	test.beforeAll( () => {
		wp( 'plugin', 'activate', RM );
		wp( 'option', 'update', 'rank_math_registration_skip', '1' );
		wp( 'option', 'update', 'rank_math_wizard_completed', '1' );
		postId = wp( 'post', 'create', '--post_status=publish', '--post_title=E2E Rank Math story', '--porcelain' );
	} );

	test.afterAll( () => {
		wp( 'post', 'delete', postId, '--force' );
		wp( 'plugin', 'activate', SLUG );
		wp( 'plugin', 'deactivate', RM );
		wp( 'rewrite', 'flush' );
	} );

	// No `rewrite flush` between activation and the request: that is the point.
	test( 'news sitemap is served immediately after activation', async ( { request } ) => {
		wp( 'plugin', 'deactivate', SLUG );
		wp( 'rewrite', 'flush' );
		wp( 'plugin', 'activate', SLUG );

		const res = await request.get( '/news-sitemap.xml', { maxRedirects: 0 } );
		expect( res.status() ).toBe( 200 );
		expect( res.headers()[ 'content-type' ] ).toBe( 'application/xml; charset=UTF-8' );
		expect( await res.text() ).toContain( 'E2E Rank Math story' );
	} );

	test( 'editor checkbox excludes a post from the sitemap', async ( { page, request } ) => {
		await login( page );
		await page.goto( `/wp-admin/post.php?post=${ postId }&action=edit` );
		await page.evaluate( () => window.wp.data.dispatch( 'core/preferences' ).set( 'core/edit-post', 'welcomeGuide', false ) );
		const box = page.getByLabel( 'Exclude from news sitemap and NewsArticle markup' );
		await box.check();
		const saved = page.waitForResponse( ( r ) => r.url().includes( 'meta-box-loader' ) && r.request().method() === 'POST' );
		await page.getByRole( 'button', { name: 'Save', exact: true } ).click();
		await saved;

		expect( await ( await request.get( '/news-sitemap.xml' ) ).text() ).not.toContain( 'E2E Rank Math story' );
		await page.reload();
		await expect( box ).toBeChecked();
	} );
} );
