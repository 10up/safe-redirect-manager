/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { createRedirectRule, deleteAllRedirectRules } from '../utils/helpers';

test.describe( 'Admin can login and make sure plugin is activated', () => {
	test.beforeEach( () => {
		deleteAllRedirectRules();
	} );

	test( 'Can activate plugin if it is deactivated', async ( {
		admin,
		page,
		requestUtils,
	} ) => {
		await requestUtils.deactivatePlugin( 'safe-redirect-manager' );

		await admin.visitAdminPage( 'plugins.php' );
		await page
			.getByRole( 'link', {
				name: 'Activate Safe Redirect Manager',
				exact: true,
			} )
			.click();

		await expect(
			page.getByRole( 'link', {
				name: 'Deactivate Safe Redirect Manager',
				exact: true,
			} )
		).toBeVisible();
	} );

	test( 'Can see "Safe Redirect Manager" menu item under Tools menu', async ( {
		admin,
		page,
	} ) => {
		await admin.visitAdminPage( 'tools.php' );

		await expect(
			page.locator( '#menu-tools ul.wp-submenu' ).getByRole( 'link', {
				name: 'Safe Redirect Manager',
				exact: true,
			} )
		).toHaveCount( 1 );
	} );

	test( 'Can switch the export format and get a matching download link', async ( {
		admin,
		page,
	} ) => {
		await createRedirectRule( admin, page, {
			from: '/export-test',
			to: '/export-test-2',
			notes: 'export rule note',
		} );
		await admin.visitAdminPage( 'edit.php', 'post_type=redirect_rule' );

		// Option values are opaque format keys, never the URLs themselves.
		const format = page.locator( '#srm-export-format' );
		await expect( format.locator( 'option' ) ).toHaveCount( 2 );
		expect(
			await format
				.locator( 'option' )
				.evaluateAll( ( options ) =>
					options.map(
						( option ) => ( option as HTMLOptionElement ).value
					)
				)
		).toEqual( [ 'csv', 'json' ] );

		// The href comes from the localized map, not from the option value.
		const button = page.locator( '#srm-export-btn' );
		await expect( button ).toHaveAttribute( 'href', /export_format=csv/ );
		await expect( button ).toHaveAttribute( 'href', /_wpnonce=/ );

		await format.selectOption( 'json' );

		await expect( button ).toHaveAttribute( 'href', /export_format=json/ );
		await expect( button ).toHaveAttribute( 'href', /_wpnonce=/ );
	} );

	test( 'Can visit "Safe Redirect Manager" page', async ( {
		admin,
		page,
	} ) => {
		await admin.visitAdminPage( 'edit.php', 'post_type=redirect_rule' );

		await expect( page.locator( '#wpbody h1' ) ).toContainText(
			'Safe Redirect Manager'
		);
		await expect(
			page.locator( '#wpbody a.page-title-action' )
		).toHaveText( 'Create Redirect Rule' );
	} );
} );
