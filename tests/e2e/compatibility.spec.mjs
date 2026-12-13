import { test, expect } from '@playwright/test';
import { wp, SLUG } from './helpers.mjs';

for ( const seo of [ '', 'seo-by-rank-math', 'wordpress-seo' ] ) {
	for ( const cache of [ false, true ] ) {
		test( `sitemap compatibility: ${ seo || 'standalone' }, LiteSpeed ${ cache }`, async ( { request } ) => {
			wp( 'plugin', 'deactivate', 'seo-by-rank-math', 'wordpress-seo', 'litespeed-cache' );
			if ( seo ) wp( 'plugin', 'activate', seo );
			if ( cache ) wp( 'plugin', 'activate', 'litespeed-cache' );
			wp( 'plugin', 'activate', SLUG );
			const post = wp( 'post', 'create', '--post_status=publish', '--post_title=Compatibility sentinel', '--porcelain' );
			try {
				const res = await request.get( '/news-sitemap.xml' );
				expect( res.status() ).toBe( 200 );
				expect( res.headers()[ 'cache-control' ] ).toContain( 'max-age=300' );
				expect( await res.text() ).toContain( 'Compatibility sentinel' );
				expect( await ( await request.get( '/robots.txt' ) ).text() ).toContain( 'news-sitemap.xml' );
				if ( seo ) {
					wp( 'plugin', 'deactivate', SLUG );
					expect( await ( await request.get( '/sitemap_index.xml' ) ).text() ).not.toContain( 'news-sitemap.xml' );
					wp( 'plugin', 'activate', SLUG );
					const index = await request.get( '/sitemap_index.xml' );
					expect( index.status() ).toBe( 200 );
					expect( await index.text() ).toContain( 'news-sitemap.xml' );
				}
				if ( seo === 'wordpress-seo' ) {
					const original = wp( 'option', 'get', 'wpseo_titles', '--format=json' );
					try {
						wp( 'option', 'update', 'wpseo_titles', JSON.stringify( { ...JSON.parse( original ), 'noindex-post': true } ), '--format=json' );
						expect( await ( await request.get( '/news-sitemap.xml' ) ).text() ).not.toContain( 'Compatibility sentinel' );
						wp( 'post', 'meta', 'update', post, '_yoast_wpseo_meta-robots-noindex', '2' );
						expect( await ( await request.get( '/news-sitemap.xml' ) ).text() ).toContain( 'Compatibility sentinel' );
					} finally {
						wp( 'option', 'update', 'wpseo_titles', original, '--format=json' );
					}
				}
			} finally {
				wp( 'post', 'delete', post, '--force' );
				wp( 'plugin', 'activate', SLUG );
				wp( 'plugin', 'deactivate', 'seo-by-rank-math', 'wordpress-seo', 'litespeed-cache' );
			}
		} );
	}
}
