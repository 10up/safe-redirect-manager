/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import {
	createRedirectRule,
	deleteAllRedirectRules,
	verifyEndpointDead,
	verifyRedirectRule,
	verifyStatusCode,
} from '../utils/helpers';

test.describe( 'Test redirect rules', () => {
	test.beforeEach( () => {
		deleteAllRedirectRules();
	} );

	test( 'Can create a redirect rule', async ( { admin, page } ) => {
		await createRedirectRule( admin, page, {
			from: '/test',
			to: '/test2',
			notes: 'sample rule note',
		} );

		// Validate created rule in list table.
		await admin.visitAdminPage( 'edit.php', 'post_type=redirect_rule' );
		const row = page.locator( '#the-list tr' ).filter( {
			has: page.locator( '.title a', { hasText: /^\/test$/ } ),
		} );
		await expect( row.locator( 'td.srm_redirect_rule_to' ) ).toHaveText(
			'/test2'
		);
		await expect(
			row.locator( 'td.srm_redirect_rule_status_code' )
		).toHaveText( '302' );
	} );

	test( 'Can redirect a simple rule request', async ( { admin, page } ) => {
		// no leading slash, no trailing slash
		await createRedirectRule( admin, page, {
			from: 'first-blog',
			to: 'hello-world',
			notes: 'Simple rule note (no leading slash, no trailing slash)',
		} );
		await verifyRedirectRule( page, 'first-blog', '/hello-world' );
	} );

	test( 'Can not create a duplicate redirect rule', async ( {
		admin,
		page,
	} ) => {
		await createRedirectRule( admin, page, {
			from: '/duplicate-rule-test/',
			to: '/hello-world/',
			notes: 'Rule for testing duplicate rule creation.',
		} );

		await admin.visitAdminPage( 'post-new.php', 'post_type=redirect_rule' );

		await page
			.locator( '#srm_redirect_rule_from' )
			.fill( '/duplicate-rule-test/' );
		await page.locator( '#srm_redirect_rule_to' ).click();

		await expect( page.locator( '#message.notice-error' ) ).toContainText(
			'There is an existing redirect with the same Redirect From URL.'
		);
	} );

	test( 'Posts are not flagged as their own duplicate', async ( {
		admin,
		page,
	} ) => {
		await createRedirectRule( admin, page, {
			from: '/duplicates-not-flagged-own-duplicate-test/',
			to: '/hello-world/',
			notes: 'Rule for testing duplicate detection does not flag the current post.',
		} );

		await admin.visitAdminPage( 'edit.php', 'post_type=redirect_rule' );
		await page
			.locator( '#the-list .title a', {
				hasText: '/duplicates-not-flagged-own-duplicate-test/',
			} )
			.click();

		const validate = page.waitForResponse(
			( response ) =>
				response.url().includes( 'action=srm_validate_from_url' ) &&
				response
					.url()
					.includes(
						encodeURIComponent(
							'duplicates-not-flagged-own-duplicate-test/'
						)
					)
		);
		await page
			.locator( '#srm_redirect_rule_from' )
			.fill( 'duplicates-not-flagged-own-duplicate-test/' );
		await page.locator( '#srm_redirect_rule_to' ).click();

		expect( ( await validate ).status() ).toBe( 200 );
		await expect( page.locator( '#message.notice-error' ) ).toBeHidden();
	} );

	test( 'Can die with a 403 header', async ( { admin, page } ) => {
		await createRedirectRule( admin, page, {
			from: '/403-test',
			notes: '403 rule note.',
			status: '403',
			message: 'Test message for a 403',
		} );
		await verifyStatusCode( page.request, '403-test', 403 );
		await verifyEndpointDead( page, '403-test', 'Test message for a 403' );
	} );

	test( 'Can die with a 410 header', async ( { admin, page } ) => {
		await createRedirectRule( admin, page, {
			from: '/410-test',
			notes: '410 rule note.',
			status: '410',
			message: 'Test message for a 410',
		} );
		await verifyStatusCode( page.request, '410-test', 410 );
		await verifyEndpointDead( page, '410-test', 'Test message for a 410' );
	} );

	test( 'Can render a 404 page', async ( { admin, page } ) => {
		await createRedirectRule( admin, page, {
			from: '/404-test',
			notes: '404 rule note.',
			status: '404',
		} );
		await verifyStatusCode( page.request, '404-test', 404 );
	} );

	test( 'Force https sends the redirect to the https address', async ( {
		admin,
		page,
	} ) => {
		await createRedirectRule( admin, page, {
			from: '/force-https-test',
			to: '/sample-page/',
			status: '301',
			forceHttps: true,
		} );

		const response = await page.request.get( '/force-https-test', {
			maxRedirects: 0,
		} );

		expect( response.status() ).toBe( 301 );
		expect( response.headers().location ).toMatch(
			/^https:\/\/[^/]+\/sample-page\/$/
		);
	} );

	test( 'Editing a rule changes where it redirects', async ( {
		admin,
		page,
	} ) => {
		await createRedirectRule( admin, page, {
			from: '/edit-me',
			to: '/first-target',
		} );
		await verifyRedirectRule( page, 'edit-me', '/first-target' );

		await admin.visitAdminPage( 'edit.php', 'post_type=redirect_rule' );
		await page
			.locator( '#the-list .title a', { hasText: '/edit-me' } )
			.click();
		await page.locator( '#srm_redirect_rule_to' ).fill( '/second-target' );
		await page
			.getByRole( 'button', { name: 'Update', exact: true } )
			.click();
		await expect( page.locator( '#message.updated' ) ).toBeVisible();

		await verifyRedirectRule( page, 'edit-me', '/second-target' );
	} );
} );
